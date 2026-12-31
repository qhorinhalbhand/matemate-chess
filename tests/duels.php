<?php
use MateMate\Component\MateMate\Administrator\Shared\KnockoutDuel as D;
use MateMate\Component\MateMate\Administrator\Shared\Knockout as K;
define('_JEXEC',1);
foreach (['Knockout','PairingEngine','SingleEngine','KnockoutDuel'] as $file) require_once __DIR__.'/../com_matemate/admin/src/Shared/'.$file.'.php';
function checkDuel(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException($label);
}
function play(array &$games,array $stage,int $place=1,int $r=1,int $a=1,int $b=2): void {
    foreach ($stage as [$w,$z,$m]) {
        $games[]=(object)['id'=>count($games)+1,'round_no'=>$r,'white_id'=>$w,'black_id'=>$z,'ko_meta'=>json_encode($m),'result'=>'draw'];
    }
}
$rules=D::rules(['games'=>6,'early'=>true,'stages'=>[['games'=>2,'time'=>'15+10','rating'=>'rapid'],['mode'=>'armageddon','color'=>'alternate']]],1,'classic');
$games=[];
for($n=1;$n<=4;$n++) {
    play($games,$n===1?D::start(1,2,1,$rules):D::next($games,$rules));
    $games[$n-1]->result=$n%2?'white':'black';
    checkDuel(D::state($games,1)['winner']===($n===4?1:0),'clinch '.$n);
}
checkDuel(!D::next($games,$rules),'no unused games');
foreach ($games as $g) $g->result='draw';
for ($n=0;$n<4;$n++) play($games,D::next($games,$rules));
checkDuel(count($games)===9 && D::meta($games[6])['rating']==='rapid','two aggregate tiebreak games');
checkDuel(D::state($games,1)['winner']===$games[8]->black_id && $games[8]->result==='draw' && D::meta($games[8])['rating']==='none','armageddon draw');
$games[6]->result='white';
try {D::state($games,1);throw new RuntimeException('obsolete played game accepted');} catch (DomainException $ok) {}
try {D::rules(['stages'=>[['games'=>2]]],1,'classic');throw new RuntimeException('unterminated stages');} catch (InvalidArgumentException $ok) {}
$arm=D::rules(['stages'=>[['mode'=>'armageddon','color'=>'bid','white_inc'=>3,'white_from'=>61]]],1,'960');
$games=[];
play($games,D::start(1,2,1,$arm));
play($games,D::next($games,$arm));
$g=$games[1];
checkDuel(D::pending(D::meta($g)),'bid required');
[$w,$b,$m]=D::assign($g,['a'=>180,'b'=>205]);
checkDuel($b===$g->white_id && $m['black']===180 && $m['white_from']===61 && !D::pending($m),'bid result');
try {D::assign($g,['a'=>180,'b'=>241]);throw new RuntimeException('invalid bid');} catch (InvalidArgumentException $ok) {}
foreach (['manual','higher','lower'] as $color) {
    $g->ko_meta=json_encode(['color'=>$color]+D::meta($g));
    [$w,$b,$m]=D::assign($g,['black'=>2]);
    checkDuel($w===1 && $b===2 && $m['assigned'],'colour choice');
}
$rules=D::config(['stages'=>[['mode'=>'sudden','games'=>3,'repeat'=>true]],'overrides'=>['2'=>['games'=>4],'final'=>['games'=>6],'bronze'=>['games'=>2]]],1,'classic');
checkDuel(D::forRound($rules,2,4,1)['main']['games']===4 && D::forRound($rules,4,4,1)['main']['games']===6 && D::forRound($rules,4,4,3)['main']['games']===2,'round overrides');
$games=[];
play($games,D::start(1,2,1,$rules));
for ($i=1;$i<=12;$i++) {
    play($games,D::next($games,$rules));
    checkDuel($games[$i]->white_id===($i%2?2:1) && D::meta($games[$i])['stage']===(int)ceil($i/3),'alternating replays');
}
foreach ([3,4,5,7,8,9,12,16,23,32,64,128,153,206,256,512,1025] as $n) {
    $plan=['seeds'=>range(1,$n),'reseed'=>false,'placements'=>'all'];
    $games=[];
    $slots=K::slots($plan['seeds']);
    $r=1;
    $rule=D::rules([],1,'classic');
    while (count($slots)>1) {
        $draw=K::draw($slots);
        $seen=[];
        foreach ([1=>$plan['seeds']]+D::places($plan,$games,$r) as $place=>$ids) {
            if (count($ids)<2) continue;
            $pairs=$place===1?$draw['pairs']:K::draw(K::slots($ids))['pairs'];
            foreach ($pairs as [$a,$b]) {
                checkDuel(!isset($seen[$a])&&!isset($seen[$b]),'paired twice');
                $seen[$a]=$seen[$b]=1;
                play($games,D::start($a,$b,$place,$rule),$place,$r);
                end($games)->result='white';
            }
        }
        $slots=K::advance($slots,array_column($draw['pairs'],0),$plan['seeds'],false);
        $r++;
    }
    $places=D::places($plan,$games,$r);
    ksort($places);
    checkDuel(array_keys($places)===range(3,$n) && count(array_unique(array_merge(...array_values($places))))===$n-2,'complete placement '.$n);
}
echo "PASS: clinch, aggregate, Armageddon, corrections, complete placement brackets\n";

$sample=[];
play($sample,D::start(1,2,1,D::rules(['games'=>2,'time'=>'60+0'],1,'classic')));
$sample[0]->result='white';
$sample[1]->result='black';
$display=D::summary($sample);
checkDuel($display['stages'][0]['scores']===['1:0','1:0'] && $display['stages'][0]['total']==='2:0' && $display['winner']===1,'Stable perspective after colour reversal');
$sample[1]->result=null;
checkDuel(!D::summary($sample)['winner'],'Partial result cannot advance');
