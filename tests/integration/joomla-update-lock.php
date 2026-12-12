<?php
/** Run on a synthetic test Joomla installation only. Uses two real database sessions. */
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\UpdateGuard as Guard;

if (PHP_SAPI!=='cli' || ($argv[2]??'')!=='--synthetic-local-test' || !is_file(($argv[1]??'').'/configuration.php')) exit(2);
define('_JEXEC',1);
define('JPATH_BASE',realpath($argv[1]));
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';
require_once __DIR__.'/../../com_matemate/admin/src/Shared/UpdateGuard.php';
$container=Factory::getContainer();
$container->alias('session','session.cli')->alias(Joomla\CMS\Session\Session::class,'session.cli')
    ->alias(Joomla\Session\SessionInterface::class,'session.cli');
Factory::$application=$container->get(Joomla\Console\Application::class);
$db=$container->get(DatabaseInterface::class);
$config=new JConfig();
if (!preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/D',$config->host)) exit(2);
$second = new Joomla\Database\Mysqli\MysqliDriver([
    'host'=>$config->host,'user'=>$config->user,'password'=>$config->password,
    'database'=>$config->db,'prefix'=>$config->dbprefix,
]);
foreach (['write','site'] as $scope) {
    Guard::lock($db,$scope);
    try {
        Guard::lock($second,$scope);
        throw new RuntimeException('Contending lock acquired');
    } catch (DomainException $expected) {
        echo "PASS: $scope contention blocked\n";
    } finally {
        Guard::unlock($db,$scope);
    }
    Guard::lock($second,$scope);
    Guard::unlock($second,$scope);
    echo "PASS: $scope released\n";
}
