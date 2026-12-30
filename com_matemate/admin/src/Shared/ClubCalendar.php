<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\CalendarDates as D;

require_once __DIR__.'/DisplayDate.php';
require_once __DIR__.'/CalendarDates.php';
require_once __DIR__.'/CalendarManagement.php';
require_once __DIR__.'/CalendarEditor.php';
require_once __DIR__.'/CalendarListing.php';

final class ClubCalendar
{
    use CalendarEditor, CalendarListing, CalendarManagement;

    private const DEFAULTS=[
        'level'=>'club district association state federal international',
        'kind'=>'tournament match training evening party assembly board other',
        'team'=>'adults1 u10 u12 u14 u16 u18 u20',
        'audience'=>'all adults youth children seniors beginners advanced'
    ];
    private const STATES=['tentative','confirmed','moved','cancelled'];
    private const META=['description','organiser','location','room','directions','meeting','meettime','deadline','map'];
    private const TABLE='#__matemate_calendar';
    private const CATS='#__matemate_categories';

    public static function migrate(object $db): void
    {
        $db->setQuery('CREATE TABLE IF NOT EXISTS #__matemate_calendar (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, uuid CHAR(36) NOT NULL DEFAULT (UUID()), UNIQUE KEY mm_uuid(uuid), title VARCHAR(190) NOT NULL,
            source_key VARCHAR(64) NULL UNIQUE, payload MEDIUMTEXT NOT NULL, revision INT UNSIGNED NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        $db->setQuery('CREATE TABLE IF NOT EXISTS #__matemate_categories (
            id INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY, uuid CHAR(36) NOT NULL DEFAULT (UUID()), UNIQUE KEY mm_uuid(uuid), title VARCHAR(190) NOT NULL,
            section VARCHAR(190) NOT NULL, payload MEDIUMTEXT NOT NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4')->execute();
        if (!$db->setQuery("SELECT id FROM #__matemate_categories WHERE section='options'")->loadResult()) {
            $db->transactionStart();
            try {
                foreach (self::DEFAULTS as $section=>$keys) foreach (explode(' ',$keys) as $key) {
                    $row=(object)['section'=>$section,'title'=>$key,'payload'=>'{"translate":true}'];
                    $db->insertObject(self::CATS,$row,'id');
                }
                $row=(object)['section'=>'options','title'=>'calendar','payload'=>'{}'];
                $db->insertObject(self::CATS,$row,'id');
                $db->transactionCommit();
            } catch (\Throwable $e) {
                $db->transactionRollback();
                throw $e;
            }
        }
    }

    private static function tr(string $label): string
    {
        return Text::_('COM_MATEMATE_CC_'.strtoupper($label==='date'?'date_check':$label));
    }

    private static function check(bool $valid,string $label='invalid'): void
    {
        if (!$valid) throw new \DomainException(self::tr($label));
    }

    private static function rows(bool $cats=false): array
    {
        $rows=[];
        foreach (S::db()->setQuery('SELECT * FROM '.($cats?self::CATS:self::TABLE))->loadAssocList() as $row) {
            $data=json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR);
            unset($row['payload']);
            $row['id']=(int)$row['id'];
            if ($cats) $data['color']=self::colour($data['color']??'',!empty($data['translate'])?$row['title']:'');
            if ($cats && !empty($data['translate'])) {
                $row['default_key']=$row['title'];
                $row['title']=self::tr($row['title']==='all' && $row['section']==='audience'?'all_ages':$row['title']);
            }
            $rows[$row['id']]=$row+$data;
        }
        if ($cats) uasort($rows,static fn($a,$b)=>($a['position']??0)<=>($b['position']??0));
        return $rows;
    }

    private static function colour(string $value,string $key=''): string
    {
        if (preg_match('/^#[a-fA-F0-9]{6}$/D',$value)) return strtolower($value);
        return match ($key) {
            'training','youth'=>'#218453','evening'=>'#2a69b9','tournament'=>'#ce640c','match'=>'#8050b5',
            'international','federal'=>'#ba343e','board'=>'#90553a',default=>'#697480'
        };
    }

    /** Explicit sort position wins. Prefer the type of activity when positions tie. */
    private static function customColour(mixed $value): string
    {
        self::check(is_string($value) && ($value==='' || preg_match('/^#[a-fA-F0-9]{6}$/D',$value)),'bad_color');
        return strtolower($value);
    }

    private static function eventColour(array $cats,array $ids): string
    {
        $choices=array_filter(array_intersect_key($cats,array_flip($ids)),fn($c)=>empty($c['disabled']));
        $rank=fn($c)=>[(int)($c['position']??0),$c['section']==='kind'?0:1,$c['id']];
        uasort($choices,fn($a,$b)=>$rank($a)<=>$rank($b));
        return reset($choices)['color']??self::colour('');
    }

    private static function categories(bool $active=false): array
    {
        return array_filter(self::rows(true),fn($c)=>$c['section']!=='options' && (!$active || empty($c['disabled'])));
    }

    private static function options(): array
    {
        foreach (self::rows(true) as $row) if ($row['section']==='options') return $row+['feeds'=>1,'archive'=>1,'home'=>0,'page_size'=>'12','custom_size'=>12];
        throw new \RuntimeException(self::tr('invalid'));
    }

    public static function filterOptions(bool $sections,string $group=''): array
    {
        Factory::getApplication()->getLanguage()->load('com_matemate',JPATH_ADMINISTRATOR);
        $out=[];
        if (in_array($group,['season','squad'],true)) {
            $db=S::db();
            $kind=$group==='season'?'season':'team';
            $user=Factory::getApplication()->getIdentity();
            if (!$user->authorise('core.admin','com_matemate') && !Rights::allows($user,'O01')) return [];
            foreach ($db->setQuery('SELECT uuid,title FROM #__matemate_club_records WHERE kind='.$db->quote($kind).' ORDER BY title')->loadAssocList() as $item)
                $out[$item['uuid']]=$item['title'].' · '.substr($item['uuid'],0,8);
            return $out;
        }
        return self::categoryLabels($sections,$group);
    }

    public static function categoryLabels(bool $sections=false,string $group=''): array
    {
        $out=[];
        foreach (self::categories(true) as $id=>$row) {
            if ($group!=='' && $row['section']!==$group) continue;
            $section=self::section($row['section']);
            if ($sections) $out[$row['section']]=$section;
            else $out[$id]=$group!==''?$row['title']:$section.' · '.$row['title'];
        }
        return $out;
    }

    public static function usesTemplate(int $id): bool
    {
        foreach (self::rows() as $row) if (($row['template']??0)===$id) return true;
        return false;
    }

    private static function can(string $right,array $e=[]): bool
    {
        $user=Factory::getApplication()->getIdentity();
        $ctx=['owner'=>$e['owner']??(int)$user->id,'draft'=>($e['visibility']??'draft')==='draft',
              'public'=>($e['visibility']??'')==='public','internal'=>in_array($e['visibility']??'',['groups','registered','team'],true)];
        if (!empty($e['youth'])) $ctx['area']=1;
        elseif (!empty($e['id'])) $ctx['calendar']=$e['id'];
        foreach (['team','season'] as $scope) if (!empty($e[$scope.'_id'])) $ctx[$scope]=(int)$e[$scope.'_id'];
        return Rights::allows($user,$right,$ctx);
    }

    public static function canManage(): bool
    {
        foreach (['H04','H17','H18','H23','H24'] as $code) if (self::can($code) || self::can($code,['youth'=>1])) return true;
        foreach (self::rows() as $e) if (self::editable($e)) return true;
        return false;
    }

    private static function visible(array $e,bool $feed): bool
    {
        if (!empty($e['youth']) && method_exists(Rights::class,'youth') && !empty(Rights::youth()['private']) && $e['visibility']==='public') return false;
        if ($e['visibility']==='public') return self::can('H01',$e);
        $u=Factory::getApplication()->getIdentity();
        if (in_array($e['visibility'],['registered','team'],true)) {
            if ($feed || $u->guest || !empty($u->block) || !self::can('H02',$e)
                || !preg_match('/^match:([1-9][0-9]*)$/D',$e['source_key']??'',$match)) return false;
            return $e['visibility']==='registered' || self::matchMember((int)$match[1],(int)$u->id);
        }
        return !$feed && !$u->guest && $e['visibility']==='groups' && self::can('H02',$e)
            && (bool)array_intersect($u->getAuthorisedGroups(),$e['groups']);
    }

    /** Never infer membership from names, a captain title or an ambiguous profile link. */
    private static function matchMember(int $fixture,int $uid): bool
    {
        if ($uid<1) return false;
        $ids=$owners=[];
        $db=S::db();
        foreach ($db->setQuery("SELECT payload FROM #__matemate_club_records WHERE kind='account'")->loadColumn() as $raw) {
            $link=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
            if (!empty($link['revoked'])) continue;
            $owners[$link['player']][]=$link['user'];
            if ($link['user']===$uid) $ids[]=$link['player'];
        }
        if (count($ids)!==1 || $owners[$ids[0]]!==[$uid]) return false;
        $match=$db->setQuery("SELECT payload FROM #__matemate_club_records WHERE kind='fixture' AND id=$fixture")->loadResult();
        $entry=(int)(json_decode($match?:'{}',true)['entry']??0);
        $raw=$db->setQuery("SELECT payload FROM #__matemate_club_records WHERE kind='entry' AND id=$entry")->loadResult();
        $row=json_decode($raw?:'{}',true,64,JSON_THROW_ON_ERROR);
        return empty($row['archived']) && isset($row['roster'][$ids[0]]);
    }

    private static function editable(array $e): bool
    {
        // A tightened youth policy must still allow an authorised administrator
        // or board member to withdraw an earlier public release.
        if (!empty($e['youth']) && $e['visibility']==='public' && method_exists(Rights::class,'youth')
            && !empty(Rights::youth()['private'])) return self::areaChange($e) && self::can('H03',$e);
        return self::can('H05',$e) && ($e['visibility']==='draft'?self::can('H03',$e):self::visible($e,false));
    }

    private static function areaChange(array $e): bool
    {
        return Rights::allows(Factory::getApplication()->getIdentity(),'H22',['areaChange'=>true])
            && self::can('H22',$e) && self::can('H05',$e);
    }

    private static function clean(mixed $value,int $limit=190): string
    {
        self::check(is_string($value) && (bool)preg_match('/\A[^\x00-\x08\x0b\x0c\x0e-\x1f<>]{0,'.$limit.'}\z/u',$value));
        return trim($value);
    }

    private static function url(string $url): string
    {
        self::check((bool)filter_var($url,FILTER_VALIDATE_URL) && preg_match('~^https?://~i',$url) && !isset(parse_url($url)['user']));
        return $url;
    }

    private static function links(array $items): array
    {
        $links=[];
        foreach ($items as $item) {
            $label=self::clean($item['label']??'');
            $url=self::clean($item['url']??'',2048);
            if ($url==='' && $label==='') continue;
            self::check($label!=='');
            $links[]=['label'=>$label,'url'=>self::url($url),'season'=>self::clean($item['season']??'')];
        }
        return $links;
    }

    private static function snapshot(string $id,string $old): string
    {
        if ($id==='keep') return $old;
        if ($id==='home') $id=(string)self::options()['home'];
        if (!$id || $id==='custom') return '';
        self::check(self::can('I01'));
        return Venues::resolve(['mode'=>'saved','id'=>$id]);
    }

    private static function parts(array $data,array $e): array
    {
        $old=array_column($e['parts']??[],null,'uid');
        $parts=[];
        $batch=null;
        foreach ($data['parts']??[] as $raw) {
            $uid=$raw['uid']??'';
            self::check(!$uid || (isset($old[$uid]) && !isset($parts[$uid])));
            $uid=$uid?:bin2hex(random_bytes(12));
            $part=['uid'=>$uid];
            foreach (['start','end','time','until','label','place','status','note'] as $key) $part[$key]=self::clean($raw[$key]??'',2000);
            if (!empty($raw['all_day'])) $part['time']=$part['until']='';
            $automatic=!$part['end'] || !empty($raw['auto_end']);
            if ($automatic) {
                $part['end']=$part['start'];
                if ($part['until']!=='' && $part['until']<$part['time'])
                    $part['end']=D::local($part['start'])->modify('+1 day')->format('Y-m-d');
            }
            $start=D::local($part['start'],$part['time']);
            $end=D::local($part['end'],$part['until']);
            self::check($part['until'] ? ($part['time']!=='' && $end>$start) : $part['end']>=$part['start'],'date');
            $timing=['start'=>true,'end'=>true,'time'=>true,'until'=>true];
            $changed=!isset($old[$uid]) || array_intersect_key($part,$timing)!==array_intersect_key($old[$uid],$timing);
            if ($changed && $automatic && $part['until'] && D::minutes($part)>16*60)
                self::check(!empty($raw['confirm_long']),'long');
            self::check(!$part['status'] || in_array($part['status'],self::STATES,true));
            if (isset($raw['venue']) && !in_array($raw['venue'],['custom','keep'],true)) $part['place']='';
            $part['snapshot']=self::snapshot($raw['venue']??'keep',$old[$uid]['snapshot']??'');
            $color=self::customColour($raw['color']??($old[$uid]['color']??''));
            if ($color!=='' || isset($old[$uid]['color'])) $part['color']=$color;
            if ($changed || isset($old[$uid]['auto_end'])) $part['auto_end']=$automatic;
            if ($part!==($old[$uid]??null)) {
                if (($old && $changed) || $part['status']==='moved' || ($old[$uid]['status']??'')==='moved') self::check(self::can('H08',$e));
                if (!empty($e['recurring'])) self::check(self::can('H12',$e));
                if ($part['status']==='cancelled' || ($old[$uid]['status']??'')==='cancelled') self::check(self::can('H09',$e));
            }
            if (!empty($raw['scope'])) {
                self::check(!$batch && isset($old[$uid]) && !empty($e['recurring']) && !empty($raw['confirm_scope'])
                    && in_array($raw['scope'],['all','following'],true) && self::can('H13',$e) && self::can('H08',$e) && self::can('H12',$e));
                $batch=[$uid,$raw['scope']];
            }
            $parts[$uid]=$part;
        }
        if ($batch) self::applyTimes($parts,$old,...$batch);
        if (array_diff_key($old,$parts)) self::check(self::can('H09',$e) && empty($e['recurring']));
        self::check((bool)$parts,'date');
        if (!empty($data['repeat'])) {
            self::check(!$old && count($parts)===1 && self::can('H11',$e));
            if (($data['limit_mode']??'')==='through') self::check(!empty($data['through']),'date');
            return D::repeat(reset($parts),$data['repeat'],(int)($data['count']??0),(int)($data['interval']??1),
                ($data['limit_mode']??'')==='through'?($data['through']??''):'');
        }
        return array_values($parts);
    }

    /** Keep overrides, explicit edits, past dates and subscription UIDs intact. */
    private static function applyTimes(array &$parts,array $old,string $uid,string $scope): void
    {
        $from=$old[$uid];
        $to=$parts[$uid];
        $today=(new \DateTimeImmutable('now',D::zone()))->format('Y-m-d H:i');
        self::check($from['start'].' '.($from['time']?:'00:00')>$today && $from['start']===$to['start']);
        self::check($to['start'].' '.($to['time']?:'00:00')>$today,'date');
        $days=fn($p)=>D::local($p['start'])->diff(D::local($p['end']))->days;
        $reference=$days($from);
        $duration=$days($to);
        foreach ($old as $key=>$part) {
            if ($key===$uid || $part['start'].' '.($part['time']?:'00:00')<=$today
                || ($scope==='following' && $part['start']<$from['start']) || $part!==($parts[$key]??null)
                || $part['status'] || $part['place'] || $part['snapshot'] || $part['note'] || $part['label']
                || $part['time']!==$from['time'] || $part['until']!==$from['until'] || $days($part)!==$reference) continue;
            if (($from['color']??'')!==($to['color']??'') && ($part['color']??'')===($from['color']??'')) $part['color']=$to['color']??'';
            $part['time']=$to['time'];
            $part['until']=$to['until'];
            $part['auto_end']=$to['auto_end']??false;
            $part['end']=D::local($part['start'])->modify("+$duration days")->format('Y-m-d');
            self::check($part['start'].' '.($part['time']?:'00:00')>$today,'date');
            D::local($part['start'],$part['time']);
            D::local($part['end'],$part['until']);
            $parts[$key]=$part;
        }
    }

    private static function category(array $data,int $id): void
    {
        $db=S::db();
        $old=self::categories()[$id]??[];
        self::check(!$id || $old!==[]);
        $section=$old['section']??self::clean(($data['custom']??'')?:($data['section']??''));
        self::check($section!=='' && $section!=='options' && self::can($section==='team'?'H18':'H17'));
        if (!empty($data['remove'])) {
            foreach (self::rows() as $e) self::check(!in_array($id,$e['categories'],true),'used');
            $db->setQuery('DELETE FROM #__matemate_categories WHERE id='.$id)->execute();
            return;
        }
        $title=self::clean($data['title']??'');
        self::check($title!=='');
        $links=$old['links']??[];
        if (self::can('H19')) $links=self::links($data['links']??[]);
        $color=self::clean($data['color']??$old['color']??self::colour(''));
        $color=self::customColour($color);
        $extra=['color'=>$color,'links'=>$links,'position'=>(int)($data['position']??0),'disabled'=>!empty($data['disabled'])];
        if (!empty($old['translate']) && $title===$old['title']) {
            $title=$db->setQuery('SELECT title FROM #__matemate_categories WHERE id='.$id)->loadResult();
            $extra['translate']=true;
        }
        $row=(object)compact('title','section');
        $row->payload=json_encode($extra,JSON_THROW_ON_ERROR);
        if ($id) {
            $row->id=$id;
            $db->updateObject(self::CATS,$row,'id');
        } else $db->insertObject(self::CATS,$row,'id');
    }

    public static function teamCategories(): array
    {
        return array_column(array_filter(self::categories(true),fn($c)=>$c['section']==='team'),'title','id');
    }

    private static function matchCandidate(array $e): bool
    {
        return !$e['source_key'] && empty($e['recurring']) && count($e['parts'])===1
            && self::editable($e) && self::can('H15',$e);
    }

    public static function matchOptions(): array
    {
        $out=[];
        foreach (self::rows() as $id=>$e) {
            if (self::matchCandidate($e)) $out[$id]=$e['title'].' · '.DisplayDate::compact($e['parts'][0]['start']);
        }
        return $out;
    }

    public static function fixtureCategories(int $teamCategory): array
    {
        $map=[];
        foreach (S::db()->setQuery('SELECT id,section,title,payload FROM '.self::CATS.' ORDER BY id')->loadAssocList() as $row) {
            $options=json_decode($row['payload'],true,32,JSON_THROW_ON_ERROR);
            if (empty($options['disabled'])) $map[$row['section']][$row['title']]=(int)$row['id'];
        }
        $ids=[$map['kind']['match']??0,$map['level']['club']??0];
        $team=array_search($teamCategory,$map['team']??[],true);
        if ($team!==false) {
            $ids[]=$teamCategory;
            if (preg_match('/^u(8|10|12|14|16|18|20)$/iD',$team)) $ids[]=$map['audience']['youth']??0;
        }
        return array_values(array_filter($ids));
    }

    /**
     * Called only by the authorised squad transaction. Rebuild the public fields from
     * scratch so a previously linked manual event cannot leak old notes or contacts.
     */
    public static function projectFixture(int $matchId,int $calendarId,array $categories,array $data): int
    {
        $db=S::db();
        $source='match:'.$matchId;
        $row=$db->setQuery('SELECT * FROM '.self::TABLE.' WHERE source_key='.$db->quote($source).' FOR UPDATE')->loadObject();
        self::check($matchId>0 && (!$calendarId || ($row && (int)$row->id===$calendarId)));
        $old=$row?json_decode($row->payload,true,32,JSON_THROW_ON_ERROR):[];
        $part=array_intersect_key($data,array_flip(['start','end','time','until']))+[
            'uid'=>$old['parts'][0]['uid']??bin2hex(random_bytes(12)),'label'=>'','place'=>'','note'=>'','status'=>'','snapshot'=>''
        ];
        $start=D::local($part['start'],$part['time']);
        if ($part['until']!=='') self::check(D::local($part['end'],$part['until'])>$start,'date');
        self::check(in_array($data['visibility'],['public','draft','registered','team'],true)
            && in_array($data['status'],self::STATES,true));
        $e=['owner'=>$old['owner']??(int)Factory::getApplication()->getIdentity()->id,'groups'=>[],
            'youth'=>$data['youth'],'visibility'=>$data['visibility'],'status'=>$data['status'],
            'links'=>self::links($data['links']),'contact'=>'','template'=>0,'parts'=>[$part],'external'=>false,
            'recurring'=>false,'season'=>$data['season'],'snapshot'=>$data['snapshot'],'location'=>$data['location'],
            'room'=>$data['room'],'description'=>$data['description'],'color'=>self::customColour($data['color']),
            'unknownTime'=>$part['time']==='','unknownEnd'=>$part['until']==='',
            'short_title'=>$old['short_title']??'','categories'=>$categories]+array_fill_keys(self::META,'');
        $title=self::clean($data['title'],400);
        if (mb_strlen($title)>190) {
            $e['parts'][0]['label']=mb_substr($title,190);
            $title=mb_substr($title,0,190);
        }
        if ($row && $old===$e && $row->title===$title) return (int)$row->id;
        $save=(object)['title'=>$title,'source_key'=>$source,'revision'=>1+(int)($row->revision??0),
            'payload'=>json_encode($e,JSON_THROW_ON_ERROR)];
        if ($row) {
            $save->id=(int)$row->id;
            $db->updateObject(self::TABLE,$save,'id',true);
        } else $db->insertObject(self::TABLE,$save,'id');
        return (int)$save->id;
    }

    /** Called within the authorised match write transaction. Never accept the match id from calendar POST. */
    public static function syncMatch(int $matchId,int $calendarId,int $categoryId,array $data): int
    {
        $db=S::db();
        $source='match:'.$matchId;
        $old=self::rows()[$calendarId]??[];
        $linked=($old['source_key']??null)===$source;
        self::check($matchId>0 && (!$calendarId || ($old && ($linked || self::matchCandidate($old)))));
        $e=$old?:['owner'=>(int)Factory::getApplication()->getIdentity()->id,'youth'=>!empty($data['youth']),
            'visibility'=>'draft','groups'=>[],'links'=>[],'contact'=>'','template'=>0,'parts'=>[],'external'=>false,
            'recurring'=>false]+array_fill_keys(self::META,'');
        $e+=array_intersect_key($data,['team_id'=>true,'season_id'=>true]);
        $visibility=$data['visibility']??'draft';
        $status=$data['status']??'confirmed';
        self::check(in_array($visibility,['draft','public'],true) && in_array($status,self::STATES,true));
        $links=self::links($data['links']??[]);
        $allowed=($old?self::editable($e):self::can('H04',$e)) && self::can('H15',$e)
            && ($e['youth']===!empty($data['youth'])) && isset(self::teamCategories()[$categoryId])
            && (!$old || self::can('H08',$e))
            && ($links===$e['links'] || self::can('H20',$e))
            && (!in_array('cancelled',[$status,$old['status']??''],true) || self::can('H09',$e))
            && ($visibility===$e['visibility'] || (self::can('H22',$e) && ($e['visibility']==='draft' || self::can('H07',$e))))
            && ($visibility==='draft' || (self::can('H06',$e) && (!$e['youth'] || empty(Rights::youth()['private']))));
        if (!$allowed) {
            // An authorised match change must never leave a stale public projection online.
            self::check($linked);
            $e['visibility']='draft';
            $e['groups']=[];
            $e['pending_sync']=true;
        } else {
            unset($e['pending_sync']);
            $e['title']=self::clean($data['title']??'');
            self::check($e['title']!=='','required');
            $e['visibility']=$visibility;
            $e['groups']=[];
            $e['links']=$links;
            $e['status']=$status;
            $e['snapshot']=$data['snapshot']??'';
            foreach (['location','room','season'] as $field) $e[$field]=self::clean($data[$field]??'');
            $categories=self::categories();
            $e['categories']=[$categoryId];
            foreach ($old['categories']??[] as $id) if (($categories[$id]['section']??'')!=='team') $e['categories'][]=$id;
            $part=['uid'=>$old['parts'][0]['uid']??'','venue'=>'0']+array_intersect_key($data,array_flip(['start','end','time','until']));
            $e['parts']=self::parts(['parts'=>[$part]],$e);
        }
        unset($e['team_id'],$e['season_id']);
        $row=(object)['title'=>$e['title'],'source_key'=>$source,'revision'=>1+(int)($old['revision']??0)];
        unset($e['uuid'],$e['title'],$e['source_key'],$e['revision'],$e['id']);
        $row->payload=json_encode($e,JSON_THROW_ON_ERROR);
        if ($calendarId) {
            $row->id=$calendarId;
            $db->updateObject(self::TABLE,$row,'id',true);
        } else $db->insertObject(self::TABLE,$row,'id');
        return (int)$row->id;
    }

    /** Internal organisation only. Do not advance the public ICS revision. */
    private static function archiveSelection(object $db,array $data): void
    {
        $ids=$data['selected']??[];
        self::check(is_array($ids) && $ids && count($ids)<=100 && in_array($data['action']??'',['archive','restore'],true));
        $archive=$data['action']==='archive';
        $db->transactionStart();
        try {
            $rows=self::rows();
            foreach ($ids as $id=>$rev) {
                $e=$rows[$id]??null;
                self::check($e && self::editable($e) && is_scalar($rev) && (string)$e['revision']===(string)$rev,'stale');
                self::check(!str_starts_with($e['source_key']??'','match:') && (bool)($e['archived']??false)!==$archive);
                $flag=$archive?1:0;
                $db->setQuery("UPDATE #__matemate_calendar SET payload=JSON_SET(payload,'$.archived',$flag) WHERE id=".(int)$id
                    ." AND revision=".(int)$rev." AND COALESCE(JSON_EXTRACT(payload,'$.archived'),0)=".(1-$flag))->execute();
                self::check($db->getAffectedRows()===1,'stale');
            }
            $db->transactionCommit();
        } catch (\Throwable $error) {
            $db->transactionRollback();
            throw $error;
        }
    }

    public static function manage(string $task,object $input): void
    {
        $post=$input->post;
        $db=S::db();
        $id=$post->getInt('calendar_id',0);
        $data=$post->get('cc',[],'raw');
        if (isset($data['parts_json'])) {
            self::check(is_string($data['parts_json']) && !isset($data['parts']));
            $data['parts']=json_decode($data['parts_json'],true,5);
            self::check(is_array($data['parts']) && count($data['parts'])<=366);
            foreach ($data['parts'] as $raw) self::check(is_array($raw) && !array_filter($raw,fn($v)=>!is_string($v)));
        }
        self::check(is_array($data) && !empty($data['complete']));
        foreach (['groups','categories','parts','links'] as $field) if (isset($data[$field])) self::check(is_array($data[$field]));
        if ($task==='calendar_archive') {
            self::archiveSelection($db,$data);
            return;
        }
        if ($task==='calendar_category') {
            self::category($data,$id);
            return;
        }
        if ($task==='calendar_options') {
            $opts=self::options();
            self::check(self::can('H23') || self::can('H24'));
            if (self::can('H23')) $opts['feeds']=(int)!empty($data['feeds']);
            if (self::can('H24')) {
                $size=(string)($data['page_size']??$opts['page_size']);
                self::check(in_array($size,['6','12','20','25','50','100','all','custom'],true));
                $number=filter_var($data['custom_size']??$opts['custom_size'],FILTER_VALIDATE_INT);
                if ($size==='custom') self::check($number>0 && $number<=10000);
                $opts['page_size']=$size;
                $opts['custom_size']=$number>0 && $number<=10000?$number:12;
                $opts['archive']=(int)!empty($data['archive']);
                $opts['home']=(int)($data['home']??0);
            }
            $row=(object)['id'=>$opts['id'],'payload'=>json_encode(array_intersect_key($opts,array_flip(['feeds','archive','home','page_size','custom_size'])),JSON_THROW_ON_ERROR)];
            $db->updateObject(self::CATS,$row,'id');
            return;
        }
        $old=self::rows()[$id]??[];
        self::check(!$id || ($old && self::editable($old) && (int)$old['revision']===$post->getInt('revision')),'stale');
        if (str_starts_with($old['source_key']??'','match:')) {
            // The match controls its own projection. Only its local display label is editable here.
            self::check($task==='calendar_short' && self::can('H15',$old)
                && ($old['visibility']==='draft' || self::can('H06',$old)));
            if (isset($data['color'])) $old['color']=self::customColour($data['color']);
            $old['short_title']=self::clean($data['short_title']??'');
            $row=(object)['id'=>$id,'title'=>$old['title'],'source_key'=>$old['source_key'],'revision'=>(int)$old['revision']+1];
            unset($old['uuid'],$old['title'],$old['source_key'],$old['revision'],$old['id']);
            $row->payload=json_encode($old,JSON_THROW_ON_ERROR);
            $db->updateObject(self::TABLE,$row,'id',true);
            return;
        }
        if ($task==='calendar_delete') {
            self::check($id && self::can('H10',$old) && ($old['visibility']==='draft' || self::can('H07',$old)));
            $db->setQuery('DELETE FROM #__matemate_calendar WHERE id='.$id)->execute();
            return;
        }
        if ($task==='calendar_generate') {
            self::check($id && self::can('H16',$old) && !$old['source_key'] && !empty($old['template']));
            $first=$old['parts'][0];
            $tid=TemplateDesk::generate($old['template'],$first['start'],$first['time'],$first['snapshot']?:$old['snapshot'],'calendar-'.$id);
            self::check($tid>0);
            $db->setQuery("UPDATE #__matemate_calendar SET revision=revision+1,source_key='tournament:$tid' WHERE id=$id")->execute();
            return;
        }
        self::check($task==='calendar_save');
        $e=$old?:['owner'=>(int)Factory::getApplication()->getIdentity()->id,'youth'=>!empty($data['youth']),
            'visibility'=>'draft','groups'=>[],'links'=>[],'contact'=>'','template'=>0,'source_key'=>null,'snapshot'=>'','parts'=>[]];
        self::check($id || self::can('H04',$e));
        if (isset($data['youth'])) self::check(in_array($data['youth'],[0,1,'0','1',false,true],true));
        if ($id && isset($data['youth']) && !empty($data['youth'])!==(bool)$old['youth']) {
            self::check(self::areaChange($old) && in_array($data['confirm_area']??null,[1,'1'],true),'confirm_area');
            $e['youth']=!empty($data['youth']);
            self::check(self::areaChange($e) && self::can('H04',$e));
            self::check($old['visibility']==='draft' || self::can('H07',$old));
            $e['area_history'][]=['from'=>(bool)$old['youth'],'to'=>$e['youth'],
                'user'=>(int)Factory::getApplication()->getIdentity()->id,'utc'=>gmdate('c')];
        }
        $e['title']=self::clean($data['title']??'');
        $color=self::customColour($data['color']??($old['color']??''));
        if ($color!=='' || isset($e['color'])) $e['color']=$color;
        $short=self::clean($data['short_title']??'');
        if ($short!=='' || isset($e['short_title'])) $e['short_title']=$short;
        foreach (self::META as $key) $e[$key]=self::clean($data[$key]??'',5000);
        if ($e['map']) self::url($e['map']);
        $e['season']=self::clean($data['season']??'');
        $e['external']=!empty($data['external']);
        foreach ($data['categories']??[] as $category) self::check(is_scalar($category) && ctype_digit((string)$category));
        $e['categories']=array_values(array_unique(array_map('intval',$data['categories']??[])));
        if ($old && !array_diff($old['categories'],$e['categories']) && !array_diff($e['categories'],$old['categories'])) $e['categories']=$old['categories'];
        self::check($e['categories'] && !array_diff($e['categories'],array_keys(self::categories(true)),$old['categories']??[]),'required');
        if (isset($data['venue']) && !in_array($data['venue'],['custom','keep'],true)) $e['location']='';
        $e['snapshot']=self::snapshot($data['venue']??'keep',$e['snapshot']);
        if (self::can('H20',$e)) $e['links']=self::links($data['links']??[]);
        if (self::can('H21',$e)) $e['contact']=self::clean($data['contact']??'');
        if (self::can('H16',$e)) {
            $e['template']=(int)($data['template']??$e['template']);
            self::check(!$e['template'] || isset(TemplateDesk::options()[$e['template']]));
        }
        $source=($data['source']??'')?:null;
        if ($source!==$e['source_key']) {
            self::check(self::can('H15',$e) && (!$id || self::can('H08',$e)));
            if ($source) {
                self::check(isset(self::sources()[$source]));
                self::check(!$db->setQuery('SELECT id FROM #__matemate_calendar WHERE source_key='.$db->quote($source))->loadResult(),'used');
            }
            $e['source_key']=$source;
        }
        if (!empty($data['detach'])) {
            self::check($old && $source && $source===$old['source_key'] && self::can('H15',$e) && self::can('H08',$e));
            $live=self::projection($old);
            self::check(!empty($live['parts']) && count($live['parts'])<=366,'unavailable');
            $e['title']=$e['title']?:$live['title'];
            $e['parts']=$live['parts'];
            foreach ($e['parts'] as &$part) {
                foreach (['label','note','place'] as $name) $part[$name]=self::clean($part[$name],2000);
                unset($part['modified'],$part['end_stamp']);
            }
            unset($part,$e['custom_title']);
            $source=$e['source_key']=null;
            $e['recurring']=false;
        } elseif (!$source) {
            unset($e['custom_title']);
            $e['parts']=self::parts($data,$e);
            $e['recurring']=!empty($e['recurring']) || !empty($data['repeat']);
        } else {
            if (self::can('H15',$e)) $e['custom_title']=$e['title'];
            $e['title']=($e['custom_title']??'')?:((self::projection($e)['title']??null)?:($old['title']??''));
        }
        self::check($e['title']!=='','required');
        $status=$data['status']??'';
        self::check(in_array($status,self::STATES,true));
        if ($status!==($old['status']??'')) {
            foreach (['cancelled'=>'H09','moved'=>'H08'] as $state=>$code)
                if ($status===$state || ($old['status']??'')===$state) self::check(self::can($code,$e));
        }
        $e['status']=$status;
        $visibility=$data['visibility']??$e['visibility'];
        foreach ($data['groups']??[] as $group) self::check(is_scalar($group) && ctype_digit((string)$group));
        $groups=$visibility==='groups'?array_map('intval',$data['groups']??[]):[];
        self::check(in_array($visibility,['draft','public','groups'],true) && ($visibility!=='groups' || ($groups && !array_diff($groups,array_keys(self::groups())))));
        if (!array_diff($groups,$e['groups']) && !array_diff($e['groups'],$groups)) $groups=$e['groups'];
        if ($visibility!==$e['visibility'] || $groups!==$e['groups']) {
            self::check(self::can('H22',$e) && ($e['visibility']==='draft' || self::can('H07',$e)));
            $e['visibility']=$visibility;
            $e['groups']=$groups;
        }
        if (!empty($e['youth']) && method_exists(Rights::class,'youth') && !empty(Rights::youth()['private'])) self::check($visibility!=='public');
        if ($visibility!=='draft') self::check(self::can('H06',$e));
        if (!empty($old['recurring']) && array_diff_key($e,['parts'=>1])!==array_diff_key($old,['parts'=>1])) self::check(self::can('H13',$e));
        $row=(object)['title'=>$e['title'],'source_key'=>$source,'revision'=>1+(int)($old['revision']??0)];
        unset($e['uuid'],$e['title'],$e['source_key'],$e['revision'],$e['id']);
        $row->payload=json_encode($e,JSON_THROW_ON_ERROR);
        if ($id) {
            $row->id=$id;
            $db->updateObject(self::TABLE,$row,'id',true);
        } else $db->insertObject(self::TABLE,$row,'id');
    }
}
