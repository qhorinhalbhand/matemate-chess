<?php
/** Synthetic records only. Date boundaries and authorisation-independent data invariants. */
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\Membership as M;
require __DIR__.'/../com_matemate/admin/src/Shared/Membership.php';

function check117(bool $condition,string $message):void
{
    if (!$condition) throw new Exception($message);
}
function reject117(callable $fn):void
{
    try { $fn(); } catch (DomainException) { return; }
    throw new Exception('Invalid membership accepted');
}

$guest=M::legacy((object)['membership_status'=>'guest','id'=>2]);
$existing=M::legacy((object)['membership_status'=>'member','id'=>3,'eligible_from'=>'2017-01-02']);
check117(M::at($guest,'2027-01-01')['status']==='guest','Guest without federation ID');
check117(M::at($existing,'2027-01-01')['joined']==='' && M::at($existing,'2027-01-01')['permit']==='active','No invented legacy date');
$periods=[
    ['type'=>'regular','from'=>'2005-04-01','to'=>'2012-12-31'],
    ['type'=>'passive','from'=>'2013-01-01','to'=>'2015-12-31'],
    ['type'=>'honorary','from'=>'2022-07-01','to'=>''],
];
$record=M::apply($guest,['periods'=>$periods]);
$blank=['from'=>'   ','to'=>' ','type'=>''];
reject117(fn()=>M::editedPeriods([$periods[0]],[$blank],false));
reject117(fn()=>M::editedPeriods([$periods[0]],[['remove'=>1]],false));
reject117(fn()=>M::editedPeriods([$periods[0]],[],false));
check117(M::editedPeriods([$periods[0]],[['remove'=>1]],true)===[],'Explicit deletion');
check117(M::editedPeriods([$periods[0]],[$periods[0],$blank],false)==[$periods[0]],'Blank new row permitted');
check117(M::at($record,'2004-01-01')['status']==='planned','Future');
check117(M::at($record,'2015-12-31')['type']==='passive' && M::at($record,'2015-12-31')['joined']==='2005-04-01','Inclusive exit, no false rejoin');
check117(M::at($record,'2016-01-01')['status']==='former','Former during gap');
check117(M::at($record,'2022-07-01')['joined']==='2022-07-01','Re-entry');
check117($record['fees']['state']==='waived' && $record['permit']==='none','Honorary defaults');
$passive=M::apply($guest,['periods'=>[$periods[1]]]);
check117($passive['fees']['state']==='reduced' && $passive['permit']==='none','Passive defaults');
$regular=M::apply($guest,['periods'=>[$periods[0]]]);
check117($regular['fees']['state']==='full' && $regular['permit']==='unknown','Regular defaults');
foreach (['unknown','none','paused','active'] as $state) {
    $changed=M::apply($regular,['permit'=>$state]);
    check117(M::at($changed,'2026-01-01')['permit']===$state && M::at($changed,'2030-01-01')['permit']===$state,'Current licence');
}
check117(M::apply($guest,['periods'=>[['from'=>'','to'=>'','type'=>'']]])['periods']===[],'Ignore blank');
check117(M::at(M::apply($guest,['periods'=>[['from'=>'2027-01-01','to'=>'2027-12-31','type'=>'regular']]]),'2027-12-31')['status']==='member','Inclusive last day');
$next=M::apply($record,['permit'=>'paused','fees'=>['state'=>'temporary','from'=>'2027-01-01','to'=>'2027-06-30','after'=>'reduced','extra'=>'1','amount'=>'12,34','start'=>'2027-03-01','interval'=>'quarterly'],
'contact'=>['email'=>'guest@example.com'],'number'=>'0007']);
check117(M::at($next,'2027-06-30')['fee']==='temporary' && M::at($next,'2027-07-01')['fee']==='reduced','Fee expiry');
check117($next['fees']['amount']==='12,34' && !M::at($next,'2027-02-28')['extra'] && M::at($next,'2027-03-01')['extra'],'Exact amount and start');
$updated=M::apply($next,['contact'=>['email'=>''],'periods'=>[$periods[0]]]);
check117($updated['contact']['email']==='' && $updated['fees']===$next['fees'] && $updated['permit']===$next['permit'],'Deliberate removal preserves manual settings');
$periods[0]['to']='2013-01-01';
foreach ([['periods'=>$periods],['permit'=>'expired'],['permits'=>[]],['periods'=>[['from'=>'2028-01-01','to'=>'2027-12-31','type'=>'regular']]],['contact'=>['email'=>'oops']],['fees'=>['amount'=>'12.345']],['fees'=>['amount'=>'1e2']],['address'=>['city'=>'<bad>']],['fees'=>['to'=>'2027-02-29']],['unknown'=>'bad']] as $bad) {
    reject117(fn()=>M::apply($next,$bad));
}
echo "PASS RC7 membership, re-entry, permit, contribution and privacy data boundaries\n";

foreach (['de-DE','en-GB'] as $lang) {
    $labels = file(__DIR__."/../com_matemate/admin/language/$lang/com_matemate.ini");
    $register = array_filter($labels, static fn($line)=>str_starts_with($line,'COM_MATEMATE_REG_'));
    $keys = array_map(static fn($line)=>explode('=',$line,2)[0],$register);
    check117(count($keys)===count(array_unique($keys)), 'Unique labels in '.$lang);
}
