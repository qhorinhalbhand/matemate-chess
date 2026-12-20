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
foreach ([
    [1800,1900,1820],[2000,1850,1970],[1400,null,1400],[null,1750,1750],[950,0,950],
    [0,-5,1200],['abc',1900,1900],['1450x',6000,1200],[1800,1903,1821],
] as [$dwz,$elo,$expected]) {
    verifyMate(RatingEngine::initial960(compact('dwz','elo'))===$expected,'Initial rating '.$expected);
}
verifyMate(RatingEngine::initial960(['rapid_elo'=>1280,'blitz_elo'=>1450])===1280,'Prefer rapid');
verifyMate(RatingEngine::initial960(['rapid_elo'=>0,'blitz_elo'=>990])===990,'Fallback blitz');
foreach (['admin/src/Service/AdminRenderer.php','site/src/Service/SiteRenderer.php'] as $name) {
    $content=file_get_contents($root.$name);
    verifyMate(str_contains($content,'Branding::') && !str_contains($content,'Tournament-Companion'),'Shared branding in '.$name);
}
