<?php
use MateMate\Component\MateMate\Administrator\Shared\Withdrawal;
require_once __DIR__.'/../com_matemate/admin/src/Shared/Withdrawal.php';
$t=(object)['decisions_json'=>'[{"reason":"note"},{"out":[3,9],"from":4,"prior":{"3":1,"9":0}}]'];
if(Withdrawal::state($t,3)['from']!==4 || Withdrawal::state($t,9)['prior'][9]!==0 || Withdrawal::state($t,1)) throw new Exception('Withdrawal team');
$t->decisions_json='[{"out":[3],"from":2},{"out":[3],"undo":true}]';
if(Withdrawal::state($t,3)) throw new Exception('Undo');
echo "PASS withdrawal ledger\n";
