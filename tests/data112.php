<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\Archive;
require __DIR__.'/../com_matemate/admin/src/Shared/Archive.php';
foreach (['calendar','categories','event_templates'] as $name) if (!in_array($name,Archive::TABLES,true)) throw new Exception($name);
foreach ([[0,null,false],[24,null,true],[24,1,false],[24,86401,true]] as [$hours,$age,$expected]) {
    if (Archive::due($hours,$age)!==$expected) throw new Exception('Schedule');
}
echo "PASS RC2 schedule and inventory\n";
