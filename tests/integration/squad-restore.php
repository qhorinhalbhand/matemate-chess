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

use MateMate\Component\MateMate\Administrator\Shared\Archive;
require_once JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/Archive.php';
$rows=Archive::rows($db);
$found=false;
foreach ($rows['club_records'] as $record) {
    if ($record['kind']!=='fixture') continue;
    $m=json_decode($record['payload'],true,64,JSON_THROW_ON_ERROR);
    if ($m['state']!=='nominated') continue;
    verify(array_column($m['sheet'],'rank')===[1,2,3,4,1002,15,27,34] && count($m['requests'])===3,'Frozen ranks and three approvals');
    verify(!empty($m['calendar']) && isset($m['sheet'][$m['line'][6]]['check']['used']),'Calendar and counters');
    $found=true;
}
$fixtures=array_filter($rows['club_records'],static fn($r)=>$r['kind']==='fixture');
verify(count($fixtures)>=9,'Nine organisational fixtures in backup');
verify(!in_array('Intrusion',array_column($rows['club_records'],'title'),true),'Foreign team protected');
verify(!empty(array_filter($fixtures,static fn($r)=>!empty(json_decode($r['payload'],true)['calendar']))),'Calendar references');

Archive::checkpoint($db);
$copy=Archive::inspect($db,Archive::load($db,array_key_first(Archive::history($db))));
$db->setQuery("UPDATE #__matemate_club_records SET title='QA113 changed' WHERE kind='fixture'")->execute();
$changed=Archive::rows($db);
verify($changed!==$rows,'Different state');
Archive::restore($db,$copy,hash('sha256',serialize($changed)));
verify($rows===Archive::rows($db),'All sports, calendar, squad and settings records restored');
