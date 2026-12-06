<?php
require __DIR__.'/../com_tandem/admin/src/Shared/RatingEngine.php';
require __DIR__.'/../com_tandem/admin/src/Shared/TournamentRules.php';
use Tandem\Component\Tandem\Administrator\Shared\RatingEngine as R;
use Tandem\Component\Tandem\Administrator\Shared\TournamentRules as T;
$fail=0;
function test($name,$fn){global $fail;try{if(!$fn())throw new RuntimeException('unexpected result');echo "PASS: $name\n";}catch(Throwable $e){++$fail;echo "FAIL: $name: {$e->getMessage()}\n";}}
$entry=[1=>2400,2=>1400,3=>2200,4=>1600]; // equal team averages
$counts=[1=>0,2=>30,3=>100,4=>29];
$matches=[['a'=>[1,2],'b'=>[3,4],'aWon'=>true],['a'=>[1,2],'b'=>[3,4],'aWon'=>false]];
test('Default K at exact boundaries',fn()=>array_map(fn($n)=>R::kForGames($n),[0,29,30,99,100,500])===[40,40,24,24,16,16]);
test('Custom K and thresholds',fn()=>R::kForGames(15,R::policy(['first_limit'=>10,'second_limit'=>20,'k_new'=>36,'k_intermediate'=>22,'k_established'=>12]))===22);
test('Invalid thresholds rejected',function(){try{R::policy(['first_limit'=>100,'second_limit'=>50]);return false;}catch(InvalidArgumentException $e){return true;}});
test('Different K within one team and threshold crossed after a real match',fn()=>R::tournamentChanges($entry,$counts,$matches,'auto',R::policy(),24)===[1=>0.0,2=>0.0,3=>0.0,4=>-8.0]);
test('Equal team averages, individual K',fn()=>R::tournamentChanges($entry,$counts,[$matches[0]],'auto',R::policy(),24)===[1=>20.0,2=>12.0,3=>-8.0,4=>-20.0]);
test('Legacy fixed K remains zero sum',fn()=>R::tournamentChanges($entry,$counts,[$matches[0]],'fixed',R::policy(),24)===[1=>12.0,2=>12.0,3=>-12.0,4=>-12.0]);
test('Unrated tournament produces no rating writes',fn()=>R::tournamentChanges($entry,$counts,$matches,'unrated',R::policy(),24)===[]);
test('No played match produces no rating writes',fn()=>R::tournamentChanges($entry,$counts,[],'auto',R::policy(),24)===[]);
test('Unequal teams expected score uses team means',function()use($counts,$matches){$r=R::tournamentChanges([1=>2400,2=>1400,3=>2200,4=>2000],$counts,[$matches[0]],'auto',R::policy(),24);return abs($r[1]-30.389877)<0.00001 && abs($r[2]-18.233926)<0.00001 && abs($r[3]+12.155951)<0.00001;});
test('Changing rating mode is locked after first round',fn()=>T::canChangeRatingMode('planned',0)&&!T::canChangeRatingMode('planned',1)&&!T::canChangeRatingMode('completed',0)&&T::permissionForTask('change_rating_mode')==='core.edit');
exit($fail?1:0);
