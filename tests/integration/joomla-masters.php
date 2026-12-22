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
use MateMate\Component\MateMate\Administrator\Shared\OpeningBook;
$target=(int)($argv[3]??0);
$existing=OpeningBook::all();
if (!in_array($target,[35,100],true) || count($existing)!==($target===35?1:35)) {
    throw new RuntimeException('Unexpected opening fixture state');
}
if ($target===35) {
    $old=(object)['name'=>'Legacy112','moves'=>'Alte freie Vorgabe 1993'];
    $db->insertObject('#__matemate_openings',$old,'id');
}
for ($i=count(OpeningBook::all())+1;$i<=$target;$i++) {
    OpeningBook::save(0,sprintf('Übung %03d ',$i).str_repeat('Ä',130),'1.d4 d5 2.c4','D06','de');
}
verify(count(OpeningBook::all())===$target,"Seeded $target openings");
