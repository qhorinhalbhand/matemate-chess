<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
require __DIR__.'/calendar-visibility.php';
require_once __DIR__.'/../com_matemate/admin/src/Shared/Schedule.php';
require_once __DIR__.'/../com_matemate/admin/src/Shared/EventDetails.php';
$schedule=new \ReflectionMethod(ClubCalendar::class,'schedule');
$t=(object)['id'=>42,'event_date'=>'2027-08-01','event_time'=>'17:30','registration_minutes'=>30,
    'round_times'=>'{"_open":[{"date":"","times":[""]}]}','location'=>'Hall'];
$days=$schedule->invoke(null,$t);
checkResult(count($days)===1 && $days[0]['start']==='2027-08-01' && $days[0]['time']==='17:30');
checkResult(str_contains($days[0]['note'],'18:00') && !$days[0]['until']);
$t->round_days='{"2027-08-01":2,"2027-08-03":1}';
$t->round_times='{"2027-08-01":["18:05","19:10"],"_meta":{"2027-08-01":{"events":[{"time":"19:10","end":"20:30"},{"time":"23:30","internal":true}]}}}';
$days=$schedule->invoke(null,$t);
checkResult(count($days)===2 && $days[0]['time']==='17:30' && $days[0]['until']==='20:30');
checkResult(str_contains($days[0]['note'],'18:05') && !str_contains($days[0]['note'],'23:30') && !$days[1]['time']);
checkResult(DisplayDate::compact('2027-01-08')==='08-01-27' && DisplayDate::compact('2027-08-01')==='01-08-27');
$f->data=['cc'=>['complete'=>1,'title'=>'Test','categories'=>[1,4],'status'=>'confirmed','visibility'=>'public','color'=>'#00AA11',
    'parts'=>[['start'=>'2099-01-08','color'=>'#aabbcc'],['start'=>'2099-08-01']]]];
ClubCalendar::manage('calendar_save',$input);
$id=count($f->events);
$all=$list(true,$id);
checkResult(array_column($all,'color')===['#aabbcc','#00aa11']);
$f->data['cc']['color']='#fffff;';
try { ClubCalendar::manage('calendar_save',$input);throw new \Exception('Unsafe color accepted'); } catch (\DomainException) {}
$f->data=['cc_level'=>[1],'cc_team'=>[4]];
checkResult(count($list(true,$id))===2);
$f->data['cc_audience']=[5];
checkResult(!$list(true,$id) && !$list(false,$id));
$f->data=['cc_sources'=>['match']];
checkResult(!$list(true,$id) && $list(true,$newId)[0]['kind']==='match');
echo "PASS RC7 calendar fallback, dates, source restrictions and colors\n";

class SeriesService {
    public static function find($id,$public){return (object)['title'=>'Series'];}
    public static function events($id,$public){return MateMateService::$tournaments;}
}
MateMateService::$tournaments[42]=$t;
$t->published=true;
$t->title='Source';
$linked=$f->events[$id];
$linked['source_key']='series:1';
$f->events[$id]=$linked;
$linked['source_key']='tournament:42';
$linked['id']=$id+1;
$f->events[$id+1]=$linked;
$f->data=['cc_sources'=>['series']];
checkResult(count($list(true))===2);
$f->data=['cc_sources'=>['series','tournament']];
checkResult(count($list(true))===2 && $list(true)[0]['title']==='Source');
$t->published=false;
checkResult(!$list(true));
$t->published=true;
$next=new \ReflectionMethod(ClubCalendar::class,'calendarPeriod');
checkResult($next->invoke(null,$days,'2027-08-02 18:00')===['2027-08-03','',1]);
checkResult($next->invoke(null,$days,'2027-08-04 18:00')===['2027-08-03','',0]);

$f->data=['calendar_id'=>$id+1,'revision'=>1,'cc'=>['complete'=>1,'source'=>'tournament:42','detach'=>1,
    'categories'=>[1,4],'visibility'=>'public','status'=>'confirmed']];
Rights::$denied=['H15'];
try { ClubCalendar::manage('calendar_save',$input);throw new \Exception('Unauthorised detach'); } catch (\DomainException) {}
Rights::$denied=[];
ClubCalendar::manage('calendar_save',$input);
$t->published=false;
checkResult($f->events[$id+1]['source_key']===null && count($list(true,$id+1))===2);
checkResult($list(true,$id+1)[0]['title']==='Source');
echo "PASS RC7 detached event retains published source dates and title\n";
