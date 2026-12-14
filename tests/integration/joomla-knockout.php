<?php
/** CLI smoke test. Writes synthetic records to a disposable local Joomla database. */
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;


if (PHP_SAPI !== 'cli' || ($argv[2] ?? '') !== '--synthetic-local-test' || !is_file($argv[1].'/configuration.php')) exit(2);
define('_JEXEC',1);
define('JPATH_BASE',realpath($argv[1]));
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';
$container = Factory::getContainer();
$container->alias('session','session.cli')->alias(Joomla\CMS\Session\Session::class,'session.cli')
    ->alias(Joomla\Session\SessionInterface::class,'session.cli');
Factory::$application = $container->get(Joomla\Console\Application::class);
require JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/MateMateService.php';
$db = $container->get(DatabaseInterface::class);
function verify(bool $ok,string $label): void
{
    if (!$ok) throw new RuntimeException($label);
    echo "PASS: $label\n";
}

if (!preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/D',(new JConfig())->host)) exit(2);
$suffix=bin2hex(random_bytes(5));
$players=[];
for ($rank=1;$rank<=153;$rank++) {
    // Reversed DWZ order would produce the wrong seeds if the discipline were ignored.
    $players[]=S::savePlayer(['first_name'=>'KoFixture'.$rank,'last_name'=>$suffix,'active'=>1,
        'dwz'=>1200+$rank,'rapid_elo'=>2000-$rank]);
}
$tid=S::createTournament(['title'=>'KO '.$suffix,'format'=>'single_ko','discipline'=>'rapid',
    'event_date'=>'2027-01-09','time_control'=>'10+5','published'=>0],1);
S::addParticipants($tid,array_reverse($players));
for ($r=1;$r<=8;$r++) {
    $rid=S::nextRound($tid,false,$r-1);
    $games=array_values(array_filter(S::singleGames($tid),static fn($g)=>(int)$g->round_id===$rid));
    if ($r===1) {
        $state=S::tournament($tid);
        $seeds=json_decode($state->ko_plan,true,512,JSON_THROW_ON_ERROR)['seeds'];
        verify($seeds===$players && (int)$state->rounds===8,'153 rapid seeds, eight rounds');
        $byes=array_map('intval',array_column(S::individualByes($rid),'player_id'));
        sort($byes);
        verify($byes===array_slice($players,0,103),'Automatic advancement of the top 103');
        $rank=array_flip($players);
        foreach ($games as $game) {
            if ($rank[$game->white_id]+$rank[$game->black_id]!==255) throw new RuntimeException('Unexpected first-round opponents');
        }
    }
    verify(count($games)===($r===1 ? 25 : 2**(8-$r)), 'Round '.$r.' has '.count($games).' encounters');
    foreach ($games as $game) S::setSingleResult($tid,(int)$game->id,$rank[$game->white_id]<$rank[$game->black_id]?'white':'black','',1,true);
}
S::finalizeTournament($tid);
verify(count(S::singleGames($tid))===152 && (int)S::standings($tid)[0]->player->player_id===$players[0],
    '152 real matches, first seed wins');

$table=S::standings($tid);
verify(array_count_values(array_column($table,'rank'))===[1=>1,2=>1,3=>2,5=>4,9=>8,17=>16,33=>32,65=>64,129=>25],
    'Shared placements from actual elimination stage, including all 25 preliminary losses');

$manual=S::createTournament(['title'=>'Reseed '.$suffix,'format'=>'single_ko','discipline'=>'classic'],1);
$field=array_reverse(array_slice($players,0,8));
S::addParticipants($manual,$field);
S::nextRound($manual,false,0,'manual',['seeding'=>'manual','seeds'=>array_combine($field,range(1,8)),'reseed'=>'1']);
foreach(S::singleGames($manual) as $i=>$game) S::setSingleResult($manual,(int)$game->id,$i?'white':'black','',1,true);
S::nextRound($manual,false,1);
$next=array_slice(S::singleGames($manual),4);
verify([(int)$next[0]->white_id,(int)$next[0]->black_id,(int)$next[1]->white_id,(int)$next[1]->black_id]
    ===[$field[7],$field[1],$field[2],$field[3]],'Original manual priorities retained on reseeding');
foreach([2,3] as $round) {
    if ($round===3) S::nextRound($manual,false,2);
    foreach (S::singleGames($manual) as $game) {
        if ($game->result===null) S::setSingleResult($manual,(int)$game->id,'white','',1,true);
    }
}
S::finalizeTournament($manual);
$de=S::createTournament(['title'=>'Double elimination '.$suffix,'format'=>'single_ko','discipline'=>'classic',
    'ko_rules'=>['double'=>'reset']],1);
S::addParticipants($de,array_slice($players,0,5));
for ($r=0;$r<12 && S::singleCanDraw(S::tournament($de));$r++) {
    $rid=S::nextRound($de,false,$r);
    $bracket=json_decode(S::tournament($de)->ko_plan,true);
    $games=S::singleGames($de);
    $frame=\MateMate\Component\MateMate\Administrator\Shared\DoubleElimination::state($bracket,$games);
    foreach ($games as $g) if ((int)$g->round_id===$rid) {
        $choice=$frame['kind']==='GRAND'?$frame['pairs'][0][1]:(int)$g->white_id;
        S::setSingleResult($de,(int)$g->id,$choice===(int)$g->white_id?'white':'black','',1,true);
    }
}
S::finalizeTournament($de);
verify(count(S::singleGames($de))===9 && $frame['kind']==='RESET' && S::standings($de)[1]->rank===2,
    'Five entrants, second losses and reset final');
foreach (['swiss'=>2,'rr'=>3] as $mode=>$offset) {
    $tid=S::createTournament(['title'=>'Hybrid '.$suffix.$mode,'format'=>'single_ko','discipline'=>'classic',
        'ko_rules'=>['qualification'=>$mode,'qual_rounds'=>2,'cut'=>2]],1);
    S::addParticipants($tid,array_slice($players,0,4));
    for ($i=0;$i<=$offset;$i++) {
        $rid=S::nextRound($tid,false,$i);
        foreach (S::singleGames($tid) as $g) if ((int)$g->round_id===$rid) {
            S::setSingleResult($tid,(int)$g->id,$i<$offset?'draw':'white','',1,true);
        }
    }
    S::finalizeTournament($tid);
    verify(array_column(S::standings($tid),'rank')===[1,2,3,3],$mode.' tied qualification, locked cut and final');
}
$tid=S::createTournament(['title'=>'Pause '.$suffix,'format'=>'single_ko','ko_rules'=>['double'=>'reset']],1);
S::addParticipants($tid,array_slice($players,0,3));
S::setParticipantActive($tid,$players[2],false,0);
$rid=S::nextRound($tid);
$games=S::singleGames($tid);
$first=$games[0];
S::correctSinglePairings($tid,$rid,[$first->id=>[$first->black_id,$first->white_id]],0,S::pairingRevision($games,0));
try {
    S::setSingleResult($tid,(int)$first->id,'white','',1,true);
    throw new Exception('Stale game accepted');
} catch (RuntimeException $expected) {}
$g=S::singleGames($tid)[0];
S::setSingleResult($tid,(int)$g->id,'white','',1,true);
S::nextRound($tid,false,1);
$final=S::singleGames($tid)[1];
S::setSingleResult($tid,(int)$final->id,$final->white_id===$g->white_id?'white':'black','',1,true);
S::finalizeTournament($tid);
verify(count(S::standings($tid))===2 && (int)S::tournament($tid)->rounds===2,'Paused player excluded, stale colour form refused, no reset needed');
echo 'Joomla '.JVERSION.PHP_EOL;
