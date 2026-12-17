<?php
use MateMate\Component\MateMate\Administrator\Shared\CatalogParser;
use MateMate\Component\MateMate\Administrator\Shared\CatalogPanel;
define('_JEXEC', 1);
require_once __DIR__.'/../com_matemate/admin/src/Shared/CatalogPanel.php';

function parseCatalog(string $source, string $body, ?string $member = null, string $country = '', string $clubs = '', ?int &$skipped = null): array
{
    $file = tempnam(sys_get_temp_dir(), 'cat');
    try {
        if ($member !== null) {
            $zip = new ZipArchive();
            $zip->open($file, ZipArchive::OVERWRITE);
            $zip->addFromString($member, $body);
            if ($clubs) $zip->addFromString('vereine.csv', $clubs);
            $zip->close();
        } else {
            file_put_contents($file, $body);
        }
        return iterator_to_array(CatalogParser::rows($source, $file, $country, $skipped), false);
    } finally {
        unlink($file);
    }
}
$csv = "ZPS,Mgl-Nr,Name,DWZ\r\nA1000,007,\"Pr\xFCf, Test\",1500\r\n";
$xml = '<playerslist><player><fideid>123</fideid><name>Test &amp; X</name><rating>2000</rating>'
    .'<rapid_rating>2100</rapid_rating><blitz_rating>0</blitz_rating></player></playerslist>';
$official = "ID,ZPS,Mitgliedsnummer,Status,\"Name,Vorname\",Geschlecht,Spielberechtigung,Geburtsjahr,\"Letzte Auswertung\",DWZ,Index,FIDE-Elozahl,FIDE-Titel,FIDE-ID,FIDE-Land,Vorname,Nachname,FIDE-Frauentitel,FIDE-Elozahl-Schnellschach,FIDE-Elozahl-Blitz\r\n";
$official .= "12345,A1000,007,A,\"Prüf, Test\",,,,,1500,2,1900,,,,Test,Prüf,,2000,2100\r\n";
if (array_slice(parseCatalog('dsb', str_replace('1900,,,,','1900,,00089,,',$official))[0],12)!==['A1000','89']) throw new Exception('Club and FIDE identifiers');
if (parseCatalog('dsb', $official, 'spieler.csv') !== [['NU12345','Prüf, Test',1500,1900,2000,2100,'Test','Prüf',0,'',null,'','A1000','']]) throw new Exception('DSB schema');
foreach ([null, 'spieler.csv'] as $member) {
    if (parseCatalog('dsb', $csv, $member) !== [['A1000-007','Prüf, Test',1500,0,0,0,'Test','Prüf',0,'',null,'','A1000','']]) throw new Exception('CSV');
}
foreach ([null, 'players_list.xml'] as $member) {
    if (parseCatalog('fide', $xml, $member) !== [['123','Test & X',0,2000,2100,0,'','Test & X',0,'',null,'']]) throw new Exception('XML');
}
$sparse = '<playerslist><player><fideid>88</fideid><name>Test, Ada</name><birthday>1997</birthday><sex>F</sex><rapid_rating>1890</rapid_rating></player></playerslist>';
if (parseCatalog('fide', $sparse)[0] !== ['88','Test, Ada',0,0,1890,0,'Ada','Test',1997,'f',null,'']) throw new Exception('Sparse FIDE row');
$mixed = '<playerslist><player><fideid>125</fideid><country>AUT</country><name>Test A</name></player>'
    .'<player><fideid>00127</fideid><country>GER</country><name>Test B</name><birthday>2000-02-29</birthday>'
    .'<club>Test &amp; Club</club></player></playerslist>';
if (parseCatalog('fide',$mixed,'feed.xml','GER') !== [['127','Test B',0,0,0,0,'','Test B',2000,'','2000-02-29','Test & Club']]) throw new Exception('Country or full date');
$clubs = "ZPS-Nummer,Landesverband,UebergeordneterVerband,Vereinsname\nA1000,A,AA,\"Test, SC\"\n";
if (array_slice(parseCatalog('dsb',$csv,'spieler.csv','',$clubs)[0],10) !== [null,'Test, SC','A1000','']) throw new Exception('Club lookup');
$dated = "ID,Name,DWZ,Geburtsdatum,Geburtsjahr,Verein\n42,Test,1500,31.12.1998,1997,SC\n";
if (array_slice(parseCatalog('dsb',$dated)[0],8) !== [1998,'','1998-12-31','SC','','']) throw new Exception('Date precedence');
if (array_slice(parseCatalog('dsb',str_replace('31.12','31.11',$dated))[0],8) !== [1997,'',null,'SC','','']) throw new Exception('Year fallback');
$rows = '<playerslist><player><name>Test</name></player>';
for ($n=1; $n<=99; ++$n) $rows .= "<player><fideid>$n</fideid><name>Test $n</name></player>";
if (count(parseCatalog('fide',$rows.'</playerslist>',null,'','',$skipped)) !== 99 || $skipped !== 1) throw new Exception('Isolated invalid identity');
foreach ([['fide',$rows.'<player><name>Test</name></player></playerslist>'], ['fide',$mixed,null,'ITA'], ['fide',$mixed,null,'DE'], ['dsb','LST'."\0"], ['dsb',$csv."A1000,003,Test,9999\n"], ['dsb',$csv,'../spieler.csv'],
    ['dsb',$csv,'other.txt'], ['dsb',$csv."bad\n"], ['dsb',"Name,DWZ\nTest,1234\n"], ['fide',substr($xml,0,-1)],
    ['fide','<!DOCTYPE playerslist>'.$xml], ['fide',str_replace('123','0',$xml)], ['fide','<playerslist/>'],
    ['fide',str_replace('2100','-1',$xml)], ['other',$xml]] as $args) {
    try { parseCatalog(...$args); } catch (DomainException $e) { continue; }
    throw new Exception('Accepted invalid input');
}
$denied = new class { public function authorise($action, $component) { return $action !== 'core.admin'; } };
if (CatalogPanel::render($denied, new stdClass(), 1) !== '') throw new Exception('ACL');
try {
    CatalogPanel::execute($denied, new stdClass());
    throw new Exception('ACL bypass');
} catch (DomainException $e) {}
echo "Catalog validation OK\n";
