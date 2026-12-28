<?php
define('_JEXEC', 1);
$root = __DIR__.'/../com_matemate';
$policy = json_decode(file_get_contents($root.'/release.json'), true, flags: JSON_THROW_ON_ERROR);
if ($policy['mysql']!=='8.0.13' || $policy['php'] !== '8.4.0') throw new RuntimeException('Wrong PHP floor');
$accept = require $root.'/admin/src/Shared/platform-check.php';
foreach ([
    ['6.2.2','8.4.0','mysql','8.4.0',true],
    ['6.2.2','8.5.0','mysql','8.0.13',true],
    ['6.3.0','8.5.12','mysql','8.4.0',true],
    ['6.2.2','8.3.99','mysql','8.4.0',false],
    ['6.2.2','8.4.0RC1','mysql','8.4.0',false],
    ['6.2.1','8.5.0','mysql','8.4.0',false],
    ['5.4.12','8.5.0','mysql','8.4.0',false],
    ['7.0.0','8.5.0','mysql','8.4.0',false],
    ['6.2.2','8.5.0','mysql','8.0.12',false],
    ['6.2.2','8.5.0','pgsql','16.0.0',false],
] as [$joomla,$php,$db,$version,$ok]) {
    if ($accept($policy,$joomla,$php,$db,$version)!==$ok) throw new RuntimeException("$joomla $php $db $version");
}
$installer = file_get_contents($root.'/script.php');
$before = strpos($installer, 'platform-check.php');
if ($before === false || $before > strpos($installer, 'UpdateGuard.php')
    || !str_contains($installer, '$accept($meta, JVERSION, PHP_VERSION')
    || !str_contains($installer, 'information_schema.ENGINES')) {
    throw new RuntimeException('Platform guard must precede application bootstrap');
}
$ci = file_get_contents(__DIR__.'/../.github/workflows/ci.yml');
foreach (["php-version: '8.5'", "joomla: ['6.2.2']", 'database: [mysql]', 'tools/joomla-target.py', 'tools/joomla-ci.sh'] as $required) {
    if (!str_contains($ci,$required)) throw new RuntimeException('CI platform mismatch '.$required);
}
echo "PASS platform boundaries\n";
