<?php
use Tandem\Component\Tandem\Administrator\Shared\BergerSchedule;
define('_JEXEC', 1);
require __DIR__.'/../com_tandem/admin/src/Shared/BergerSchedule.php';
// Schachtiger Paarungstabellen, first page, 3/4 and 5/6 players.
$expected = [[[1,6],[2,5],[3,4]],[[6,4],[5,3],[1,2]],[[2,6],[3,1],[4,5]],[[6,5],[1,4],[2,3]],[[3,6],[4,2],[5,1]]];
foreach ([5,6] as $n) {
    $reference = $expected;
    foreach ($reference as &$r) foreach ($r as &$pair) $pair = array_map(fn($id)=>$id>$n?0:$id,$pair);
    unset($r,$pair);
    if (BergerSchedule::rounds(range(1,$n),false)!==$reference) throw new RuntimeException("Berger $n");
}
$first = [[[1,4],[2,3]],[[4,3],[1,2]],[[2,4],[3,1]]];
$return = array_map(fn($r)=>array_map('array_reverse',$r),$first);
if (BergerSchedule::rounds(range(1,4),true)!==array_merge($first,$return)) throw new RuntimeException('Return legs');
require __DIR__.'/../com_tandem/admin/src/Shared/PlayingDays.php';
$days="2027-01-09 2\n2027-01-10 1\n2027-01-17 1";
foreach ([['60 Minuten',''],['90 Minuten plus 30 Sekunden je Zug',''],['40 Züge, danach 30 Minuten','60']] as [$control,$base]) {
    $record=\Tandem\Component\Tandem\Administrator\Shared\PlayingDays::validate('2027-01-09',$control,$base,$days,4);
    if (array_sum(json_decode($record['round_days'],true))!==4) throw new RuntimeException('Calendar');
}
foreach ([['59+30','',$days],['3+2','120',$days],['60','','2027-02-31 4'],['60','','2027-01-09 3']] as [$control,$base,$input]) {
    try { \Tandem\Component\Tandem\Administrator\Shared\PlayingDays::validate('2027-01-09',$control,$base,$input,4); }
    catch (InvalidArgumentException $expected) { continue; }
    throw new RuntimeException('Invalid calendar accepted');
}
echo "PASS Berger pairings, colors, board order and rest slots.\n";
