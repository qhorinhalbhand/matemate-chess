<?php
define('_JEXEC',1);
require __DIR__.'/../com_tandem/admin/src/Shared/TandemService.php';
use Tandem\Component\Tandem\Administrator\Shared\PrizeEngine as P;
$failed=0;
function test($label,$f){global $failed;try{if(!$f())throw new RuntimeException('unexpected result');echo "PASS: $label\n";}catch(Throwable $e){echo "FAIL: $label: {$e->getMessage()}\n";$failed++;}}
function person($id,$year,$gender){return (object)['id'=>$id,'birth_year'=>$year,'gender'=>$gender];}
$people=[person(1,1980,'m'),person(2,1970,'m'),person(3,2012,'f'),person(4,2010,'f'),person(5,2014,'m'),person(6,1960,'m')];
test('Priority, one prize per person, replacement winners and empty categories',function()use($people){$config=P::validate(['rank1'=>10,'rank2'=>9,'rank3'=>7,'female'=>6,'u1'=>4,'u1_age'=>16,'u2'=>3,'u2_age'=>18,'o1'=>2,'o1_age'=>60]);$a=array_column(P::allocate($config,$people,2026),'player_id','key');return $a===['rank1'=>1,'rank2'=>2,'rank3'=>3,'female'=>4,'u1'=>5,'u2'=>null,'o1'=>6];});
test('Duplicate values rejected',function(){try{P::validate(['rank1'=>10,'rank2'=>10,'rank3'=>8]);return false;}catch(InvalidArgumentException){return true;}});
test('Birth year and gender eligibility; strict U and Ü boundaries',function(){ $c=P::validate(['rank1'=>1,'rank2'=>2,'rank3'=>3,'u1'=>10,'u1_age'=>12,'o1'=>9,'o1_age'=>60,'female'=>8]);$a=array_column(P::allocate($c,[person(1,2014,'m'),person(2,1966,'m'),person(3,0,''),person(4,2015,'m'),person(5,1965,'d'),person(6,0,'f')],2026),'player_id','key');return $a['u1']===4&&$a['o1']===5&&$a['female']===6;});
exit($failed?1:0);
