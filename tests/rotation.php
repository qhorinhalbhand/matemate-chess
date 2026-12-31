<?php
use MateMate\Component\MateMate\Administrator\Shared\Rotation;
require_once __DIR__.'/../com_matemate/admin/src/Shared/Rotation.php';
function checkRotation(bool $ok, string $msg): void {
    if (!$ok) throw new RuntimeException($msg);
}
function rejectRotation(callable $fn, string $term): void {
    try { $fn(); } catch (RuntimeException $e) {
        checkRotation(str_contains($e->getMessage(), $term), $e->getMessage());
        return;
    }
    throw new RuntimeException('Unexpected success: '.$term);
}
function rotationPlayers(int $n): array {
    $players=[];
    foreach(range(1,$n) as $i) $players[2*$i]=['rating'=>900+25*$i,'points'=>$i%3];
    return $players;
}
foreach(range(4,34) as $n) {
    $p=rotationPlayers($n);
    $ids=array_keys($p);
    $rounds=Rotation::whistRounds($n);
    if ($n%4>1) {
        checkRotation(!$rounds,'Unsupported Whist');
        rejectRotation(fn()=>Rotation::draw('whist',$p,[],1),'Whist');
        continue;
    }
    checkRotation($rounds===$n-1+$n%2,'Whist length');
    $history=$partners=$opponents=$byes=[];
    foreach(range(1,$rounds) as $r) {
        $draw=Rotation::draw('whist',$p,$history,$r,['seed'=>51]);
        $history[]=$draw;
        $seen=$draw['byes'];
        foreach ($seen as $x) $byes[]=$x;
        foreach ($draw['matches'] as [$a,$b]) {
            array_push($seen,...$a,...$b);
            foreach ([$a,$b] as [$x,$y]) $partners[min($x,$y)][]=max($x,$y);
            foreach ($a as $x) foreach ($b as $y) $opponents[min($x,$y)][]=max($x,$y);
        }
        sort($seen);
        checkRotation($seen===$ids,'Whist duplicate');
    }
    sort($byes);
    checkRotation($byes===($n%2?$ids:[]),'Whist byes');
    foreach ($ids as $x) foreach ($ids as $y) if ($x<$y) {
        checkRotation(array_count_values($partners[$x])[$y]===1,'Whist partner');
        checkRotation(array_count_values($opponents[$x])[$y]===2,'Whist opponent');
    }
    checkRotation(Rotation::validateWhist($ids,$history),'Whist validation');
    $history[1]=$history[0];
    checkRotation(!Rotation::validateWhist($ids,$history),'Whist broken');
    $short=Rotation::draw('whist',$p,[],1,['rounds'=>2]);
    checkRotation($short['log']['shortened'],'Whist short');
}
foreach(['classic','balanced','swiss','random'] as $mode) {
    foreach([4,13,14,15,17,18,19,23] as $n) {
        $p=rotationPlayers($n);
        $history=$last=$signatures=[];
        foreach(range(1,$n===4?3:7) as $r) {
            $draw=Rotation::draw($mode,$p,$history,$r,['seed'=>42+$r]);
            checkRotation(!array_intersect($last,$draw['byes']),'Consecutive bye');
            $seen=$last=$draw['byes'];
            checkRotation(count($last)===$n%4,'Bye count');
            foreach ($draw['matches'] as [$a,$b]) {
                array_push($seen,...$a,...$b);
                sort($a); sort($b); $m=[$a,$b]; sort($m);
                checkRotation($mode==='random'||!in_array($m,$signatures,true),'Same match');
                $signatures[]=$m;
            }
            sort($seen);
            checkRotation($seen===array_keys($p),'Wrong players');
            $history[]=$draw;
        }
        if($n===4 && $mode!=='random') rejectRotation(fn()=>Rotation::draw($mode,$p,$history,4,['allow_repeats'=>true]),'gültige');
        $q=Rotation::quality($p,$history)['summary'];
        checkRotation($q['max_byes']-$q['min_byes']<=1,'Unfair byes');
        if($mode!=='random') checkRotation(!$q['partner_repeats'],'Partner repeat');
    }
}
$p=rotationPlayers(8);
$swiss=Rotation::draw('swiss',$p,[],1);
foreach($swiss['matches'] as $m) foreach($m as $t) checkRotation(array_sum($t)===18,'Swiss seeding');
rejectRotation(fn()=>Rotation::draw('classic',$p,[],1,['budget'=>1]),'Such');
checkRotation(Rotation::limit(4)===3,'Theory');
echo "Rotation OK\n";
foreach (range(35,128) as $n) {
    if (Rotation::whistRounds($n)) {
        // Every request validates the full plan, including all rounds.
        checkRotation(Rotation::draw('whist',rotationPlayers($n),[],1)['log']['validated'],'Extended Whist');
    }
}
foreach (['random','classic','balanced','swiss'] as $mode) {
    $absent = [['matches'=>[], 'byes'=>[2,4,6]]];
    $five = rotationPlayers(5);
    $draw = Rotation::draw($mode,$five,$absent,2);
    checkRotation(!array_intersect([2,4,6],$draw['byes']),'Changed availability');
}
$four = rotationPlayers(4);
$mock = [
    ['matches'=>[[[2,4],[12,14]]],'byes'=>[6,8]],
    ['matches'=>[[[2,6],[12,14]]],'byes'=>[4]],
    ['matches'=>[[[2,8],[12,14]]],'byes'=>[6]],
    ['matches'=>[[[12,16],[18,20]]],'byes'=>[2]],
];
rejectRotation(fn()=>Rotation::draw('classic',$four,$mock,5),'bestätigen');
$d=Rotation::draw('classic',$four,$mock,5,['allow_repeats'=>true]);
checkRotation($d['log']['level']===5 && $d['log']['repeats']===1,'Consent');
$d=Rotation::draw('classic',rotationPlayers(5),$mock,5);
checkRotation($d['byes']===[10] && $d['log']['level']===3,'Avoid second bye');
$d=Rotation::draw('classic',$four,[['matches'=>[[[8,6],[4,2]]],'byes'=>[]]],2);
checkRotation(Rotation::quality($four,[$d,['matches'=>[[[2,4],[6,8]]],'byes'=>[]]])['summary']['identical']===0,'Canonical signature');
echo "Rotation fallback OK\n";


foreach ([45,49,81,117,121] as $n) {
    checkRotation(Rotation::whistRounds($n)===$n,'Missing Whist '.$n);
    $p=rotationPlayers($n);
    $short=[];
    for ($i=1;$i<=5;$i++) $short[]=Rotation::draw('whist',$p,$short,$i,['seed'=>51,'rounds'=>5]);
    $q=Rotation::quality($p,$short)['summary'];
    checkRotation(!$q['partner_repeats'] && $q['max_byes']===1 && !$q['identical'],'Short schedule '.$n);
}
