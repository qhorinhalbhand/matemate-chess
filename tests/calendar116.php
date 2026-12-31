<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
require __DIR__.'/calendar-visibility.php';
use MateMate\Component\MateMate\Administrator\Shared\CalendarDates as D;

$night=['start'=>'2027-01-01','end'=>'2027-01-02','time'=>'19:00','until'=>'00:00'];
checkResult(!D::overlaps($night,'2027-01-02','2027-01-02'));
checkResult(DisplayDate::compact('2027-01-01',true)==='Fr., 01-01-27');
checkResult(DisplayDate::month('2027-01')==='Januar 2027');
checkResult(DisplayDate::full('2027-01-01')==='Freitag, 01. Januar 2027');
$parts=new \ReflectionMethod(ClubCalendar::class,'parts');
$normalise=fn($p)=>$parts->invoke(null,['parts'=>[$p]],[])[0];
foreach (['2027-01-01'=>'2027-01-02','2027-01-31'=>'2027-02-01','2027-12-31'=>'2028-01-01','2028-02-28'=>'2028-02-29'] as $day=>$next) {
    foreach (['00:00','02:00'] as $until) {
        $p=$normalise(['start'=>$day,'time'=>'19:00','until'=>$until]);
        checkResult($p['end']===$next && D::overlaps($p,$next,$next)===($until!=='00:00'));
    }
}
foreach (['2027-03-27'=>7,'2027-10-30'=>9] as $day=>$hours) {
    $p=$normalise(['start'=>$day,'time'=>'19:00','until'=>'03:00']);
    checkResult(D::minutes($p)===$hours*60);
}
checkResult($normalise(['start'=>'2027-01-01','time'=>'17:30','until'=>'19:00'])['end']==='2027-01-01');
checkResult($normalise(['end'=>'2027-01-04']+$night)['end']==='2027-01-04');
foreach ([['end'=>'2027-01-01'],['end'=>'','until'=>'19:00'],['end'=>'','until'=>'15:00']] as $invalid) {
    try { $normalise($invalid+$night); throw new \Exception('Invalid or unconfirmed dates accepted'); } catch (\DomainException) {}
}
checkResult($normalise(['end'=>'','until'=>'15:00','confirm_long'=>1]+$night)['end']==='2027-01-02');
$cc=['title'=>'Chess club','short_title'=>'Abend','complete'=>1,'categories'=>[1],'status'=>'confirmed','visibility'=>'public',
    'repeat'=>'weekly','count'=>52,'parts'=>[['start'=>'2091-01-05','time'=>'19:00','until'=>'02:00']]];
$f->data=['cc'=>$cc];
ClubCalendar::manage('calendar_save',$input);
$id=count($f->events);
$all=$list(true,$id);
checkResult(count($all)===52 && $all[51]['end']==='2091-12-29');
checkResult(count($events->invoke(null,$f,true,[],'Abend',$id,''))===52);
checkResult(str_contains(D::feed($all,'test'),'DTEND:20910106T010000Z'));
unset($cc['repeat']);
$cc['parts']=json_decode($f->events[$id]['payload'],true)['parts'];
$cc['parts'][2]['time']='18:30';
$f->data=['calendar_id'=>$id,'revision'=>1,'cc'=>$cc];
ClubCalendar::manage('calendar_save',$input);
$cc['parts'][1]['time']='19:30';
$cc['parts'][1]['scope']='following';
$f->data=['calendar_id'=>$id,'revision'=>2,'cc'=>$cc];
foreach ([[],['H13'],['H08'],['H12']] as $denied) {
    Rights::$denied=$denied;
    $f->data['cc']['parts'][1]['confirm_scope']=(int)(bool)$denied;
    try { ClubCalendar::manage('calendar_save',$input); throw new \Exception('Missing confirmation or rights'); } catch (\DomainException) {}
}
Rights::$denied=[];
ClubCalendar::manage('calendar_save',$input);
$after=$list(true,$id);
checkResult(array_column($all,'uid')===array_column($after,'uid'));
checkResult(array_slice(array_column($after,'time'),0,4)===['19:00','19:30','18:30','19:30']);
$auto=$normalise(['start'=>'2027-01-01','time'=>'19:00','until'=>'02:00']);
checkResult(!empty($auto['auto_end']));
$manual=$normalise(['start'=>'2027-01-01','time'=>'19:00','until'=>'23:00','end'=>'2027-01-01','auto_end'=>'0']);
checkResult(isset($manual['auto_end']) && !$manual['auto_end']);
$matchId=ClubCalendar::syncMatch(23,0,4,$match);
$f->data=['calendar_id'=>$matchId,'revision'=>1,'cc'=>['complete'=>1,'short_title'=>'PSV I']];
Rights::$denied=['H06'];
try { ClubCalendar::manage('calendar_short',$input); throw new \Exception('Missing publish right'); } catch (\DomainException) {}
Rights::$denied=[];
try { ClubCalendar::manage('calendar_short',$input); throw new \Exception('Competing fixture editor'); } catch (\DomainException) {}
// Simulate the short title already present on a 1.1.0 calendar record.
$row=$f->events[$matchId];
$payload=json_decode($row['payload'],true);
$payload['short_title']='PSV I';
$f->events[$matchId]['payload']=json_encode($payload);

ClubCalendar::syncMatch(23,$matchId,4,['title'=>'New name']+$match);
checkResult($list(true,$matchId)[0]['short']==='PSV I' && $list(true,$matchId)[0]['title']==='New name');
echo "Calendar RC6 OK\n";
