<?php
$root=__DIR__.'/../com_matemate/';
$errors=[];
foreach (['de-DE','en-GB'] as $lang) {
    foreach (['','admin/'] as $app) {
        $ini=parse_ini_file($root.$app."language/$lang/com_matemate.ini",false,INI_SCANNER_RAW);
        $keys[$lang][$app]=array_keys($ini);
        foreach (array_diff($keys['de-DE'][$app],$keys[$lang][$app]) as $key) $errors[]="$lang $app $key";
    }
    foreach(['FILTER_ACTIVE','FILTER_PLANNED','FILTER_COMPLETED','ROUND_DRAFT','ROUND_PUBLISHED','ROUND_RUNNING','ROUND_ENDED','ROUND_CONFIRMED'] as $name){
        if(!in_array('COM_MATEMATE_'.$name,$keys[$lang][''],true)) $errors[]="Frontend $lang $name";
    }
    foreach(array_diff($keys[$lang][''],$keys[$lang]['admin/']) as $key) $errors[]="Backend $lang $key";
}
foreach(new RecursiveIteratorIterator(new RecursiveDirectoryIterator($root)) as $file){
    if (!in_array($file->getExtension(),['php','ini','xml','js','sql','css','tsv'],true)) continue;
    $text=file_get_contents($file);
    if ($file->getExtension()==='php' && preg_match('/Text::_\([\\x22\\x27]JPUBLISH[\\x22\\x27]/',$text)) $errors[]='Invalid Joomla key in '.$file;
    if (!mb_check_encoding($text,'UTF-8') || preg_match('/\x{fffd}|Ã[\x{80}-\x{bf}]|â€[œž™]|Â·/u',$text)) $errors[]=(string)$file;
}
if ($errors) throw new RuntimeException(implode("\n",$errors));
echo "PASS RC4 languages and UTF-8\n";
