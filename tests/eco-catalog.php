<?php
use MateMate\Component\MateMate\Administrator\Shared\EcoCatalog;
use MateMate\Component\MateMate\Administrator\Shared\OpeningPosition;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/OpeningPosition.php';

function ecoCheck(bool $valid, string $reason): void {
    if (!$valid) throw new RuntimeException($reason);
}
$d06=OpeningPosition::parse('1. d4 d5 2. c4');
ecoCheck(($d06['key']??null)==='d2d4 d7d5 c2c4','UCI sequence');
ecoCheck($d06['fen']==='rnbqkbnr/ppp1pppp/8/3p4/2PP4/8/PP2PPPP/RNBQKBNR b KQkq c3 0 2','Complete D06 FEN');
ecoCheck($d06['steps'][1]['moves']==='1. d4 d5' && count($d06['steps'])===3,'Ply navigation');
ecoCheck(OpeningPosition::parse('1. d2–d4 d7–d5 2. c2–c4')['key']===$d06['key'],'Long notation');
ecoCheck(OpeningPosition::parse('1.e4 e5 2.Sf3 Sc6 3.Lb5')['key']===OpeningPosition::parse('e4 e5 Nf3 Nc6 Bb5')['key'],'Local notation');
ecoCheck(OpeningPosition::parse('Nf3 d5 d4')['position']===OpeningPosition::parse('d4 d5 Nf3')['position'],'Transposition with inactive EP');
ecoCheck(str_ends_with(OpeningPosition::parse('e4 a6 e5 d5')['position'],' d6'),'Capturable EP');
ecoCheck(str_ends_with(OpeningPosition::parse('e4 a6 e5 d5 exd6 e.p.')['key'],'e5d6'),'EP capture');
ecoCheck(str_ends_with(OpeningPosition::parse('e4 e5 Nf3 Nc6 Bc4 Bc5 O-O')['key'],'e1g1'),'Castle');
ecoCheck(str_ends_with(OpeningPosition::parse('a4 h5 a5 h4 a6 h3 axb7 hxg2 bxa8=D')['key'],'b7a8q'),'Promotion');
ecoCheck(OpeningPosition::parse('e4 e5 2. Nf5')['error']==='Nf5','Illegal');

require_once __DIR__.'/../com_matemate/admin/src/Shared/EcoCatalog.php';
$catalog=EcoCatalog::all();
ecoCheck(count($catalog)===3865 && count(array_unique(array_column($catalog,'id')))===3865,'Catalog size and identifiers');
foreach ([
    'D06'=>["Queen's Gambit",'1. d4 d5 2. c4'],
    'C60'=>['Ruy Lopez','1. e4 e5 2. Nf3 Nc6 3. Bb5'],
    'C50'=>['Italian Game','1. e4 e5 2. Nf3 Nc6 3. Bc4'],
    'B20'=>['Sicilian Defense','1. e4 c5'],
    'B10'=>['Caro-Kann Defense','1. e4 c6'],
    'C00'=>['French Defense','1. e4 e6'],
] as $code=>[$name,$moves]) {
    $rows=array_filter($catalog,fn($row)=>$row->eco===$code);
    ecoCheck(count($rows)>1 && (bool)array_filter($rows,fn($row)=>$row->name===$name && $row->moves===$moves),$code);
}
foreach ($catalog as $entry) {
    $actual=OpeningPosition::parse($entry->moves,'en');
    ecoCheck($actual['error']==='' && $actual===EcoCatalog::parse($entry),$entry->name.' '.$entry->moves.' '.json_encode($actual));
}
echo "PASS ECO catalog, all legal moves, UCI, intermediate FEN and position keys\n";
