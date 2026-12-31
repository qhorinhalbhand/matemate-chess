<?php
use MateMate\Component\MateMate\Administrator\Shared\TeamState as State;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/TeamState.php';
$s=State::start(['boards'=>4,'system'=>'ko','lineup'=>'relative','chain'=>['berlin','manual']]);
$s=State::roster($s,1,'A',[1,2,3,4,5]);
$s=State::roster($s,2,'B',[6,7,8,9]);
function reject113(callable $fn): void {
    try { $fn(); throw new RuntimeException('invalid edit accepted'); }
    catch (InvalidArgumentException $expected) {}
}
reject113(fn()=>State::roster($s,2,'B',[2,6,7,8]));
$s=State::draw($s);
$s=State::lineup($s,0,0,[1,3,4,5]);
$s=State::result($s,0,0,'white');
reject113(fn()=>State::advance($s));
reject113(fn()=>State::lineup($s,0,0,[2,3,4,5]));
$s=State::result($s,0,1,'draw');
$s=State::result($s,0,2,'draw');
$s=State::result($s,0,3,'white');
$s=State::roster($s,1,'A',[1,2,3,4]);
$s=State::advance($s);
if ($s['winner']!==1 || $s['rounds'][0][0]['players'][0]!==[1,3,4,5]) throw new RuntimeException('snapshot');
reject113(fn()=>State::result($s,0,3,'black'));
echo "PASS rosters, lineup history, corrections and knockout winner\n";
