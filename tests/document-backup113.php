<?php
use MateMate\Component\MateMate\Administrator\Shared\ArchiveZip as Z;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/ArchiveZip.php';
require __DIR__.'/../com_matemate/admin/src/Shared/ReleaseInfo.php';
$data=['content'=>base64_encode(str_repeat('x',10*1048576))];
try {
    Z::write($data,'players');
    throw new RuntimeException('general import limit');
} catch (DomainException $ok) {}
$zip=Z::write($data,'snapshot','local');
if (Z::read($zip,'snapshot','local')!==$data) throw new RuntimeException('restore');
echo "PASS snapshot with 10 MiB document and unchanged transfer bound\n";
