<?php
use MateMate\Component\MateMate\Administrator\Shared\OpeningDisplay;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/OpeningDisplay.php';
$fen='rnbqkbnr/ppp1pppp/8/3p4/2PP4/8/PP2PPPP/RNBQKBNR b KQkq c3 0 2';
$row=['name'=>'<Damengambit>', 'eco'=>'D06','moves'=>'1. d4 d5 2. c4','fen'=>$fen,'released'=>false];
if (OpeningDisplay::data($row)!==null) throw new Exception('Hidden');
$row['released']=true;
$board=OpeningDisplay::data($row);
if ($board['position']!==$fen || $board['turn']!=='Schwarz am Zug' || !str_contains($board['title'],'D06')) throw new Exception('Turn');
$plan=['book'=>2,'assignments'=>[1=>5,2=>6],'released'=>[1=>true,2=>false],'pool'=>[5=>$row,6=>['name'=>'private']],'manual'=>[2=>6]];
$copy=OpeningDisplay::history($plan);
if (array_keys($copy['pool'])!==[5] || isset($copy['manual']) || isset($copy['assignments'][2])) throw new Exception('History');
echo "PASS opening disclosure, history and D06\n";
