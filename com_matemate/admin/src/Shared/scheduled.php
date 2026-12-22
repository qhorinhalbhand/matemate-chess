<?php
/** Run hourly via cron. No HTTP entry point or user supplied parameters. */
use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;
use MateMate\Component\MateMate\Administrator\Shared\{Archive,UpdateGuard,ReleaseInfo};

if (PHP_SAPI!=='cli') exit(2);
define('_JEXEC',1);
define('JPATH_BASE',dirname(__DIR__,5));
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';
$c=Factory::getContainer();
$c->alias('session','session.cli')->alias(Joomla\CMS\Session\Session::class,'session.cli')
    ->alias(Joomla\Session\SessionInterface::class,'session.cli');
Factory::$application=$c->get(Joomla\Console\Application::class);
$db=$c->get(DatabaseInterface::class);
require_once __DIR__.'/Archive.php';
require_once __DIR__.'/UpdateGuard.php';
UpdateGuard::lock($db);
try {
    $hours=(int)(Archive::policy($db)['hours']??0);
    $last=$db->setQuery('SELECT MAX(created) FROM #__matemate_archives WHERE component_version='.$db->quote(ReleaseInfo::VERSION)." AND reason='scheduled'")->loadResult();
    if (Archive::due($hours,$last?time()-strtotime($last.' UTC'):null)) {
        Archive::checkpoint($db,'scheduled');
        echo "OK\n";
    }
} finally {
    UpdateGuard::unlock($db);
}
