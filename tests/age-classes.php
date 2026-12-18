<?php
define('_JEXEC', 1);
require __DIR__.'/../com_matemate/admin/src/Shared/PrizeEngine.php';
require __DIR__.'/../com_matemate/admin/src/Shared/EventDetails.php';
use MateMate\Component\MateMate\Administrator\Shared\AgeClass as A;
use MateMate\Component\MateMate\Administrator\Shared\PrizeEngine as P;

function check(bool $ok, string $case): void {
    if (!$ok) throw new RuntimeException($case);
}
foreach ([2026,2027] as $year) {
    foreach (['u8'=>2018,'u10'=>2016,'u12'=>2014,'u14'=>2012,'u16'=>2010,'u18'=>2008,'u20'=>2006,
        's50'=>1976,'s60'=>1966,'s65'=>1961] as $key=>$birth) {
        $birth += $year-2026;
        $direction = $key[0]==='u' ? 1 : -1;
        $prize = $direction===1 ? 'u1' : 'o1';
        foreach ([-1,0,1] as $offset) {
            $born=$birth+$offset*$direction;
            check(A::matches($born,$year,$key)===($offset>=0),"$key $year $born");
            check(!A::matches(0,$year,$key),"$key unknown");
            foreach (['01-01','12-31'] as $day) {
                $player=(object)['id'=>1,'birth_year'=>$born,'birth_date'=>"$born-$day"];
                $award=P::allocate([$prize=>14,$prize.'_age'=>(int)substr($key,1)],[$player],$year)[0];
                check($award['player_id']===($offset>=0 ? 1 : null),"Prize $key $born $day");
            }
        }
    }
}
$t=(object)['event_date'=>'2018-12-01'];
check(A::year($t)===2018,'historical');
$t->age_year=2019;
check(A::year($t)===2019,'season');
check(A::matches(0,2026,'unknown') && !A::matches(0,2026,'adult'),'unknown');
check(A::youth(2009,2026,17) && !A::youth(2008,2026,17),'custom');
echo "PASS age classes and prize boundaries\n";
