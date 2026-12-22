<?php
use MateMate\Component\MateMate\Administrator\Shared\{SingleEngine, Ranking, MateMateService as S, RankingView};
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/MateMateService.php';
function expectRanking($actual,$expected): void {
    if($actual!==$expected) throw new Exception(var_export([$actual,$expected],true));
}
$single=(object)['format'=>'single_swiss'];
$team=(object)['format'=>'swiss_fixed'];
$ko=(object)['format'=>'single_ko'];
expectRanking(Ranking::config($single)['active'],['points','buchholz','sb']);
foreach([[$single,[]],[$single,['points','points']],[$team,['black_wins']],[$team,['direct']],[$single,['rating']],[$ko,['points']]] as [$t,$criteria]){
    try { Ranking::validate($t,$criteria,[]); throw new Exception('invalid ranking accepted'); }
    catch (InvalidArgumentException $e) {}
}
expectRanking(Ranking::initial($single,['ranking'=>['sb'=>'active','points'=>'active','black_wins'=>'info']]),
    ['active'=>['sb','points'],'info'=>['black_wins']]);
foreach ([[$team,['black_wins'=>'active']],[$ko,['points'=>'active']],[$single,['points'=>'bad']],
    [(object)['format'=>'single_rr','rule_profile'=>'strict'],['sb'=>'active']]] as [$event,$selection]) {
    try { Ranking::initial($event,['ranking'=>$selection]); throw new Exception('invalid creation ranking'); }
    catch (InvalidArgumentException $expected) {}
}
$players=array_map(fn($i)=>(object)['player_id'=>$i,'entry_dwz'=>0],range(1,4));
$g=fn($w,$b,$r)=>(object)['white_id'=>$w,'black_id'=>$b,'result'=>$r];
$games=[$g(1,2,'black'),$g(1,3,'white_forfeit'),$g(3,4,'draw')];
$rows=SingleEngine::standings($players,$games,[4=>1]);
$ids=fn($rows)=>array_map(fn($row)=>$row->player->player_id,$rows);
$rank=fn($order)=>Ranking::sort($rows,$order,$games);
expectRanking($ids($rank(['points','sb','buchholz'])),[4,2,1,3]);
expectRanking(array_column($rank(['points']),'rank'),[1,2,2,4]);
expectRanking($ids($rank(['played_wins','points'])),[2,4,1,3]);
expectRanking(array_column($rank(['all_wins']),'rank'),[1,1,3,3]);
expectRanking($ids($rank(['black_wins']))[0],2);
expectRanking($ids($rank(['points','direct'])),[4,2,1,3]);
expectRanking(array_column($rank(['direct']),'rank'),[1,1,1,1]);
$mini=[$g(1,2,'black'),$g(1,3,'white'),$g(2,3,'white')];
$group=array_slice($rows,0,4);
$group=array_filter($group,fn($r)=>$r->player->player_id!==4);
expectRanking($ids(Ranking::sort($group,['direct'],$mini)),[2,1,3]);
expectRanking(array_column(Ranking::sort($group,['direct'],$mini,2),'rank'),[1,1,1]);
$people = [(object)['id'=>10,'birth_year'=>2017,'prize_rank'=>2],(object)['id'=>11,'birth_year'=>2018,'prize_rank'=>2]];
$awards = fn($choice)=>\MateMate\Component\MateMate\Administrator\Shared\PrizeEngine::allocate(
    ['u1'=>14,'u1_year'=>2015,'u1_choice'=>$choice],$people,'2026-01-01');
expectRanking($awards(0)[0]['player_ids'],[10,11]);
expectRanking($awards(11)[0]['player_id'],11);
expectRanking($awards(99)[0]['player_ids'],[10,11]);
$settings = ['points'=>[10,10],'bonus'=>0,'planned'=>2,'drops'=>0,'order'=>['total','first']];
$series = \MateMate\Component\MateMate\Administrator\Shared\SeriesScoring::standings($settings,[1=>[1=>2,2=>1,3=>1]]);
expectRanking(array_keys($series),[2,3,1]);
expectRanking(array_column($series,'rank'),[1,1,3]);
echo "Ranking checks passed\n";
