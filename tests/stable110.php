<?php
$root=__DIR__.'/../com_matemate/';
$release=json_decode(file_get_contents($root.'release.json'),true,32,JSON_THROW_ON_ERROR);
if (version_compare($release['version'],'1.1.0','<')) throw new RuntimeException('Expected stable 1.1.0');
$schema=$root.'admin/sql/';
$update=file_get_contents($schema.'updates/mysql/1.1.0.sql');
$install=file_get_contents($schema.'install.mysql.utf8.sql');
foreach (['club_records','members'] as $name) {
    $ddl='CREATE TABLE IF NOT EXISTS `#__matemate_'.$name.'`';
    if (!str_contains($update,$ddl)||!str_contains($install,$ddl)) throw new RuntimeException($name);
}
if (!str_contains($install,'`permit_status` VARCHAR(12) NULL')
    || !str_contains(file_get_contents($root.'script.php'),"'permit_status' =>")) throw new RuntimeException('Player status');
echo "PASS stable version and additive schema paths\n";
