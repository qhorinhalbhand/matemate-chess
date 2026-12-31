<?php
use MateMate\Component\MateMate\Administrator\Shared\CompactBracket as B;
use MateMate\Component\MateMate\Administrator\Shared\KnockoutDuel as D;
define('_JEXEC',1);
foreach (['Knockout','PairingEngine','SingleEngine','KnockoutDuel','CompactBracket'] as $file) require_once __DIR__.'/../com_matemate/admin/src/Shared/'.$file.'.php';
$rules=D::rules(['games'=>1],1,'classic');
$games=[];
foreach ([[1,4,'white'],[2,3,null]] as [$a,$b,$result]) {
    foreach (D::start($a,$b,1,$rules) as [$w,$z,$m])
        $games[]=(object)['id'=>count($games)+1,'round_no'=>1,'white_id'=>$w,'black_id'=>$z,'ko_meta'=>json_encode($m),'result'=>$result];
}
$plan=['seeds'=>[1,2,3,4],'reseed'=>false];
$tree=B::rows($plan,$games,1,1,false,fn($id)=>'P'.$id,'W','Bye');
if ($tree[0]['next']!==['P1','W 2','']) throw new RuntimeException(json_encode($tree));
$tree=B::rows($plan,[],0,1,false,fn($id)=>'P'.$id,'W','Bye');
if ($tree) throw new RuntimeException('unpublished');
echo "PASS partial knockout winners and publication guard\n";
