<?php
use MateMate\Component\MateMate\Administrator\Shared\TeamRounds as R;
use MateMate\Component\MateMate\Administrator\Shared\TeamBoards as T;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/TeamRounds.php';

function simulate(array $teams,int $n,string $system,int $count,int $expected): array {
    $past=$met=$byes=[];
    $layout=T::layout($n,'alternating','team');
    $field=$teams;
    for ($i=0;$i<$count;++$i) {
        $pairs=R::pair($field,$system,$past);
        $seen=$winners=[];
        foreach ($pairs as [$a,$b]) {
            if (!$a || isset($seen[$a]) || ($b && isset($seen[$b]))) throw new RuntimeException('duplicate');
            $seen[$a]=true;
            if ($b) {
                $seen[$b]=true;
                if (isset($met[$a][$b]) || ($system!=='double' && isset($met[$b][$a]))) throw new RuntimeException('rematch');
                $met[$a][$b]=true;
                $score=T::score($layout,array_map(fn($board)=>$board['firstWhite']?'white':'black',$layout));
                $winners[]=[$a,$b][T::decision($score,['berlin'])];
            } else {
                if (isset($byes[$a])) throw new RuntimeException('repeated bye');
                $byes[$a]=true;
                $score=R::bye(2,0);
                $winners[]=$a;
            }
            $past[]=[$a,$b,$score,$i+1];
        }
        if (count($seen)!==count($field)) throw new RuntimeException('missing');
        if ($system==='ko') $field=$winners;
    }
    if (count($past)-count($byes)!==$expected) throw new RuntimeException('games');
    echo count($teams)." x $n $system $expected matches ".count($byes)." byes\n";
    return $system==='ko'?$field:array_column(T::table($teams,$past),'team_id');
}
simulate(range(1,4),4,'rr',3,6);
simulate(range(1,6),3,'double',10,30);
simulate(range(1,8),4,'ko',3,7);
simulate(range(1,12),6,'swiss',5,30);
simulate(range(1,13),4,'swiss',5,30);
$final=[];
foreach (array_chunk(range(1,16),4) as $group) {
    $final[]=simulate($group,4,'rr',3,6)[0];
}
if (count(simulate($final,4,'ko',2,3))!==1) throw new RuntimeException('final');
