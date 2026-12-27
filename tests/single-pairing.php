<?php
/** Pure individual Swiss pairing tests, independent of Joomla DB. */
require __DIR__.'/../com_matemate/admin/src/Shared/PairingEngine.php';
require __DIR__.'/../com_matemate/admin/src/Shared/SingleEngine.php';
use MateMate\Component\MateMate\Administrator\Shared\SingleEngine as E;
use MateMate\Component\MateMate\Administrator\Shared\PairingEngine as P;
$failed=0;
function check($name,$fn){global $failed;try{if(!$fn())throw new RuntimeException('unexpected result');echo "PASS: $name\n";}catch(Throwable $e){echo "FAIL: $name: {$e->getMessage()}\n";$failed++;}}
function participants($n){$out=[];for($i=1;$i<=$n;$i++)$out[]=(object)['player_id'=>$i,'entry_dwz'=>2400-100*$i,'tournament_active'=>1];return $out;}
function pairs($draw){return array_map(fn($p)=>P::pairKey(...$p),$draw['pairs']);}
check('Swiss round one pairs upper half against lower half, alternating colors',function(){
    $r=E::draw(E::standings(participants(8),[],[]),[],[],1,'swiss');
    $expected=[P::pairKey(1,5),P::pairKey(2,6),P::pairKey(3,7),P::pairKey(4,8)];
    $colors=array_map(fn($p)=>$p[0]<=4,$r['pairs']);return pairs($r)===$expected&&$colors[0]!==$colors[1]&&$colors[0]===$colors[2]&&$colors[1]===$colors[3];
});
check('Swiss favors compatible colors and no repeat opponent in round two',function(){
    $p=participants(8);$a=E::draw(E::standings($p,[],[]),[],[],1,'swiss');$games=[];$white=[];
    foreach($a['pairs'] as [$w,$b]){$white[$w]=true;$games[]=(object)['white_id'=>$w,'black_id'=>$b,'result'=>'draw'];}
    $b=E::draw(E::standings($p,$games,[]),$games,[],2,'swiss');
    foreach($b['pairs'] as [$w,$s])if(isset($white[$w])||!isset($white[$s]))return false;
    return !array_intersect(pairs($a),pairs($b));
});
check('Random mode covers all active players without repeats and rotates bye',function(){
    $p=participants(7);$games=[];$byes=[];
    for($i=1;$i<=4;$i++){$d=E::draw(E::standings($p,$games,$byes),$games,$byes,$i,'random');$seen=[$d['bye']];if(isset($byes[$d['bye']]))return false;$byes[$d['bye']]=1;
        foreach($d['pairs'] as [$w,$b]){if(in_array($w,$seen)||in_array($b,$seen))return false;$seen[]=$w;$seen[]=$b;foreach($games as $g)if(P::pairKey($w,$b)===P::pairKey($g->white_id,$g->black_id))return false;$games[]=(object)['white_id'=>$w,'black_id'=>$b,'result'=>'draw'];}if(count($seen)!==7)return false;
    }return true;
});
check('Full-point forfeits count against bye priority',function(){
    $p=participants(5);$games=[(object)['white_id'=>1,'black_id'=>2,'result'=>'white_forfeit'],(object)['white_id'=>3,'black_id'=>4,'result'=>'draw']];$byes=[5=>1];
    $r=E::draw(E::standings($p,$games,$byes),$games,$byes,2,'swiss');return !in_array($r['bye'],[1,5]);
});
check('Swiss 256 and 257 preserve all seeds, color alternation and bye order',function(){
    foreach ([256,257] as $n) {
        $players=participants($n);
        foreach ($players as $p) $p->entry_dwz=1200;
        $draw=E::draw(E::standings($players,[],[]),[],[],1,'swiss');
        if (count($draw['pairs'])!==128 || ($n===257 && $draw['bye']!==257)) return false;
        foreach ($draw['pairs'] as $i=>[$a,$b]) {
            if (P::pairKey($a,$b)!==P::pairKey($i+1,$i+129)) return false;
            if ($i && ($a<=128)===($draw['pairs'][$i-1][0]<=128)) return false;
        }
    }
    return true;
});
exit($failed?1:0);
