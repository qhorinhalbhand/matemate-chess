<?php
/** Synthetic CI only. Run via role-scenarios.py after the helper scenario. */
use Joomla\CMS\Factory;
use Joomla\CMS\User\UserFactoryInterface;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\ModernRatings;
use MateMate\Component\MateMate\Administrator\Shared\Rights;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules;

if (PHP_SAPI!=='cli' || ($argv[2]??'')!=='--synthetic-local-test'
    || !is_file($argv[1].'/configuration.php')) exit(2);
define('_JEXEC',1);
define('JPATH_BASE',realpath($argv[1]));
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';
$config=new JConfig();
if (!preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/D',$config->host)
    || !in_array($config->dbprefix,['ci_','chain_'],true) || !str_starts_with($config->db,'mmci')) exit(2);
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
$stage=$argv[3]??'';
$users=$container->get(UserFactoryInterface::class);
// Run only on the synthetic role-scenarios installation. Restore in the Python finally block.
$where=" WHERE type='component' AND element='com_matemate'";
$raw=$db->setQuery('SELECT params FROM #__extensions'.$where)->loadResult();
$params=json_decode($raw,true,64,JSON_THROW_ON_ERROR);
$write=static function(string $value) use ($db,$where): void {
    $db->setQuery('UPDATE #__extensions SET params='.$db->quote($value).$where)->execute();
    Factory::getContainer()->get(\Joomla\CMS\Cache\CacheControllerFactoryInterface::class)
        ->createCacheController('callback',['defaultgroup'=>'_system'])->clean();
};

if ($stage==='restore') {
    $old=stream_get_contents(STDIN);
    checkRole(is_array(json_decode($old,true,64,JSON_THROW_ON_ERROR)),'Invalid backup');
    $write($old);
    exit;
}
$subject=$users->loadUserByUsername('captain118');
checkRole((int)$subject->id>0 && !$subject->authorise('core.login.admin'),'Frontend only');
$params['members_enabled']=0;
$params['rights_policy']=['version'=>2,'roles'=>[]];
$params['rights_bindings']=[['role'=>9,'user'=>(int)$subject->id]];
$write(json_encode($params,JSON_THROW_ON_ERROR));
echo $raw;
