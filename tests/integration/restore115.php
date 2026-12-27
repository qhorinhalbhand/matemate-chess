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

if (!str_starts_with((new JConfig())->db,'mmci') || !in_array((new JConfig())->dbprefix,['chain_','ci_'],true)) exit(2);
$rows=Archive::rows($db);
$events=array_filter($rows['tournaments'],static fn($t)=>$t['discipline']==='960' && $t['status']==='completed' && str_starts_with($t['title'],'Jugend Chess960 '));
verify(count($events)>0,'Completed Chess960 event');
$event=end($events);
$id=(int)$event['id'];
$plan=json_decode($event['opening_plan'],true,32,JSON_THROW_ON_ERROR);
verify(count($plan['numbers'])===5 && $plan['numbers'][1]===869 && count($plan['released'])===5,'Five released positions');
verify(str_contains($event['decisions_json'],'"out"'),'Withdrawal stored');
$opening=array_filter($rows['tournaments'],static fn($t)=>$t['discipline']==='opening' && str_starts_with($t['title'],'Opening116 '));
if ($opening) {
    $tid=(int)end($opening)['id'];
    $snapshot=static function()use($tid) {
        $t=S::tournament($tid);
        return array_map(static fn($r)=>\MateMate\Component\MateMate\Administrator\Shared\OpeningPlan::snapshot($t,$r),S::rounds($tid));
    };
    $before=$snapshot();
    verify(count(array_unique(array_column($before,'fen')))===5,'Five different openings');
}
Archive::checkpoint($db);
$bytes=Archive::load($db,array_key_first(Archive::history($db)));
$copy=Archive::inspect($db,$bytes);
$db->setQuery("UPDATE #__matemate_tournaments SET title='QA115 changed' WHERE id=".$id)->execute();
if ($opening) $db->setQuery('UPDATE #__matemate_tournaments SET opening_plan=NULL WHERE id='.$tid)->execute();
$changed=Archive::rows($db);
verify($changed!==$rows,'Different state');
Archive::restore($db,$copy,hash('sha256',serialize($changed)));
verify($rows===Archive::rows($db),'All records restored without duplicate scoring or predictions');
if ($opening) verify($before===$snapshot(),'Restored all five opening snapshots');
echo 'Restored '.json_encode($plan['numbers']).PHP_EOL;
