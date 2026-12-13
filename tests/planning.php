<?php
use MateMate\Component\MateMate\Administrator\Shared\PlayingDays as Plan;

define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/MateMateService.php';

function verifyPlan(bool $ok, string $test): void
{
    if (!$ok) throw new RuntimeException($test);
}

$t = (object) ['format'=>'single_rr','rounds'=>0,'status'=>'planned','expected_entries'=>6];
$calendar = "09-01-2027 2 09:00 10:30\n10-01-2027 1 11:00\n17-01-2027 1 10:00";
$t = (object)((array)$t + Plan::validate('2027-01-09',$calendar));
foreach ([0=>0,1=>0,2=>1,3=>3,4=>3,5=>5,6=>5,7=>7] as $n=>$count) {
    $plan = Plan::plan($t,$n);
    verifyPlan($plan['actual']===$count && $plan['forecast']===5 && $plan['provisional'], 'Berger/forecast');
}
$large=Plan::plan($t,7);
verifyPlan($large['missing']===3 && $large['unused']===0 && $large['untimed']===0,'extra rounds');
$small=Plan::plan($t,4);
verifyPlan($small['unused']===1 && $small['missing']===0 && $small['untimed']===0,'unused slots');
verifyPlan(Plan::lines($t)===$calendar,'dates survive resizing');
$t->format='single_rr_double';
verifyPlan(Plan::plan($t,5)['actual']===10,'double RR');
foreach (['rr_random','rr_fixed'] as $t->format) verifyPlan(Plan::plan($t,3)['actual']===3,'Tandem teams');
foreach (['single_ko','single_ko_double'] as $t->format) {
    foreach ([2=>1,3=>2,4=>2,5=>3,8=>3,9=>4,153=>8] as $n=>$count) verifyPlan(Plan::plan($t,$n)['actual']===$count,'knockout');
}
$t->rounds=5;
foreach (['single_swiss','single_swiss_double','swiss_random','swiss_fixed','monster_dyp'] as $t->format) {
    verifyPlan(Plan::plan($t,9)['actual']===5 && Plan::plan($t,1)['actual']===5,'manual rounds');
}
$t->format='single_rr';
$t->status='active';
verifyPlan(!Plan::plan($t,42)['provisional'] && Plan::plan($t,42)['actual']===5,'locked');
$t->round_times='{"2027-01-09":["09:00","-"]}';
verifyPlan(Plan::plan($t,2)['untimed']===3,'unknown times');
try {
    Plan::validate('2027-01-09',"09-01-2027 256");
    throw new RuntimeException('Slot limit');
} catch (InvalidArgumentException $expected) {}
echo "PASS: automatic round counts, forecasts, missing and unused slots, frozen schedule\n";
