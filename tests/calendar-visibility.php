<?php
namespace Joomla\CMS\HTML {
    class HTMLHelper {public static function _($key){return '';}}
}
namespace Joomla\CMS {
    class Factory {
        public static $app;
        public static function getApplication(){return self::$app;}
    }
}
namespace Joomla\CMS\Language {
    class Text {
        public static function _($key){return ['FRI'=>'Fr','FRIDAY'=>'Freitag','JANUARY'=>'Januar'][$key]??$key;}
    }
}
namespace MateMate\Component\MateMate\Administrator\Shared {
    define('_JEXEC',1);
    require __DIR__.'/../com_matemate/admin/src/Shared/ClubCalendar.php';
    final class TemplateDesk {public static function options(){return [];}}
    final class Venues {public static function active(){return [];}}
    final class Rights {
        public static $denied=[];
        public static bool $privateYouth=false;
        public static array $youthEvents=[];
        public static function youthEvent(int $id): bool {return in_array($id,self::$youthEvents,true);}
        public static function youth(){return ['private'=>self::$privateYouth];}
        public static function allows($user,$code,$context=[]) {return !in_array($code,self::$denied,true);}
    }
    final class MateMateService {
        public static function h($s){return htmlspecialchars((string)$s);}
        public static $db;
        public static array $tournaments=[];
        public static function tournament($id){return self::$tournaments[$id]??null;}
        public static function db(){ return self::$db; }
    }
    class CalendarFixture {
        public function getLanguage(){return $this;}
        public function getTag(){return 'de-DE';}
        public bool $guest=false;
        public int $id=5;
        public array $events=[];
        public array $data=[];
        public string $query='';
        public function getIdentity(){ return $this; }
        public function getAuthorisedGroups(){return [5];}
        public function setQuery($q){ $this->query=$q;return $this; }
        public function loadObjectList(){return [];}
        public function loadAssocList(){
            if (str_contains($this->query,'#__usergroups')) return [['id'=>5,'title'=>'Test']];
            if (str_contains($this->query,'#__matemate_categories')) return [
                ['id'=>4,'section'=>'team','title'=>'Team','payload'=>'{}'],
                ['id'=>1,'section'=>'level','title'=>'Test','payload'=>'{}'],
                ['id'=>2,'section'=>'options','title'=>'Calendar','payload'=>'{}']
            ];
            return $this->events;
        }
        public function insertObject($table,$event,$key){
            $event->id=count($this->events)+1;
            $this->events[$event->id]=(array)$event;
        }
        public function updateObject($table,$event,$key,$nulls){
            $this->events[$event->id]=(array)$event;
        }
        public function getInt($key,$default=null){return isset($this->data[$key])?(int)$this->data[$key]:$default;}
        public function get($key,$default,$filter=null){return $this->data[$key]??$default;}
    }
    function checkResult($condition) {if (!$condition) throw new \Exception('Unexpected calendar visibility');}
    $f=MateMateService::$db=\Joomla\CMS\Factory::$app=new CalendarFixture();
    $editor=new \ReflectionMethod(ClubCalendar::class,'editor');
    $html=$editor->invoke(null,['youth'=>false],false);
    checkResult(str_contains($html,'data-cc-preview') && str_contains($html,'data-cc-find') && !str_contains($html,' multiple'));
    $input=(object)['post'=>$f];
    $f->data=['cc'=>['complete'=>1,'section'=>'level','title'=>'New category']];
    ClubCalendar::manage('calendar_category',$input);
    checkResult($f->events[1]['title']==='New category');
    $f->events=[];
    $events=new \ReflectionMethod(ClubCalendar::class,'events');
    $list=fn(bool $feed,int $id=0)=>$events->invoke(null,$f,$feed,[],'',$id,'');
    $cc=['complete'=>1,'title'=>'Test','categories'=>[1],'status'=>'confirmed','parts'=>[['start'=>'2031-06-05','end'=>'2031-06-06']],
        'contact'=>'PRIVATE','groups'=>[5]];
    foreach (['draft','groups','public'] as $visibility) {
        $f->data=['cc'=>['visibility'=>$visibility]+$cc];
        ClubCalendar::manage('calendar_save',$input);
    }
    checkResult(count($list(false))===2 && count($list(true))===1);
    checkResult(!$list(true,1) && !$list(true,2) && !str_contains(json_encode($list(true)),'PRIVATE'));
    $f->guest=true;
    checkResult(count($list(false))===1 && !$list(false,2));
    $f->guest=false;
    $cc['parts']=json_decode($f->events[3]['payload'],true)['parts'];
    $f->data=['calendar_id'=>3,'revision'=>1,'cc'=>['visibility'=>'draft']+$cc];
    Rights::$denied=['H07'];
    try {
        ClubCalendar::manage('calendar_save',$input);
        throw new \Exception('Withdrawal must be authorised');
    } catch (\DomainException) {}
    checkResult(count($list(true))===1);
    Rights::$denied=[];
    ClubCalendar::manage('calendar_save',$input);
    checkResult(!$list(true));
    $match=['title'=>'Home','start'=>'2031-06-10','time'=>'10:30','visibility'=>'public','links'=>[['label'=>'Table','url'=>'https://example.org/']],'internal'=>'SECRET'];
    $uid=$cc['parts'][0]['uid'];
    checkResult(isset(ClubCalendar::matchOptions()[3]));
    checkResult(ClubCalendar::syncMatch(15,3,4,$match)===3);
    checkResult(!isset(ClubCalendar::matchOptions()[3]));
    $event=$list(true,3)[0];
    checkResult($event['uid']===$uid && $event['links'][0]['label']==='Table' && !str_contains(json_encode($event),'SECRET'));
    $f->data['revision']=3;
    try {
        ClubCalendar::manage('calendar_save',$input);
        throw new \Exception('Match source must be protected');
    } catch (\DomainException) {}
    ClubCalendar::syncMatch(15,3,4,['status'=>'cancelled']+$match);
    checkResult($list(true,3)[0]['status']==='cancelled');
    Rights::$denied=['H05'];
    ClubCalendar::syncMatch(15,3,4,$match);
    checkResult(!$list(true,3));
    Rights::$denied=[];
    $newId=ClubCalendar::syncMatch(17,0,4,['team_id'=>12,'season_id'=>6]+$match);
    $first=$list(true,$newId)[0];
    checkResult($first['kind']==='match' && $first['ids']===[4]);
    ClubCalendar::syncMatch(17,$newId,4,['start'=>'2031-07-14','status'=>'moved']+$match);
    $moved=$list(true,$newId)[0];
    checkResult($first['uid']===$moved['uid'] && $moved['revision']>$first['revision'] && $moved['start']==='2031-07-14');
    foreach ([[18,$newId,4],[19,0,1]] as $invalid) {
        try {
            ClubCalendar::syncMatch(...[...$invalid,$match]);
            throw new \Exception('Conflicting source or non-team category accepted');
        } catch (\DomainException) {}
    }
    Rights::$denied=['H04'];
    try {
        ClubCalendar::syncMatch(21,0,4,$match);
        throw new \Exception('Missing calendar creation right');
    } catch (\DomainException) {}
    Rights::$denied=[];
    $f->data=['cc'=>['complete'=>1,'title'=>'All day','categories'=>[1],'status'=>'confirmed','visibility'=>'public',
        'parts'=>[['start'=>'2031-08-03','time'=>'08:00','until'=>'07:00','all_day'=>'1','venue'=>'0','place'=>'INACTIVE']]]];
    ClubCalendar::manage('calendar_save',$input);
    $allDay=$list(true,count($f->events))[0];
    checkResult($allDay['time']==='' && $allDay['until']==='' && $allDay['location']==='');
    echo "Calendar visibility OK\n";
}
