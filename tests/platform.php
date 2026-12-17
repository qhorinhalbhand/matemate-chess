<?php
define('_JEXEC', 1);
$root = __DIR__.'/../com_matemate';
$policy = json_decode(file_get_contents($root.'/release.json'), true, flags: JSON_THROW_ON_ERROR);
if ($policy['php'] !== '8.5.0') throw new RuntimeException('Wrong PHP floor');
$accept = require $root.'/admin/src/Shared/platform-check.php';
foreach ([
    ['6.2.2','8.5.0','mysql','8.0.13',true],
    ['6.3.0','8.5.12','mariadb','10.6.0-MariaDB',true],
    ['6.2.2','8.4.99','mysql','8.4.0',false],
    ['6.2.2','8.5.0RC1','mysql','8.4.0',false],
    ['6.2.1','8.5.0','mysql','8.4.0',false],
    ['5.4.12','8.5.0','mysql','8.4.0',false],
    ['7.0.0','8.5.0','mysql','8.4.0',false],
    ['6.2.2','8.5.0','mysql','8.0.12',false],
    ['6.2.2','8.5.0','mariadb','10.5.99',false],
    ['6.2.2','8.5.0','pgsql','16.0.0',false],
] as [$joomla,$php,$db,$version,$ok]) {
    if ($accept($policy,$joomla,$php,$db,$version)!==$ok) throw new RuntimeException("$joomla $php $db $version");
}
echo "PASS platform boundaries\n";
