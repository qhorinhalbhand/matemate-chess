<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\Documents;
require_once __DIR__.'/../com_matemate/admin/src/Shared/Documents.php';
$board=Documents::board('rnbqkbnr/pppppppp/8/8/8/8/PPPPPPPP/RNBQKBNR');
if(substr_count($board,'data-print-piece=')!==32 || substr_count($board,'<td')!==64 || strpos($board,'♚')>strpos($board,'♔')) throw new Exception('Orientation');
if(Documents::board('broken')!=='') throw new Exception('Unparseable positions must be suppressed');
echo "PASS document diagram\n";
