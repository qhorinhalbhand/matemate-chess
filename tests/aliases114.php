<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\AliasBook;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules;
require __DIR__.'/../com_matemate/admin/src/Shared/TournamentRules.php';
require __DIR__.'/../com_matemate/admin/src/Shared/AliasBook.php';
$book=AliasBook::defaults();
if (count($book)!==10 || array_diff(TournamentRules::CHRISTMAS_NAMES,$book['Weihnachtszeit'])) throw new RuntimeException('base');
foreach ($book as $list) if (count($list)!==120) throw new RuntimeException('size');
if (count(array_unique(array_map('mb_strtolower',array_merge(...array_values($book)))))!==1200) throw new RuntimeException('collision');
$pool=['Wintermatt','Eiszug'];
$rows=[1=>['name'=>'Eiszug','source'=>'manual','fixed'=>false],2=>['name'=>'Wintermatt','source'=>'random','fixed'=>true]];
$other=AliasBook::pick($pool,$rows,true);
if (!in_array($other,['Wintermatt-2','Eiszug-2'],true)) throw new RuntimeException('numbering');
echo "PASS 1200 unique aliases, retained originals and numbered overflow\n";

$state=['rows'=>$rows,'cfg'=>['number'=>true]];
AliasBook::apply($state,$pool,'reroll',0,'','');
if ($state['rows']!==$rows) throw new RuntimeException('reroll changed fixed or manual');
AliasBook::apply($state,$pool,'restore',1,'','MyName');
if ($state['rows'][1]['name']!=='MyName') throw new RuntimeException('profile restore');
