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
if (getenv('MM_TEST_WORKTREE')==='1') require __DIR__.'/../../com_matemate/admin/src/Shared/MateMateService.php';
else require JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/MateMateService.php';
$db = $container->get(DatabaseInterface::class);
function verify(bool $ok,string $label): void
{
    if (!$ok) throw new RuntimeException($label);
    echo "PASS: $label\n";
}

if (!preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/D',(new JConfig())->host)) exit(2);
$suffix=bin2hex(random_bytes(5));
$players=[];
for ($rank=1;$rank<=8;$rank++) {
    // Reversed DWZ order would produce the wrong seeds if the discipline were ignored.
    $players[]=S::savePlayer(['first_name'=>'KoFixture'.$rank,'last_name'=>$suffix,'active'=>1,
        'dwz'=>1200+$rank,'rapid_elo'=>2000-$rank]);
}

function check(string $label,callable $test): void {verify($test(),$label);}
$ids=$players;
require __DIR__.'/../fixtures/ko112.php';
$de=S::createTournament(['title'=>'Double elimination '.$suffix,'format'=>'single_ko','discipline'=>'classic',
    'ko_rules'=>['double'=>'reset']],1);
S::addParticipants($de,array_slice($players,0,8));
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
verify(count(S::singleGames($de))===15 && $frame['kind']==='RESET' && S::standings($de)[1]->rank===2,
    'D. Eight entrants, second losses and reset final');

$cup=S::createTournament(['title'=>'Odds '.$suffix,'format'=>'single_ko_double','discipline'=>'rapid',
    'ko_rules'=>['stages'=>[['games'=>2,'time'=>'3+2','rating'=>'blitz'],
        ['mode'=>'armageddon','color'=>'alternate','odds'=>'white']]]],1);
S::addParticipants($cup,array_slice($players,0,4));
S::nextRound($cup,false,0);
foreach (['white','white','draw','draw','draw'] as $index=>$score) {
    $groups=\MateMate\Component\MateMate\Administrator\Shared\SingleEngine::knockoutGroups(S::singleGames($cup));
    foreach ($groups as $group) S::setSingleResult($cup,(int)$group[$index]->id,$score,'',1,true);
}
$winners=array_map(static fn($group)=>(int)$group[4]->white_id,$groups);
S::nextRound($cup,false,1);
$games=S::singleGames($cup);
verify(count($games)===12 && !array_diff($winners,[$games[10]->white_id,$games[10]->black_id]),'E. Armageddon draws advance White');
foreach (array_slice($games,10) as $i=>$g) S::setSingleResult($cup,(int)$g->id,$i?'black':'white','',1,true);
S::finalizeTournament($cup);
verify(count(S::singleGames($cup))===12 && S::standings($cup)[0]->player->player_id==$games[10]->white_id,'E. No extra final games');
