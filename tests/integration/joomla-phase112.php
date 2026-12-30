<?php
/** Run the shared phase scenario against the installed package on a disposable Joomla site. */
use Joomla\CMS\Factory;

if (PHP_SAPI !== 'cli' || ($argv[2]??'') !== '--synthetic-local-test' || !is_file($argv[1].'/configuration.php')) exit(2);
define('_JEXEC',1);
define('JPATH_BASE',realpath($argv[1]));
require JPATH_BASE.'/includes/defines.php';
require JPATH_BASE.'/includes/framework.php';
if (!preg_match('/^(localhost|127\.0\.0\.1)(:\d+)?$/D',(new JConfig())->host)) exit(2);
$container = Factory::getContainer();
$container->alias('session','session.cli')->alias(Joomla\CMS\Session\Session::class,'session.cli')
    ->alias(Joomla\Session\SessionInterface::class,'session.cli');
Factory::$application = $container->get(Joomla\Console\Application::class);
require JPATH_ADMINISTRATOR.'/components/com_matemate/src/Shared/MateMateService.php';

function check(string $label, callable $scenario): void
{
    if (!$scenario()) throw new RuntimeException($label);
    echo "PASS: $label\n";
}
require __DIR__.'/phase-service.php';
if ($file=getenv('MM_PHASE_FILE')) {
    $id=\MateMate\Component\MateMate\Administrator\Shared\MateMateService::createTournament(
        ['title'=>'Phase browser','format'=>'single_swiss','discipline'=>'rapid','rounds'=>3],1);
    $players=[];
    foreach(range(1,8) as $i) $players[]=\MateMate\Component\MateMate\Administrator\Shared\MateMateService::savePlayer(
        ['first_name'=>'Demo'.$i,'last_name'=>'Browser','active'=>1]);
    \MateMate\Component\MateMate\Administrator\Shared\MateMateService::addParticipants($id,$players);
    file_put_contents($file,(string)$id);
}
