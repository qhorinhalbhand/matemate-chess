<?php
use MateMate\Component\MateMate\Administrator\Shared\TeamState as S;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/TeamState.php';
foreach (['group_ko'=>5,'group_final'=>6] as $mode=>$rounds) {
    $s=S::start(['boards'=>4,'system'=>$mode,'groups'=>4,'quota'=>1]);
    for ($i=1;$i<=16;$i++) $s=S::roster($s,$i,"Team $i",range($i*10,$i*10+3));
    $s=S::draw($s);
    for ($i=0;$i<$rounds;$i++) {
        foreach ($s['rounds'][$i] as $j=>$match) {
            foreach ($match['layout'] as $k=>$board) {
                $win=$board['firstWhite']===($match['a']<$match['b']);
                $s=S::result($s,$j,$k,$win?'white':'black');
            }
        }
        $s=S::advance($s);
        if ($i===2 && count($s['finalists'])!==4) throw new RuntimeException('advancement');
    }
    if ($s['winner']!==1 || count($s['rounds'])!==$rounds) throw new RuntimeException('winner');
    echo "PASS $mode $rounds rounds\n";
}

$s=S::start(['boards'=>1,'system'=>'group_ko','groups'=>2,'quota'=>1]);
foreach (range(1,4) as $id) $s=S::roster($s,$id,"N$id",[$id]);
$s=S::draw($s);
$s=S::result(S::result($s,0,0,'draw'),1,0,'draw');
foreach ([[],[[1=>[4,4]],[1=>[2,3]]]] as $bad) {
    try { S::advance($s,$bad); throw new RuntimeException('tie accepted'); }
    catch (InvalidArgumentException $expected) {}
}
$s=S::advance($s,[[1=>[4,1]],[1=>[2,3]]]);
if ($s['finalists']!==[4,2]) throw new RuntimeException('cut');
echo "PASS explicit cut and stale tie rejection\n";

$s=S::start(['tandem'=>true,'system'=>'group_final','groups'=>2,'quota'=>1]);
foreach (range(1,4) as $id) $s=S::roster($s,$id,"N$id",[$id*10,$id*10+1]);
$s=S::draw($s);
if (count($s['rounds'][0][0]['results'])!==1 || S::panels($s,fn($id)=>'P'.$id)[0]['rows'][0][1]!=='P10 + P11') throw new RuntimeException('pair unit');
try { S::roster($s,1,'N1',[10,12]); throw new RuntimeException('changed pair'); }
catch (InvalidArgumentException $expected) {}
$s=S::advance(S::result(S::result($s,0,0,'white'),1,0,'white'));
$s=S::advance(S::result($s,0,0,'black'));
if ($s['winner']!==2) throw new RuntimeException('final pool');
echo "PASS fixed tandem groups and final pool\n";
