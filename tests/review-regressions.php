<?php
/** Regression tests for Beta 4 review, independent of Joomla. */
require_once __DIR__ . '/../com_matemate/admin/src/Shared/RatingEngine.php';
require_once __DIR__ . '/../com_matemate/admin/src/Shared/TournamentRules.php';
require_once __DIR__ . '/../com_matemate/admin/src/Shared/PairingEngine.php';
use MateMate\Component\MateMate\Administrator\Shared\RatingEngine as R;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules as T;
use MateMate\Component\MateMate\Administrator\Shared\PairingEngine as P;
$failures=0;
function check(string $label, callable $test): void {
    global $failures;
    try { if (!$test()) throw new RuntimeException('unexpected result'); echo "PASS: $label\n"; }
    catch (Throwable $e) { $failures++; echo "FAIL: $label: {$e->getMessage()}\n"; }
}
check('Elo 2200.00 displays as 2200', fn()=>method_exists(R::class,'display') && R::display(2200.0)==='2200');
check('Elo 2200.65 rounds to 2201 without altering storage', fn()=>method_exists(R::class,'display') && R::display(2200.65)==='2201');
check('signed Elo delta has no decimal places or negative zero', fn()=>method_exists(R::class,'displayDelta') && R::displayDelta(12.6)==='+13' && R::displayDelta(-0.2)==='0' && R::displayDelta(-12.6)==='-13');
check('player creation requires core.create', fn()=>method_exists(T::class,'permissionForTask') && T::permissionForTask('save_player',0)==='core.create');
check('player edit requires core.edit', fn()=>method_exists(T::class,'permissionForTask') && T::permissionForTask('save_player',5)==='core.edit');
check('player deletion requires core.delete', fn()=>method_exists(T::class,'permissionForTask') && T::permissionForTask('delete_player')==='core.delete');
check('turnier creation requires core.create', fn()=>method_exists(T::class,'permissionForTask') && T::permissionForTask('create_tournament')==='core.create');
check('all tournament mutation tasks require core.edit', function(){if(!method_exists(T::class,'permissionForTask'))return false;foreach(['add_participants','create_fixed_team','delete_team','randomize_teams','set_team_name','generate_round','set_result','finalize_tournament','toggle_published','toggle_archived'] as $task)if(T::permissionForTask($task)!=='core.edit')return false;return true;});
check('unknown mutation rejected', function(){if(!method_exists(T::class,'permissionForTask'))return false;try{T::permissionForTask('invented');return false;}catch(InvalidArgumentException $e){return true;}});
check('frontend reporting cannot change unpublished tournament', fn()=>method_exists(T::class,'canReportResult') && !T::canReportResult(false,false) && T::canReportResult(true,false) && T::canReportResult(false,true));
check('Swiss bye can move to another team if preferred bye blocks all matches', function(){
    $items=[['id'=>1,'points'=>0,'rating'=>1200],['id'=>2,'points'=>1,'rating'=>1500],['id'=>3,'points'=>1,'rating'=>1600]];
    $r=P::swiss($items,[P::pairKey(2,3)]);return $r['bye']['id']!==1 && count($r['pairs'])===1;
});
check('integer Elo in edit form without losing fractional ratings', fn()=>method_exists(R::class,'inputValue') && R::inputValue(2200.0)==='2200' && R::inputValue(2200.65)==='2200.65');
check('Swiss round limit with even and odd teams', fn()=>method_exists(T::class,'maxRematchFreeRounds') && T::maxRematchFreeRounds(4,false)===3 && T::maxRematchFreeRounds(5,false)===5);
check('strict DYP quartet rule allows only one round for four players', fn()=>method_exists(T::class,'maxRematchFreeRounds') && T::maxRematchFreeRounds(4,true)===1 && T::maxRematchFreeRounds(8,true)===7);
check('round count may be shortened to generated rounds but never below them', fn()=>method_exists(T::class,'canChangeRoundCount') && T::canChangeRoundCount(3,3,false,false) && !T::canChangeRoundCount(2,3,false,false) && !T::canChangeRoundCount(3,3,true,false) && !T::canChangeRoundCount(3,3,false,true));
check('MonsterDYP tries alternative partners if the first combination blocks all opponents', function(){
    if(!method_exists(P::class,'dypRoundPartners')) return false;
    $players=[];for($i=1;$i<=8;$i++)$players[]=['id'=>$i,'points'=>0,'rating'=>1900-$i*10];
    $initial=P::dypPartners($players,[],false);
    $history=[];for($i=0;$i<4;$i++)for($j=$i+1;$j<4;$j++)$history[]=P::quartetKey(array_column($initial[$i],'id'),array_column($initial[$j],'id'));
    $alternative=P::dypRoundPartners($players,[], $history,false);
    $teams=[];foreach($alternative as $i=>$pair)$teams[]=['id'=>$i+1,'members'=>array_column($pair,'id'),'points'=>0,'rating'=>($pair[0]['rating']+$pair[1]['rating'])/2];
    $swiss=P::swiss($teams,$history);return count($swiss['pairs'])===2 && $alternative!==$initial;
});
exit($failures ? 1 : 0);
