<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\ArchiveZip;
$base=__DIR__.'/../com_matemate/admin/src/Shared/';
require $base.'ReleaseInfo.php';
require $base.'ArchiveZip.php';

function rejects(callable $fn): void {
    try { $fn(); } catch (DomainException) { return; }
    throw new Exception('Invalid archive accepted');
}
$rows=['players'=>[['id'=>'7','nickname'=>'Ä','birth_date'=>null,'change_value'=>0.0]]];
$file=ArchiveZip::write($rows,'snapshot','local');
if (ArchiveZip::read($file,'snapshot','local')!==$rows) throw new Exception('Round trip');
rejects(fn()=>ArchiveZip::read($file,'snapshot','foreign'));
rejects(fn()=>ArchiveZip::read($file,'players'));
rejects(fn()=>ArchiveZip::read(substr($file,0,-32),'snapshot','local'));
$tmp=tempnam(sys_get_temp_dir(),'mm');
try {
    foreach (['../payload','rows.json'] as $name) {
        file_put_contents($tmp,$file);
        $zip=new ZipArchive();
        $zip->open($tmp);
        $zip->addFromString($name,'{}');
        $zip->close();
        rejects(fn()=>ArchiveZip::read(file_get_contents($tmp),'snapshot','local'));
    }
} finally { unlink($tmp); }
echo "Archive checks passed\n";
