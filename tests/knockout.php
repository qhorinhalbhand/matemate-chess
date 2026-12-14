<?php
use MateMate\Component\MateMate\Administrator\Shared\Knockout as K;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/Knockout.php';

function verify(bool $ok, string $test): void {
    if (!$ok) throw new RuntimeException($test);
}
foreach (array_merge(range(2,33),[63,64,65,127,128,129,153,206,256,257,512,513,1025]) as $count) {
    $seeds=range(1,$count);
    $depth=(int)ceil(log($count,2));
    verify(K::roundKey(1,$depth,$count)===($count===2**$depth ? (string)$count : 'PRELIMINARY'),"opening $count");
    verify(K::roundKey($depth,$depth,$count)==='2',"final $count");
    $rows=array_map(fn($id)=>(object)['player'=>(object)['player_id'=>$id],'points'=>$id,'sb'=>100-$id],array_reverse($seeds));
    $lost=[];
    foreach($seeds as $id) if($id>1)$lost[$id]=$depth-(int)floor(log($id-1,2));
    $rows=K::rank($rows,$lost);
    foreach($rows as $j=>$row){
        $rank=$j ? 1+2**(int)floor(log($j,2)):1;
        verify($row->rank===$rank && $row->rank_end===min($count,max(1,2*($rank-1))),"shared $count $j");
    }
    $slots=K::slots($seeds);
    $size=count($slots);
    verify($size===2**(int)ceil(log($count,2)),"size $count");
    $draw=K::draw($slots);
    sort($draw['byes']);
    verify($draw['byes']===array_slice($seeds,0,$size-$count),"byes $count");
    foreach ($draw['pairs'] as [$a,$b]) verify($a+$b===$size+1,"opponents $count");
    $played=0; $rounds=0;
    while(count($slots)>1) {
        $draw=K::draw($slots);
        $played+=count($draw['pairs']);
        if (count($slots)>=4) {
            $top=min(8,count($slots),$count);
            $top=2**(int)floor(log($top,2));
            foreach(array_chunk($slots,intdiv(count($slots),$top)) as $part){
                verify(count(array_intersect($part,range(1,$top)))===1,"seed separation $count");
            }
        }
        $slots=K::advance($slots,array_column($draw['pairs'],0),$seeds,false);
        $rounds++;
    }
    verify($played===$count-1 && $rounds===(int)ceil(log($count,2)) && $slots===[1],"completion $count");
    if($count===153) verify($played===152 && $rounds===8,'153');
}
$order=range(1,8);
verify(K::slots($order)===[1,8,4,5,2,7,3,6],'balanced draw');
verify(K::advance(K::slots($order),[8,4,2,3],$order,false)===[8,4,2,3],'fixed after upset');
verify(K::advance(K::slots($order),[8,4,2,3],$order,true)===[2,8,3,4],'reseed after upset');
$people=[];
foreach([13=>0,3=>1600,11=>1800,9=>1600] as $i=>$rating)$people[]=(object)['id'=>$i,'player_id'=>20-$i,'rating'=>$rating];
$ties=[];
foreach (range(1,16) as $seed) {
    $draw=K::seeds($people,'rating','rating',[],new \Random\Randomizer(new \Random\Engine\Mt19937($seed)));
    verify($draw[0]===9 && $draw[3]===7 && !array_diff([17,11],$draw),'rating and missing last');
    $ties[$draw[1]]=true;
}
verify(count($ties)===2,'different lots resolve equal ratings both ways');
verify(K::seeds($people,'rating','manual',[7=>3,17=>2,9=>4,11=>1])===[11,17,7,9],'manual');
$r=K::seeds($people,'rating','random');sort($r);verify($r===[7,9,11,17],'random');
foreach([[7=>1,17=>1,9=>2,11=>3],[7=>1,17=>3,9=>2,8=>4],[7=>1,17=>3,9=>2,11=>5]] as $bad){
    try {K::seeds($people,'rating','manual',$bad); throw new RuntimeException('invalid seeding accepted');}
    catch (InvalidArgumentException $expected) {}
}
echo "PASS: seeded KO, non-powers, 153 entrants, byes, upset paths and manual/random seeds\n";
