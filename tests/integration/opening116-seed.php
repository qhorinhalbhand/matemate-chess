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

use MateMate\Component\MateMate\Administrator\Shared\OpeningBook as B;
use MateMate\Component\MateMate\Administrator\Shared\OpeningPlan as P;
if (!str_starts_with((new JConfig())->db,'mmci') || (new JConfig())->dbprefix!=='chain_') exit(2);
$players=[];
for ($i=1;$i<=20;$i++) {
    $players[]=S::savePlayer(['first_name'=>'Plan'.$i,'last_name'=>$suffix,'active'=>1,'elo'=>1200+10*$i]);
}

$entry=(object)['id'=>1,'name'=>'Damengambit','moves'=>'1. d4 d5 2. c4','eco'=>'D06','notation'=>'en'];
$tid=S::createTournament(['title'=>'Thema '.$suffix,'discipline'=>'opening','published'=>1,'format'=>'single_swiss','rounds'=>1],1);
$plan=P::create(['source'=>'club'],1,[$entry]);
$db->setQuery('UPDATE #__matemate_tournaments SET opening_plan='.$db->quote($plan).' WHERE id='.(int)$tid)->execute();
S::addParticipants($tid,$players);
S::nextRound($tid,false,0,'swiss',[],0,true,true);
$where=" WHERE type='component' AND element='com_matemate'";
$params=json_decode($db->setQuery('SELECT params FROM #__extensions'.$where)->loadResult(),true,512,JSON_THROW_ON_ERROR);
foreach(['role7qa'=>7,'projectorqa'=>6] as $user=>$role) {
    $id=(int)$db->setQuery('SELECT id FROM #__users WHERE username='.$db->quote($user))->loadResult();
    if (!$id) throw new RuntimeException('Missing user');
    $params['rights_bindings'][]=['user'=>$id,'role'=>$role,'tournament'=>[$tid]];
}
$db->setQuery('UPDATE #__extensions SET params='.$db->quote(json_encode($params,JSON_THROW_ON_ERROR)).$where)->execute();
echo $tid;
