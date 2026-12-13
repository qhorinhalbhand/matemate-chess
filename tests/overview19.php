<?php
use MateMate\Component\MateMate\Administrator\Shared\Overview;
require __DIR__.'/../com_matemate/admin/src/Shared/Overview.php';
function event(int $id, string $status, string $date, string $discipline='rapid'): object {
    return (object)['id'=>$id,'status'=>$status,'event_date'=>$date,'discipline'=>$discipline,'archived'=>0,'format'=>'single_swiss'];
}
function verifyOverview($actual,$expected): void {
    if($actual!==$expected) throw new RuntimeException(json_encode([$actual,$expected]));
}
$rows=[event(1,'planned','2027-01-03'),event(2,'completed','2028-01-01'),event(3,'active','2025-01-01','960'),event(4,'planned','2024-01-01'),event(5,'planned','2027-01-02')];
verifyOverview(array_column(Overview::filter($rows,'current','','2027-01-01'),'id'),[3,5,1]);
verifyOverview(array_column(Overview::filter($rows,'completed','','2027-01-01'),'id'),[2]);
verifyOverview(array_column(Overview::filter($rows,'all','960','2027-01-01'),'id'),[3]);
$s=(object)['id'=>10,'planned'=>2,'archived'=>0];
verifyOverview(Overview::series($s,[$rows[1]])->status,'active');
verifyOverview(Overview::series($s,[$rows[1],$rows[1]])->status,'completed');
verifyOverview(Overview::series($s,[])->status,'planned');
echo "PASS: overview selection, chronology, discipline and series completion\n";

$multi=event(6,'active','2027-01-02');
$multi->round_days='{"2027-01-02":2,"2027-01-09":1}';
$later=event(7,'active','2027-01-06');
$dated=Overview::filter([$multi,$later],'current','','2027-01-05');
verifyOverview(array_column($dated,'id'),[7,6]);
verifyOverview($dated[1]->next_date,'2027-01-09');
$series=Overview::series($s,[$multi,event(8,'planned','2027-01-12')]);
verifyOverview(Overview::filter([$series],'current','','2027-01-07')[0]->next_date,'2027-01-09');
$multi->rounds=2;
verifyOverview(Overview::filter([$multi],'current','','2027-01-05')[0]->next_date,'');
$multi->status='planned';
verifyOverview(array_column(Overview::filter([$multi],'current','','2027-01-08'),'id'),[6]);
verifyOverview(Overview::filter([$multi],'current','','2027-01-10'),[]);
echo "PASS: next playing day orders active events and series, including split weekends.\n";
