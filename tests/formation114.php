<?php
use MateMate\Component\MateMate\Administrator\Shared\TeamState as State;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/TeamState.php';
$s=State::start(['boards'=>4,'system'=>'rr']);
$pool=range(1,16);
$groups=array_chunk($pool,4);
$draw=State::formation($s,$pool,$groups);
if (count($draw['teams'])!==4) throw new RuntimeException('4 teams');
foreach ([[[1],[1]],[[2],[17]],[[1,2]]] as $invalid) {
    try { State::formation($s,$pool,$invalid); throw new RuntimeException('accepted invalid team'); }
    catch (InvalidArgumentException $expected) {}
}
echo "PASS formation from tournament pool\n";
