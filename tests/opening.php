<?php
use MateMate\Component\MateMate\Administrator\Shared\OpeningBook as Book;
define('_JEXEC',1);
class OpeningLanguage { public static function _($key){return $key;} }
class_alias(OpeningLanguage::class, 'Joomla\CMS\Language\Text');
require __DIR__.'/../com_matemate/admin/src/Shared/MateMateService.php';
function ensureOpening(bool $ok): void {
    if (!$ok) throw new RuntimeException('Unexpected opening selection');
}
$choice = 'Evans-Gambit · 1. e2–e4 e7–e5 2. Sg1–f3 Sb8–c6 3. Lf1–c4 Lf8–c5 4. b2–b4';
$book = [$choice,'A','B'];
ensureOpening(Book::choose(2,[2=>'Vorgabe'],$book,[])==='Vorgabe');
ensureOpening(Book::choose(1,[2=>'A'],$book,['B'])===$choice);
ensureOpening(Book::choose(1,[],[$choice],[])===$choice);
foreach ([[],['A']] as $list) {
    try { Book::choose(1,[],$list,['A']); throw new LogicException('Empty pool accepted'); }
    catch (DomainException $ok) {}
}
echo "PASS opening priority, exhausted list and reserved rounds\n";
