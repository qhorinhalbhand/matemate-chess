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

use MateMate\Component\MateMate\Administrator\Shared\OpeningBook;
use MateMate\Component\MateMate\Administrator\Shared\PublicIdentity;
use MateMate\Component\MateMate\Administrator\Shared\SeriesService;
use MateMate\Component\MateMate\Administrator\Shared\RatingRenderer;

if (OpeningBook::all()) throw new RuntimeException('Use fixture without existing openings');
$players=[];
foreach (['hidden','first','full','full'] as $i=>$mode) {
    $players[]=S::savePlayer(['first_name'=>'Fixture'.$i,'last_name'=>$suffix,'active'=>1,
        'public_visibility'=>$mode,'elo'=>1500+10*$i,'dwz'=>1700-10*$i]);
}
$tid=S::createTournament(['title'=>'Thematic '.$suffix,'format'=>'single_swiss_double',
    'discipline'=>'opening','pairing_source'=>'elo','rounds'=>2,'published'=>1,'event_comment'=>'Public & safe'],1);
S::addParticipants($tid,$players);
$participants=array_column(S::tournamentPlayers($tid),'public_visibility','player_id');
verify($participants[$players[0]]==='hidden' && $participants[$players[1]]==='first','Live preferences');
verify(PublicIdentity::restrictedLabel(S::player($players[0]))==='F.','Initial only');
verify(RatingRenderer::seedField(S::tournament($tid))==='entry_classic_elo','Classic ELO');
$sid=SeriesService::save(0,'Thematic League '.$suffix,1,0,1,'10',true);
SeriesService::link($sid,$tid);
OpeningBook::save(0,'Gambit','1. e2–e4 e7–e5');
S::setComment($tid,'Public & safe',[2=>'Defence 1. d4 d5'],0);
S::nextRound($tid);
$active=array_column(SeriesService::publishedList(false),'status','id');
verify($active[$sid]==='active','Series running');
OpeningBook::remove((int)OpeningBook::all()[0]->id);
verify(count(S::singleGames($tid))===4,'Two double games');
foreach (S::singleGames($tid) as $g) S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
S::nextRound($tid);
$rounds=S::rounds($tid);
verify($rounds[0]->opening_text==='Gambit · 1. e2–e4 e7–e5' && $rounds[1]->opening_text==='Defence 1. d4 d5','Drawn and specified opening');
verify(str_contains(OpeningBook::commentHtml(S::tournament($tid)),'Public &amp; safe'),'Comment escaped');
verify(S::tournament($tid)->status==='active','Active event blocks upgrades');
echo "Fixture event $tid, series $sid\n";
