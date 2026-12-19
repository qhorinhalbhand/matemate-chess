<?php
/** CLI smoke test. Writes synthetic records to a disposable local Joomla database. */
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\PlayingDays;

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

// No shared records are changed. Unique synthetic names allow reruns on the same local fixture.
$suffix=bin2hex(random_bytes(5));
$players=[];
for ($i=1;$i<=6;$i++) {
    $players[]=S::savePlayer(['first_name'=>'RoundFixture'.$i,'last_name'=>$suffix,'active'=>1]);
}
$tid=S::createTournament(['title'=>'Berger '.$suffix,'format'=>'single_rr_double','discipline'=>'classic',
    'event_date'=>'2027-01-09','time_control'=>'3+2',
    'round_days'=>"09-01-2027 4 09:00 09:30 - 11:00\n10-01-2027 4\n17-01-2027 2",'published'=>1],1);
$five=array_slice($players,0,5);
S::addParticipants($tid,$five);
try {
    S::setStartNumbers($tid,array_fill_keys($five,1),'manual');
    throw new LogicException('Duplicate numbers accepted');
} catch (InvalidArgumentException $expected) {}
S::setStartNumbers($tid,array_combine($five,range(1,5)),'manual');
S::nextRound($tid,true,0);
$t=S::tournament($tid);
$games=S::singleGames($tid);
verify(count(S::rounds($tid))===10 && count($games)===20,'All rounds drawn for five-player double round robin');
verify((int)$games[0]->white_id===$five[1] && (int)$games[0]->black_id===$five[4]
    && (int)$games[10]->white_id===$five[4] && (int)$games[10]->black_id===$five[1], 'Manual numbers and reverse colors');
verify(str_contains(PlayingDays::summary($t),'09:30') && str_contains(PlayingDays::lines($t),'09-01-2027 4 09:00 09:30 - 11:00'), 'Short controls with per-round start times');
verify(str_contains(PlayingDays::summary($t),'17.01.2027')
    && str_contains(PlayingDays::summary($t),'9–10'), 'Non-consecutive final playing day');
foreach ($games as $i=>$g) {
    S::setSingleResult($tid,(int)$g->id,$i===0?'white_forfeit':'draw','',1,true);
    if ($i===1) {
        try {
            S::addParticipants($tid,[$players[5]],10);
            throw new LogicException('Late entry accepted');
        } catch (RuntimeException $expected) {}
    }
}
S::finalizeTournament($tid);
verify(S::tournament($tid)->status==='completed' && count(S::tournamentPlayers($tid))===5,'Result entry, forfeit, roster lock and finalization');
$tid=S::createTournament(['title'=>'Random teams '.$suffix,'format'=>'rr_random','rating_mode'=>'unrated','event_date'=>'2027-01-09',
    'time_control'=>'60 Minuten','round_days'=>"09-01-2027 2\n10-01-2027 1"],1);
S::addParticipants($tid,$players);
S::createRandomTeams($tid);
S::setStartNumbers($tid,[],'random');
$numbers=json_decode(S::tournament($tid)->rr_start_order,true,512,JSON_THROW_ON_ERROR);
verify(count(array_unique($numbers))===3,'Random team numbers');
S::nextRound($tid);
$matches=S::matches($tid);
verify(count($matches)===3 && count(S::rounds($tid))===3,'Odd team field has a rest every round');
foreach ($matches as $i=>$m) S::setMatchResult((int)$m->id,(int)$m->team1_id,1,true,$tid,0,false,$i===0);
S::finalizeTournament($tid);
verify((int)S::matches($tid)[0]->forfeit===1 && S::tournament($tid)->status==='completed','Tandem forfeit and completion');
if (($argv[3] ?? '') === '--prepare-upgrade') {
    $tid = S::createTournament(['title'=>'Upgrade fixture','format'=>'single_rr','discipline'=>'rapid',
        'event_date'=>'2027-01-09','time_control'=>'10+5','published'=>1],1);
    S::addParticipants($tid,$players);
    S::setStartNumbers($tid,[],'random');
    S::nextRound($tid);
    verify(S::tournament($tid)->status === 'active', 'Active fixture for installer guard');
}
echo 'Joomla '.JVERSION.PHP_EOL;
function check(string $label,callable $test): void { verify($test(),$label); }
$ids=$players;
require __DIR__.'/round-cases.php';
