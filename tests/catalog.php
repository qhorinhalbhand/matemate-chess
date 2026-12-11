<?php
use Tandem\Component\Tandem\Administrator\Shared\CatalogParser;
use Tandem\Component\Tandem\Administrator\Shared\CatalogPanel;
define('_JEXEC', 1);
require_once __DIR__.'/../com_tandem/admin/src/Shared/CatalogPanel.php';

function parseCatalog(string $source, string $body, ?string $member = null): array
{
    $file = tempnam(sys_get_temp_dir(), 'cat');
    try {
        if ($member !== null) {
            $zip = new ZipArchive();
            $zip->open($file, ZipArchive::OVERWRITE);
            $zip->addFromString($member, $body);
            $zip->close();
        } else {
            file_put_contents($file, $body);
        }
        return iterator_to_array(CatalogParser::rows($source, $file), false);
    } finally {
        unlink($file);
    }
}
$csv = "ZPS,Mgl-Nr,Name,DWZ\r\nA1000,007,\"Pr\xFCf, Test\",1500\r\n";
$xml = '<playerslist><player><fideid>123</fideid><name>Test &amp; X</name><rating>2000</rating>'
    .'<rapid_rating>2100</rapid_rating><blitz_rating>0</blitz_rating></player></playerslist>';
$official = "ID,ZPS,Mitgliedsnummer,Status,\"Name,Vorname\",Geschlecht,Spielberechtigung,Geburtsjahr,\"Letzte Auswertung\",DWZ,Index,FIDE-Elozahl,FIDE-Titel,FIDE-ID,FIDE-Land,Vorname,Nachname,FIDE-Frauentitel,FIDE-Elozahl-Schnellschach,FIDE-Elozahl-Blitz\r\n";
$official .= "12345,A1000,007,A,\"Prüf, Test\",,,,,1500,2,1900,,,,Test,Prüf,,2000,2100\r\n";
if (parseCatalog('dsb', $official, 'spieler.csv') !== [['NU12345','Prüf, Test',1500,1900,2000,2100,'Test','Prüf',0,'']]) throw new Exception('DSB schema');
foreach ([null, 'spieler.csv'] as $member) {
    if (parseCatalog('dsb', $csv, $member) !== [['A1000-007','Prüf, Test',1500,0,0,0,'Test','Prüf',0,'']]) throw new Exception('CSV');
}
foreach ([null, 'players_list.xml'] as $member) {
    if (parseCatalog('fide', $xml, $member) !== [['123','Test & X',0,2000,2100,0,'','Test & X',0,'']]) throw new Exception('XML');
}
$sparse = '<playerslist><player><fideid>88</fideid><name>Test, Ada</name><birthday>1997</birthday><sex>F</sex><rapid_rating>1890</rapid_rating></player></playerslist>';
if (parseCatalog('fide', $sparse)[0] !== ['88','Test, Ada',0,0,1890,0,'Ada','Test',1997,'f']) throw new Exception('Sparse FIDE row');
foreach ([['dsb','LST'."\0"], ['dsb',$csv."A1000,003,Test,9999\n"], ['dsb',$csv,'../spieler.csv'],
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
