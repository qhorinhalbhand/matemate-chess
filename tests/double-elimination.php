<?php
use MateMate\Component\MateMate\Administrator\Shared\DoubleElimination as D;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/Knockout.php';
require __DIR__.'/../com_matemate/admin/src/Shared/DoubleElimination.php';
foreach ([2,3,4,5,7,8,9,12,16,23,32,64,128,153,206,256,512,1025] as $n) {
    foreach (['single','reset'] as $policy) {
        $p=['seeds'=>range(1,$n),'double'=>$policy,'reseed'=>false];
        $losses=array_fill(1,$n,0);
        $history=[];
        $expected=D::length($n,$policy);
        while (($frame=D::next($p,$history))['pairs']) {
            $ids=array_merge(...$frame['pairs']);
            if (count($ids)!==count(array_unique($ids)) || count($history)>$expected) throw new Exception('invalid pairing');
            $winners=[];
            foreach ($frame['pairs'] as [$a,$b]) {
                if ($losses[$a]>=2 || $losses[$b]>=2) throw new Exception('eliminated');
                $winner=$frame['kind']==='GRAND'?$b:$a;
                $winners[]=$winner;
                $losses[$winner===$a?$b:$a]++;
            }
            $history[]=$winners;
        }
        if (count($history)!==$expected || count($frame['out'])!==$n-1
            || array_sum($losses)!==2*$n-($policy==='single'?2:1)) throw new Exception("completion $n $policy");
        if ($policy==='reset') {
            array_pop($history);
            $grand=array_pop($history);
            $final=D::next($p,$history);
            $history[]=[$final['pairs'][0][0]];
            if (D::next($p,$history)['pairs']) throw new Exception('unnecessary reset');
        }
    }
}
echo "PASS: two-loss elimination, byes, conditional reset, 2 to 1025 entrants\n";
