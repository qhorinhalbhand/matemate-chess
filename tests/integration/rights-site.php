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
// This fixture intentionally changes ACL on the disposable GitHub runner only.
if (getenv('GITHUB_ACTIONS')!=='true' || (new JConfig())->dbprefix!=='ci_' || !str_starts_with((new JConfig())->db,'mmci')) exit(2);
require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/RoleSetup.php';
$user=Factory::getContainer()->get(\Joomla\CMS\User\UserFactoryInterface::class)->loadUserByUsername('ciuser');
\MateMate\Component\MateMate\Administrator\Shared\RoleSetup::provision($user,$db);
$ids=[];
foreach (['North','South'] as $label) {
    $ids[]=S::savePlayer(['first_name'=>$label,'last_name'=>'Secret110','public_visibility'=>'hidden','active'=>1,'birth_year'=>2008]);
}
$events=[];
foreach (['Assigned','Foreign'] as $title) {
    $id=S::createTournament(['title'=>$title,'format'=>'single_swiss','discipline'=>'rapid','published'=>1,'rounds'=>1],1);
    S::addParticipants($id,$ids);
    S::nextRound($id);
    $rid=(int)S::rounds($id)[0]->id;
    S::roundAction($id,$rid,'start',S::roundRevision($id,$rid),0,0,(int)$user->id);
    $events[]=$id;
}
$group=(int)$db->setQuery("SELECT id FROM #__usergroups WHERE title='Turnierleiter'")->loadResult();
verify($group>2,'Isolated helper group');
$where=" WHERE type='component' AND element='com_matemate'";
$params=json_decode($db->setQuery("SELECT params FROM #__extensions".$where)->loadResult(),true,512,JSON_THROW_ON_ERROR);
$params['rights_bindings']=[['group'=>$group,'role'=>11,'tournament'=>[$events[0]]]];
$db->setQuery('UPDATE #__extensions SET params='.$db->quote(json_encode($params,JSON_THROW_ON_ERROR)).$where)->execute();
echo implode(' ',$events).PHP_EOL;
