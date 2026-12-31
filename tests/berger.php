<?php
use MateMate\Component\MateMate\Administrator\Shared\BergerSchedule;
define('_JEXEC', 1);
require __DIR__.'/../com_matemate/admin/src/Shared/BergerSchedule.php';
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
require __DIR__.'/../com_matemate/admin/src/Shared/PlayingDays.php';
$days="09-01-2027 2 09:00 10:30\n10-01-2027 1\n17-01-2027 1";
foreach ([['3+2',''],['60 Minuten',''],['90 Minuten plus 30 Sekunden je Zug',''],['40 Züge, danach 30 Minuten','60']] as [$control,$base]) {
    $record=\MateMate\Component\MateMate\Administrator\Shared\PlayingDays::validate('2027-01-09',$days);
    if (json_decode($record['round_times'],true)['2027-01-09']!==['09:00','10:30']) throw new RuntimeException('Times');
    if (array_sum(json_decode($record['round_days'],true))!==4) throw new RuntimeException('Calendar');
}
foreach ([['3+0','','09-01-2027 4 25:00'],['3+2','','09-01-2027 4 09:00 08:00'],['60','','2027-02-31 4'],['60','','09-01-2027 1 10:00 11:30']] as [$control,$base,$input]) {
    try { \MateMate\Component\MateMate\Administrator\Shared\PlayingDays::validate('2027-01-09',$input); }
    catch (InvalidArgumentException $expected) { continue; }
    throw new RuntimeException('Invalid calendar accepted');
}
echo "PASS Berger pairings, colors, board order and rest slots.\n";

require_once __DIR__.'/../com_matemate/admin/src/Shared/MateMateService.php';
$t=(object)['format'=>'rr_fixed_double'];
if (!\MateMate\Component\MateMate\Administrator\Shared\MateMateService::isRoundRobin($t)
    || \MateMate\Component\MateMate\Administrator\Shared\PlayingDays::plan((object)['format'=>$t->format,'status'=>'planned','rounds'=>0],8)['actual']!==14)
    throw new RuntimeException('Tandem return legs');
