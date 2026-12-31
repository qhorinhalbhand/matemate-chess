<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\TeamState as T;
use MateMate\Component\MateMate\Administrator\Shared\SeriesTeams as ST;
require __DIR__.'/../com_matemate/admin/src/Shared/TeamState.php';
require __DIR__.'/../com_matemate/admin/src/Shared/SeriesTeams.php';
$s=T::start(['boards'=>3]);
$s=T::roster(T::roster($s,1,'A',[1,2,3,4,5]),2,'B',[6,7,8,9]);
$s=T::lineup(T::draw($s),0,0,[1,2,4]);
foreach (['white','black_forfeit','draw'] as $i=>$v) $s=T::result($s,0,$i,$v);
$s=T::advance($s);
$r=ST::played($s);
if (isset($r[1][3]) || isset($r[1][5]) || !isset($r[1][4]) || isset($r[2][7]) || !isset($r[1][2])) throw new RuntimeException('actual attendance');
if (ST::valid('half',[1,4,5],[1,2,3],[4,5],3) || !ST::valid('half',[1,2,5],[1,2,3],[5],3)
    || ST::valid('fixed',[1,2,4],[1,2,3],[4],3) || !ST::valid('registered',[1,2,4],[1,2,3],[4],3))
    throw new RuntimeException('roster rules');
echo "PASS team attendance, forfeits, registered reserves, odd threshold\n";
