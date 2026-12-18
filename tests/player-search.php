<?php
use MateMate\Component\MateMate\Administrator\Shared\PlayerSearch;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/PlayerSearch.php';
foreach (['ÄÖÜß Čćšž đ Åø éÑ'=>'aouss ccsz d ao en', 'Łukáš Østergård'=>'lukas ostergard',
    'STRASSE'=>'strasse', 'Straße'=>'strasse', "E\u{0301}va"=>"eva", 'Αθήνα'=>'αθηνα','ПЕТР'=>'петр'] as $name=>$key) {
    if (PlayerSearch::fold($name)!==$key) throw new RuntimeException("Search key: $name");
}
echo "PASS Unicode player search\n";
