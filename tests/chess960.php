<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\Chess960 as C;
require __DIR__.'/../com_matemate/admin/src/Shared/Chess960.php';
function ensure960(bool $ok):void { if (!$ok) throw new Exception('Chess960'); }
$seen=[];
for ($n=0;$n<960;$n++) {
    $rank=C::rank($n);
    ensure960(!isset($seen[$rank]) && count_chars($rank,3)==='BKNQR' /* letters */);
    $seen[$rank]=true;
    $b=strpos($rank,'B');
    $B=strrpos($rank,'B');
    ensure960(($b+$B)%2===1 && preg_replace('/[NBQ]/','',$rank)==='RKR');
    $rest=str_replace('B','',$rank);
    $pattern=str_replace('Q','',$rest);
    $k=array_search($pattern,['NNRKR','NRNKR','NRKNR','NRKRN','RNNKR','RNKNR','RNKRN','RKNNR','RKNRN','RKRNN'],true);
    ensure960($k!==false && $n===96*$k+16*strpos($rest,'Q')+2*($b%2?$B:$b)+intdiv($b%2?$b:$B,2));
    ensure960(C::board($n)===strtolower($rank).'/pppppppp/8/8/8/8/PPPPPPPP/'.$rank);
}
ensure960(C::rank(518)==='RNBQKBNR' && C::rank(0)==='BBQNNRKR' && C::rank(959)==='RKRNNQBB');
$t=(object)['discipline'=>'960','opening_plan'=>C::create('manual',0,true)];
ensure960(C::published($t,1)===null);
$t->opening_plan=C::change($t,1,'publish',0,[]);
ensure960(C::published($t,22)===0);
try { C::change($t,1,'set',8,[]); throw new Exception('unlocked'); } catch (DomainException) {}
$t->opening_plan=C::create('round',-1,false);
$t->opening_plan=C::prepare($t,[1,2]);
ensure960(C::prepare($t,[1,2])===$t->opening_plan);
$t->opening_plan=C::change($t,1,'publish',0,[]);
ensure960(C::published($t,1)!==null && C::published($t,2)===null);
ensure960(C::releases($t)===[1=>C::published($t,1)]);
ensure960(C::releases((object)['discipline'=>'classic'])===[]);
$t->opening_plan=C::create('select',518,true);
try { C::prepare($t,[1,2]); throw new Exception('Missing manual position'); } catch (DomainException) {}
$t->opening_plan=C::change($t,2,'set',959,[]);
ensure960(C::prepare($t,[1,2])===$t->opening_plan);
foreach ([-1,960] as $n) {
    try { C::create('manual',$n,true); throw new Exception('Range'); } catch (InvalidArgumentException) {}
}
try { C::create('manual',1,false); throw new Exception('Confirmation'); } catch (InvalidArgumentException) {}
$t->opening_plan=C::create('random',-1,false);
ensure960(C::prepare($t,[1,2,3])===$t->opening_plan && C::releases($t)===[]);
$t->opening_plan=C::change($t,1,'publish',0,[]);
ensure960(C::published($t,1)===C::published($t,3) && C::published($t,1)!==null);
echo "960 OK\n";

// https://chess.hu/wp-content/uploads/2023/07/chess960-starting-positions.pdf#page=6
ensure960(C::rank(869)==='QRBBKRNN');
$t->opening_plan=C::create('round',518,true);
$plan=json_decode($t->opening_plan,true);
ensure960($plan['numbers']===[] && $plan['publication']==='pairs' && $plan['unique'] && !$plan['exclude518']);
$rounds=[];
foreach ([869,0,518,959] as $i=>$n) {
    $rounds[]=(object)['round_no'=>$i+1,'phase'=>'draft','status'=>'open'];
    $t->opening_plan=C::change($t,$i+1,'set',$n,[]);
}
ensure960(C::prepare($t,[1,2,3,4])===$t->opening_plan);
ensure960(C::automatic($t,$rounds)===null);
foreach ($rounds as $r) $r->phase='published';
$t->opening_plan=C::automatic($t,$rounds);
ensure960(C::releases($t)===[1=>869] && C::automatic($t,$rounds)===null);
try { C::change($t,2,'publish',0,$rounds); throw new Exception('Future position'); } catch (DomainException) {}
$rounds[0]->status='completed';
$t->opening_plan=C::automatic($t,$rounds);
ensure960(C::releases($t)===[1=>869,2=>0]);
$t->opening_plan=C::create('manual',869,true,'start');
ensure960(C::automatic($t,$rounds)===null);
$rounds[1]->phase='running';
$t->opening_plan=C::automatic($t,$rounds);
ensure960(C::published($t,2)===869);
$t->opening_plan='{"mode":"round","numbers":{"1":0,"2":869},"released":{"1":true},"revision":3}';
ensure960(C::automatic($t,$rounds)===null && C::releases($t)===[1=>0]);
foreach ([869,0,518,959] as $remaining) {
    $plan['numbers']=array_combine(range(1,959),array_diff(range(0,959),[$remaining]));
    $plan['released']=[1=>true];
    $t->opening_plan=json_encode($plan);
    $t->opening_plan=C::prepare($t,[960]);
    ensure960(json_decode($t->opening_plan,true)['numbers'][960]===$remaining);
    try { C::prepare($t,[961]); throw new Exception('Exhaustion'); } catch (DomainException) {}
}
$t->opening_plan=C::create('round',-1,false,'pairs',true,true);
$t->opening_plan=C::prepare($t,range(1,959));
$draw=json_decode($t->opening_plan,true)['numbers'];
ensure960(count(array_unique($draw))===959 && !in_array(518,$draw,true));
echo "960 lifecycle OK\n";
