<?php
use MateMate\Component\MateMate\Administrator\Shared\TeamBoards as T;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/TeamBoards.php';
function team113(bool $ok,string $why): void {
    if (!$ok) throw new RuntimeException($why);
}
foreach (['alternating','reverse','blocks','half','same','custom'] as $pattern) {
    $base=T::layout(5,$pattern,'team',false,'WWBBW');
    foreach (['team','white','alternating','fixed','mirror'] as $seats) {
        $other=T::layout(5,$pattern,$seats,false,'WWBBW');
        team113(array_column($base,'firstWhite')===array_column($other,'firstWhite'),'seat changed colour');
        $reverse=T::layout(5,$pattern,$seats,true,'WWBBW');
        foreach ($other as $i=>$board) team113($reverse[$i]['firstWhite']!==$board['firstWhite'],'reversal');
    }
}
$layout=T::layout(4,'alternating','mirror');
$match=T::score($layout,['white','draw','draw','white']);
team113($match['bp']==[2,2] && $match['berlin']==[6.5,3.5] && $match['mp']==[1,1],'Berlin 6.5');
team113(T::decision($match,['berlin','manual'])===0,'Berlin winner');
team113(T::decision(T::score($layout,array_fill(0,4,'draw')),['berlin','replay'])==='replay','Berlin tie');
team113(T::score($layout,['white',null,null,null])['mp']===null,'premature points');
team113(T::score($layout,['white','double_forfeit','white_forfeit','black'],[3,1,0])['mp']==[3,0],'forfeits');
$teams=[1=>[11,12,13,14,15],2=>[21,22,23,24]];
team113(T::lineup($teams[1],4,'relative',[11,13,14,15])===[11,13,14,15],'reserve');
foreach ([[11,11],[11,99],[13,11]] as $bad) {
    try { T::lineup($teams[1],4,'relative',$bad); throw new RuntimeException('invalid lineup'); }
    catch (InvalidArgumentException $expected) {}
}
$standings=T::table([1,2,3],[[1,2,$match],[1,3,T::score($layout,['white','black','white','black'])],[2,3,T::score($layout,['black','white','black','white'])]]);
team113($standings[0]->mp==3 && $standings[0]->bh_mp==3 && $standings[0]->sb_mp==5,'MP and opponent products');
echo "PASS team scores, colours, seats, reserves, Berlin and MP products\n";
