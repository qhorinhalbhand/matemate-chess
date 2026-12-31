<?php
use MateMate\Component\MateMate\Administrator\Shared\TeamState as State;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/TeamState.php';
$s=State::start(['boards'=>4,'system'=>'ko','lineup'=>'relative','chain'=>['berlin','manual']]);
$s=State::roster($s,1,'A',[1,2,3,4,5]);
$s=State::roster($s,2,'B',[6,7,8,9]);
function reject113(callable $fn): void {
    try { $fn(); throw new RuntimeException('invalid edit accepted'); }
    catch (InvalidArgumentException $expected) {}
}
reject113(fn()=>State::roster($s,2,'B',[2,6,7,8]));
$s=State::draw($s);
$s=State::lineup($s,0,0,[1,3,4,5]);
$s=State::result($s,0,0,'white');
reject113(fn()=>State::advance($s));
reject113(fn()=>State::lineup($s,0,0,[2,3,4,5]));
$s=State::result($s,0,1,'draw');
$s=State::result($s,0,2,'draw');
$s=State::result($s,0,3,'white');
$s=State::roster($s,1,'A',[1,2,3,4]);
$s=State::advance($s);
if ($s['winner']!==1 || $s['rounds'][0][0]['players'][0]!==[1,3,4,5]) throw new RuntimeException('snapshot');
reject113(fn()=>State::result($s,0,3,'black'));
echo "PASS rosters, lineup history, corrections and knockout winner\n";

require_once __DIR__.'/../com_matemate/admin/src/Shared/MateMateService.php';
if (!method_exists(\MateMate\Component\MateMate\Administrator\Shared\MateMateService::class,'boardEvent')) throw new RuntimeException('persistence');

foreach (['ko','rr'] as $system) {
    $s=State::start(['boards'=>1,'system'=>$system]);
    foreach ([1,2] as $id) $s=State::roster($s,$id,'N'.$id,[$id]);
    $s=State::result(State::draw($s),0,0,'draw');
    if ($system==='ko') {
        reject113(fn()=>State::advance($s));
        $s=State::decide($s,0,1,'Lot');
    }
    $s=State::advance($s);
    if ($system==='rr' ? $s['winners']!==[1,2] : $s['winner']!==2) throw new RuntimeException('tie');
}

$source=[21=>['order'=>2,'role'=>'regular'],14=>['order'=>1],19=>['role'=>'reserve','order'=>1]];
$ids=State::copyIds($source);
if ($ids!==[14,21,19] || array_keys($source)!==[21,14,19]) throw new RuntimeException('copy');

$s=State::start(['system'=>'swiss','rounds'=>5]);
foreach (range(1,4) as $id) $s=State::roster($s,$id,'N'.$id,[$id]);
reject113(fn()=>State::draw($s));

$s=State::start(['boards'=>2]);
$s=State::draw(State::roster(State::roster($s,1,'A',[1,2]),2,'B',[3,4]));
$a=State::revision($s,0,0);
$b=State::revision($s,0,1);
$s=State::result($s,0,0,'white');
if ($a===State::revision($s,0,0) || $b!==State::revision($s,0,1)) throw new RuntimeException('board revision');

$panels=State::panels($s,fn($id)=>'Name'.$id);
if ($panels[0]['rows'][0][1]!=='Name1' || $panels[0]['rows'][1][1]!=='Name4') throw new RuntimeException('names by colour');

$s=State::start(['boards'=>3,'pattern'=>'blocks','reverse'=>true,'seats'=>'mirror']);
$s=State::draw(State::roster(State::roster($s,1,'X',[1,2]),2,'Y',[3,4]));
$rows=State::panels($s,fn($id)=>'Name'.$id)[0]['rows'];
if ($rows[0][0]!=='1 / 3' || $rows[0][1]!=='Name3') throw new RuntimeException('mirrored seats');

$s=State::start(['boards'=>2,'system'=>'ko','chain'=>['berlin','replay','armageddon','manual']]);
$s=State::draw(State::roster(State::roster($s,1,'X',[1,2]),2,'Y',[3,4]));
$s=State::result(State::result($s,0,0,'draw'),0,1,'draw');
reject113(fn()=>State::decide($s,0,0,'Override'));
$s=State::playoff($s,0,['draw','draw']);
reject113(fn()=>State::advance($s));
$s=State::playoff($s,0,['draw']);
$final=State::panels(State::advance($s),fn($id)=>'Name'.$id);
if (count($final[0]['rows'])!==5 || $final[0]['rows'][2][1]!=='Name3' || $final[1]['rows'][0][1]!=='Y')
    throw new RuntimeException('playoff boards and champion first');
if (State::advance($s)['winner']!==2) throw new RuntimeException('armageddon black');
reject113(fn()=>State::result($s,0,1,'white'));
echo "PASS team replay and Armageddon draw odds\n";

$s=State::start(['boards'=>2,'system'=>'ko','chain'=>['replay','manual']]);
$s=State::draw(State::roster(State::roster($s,1,'X',[1]),2,'Y',[3]));
$s=State::result(State::result($s,0,0,'draw'),0,1,'double_forfeit');
$s=State::playoff($s,0,['black','double_forfeit']);
if (State::advance($s)['winner']!==1) throw new RuntimeException('unoccupied replay');

if (State::entries(['Ana Ort · #91','','Ben · #55'],false)!==[91,55] ||
    State::entries(['Ana Ort · #91','','Ben · #55'],true)!==[91,0,55]) throw new RuntimeException('picks');
reject113(fn()=>State::entries(['Unresolved'],false));

$public=file_get_contents(__DIR__.'/../com_matemate/site/src/Service/SiteRenderer.php');
$admin=file_get_contents(__DIR__.'/../com_matemate/admin/src/Service/BoardPanel.php');
if (!str_contains($public,'$this->nicknameOnly ? ($this->eventAliases[$pid]') ||
    !str_contains($admin,"Rights::allows(\$user,'B02') && Rights::allows(\$user,'B03')"))
    throw new RuntimeException('team privacy');

$s=State::start(['boards'=>2,'seats'=>'fixed']);
$s=State::draw(State::roster(State::roster($s,1,'X',[1,2]),2,'Y',[3,4]));
$rows=State::panels($s,strval(...))[0]['rows'];
if ($rows[0][0] !== '1 / '.$s['rounds'][0][0]['a'].'.1' || $rows[0][4] !== '♔' || $rows[1][4] !== '♚')
    throw new RuntimeException('fixed host row and near side');
