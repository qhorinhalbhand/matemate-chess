<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\Signup as S;
require __DIR__.'/../com_matemate/admin/src/Shared/Signup.php';
function ensure114($value) { if (!$value) throw new RuntimeException('unexpected registration state'); }
function blocked114(callable $fn) {
    try { $fn(); throw new RuntimeException('illegal change'); } catch (DomainException $ok) {}
}
$cfg=['enabled'=>true,'auto'=>true,'limit'=>3,'wait'=>true,'promote'=>true,'companions'=>true];
$s=S::start('person',$cfg);
function add114(&$s,$n,$extra=0) {return S::add($s,['name'=>'Test '.$n,'email'=>'test'.$n.'@example.org','extra'=>$extra],1000);}
$a=add114($s,1,1);
$b=add114($s,2,2);
$c=add114($s,3);
ensure114(S::used($s)===0 && !str_contains(json_encode($s),$a['verify']));
blocked114(fn()=>add114($s,1));
S::change($s,1,'verify',1001,$a['verify']);
blocked114(fn()=>S::change($s,1,'verify',1002,$a['verify']));
S::change($s,2,'verify',1002,$b['verify']);
S::change($s,3,'verify',1003,$c['verify']);
ensure114(S::used($s)===2 && $s['rows'][3]['state']==='waiting');
S::change($s,1,'withdraw',1004,$a['withdraw']);
ensure114(S::used($s)===3 && $s['rows'][2]['state']==='confirmed');
blocked114(fn()=>S::change($s,1,'withdraw',1005,$a['withdraw']));
$d=add114($s,4);
blocked114(fn()=>S::change($s,4,'verify',87400,$d['verify']));
S::expire($s,87400);
ensure114($s['rows'][4]['state']==='expired');
$t=S::start('team',['enabled'=>true,'verify'=>false,'limit'=>1]);
add114($t,1);
ensure114($t['rows'][1]['state']==='review');
blocked114(fn()=>add114($t,2,1));
S::change($t,1,'approve',1100);
ensure114(S::used($t)===1);
blocked114(fn()=>S::change($t,1,'approve',1200));
echo "PASS confirmation limits, group FIFO, expiry and replay protection\n";

$pair=S::start('pair',['enabled'=>true,'auto'=>true,'verify'=>false,'names'=>true,'groups'=>['members'],'limit'=>1]);
$entry=['name'=>'Pair','email'=>'pair@example.invalid','wish'=>'Example','consent'=>true];
blocked114(fn()=>S::add($pair,$entry,1200));
S::add($pair,$entry+['group'=>'members'],1200);
ensure114(S::used($pair)===1 && $pair['rows'][1]['approved']==='');
S::change($pair,1,'approve_name',1201);
ensure114($pair['rows'][1]['approved']==='Example');
S::change($pair,1,'entered',1202);
blocked114(fn()=>S::change($pair,1,'withdraw',1203));
echo "PASS group restriction, explicit name approval and start list protection\n";
