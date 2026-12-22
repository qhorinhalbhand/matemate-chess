<?php
$root=dirname(__DIR__).'/com_matemate';
$menu=simplexml_load_file($root.'/matemate.xml')->administration->submenu;
$views=[];
foreach ($menu->menu as $item) $views[]=(string)$item['view'];
if ($views!==['dashboard','players','tournaments','series','squads','calendar','master','data','rights']) throw new RuntimeException('RC1 menu');
foreach (glob($root.'/admin/language/*/*.ini') as $path) {
    $strings=parse_ini_file($path,false,INI_SCANNER_RAW);
    foreach (['SQUADS','MASTER','DATA','RIGHTS'] as $label) if (empty($strings['COM_MATEMATE_'.$label])) throw new RuntimeException($path);
}
echo "PASS RC1 navigation and translations\n";
