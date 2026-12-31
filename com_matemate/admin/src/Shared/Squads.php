<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Router\Route;
use Joomla\CMS\HTML\HTMLHelper;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

require_once __DIR__.'/SquadWorkspace.php';

/** Private club workspace. One write mutex spans all teams, including calendar projections. */
final class Squads
{
    use SquadForms, SquadWorkspace;
    private const TABLE='#__matemate_club_records';
    private array $rows=[],$players=[],$sport=[];
    private object $user,$db;
    private string $stamp;
    private bool $de;

    public function __construct(bool $lock=false)
    {
        $app=Factory::getApplication();
        $this->user=$app->getIdentity();
        $this->de=str_starts_with($app->getLanguage()->getTag(),'de');
        if (!Rights::teamAccess($this->user)) throw new \RuntimeException('403',403);
        $this->db=S::db();
        $raw=$this->db->setQuery('SELECT * FROM '.self::TABLE.' ORDER BY id'.($lock?' FOR UPDATE':''))->loadAssocList();
        if ($lock) Rights::clearAppointments($raw);
        foreach ($raw as $r) {
            $id=(int)$r['id'];
            $this->rows[$r['kind']][$id]=['id'=>$id,'title'=>$r['title'],'rev'=>(int)$r['revision']]+json_decode($r['payload'],true,64,JSON_THROW_ON_ERROR);
        }
        $this->stamp=hash('sha256',serialize($raw));
    }

    /** Return a detached sporting projection, without contact details or availability. */
    public function boardCopies(): array
    {
        $out=[];
        foreach ($this->rows['entry']??[] as $id=>$entry) {
            if (empty($entry['roster']) || !empty($entry['archived']) || !$this->can('O03',$entry)
                || !$this->can('O04',$entry) || !isset($this->rows['team'][$entry['team']],$this->rows['season'][$entry['season']])) continue;
            $name=$entry['clubTitle']??($entry['title']?:$this->rows['team'][$entry['team']]['title']);
            $season=$this->rows['season'][$entry['season']]['title'];
            $out[$id.'_'.$entry['rev']]=['name'=>$name,'label'=>$name.' · '.$season,'ids'=>TeamState::copyIds($entry['roster'])];
        }
        return $out;
    }

    private function t(string $de,string $en): string {return $this->de?$de:$en;}
    private function check(bool $ok,string $why='invalid'): void
    {
        if (!$ok) throw new \DomainException($this->message($why));
    }

    private function get(string $kind,int $id): array
    {
        $this->check(isset($this->rows[$kind][$id]));
        return $this->rows[$kind][$id];
    }

    private function youthGrant(string $code): bool
    {
        return Rights::allows($this->user,$code,['area'=>1]);
    }

    private function can(string $code,array $e=[]): bool
    {
        $scope=[];
        if ($e) {
            $scope=['team'=>$e['team'],'season'=>$e['season']];
            if (!empty($this->rows['team'][$e['team']]['youth'])) $scope['area']=1;
        }
        return Rights::allows($this->user,$code,$scope);
    }

    private function demand(string $code,array $e=[]): void
    {
        $this->check($this->can($code,$e),'denied');
    }

    private function save(string $kind,array $data,string $op): int
    {
        $id=(int)($data['id']??0);
        $o=(object)['kind'=>$kind,'title'=>$data['title'],'revision'=>($data['rev']??0)+1];
        unset($data['id'],$data['title'],$data['rev']);
        $data['audit'][]=['by'=>(int)$this->user->id,'at'=>gmdate('c'),'action'=>$op,'reason'=>$data['reason']??''];
        $o->payload=json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        if ($id) {
            $o->id=$id;
            $this->db->updateObject(self::TABLE,$o,'id');
        } else $this->db->insertObject(self::TABLE,$o,'id');
        return (int)$o->id;
    }

    public static function fixtureEditors(): array
    {
        if (!Rights::teamAccess(Factory::getApplication()->getIdentity())) return [];
        $workspace=new self();
        $entries=$workspace->clubEntries();
        $links=[];
        foreach ($workspace->rows['fixture']??[] as $fixture) {
            $entry=$entries[$fixture['entry']]??null;
            if ($entry && empty($entry['archived']) && $workspace->can('O33',$entry)) {
                $links['match:'.$fixture['id']]=$workspace->url($entry['id'],'fixtures');
            }
        }
        return $links;
    }

    public static function submit(): void
    {
        $app=Factory::getApplication();
        $input=$app->getInput();
        if (!Session::checkToken('post')) throw new \RuntimeException('403',403);
        $db=S::db();
        $async=$input->post->getInt('mm_async') && $input->post->getCmd('action113')==='availability';
        $back=$input->getInt('entry',0);
        $pane=$input->getCmd('pane','overview');
        try {
            UpdateGuard::lock($db);
            try {
                Archive::atomic($db,static function()use($input,&$back,$async,&$stamp){
                    $workspace=new self(true);
                    $back=$workspace->apply($input->post->getArray(array_fill_keys(array_keys($_POST),'raw')));
                    if ($async) $stamp=(new self())->stamp;
                });
            } finally {UpdateGuard::unlock($db);}
        } catch (\InvalidArgumentException|\DomainException $ex) {
            if (!$async) $app->enqueueMessage(S::h($ex->getMessage()),'warning');
        }
        if ($async) {
            $app->setHeader('Content-Type','application/json; charset=utf-8',true);
            $app->setHeader('Cache-Control','private, no-store',true);
            $app->sendHeaders();
            echo json_encode(isset($ex)?['error'=>$ex->getMessage()]:['stamp'=>$stamp],JSON_THROW_ON_ERROR);
            $app->close();
            return;
        }
        $app->redirect(Route::_('index.php?option=com_matemate&view=squads&entry='.(int)$back.'&pane='.urlencode($pane),false));
    }

    private function directory(): array
    {
        if ($this->players) return $this->players;
        $query='SELECT id,first_name,last_name,elo,active,birth_year,membership_status,joined_on,eligible_from,dwz,uuid,(SELECT GROUP_CONCAT(source) FROM #__matemate_catalog_links WHERE player_id=p.id) AS sources FROM #__matemate_players AS p ORDER BY dwz DESC,elo DESC,last_name,first_name,id';
        // This projection intentionally cannot load contact, address or financial data.
        foreach ($this->db->setQuery('SELECT id,sport FROM #__matemate_members')->loadAssocList() as $row) {
            $this->sport[$row['id']]=json_decode($row['sport'],true,16,JSON_THROW_ON_ERROR);
        }
        $today=Membership::today();
        foreach ($this->db->setQuery($query)->loadAssocList() as $p) {
            $this->players[$p['id']]=['name'=>trim($p['first_name'].' '.$p['last_name']),'dwz'=>(int)$p['dwz'],
                'born'=>(int)$p['birth_year'],'active'=>(bool)$p['active'],'member'=>$p['membership_status']==='member',
                'joined'=>$p['joined_on'],'elo'=>(int)$p['elo'],'sources'=>$p['sources'],'permit'=>$p['eligible_from'],'uuid'=>$p['uuid']];
            $id=(int)$p['id'];
            $this->players[$id]=$this->effective($id,$this->players[$id],$today);
        }
        return $this->players;
    }

    private function effective(int $id,array $person,string $date):array
    {
        if (!isset($this->sport[$id])) {
            // An erased member profile must not resurrect the grant in an older roster.
            if (isset($person['permitState']) && isset($this->players[$id])) {
                $live=$this->players[$id];
                return ['permitState'=>'unknown','permit'=>$live['permit'],'member'=>$live['member'],'joined'=>$live['joined']]+$person;
            }
            return $person;
        }
        $a=Membership::at($this->sport[$id],$date);
        return ['member'=>$a['status']==='member','joined'=>$a['joined']?:null,
            'permit'=>$a['permit']==='active'?$date:null,'permitState'=>$a['permit']]+$person;
    }

    private function candidate(array $e,int $pid,array $p): bool
    {
        if (isset($e['roster'][$pid]) || $this->can('B02')) return true;
        if (!SquadRules::internal($p)) return false;
        $team=$this->get('team',$e['team']);
        return !$team['youth'] || AgeClass::youth($p['born'],$this->get('season',$e['season'])['year'],$team['age']?:20);
    }

    private function scope(array $e): array
    {
        return [$e['season'],$e['group'],$this->get('team',$e['team'])['youth']];
    }

    private function validateProfile(array $x,array $team,array $season): void
    {
        $profile=$x['profile'];
        $this->check(in_array($profile,['regional','district','nrw','custom','review'],true) && in_array($x['system'],['squad','free','list'],true));
        $this->check(!$team['youth'] || in_array($profile,['custom','review'],true),'special');
        $this->check(!in_array($profile,['regional','district'],true) || ($season['year']===2026 && $x['system']==='list'),'special');
        if ($profile==='nrw' && $season['year']>2026) $this->check($x['deviation']!=='','special');
    }

    private function conditions(callable $str): array
    {
        $duration=(int)($str('duration')?:360);
        $start=$str('time');
        $this->check($duration>0 && $duration<=1440 && (!$start || preg_match('/^([01][0-9]|2[0-3]):[0-5][0-9]$/D',$start)));
        return ['clock'=>$str('clock'),'grace'=>$str('grace'),'time'=>$start,'duration'=>$duration];
    }

    private function pool(array $e,string $date): array
    {
        $pool=[];
        $this->directory();
        foreach ($this->rows['entry']??[] as $id=>$x) {
            if ($this->rows['team'][$x['team']]['youth']!==$this->rows['team'][$e['team']]['youth']) continue;
            if ($x['season']!==$e['season'] || $x['level']<$e['level'] || $x['number']<$e['number']) continue;
            if ($id!==$e['id'] && ($e['system']==='squad' || !$this->can('O18',$e))) continue;
            if (($x['group']??'')!==($e['group']??'')) continue;
            $roster=[];
            foreach ($x['versions'] as $v) if ($v['since']<=$date) $roster=$v['roster'];
            foreach ($roster as $pid=>$p) if (!isset($pool[$pid]) || $id===$e['id']) $pool[$pid]=['entry'=>$id]+$this->effective($pid,$p,$date);
        }
        uasort($pool,fn($a,$b)=>$a['order']<=>$b['order']);
        return $pool;
    }

    private function history(int $pid,array $e,int $exclude): array
    {
        $h=[];
        foreach ($this->rows['fixture']??[] as $id=>$m) {
            if ($id===$exclude || $m['state']!=='nominated' || !in_array($pid,$m['line'],true)) continue;
            $x=$m['rules'];
            if ($this->scope($this->get('entry',$m['entry']))===$this->scope($e)) $h[]=$x+['date'=>$m['date'],'playoff'=>$m['playoff'],'dayKey'=>$m['roundKey']?:$m['date']];
        }
        foreach ($this->rows['external']??[] as $x)
            if (!$x['void'] && $this->scope($this->get('entry',$x['entry']))===$this->scope($e) && $x['player']===$pid) $h[]=$x;
        usort($h,fn($a,$b)=>$a['date']<=>$b['date']);
        return $h;
    }

    private function evaluate(array $e,array $m,int $pid,array $p): array
    {
        $from=$this->get('entry',$p['entry']);
        $h=$this->history($pid,$e,$m['id']);
        foreach ($h as $past) if (!empty($m['roundKey']) && $past['dayKey']===$m['roundKey']) {
            return ['block'=>['parallel'],'used'=>0,'limit'=>0,'warning'=>[],'review'=>[],'dates'=>[$past['date']]];
        }
        $r=SquadRules::check($p,$from,$e,$m['date'],$h,$m['playoff']);
        if ($from['lowest'] && !empty($p['reserve']) && $from['system']==='list') {
            $r['warning'][]=array_filter($h,fn($x)=>$x['date']<=$m['date'])?'reserve':'initial';
        }
        if (($m['available'][$pid]??0)==2) $r['review'][]='absent';
        if ($from['id']!==$e['id'] && ($m['requests'][$pid]['state']??'')!=='accepted') $r['block'][]='request';
        foreach ($this->rows['fixture']??[] as $other) {
            if ($m['id']===$other['id'] || $other['state']==='cancelled' || !in_array($pid,$other['line'],true)) continue;
            if (SquadRules::overlap(['group'=>$this->scope($e)]+$m,['group'=>$this->scope($this->get('entry',$other['entry']))]+$other)) $r[$other['state']==='draft'?'warning':'block'][]='parallel';
        }
        return $r;
    }

    private function links(string $raw): array
    {
        $out=[];
        foreach (preg_split('/\R/u',trim($raw),-1,PREG_SPLIT_NO_EMPTY) as $line) {
            [$label,$url]=array_pad(array_map('trim',explode('|',$line,2)),2,'');
            $this->check($label!=='' && preg_match('~^https://~i',$url) && filter_var($url,FILTER_VALIDATE_URL) && !isset(parse_url($url)['user']),'link');
            $out[$label]=compact('label','url')+['season'=>''];
        }
        return $out;
    }

    private function day(string $date): string
    {
        $this->check(\DateTimeImmutable::createFromFormat('!Y-m-d',$date) && date('Y-m-d',strtotime($date))===$date,'date');
        return $date;
    }

    /** Retained for league rule regression tests. No request path dispatches here. */
    private function applyLeague(array $in): int
    {
        foreach ($in as $field=>$value) {
            if (in_array($field,['available','players','order','line','played'],true)) {
                $this->check(is_array($value));
                foreach ($value as $item) $this->check(is_string($item) && ($item==='' || ctype_digit($item)));
            } else $this->check(is_scalar($value));
        }
        $this->check(hash_equals($this->stamp,(string)($in['stamp']??'')),'stale');
        $str=static fn($k)=>trim(strip_tags(is_string($in[$k]??null)?$in[$k]:''));
        $num=static fn($k)=>(int)$str($k);
        $op=$str('action113');
        $id=$num('entry');
        $title=$str('title');
        $reason=$str('reason');
        $this->check(mb_strlen($title)<=190 && mb_strlen($reason)<=500);
        if (in_array($op,['team','season'],true)) {
            $this->check($this->can('O01') || ($this->youthGrant('O01') && ($op==='season'||$num('youth')===1)),'denied');
            $this->check($title!=='');
            $data=['title'=>$title,'links'=>$this->links($str('links'))];
            if ($op==='team') {
                $data+=['number'=>$num('number'),'age'=>$num('age'),'youth'=>$num('youth')];
                $this->check(in_array($data['youth'],[0,1],true) && $data['number']>0 && $data['number']<100 && $data['age']>=0 && $data['age']<=120);
            } else {
                $data+=['start'=>$this->day($str('start')),'end'=>$this->day($str('end')),'year'=>$num('year')];
                $this->check($data['start']<$data['end'] && $data['year']>=1900 && $data['year']<=2200);
            }
            if ($num('edit')) {
                $old=$this->get($op,$num('edit'));
                $this->check($op==='team' ? $old['youth']===$data['youth'] : $this->can('O01'),'denied');
                foreach ($this->rows['entry']??[] as $linked) if ($linked[$op]===$old['id']) {
                    foreach ($op==='season'?['start','end','year']:['number','age'] as $fixed)
                        $this->check($data[$fixed]===$old[$fixed],'frozen');
                }
                $data+=$old;
            }
            $this->save($op,$data,$op);
            return 0;
        }
        if ($op==='entry') {
            $team=$this->get('team',$num('team'));
            $season=$this->get('season',$num('season'));
            $x=['team'=>$team['id'],'season'=>$season['id']];
            foreach (['O01','O14'] as $right) $this->demand($right,$x);
            $copyCompetition=$num('previous') && $num('copycompetition');
            $this->check(mb_strlen($team['title'].' · '.$title.' · '.$season['title'])<=190 && ($copyCompetition || ($title!=='' && $str('class')!=='')) && $str('group')!=='' && $num('level')>0);
            $first=1;
            foreach ($this->rows['entry']??[] as $other) {
                if ($this->get('team',$other['team'])['youth']!==$team['youth'] || $other['season']!==$x['season'] || $other['group']!==$str('group')) continue;
                $this->check($other['number']!==$team['number'],'duplicate');
                $this->check($other['number']<$team['number'] && !$other['lowest'],'sequence');
                $first+=$other['boards'];
            }
            $system=$str('system');$profile=$str('profile');
            $this->check(in_array($system,['squad','free','list'],true) && in_array($profile,['regional','district','nrw','custom','review'],true));
            $this->check($num('boards')>=1 && $num('boards')<=64 && $num('cap')>=0 && $num('extra')>=0 && $num('quota')>=0);
            $this->check(!$num('category') || isset(ClubCalendar::teamCategories()[$num('category')]));
            $x+=['competition'=>$title,'title'=>$team['title'].' · '.$title.' · '.$season['title'],'number'=>$team['number'],'first'=>$first,
                'lowest'=>(bool)$num('lowest'),'second'=>(int)substr($season['end'],0,4),'roster'=>[],'versions'=>[],'stage'=>'draft',
                'links'=>$this->links($str('links'))+$season['links']+$team['links'],'system'=>$system,'profile'=>$profile,
                'venue'=>$num('venue'),'category'=>$num('category'),'boards'=>$num('boards'),'quota'=>$num('quota'),
                'cap'=>$num('cap'),'extra'=>$num('extra'),'level'=>$num('level'),'class'=>$str('class'),'division'=>$str('division'),
                'group'=>$str('group'),'author'=>$str('author'),'source'=>$str('source'),'rulesDate'=>$this->day($str('rulesDate')),
                'deadline'=>$this->day($str('deadline')),'deviation'=>$str('deviation'),'multi'=>max(1,$num('multi'))];
            $x+=$this->conditions($str);

            if ($num('previous')) {
                $prev=$this->get('entry',$num('previous'));
                $this->check($prev['team']===$x['team'] && $prev['season']!==$x['season']);
                $this->demand('O03',$prev);
                if ($num('copycompetition')) {
                    foreach (['competition','class','division','level','author'] as $key) $x[$key]=$prev[$key];
                    $x['title']=$team['title'].' · '.$x['competition'].' · '.$season['title'];
                    $this->check(mb_strlen($x['title'])<=190);
                }
                if ($num('copyrules')) foreach (['profile','system','source','rulesDate','cap','extra','multi','quota'] as $key)
                    $x[$key]=$prev[$key];
                if ($num('copyleaders')) {
                    $this->demand('O02',$x);
                    foreach (array_reverse($prev['leaders']??[]) as $old) {
                        if (!empty($old['revoked'])) continue;
                        $leader=['start'=>$season['start'],'end'=>$season['end'],'by'=>(int)$this->user->id,'at'=>gmdate('c')];
                        foreach (['captain','deputy'] as $key) {
                            $pid=$old[$key];
                            $person=$this->directory()[$pid]??null;
                            $leader[$key]=$person && SquadRules::internal($person) && $this->candidate($x,$pid,$person)?$pid:0;
                        }
                        $this->check((bool)($leader['captain'] || $leader['deputy']),'unknown');
                        $leader['names']=($this->directory()[$leader['captain']]['name']??'–').' / '.($this->directory()[$leader['deputy']]['name']??'–');
                        $x['leaders'][]=$leader;
                        break;
                    }
                }
                if ($num('copybase')) {
                    foreach (['class','level','division','author','venue','category','boards','lowest'] as $field) $x[$field]=$prev[$field];
                    $this->check(!$x['category'] || isset(ClubCalendar::teamCategories()[$x['category']]));
                }
                foreach (['boards','venue','category','clock','grace','time','duration','class','division','author'] as $key)
                    if ($num('copy'.$key) && isset($prev[$key])) $x[$key]=$prev[$key];
                $this->check(!$x['category'] || isset(ClubCalendar::teamCategories()[$x['category']]));
                if ($num('copylinks')) $x['links']+=$prev['links'];
                if ($num('copyroster')) {
                    $this->demand('O05',$x);
                    $this->demand('O04',$x);
                    foreach (array_keys($prev['roster']) as $pid) if (isset($this->directory()[$pid]) && SquadRules::internal($this->directory()[$pid]))
                        $x['roster'][$pid]=$this->directory()[$pid]+SquadRules::rank($x,count($x['roster'])+1);
                }
            }
            $this->validateProfile($x,$team,$season);
            return $this->save('entry',$x,$op);
        }
        $e=$this->get('entry',$id);
        $season=$this->get('season',$e['season']);
        $this->check($e['stage']!=='closed','closed');
        $need=fn($r)=>$this->demand($r,$e);
        $date=fn($k)=>$this->day($str($k));
        $e['reason']=$reason;
        $need('O03');
        $team=$this->get('team',$e['team']);
        $valid=function($day)use($season){
            $this->check($day>=$season['start'] && $day<=$season['end'],'date');
            return $day;
        };
        if ($op==='planning') {
            return $this->planSave($e,$in);
        } elseif ($op==='remove') {
            $need('O01');$need('O14');
            $this->check(!$e['versions'] && empty($e['leaders']) && empty($e['revoked']) && $e['stage']==='draft' && $num('sure') && $reason!=='','frozen');
            foreach (['fixture','external'] as $kind) foreach ($this->rows[$kind]??[] as $row)
                $this->check($row['entry']!==$id,'frozen');
            foreach ($this->rows['entry'] as $other)
                $this->check($this->scope($other)!==$this->scope($e) || $other['number']<=$e['number'],'sequence');
            $this->save('team',['reason'=>$reason]+$team,'remove #'.$id);
            $this->db->setQuery('DELETE FROM '.self::TABLE.' WHERE id='.(int)$id)->execute();
            return 0;
        } elseif ($op==='recall') {
            $need('O04');
            $this->check($e['stage']==='submitted' && $reason!=='');
            $e['stage']='draft';
        } elseif ($op==='revoke') {
            foreach (['O06','O15','O07','O25'] as $r) $need($r);
            $this->check($e['stage']==='approved' && $reason!=='' && $num('sure'));
            $version=end($e['versions']);
            $this->check((bool)$version);
            foreach ($this->rows['fixture']??[] as $match) {
                if ($this->scope($this->get('entry',$match['entry']))!==$this->scope($e)) continue;
                foreach ([$match,...($match['previous']??[])] as $day) {
                    if ($day['date']<$version['since']) continue;
                    $this->check(!array_intersect($day['line'],array_keys($version['roster']))
                        && !in_array($id,array_column($day['requests'],'entry'),true)
                        && !in_array($id,array_column($day['sheet']??[],'entry'),true),'frozen');
                }
            }
            foreach ($this->rows['external']??[] as $x)
                $this->check($x['entry']!==$id || $x['date']<$version['since'],'frozen');
            $e['revoked'][]=array_pop($e['versions']);
            $e['stage']='draft';
        } elseif ($op==='organization') {
            $need('O08');
            $this->check($e['stage']==='draft');
            $e=$this->conditions($str)+$e;
        } elseif ($op==='settings') {
            $need('O01');$need('O14');
            $this->check($e['stage']==='draft' && !$e['versions'],'frozen');
            $this->check($title!=='' && $num('boards')>=1 && $num('boards')<=64);
            $target=['team'=>$num('team'),'season'=>$num('season'),'group'=>$str('group')];
            $moved=$target['team']!==$e['team'] || $target['season']!==$e['season'];
            $reorder=$moved || $target['group']!==$e['group'] || $num('boards')!==$e['boards'] || (bool)$num('lowest')!==$e['lowest'];
            $team=$this->get('team',$target['team']);
            $season=$this->get('season',$target['season']);
            foreach (['O01','O14','O03'] as $right) $this->demand($right,$target);
            $full=$team['title'].' · '.$title.' · '.$season['title'];
            $this->check(mb_strlen($full)<=190 && $target['group']!=='');
            if ($moved) $this->check(empty($e['leaders']) && !$e['roster'],'frozen');
            if ($reorder || $str('system')!==$e['system'] || $str('profile')!==$e['profile']) {
                $this->check($num('sure')===1 && empty($e['revoked']),'frozen');
                foreach (['fixture','external'] as $kind) foreach ($this->rows[$kind]??[] as $row)
                    $this->check($row['entry']!==$id,'frozen');
                if ($reorder) {
                    $first=1;
                    foreach ($this->rows['entry'] as $other) {
                        if ($other['id']===$id) continue;
                        $this->check($this->scope($other)!==$this->scope($e) || $other['number']<$e['number'],'sequence');
                        if ($this->scope($other)!==$this->scope($target)) continue;
                        $this->check($other['number']<$team['number'] && !$other['lowest'],'sequence');
                        $first+=$other['boards'];
                    }
                    $e=$target+['first'=>$first,'number'=>$team['number'],'second'=>(int)substr($season['end'],0,4)]+$e;
                }
                $e['boards']=$num('boards');$e['lowest']=(bool)$num('lowest');
                $i=0;
                foreach ($e['roster'] as $pid=>$p) $e['roster'][$pid]=SquadRules::rank($e,++$i)+$p;
            }
            $e['profile']=$str('profile');$e['system']=$str('system');
            foreach (['quota','cap','extra','multi'] as $key) $e[$key]=$num($key);
            $this->check(min($e['quota'],$e['cap'],$e['extra'],$e['multi'])>=0);
            $e['multi']=max(1,$e['multi']);
            $e['title']=$full;$e['competition']=$title;
            $this->check($str('class')!=='' && $num('level')>0);
            foreach (['class','division','source','author','deviation'] as $key) $e[$key]=$str($key);
            $e['level']=$num('level');
            $e['rulesDate']=$date('rulesDate');
            $e['deadline']=$date('deadline');
            $e['links']=$this->links($str('links'));
            $e['venue']=$num('venue');
            $this->check(!$num('category') || isset(ClubCalendar::teamCategories()[$num('category')]));
            $e['category']=$num('category');
            $this->validateProfile($e,$team,$season);
        } elseif ($op==='revokeLeader') {
            $need('O02');
            $index=$num('appointment');
            $this->check(ctype_digit($str('appointment')) && $num('confirm')===1 && isset($e['leaders'][$index]) && empty($e['leaders'][$index]['revoked']));
            $e['leaders'][$index]['revoked']=['by'=>(int)$this->user->id,'at'=>gmdate('c')];
        } elseif ($op==='leaders') {
            $need('O02');
            $leaders=['captain'=>$num('captain'),'deputy'=>$num('deputy'),'start'=>$valid($date('start')),'end'=>$valid($date('end'))];
            $this->check($leaders['start']<=$leaders['end']);
            foreach (['captain','deputy'] as $role) if ($leaders[$role]) $this->check(isset($this->directory()[$leaders[$role]]) && $this->candidate($e,$leaders[$role],$this->directory()[$leaders[$role]]));
            $this->check(!$leaders['captain'] || $leaders['captain']!==$leaders['deputy']);
            $this->check((bool)($leaders['captain'] || $leaders['deputy']));
            foreach (['captain','deputy'] as $role) {
                $pid=$leaders[$role];
                $uid=$num($role.'Account');
                $grant=$str($role.'Grant')==='1';
                $this->check(!$grant || ($uid && Rights::central()),'denied');
                if ($uid) {
                    $this->check($pid && $uid>0 && (bool)$this->db->setQuery('SELECT id FROM #__users WHERE block=0 AND id='.$uid.' FOR UPDATE')->loadResult());
                    $leaders['accounts'][$role]=$uid;
                    $leaders['grant'][$role]=$grant;
                    foreach ($this->rows['account']??[] as $link) {
                        if (empty($link['revoked'])) $this->check(($uid===$link['user'])===($pid===$link['player']),'duplicate');
                    }
                }
                if (!$pid) continue;
                foreach ($this->rows['entry'] as $other) {
                    if ($other['stage']==='closed') continue;
                    foreach ($other['leaders']??[] as $old) {
                        if (!empty($old['revoked'])) continue;
                        if ($other['id']===$id && $old[$role] && $old['start']<=$leaders['end'] && $old['end']>=$leaders['start'])
                            $this->check(false,'duplicate');
                        foreach ($old['accounts']??[] as $key=>$account) {
                            if ($uid) $this->check(($pid===$old[$key])===($uid===$account),'duplicate');
                        }
                    }
                }
            }
            $this->check(!$num('captainAccount') || $num('captainAccount')!==$num('deputyAccount'),'duplicate');
            foreach (Rights::matrix() as $code=>$task) {
                if ($code[0]==='O' && $task['roles'][9]==='T' && !$this->can($code,$e)) $leaders['omit'][]=$code;
            }
            $leaders['by']=(int)$this->user->id;
            $leaders['at']=gmdate('c');
            if ($str('contact')!=='') {$need('O09');$this->check($num('release')===1);$leaders['contact']=$str('contact');}
            $leaders['names']=($this->directory()[$leaders['captain']]['name']??'–').' / '.($this->directory()[$leaders['deputy']]['name']??'–');
            $e['leaders'][]=$leaders;
        } elseif ($op==='roster') {
            $need('O04');$need('O05');
            $this->check($num('complete')===1,'invalid');
            $this->check(in_array($e['stage'],['draft','active','approved'],true));
            $last=end($e['versions']);
            $late=(bool)$last;
            if ($late) $need('O24');
            $list=[];
            foreach ($in['players']??[] as $pid) {
                $pid=(int)$pid;
                $p=$this->directory()[$pid]??null;
                $this->check($p && !isset($list[$pid]) && $this->candidate($e,$pid,$p));
                if ($team['age']) $this->check(AgeClass::youth($p['born'],$season['year'],$team['age']),'age');
                $list[$pid]=$p+['late'=>$last['roster'][$pid]['late']??$late,'pos'=>(int)($in['order'][$pid]??0)?:99999+count($list)];
            }
            uasort($list,fn($a,$b)=>$a['pos']<=>$b['pos']);
            $i=0;
            foreach ($list as $pid=>&$p) {
                $p+=SquadRules::rank($e,++$i);
                if ($last && isset($last['roster'][$pid]) && $p['rank']!==$last['roster'][$pid]['rank']) $need('O13');
                if (!$last && $e['system']==='list' && $e['profile']!=='custom' && ($p['permit']??'')>$e['deadline']) {
                    $this->check($e['lowest'] && $p['reserve'],'late');
                    $p['late']=true;
                }
                if ($last && !isset($last['roster'][$pid]) && $e['system']==='list' && (!$e['lowest'] || !$p['reserve']) && $e['profile']!=='custom') $this->check(false,'late');
            }
            unset($p);
            $this->check(count($list)<1000 && count(array_unique(array_column($list,'pos')))===count($list),'order');
            if(!$late){
                $this->check(SquadRules::preserves($e['roster'],array_keys($list)),'frozen');
                if(isset($in['protect'])){
                    $need('O01'); $need('O13');
                    $locks=json_decode($in['protect'],true,4);
                    $this->check(is_array($locks) && array_is_list($locks));
                }
                foreach($list as $pid=>$person) $list[$pid]['protected']=isset($locks)
                    ?in_array((string)$pid,$locks,true):!empty($e['roster'][$pid]['protected']);
            }
            $e['roster']=$list;
            $e['stage']='draft';
        } elseif ($op==='send') {
            $need('O04');$this->check($e['stage']==='draft' && count($e['roster'])>0);
            $e['stage']='submitted';
        } elseif ($op==='return') {
            $need('O06');$this->check($reason!=='' && $e['stage']==='submitted');
            $e['stage']='draft';
        } elseif ($op==='approve') {
            $need('O06');
            $need($e['versions']?'O07':'O15');
            if ($e['versions']) $need('O25');
            if ($e['system']==='list') {$need('O12');$need('O13');}
            $this->check($e['stage']==='submitted');
            $since=$valid($date('since'));
            $last=end($e['versions']);
            $this->check(!$last || $since>$last['since'],'date');
            if ($last) foreach ($this->rows['fixture']??[] as $m) {
                if ($m['date']<$since || !in_array($m['state'],['confirmed','nominated'],true)) continue;
                foreach ($m['sheet']??[] as $member) $this->check($member['entry']!==$id,'frozen');
            }
            foreach ($e['roster'] as $pid=>$person) {
                $live=$this->directory()[$pid]??[];
                foreach (['active','member','joined','permit','born'] as $field)
                    $this->check(($person[$field]??null)===($live[$field]??null),'stale');
                $person=$this->effective($pid,$person,$since);
                if ($e['system']!=='free') $this->check(!in_array($person['permitState']??'',['paused','ended','pending','none'],true),'licence');
                if ($e['system']!=='free' && (!SquadRules::internal($person) || !$person['joined'] || !$person['permit'])) {
                    $need('O27');$this->check($reason!=='','unknown');
                }
                if ($e['system']==='list' && $e['profile']!=='custom' && !$last && ($person['permit']??'')>$e['deadline'])
                    $this->check($e['lowest'] && $person['reserve'] && !empty($person['late']),'late');
            }
            $this->validateRoster($e,$season);
            $e['versions'][]=['since'=>$since,'roster'=>$e['roster'],'by'=>(int)$this->user->id,'at'=>gmdate('c')];
            $e['stage']='approved';
        } elseif ($op==='activate' || $op==='close') {
            $need('O15');
            if ($op==='close') foreach ($this->rows['fixture']??[] as $m) {
                if ($m['entry']===$id) $this->check(in_array($m['state'],['nominated','cancelled'],true));
            }
            $this->check($e['stage']===($op==='activate'?'approved':'active'));
            $e['stage']=$op==='activate'?'active':'closed';
        } elseif ($op==='external') {
            $need('O23');
            $pid=$num('player');$day=$valid($date('date'));
            $this->check(isset($e['roster'][$pid]) && $title!=='' && $reason!=='' && $num('level')>0 && $str('roundKey')!=='' && $str('class')!=='');
            $this->check(in_array($str('system'),['list','squad'],true));
            foreach ($this->history($pid,$e,0) as $h) $this->check($h['dayKey']!==$str('roundKey'),'duplicate');
            $this->save('external',['entry'=>$id,'title'=>$title,'reason'=>$reason,'season'=>$e['season'],'group'=>$e['group'],
                'name'=>$e['roster'][$pid]['name'],'player'=>$pid,'date'=>$day,'dayKey'=>$str('roundKey'),'level'=>$num('level'),'class'=>$str('class'),'team'=>'ext:'.$title,
                'system'=>$str('system'),'playoff'=>(bool)$num('playoff'),'void'=>false],$op);
            return $id;
        } elseif ($op==='void') {
            $need('O23');
            $x=$this->get('external',$num('external'));
            $this->check($x['entry']===$id && !$x['void'] && $reason!=='');
            $x['void']=true;$x['reason']=$reason;
            $this->save('external',$x,$op);
            return $id;
        } else {
            $mid=$num('fixture');
            $m=$mid?$this->get('fixture',$mid):['id'=>0,'entry'=>$id,'available'=>[],'line'=>[],'requests'=>[],'state'=>'draft'];
            if ($op==='answer') {
                $need('O20');
                $pid=$num('player');
                $this->check(($m['requests'][$pid]['entry']??0)===$id && $m['requests'][$pid]['state']==='pending' && $m['state']==='draft');
                $m['requests'][$pid]['state']=$num('accept')?'accepted':'rejected';
            } else {
                $this->check($m['entry']===$id && ($mid || $op==='fixture'));
                if ($op==='nominate') $this->check(!empty($e['versions']));
                if ($op==='fixture') {
                    $need('O08');
                    $this->check($title!=='' && $str('round')!=='' && preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$str('time')) && $num('duration')>0 && $num('duration')<=1440);
                    $this->check(in_array($m['state'],['draft','confirmed'],true));
                    $day=$valid($date('date'));
                    if ($mid && ($day!==$m['date'] || $m['time']!==$str('time') || ($m['roundKey']??'')!==$str('roundKey') || (bool)$num('playoff')!==($m['playoff']??false) || $title!==$m['title'] || ($m['duration']??0)!==$num('duration'))) {
                        $m['previous'][]=$this->snapshot($m);
                        unset($m['sheet']);
                        $m['state']='draft';$m['available']=$m['requests']=$m['line']=[];$m['moved']=true;
                    }
                    $venue=$num('venue');
                    $snapshot=$mid && $venue===($m['venue']??0)?($m['snapshot']??''):($venue?Venues::resolve(['mode'=>'saved','id'=>$venue]):'');
                    foreach (['clock','grace','round','roundKey','location','room','meeting','meetTime','travel','notes','time'] as $k) $m[$k]=$str($k);
                    $m=array_replace($m,['title'=>$title,'date'=>$day,'venue'=>$venue,'snapshot'=>$snapshot,'away'=>$num('away'),
                        'duration'=>$num('duration'),'playoff'=>(bool)$num('playoff'),'links'=>$this->links($str('links')),
                        'visibility'=>$num('publish')?'public':'draft']);
                } elseif ($op==='cancel' || $op==='correct') {
                    $need($op==='cancel'?'O08':'O23');
                    if ($m['state']==='nominated') $need('O23');
                    $this->check($reason!=='' && $m['state']!=='cancelled' && ($op==='cancel'||$m['state']==='nominated'));
                    $m['previous'][]=$this->snapshot($m);
                    unset($m['sheet']);
                    $m['state']=$op==='cancel'?'cancelled':'draft';
                    $m['line']=$m['requests']=$m['played']=[];
                } elseif ($op==='played') {
                    $need('O22');$this->check($m['state']==='nominated');
                    if (!empty($m['played'])) {$need('O23');$this->check($reason!=='');$m['previous'][]=$this->snapshot($m);}
                    foreach ($m['line'] as $pid) if ($pid) {
                        $value=(int)($in['played'][$pid]??0);
                        $this->check(in_array($value,[0,1,2],true));
                        $m['played'][$pid]=$value;
                    }
                } else {
                    $pool=$this->pool($e,$m['date']);
                    $this->check($m['state']==='draft' || ($m['state']==='confirmed' && in_array($op,['nominate','unlock','availability'],true)));
                    if ($op==='availability') {
                        $need('O10');
                        foreach ($in['available']??[] as $pid=>$value) {
                            $this->check((isset($pool[$pid]) || isset($e['roster'][$pid])) && in_array((string)$value,['0','1','2','3'],true));
                            $m['available'][$pid]=(int)$value;
                        }
                    } elseif ($op==='ask' || $op==='withdraw') {
                        $need('O18');$need('O19');
                        $pid=$num('player');
                        $this->check(isset($pool[$pid]) && $pool[$pid]['entry']!==$id);
                        $state=$m['requests'][$pid]['state']??'';
                        $this->check(($op==='withdraw')===in_array($state,['pending','accepted'],true));
                        $m['requests'][$pid]=['entry'=>$pool[$pid]['entry'],'state'=>$op==='ask'?'pending':'withdrawn'];
                    } elseif ($op==='unlock') {
                        $need('O17');$m['state']='draft';
                    } else {
                        $this->check(in_array($op,['line','confirm','nominate'],true));
                        $need(match($op){'line'=>'O16','confirm'=>'O17','nominate'=>'O22'});
                        if ($op==='line') {
                            $this->check(is_array($in['line']??null) && count($in['line'])===$e['boards']);
                            unset($m['sheet']);
                            $m['line']=array_values(array_map('intval',$in['line']));
                        } else {
                            $this->check($m['state']===($op==='confirm'?'draft':'confirmed'));
                            $error=SquadRules::line($e,$m['line'],$pool);
                            $this->check(!$error,$error);
                            $m['sheet']=[];
                            foreach ($m['line'] as $pid) if ($pid) {
                                $check=$this->evaluate($e,$m,$pid,$pool[$pid]);
                                $this->check(!$check['block'],$check['block'][0]??'');
                                if ($check['review']) {
                                    $need('O27');$this->check($reason!=='','special');
                                    $m['exceptions'][]=['by'=>$this->user->id,'at'=>gmdate('c'),'reason'=>$reason,'player'=>$pid,'finding'=>$check];
                                }
                                $m['sheet'][$pid]=$pool[$pid]+['check'=>$check];
                            }
                            $m['rules']=array_intersect_key($e,array_flip(['team','season','group','class','level','system','profile','quota','source','rulesDate']));
                            $m['played']=[];
                            $m['state']=$op==='confirm'?'confirmed':'nominated';
                        }
                    }
                }
            }
            $m['reason']=$reason;
            $logOp=in_array($op,['ask','answer','withdraw'],true)?$op.' · '.$this->message($m['requests'][$pid]['state']).' · #'.$pid:$op;
            $mid=$this->save('fixture',$m,$logOp);
            if (in_array($op,['fixture','cancel'],true) && (!empty($m['calendar']) || ($op==='fixture' && $num('sync')))) {
                $m['id']=$mid;
                $m['calendar']=ClubCalendar::syncMatch($mid,$m['calendar']??$num('calendar'),$e['category'],[
                    'title'=>$e['title'].' · '.$m['title'],'start'=>$m['date'],'status'=>$op==='cancel'?'cancelled':(!empty($m['moved'])?'moved':'confirmed'),
                    'team_id'=>$team['id'],'season_id'=>$season['id'],'season'=>$season['title'],'youth'=>(bool)$team['youth'],
                    'links'=>array_values($m['links']+$e['links'])]+array_intersect_key($m,array_flip(['time','location','room','snapshot','visibility'])));
                $m['rev']=($m['rev']??0)+1;
                $this->save('fixture',$m,'calendar');
            }
            return $id;
        }
        $this->save('entry',$e,$op);
        return $id;
    }

    private function planGroup(array $entry): array
    {
        $this->demand('O01');
        $group=[];
        foreach ($this->rows['entry'] as $id=>$row) {
            if ($this->scope($row)!==$this->scope($entry) || $row['system']!==$entry['system']) continue;
            foreach (['O03','O04','O05','O11','O12','O13'] as $code) $this->demand($code,$row);
            $group[$id]=$row;
        }
        uasort($group,fn($a,$b)=>$a['number']<=>$b['number']);
        return $group;
    }

    private function planSave(array $e,array $in): int
    {
        $plan=json_decode($in['plan']??'',true,5);
        $locks=json_decode($in['locks']??'{}',true,4);
        $this->check(is_array($locks));
        $seen=[];
        foreach ($this->planGroup($e) as $id=>$row) {
            $players=$plan[$id]??null;
            $this->check(is_array($players) && array_is_list($players));
            foreach ($players as $pid) {
                $this->check(is_string($pid) && ctype_digit($pid) && (string)(int)$pid===$pid);
                if ($e['system']==='list') $this->check(!isset($seen[$pid]),'duplicate');
                $seen[$pid]=true;
            }
            $oldLocks=array_map('strval',array_keys(array_filter($row['roster'],fn($p)=>!empty($p['protected']))));
            $newLocks=$locks[$id]??$oldLocks;
            if ($players===array_map('strval',array_keys($row['roster'])) && $newLocks===$oldLocks) continue;
            $this->check($row['stage']==='draft' && !$row['versions'],'frozen');
            $this->apply(['action113'=>'roster','entry'=>(string)$id,'complete'=>'1','stamp'=>$this->stamp,'players'=>$players,'protect'=>json_encode($newLocks,JSON_THROW_ON_ERROR)]);
        }
        return $e['id'];
    }

    private function snapshot(array $m): array
    {
        unset($m['previous'],$m['audit']);
        return $m;
    }

    private function validateRoster(array $e,array $season): void
    {
        $nrw=$e['profile']==='nrw';
        $cap=$e['system']==='squad'?($e['cap']?:($nrw?18:0)):0;
        foreach ($e['roster'] as $pid=>$p) {
            $live=$this->directory()[$pid]??[];
            $this->check(($live['uuid']??null)===$p['uuid'],'stale');
            $team=$this->get('team',$e['team']);
            if ($team['age']) $this->check(AgeClass::youth($p['born'],$season['year'],$team['age']),'age');
            if ($cap && $p['order']%1000>$cap)
                $this->check($p['order']%1000<=$cap+$e['extra'] && AgeClass::youth($p['born'],$season['year'],20),'age');
            $count=1;
            foreach ($this->rows['entry'] as $o) {
                if ($o['id']===$e['id'] || $this->scope($o)!==$this->scope($e)) continue;
                $old=end($o['versions']);
                if (!isset($old['roster'][$pid])) continue;
                if ($o['system']==='list' && $e['system']==='list') $this->check(false,'duplicate');
                if ($o['system']!=='squad' || $e['system']!=='squad') continue;
                $this->check(++$count<=($nrw?2:$e['multi']),'squad');
                if ($nrw) $this->check($e['level']<$o['level']?$p['reserve']:$old['roster'][$pid]['reserve'],'down');
            }
        }
    }
}
