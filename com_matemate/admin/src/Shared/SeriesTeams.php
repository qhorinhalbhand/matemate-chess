<?php
declare(strict_types=1);
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
require_once __DIR__.'/TeamState.php';

final class SeriesTeams
{
    private const TABLE='#__matemate_series_teams';

    public static function migrate(object $db): void
    {
        $db->setQuery('CREATE TABLE IF NOT EXISTS '.self::TABLE.' (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, series_id INT UNSIGNED NOT NULL UNIQUE,
            payload MEDIUMTEXT NOT NULL, FOREIGN KEY (series_id) REFERENCES #__matemate_series(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
    }

    public static function played(array $s): array
    {
        $out=[];
        foreach ($s['rounds'] as $round) foreach ($round as $match) {
            if (!$match['b']) continue;
            foreach ([$match,...array_values($match['playoffs']??[])] as $leg) {
                foreach ($leg['results'] as $i=>$result) {
                    if ($result===null || $result==='double_forfeit') continue;
                    foreach (['a','b'] as $side=>$key) {
                        $white=$leg['layout'][$i]['firstWhite']===($side===0);
                        if ($result===($white?'black_forfeit':'white_forfeit')) continue;
                        $ids=!empty($s['cfg']['tandem'])?$match['players'][$side]:[$match['players'][$side][$i]];
                        foreach ($ids as $pid) if ($pid) $out[$match[$key]][$pid]=true;
                    }
                }
            }
        }
        return $out;
    }

    public static function standings(array $s): array
    {
        $used=self::played($s);
        $rows=[];
        $tables=TeamState::tables($s);
        // Parallel pools have no cross-pool tie breaks. Equal elimination stages share a place.
        if (isset($s['initialPools'],$s['finalists'])) {
            $preliminary=$s;
            $preliminary['rounds']=array_slice($s['rounds'],0,$s['offset']);
            $preliminary['offset']=0;
            $preliminary['pools']=$s['initialPools'];
            $preliminary['cfg']['system']='rr';
            $eliminated=[];
            foreach (TeamState::tables($preliminary) as $table) {
                $next=count($s['finalists'])+1;
                $position=0;
                foreach ($table as $candidate) {
                    if (in_array($candidate->team_id,$s['finalists'],true)) continue;
                    if ($candidate->rank!==$position) {
                        $position=$candidate->rank;
                        $rank=$next;
                    }
                    $candidate->rank=$rank;
                    $next+=count($preliminary['pools']);
                    $eliminated[]=$candidate;
                }
            }
            usort($eliminated,static fn($a,$b)=>$a->rank<=>$b->rank);
            $tables[]=$eliminated;
        }
        foreach ($tables as $table) foreach ($table as $row) {
            $team=$row->team_id;
            $row->team_name=$s['teams'][$team]['name'];
            $row->players=array_map(static fn($id)=>(object)['id'=>$id],array_keys($used[$team]??[]));
            $rows[]=$row;
        }
        return $rows;
    }

    public static function valid(string $rule,array $actual,array $core,array $reserves,int $boards): bool
    {
        $count=count(array_intersect(array_unique($actual),$core));
        return match($rule) {
            'free'=>true,'one'=>$count>0,'half'=>$count>=intdiv($boards+1,2),
            'registered'=>!array_diff($actual,$core,$reserves),
            'fixed'=>$count===$boards && count($core)===$boards && count($actual)===$boards,
            default=>false
        };
    }

    public static function config(int $id): ?array
    {
        $json=S::db()->setQuery('SELECT payload FROM '.self::TABLE.' WHERE series_id='.$id)->loadResult();
        return $json?json_decode($json,true,64,JSON_THROW_ON_ERROR):null;
    }

    public static function create(int $id): void
    {
        $row=(object)['series_id'=>$id,'payload'=>'{"teams":[],"links":[]}'];
        S::db()->insertObject(self::TABLE,$row);
    }

    public static function supported(object $t): bool
    {
        if ($t->format==='team_ko' && !empty(json_decode($t->rotation_config??'{}',true)['fixed_draw'])) return false;
        return in_array($t->format,['team_boards','rr_fixed','rr_fixed_double','swiss_fixed','team_ko'],true);
    }

    public static function entries(object $t): array
    {
        $teams=[];
        if ($t->format==='team_boards') {
            $s=json_decode($t->rotation_config,true,64,JSON_THROW_ON_ERROR);
            foreach ($s['teams'] as $id=>$team) {
                $teams[$id]=$team+['boards'=>$s['cfg']['boards'],'lines'=>[]];
                foreach ($s['rounds'] as $round) foreach ($round as $match) {
                    if (!$match['b']) continue;
                    foreach (['a','b'] as $side=>$key) if ($match[$key]===$id)
                        $teams[$id]['lines'][]=array_values(array_filter($match['players'][$side]));
                }
            }
        } elseif (self::supported($t)) {
            foreach (S::fixedTeams((int)$t->id) as $row) {
                $ids=[(int)$row->player1_id,(int)$row->player2_id];
                $teams[$row->id]=['name'=>$row->team_name?:'Team '.$row->id,'ids'=>$ids,'boards'=>2,'lines'=>[$ids]];
            }
        }
        return $teams;
    }

    public static function eligible(array $cfg,int $event,int $local,array $entry): ?int
    {
        $ref=$cfg['links'][$event][$local]??null;
        $team=$cfg['teams'][$ref['id']??0]??null;
        if (!$team) return null;
        $lines=$entry['lines']?:[array_slice($entry['ids'],0,$entry['boards'])];
        foreach ($lines as $line) if (!self::valid($team['rule'],$line,$team['core'],$team['reserves'],$entry['boards'])) {
            if (!$team['warning'] || ($ref['approval']??'')!==hash('sha256',serialize([$team['rule'],$entry['lines'],$entry['ids']]))) return null;
        }
        return $ref['id'];
    }

    public static function detach(int $sid,int $event): void
    {
        $cfg=self::config($sid);
        if (!isset($cfg['links'][$event])) return;
        unset($cfg['links'][$event]);
        $row=(object)['series_id'=>$sid,'payload'=>json_encode($cfg,JSON_THROW_ON_ERROR)];
        S::db()->updateObject(self::TABLE,$row,'series_id');
    }

    public static function copies(int $tid): array
    {
        $copies=[];
        foreach (S::db()->setQuery("SELECT series_id FROM #__matemate_series_events WHERE tournament_id=$tid")->loadColumn() as $sid) {
            $cfg=self::config((int)$sid);
            foreach ($cfg['teams']??[] as $id=>$row) if ($row['active']) {
                $copies['series_'.$sid.'_'.$id]=['name'=>$row['name'],'label'=>SeriesService::find((int)$sid)->title.' · '.$row['name'],
                    'ids'=>array_merge($row['core'],$row['reserves'])];
            }
        }
        return $copies;
    }

    public static function update(int $sid,object $post): void
    {
        $db=S::db();
        Archive::atomic($db,static function() use ($db,$sid,$post) {
            $db->setQuery("SELECT id FROM #__matemate_series WHERE id=$sid FOR UPDATE")->loadResult();
            $cfg=self::config($sid);
            $series=SeriesService::find($sid);
            $fail=static fn()=>throw new \DomainException('COM_MATEMATE_SERIES_EVENT_MISSING');
            if (!$cfg || !$series || $series->archived || !hash_equals(hash('sha256',serialize($cfg)),$post->getString('revision',''))) $fail();
            $id=$post->getInt('reference',0);
            $eid=$post->getInt('event_id',0);
            $local=$post->getInt('local',0);
            if ($id && !isset($cfg['teams'][$id])) $fail();
            if ($eid) {
                if (!in_array($eid,array_map('intval',array_column(SeriesService::events($sid),'id')),true)) $fail();
                $entry=self::entries(S::tournament($eid))[$local]??null;
                if (!$entry) $fail();
                if ($post->getInt('unlink')) unset($cfg['links'][$eid][$local]);
                else {
                    if (!$id) {
                        $id=count($cfg['teams'])+1;
                        $cfg['teams'][$id]=['name'=>$entry['name'],'core'=>array_slice($entry['ids'],0,$entry['boards']),
                            'reserves'=>array_slice($entry['ids'],$entry['boards']),'active'=>true,'rule'=>'free','warning'=>false];
                    }
                    $team=$cfg['teams'][$id];
                    if (!$team['active']) $fail();
                    foreach ($cfg['links'][$eid]??[] as $key=>$ref) if ($ref['id']===$id && $key!==$local) $fail();
                    $cfg['links'][$eid][$local]=['id'=>$id,'approval'=>$post->getInt('approve')?
                        hash('sha256',serialize([$team['rule'],$entry['lines'],$entry['ids']])):''];
                    if (!self::eligible($cfg,$eid,$local,$entry)) throw new \DomainException('COM_MATEMATE_RANK_INVALID');
                }
            } else {
                $name=trim(strip_tags($post->getString('series_name','')));
                $rule=$post->getCmd('rule','free');
                if (!$name || mb_strlen($name)>100 || !$id || !in_array($rule,['free','one','half','registered','fixed'],true)) $fail();
                $cfg['teams'][$id]=array_replace($cfg['teams'][$id],compact('name','rule')+
                    ['warning'=>(bool)$post->getInt('warning'),'active'=>(bool)$post->getInt('active')]);
            }
            $row=(object)['series_id'=>$sid,'payload'=>json_encode($cfg,JSON_THROW_ON_ERROR)];
            $db->updateObject(self::TABLE,$row,'series_id');
        });
    }

    public static function panel(int $sid,string $token,bool $de): string
    {
        $cfg=self::config($sid);
        if (!$cfg) return '';
        $form='<form class="d-flex flex-wrap gap-2 my-2" method="post">'.$token.'<input type="hidden" name="series_id" value="'.$sid.'">'
            .'<input type="hidden" name="revision" value="'.hash('sha256',serialize($cfg)).'">';
        $save='<button class="btn btn-primary">'.($de?'Speichern':'Save').'</button></form>';
        $html='<h3>'.($de?'Serienteams':'Series teams').'</h3>';
        foreach ($cfg['teams'] as $id=>$team) {
            $html.=$form.'<input type="hidden" name="reference" value="'.$id.'"><label>#'.$id.' <input name="series_name" value="'.S::h($team['name']).'"></label><select name="rule">';
            foreach (['free'=>$de?'Frei':'Free','one'=>$de?'Ein Stammspieler':'One regular','half'=>$de?'50 % Stammspieler':'50% regulars','registered'=>$de?'Nur Kader':'Registered only','fixed'=>$de?'Fest':'Fixed'] as $value=>$label)
                $html.='<option value="'.$value.'"'.($team['rule']===$value?' selected':'').'>'.$label.'</option>';
            $html.='</select>';
            foreach (['active'=>$de?'Aktiv':'Active','warning'=>$de?'Ausnahme zulassen':'Allow exception'] as $key=>$label)
                $html.='<label><input type="checkbox" name="'.$key.'" value="1"'.($team[$key]?' checked':'').'> '.$label.'</label>';
            $html.=$save;
        }
        foreach (SeriesService::events($sid) as $event) {
            $eid=(int)$event->id;
            $html.='<h4>'.S::h($event->title).'</h4>';
            foreach (self::entries(S::tournament($eid)) as $local=>$entry) {
                $ref=$cfg['links'][$eid][$local]['id']??0;
                $html.=$form.'<input type="hidden" name="event_id" value="'.$eid.'"><input type="hidden" name="local" value="'.$local.'">'
                    .'<label>'.S::h($entry['name']).' '.(self::eligible($cfg,$eid,$local,$entry)?'✓':'–')
                    .' <select name="reference"><option value="0">'.($de?'Neu anlegen':'Create new').'</option>';
                foreach ($cfg['teams'] as $id=>$team) if ($team['active'] || $id===$ref)
                    $html.='<option value="'.$id.'"'.($id===$ref?' selected':'').'>#'.$id.' '.S::h($team['name']).'</option>';
                $html.='</select></label><label><input type="checkbox" name="approve" value="1"> '.($de?'Ausnahme bestätigen':'Approve exception').'</label>'
                    .($ref?'<label><input type="checkbox" name="unlink" value="1"> '.($de?'Lösen':'Unlink').'</label>':'').$save;
            }
        }
        return $html;
    }
}
