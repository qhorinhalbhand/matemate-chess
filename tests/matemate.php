<?php
use MateMate\Component\MateMate\Administrator\Shared\RatingEngine;
require_once __DIR__.'/../com_matemate/admin/src/Shared/RatingEngine.php';
function verifyMate(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException($label);
    echo "PASS: $label\n";
}
$root=__DIR__.'/../com_matemate/';
$xml=simplexml_load_file($root.'matemate.xml');
verifyMate((string)$xml->element==='com_matemate' && (string)$xml->version===json_decode(file_get_contents($root.'release.json'),true)['version']
    && in_array('images',array_map('strval',$xml->xpath('/extension/media/folder')),true),'Stable keeps component identity and installs images');
foreach (['wordmark','icon','icon-64','icon-128'] as $name) {
    $file=$root.'media/images/branding/matemate-chess-'.$name.'.png';
    verifyMate(is_file($file) && getimagesize($file)[2]===IMAGETYPE_PNG,'Local original '.$name);
}
$release=json_decode(file_get_contents($root.'release.json'),true,512,JSON_THROW_ON_ERROR);
foreach (['5.4.7','6.0.0','6.1.9','6.2.0','6.2.1','6.2.2','6.2.10','6.3.0','6.10.0','7.0.0'] as $candidate) {
    $supported=version_compare($candidate,'6.2.2','>=') && version_compare($candidate,'7.0.0','<');
    verifyMate((bool)preg_match('/^'.$release['joomla'].'/',$candidate)===$supported,'Update platform '.$candidate);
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
