<?php
use MateMate\Component\MateMate\Administrator\Shared\Knockout as K;
use MateMate\Component\MateMate\Administrator\Shared\KnockoutDuel as D;
use MateMate\Component\MateMate\Administrator\Shared\TeamKnockout;
define('_JEXEC',1);
class TextStub {public static function _($key){return $key;}}
class_alias(TextStub::class,'Joomla\CMS\Language\Text');
foreach (['Knockout','KnockoutDuel','TeamKnockout','Qualification','SingleEngine','PairingEngine','DoubleElimination'] as $class) {
    require_once __DIR__.'/../com_matemate/admin/src/Shared/'.$class.'.php';
}
class TeamHarness {
    use TeamKnockout { teamRules as public rules; teamBoards as public boards; }
}
function verify4(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException($label);
}
$rows=$loss=[];
foreach (range(1,16) as $i) {
    $rows[]=(object)['team_id'=>$i,'wins'=>$i];
    if ($i>1) $loss[$i]=5-(int)ceil(log($i,2));
}
verify4(array_column(K::rank($rows,$loss),'rank')===[1,2,3,3,5,5,5,5,9,9,9,9,9,9,9,9],'elimination outranks wins');
$plan=['cohort'=>'seed','seeds'=>range(16,1)];
verify4(array_column(K::rank($rows,$loss,[],$plan),'team_id')===[1,2,4,3,8,7,6,5,16,15,14,13,12,11,10,9],'seed within same cohort');
verify4(array_column(K::rank($rows,$loss,[3=>[3],4=>[4]],$plan),'rank')===range(1,16),'placement precedence');
foreach ([2,5,6] as $legs) {
    $rules=json_decode(TeamHarness::rules(['games'=>$legs,'early'=>true,'tie_games'=>3]),true);
    $matches=[];
    foreach (range(1,$legs) as $i) {
        $matches[]=(object)['id'=>$i,'team1_id'=>$i%2?1:2,'team2_id'=>$i%2?2:1,'winner_team_id'=>1,'round_no'=>1];
        $winner=D::state(TeamHarness::boards($rules,$matches))['winner'];
        verify4($winner===(int)($i>$legs/2),'early '.$legs.' leg '.$i);
        if ($winner) break;
    }
}
$rules=json_decode(TeamHarness::rules(['games'=>2,'tie_games'=>3]),true);
$matches=[];
foreach ([1,2,1,2,2] as $i=>$winner) {
    $matches[]=(object)['id'=>$i+1,'team1_id'=>$i%2?2:1,'team2_id'=>$i%2?1:2,'winner_team_id'=>$winner,'round_no'=>1];
    verify4(D::state(TeamHarness::boards($rules,$matches))['winner']===($i===4?2:0),'tiebreak '.$i);
}
$rules=D::config(['overrides'=>['semi'=>['games'=>4],'final'=>['games'=>6],'preliminary'=>['games'=>2]]],1,'classic');
foreach ([4,6] as $depth) {
    verify4(D::forRound($rules,$depth-1,$depth,1)['main']['games']===4,'semi');
    verify4(D::forRound($rules,$depth,$depth,1)['main']['games']===6,'final');
    verify4(D::forRound($rules,1,$depth,1,2**$depth-1)['main']['games']===2,'preliminary');
}
echo "PASS RC4 knockout cohorts, semantic phases and fixed-team duels\n";

foreach (['play_ko','play_rr'] as $mode) {
    $q=['count'=>2,'tie'=>$mode,'seed'=>'rank','play_games'=>2,'extra'=>1,'finish'=>'sudden'];
    $rows=[];
    foreach ([1,2,3,4] as $id) $rows[]=(object)['rank'=>1,'player'=>(object)['player_id'=>$id]];
    $class=\MateMate\Component\MateMate\Administrator\Shared\Qualification::class;
    try {$class::qualify($rows,$q,[]); throw new LogicException('premature cut');} catch (RuntimeException $e) {}
    for ($i=0;$i<100;$i++) {
        $state=$class::playoff($rows,$q);
        if (!isset($state['pair'])) break;
        [$a,$b]=$state['pair'];
        $q['results'][]=[$a,$b,$i<2?'draw':($a<$b?'a':'b')];
    }
    verify4($class::qualify($rows,$q,[])['seeds']===[1,2],'multiple places '.$mode);
}
