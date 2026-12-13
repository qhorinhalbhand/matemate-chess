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
    foreach ($games as $game) S::setSingleResult($tid,(int)$game->id,'white','',1,true);
}
S::finalizeTournament($tid);
verify(count(S::singleGames($tid))===152 && (int)S::standings($tid)[0]->player->player_id===$players[0],
    '152 real matches, first seed wins');

$manual=S::createTournament(['title'=>'Reseed '.$suffix,'format'=>'single_ko','discipline'=>'classic'],1);
$field=array_reverse(array_slice($players,0,8));
S::addParticipants($manual,$field);
S::nextRound($manual,false,0,'manual',['seeding'=>'manual','seeds'=>array_combine($field,range(1,8)),'reseed'=>'1']);
foreach(S::singleGames($manual) as $i=>$game) S::setSingleResult($manual,(int)$game->id,$i?'white':'black','',1,true);
S::nextRound($manual,false,1);
$next=array_slice(S::singleGames($manual),4);
verify([(int)$next[0]->white_id,(int)$next[0]->black_id,(int)$next[1]->white_id,(int)$next[1]->black_id]
    ===[$field[1],$field[7],$field[2],$field[3]],'Original manual priorities retained on reseeding');
foreach([2,3] as $round) {
    if ($round===3) S::nextRound($manual,false,2);
    foreach (S::singleGames($manual) as $game) {
        if ($game->result===null) S::setSingleResult($manual,(int)$game->id,'white','',1,true);
    }
}
S::finalizeTournament($manual);
echo 'Joomla '.JVERSION.PHP_EOL;
