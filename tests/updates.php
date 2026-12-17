<?php
use MateMate\Component\MateMate\Administrator\Shared\UpdateGuard as Guard;

define('_JEXEC', 1);
function checkUpdate(bool $ok, string $test): void
{
    if (!$ok) throw new RuntimeException($test);
}

$root = __DIR__.'/../com_matemate';
$manifest = simplexml_load_file($root.'/matemate.xml');
checkUpdate((string)$manifest->updateservers->server === 'https://qhorinhalbhand.github.io/matemate-chess/updates/stable.xml', 'Fresh installs must use Stable');
require_once $root.'/admin/src/Shared/UpdateGuard.php';

foreach (['1.0.0-rc.1','1.0.0-rc.2','1.0.0-rc.3','1.0.0-rc.4'] as $old) {
    checkUpdate(Guard::upgrade($old,'1.0.0'),'direct update');
}
$script=file_get_contents($root.'/script.php');
checkUpdate(strpos($script,'OLDDYP')!==false && strpos($script,'OLDDYP')<strpos($script,'Guard::valid('),'DYP guard before exception');
$from = '1.0.0-rc.1';
$next = '1.0.0-rc.2';
foreach ([$from,'1.0.0-beta19','0.9.9','1.0.0-dev','main','1.0.0-rc.0'] as $bad) {
    checkUpdate(!Guard::upgrade($from,$bad), 'invalid upgrade '.$bad);
}
checkUpdate(Guard::upgrade('1.0.0','1.0.1') && !Guard::upgrade('1.0.1','1.0.0'), 'stable patch');
checkUpdate(Guard::upgrade($from,$next) && Guard::upgrade($next,'1.0.0') && Guard::upgrade('1.0.0','1.1.0'), 'version order');
checkUpdate(!Guard::upgrade('1.0.0',$next), 'stable downgrade');
$admin = new class {
    public $id=8;
    public $installer=false;
    public function authorise($action,$asset) { return $asset==='com_matemate' || $this->installer; }
};
checkUpdate(!Guard::allowed($admin),'tournament staff');
$admin->installer=true;
checkUpdate(Guard::allowed($admin),'installer admin');
$grant = Guard::grant(8,$from,$next,[1,2],100);
checkUpdate(Guard::valid($grant,8,$from,$next,[1,2],399),'valid approval');
foreach ([[9,$from,$next,[1,2],100],[8,$from,'1.0.0',[1,2],100],[8,$from,$next,[2,3],100],[8,$from,$next,[1,2],400]] as $args) {
    checkUpdate(!Guard::valid($grant,...$args),'approval mismatch or timeout');
}
$dir=sys_get_temp_dir().'/matemate-'.bin2hex(random_bytes(6));
mkdir($dir);
try {
    file_put_contents($dir.'/file','abc');
    file_put_contents($dir.'/SHA256SUMS.json',json_encode(['file'=>hash('sha256','abc')]));
    checkUpdate(Guard::intact($dir),'valid package');
    file_put_contents($dir.'/file','changed');
    checkUpdate(!Guard::intact($dir),'modified package');
    unlink($dir.'/file');
    checkUpdate(!Guard::intact($dir),'incomplete package');
} finally {
    if (is_file($dir.'/file')) unlink($dir.'/file');
    unlink($dir.'/SHA256SUMS.json');
    rmdir($dir);
}
echo "PASS: update source, compatibility, approval binding, integrity, ACL\n";
