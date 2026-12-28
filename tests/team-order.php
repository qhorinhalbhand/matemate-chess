<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/TeamOrder.php';
function ensureTeam(bool $ok):void { if(!$ok) throw new \LogicException('Team ranking'); }
$base=['season'=>5,'rankGroup'=>'Open','roster'=>[]];
$teams=[];
foreach([8,6,4] as $i=>$n) $teams[33-$i]=['id'=>33-$i,'rankIndex'=>10*($i+1),'boards'=>$n]+$base;
$teams[30]=['id'=>30,'rankGroup'=>'U20','rankIndex'=>1,'boards'=>4]+$base;
$teams[29]=['id'=>29,'season'=>6,'rankIndex'=>1,'boards'=>6]+$base;
foreach([33=>[1,8,1001],32=>[9,14,2001],31=>[15,18,19],30=>[1,4,5]] as $id=>$numbers){
 $scope=TeamOrder::range($teams,$teams[$id]);
 ensureTeam([$scope['start'],$scope['end'],$scope['reserve']]===$numbers);
}
$teams[33]['roster']=[1=>['order'=>3],2=>['order'=>1001]];
$teams[32]['roster']=[3=>['order'=>9]];
$teams[30]['roster']=[1=>['order'=>1]];
ensureTeam(TeamOrder::valid($teams,$teams[33]));
$bad=$teams[33];
$bad['roster'][3]['order']=0;
ensureTeam(!TeamOrder::valid($teams,$bad));
$bad=$teams[33];
$bad['roster'][2]['order']=3;
ensureTeam(!TeamOrder::valid($teams,$bad));
$bad['roster'][2]['order']=9;
ensureTeam(!TeamOrder::valid($teams,$bad));
$bad=$teams[33];
$bad['boards']=9;
ensureTeam(!TeamOrder::valid($teams,$bad));
$pool=TeamOrder::pool($teams,$teams[33]);
ensureTeam(array_keys($pool)===[1,2,3]);
ensureTeam(TeamOrder::lineup($pool,[1,3],8)===[1,3]);
ensureTeam(TeamOrder::lineup($pool,[2,3],8)===[2,3]);
foreach([[3,2],[1,1],[9],[0,2],[1,2,3]] as $illegal) ensureTeam(TeamOrder::lineup($pool,$illegal,2)===null);
ensureTeam(TeamOrder::lineup([1=>[],2=>[]],[2,1],2)===[2,1]);
ensureTeam(TeamOrder::title(['title'=>'U20 A','age'=>20],['away'=>true,'title'=>'B'])==='U20 B – A');
ensureTeam(TeamOrder::title(['title'=>'A','age'=>14],['away'=>false,'title'=>'B'])==='U14 A – B');
$common=['date'=>'2099-08-03','time'=>'22:00','duration'=>240,'state'=>'confirmed'];
$next=['date'=>'2099-08-04','time'=>'01:00']+$common;
ensureTeam(TeamOrder::overlaps($common,$next));
ensureTeam(!TeamOrder::overlaps($common,['time'=>'02:00']+$next));
ensureTeam(!TeamOrder::overlaps($common,['state'=>'cancelled']+$next));
ensureTeam(!TeamOrder::overlaps($common,['duration'=>0]+$next));
ensureTeam(!TeamOrder::overlaps($common,['time'=>'']+$next));
echo "PASS group rank blocks, reserve order, parallel groups and age prefixes\n";
