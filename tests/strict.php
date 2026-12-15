<?php
use MateMate\Component\MateMate\Administrator\Shared\{StrictRules as R,MateMateService as S,Ranking,GameFacts};
define('_JEXEC',1);
foreach (['SingleEngine','StrictRules','GameFacts'] as $file) require_once __DIR__.'/../com_matemate/admin/src/Shared/'.$file.'.php';
function ensure4($ok,$msg){if (!$ok) throw new Exception($msg);}
function refused4($fn){try{$fn();}catch(InvalidArgumentException $e){return;}throw new Exception('invalid setting passed');}
foreach (['blitz'=>['5+3','10+0'],'rapid'=>['10+1','25+10','59+0'],'classic'=>['60+0','90+30']] as $type=>$controls) {
    foreach ($controls as $clock) ensure4(R::clock($clock)===$type,$clock);
}
foreach (['0+0','90+30+30','-3','10+2 delay',''] as $clock) refused4(fn()=>R::clock($clock));
$data=['rule_mode'=>'strict','rules_confirm'=>1,'format'=>'single_rr','time_control'=>'15+10','discipline'=>'rapid'];
foreach (['single_swiss','single_ko','team_ko','monster_dyp','single_rr_double'] as $format) refused4(fn()=>R::profile(['format'=>$format]+$data));
foreach (['time_control'=>'10+0','acceleration'=>'baku','rules_confirm'=>0,'discipline'=>'960','official'=>'rated'] as $k=>$v) refused4(fn()=>R::profile([$k=>$v]+$data));
$t=(object)($data+['rule_profile'=>R::profile($data)]);
refused4(fn()=>Ranking::validate($t,['sb','points'],[]));
refused4(fn()=>Ranking::validate($t,['points','buchholz'],[]));
$p=array_map(fn($id)=>(object)['player_id'=>$id,'entry_dwz'=>0],range(1,4));
$g=[];
foreach ([[1,2,'white_forfeit'],[3,4,'draw'],[1,3,'black'],[2,4,'white'],[1,4,'white'],[2,3,'draw']] as [$w,$b,$r]) {
    $g[]=(object)['white_id'=>$w,'black_id'=>$b,'result'=>$r];
}
$rows=R::standings($p,$g,['points','sb']);
$by=[];
foreach ($rows as $row) $by[$row->player->player_id]=$row;
ensure4($by[1]->sb===2.0 && $by[1]->points===2.0 && $by[1]->played_wins===1 && $by[1]->all_wins===2,'C07 15.2 forfeit and SB');
ensure4($by[3]->sb===3.0 && $by[3]->rank===1 && $by[1]->rank===2,'SB reference');
foreach ([['armageddon','none','armageddon'],['aggregate','blitz','blitz'],['aggregate','none','unknown']] as [$mode,$rating,$expected]){
    $game=(object)['discipline'=>'classic','ko_meta'=>json_encode(['mode'=>$mode,'stage'=>1,'rating'=>$rating])];
    ensure4(GameFacts::discipline($game)===$expected,'historical classification');
}
$g[0]->result_audit='[{"withdrawn":[2]}]';
refused4(fn()=>R::validateWithdrawals($g));
$g[3]->result='black_forfeit';
$g[5]->result='black_forfeit';
R::validateWithdrawals($g);
ensure4(count(R::standings($p,$g,['points','sb']))===3,'withdrawal before half');
echo "PASS RC4 strict Berger, control boundaries, forfeit and game classification\n";
