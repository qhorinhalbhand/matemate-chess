<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

require_once __DIR__.'/CatalogService.php';

final class RegistrationDesk
{
    public static function authorize(object $user,?object $event): void
    {
        if (!$event || !empty($event->archived) || $event->status!=='planned' || !empty($user->guest)
            || (!Rights::configured() && !$user->authorise('core.admin','com_matemate'))) {
            throw new \RuntimeException('Access denied',403);
        }
        if (!$event->published) TaskRights::demand($user,'C01',['tournament'=>(int)$event->id]);
    }

    /** Only include non-sensitive fields in the browser's optimistic concurrency token. */
    public static function revision(object ...$rows): string
    {
        return hash('sha256',json_encode(array_map(static fn($r)=>[
            $r->source??'internal',$r->external_id??$r->id,$r->fide_id??'',$r->first_name,$r->last_name,
            $r->club,$r->dwz,$r->elo,$r->rapid_elo,$r->blitz_elo,$r->modified??'',
        ],$rows),JSON_THROW_ON_ERROR));
    }

    /** Server-side search on utf8mb4_unicode_ci. Bound both the token count and each feed. */
    private static function filter(object $db,string $q,bool $internal): string
    {
        $parts=[];
        foreach (preg_split('/[\s,]+/u',$q,6,PREG_SPLIT_NO_EMPTY) as $token) {
            $terms=[];
            foreach (array_unique([$token,str_ireplace(['ae','oe','ue'],['ä','ö','ü'],$token)]) as $variant) {
                $like=$db->quote('%'.strtr($variant,['!'=>'!!','%'=>'!%','_'=>'!_']).'%');
                foreach ($internal?['first_name','last_name','club']:['name','club'] as $field) {
                    $terms[]="c.$field LIKE $like ESCAPE '!'";
                }
            }
            $parts[]='('.implode(' OR ',$terms).')';
        }
        return $parts?'('.implode(' AND ',$parts).')':'1=0';
    }

    public static function search(object $user,int $tid,string $q,string $filter): array
    {
        self::authorize($user,S::tournament($tid));
        $can=static fn($code)=>Rights::allows($user,$code,['tournament'=>$tid]);
        $internal=$can('D02') && $can('B03');
        $catalog=$can('D13') && $can('B03');
        if (!$internal && !$catalog) throw new \RuntimeException('Access denied',403);
        $q=trim($q);
        if (mb_strlen($q)<2 || mb_strlen($q)>100 || !in_array($filter,['all','internal','dsb','fide'],true)) return [];
        $db=S::db();
        $year=$can('B04');
        $inactive=$can('B20');
        $id=$db->quote($q);
        $rows=[];
        $entries=array_flip(array_map('intval',array_column($db->setQuery(
            "SELECT player_id FROM #__matemate_tournament_players WHERE tournament_id=$tid")->loadObjectList(),'player_id')));
        if ($internal && in_array($filter,['internal','all'],true)) {
            $match=self::filter($db,$q,true);
            if ($catalog) $match.=" OR c.id IN (SELECT player_id FROM #__matemate_catalog_links WHERE external_id=$id)";
            $profiles=$db->setQuery("SELECT c.* FROM #__matemate_players c WHERE ($match)"
                .($inactive?'':' AND c.active=1').' ORDER BY c.last_name,c.first_name,c.id LIMIT 15')->loadObjectList();
            foreach ($profiles as $p) {
                $pid=(int)$p->id;
                $rows['p'.$pid]=[
                    'name'=>trim($p->first_name.' '.$p->last_name),'club'=>$p->club,'dwz'=>(int)$p->dwz,'elo'=>(int)$p->elo,
                    'year'=>$year?(int)$p->birth_year:0,'source'=>'internal','key'=>(string)$pid,'revision'=>self::revision($p),
                    'status'=>isset($entries[$pid])?'registered':($p->active?'register':'inactive'),
                ];
            }
        }
        if (!$catalog || $filter==='internal') return array_values($rows);
        $groups=[];
        $fides=[];
        foreach (['dsb','fide'] as $source) {
            if ($filter!=='all' && $filter!==$source) continue;
            $where="source='$source' AND ";
            $match=self::filter($db,$q,false);
            if (preg_match('/^(NU)?\d+$/iD',$q)) {
                $match="(c.external_id=$id OR c.fide_id=$id)";
            }
            $results=$db->setQuery("SELECT c.* FROM #__matemate_catalog c WHERE $where $match LIMIT 10")->loadObjectList();
            foreach ($results as $r) {
                $fid=$source==='dsb'?$r->fide_id:$r->external_id;
                if ($fid!=='') $fides[$fid]=$db->quote($fid);
                $groups[$fid!==''?'f'.$fid:'d'.$r->external_id][$source]=$r;
            }
        }
        // Fetch counterpart rows and owners in batches, never one database request per result.
        if ($fides) {
            $list=implode(',',$fides);
            $peers=$db->setQuery("SELECT * FROM #__matemate_catalog WHERE (source='dsb' AND fide_id IN ($list))"
                ." OR (source='fide' AND external_id IN ($list)) LIMIT 41")->loadObjectList();
            foreach ($peers as $r) {
                $key='f'.($r->source==='dsb'?$r->fide_id:$r->external_id);
                if (isset($groups[$key][$r->source]) && $groups[$key][$r->source]->external_id!==$r->external_id) {
                    $groups[$key]['conflict']=true;
                }
                $groups[$key][$r->source]=$r;
            }
        }
        $ids=$fides;
        foreach ($groups as $g) if (isset($g['dsb'])) $ids['d'.$g['dsb']->external_id]=$db->quote($g['dsb']->external_id);
        $owners=[];
        if ($ids) {
            $list=implode(',',$ids);
            $links=$db->setQuery("SELECT l.*,p.active FROM #__matemate_catalog_links l JOIN #__matemate_players p"
                ." ON p.id=l.player_id WHERE l.source IN ('dsb','fide') AND l.external_id IN ($list)")->loadObjectList();
            foreach ($links as $l) $owners[$l->source][$l->external_id]=$l;
        }
        foreach ($groups as $g) {
            $d=$g['dsb']??null;
            $f=$g['fide']??null;
            $r=$d??$f;
            $dsb=$owners['dsb'][$d->external_id??'']??null;
            $fide=$owners['fide'][$f->external_id??$d->fide_id??'']??null;
            $owner=$dsb??$fide;
            $conflict=!empty($g['conflict']) || ($dsb && $fide && $dsb->player_id!=$fide->player_id)
                || !CatalogService::personalId($r->source,$r->external_id);
            $key='p'.($owner->player_id??0);
            $sources=($d?'DSB '.$d->external_id:'').($f?' FIDE '.$f->external_id:'');
            if (!$conflict && isset($rows[$key])) {
                $rows[$key]['links']=trim($sources);
                continue;
            }
            $status='take';
            if ($conflict) $status='review';
            elseif ($owner && !$owner->active) $status=$inactive?'inactive':'review';
            elseif ($owner && $can('D01') && isset($entries[$owner->player_id])) $status='registered';
            elseif (!$internal || !$can('D14')) $status=$owner?'linked':'external';
            elseif ($owner) $status='linked_register';
            $rows[]=[
                'name'=>trim($r->first_name.' '.$r->last_name),'club'=>$r->club,'dwz'=>(int)$r->dwz,
                'elo'=>(int)(($f->elo??0) ?: $r->elo),'year'=>$year?(int)$r->birth_year:0,
                'source'=>$r->source,'key'=>$r->external_id,'links'=>trim($sources),'status'=>$status,
                'revision'=>self::revision(...array_values(array_filter([$d,$f]))),
            ];
        }
        return array_values($rows);
    }

    public static function respond(object $app,string $task,object $post): void
    {
        $user=$app->getIdentity();
        $tid=$post->getInt('tournament_id');
        try {
            if ($tid<1 || $tid!==$post->getInt('return_id')
                || ($app->isClient('site') && !TournamentRules::canFrontendManage($user))) throw new \RuntimeException('',403);
            if ($task==='registration_search') {
                $result=['rows'=>self::search($user,$tid,$post->getString('query',''),$post->getCmd('source',''))];
            } else {
                UpdateGuard::lock(S::db());
                try {
                    S::registerOnsite($user,$tid,['source'=>$post->getCmd('source'),'key'=>$post->getString('key'),
                        'revision'=>$post->getString('revision')]);
                    $result=['ok'=>true];
                } finally {
                    UpdateGuard::unlock(S::db());
                }
            }
        } catch (\Throwable $e) {
            $result=['error'=>Text::_(match(true){
                $e->getCode()===403=>'JERROR_ALERTNOAUTHOR',
                $e->getMessage()==='COM_MATEMATE_REG_REGISTERED'=>'COM_MATEMATE_REG_REGISTERED',
                $e->getMessage()===Text::_('COM_MATEMATE_UPDATE_BUSY')=>'COM_MATEMATE_UPDATE_BUSY',
                default=>'COM_MATEMATE_REG_REVIEW',
            })];
        }
        $app->setHeader('Content-Type','application/json; charset=utf-8',true);
        $app->setHeader('Cache-Control','private, no-store',true);
        $app->sendHeaders();
        echo json_encode($result,JSON_THROW_ON_ERROR);
        $app->close();
    }

    public static function render(object $user,object $t,string $url): string
    {
        if ($t->status!=='planned' || !empty($t->archived)) return '';
        if (!Rights::configured() && !$user->authorise('core.admin','com_matemate')) return '';
        $id=(int)$t->id;
        $can=static fn($code)=>Rights::allows($user,$code,['tournament'=>$id]);
        if ((!$can('D02') && !$can('D13')) || (!$can('B03') && !$can('D03'))) return '';
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'com_matemate.actions','com_matemate/actions.js',['version'=>'auto'],['defer'=>true]);
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'com_matemate.registration','com_matemate/registration.js',['version'=>'auto'],['defer'=>true],['com_matemate.actions']);
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseStyle(
            'com_matemate.registration','com_matemate/registration.css',['version'=>'auto']);
        $labels=[];
        foreach (explode(' ','registered register take linked_register review inactive external linked done empty error internal hits refresh') as $key) {
            $labels[$key]=Text::_('COM_MATEMATE_REG_'.strtoupper($key));
        }
        $label=static fn($key)=>S::h(Text::_('COM_MATEMATE_REG_'.$key));
        $html='<section class="card card-body my-3" id="mm-registration" data-labels="'.S::h(json_encode($labels,JSON_THROW_ON_ERROR)).'">'
            .'<h3>'.$label('TITLE').'</h3>'.SingleRenderer::form('registration_search',$id,$url,true)
            .'<label>'.$label('QUERY').'<input class="form-control" type="search" name="query" minlength="2" maxlength="100" autocomplete="off"></label>'
            .'<label>'.$label('SOURCE').'<select class="form-select" name="source"><option value="all">'.$label('ALL').'</option>';
        if ($can('D02') && $can('B03')) $html.='<option value="internal">'.$label('INTERNAL').'</option>';
        $notes='';
        if ($can('D13')) {
            foreach (['dsb','fide'] as $source) {
                if (S::db()->setQuery("SELECT 1 FROM #__matemate_catalog WHERE source='$source' LIMIT 1")->loadResult()) {
                    $html.='<option value="'.$source.'">'.strtoupper($source).'</option>';
                } else $notes.='<p>'.strtoupper($source).' · '.$label('MISSING').'</p>';
            }
        }
        $html.='</select></label><button class="btn btn-secondary">'.S::h(Text::_('JSEARCH_FILTER_SUBMIT')).'</button></form>'
            .$notes.'<p role="status" aria-live="polite"></p><div class="table-responsive" hidden><table class="table"><thead><tr>';
        foreach (['NAME','CLUB','DWZ','ELO','YEAR','SOURCE','ACTION'] as $key) $html.='<th scope="col">'.$label($key).'</th>';
        $html.='</tr></thead><tbody></tbody></table></div>';
        if ($can('D02') && $can('D03') && Rights::configured()) {
            $html.='<details><summary>'.$label('MANUAL').'</summary>'.SingleRenderer::form('onsite_player',$id,$url,true)
                .'<label>'.$label('FIRST').'<input class="form-control" name="first_name" maxlength="120" required></label>'
                .'<label>'.$label('LAST').'<input class="form-control" name="last_name" maxlength="120" required></label>'
                .'<button class="btn btn-primary">'.$label('MANUAL_ADD').'</button></form></details>';
        }
        return $html.'</section>';
    }
}
