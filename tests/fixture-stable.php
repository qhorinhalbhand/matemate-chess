<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/FixtureClock.php';
require __DIR__.'/../com_matemate/admin/src/Shared/CalendarPalette.php';
require __DIR__.'/../com_matemate/admin/src/Shared/Opponents.php';
foreach (['60 min'=>120, '90 min'=>180, '120 minutes'=>240, '60+30'=>180, '90 min + 30 s'=>240,
    '90/40 + 30/Rest + 30 s'=>300, '90 min + 30 s + 30 min'=>300, '100/40 + 50/20 + 15/SD + 30 s'=>390,
    'unknown'=>0,'999+999'=>0,'60+15s with extra time'=>0] as $clock=>$minutes) {
    if (FixtureClock::estimate($clock)!==$minutes) throw new \LogicException($clock);
}
foreach ([0,1,2,3] as $count) {
    $choices=array_slice([8,3,6],0,$count);
    $valid=Opponents::parse(['title'=>'Club','venues'=>$choices],[3,6,8]);
    if ($valid['venues']!==$choices) throw new \LogicException('Opponent choices');
}
foreach ([['title'=>''],['title'=>'Test','website'=>'javascript:bad()'],['title'=>'Club','venues'=>[3,3]],
    ['title'=>'Club','venues'=>[3,6,8,7]],['title'=>'Club','venues'=>[42]]] as $invalid) {
    try { Opponents::parse($invalid,[3,6,7,8]); } catch (\DomainException) {continue;}
    throw new \LogicException('Invalid club');
}
foreach ([true,false] as $de) {
    $field=CalendarPalette::render('cc[color]','Colour','#2563EB',$de);
    if (substr_count($field,'data-preset=')!==8 || substr_count($field,'aria-pressed="true"')!==1 ||
        !str_contains($field,'type="color"') || !str_contains($field,'data-cc-auto-color')) throw new \LogicException('Palette');
}
echo "PASS club venues, clock durations and shared colour controls\n";
