<?php
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/MateMateService.php';
require __DIR__.'/../com_matemate/admin/src/Service/AdminRenderer.php';
use MateMate\Component\MateMate\Administrator\Service\AdminRenderer;
use MateMate\Component\MateMate\Administrator\Shared\PrizeEngine as P;
$failed=0;
function test($label,$f){global $failed;try{if(!$f())throw new RuntimeException('unexpected result');echo "PASS: $label\n";}catch(Throwable $e){echo "FAIL: $label: {$e->getMessage()}\n";$failed++;}}
function person($id,$year,$gender,$date=null){return (object)['id'=>$id,'birth_year'=>$year,'gender'=>$gender,'birth_date'=>$date];}
$people=[person(1,1980,'m'),person(2,1970,'m'),person(3,2012,'f'),person(4,2010,'f'),person(5,2014,'m'),person(6,1960,'m')];
test('Creation form uses new podium values and editing preserves historic values',function(){
    $renderer=new AdminRenderer();
    $fields=new ReflectionMethod($renderer,'prizeFields');
    if (!str_contains($fields->invoke($renderer,null,'single',true),' open>')) return false;
    $legacy=(object)['event_date'=>'2025-01-01','prize_config'=>null];
    $custom=(object)['event_date'=>'2025-01-01','prize_config'=>'{"rank1":5,"rank2":4,"rank3":3}'];
    foreach([[$fields->invoke($renderer),[14,13,12]],[$fields->invoke($renderer,$legacy),[10,9,8]],[$fields->invoke($renderer,$custom),[5,4,3]]] as [$html,$expected]){
        foreach($expected as $index=>$value){
            if(!str_contains($html,'name="prizes[rank'.($index+1).']" value="'.$value.'"'))return false;
        }
    }
    return true;
});
test('Prize source matches discipline in creation and editing',function(){
    $renderer=new AdminRenderer();
    $fields=new ReflectionMethod($renderer,'prizeFields');
    foreach(['tandem'=>'Tandem-ELO','960'=>'Chess960-ELO','rapid'=>'Rapid-ELO','blitz'=>'Blitz-ELO','classic'=>'DWZ'] as $discipline=>$label){
        $event=(object)['discipline'=>(string)$discipline,'event_date'=>'2026-01-01'];
        $html=$fields->invoke($renderer,$event);
        if (!str_contains($html,$label) || str_contains($html,'name="prizes[rating_source]"')!==($discipline==='classic')) return false;
    }
    return !str_contains($fields->invoke($renderer,null,'tandem'),'name="prizes[rating_source]"');
});
test('Priority, one prize per person, replacement winners and empty categories',function()use($people){$config=P::validate(['rank1'=>10,'rank2'=>9,'rank3'=>7,'female'=>6,'u1'=>4,'u1_age'=>16,'u2'=>3,'u2_age'=>18,'o1'=>2,'o1_age'=>60]);$a=array_column(P::allocate($config,$people,2026),'player_id','key');return $a===['rank1'=>1,'rank2'=>2,'rank3'=>3,'female'=>4,'u1'=>5,'u2'=>null,'o1'=>6];});
test('Duplicate values rejected',function(){try{P::validate(['rank1'=>10,'rank2'=>10,'rank3'=>8]);return false;}catch(InvalidArgumentException){return true;}});
test('Inclusive U and senior thresholds with year only',function(){ $c=P::validate(['rank1'=>1,'rank2'=>2,'rank3'=>3,'u1'=>10,'u1_age'=>12,'o1'=>9,'o1_age'=>60,'female'=>8]);$a=array_column(P::allocate($c,[person(1,2014,'m'),person(2,1966,'m'),person(3,0,''),person(4,2015,'m'),person(5,1965,'d'),person(6,0,'f')],2026),'player_id','key');return $a['u1']===1&&$a['o1']===2&&$a['female']===6;});
test('Inclusive U cutoff always younger even for obsolete before flag',function(){
    $base=['rank1'=>1,'rank2'=>2,'rank3'=>3,'u1'=>10,'u1_year'=>2016];
    $people=[person(1,2015,'m'),person(2,2016,'m'),person(3,2017,'m')];
    $a=array_column(P::allocate($base+['u_direction'=>'before'],$people,'2026-12-07'),'player_id','key');
    $b=array_column(P::allocate($base+['u_direction'=>'after'],$people,'2026-12-07'),'player_id','key');
    return $a['u1']===2&&$b['u1']===2;
});
test('60+ includes the entire birth cohort regardless of birthday',function(){
    $c=['rank1'=>1,'rank2'=>2,'rank3'=>3,'o1'=>10,'o1_age'=>60];
    $a=array_column(P::allocate($c,[person(1,1966,'m','1966-12-08'),person(2,1966,'m'),person(3,1966,'m','1966-12-07')],'2026-12-07'),'player_id','key');
    return $a['o1']===1;
});
test('Default U direction includes later births',function(){
    $c=['rank1'=>1,'rank2'=>2,'rank3'=>3,'u1'=>10,'u1_year'=>2016];
    $a=array_column(P::allocate($c,[person(1,2017,'m'),person(2,2016,'m'),person(3,2015,'m')],'2026-12-07'),'player_id','key');
    return $a['u1']===1;
});
test('Existing U12 uses event year and preserves younger cohort',function(){
    $c=P::validate(['u1'=>5,'u1_age'=>12],'2026-12-07');
    return $c['u_direction']==='after'&&$c['u1_year']===2014;
});
test('60+ includes year-only and leap day birthdays throughout the year',function(){
    $c=['rank1'=>1,'rank2'=>2,'rank3'=>3,'o1'=>10,'o1_age'=>60];
    $a=array_column(P::allocate($c,[person(1,1966,'m')],'2026-12-31'),'player_id','key');
    $b=array_column(P::allocate($c,[person(2,1964,'m','1964-02-29')],'2025-02-28'),'player_id','key');
    $c=['rank1'=>1,'rank2'=>2,'rank3'=>3,'o1'=>10,'o1_age'=>61];
    $d=array_column(P::allocate($c,[person(2,1964,'m','1964-02-29')],'2025-02-28'),'player_id','key');
    $e=array_column(P::allocate($c,[person(2,1964,'m','1964-02-29')],'2025-03-01'),'player_id','key');
    return $a['o1']===1&&$b['o1']===2&&$d['o1']===2&&$e['o1']===2;
});
test('Beta15 rating prize accepts 14 and excludes unrated or over-limit players',function(){
    $people=[(object)['id'=>1,'prize_rating'=>0],(object)['id'=>2,'prize_rating'=>1601],(object)['id'=>3,'prize_rating'=>1600],(object)['id'=>4,'prize_rating'=>1400]];
    $a=array_column(P::allocate(['rating1'=>14,'rating1_limit'=>1600],$people,2026),'player_id','key');return $a['rating1']===3;
});
exit($failed?1:0);
