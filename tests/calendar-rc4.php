<?php
require __DIR__.'/schedule.php';
use MateMate\Component\MateMate\Administrator\Shared\Schedule as Calendar;
$legacy=Calendar::read($edited);
verify(isset($legacy[0]['uid'],$legacy[0]['events'][0]['uid']),'stable ids');
$legacy[0]['date']='2027-01-16';
$legacy[0]['events']=array_reverse($legacy[0]['events']);
$record=(object)(Calendar::store($start,$encode($legacy),$edited)+(array)$edited);
$second=Calendar::calendar($record,6,fn($n)=>'Round '.$n,'Europe/Berlin');
verify(str_contains($second,'UID:matemate-12-'.$legacy[0]['events'][1]['uid'].'@') && str_contains($second,'SEQUENCE:'),'ID survived reorder');
$ko=(object)['format'=>'single_ko','status'=>'active','rounds'=>1];
$event=['kind'=>'tie','round'=>1,'state'=>'conditional','leg'=>1,'stage'=>1,'duel'=>11];
$g=(object)['id'=>11,'round_no'=>1,'white_id'=>1,'black_id'=>2,'result'=>'white',
    'ko_meta'=>json_encode(['mode'=>'aggregate','place'=>1,'stage'=>0,'games'=>1,'game'=>1])];
verify(Calendar::resolve($event,[$g],'done')==='omitted','decided');
$g->result='draw';
$tb=clone $g;
$tb->id=12;
$tb->result=null;
$tb->ko_meta=json_encode(['mode'=>'sudden','place'=>1,'stage'=>1,'games'=>1,'game'=>1]);
verify(Calendar::resolve($event,[$g,$tb],'started')==='required','correction');
$tb->result='white';
verify(Calendar::resolve($event,[$g,$tb],'done')==='done','completed');
$e=['kind'=>'game','time'=>'10:00','end'=>'12:00','round'=>1,'duel'=>11];
$other=['time'=>'11:00','kind'=>'tie']+$e;
$trial=fn($b)=>Calendar::store($start,$encode([['date'=>$start,'times'=>[],'events'=>[$e,$b]]]),$ko);
reject(fn()=>$trial($other));
$trial(['duel'=>42]+$other);
echo "PASS RC4 schedule\n";


