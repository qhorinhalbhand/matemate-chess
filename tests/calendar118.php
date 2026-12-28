<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
require __DIR__.'/calendar117.php';
$size=new \ReflectionMethod(ClubCalendar::class,'pageSize');
foreach ([''=>12,'6'=>6,'all'=>0,'custom'=>37,'invalid'=>12] as $choice=>$expected) {
    $f->data=['cc_page_size'=>$choice,'cc_custom_size'=>37];
    checkResult($size->invoke(null,$f,[])===$expected);
}
$f->data=[];
checkResult($size->invoke(null,$f,['page_size'=>'custom','custom_size'=>89])===89);
$f->data=['cc'=>['complete'=>1,'title'=>'Weekly','categories'=>[1],'status'=>'confirmed','visibility'=>'public',
    'repeat'=>'weekly','count'=>52,'parts'=>[['start'=>'2099-01-02']]]];
ClubCalendar::manage('calendar_save',$input);
$id=count($f->events);
$before=json_decode($f->events[$id]['payload'],true);
$before['parts'][2]['status']='cancelled';
$f->data=['calendar_id'=>$id,'revision'=>1,'cc'=>['complete'=>1,'youth'=>1,'title'=>'Weekly']+$before];
try {ClubCalendar::manage('calendar_save',$input);throw new \Exception('Missing confirmation');} catch (\DomainException) {}
$f->data['cc']['confirm_area']=1;
Rights::$denied=['H22'];
try {ClubCalendar::manage('calendar_save',$input);throw new \Exception('Missing area right');} catch (\DomainException) {}
Rights::$denied=[];
ClubCalendar::manage('calendar_save',$input);
$after=json_decode($f->events[$id]['payload'],true);
checkResult($after['youth'] && count($after['parts'])===52 && $after['parts']===$before['parts'] && count($after['area_history'])===1);
echo "PASS RC8 page sizes, protected area change and 52 stable occurrences\n";

$f->data=['calendar_id'=>$id,'revision'=>2,'cc'=>['complete'=>1,'confirm_area'=>1,'youth'=>0,'title'=>'Weekly']+$after];
ClubCalendar::manage('calendar_save',$input);
$again=json_decode($f->events[$id]['payload'],true);
checkResult(!$again['youth'] && $again['parts']===$before['parts'] && count($again['area_history'])===2);

$diagnosis=new \ReflectionMethod(ClubCalendar::class,'calendarDiagnosis');
$f->data=['cc_audience'=>[12]];
$menus=[['<Junior>',$f,null,null]];
$html=$diagnosis->invoke(null,['source_key'=>null]+$again,$again,$menus,[1=>'level',12=>'audience'],'manual');
checkResult(str_contains($html,'CC_GENERAL_CALENDAR') && str_contains($html,'CC_MATCHED') && str_contains($html,'CC_WRONG_AUDIENCE') && str_contains($html,'&lt;Junior&gt;'));
$f->data=['cc_categories'=>[12]];
checkResult(str_contains($diagnosis->invoke(null,['source_key'=>null]+$again,$again,$menus,[1=>'level',12=>'audience'],'manual'),'CC_OLD_CATEGORIES'));
$t->event_date='2027-01-08';
$t->event_time='19:15';
$t->registration_minutes=0;
$t->round_days='{"2027-01-08":1}';
$t->round_times='{"2027-01-08":["19:15"],"_meta":{"2027-01-08":{"durations":[300]}}}';
$overnight=$schedule->invoke(null,$t);
checkResult($overnight[0]['end']==='2027-01-09' && $overnight[0]['until']==='00:15');
checkResult($next->invoke(null,$overnight,'2027-01-09 00:14')[2]===1);
checkResult($next->invoke(null,$overnight,'2027-01-09 00:16')[2]===0);
echo "PASS RC8 diagnostics and overnight tournament eligibility\n";

Rights::$privateYouth=true;
$f->data=['calendar_id'=>$id,'revision'=>3,'cc'=>['complete'=>1,'confirm_area'=>1,'youth'=>1,'title'=>'Weekly']+$again];
try {ClubCalendar::manage('calendar_save',$input);throw new \Exception('Public youth protection bypassed');} catch (\DomainException) {}
$f->data['cc']['visibility']='groups';
$f->data['cc']['groups']=[5];
ClubCalendar::manage('calendar_save',$input);
checkResult(!$list(true,$id) && count($list(false,$id))===52);
$f->guest=true;
checkResult(!$list(false,$id));
$f->guest=false;
Rights::$privateYouth=false;

$t->round_times='[]';
$t->round_days='[]';
$t->event_date='2000-01-01';
$t->published=true;
$history=$f->events[$id];
$history['source_key']='tournament:42';
$f->events[$id]=$history;
$data=json_decode($history['payload'],true);
$f->data=['calendar_id'=>$id,'revision'=>4,'cc'=>['complete'=>1,'source'=>'tournament:42','title'=>'History']+$data];
ClubCalendar::manage('calendar_save',$input);
checkResult($f->events[$id]['source_key']==='tournament:42' && $list(false,$id)[0]['start']==='2000-01-01');
echo "PASS RC8 confidential youth series and historical link retained\n";
