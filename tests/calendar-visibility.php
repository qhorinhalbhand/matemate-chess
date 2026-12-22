<?php
namespace Joomla\CMS {
    class Factory {
        public static $app;
        public static function getApplication(){return self::$app;}
    }
}
namespace Joomla\CMS\Language {
    class Text {
        public static function _($key){return $key;}
    }
}
namespace MateMate\Component\MateMate\Administrator\Shared {
    define('_JEXEC',1);
    require __DIR__.'/../com_matemate/admin/src/Shared/ClubCalendar.php';
    final class Rights {
        public static $denied=[];
        public static function allows($user,$code,$context=[]) {return !in_array($code,self::$denied,true);}
    }
    final class MateMateService {
        public static $db;
        public static function db(){ return self::$db; }
    }
    class CalendarFixture {
        public bool $guest=false;
        public int $id=5;
        public array $events=[];
        public array $data=[];
        public string $query='';
        public function getIdentity(){ return $this; }
        public function getAuthorisedGroups(){return [5];}
        public function setQuery($q){ $this->query=$q;return $this; }
        public function loadAssocList(){
            if (str_contains($this->query,'#__usergroups')) return [['id'=>5,'title'=>'Test']];
            if (str_contains($this->query,'#__matemate_categories')) return [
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
        public function getInt($key){return (int)($this->data[$key]??0);}
        public function get($key,$default,$filter=null){return $this->data[$key]??$default;}
    }
    function checkResult($condition) {if (!$condition) throw new \Exception('Unexpected calendar visibility');}
    $f=MateMateService::$db=\Joomla\CMS\Factory::$app=new CalendarFixture();
    $input=(object)['post'=>$f];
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
    echo "Calendar visibility OK\n";
}
