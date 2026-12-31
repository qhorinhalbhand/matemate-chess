<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\Signup;
require __DIR__.'/../com_matemate/admin/src/Shared/Signup.php';
foreach ([32,100,500,1000] as $n) {
    $s=Signup::start('player',['enabled'=>true,'auto'=>true,'verify'=>false,'wait'=>true,'promote'=>true,'limit'=>intdiv($n,2)]);
    $start=hrtime(true);
    for ($i=1;$i<=$n;$i++) Signup::add($s,['name'=>'Synthetic '.$i,'email'=>"id$i@example.invalid"],1000+$i);
    for ($i=1;$i<=intdiv($n,2);$i++) Signup::change($s,$i,'withdraw',5000+$i);
    if (Signup::used($s)!==intdiv($n,2) || $s['rows'][$n]['state']!=='confirmed') throw new RuntimeException('waitlist');
    printf("PASS %d registrations, %d withdrawals, %.1f ms, %d bytes\n",$n,intdiv($n,2),(hrtime(true)-$start)/1e6,strlen(json_encode($s)));
}
