<?php
use MateMate\Component\MateMate\Administrator\Shared\DrawScores;
define('_JEXEC',1);
require __DIR__.'/../com_matemate/admin/src/Shared/DrawScores.php';
function verifyDraw(bool $ok,string $description): void {
    if (!$ok) throw new RuntimeException($description);
}
$pairs=[[1,2],[4,3],[6,5],[8,7]];
$scores=[1=>2,2=>2,3=>3,4=>1,5=>2.5,6=>3,7=>3,8=>1];
$ratings=[1=>2000,2=>2000,3=>1400,4=>2100,5=>1200,6=>1000,7=>1500,8=>1300];
verifyDraw(DrawScores::swiss($pairs,$scores,$ratings)===[[6,5],[8,7],[4,3],[1,2]],'Score, sum, stronger seed; sides unchanged');
verifyDraw(DrawScores::swiss([[4,3],[2,1]],array_fill(1,4,0),array_fill(1,4,1000))===[[2,1],[4,3]],'Seed tie by ID');
$a=[[1,2],[3,4]];
$b=[[7,6],[8,5]];
$equal=array_fill(1,8,1);
$more=$equal;
$more[1]=0;
verifyDraw(DrawScores::monster([$a,$b],$more,$equal,$equal)===[$b,$a],'Score sum');
foreach ([['points',8,2],['rank',8,0],['rating',8,1600]] as [$field,$id,$value]) {
    $data=['points'=>$equal,'rank'=>$equal,'rating'=>$equal];
    $data[$field][$id]=$value;
    verifyDraw(DrawScores::monster([$a,$b],...array_values($data))===[$b,$a],$field);
}
verifyDraw(DrawScores::monster([$b,$a],$equal,$equal,$equal)===[$a,$b],'Stable tie');
verifyDraw(DrawScores::label((object)[],1)===' (–)','Unknown history');
$round=(object)['draw_scores'=>'{"1":0,"2":-0.25}'];
verifyDraw(DrawScores::label($round,1)===' (0,0)' && DrawScores::label($round,2)===' (-0,25)' && DrawScores::label($round,3)===' (–)','Zero, decimal correction, unknown substitute');
echo "PASS draw scores and Swiss board order\n";
