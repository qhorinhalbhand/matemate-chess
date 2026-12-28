<?php
namespace Joomla\CMS\Component {
    final class ComponentHelper {
        public static array $bindings=[['role'=>9,'user'=>5],['role'=>3,'user'=>6]];
        public static function getParams($component){return new self;}
        public function get($key,$default=null){return match($key){
            'rights_policy'=>['version'=>2], 'rights_bindings'=>self::$bindings, default=>$default
        };}
    }
}
namespace Joomla\CMS {
    class Factory {
        public static $app;
        public static function getApplication(){return self::$app;}
    }
}
namespace Joomla\CMS\Language {
    class Text {public static function _($key){return $key;}}
}
namespace MateMate\Component\MateMate\Administrator\Shared {
use Joomla\CMS\Component\ComponentHelper;
define('_JEXEC',1);
foreach (['Membership','SquadForms','Squads','Venues','ClubCalendar'] as $name) require_once __DIR__.'/../com_matemate/admin/src/Shared/'.$name.'.php';
final class MateMateService {
    public static object $storage;
    public static function db(){ return self::$storage; }
}
final class Fixture118 {
    public bool $guest=false;
    public int $id=5;
    public string $sql;
    public \PDO $db;
    public function __construct(){
        $this->db=new \PDO('sqlite::memory:');
        $this->db->exec("CREATE TABLE club_records (id INTEGER PRIMARY KEY,kind,title,payload,revision);
          CREATE TABLE calendar (id INTEGER PRIMARY KEY,title,payload,source_key UNIQUE,revision);
          CREATE TABLE categories (id INTEGER PRIMARY KEY,title,section,payload);
          INSERT INTO categories VALUES (8,'match','kind','{}'),(9,'club','level','{}'),(10,'youth','audience','{}');
          CREATE TABLE venues (id INTEGER PRIMARY KEY,name,room,street,postal_code,city,country,website,directions,internal_notes,active INTEGER);
          CREATE TABLE players (id INTEGER PRIMARY KEY,first_name,last_name,dwz,active);
          CREATE TABLE users (id INTEGER PRIMARY KEY,name,block);
          INSERT INTO users VALUES (5,'Captain',0),(6,'Manager',0),(7,'Deputy',0),(8,'Second',0);
          INSERT INTO players VALUES (1,'Ada','Test',NULL,1),(2,'Emil','Example',1300,1),(3,'Other','Inactive',1500,0)");
    }
    public function get($key,$default=null){ return $default; }
    public function getIdentity(){ return $this; }
    public function getLanguage(){return $this;}
    public function getTag(){return 'de-DE';}
    public function getAuthorisedGroups(){return [5];}
    public function authorise($action,$asset){return false;}
    public function setQuery($q){ $this->sql=str_replace(['#__matemate_','#__',' FOR UPDATE'],'',$q);return $this; }
    public function loadAssocList(){return $this->db->query($this->sql)->fetchAll(\PDO::FETCH_ASSOC);}
    public function loadColumn(){return $this->db->query($this->sql)->fetchAll(\PDO::FETCH_COLUMN);}
    public function loadResult(){return $this->db->query($this->sql)->fetchColumn();}
    public function loadObjectList(){return $this->db->query($this->sql)->fetchAll(\PDO::FETCH_OBJ);}
    public function loadObject(){return $this->db->query($this->sql)->fetchObject();}
    public function execute(){return $this->db->exec($this->sql);}
    public function quote($s){return $this->db->quote($s);}
    public function insertObject($table,$event,$key){
        $fields=implode(',',array_keys((array)$event));
        $this->db->prepare($this->setQuery("INSERT INTO $table ($fields) VALUES (:$fields)")->sqlWithParams())->execute((array)$event);
        $event->id=(int)$this->db->lastInsertId();
    }
    private function sqlWithParams(){[$a,$b]=explode('VALUES',$this->sql);return $a.'VALUES'.str_replace(',',',:',$b);}
    public function updateObject($table,$event,$key,$nulls=false){
        $fields=implode(',',array_map(fn($k)=>"$k=:$k",array_keys((array)$event)));
        $this->db->prepare($this->setQuery("UPDATE $table SET $fields WHERE id=:id")->sql)->execute((array)$event);
    }
}
function verify118($ok,string $label){if (!$ok) throw new \LogicException($label);}
function invoke118($method,...$args){$s=new Squads(true);return (new \ReflectionMethod($s,$method))->invoke($s,...$args);}
function write118($op,$entry=0,$data=[],$deny=false){
    $s=new Squads(true);
    $db=MateMateService::db()->db;
    $db->beginTransaction();
    try {
        $id=$s->apply($data+['entry'=>$entry,'action113'=>$op,'complete'=>1,'stamp'=>(new \ReflectionProperty($s,'stamp'))->getValue($s)]);
    } catch (\DomainException $e) {
        $db->rollBack();
        if ($deny) return;
        throw $e;
    }
    $db->commit();
    Rights::clearAppointments();
    verify118(!$deny,"Unauthorized $op");
    return $id;
}
$f=MateMateService::$storage=\Joomla\CMS\Factory::$app=new Fixture118();
$f->id=6;
foreach ([2026,2027] as $year) write118('season',0,['title'=>(string)$year,'year'=>$year,'start'=>"$year-01-01",'end'=>"$year-12-31"]);
$home=Venues::save(0,['name'=>'Hall','active'=>'1']);
$other=write118('squad',0,['title'=>'Other','season'=>1,'captain'=>7]);
$f->id=7;
verify118(isset(invoke118('clubEntries')[$other]),'appointed captain');
$f->id=5;
$settings=['season'=>1,'clock'=>'90/40 + 30/Rest + 30 s','colour'=>'#16A34A','title'=>'Club','time'=>'14:00','venue'=>$home,'visibility'=>'public','links'=>[['label'=>'Table','url'=>'https://example.org/']]];
write118('squad',$other,$settings,true);
write118('squad',0,['captain'=>7]+$settings,true);
write118('squad',0,['links'=>[['label'=>'Bad','url'=>'javascript:bad()']]]+$settings,true);
$id=write118('squad',0,$settings);
$get=fn()=>invoke118('clubEntries')[$id];
$matches=fn()=>invoke118('clubMatches',$get());
verify118(invoke118('canPublishNew'),'captain can set visibility during creation');
verify118($get()['captain']===5 && !$get()['roster'] && count(invoke118('clubEntries'))===1,'own only');
write118('squad',$id,['competition'=>'League']+$settings);
write118('delete',$id,[],true);
foreach (['entry','settings','revoke','confirm','nominate','plan','fixture','team'] as $op) write118($op,$id,[],true);
$rows=[];
for ($i=1;$i<=9;$i++) $rows[]=['round'=>$i,'date'=>"2026-03-0$i",'title'=>"Opponent $i",'internal'=>'SECRET','duration'=>300];
$rows[1]+=['away'=>1,'venue'=>$home];
$rows[2]+=['away'=>1,'newvenue'=>'Away'];
$rows[3]+=['time'=>'','visibility'=>'registered'];
$rows[4]+=['visibility'=>'team'];
$rows[5]+=['durationMode'=>'auto','time'=>'19:15','colour'=>'#2563eb'];
$rows[5]['duration']=120;
write118('schedule',$id,['matches'=>$rows,'complete'=>0],true);
write118('schedule',$id,['matches'=>$rows]);
$games=array_values($matches());
verify118(count($games)===9 && $games[0]['venue']===$home && $games[1]['venue']===$home && $games[2]['venue']!==$home,'batch and venues');
$event=fn($n)=>json_decode($f->setQuery('SELECT payload FROM calendar WHERE id='.$games[$n]['calendar'])->loadResult(),true);
$visible=fn($n,$feed)=>(new \ReflectionMethod(ClubCalendar::class,'visible'))->invoke(null,$event($n)+['source_key'=>'match:'.$games[$n]['id']],$feed);
verify118($event(0)['color']==='#16a34a' && $event(5)['color']==='#2563eb','Team colour and match override');
verify118($games[5]['state']==='confirmed' && $games[5]['duration']===300 && $games[5]['clock']===$settings['clock'],'Default time control and authoritative estimate');
verify118($event(5)['parts'][0]['end']==='2026-03-07' && $event(5)['parts'][0]['until']==='00:15','Fixture crosses midnight');
$uid=$event(0)['parts'][0]['uid'];
verify118($event(0)['categories']===[8,9],'match and club calendar categories');
verify118(!str_contains(json_encode($event(0)),'SECRET') && $event(0)['links'][0]['label']==='Table' && $event(0)['parts'][0]['until']==='19:00','safe calendar');
verify118(!$visible(3,true) && !$visible(4,true) && !$visible(4,false) && $visible(3,false),'private calendar');
verify118(array_keys(invoke118('choices',$get()))===[2,1],'DWZ');
write118('members',$id,['players'=>[1,2],'order'=>[1=>9,2=>9]],true);
write118('members',$id,['players'=>[1,2],'order'=>[1=>9,2=>10]]);
$boards=['fixture'=>$games[0]['id']];
write118('lineup',$id,['boards'=>[2,1]]+$boards,true);
write118('lineup',$id,['boards'=>[1,1]]+$boards,true);
write118('lineup',$id,['boards'=>[1,2]]+$boards);
write118('availability',$id,['available'=>[2=>1]]+$boards);
verify118($matches()[$games[0]['id']]['boardIds']===[1,2],'lineup independent');
write118('lineup',$id,['boards'=>[1]]+$boards);
verify118($matches()[$games[0]['id']]['available'][2]===1,'original report retained');
$f->db->exec("ALTER TABLE players ADD COLUMN birth_year INTEGER DEFAULT 1980;
    ALTER TABLE players ADD COLUMN public_visibility TEXT DEFAULT 'full';
    UPDATE players SET public_visibility='first' WHERE id=1;
    UPDATE players SET birth_year=2019 WHERE id=2");
write118('lineup',$id,['boards'=>[1,2],'lineupView'=>'public']+$boards);
ComponentHelper::$bindings[0]['omit']=['O34'];
write118('lineup',$id,['boards'=>[]]+$boards,true);
unset(ComponentHelper::$bindings[0]['omit']);
$public=[['id'=>$games[0]['calendar']]];
CalendarBoards::append($public,[$games[0]['id']=>0]);
verify118($public[0]['lineup']===['Ada','–'],'adult restricted name, minor suppressed');
write118('lineup',$id,['boards'=>[1,2],'lineupView'=>'scheduled','lineupAt'=>'2095-07-07T12:15']+$boards);
$public=[['id'=>$games[0]['calendar']]];
CalendarBoards::append($public,[$games[0]['id']=>0]);
verify118(!isset($public[0]['lineup']),'release time enforced');
write118('lineup',$id,['boards'=>[]]+$boards);
write118('members',$id,['players'=>[1,2]]);
write118('members',$id,['players'=>[1]]);
verify118(array_keys($get()['roster'])===[1],'optional roster');
$link=$f->db->prepare("INSERT INTO club_records (kind,title,payload,revision) VALUES ('account','',?,1)");
$link->execute([json_encode(['player'=>1,'user'=>5])]);
verify118($visible(4,false) && !$visible(4,true),'verified member');
write118('lineup',$id,['boards'=>[1],'lineupView'=>'team']+$boards);
$canView=fn($id)=>(new \ReflectionMethod(ClubCalendar::class,'can'))->invoke(null,'H02',['visibility'=>'team','id'=>$id]+$event(0));
$public=[['id'=>$games[0]['calendar']]];
CalendarBoards::append($public,[$games[0]['id']=>0],$canView);
verify118($public[0]['lineup']===['Ada'],'team on public match');
ComponentHelper::$bindings[0]['omit']=['H02'];
$public=[['id'=>$games[0]['calendar']]];
CalendarBoards::append($public,[$games[0]['id']=>0],$canView);
verify118(!isset($public[0]['lineup']),'team on public match still requires H02');
unset(ComponentHelper::$bindings[0]['omit']);
$link->execute([json_encode(['player'=>1,'user'=>6])]);
verify118(!$visible(4,false),'ambiguous account denied');
write118('availability',$id,['fixture'=>$games[0]['id'],'available'=>[1=>2]]);
verify118($matches()[$games[0]['id']]['available'][1]===2,'available');
write118('lineup',$id,['boards'=>[1],'lineupView'=>'public','fixture'=>$games[1]['id']]);
write118('schedule',$id,['matches'=>[['id'=>$games[0]['id'],'date'=>'2026-03-10','state'=>'postponed']+$rows[0],
    ['id'=>$games[1]['id'],'state'=>'cancelled']+$rows[1],['id'=>$games[2]['id'],'remove'=>1]]]);
verify118($event(0)['parts'][0]['uid']===$uid && $event(0)['parts'][0]['start']==='2026-03-10' && $event(1)['status']==='cancelled' && count($matches())===8 && $f->setQuery('SELECT count(*) FROM calendar')->loadResult()===8,'move cancel remove');
foreach ([0,1] as $idx) {
    $changed=$matches()[$games[$idx]['id']];
    verify118(!isset($changed['boardIds']) && !isset($changed['lineupView']) && $changed['previous'][0]['boardIds']===[1],'moved/cancelled lineup history');
}
$before=$get();
$new=write118('copy',$id,['season'=>2,'copy'=>['title'=>1,'roster'=>1,'captain'=>1]]);
$copy=invoke118('clubEntries')[$new];
verify118($before===$get() && $before['team']===$copy['team'] && $before['roster']===$copy['roster'] && !invoke118('clubMatches',$copy) && $copy['visibility']==='none','season copy');
write118('archive',$id);
verify118($get()['archived'] && !$visible(0,true),'archive');
write118('restore',$id);
verify118(!$get()['archived'] && $visible(0,true),'restore');
write118('copy',$id,['season'=>1,'copy'=>[]],true);
$f->id=6;
write118('delete',$other,['confirm'=>1],true);
write118('archive',$other);
write118('delete',$other,[],true);
$otherTeam=invoke118('clubEntries')[$other]['team'];
write118('delete',$other,['confirm'=>1]);
verify118(!$f->setQuery("SELECT id FROM club_records WHERE id=$otherTeam")->loadResult(),'delete last season identity');
verify118(!isset(invoke118('clubEntries')[$other]),'confirmed archived deletion');
// A second captain may not silently discard a reserve from a team outside their scope.
$first=write118('squad',0,['title'=>'First','season'=>1,'rankGroup'=>'Example','captain'=>7]);
$second=write118('squad',0,['title'=>'Second','season'=>1,'rankGroup'=>'Example','captain'=>8]);
write118('members',$first,['players'=>[1],'order'=>[1=>1]]);
write118('members',$second,['players'=>[2],'order'=>[2=>9]]);
write118('schedule',$first,['matches'=>[['date'=>'2099-01-03','title'=>'Visitors','time'=>'14:15','duration'=>120]]]);
$firstGame=array_key_first(invoke118('clubMatches',invoke118('clubEntries')[$first]));
write118('lineup',$first,['boards'=>[1,2],'fixture'=>$firstGame]);
$conflict=static function()use($second){
    $e=invoke118('clubEntries')[$second];
    $m=['date'=>'2099-01-03','time'=>'14:00','duration'=>60,'state'=>'confirmed'];
    return invoke118('boardConflicts',$e,[1=>$m],[2=>[]]);
};
verify118(isset($conflict()[1][2]),'director sees overlapping assigned boards');
$f->id=8;
verify118(!$conflict(),'foreign lineup is not disclosed');
$f->id=7;
write118('lineup',$first,['boards'=>[1],'fixture'=>$firstGame],true);
$f->id=6;
write118('archive',$second,[],true);
write118('lineup',$first,['boards'=>[1],'fixture'=>$firstGame]);
write118('archive',$second);
write118('restore',$second);
$f->id=5;
ComponentHelper::$bindings[0]['omit']=['O33','O29','O34'];
verify118(!invoke118('canPublishNew'),'omissions apply during creation');
write118('squad',0,$settings,true);
write118('schedule',$id,['matches'=>$rows],true);
ComponentHelper::$bindings=[];
verify118(!Rights::teamAccess($f) && !Rights::allows($f,'I01'),'revoking mandate revokes derived grants');
// RC7: neither the requested publication nor the account name is an effective grant.
ComponentHelper::$bindings=[['role'=>3,'user'=>6,'omit'=>['O34']]];
$f->id=6;
$oldId=write118('squad',0,['title'=>'Legacy','season'=>1]);
$legacy=invoke118('clubEntries')[$oldId];
$scope=['team'=>$legacy['team'],'season'=>1];
$legacy['simple']=false;
$legacy['leaders']=[['start'=>'2000-01-01','end'=>'2100-01-01','captain'=>1,'accounts'=>['captain'=>7],'grant'=>['captain'=>false]]];
unset($legacy['id'],$legacy['rev'],$legacy['title']);
$f->db->prepare('UPDATE club_records SET payload=? WHERE id=?')->execute([json_encode($legacy),$oldId]);
$f->db->prepare("INSERT INTO club_records (kind,title,payload,revision) VALUES ('fixture','Opponent',?,1)")->execute([
    json_encode(['entry'=>$oldId,'date'=>'2026-02-01','state'=>'draft','visibility'=>'public'])
]);
$pending=(int)$f->db->lastInsertId();
$f->db->prepare("INSERT INTO calendar(title,source_key,payload,revision) VALUES ('Hidden',?,?,1)")->execute([
    'match:'.$pending,json_encode(['pending_sync'=>true,'visibility'=>'public'])
]);
$cal=(int)$f->db->lastInsertId();
$f->db->prepare("UPDATE club_records SET payload=? WHERE id=?")->execute([
    json_encode(['entry'=>$oldId,'date'=>'2026-02-01','state'=>'draft','visibility'=>'public','calendar'=>$cal]),$pending
]);
$f->db->prepare("INSERT INTO club_records (kind,title,payload,revision) VALUES ('fixture','Unlinked',?,1)")->execute([
    json_encode(['entry'=>$oldId,'date'=>'2026-02-02','state'=>'draft','visibility'=>'public'])
]);
write118('squad',$oldId,['title'=>'Updated','deputy'=>6,'captain'=>7]);
verify118(!Rights::allows($f,'O34',$scope),'self assignment cannot bypass omit');
verify118(!$f->setQuery("SELECT id FROM calendar WHERE title LIKE 'Updated%' AND id<>$cal")->loadResult(),'legacy unsynced remains private');
verify118(json_decode($f->setQuery("SELECT payload FROM calendar WHERE id=$cal")->loadResult(),true)['visibility']==='draft','pending sync stays private');
write118('schedule',$oldId,['matches'=>[['id'=>$pending,'date'=>'2026-02-01','title'=>'Opponent','visibility'=>'public']]],true);
$next=write118('copy',$oldId,['season'=>2,'copy'=>['title'=>1,'captain'=>1]]);
$f->id=7;
verify118(!Rights::allows($f,'O03',$scope) && !Rights::allows($f,'O03',['season'=>2]+$scope),'legacy grant false survives edit and copy');
$legacy['leaders'][0]['grant']['captain']=true;
$legacy['leaders'][0]['omit']=['O34'];
$legacy['delegation']['deputy']=['omit'=>[]];
$legacy['deputy']=6;
Rights::clearAppointments([['kind'=>'entry','payload'=>json_encode($legacy)]]);
verify118(Rights::allows($f,'O03',$scope) && !Rights::allows($f,'O34',$scope) && !Rights::allows($f,'O29'),'dated assignment retains omissions');
$legacy['leaders'][0]['end']='2001-01-01';
Rights::clearAppointments([['kind'=>'entry','payload'=>json_encode($legacy)]]);
verify118(!Rights::allows($f,'O03',$scope),'dated assignment expires');
echo "PASS RC8 club teams, appointments, player selection, availability, schedule and calendar\n";
}
