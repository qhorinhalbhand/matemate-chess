<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\Archive;
require __DIR__.'/../com_matemate/admin/src/Shared/Archive.php';
$sql=file_get_contents(__DIR__.'/../com_matemate/admin/sql/install.mysql.utf8.sql');
preg_match_all('/CREATE TABLE IF NOT EXISTS \x60#__matemate_(\w+)/',$sql,$tables);
$missing=array_diff($tables[1],Archive::TABLES,Archive::EXCLUDED);
if ($missing) throw new Exception('Inventory missing '.implode(',',$missing));
echo "Archive inventory checked\n";
