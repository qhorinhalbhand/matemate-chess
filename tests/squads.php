<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\SquadRules as R;
require __DIR__.'/../com_matemate/admin/src/Shared/SquadRules.php';
function verify113($ok,$msg){if(!$ok)throw new RuntimeException($msg);}
$start=1;$players=[];
foreach([1=>8,2=>8,3=>4,4=>4] as $i=>$boards){
    $e=['number'=>$i,'boards'=>$boards,'first'=>$start,'lowest'=>$i===4,'profile'=>'regional','level'=>$i,'class'=>"Level$i",'team'=>$i,'season'=>1,'system'=>'list'];
    $entries[$i]=$e;
    foreach(range(1,$boards+[0,4,2,5,10][$i]) as $pos){
        $p=R::rank($e,$pos);
        $players[$p['rank']]=$p+['entry'=>$i,'joined'=>'2026-02-01','permit'=>'2026-03-01','member'=>true,'active'=>true];
    }
    $start+=$boards;
}
verify113(array_keys($players)===array_merge(range(1,8),range(1001,1004),range(9,16),range(2001,2002),range(17,20),range(3001,3005),range(21,34)),'8/8/4/4');
foreach([[1,2,3,4,5,15,27,34],[1,2,3,4,1002,15,27,34]] as $line)
    verify113(!R::line($entries[1],$line,$players),'valid lineup');
foreach([[1,2,3,4,15,1002,27,34],[1,2,3,4,4,15,27,34],[1,2,3,4,0,15,27,34]] as $line)
    verify113(R::line($entries[1],$line,$players),'invalid order');
verify113(R::line($entries[4],[21,0,22,0],$players),'gap');
$h=[];$p=$players[27];
$test=fn($to,$history,$person,$from)=>R::check($person,$from,$to,'2027-02-10',$history,false);
foreach (['paused','ended','pending','none'] as $inactive) {
    $denied=$test($entries[4],[],$p+['permitState'=>$inactive],$entries[4]);
    verify113(in_array('licence',$denied['block'],true),'suspended permit overrides existing roster date '.$inactive);
}
foreach([4,3,1,2] as $i){
    $r=$test($entries[$i],$h,$p,$entries[4]);
    verify113(!$r['block'] && !$r['review'],'allowed '.$i);
    $h[]=$entries[$i]+['date'=>'2026-10-0'.$i];
}
verify113($test($entries[3],$h,$p,$entries[4])['block'],'fourth');
verify113(!$test($entries[4],$h,$p,$entries[4])['block'],'own');
verify113($test(['profile'=>'nrw']+$entries[2],array_slice($h,0,3),$p,$entries[4])['block'],'2/2');
verify113($test($entries[4],[],$players[1001],$entries[1])['block'],'down');
foreach(['2026-12-31','2027-01-01','2027-01-02'] as $i=>$date){
    verify113((bool)$test($entries[1],$h=[],['joined'=>$date]+$p,$entries[4])['block']===($i===2),'joining');
    verify113((bool)$test(['profile'=>'district']+$entries[1],[],['late'=>true,'permit'=>$date]+$p,$entries[4])['block']===($i>0),'permit');
}
for($i=1;$i<=5;$i++){
    $h[]=['system'=>'squad','date'=>"2027-01-0$i"]+$entries[1];
    verify113((bool)$test($entries[4],$h,$p,$entries[4])['block']===($i>3),'squad loss');
    verify113(!$test(['system'=>'squad']+$entries[1],$h,$players[1],$entries[1])['block'],'own squad');
}
$same=['class'=>'A','level'=>2,'team'=>2]+$entries[2];
$other=['team'=>3]+$same;
$previous=[$same+['date'=>'2026-10-10']];
verify113($test($other,$previous,$p,$entries[4])['block'],'class binding');
verify113(R::check($p,$entries[4],$other,'2027-02-10',$previous,true)['block'],'binding in playoff');
verify113(!R::check($p,$entries[4],$same,'2027-02-10',array_fill(0,3,$previous[0]),true)['block'],'extra playoff quota');
$match=['date'=>'2027-01-02','time'=>'10:00','duration'=>180,'roundKey'=>'A'];
verify113(R::overlap($match,['date'=>'2027-02-03']+$match),'same round moved');
verify113(!R::overlap($match,['roundKey'=>'B','time'=>'13:00']+$match),'same day, different round');
verify113(R::overlap($match,['roundKey'=>'B','time'=>'12:59']+$match),'overlap');
verify113(!R::overlap(['group'=>'A']+$match,['group'=>'B','date'=>'2027-02-02']+$match),'different competitions');
verify113(R::overlap(['group'=>'A']+$match,['group'=>'B']+$match),'physical overlap');
verify113(R::internal(['active'=>true,'member'=>true,'visibility'=>'none']),'private member');
verify113(!R::internal(['active'=>true,'member'=>false,'visibility'=>'full']),'non-member');
echo "PASS RC3 mixed quotas, ranks, limits, dates\n";
