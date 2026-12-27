<?php
/** Synthetic CI only. Run via role-scenarios.py after the helper scenario. */
use Joomla\CMS\Factory;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\ModernRatings;
use MateMate\Component\MateMate\Administrator\Shared\Rights;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules;

if (PHP_SAPI!=='cli' || getenv('GITHUB_ACTIONS')!=='true' || ($argv[2]??'')!=='--synthetic-local-test'
    || !is_file($argv[1].'/configuration.php')) exit(2);
define('_JEXEC',1);
define('JPATH_BASE',realpath($argv[1]));
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';
$config=new JConfig();
if (!preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/D',$config->host)
    || $config->dbprefix!=='chain_' || !str_starts_with($config->db,'mmci')) exit(2);
$container=Factory::getContainer();
$container->alias('session','session.cli')->alias(Joomla\CMS\Session\Session::class,'session.cli')
    ->alias(Joomla\Session\SessionInterface::class,'session.cli');
Factory::$application=$container->get(Joomla\Console\Application::class);
Factory::$application->loadIdentity(new Joomla\CMS\User\User());
require JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/MateMateService.php';
require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/TournamentRules.php';
$db=$container->get(DatabaseInterface::class);
function checkRole(bool $pass,string $label): void
{
    if (!$pass) throw new RuntimeException($label);
}
checkRole((int)$db->setQuery("SELECT enabled FROM #__extensions WHERE type='plugin' AND folder='behaviour' AND element='compat6'")->loadResult()===0,'compat6');

// On the separate sequential fixture only. No global access, no Joomla backend grants.
$bindings=[];
foreach(['role7qa'=>7,'projectorqa'=>6] as $name=>$role){
    $user=$container->get(UserFactoryInterface::class)->loadUserByUsername($name);
    checkRole($user->id && !$user->authorise('core.admin'),'Regular frontend account');
    $bindings[]=['user'=>(int)$user->id,'role'=>$role,'tournament'=>[1]];
}
if (S::tournaments(null,false)) throw new RuntimeException('Expected an empty installation');
$where=" WHERE type='component' AND element='com_matemate'";
$params=json_decode($db->setQuery('SELECT params FROM #__extensions'.$where)->loadResult(),true,512,JSON_THROW_ON_ERROR);
$params['rights_bindings']=$bindings;
$params['rights_policy']=['version'=>2];
$db->setQuery('UPDATE #__extensions SET params='.$db->quote(json_encode($params,JSON_THROW_ON_ERROR)).$where)->execute();
