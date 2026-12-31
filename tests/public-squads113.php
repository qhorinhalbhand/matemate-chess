<?php
use MateMate\Component\MateMate\Administrator\Shared\PublicSquads;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/PublicSquads.php';
$seasons=[1=>['start'=>'2026-01-01','end'=>'2026-12-31'],2=>['start'=>'2026-10-01','end'=>'2027-09-30']];
$a=['team'=>5,'season'=>1,'publishPage'=>1,'id'=>11];
$b=['season'=>2,'id'=>12]+$a;
foreach ([
    [[$a,$b],0,'2026-09-30',11],
    [[$a,$b],0,'2026-10-01',12],
    [[$a,$b],1,'2027-10-01',11],
    [[$a,$b],0,'2027-10-01',0],
    [[$a,['publishPage'=>0]+$b],0,'2026-10-01',0],
    [[['archived'=>1]+$a],0,'2026-09-30',0],
    [[['archived'=>1]+$a],1,'2026-09-30',11],
    [[['youth'=>1]+$a],1,'2026-09-30',0],
] as [$entries,$season,$date,$expected]) {
    $out=PublicSquads::select($entries,$seasons,$season,$date,true);
    if (($out[5]['id']??0)!==$expected) throw new RuntimeException("Season selection $date");
}
echo "PASS: public squad opt-in and season boundaries\n";
