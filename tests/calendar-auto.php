<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
require __DIR__.'/calendar-visibility.php';
require_once __DIR__.'/../com_matemate/admin/src/Shared/Schedule.php';
require_once __DIR__.'/../com_matemate/admin/src/Shared/EventDetails.php';

final class ProjectionFixture extends CalendarFixture {
    public function getInput(){return $this;}
    public function getMenu(){return $this;}
    public function getActive(){return $this;}
    public function getDocument(){return $this;}
    public function getWebAssetManager(){return $this;}
    public function registerAndUseStyle(...$args){}
    public function registerAndUseScript(...$args){}
    public function getString($key,$default=''){return $this->get($key,$default);}
    public function getCmd($key,$default=''){return $this->get($key,$default);}
    public static function _($url){return $url;}
    public static function root(){return 'https://local/';}
    public static function getInstance(){return new self();}
    public function getHost(){return 'local';}
    public function loadObjectList() {
        if (str_contains($this->query,'SELECT e.tournament_id,e.series_id')) {
            return [(object)['tournament_id'=>42,'series_id'=>3]];
        }
        return str_contains($this->query,'#__matemate_tournaments') ? MateMateService::$tournaments : [];
    }
    public function loadAssocList() {
        if (str_contains($this->query,'#__matemate_categories')) return [
            ['id'=>6,'section'=>'kind','title'=>'tournament','payload'=>'{"translate":true}'],
            ['id'=>7,'section'=>'audience','title'=>'youth','payload'=>'{"translate":true}'],
            ...parent::loadAssocList()
        ];
        return parent::loadAssocList();
    }
}
class_alias(ProjectionFixture::class,'Joomla\CMS\Router\Route');
class_alias(ProjectionFixture::class,'Joomla\CMS\Uri\Uri');
class_alias(ProjectionFixture::class,'Joomla\Registry\Registry');
final class SeriesService {
    public static function find($id,$public){return (object)['title'=>'Cup'];}
    public static function events($id,$public){return MateMateService::$tournaments;}
}
$manual=$f->events[5];
$f=MateMateService::$db=\Joomla\CMS\Factory::$app=new ProjectionFixture();
$view=fn($id=0,$filters=[],$part='')=>$events->invoke(null,$f,true,$filters,'',$id,$part);
$t=MateMateService::$tournaments[42]=(object)['id'=>42,'title'=>'Open','published'=>1,'show_calendar'=>1,
    'event_date'=>'2030-01-03','event_time'=>'22:00','venue_snapshot'=>'{"name":"Hall","room":"A"}',
    'series_id'=>3,'series_title'=>'Cup','series_config'=>'{"color":"#abcd00","categories":[4]}',
    'round_days'=>'{"2030-01-03":2,"2030-01-05":1}',
    'round_times'=>'{"2030-01-03":["22:05","23:50"],"_meta":{"2030-01-03":{"uid":"day1","durations":[60,40],"internal":"SECRET","tentative":true}}}'];
$days=$view();
checkResult(count($days)===2);
$day=$days[0];
checkResult($day['end']==='2030-01-04' && $day['until']==='00:30' && $day['status']==='tentative');
checkResult($day['color']==='#abcd00' && $day['ids']===[4] && $day['location']==='Hall, A');
checkResult(str_contains($day['origin'],'view=tournament&id=42') && !str_contains(json_encode($days),'SECRET'));
checkResult($view($day['id'],[],$day['uid'])===[$day]);
checkResult(str_contains(ClubCalendar::site($f),'event=-42&amp;part=t42-day1'));
$f->data=['event'=>$day['id'],'part'=>$day['uid']];
checkResult(substr_count(ClubCalendar::site(),'data-cc-item')===1);
checkResult(substr_count(ClubCalendar::site(null,true),'BEGIN:VEVENT')===1);
$f->data=[];
Rights::$youthEvents=[42];
Rights::$privateYouth=true;
checkResult(!$view() && !str_contains(ClubCalendar::site($f),'Open'));
Rights::$privateYouth=false;
Rights::$youthEvents=[];
$t->calendar_config='{"color":"#1155ff","categories":[6,7]}';
$f->data=['cc_audience'=>[7]];
checkResult($view()[0]['color']==='#1155ff' && !$view(0,[4]));
$f->data=[];
$t->round_days=str_replace('01-03','01-04',$t->round_days);
$t->round_times=str_replace('01-03','01-04',$t->round_times);
$t->event_date='2030-01-04';
$t->event_time='21:00';
$moved=$view()[0];
checkResult($moved['uid']===$day['uid'] && $moved['time']==='21:00');
checkResult(str_contains(CalendarDates::feed([$moved],'local'),'UID:'.$day['id'].'-'.$day['uid'].'@local'));
Rights::$denied=['H01'];
checkResult(!$view());
Rights::$denied=[];
foreach (['published','show_calendar'] as $key) {
    $t->$key=0;
    checkResult(!$view() && !$view($day['id']));
    $t->$key=1;
}
$t->status='completed';
checkResult(count($view())===2);
$local=json_decode($manual['payload'],true);
$local['custom_title']='Edited';
$local['description']='LOCAL';
$local['categories']=[1];
$local['visibility']='groups';
$local['groups']=[5];
$manual['source_key']='tournament:42';
$manual['payload']=json_encode($local);
$f->events[5]=$manual;
checkResult(!$view() && !$view($day['id']));
Rights::$youthEvents=[42];
Rights::$privateYouth=true;
checkResult(count($events->invoke(null,$f,false,[],'',0,''))===2);
Rights::$privateYouth=false;
Rights::$youthEvents=[];
$f->events[6]=['id'=>6,'source_key'=>'series:3','payload'=>json_encode(['visibility'=>'public','custom_title'=>'Series']+$local)]+$manual;
checkResult(count($view())===2 && $view()[0]['title']==='Series · Open');
$f->events[5]['payload']=json_encode(['visibility'=>'public','categories'=>[4]]+$local);
checkResult(count($view())===2 && $view()[0]['title']==='Edited' && $view(0,[1])[0]['title']==='Series · Open');
$f->data=['ccmode'=>'month','month'=>'2030-01','category'=>[1]];
$month=ClubCalendar::site();
checkResult(str_contains($month,'Series · Open') && !str_contains($month,'Edited'));
$f->data=[];
$original=$f->events;
$canonical='UID:'.$day['id'].'-'.$day['uid'].'@local';
foreach (['cancelled','moved','tentative'] as $state) {
    foreach ([5,6] as $sourceId) {
        $f->events=$original;
        $source=&$f->events[$sourceId];
        $source['revision']=9;
        $source['payload']=json_encode(['status'=>$state,'template'=>$sourceId===5?17:0]+json_decode($source['payload'],true));
        unset($source);
        foreach ([$view(),$view(-42),$view(5),$view(6),$view(0,[6]),$view(0,[1]),
            $events->invoke(null,$f,true,[],'Open',0,'')] as $selected) {
            checkResult(count($selected)===2 && $selected[1]['status']===$state && $selected[1]['revision']===9);
            if ($state==='cancelled') checkResult($selected[0]['status']==='cancelled');
        }
        unset($f->events[$sourceId===5?6:5]);
        checkResult($view(-42)[1]['status']===$state);
        checkResult(count($view())===2);
    }
}
$f->events=$original;
foreach ([$view(5),$view(6),$view(-42)] as $selected) {
    checkResult(str_contains(CalendarDates::feed($selected,'local'),$canonical));
}
$f->events[5]['payload']=json_encode(['status'=>'cancelled']+$local);
checkResult($view(6)[1]['status']==='confirmed');
$detached=['visibility'=>'public','parts'=>[['uid'=>$day['uid'],'start'=>$moved['start'],'end'=>$moved['start'],
    'time'=>'','until'=>'','label'=>'','status'=>'','place'=>'','note'=>'','snapshot'=>'']]]+$local;
$f->events=[5=>['source_key'=>null,'payload'=>json_encode($detached)]+$manual];
checkResult(count($view())===2 && $view()[0]['kind']==='manual');
$detached['parts'][0]['start']=$detached['parts'][0]['end']='2030-01-02';
$f->events[5]['payload']=json_encode($detached);
checkResult(count($view())===3);
$f->events=$original;
$t->show_calendar=0;
checkResult(!$view());
$f->events=[];
$t->show_calendar=1;
$t->round_days=null;
$t->round_times=null;
$t->calendar_config=$t->series_config=null;
checkResult(count($view())===1 && in_array(6,$view()[0]['ids'],true));
$t->event_date='2030-03-31';
$t->event_time='02:30';
checkResult(str_contains(ClubCalendar::site(null,true),'DTSTART;VALUE=DATE:20300331'));
$t->event_date='0000-00-00';
checkResult(!$view());
MateMateService::$tournaments=[];
checkResult(!$view());
echo "Automatic tournament calendar OK\n";

$filter=new \ReflectionMethod(ClubCalendar::class,'sourceSelected');
foreach (['manual','external','match','tournament','series'] as $kind) {
    checkResult($filter->invoke(null,'own',$kind)===in_array($kind,['manual','external'],true));
    checkResult($filter->invoke(null,'',$kind));
    checkResult($filter->invoke(null,'match',$kind)===($kind==='match'));
}
