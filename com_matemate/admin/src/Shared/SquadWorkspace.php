<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

require_once __DIR__.'/FixtureClock.php';
require_once __DIR__.'/TeamOrder.php';
require_once __DIR__.'/ClubRanking.php';

/** The public club workflow. League operations have no route from this dispatcher. */
trait SquadWorkspace
{
    use ClubRanking;

    private function value(array $data,string $key,int $limit=190,string $default=''): string
    {
        $raw=$data[$key]??$default;
        $this->check(is_string($raw) || is_int($raw));
        $s=trim((string)$raw);
        $this->check(mb_strlen($s)<=$limit && !preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f<>]/',$s));
        return $s;
    }

    private function number(array $data,string $key,int $max=2147483647): int
    {
        $v=$this->value($data,$key,10);
        $this->check($v==='' || (ctype_digit($v) && (int)$v<=$max));
        return (int)$v;
    }

    private function webLinks(mixed $links): array
    {
        $this->check(is_array($links));
        $out=[];
        foreach ($links as $item) {
            $this->check(is_array($item));
            $label=$this->value($item,'label');
            $url=$this->value($item,'url',2048);
            if ($url==='' && $label==='') continue;
            $this->check($label!=='' && preg_match('~^https://~i',$url) && filter_var($url,FILTER_VALIDATE_URL)
                && !isset(parse_url($url)['user']),'link');
            $out[]=compact('label','url')+['season'=>''];
        }
        return $out;
    }

    private function canPublishNew(): bool
    {
        if ($this->can('O34') || $this->youthGrant('O34')) return true;
        if (!$this->can('O29')) return false;
        // Preview the same restricted appointment that is checked again after insertion.
        $scope=['team'=>PHP_INT_MAX,'season'=>PHP_INT_MAX];
        $bindings=Rights::bindings()??[];
        $bindings[]=['role'=>9,'user'=>(int)$this->user->id,'selfManaged'=>true,'automatic'=>true,
            'team'=>[PHP_INT_MAX],'season'=>[PHP_INT_MAX]];
        return (bool)Rights::sources($this->user,'O34',$scope,$bindings);
    }

    private function leaders(): array
    {
        return array_column($this->db->setQuery('SELECT id,name FROM #__users WHERE block=0 ORDER BY name,id')->loadAssocList(),'name','id');
    }

    private function choices(array $e,bool $filters=false): array
    {
        $this->demand('O04',$e);
        $inactive=$this->can('B20');
        $list=[];
        $sql='SELECT id,first_name,last_name,dwz,active'.($filters?',birth_year,gender':'').' FROM #__matemate_players ORDER BY dwz DESC,last_name,first_name,id';
        foreach ($this->db->setQuery($sql)->loadAssocList() as $p) {
            $id=(int)$p['id'];
            if (!$p['active'] && !$inactive && !isset($e['roster'][$id])) continue;
            $list[$id]=['name'=>trim($p['first_name'].' '.$p['last_name']),'active'=>(bool)$p['active'],'dwz'=>(int)$p['dwz']];
            if ($filters) $list[$id]+=['year'=>(int)$p['birth_year'],'gender'=>$p['gender']];
        }
        return $list;
    }

    private function clubEntries(): array
    {
        $entries=[];
        foreach ($this->rows['entry']??[] as $id=>$row) {
            if (!$this->can('O03',$row)) continue;
            $team=$this->get('team',$row['team']);
            if (empty($row['simple'])) {
                $row['title']=$row['clubTitle']??$team['title'];
                foreach (['captain','deputy'] as $role) {
                    if (!isset($row['delegation'][$role])) $row[$role]=0;
                }
                foreach ($row['leaders']??[] as $l) {
                    if (!empty($l['revoked']) || $l['start']>gmdate('Y-m-d') || $l['end']<gmdate('Y-m-d')) continue;
                    foreach (['captain','deputy'] as $role) {
                        if (!isset($row['delegation'][$role]) && !empty($l['accounts'][$role])) $row[$role]=$l['accounts'][$role];
                    }
                }
            }
            $row+=['youth'=>(int)$team['youth'],'archived'=>$row['stage']==='closed','captain'=>0,'deputy'=>0,
                'competition'=>'','clock'=>'','time'=>'','boards'=>0,'venue'=>0,'category'=>0,'description'=>'',
                'visibility'=>'none','colour'=>'','links'=>[],'roster'=>[]];
            foreach ($row['roster'] as &$player) $player+=['role'=>'','order'=>0,'dwz'=>0,'name'=>''];
            unset($player);
            $entries[$id]=$row;
        }
        return $entries;
    }

    private function clubMatches(array $e): array
    {
        $out=[];
        foreach ($this->rows['fixture']??[] as $id=>$m) {
            if ($m['entry']!==$e['id']) continue;
            // RC7 stored the requested visibility even when publication failed or
            // calendar sync was never selected. Trust only the actual linked event.
            if (empty($m['clubFixture'])) {
                $calendar=(int)($m['calendar']??0);
                $raw=$calendar?$this->db->setQuery("SELECT payload FROM #__matemate_calendar WHERE id=$calendar AND source_key='match:$id'")->loadResult():null;
                $event=json_decode($raw?:'{}',true,32,JSON_THROW_ON_ERROR);
                $m['visibility']=($event['visibility']??'')==='public' && empty($event['pending_sync'])
                    && empty($event['archived']) && (bool)($event['youth']??false)===(bool)$e['youth']?'public':'none';
                if (!$raw) $m['calendar']=0;
            }
            $m['state']=match($m['state']){'draft'=>'planned','nominated'=>'confirmed',default=>$m['state']};
            $out[$id]=$m+['meet'=>$m['meeting']??'','meettime'=>$m['meetTime']??'','place'=>$m['location']??'',
                'internal'=>$m['notes']??'','public'=>'','calendar'=>0,'clock'=>'','colour'=>'','room'=>'','round'=>'',
                'time'=>'','travel'=>'','visibility'=>'','duration'=>0,'away'=>0,'venue'=>0,'links'=>[],'snapshot'=>'','available'=>[]];
        }
        uasort($out,fn($a,$b)=>[$a['date'],$a['time'],$a['id']]<=>[$b['date'],$b['time'],$b['id']]);
        return $out;
    }

    public function apply(array $in): int
    {
        $this->check(hash_equals($this->stamp,$this->value($in,'stamp')),'stale');
        $op=$this->value($in,'action113');
        $id=$this->number($in,'entry');
        if ($op==='season') {
            $data=['action113'=>'season','stamp'=>$this->stamp];
            foreach (['title','year','start','end','edit'] as $key) $data[$key]=$this->value($in,$key);
            return $this->applyLeague($data);
        }
        $this->check(in_array($op,['squad','members','lineup','schedule','availability','archive','restore','delete','copy'],true),'denied');
        if (in_array($op,['squad','members','schedule','lineup'],true)) $this->check($this->number($in,'complete')===1);
        $e=$id?($this->clubEntries()[$id]??[]):[];
        $this->check($e || (!$id && $op==='squad'),'denied');
        if ($op==='copy') return $this->carry($e,$in);
        if ($op==='delete') {
            $this->demand('O32',$e);
            $this->check($e['archived'] && $this->number($in,'confirm')===1 && $e['stage']!=='closed');
            $all=$this->rows['entry'];
            unset($all[$id]);
            foreach (TeamOrder::group($all,$e) as $peer=>$item) {
                if ($peer!==$id) $this->check(TeamOrder::valid($all,$item),'ranking');
            }
            $remaining=array_filter($this->rows['entry'],fn($other)=>$other['id']!==$id && $other['team']===$e['team']);
            if (!$remaining) {
                foreach (Rights::bindingsForRestore() as $binding) {
                    $this->check(!in_array($e['team'],$binding['team']??[],true),'frozen');
                }
                $this->db->setQuery('DELETE FROM '.self::TABLE." WHERE kind='team' AND id=".(int)$e['team'])->execute();
            }
            foreach ($this->clubMatches($e) as $m) $this->removeFixture($m);
            $this->db->setQuery('DELETE FROM '.self::TABLE." WHERE kind='entry' AND id=".$id)->execute();
            return 0;
        }
        if ($op==='archive' || $op==='restore') {
            $this->demand('O31',$e);
            $this->check($e['archived']===($op==='restore') && $e['stage']!=='closed');
            $e['archived']=$op==='archive';
            $this->guardBoards($e);
        } else {
            $this->check(empty($e['archived']),'closed');
            if ($op==='squad') $e=$this->settings118($e,$in);
            if ($op==='members') return $this->members118($e,$in);
            if ($op==='schedule') return $this->schedule118($e,$in);
            if ($op==='lineup') return $this->saveBoards($e,$in);
            if ($op==='availability') {
                $this->demand('O10',$e);
                $mid=$this->number($in,'fixture');
                $m=$this->get('fixture',$mid);
                $this->check($m['entry']===$id && $m['state']!=='cancelled' && is_array($in['available']??null));
                foreach ($in['available'] as $pid=>$value) {
                    $this->check(isset($e['roster'][$pid]) && in_array($value,[0,1,2,3,'0','1','2','3'],true));
                    $m['available'][$pid]=(int)$value;
                }
                $this->save('fixture',$m,$op);
                return $id;
            }
        }
        $result=$this->save('entry',$e,$op);
        if ($id) foreach ($this->clubMatches($e) as $m) $this->publishMatch($e,$m);
        return $result;
    }

    private function checkFields(array $data,bool $match): void
    {
        foreach ($match?['time','meettime']:['time'] as $key) {
            $this->check($data[$key]==='' || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$data[$key]));
        }
        $this->check($data['colour']==='' || preg_match('/^#[a-fA-F0-9]{6}$/D',$data['colour']));
        $this->check(($match && $data['visibility']==='') || in_array($data['visibility'],['public','registered','team','none'],true));
    }

    private function delegation(array $scope,int $youth,array $previous=[]): array
    {
        $omit=$previous['omit']??[];
        foreach (['O03','O04','O09','O10','O30','O31','O33','O34','O35','I01'] as $code) {
            $allowed=$code==='I01'?$this->can($code):($scope?$this->can($code,$scope):
                ($youth?$this->youthGrant($code):$this->can($code)));
            if (!$allowed) $omit[]=$code;
        }
        return ['omit'=>array_values(array_unique($omit)),'selfManaged'=>!empty($previous['selfManaged'])];
    }

    private function settings118(array $old,array $in): array
    {
        $season=$old['season']??$this->number($in,'season');
        $this->get('season',$season);
        $youth=$old['youth']??$this->number($in,'youth',1);
        if ($old) {
            $this->demand('O30',$old);
            $this->check(!isset($in['season']) || $this->number($in,'season')===$season);
            $this->check(!isset($in['youth']) || $this->number($in,'youth')===$youth);
        } else {
            $this->check($youth?($this->youthGrant('O29') && $this->youthGrant('O01')):$this->can('O29'),'denied');
        }
        $e=compact('season','youth')+$old+['stage'=>'active','versions'=>[],'roster'=>[],'archived'=>false,
            'simple'=>!$old,'captain'=>0,'deputy'=>0,'category'=>0,'venue'=>0,'visibility'=>'none'];
        foreach (['title','competition','clock','time','colour'] as $key) $e[$key]=$this->value($in,$key);
        $this->check($e['title']!=='');
        if (empty($e['simple'])) $e['clubTitle']=$e['title'];
        $e['description']=$this->value($in,'description',5000);
        $e['boards']=$this->number($in,'boards',100)?:8;
        $e['links']=$this->webLinks($in['links']??[]);
        $e['venue']=$this->number($in,'venue');
        if ($e['venue'] && $e['venue']!==($old['venue']??0)) {
            $this->demand('I01');
            Venues::resolve(['mode'=>'saved','id'=>$e['venue']]);
        }
        $e['category']=$this->number($in,'category');
        if ($e['category'] && $e['category']!==($old['category']??0)) $this->check(isset(ClubCalendar::teamCategories()[$e['category']]));
        $e['visibility']=$this->value($in,'visibility',12,$e['visibility']);
        $this->checkFields($e,false);
        $this->setRanking($e,$old,$in);
        $manager=$old?$this->can('O02',$old):($youth?$this->youthGrant('O02'):$this->can('O02'));
        foreach (['captain','deputy'] as $role) {
            if (!isset($in[$role])) continue;
            $uid=$this->number($in,$role);
            if ($uid===$e[$role]) continue;
            $this->check($manager && (!$uid || isset($this->leaders()[$uid])),'denied');
            $e[$role]=$uid;
            // Replace this slot alone. RC7 appointments in the other slot retain their
            // original grant flag, lifetime and omissions, including future appointments.
            $e['delegation'][$role]=$this->delegation($old,$youth);
        }
        if (!$old) {
            if (!$manager) {
                $e['captain']=(int)$this->user->id;
                $e['selfManaged']=true;
            }
            $e['team']=$this->save('team',['title'=>$e['title'],'youth'=>$youth,'number'=>1,'age'=>$e['age'],'links'=>[]],'squad');
            if (!$manager) $this->refreshGrants($e);
        }
        $this->check(!$e['captain'] || $e['captain']!==$e['deputy']);
        if (!empty($in['pageOptions'])) {
            $this->demand('O34',$e);
            $e['publishPage']=$this->number($in,'publishPage',1);
            foreach (['publicRoster','publicCaptain'] as $key) $e[$key]=$e['publishPage']?$this->number($in,$key,1):0;
        } elseif (!empty($old['publishPage'])) {
            $this->demand('O34',$e);
        }
        if (isset($in['audience'])) {
            $e['audience']=$this->number($in,'audience');
            if ($e['audience']!==($old['audience']??0)) {
                $this->demand('O34',$e);
                $this->check(!$e['audience'] || isset(ClubCalendar::categoryLabels(false,'audience')[$e['audience']]));
            }
        }
        if ($e['visibility']!==($old['visibility']??'none')) $this->demand('O34',$e);
        return $e;
    }

    /** Test derived permissions against the pending appointment under the same write lock. */
    private function refreshGrants(array $e): void
    {
        $rows=[];
        foreach ([...array_values($this->rows['entry']??[]),$e] as $entry)
            $rows[]=['kind'=>'entry','payload'=>json_encode($entry,JSON_THROW_ON_ERROR)];
        Rights::clearAppointments($rows);
    }

    private function members118(array $e,array $in): int
    {
        $choices=$this->choices($e);
        foreach (['players','role','order'] as $key) $this->check(is_array($in[$key]??[]));
        $roster=[];
        foreach ($in['players']??[] as $pid) {
            $this->check((is_string($pid) || is_int($pid)) && isset($choices[$pid]) && !isset($roster[$pid]));
            $role=$this->value($in['role']??[],(string)$pid);
            $this->check(in_array($role,['','regular','reserve'],true));
            $order=$this->number($in['order']??[],(string)$pid);
            $roster[$pid]=compact('role','order')+$choices[$pid];
        }
        uasort($roster,fn($a,$b)=>($a['order']?:PHP_INT_MAX)<=>($b['order']?:PHP_INT_MAX));
        $e['roster']=$roster;
        $this->check(TeamOrder::valid($this->rows['entry'],$e),'ranking');
        $this->guardBoards($e);
        return $this->save('entry',$e,'members');
    }

    private function carry(array $old,array $in): int
    {
        $this->demand('O30',$old);
        $this->demand('O29',$old);
        $season=$this->number($in,'season');
        $this->get('season',$season);
        foreach ($this->rows['entry'] as $row) $this->check($row['team']!==$old['team'] || $row['season']!==$season,'duplicate');
        $copy=$in['copy']??[];
        $this->check(is_array($copy));
        $e=['team'=>$old['team'],'season'=>$season,'youth'=>$old['youth'],'stage'=>'active','simple'=>true,
            'archived'=>false,'versions'=>[],'category'=>$old['category'],'boards'=>$old['boards']];
        foreach (['title'=>'','captain'=>0,'deputy'=>0,'venue'=>0,'clock'=>'','time'=>'','competition'=>'','colour'=>'',
            'roster'=>[],'links'=>[],'description'=>'','visibility'=>'none'] as $key=>$default) {
            $e[$key]=!empty($copy[$key])?$old[$key]:$default;
        }
        if (!$this->can('O02',$old)) {
            $e['captain']=(int)$this->user->id;
            $e['deputy']=0;
            $e['selfManaged']=true;
        }
        else {
            foreach (['captain','deputy'] as $role) {
                if (!$e[$role]) continue;
                // Dated RC7 grants cannot become permanent by copying a season.
                if (empty($old['simple']) && !isset($old['delegation'][$role])) {
                    $e[$role]=0;
                    continue;
                }
                $previous=$old['delegation'][$role]??['selfManaged'=>!empty($old['selfManaged'])];
                $e['delegation'][$role]=$this->delegation($old,$old['youth'],$previous);
            }
        }
        if ($e['roster']) $this->demand('O04',$old);
        if ($e['visibility']!=='none') $this->demand('O34',$old);
        $e['title']=$this->value($in,'title')?:$e['title'];
        $this->check($e['title']!=='');
        $this->setRanking($e,[],array_intersect_key($old,array_flip(['age','rankGroup'])));
        return $this->save('entry',$e,'copy');
    }

    private function schedule118(array $e,array $in): int
    {
        $this->demand('O33',$e);
        $this->check(is_array($in['matches']??[]));
        $existing=$this->clubMatches($e);
        foreach ($in['matches']??[] as $row) {
            $this->check(is_array($row));
            $id=$this->number($row,'id');
            $this->check(!$id || isset($existing[$id]));
            $old=$existing[$id]??[];
            unset($existing[$id]);
            if (!empty($row['remove'])) {
                if ($id) $this->removeFixture($old);
                continue;
            }
            $m=['entry'=>$e['id'],'clubFixture'=>true]+$old+['available'=>[],'calendar'=>0];
            foreach (['title','round','date','meet','meettime','room','place','colour'] as $key) $m[$key]=$this->value($row,$key,190,$old[$key]??'');
            $m['clock']=$this->value($row,'clock',190,$old['clock']??$e['clock']);
            if (!$id && !$m['title'] && !$m['date']) continue;
            $this->check($m['title']!=='');
            $this->day($m['date']);
            $m['time']=$this->value($row,'time',5,$old['time']??$e['time']);
            $m['state']=$this->value($row,'state',16,$old['state']??'confirmed');
            $this->check(in_array($m['state'],['planned','confirmed','postponed','cancelled'],true));
            $m['visibility']=$this->value($row,'visibility',12,$old['visibility']??'');
            if ($m['visibility']!==($old['visibility']??'')) $this->demand('O34',$e);
            if (isset($row['short_title']) && $this->can('O34',$e)) {
                $m['short_title']=$this->value($row,'short_title',190);
            }
            foreach (['category'=>'team','audience'=>'audience'] as $key=>$section) {
                if (!isset($row[$key])) continue;
                $choice=$this->number($row,$key);
                if ($choice!==($old[$key]??0)) {
                    $this->demand('O34',$e);
                    $this->check(!$choice || isset(ClubCalendar::categoryLabels(false,$section)[$choice]));
                    $m[$key]=$choice;
                }
            }
            $this->checkFields($m,true);
            $m['durationMode']=$this->value($row,'durationMode',6,isset($row['duration'])?'manual':($old['durationMode']??'auto'));
            $this->check(in_array($m['durationMode'],['auto','manual'],true));
            $m['duration']=$m['durationMode']==='auto'?FixtureClock::estimate($m['clock']):$this->number($row+$old,'duration',1440);
            $m['away']=$this->number($row,'away',1);
            $m['links']=$this->webLinks($row['links']??[]);
            foreach (['travel','internal','public'] as $key) $m[$key]=$this->value($row,$key,4000);
            $venue=$this->number($row,'venue');
            if ($name=$this->value($row,'newvenue')) {
                $this->demand('O35',$e);
                $venue=Venues::save(0,['name'=>$name,'active'=>'1']);
            }
            if ($m['place']!=='') $venue=0;
            elseif (!isset($row['venue']) && !$m['away'] && !$id) $venue=$e['venue'];
            if ($venue && $venue!==($old['venue']??0)) $this->demand('I01');
            $m['venue']=$venue;
            $m['snapshot']=!$venue?'':($venue===($old['venue']??0)?$old['snapshot']:Venues::resolve(['mode'=>'saved','id'=>$venue]));
            if ($id && ($old['date']!==$m['date'] || $old['time']!==$m['time']
                || ($old['state']!=='cancelled' && $m['state']==='cancelled'))) {
                if (($old['lineupView']??'none')!=='none') $this->demand('O34',$e);
                $m['previous'][]=array_intersect_key($old,array_flip(['date','time','available','boardIds','lineupView','lineupAt']));
                $m['available']=[];
                unset($m['boardIds'],$m['lineupView'],$m['lineupAt']);
            }
            $m['id']=$this->save('fixture',$m,'schedule');
            $this->publishMatch($e,$m);
        }
        return $e['id'];
    }

    private function removeFixture(array $m): void
    {
        $id=(int)$m['id'];
        $this->db->setQuery("DELETE FROM #__matemate_calendar WHERE source_key='match:$id'")->execute();
        $this->db->setQuery('DELETE FROM '.self::TABLE." WHERE kind='fixture' AND id=$id")->execute();
    }

    private array $fixtureCategories=[];

    private function publishMatch(array $e,array $m): void
    {
        $visibility=$e['archived']?'none':($m['visibility']?:$e['visibility']);
        if ($visibility==='none' && !$m['calendar']) return;
        if ($visibility!=='none' && !$this->can('O34',$e)) {
            // Updating an already published match may not introduce a new audience.
            $calendar=(int)$m['calendar'];
            $id=(int)$m['id'];
            $raw=$this->db->setQuery("SELECT payload FROM #__matemate_calendar WHERE id=$calendar AND source_key='match:$id'")->loadResult();
            $existing=json_decode($raw?:'{}',true,32,JSON_THROW_ON_ERROR);
            $this->check(($existing['visibility']??'')===$visibility && empty($existing['pending_sync'])
                && empty($existing['archived']) && (bool)($existing['youth']??false)===(bool)$e['youth'],'denied');
        }
        $date=$m['date'];
        $end=$date;
        $until='';
        if ($m['time']!=='' && $m['duration']) {
            $finish=CalendarDates::local($date,$m['time'])->add(new \DateInterval('PT'.$m['duration'].'M'));
            $end=$finish->format('Y-m-d');
            $until=$finish->format('H:i');
        }
        $info=implode(' · ',array_filter([$e['competition'],$m['round']!==''?$this->t('Runde ','Round ').$m['round']:'',
            $m['away']?$this->t('Auswärtsspiel','Away'):$this->t('Heimspiel','Home')]));
        $category=($m['category']??0)?:$e['category'];
        $audience=($m['audience']??0)?:($e['audience']??0);
        $categories=$this->fixtureCategories[$category.':'.$audience]??=ClubCalendar::fixtureCategories($category,$audience);
        $calendar=ClubCalendar::projectFixture($m['id'],$m['calendar'],$categories,[
            'title'=>TeamOrder::title($e,$m),'short_title'=>$m['short_title']??null,'description'=>trim($info."\n".$m['public']),
            'visibility'=>$visibility==='none'?'draft':$visibility,'season'=>$this->get('season',$e['season'])['title'],
            'links'=>[...array_values($e['links']),...array_values($m['links'])],
            'location'=>$m['place'],'room'=>$m['room'],'snapshot'=>$m['snapshot'],'youth'=>(bool)$e['youth'],
            'status'=>match($m['state']){'planned'=>'tentative','postponed'=>'moved',default=>$m['state']},
            'color'=>$m['colour']?:$e['colour'],'start'=>$date,'end'=>$end,'time'=>$m['time'],'until'=>$until
        ]);
        // Before hiding a verified legacy publication, retain its effective setting
        // for an authorised restore. Never promote a pending or unlinked request.
        $remember=$e['archived'] && empty($m['clubFixture']) && $m['visibility']==='public';
        if ($m['calendar']!==$calendar || $remember) {
            $m['calendar']=$calendar;
            if ($remember) $m['clubFixture']=true;
            else $m['rev']=($m['rev']??0)+1;
            $this->save('fixture',$m,'calendar');
        }
    }
}
