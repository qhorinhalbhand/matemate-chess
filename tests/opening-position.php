<?php
use MateMate\Component\MateMate\Administrator\Shared\OpeningPosition as Position;
use MateMate\Component\MateMate\Administrator\Shared\OpeningBook;
define('_JEXEC',1);
class PositionLanguage { public static function _($key){return $key;} }
class_alias(PositionLanguage::class, 'Joomla\CMS\Language\Text');
require __DIR__.'/../com_matemate/admin/src/Shared/MateMateService.php';

function positionCheck(bool $ok,string $label): void {
    if (!$ok) throw new RuntimeException($label);
}
foreach (['e4 e5 e5','1.d4 e5 2.','xyz'] as $bad) {
    try { OpeningBook::save(0,'Test',$bad); throw new LogicException('Illegal opening saved'); }
    catch (InvalidArgumentException $expected) {}
}
$italian='r1bqkbnr/pppp1ppp/2n5/4p3/2B1P3/5N2/PPPP1PPP/RNBQK2R b KQkq - 3 3';
foreach (['de'=>'1.e4 e5 2.Sf3 Sc6 3.Lc4','en'=>'1. e4 e5 2. Nf3 Nc6 3. Bc4'] as $lang=>$moves) {
    $result=Position::parse($moves);
    positionCheck($result['fen']===$italian && $result['notation']===$lang && !$result['error'],$moves);
    $invalid=Position::parse($moves.' Na');
    positionCheck($invalid['fen']===$italian && $invalid['ply']===6 && $invalid['error']==='Na','Incomplete move');
}
foreach ([
    'e4 e5 Nf3 Nc6 Bc4 Bc5 0-0'=>'RNBQ1RK1 b kq',
    'e4 a6 e5 d5 exd6 e.p.'=>'p2P4',
    'f3 e5 g4 Dh4#'=>'6Pq',
    'a4 h5 a5 h4 a6 h3 axb7 hxg2 bxa8=D'=>'Qnbqkbnr',
    'Sf3 d5 d4 Sf6 Sbd2'=>'PPPNPPPP',
    '1. e2–e4 e7–e5'=>'4p3/4P3',
] as $moves=>$fragment) {
    $result=Position::parse($moves);
    positionCheck(!$result['error'] && str_contains($result['fen'],$fragment),$moves.json_encode($result));
}
foreach (['e4 e5 Nf3 Nc6 Bc4 Bc5 O-O-O','e4+','d4#','Nf3 d5 d4 Nf6 Nd2','e4 e5 3.Nf3','e4 e5 Qh5 Nc6 Bc4 Nf6 Qxf7# Ke7','e4 e5 2.','e4 e5 2.Sf3 Nc6','e4 e5 B'] as $bad) {
    positionCheck((bool)Position::parse($bad)['error'],$bad);
}
echo "PASS opening SAN, castling, promotion, mate, en passant, origin and last valid position\n";
