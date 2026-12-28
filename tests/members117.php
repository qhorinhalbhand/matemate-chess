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
check117(M::at($record,'2004-01-01')['status']==='planned','Future');
check117(M::at($record,'2015-12-31')['type']==='passive' && M::at($record,'2015-12-31')['joined']==='2005-04-01','Inclusive exit, no false rejoin');
check117(M::at($record,'2016-01-01')['status']==='former','Former during gap');
check117(M::at($record,'2022-07-01')['joined']==='2022-07-01','Re-entry');
check117($record['fees']['state']==='waived' && $record['permits'][0]['state']==='none','Honorary defaults');
$passive=M::apply($guest,['periods'=>[$periods[1]]]);
check117($passive['fees']['state']==='reduced' && $passive['permits'][0]['state']==='none','Passive defaults');
$regular=M::apply($guest,['periods'=>[$periods[0]]]);
check117($regular['fees']['state']==='full' && !$regular['permits'],'Regular defaults');
$next=M::apply($record,['permits'=>[
    ['state'=>'active','from'=>'2022-07-01','to'=>'2027-01-31'],
    ['state'=>'paused','from'=>'2027-02-01','to'=>'2027-03-31'],
    ['state'=>'active','from'=>'2027-04-01','to'=>'2027-12-31'],
],'fees'=>['state'=>'temporary','from'=>'2027-01-01','to'=>'2027-06-30','after'=>'reduced','extra'=>'1','amount'=>'12,34','start'=>'2027-03-01','interval'=>'quarterly'],
'contact'=>['email'=>'guest@example.com'],'number'=>'0007']);
check117(M::at($next,'2027-01-31')['permit']==='active' && M::at($next,'2027-02-01')['permit']==='paused','Permit pause');
check117(M::at($next,'2027-04-01')['permit']==='active' && M::at($next,'2028-01-01')['permit']==='ended','Permit expiry');
check117(M::at($next,'2027-06-30')['fee']==='temporary' && M::at($next,'2027-07-01')['fee']==='reduced','Fee expiry');
check117($next['fees']['amount']==='12,34' && !M::at($next,'2027-02-28')['extra'] && M::at($next,'2027-03-01')['extra'],'Exact amount and start');
$updated=M::apply($next,['contact'=>['email'=>''],'periods'=>[$periods[0]]]);
check117($updated['contact']['email']==='' && $updated['fees']===$next['fees'] && $updated['permits']===$next['permits'],'Deliberate removal preserves manual settings');
$periods[0]['to']='2013-01-01';
foreach ([['periods'=>$periods],['permits'=>[$next['permits'][0],$next['permits'][0]]],['contact'=>['email'=>'oops']],['fees'=>['amount'=>'12.345']],['fees'=>['amount'=>'1e2']],['address'=>['city'=>'<bad>']],['fees'=>['to'=>'2027-02-29']],['unknown'=>'bad']] as $bad) {
    reject117(fn()=>M::apply($next,$bad));
}
echo "PASS RC7 membership, re-entry, permit, contribution and privacy data boundaries\n";

foreach (['de-DE','en-GB'] as $lang) {
    $labels = file(__DIR__."/../com_matemate/admin/language/$lang/com_matemate.ini");
    $register = array_filter($labels, static fn($line)=>str_starts_with($line,'COM_MATEMATE_REG_'));
    $keys = array_map(static fn($line)=>explode('=',$line,2)[0],$register);
    check117(count($keys)===count(array_unique($keys)), 'Unique labels in '.$lang);
}
