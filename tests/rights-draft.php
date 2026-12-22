<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

require __DIR__.'/../com_matemate/admin/src/Shared/Rights.php';
require __DIR__.'/../com_matemate/admin/src/Shared/RightsDraft.php';

$binding=['group'=>4,'role'=>7,'area'=>[46],'delegate'=>true,'omit'=>['E16'],'tournament'=>[8]];
$choices=['group'=>[4=>'Test'],'user'=>[2=>'Alex'],'area'=>[1=>'Youth',46=>'Legacy'],'tournament'=>[8=>'Cup']];
$draft=RightsDraft::start(['rights_bindings'=>[$binding]]);
if ($draft['bindings']!==[$binding]) throw new \LogicException('Lossy migration');
RightsDraft::validate($draft,$choices);
foreach ([[],[$binding+['extra'=>[]]],[['user'=>2]+$binding],[['role'=>1,'user'=>2]],[['role'=>4,'user'=>999]]] as $bad) {
    try {
        RightsDraft::validate(['bindings'=>$bad]+$draft,$choices);
        throw new \LogicException('Bad draft accepted');
    } catch (\InvalidArgumentException $expected) {}
}
foreach (['N08','N04','L09','E14','H04','O01'] as $code) {
    $base=['N08'=>3,'N04'=>5,'L09'=>13,'E14'=>8,'H04'=>6,'O01'=>9][$code];
    if (in_array('+',RightsDraft::scopes($base,$code),true)) throw new \LogicException($code);
}
echo "Draft validation passed\n";
