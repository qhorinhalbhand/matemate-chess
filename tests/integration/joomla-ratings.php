<?php
/** CLI smoke test. Writes synthetic records to a disposable local Joomla database. */
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\ModernRatings as M;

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
verify((int)$db->setQuery('SELECT COUNT(*) FROM #__matemate_ratings')->loadResult()===2*count(S::players()),'Two states per existing player');
$pool = [];
foreach (range(1,4) as $i) {
    $pool[] = S::savePlayer(['first_name'=>'Synthetic'.$i,'last_name'=>'Model','active'=>1,'dwz'=>1600,'elo'=>1700]);
}
$initial = class_exists(\MateMate\Component\MateMate\Administrator\Shared\InitialRating::class) ? 1200 : 1500;
foreach (['monster_dyp'=>'openskill','single_swiss'=>'glicko2'] as $format=>$system) {
    $default = $system==='glicko2' && is_file(JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/Chess960Migration.php') ? 1620 : $initial;
    $data = ['title'=>'Local test '.$system,'format'=>$format,'discipline'=>'960','rounds'=>1,'rating_mode'=>'auto','published'=>1];
    $tid = S::createTournament($data,1);
    $duplicate = S::createTournament($data,1);
    S::addParticipants($tid,$pool);
    S::addParticipants($duplicate,$pool);
    S::nextRound($tid);
    $rejected=false;
    try { S::nextRound($duplicate); } catch (RuntimeException $e) { $rejected=str_contains($e->getMessage(),'laufenden Wertungsturnier'); }
    verify($rejected && !S::rounds($duplicate),'Same discipline reservation '.$system);
    S::deleteTournament($duplicate);
    if ($system==='openskill') {
        $m=S::matches($tid)[0];
        S::setMatchResult((int)$m->id,(int)$m->team1_id,1,true,$tid);
    } else {
        foreach (S::singleGames($tid) as $g) S::setSingleResult($tid,(int)$g->id,'white','',1,true);
    }
    verify(M::state($pool[0],$system)['rating']==$default && !M::state($pool[0],$system)['played'],'No early publication '.$system);
    S::finalizeTournament($tid);
    foreach ($pool as $pid) {
        $state = M::state($pid,$system);
        verify($state['played']===1 && $state['uncertainty']<350 && $state['rating']!=$default
            && S::player($pid)->dwz==1600 && M::history($pid,true)[0]->system===$system,'Final state '.$system.' '.$pid);
    }
    if ($system==='openskill') {
        $row=$db->setQuery("SELECT * FROM #__matemate_predictions WHERE tournament_id=$tid")->loadObject();
        verify($row->probability_a==0.5 && count(json_decode($row->details,true)['before'])===4,'Pre-match prediction');
    }
    $rejected=false;
    try { S::finalizeTournament($tid); } catch (RuntimeException $e) { $rejected=str_contains($e->getMessage(),'bereits abgeschlossen'); }
    verify($rejected,'Duplicate publication blocked '.$system);
}
foreach ($pool as $pid) {
    $stats=S::playerRatingStats(S::player($pid));
    verify($stats['played']===1 && $stats['chess960']['played']===1
        && $stats['peak']>=$initial && $stats['chess960']['peak']>=$default,'Profile statistics for both models');
}
if ($file=getenv('MM_PROFILE_FILE')) file_put_contents($file,(string)$pool[0]);
echo 'Joomla '.JVERSION.' / PHP '.PHP_VERSION.' / '.$db->getVersion().PHP_EOL;
