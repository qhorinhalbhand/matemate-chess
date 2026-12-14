<?php
use MateMate\Component\MateMate\Administrator\Shared\Qualification as Q;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/Qualification.php';
$rows=[];
foreach ([1,2,2,2,5] as $i=>$rank) $rows[]=(object)['rank'=>$rank,'player'=>(object)['player_id'=>$i+1]];
foreach (range(1,20) as $_) {
    $plan=Q::qualify($rows,['count'=>3,'tie'=>'lot','seed'=>'rank'],[]);
    if ($plan['seeds'][0]!==1 || in_array(5,$plan['seeds']) || array_values($plan['tail'])!==[4,5]) throw new Exception('cut');
}
foreach ([[1,2,3,4,5],[1,1,1,1,1],[2,1,3,4,5]] as $i=>$order) {
    try {
        Q::qualify($rows,['count'=>3,'tie'=>'manual','seed'=>'rank'],['order'=>array_combine(range(1,5),$order),'confirm'=>1]);
        if ($i) throw new Exception('invalid order');
    } catch (InvalidArgumentException $e) {if (!$i) throw $e;}
}
echo "PASS: qualification cutoff, tied ranks and explicit decisions\n";
