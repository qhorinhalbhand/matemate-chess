<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\TemplateDesk as T;
require __DIR__.'/../com_matemate/admin/src/Shared/TemplateDesk.php';
$source=['id'=>9,'event_date'=>'2025-01-01','title'=>'A','status'=>'completed','published'=>1,'ko_plan'=>'old','rating_mode'=>'unrated','rounds'=>6,'ranking_config'=>'{}','participants'=>[1],'results'=>['win'],'rating_starts'=>[1],'format'=>'single_swiss','prize_config'=>'test','officials'=>'test'];
$safe=T::snapshot($source,false,false);
$calendar=['show_calendar'=>0,'calendar_config'=>'{"color":"#abcd00","categories":[3]}'];
if (T::snapshot($calendar+$source,false,false)!==$calendar+$safe) throw new Exception('Calendar overrides lost during copy');
if (array_diff_key($safe,array_flip(['rating_mode','rounds','ranking_config','format'])) || count($safe)!==4) throw new Exception('Unsafe copy');
if (T::expand('{Monat} {Jahr} {Datum} {Nummer}','2027-01-09','rapid',3,'','',true)!=='Januar 2027 09.01.2027 3') throw new Exception('Title');
echo "PASS template allowlist and placeholders\n";
