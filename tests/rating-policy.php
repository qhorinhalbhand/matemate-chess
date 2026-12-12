<?php
require __DIR__.'/../com_matemate/admin/src/Shared/RatingEngine.php';
require __DIR__.'/../com_matemate/admin/src/Shared/TournamentRules.php';
use MateMate\Component\MateMate\Administrator\Shared\RatingEngine as R;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules as T;
$fail=0;
function test($name,$fn){global $fail;try{if(!$fn())throw new RuntimeException('unexpected result');echo "PASS: $name\n";}catch(Throwable $e){++$fail;echo "FAIL: $name: {$e->getMessage()}\n";}}
foreach (['auto','fixed'] as $mode) {
    test('Reject obsolete persisted mode '.$mode, function() use ($mode) {
        try { R::modeLabel($mode); return false; } catch (InvalidArgumentException $expected) {return true;}
    });
}
foreach (['openskill','glicko2','unrated'] as $mode) {
    test('Display current rating mode '.$mode, fn()=>R::modeLabel($mode)!=='');
}
test('Changing rating mode is locked after first round',fn()=>T::canChangeRatingMode('planned',0)&&!T::canChangeRatingMode('planned',1)&&!T::canChangeRatingMode('completed',0)&&T::permissionForTask('change_rating_mode')==='core.edit');
exit($fail?1:0);
