<?php
use MateMate\Component\MateMate\Administrator\Shared\RatingEngine;
require_once __DIR__.'/../com_matemate/admin/src/Shared/RatingEngine.php';
function verifyMate(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS: $label\n";
}
$root=__DIR__.'/../com_matemate/';
$xml=simplexml_load_file($root.'matemate.xml');
verifyMate((string)$xml->element==='com_matemate' && (string)$xml->version==='1.0.0-rc.1'
    && in_array('images',array_map('strval',$xml->xpath('/extension/media/folder')),true),'Beta 19 keeps component identity and installs images');
foreach (['wordmark','icon','icon-64','icon-128'] as $name) {
    $file=$root.'media/images/branding/matemate-chess-'.$name.'.png';
    verifyMate(is_file($file) && getimagesize($file)[2]===IMAGETYPE_PNG,'Local original '.$name);
}
$input=['rapid_elo'=>1910,'elo'=>1920,'dwz'=>1930,'blitz_elo'=>1940,'chess960_elo'=>1580];
foreach ($input as $key=>$expected) {
    verifyMate(RatingEngine::initial960($input)===$expected,'Initial Chess960 estimate from '.$key);
    unset($input[$key]);
}
verifyMate(RatingEngine::initial960(['elo'=>0,'dwz'=>-1])===1500,'Fallback start value');
foreach (['admin/src/Service/AdminRenderer.php','site/src/Service/SiteRenderer.php'] as $name) {
    $content=file_get_contents($root.$name);
    verifyMate(str_contains($content,'Branding::') && !str_contains($content,'Tournament-Companion'),'Shared branding in '.$name);
}
