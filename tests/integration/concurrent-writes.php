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
Factory::$application->loadIdentity(new \Joomla\CMS\User\User());
$op=$argv[3];
if ($op==='setup') {
    $tid=S::createTournament(['title'=>'Concurrency QA','format'=>'single_swiss','discipline'=>'960','rounds'=>1,'rating_mode'=>'auto','published'=>1],1);
    $players=[];
    foreach (['North','South'] as $name) $players[]=S::savePlayer(['first_name'=>$name,'last_name'=>'QA'.bin2hex(random_bytes(5)),'active'=>1]);
    S::addParticipants($tid,$players);
    S::nextRound($tid);
    echo $tid;
    exit;
}
$tid=(int)$argv[4];
$game=S::singleGames($tid)[0];
if ($op==='check') {
    verify(S::tournament($tid)->status==='completed' && in_array($game->result,['white','black'],true),'Final state');
    verify((int)$db->setQuery('SELECT COUNT(*) FROM #__matemate_model_history WHERE tournament_id='.$tid)->loadResult()===2,'Exactly two history rows');
    exit;
}
if ($op==='request') {
    S::finalizeTournament($tid,false);
    $t=S::tournament($tid);
    verify($t->status==='active' && $t->rating_approval_requested,'No publication without E16');
    exit;
}
echo "ready\n";
flush();
if (trim(fgets(STDIN))!=='go') exit(2);
try {
    if ($op==='final') S::finalizeTournament($tid);
    else S::setSingleResult($tid,(int)$game->id,$op,'',$op==='white'?3:4,true);
    echo "saved\n";
} catch (RuntimeException $e) {
    if (!str_contains($e->getMessage(),$op==='final'?'bereits abgeschlossen':'Ergebnisstand')) throw $e;
    echo "stale\n";
}
