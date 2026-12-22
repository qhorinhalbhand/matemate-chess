<?php
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/CalendarDates.php';
use MateMate\Component\MateMate\Administrator\Shared\CalendarDates as D;
function verifyCalendar(bool $ok): void { if (!$ok) throw new Exception('calendar regression'); }
$p=['start'=>'2027-06-05','end'=>'2027-06-06','time'=>'','until'=>'','uid'=>'first'];
$parts=D::repeat($p,'fortnight',2);
verifyCalendar($parts[1]['start']==='2027-06-19' && $parts[1]['end']==='2027-06-20');
verifyCalendar(!D::overlaps($p,'2027-06-10','2027-06-10'));
verifyCalendar(D::repeat($p,'ordinal',2)[1]['start']==='2027-07-03');
verifyCalendar(D::repeat(array_replace($p,['start'=>'2028-02-29','end'=>'2028-02-29']),'annual',2)[1]['start']==='2032-02-29');
$e=['title'=>"Über,\nBEGIN:VEVENT",'revision'=>3,'status'=>'cancelled','location'=>'','description'=>'','id'=>1];
$ics=D::feed([$e+$p,$e+$parts[1]],'test');
verifyCalendar(str_contains($ics,'DTEND;VALUE=DATE:20270607') && substr_count($ics,"\r\nBEGIN:VEVENT")===2 && substr_count($ics,'STATUS:CANCELLED')===2);
foreach (['2027-06-01'=>'080000','2027-01-01'=>'090000'] as $date=>$expected) {
    $ics=D::feed([$e+['start'=>$date,'end'=>$date,'time'=>'10:00','until'=>'11:00']+$p],'test');
    verifyCalendar(str_contains($ics,'T'.$expected.'Z') && str_contains($ics,'UID:1-first@test'));
}
verifyCalendar(D::matches([1,3],[1,2,3],[1=>'team',2=>'team',3=>'level']));
verifyCalendar(!D::matches([1],[1,2,3],[1=>'team',2=>'team',3=>'level']));
verifyCalendar(array_column(D::repeat($p,'weekly',0,3,'2027-07-17'),'start')===['2027-06-05','2027-06-26','2027-07-17']);
verifyCalendar(D::repeat($p,'monthly',2,2)[1]['start']==='2027-08-05');
echo "Club calendar OK\n";
