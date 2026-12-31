<?php
/** Standalone Monte Carlo comparison. No database or production ratings. */
use MateMate\Component\MateMate\Administrator\Shared\{Rotation,OpenSkill};
require_once __DIR__.'/../com_matemate/admin/src/Shared/Rotation.php';
require_once __DIR__.'/../com_matemate/admin/src/Shared/OpenSkill.php';

function rotationTrial(string $mode, int $n, int $rounds, int $seed, float $bye, bool $absence): array
{
    $p=$h=$previous=[];
    $games=$streaks=$error=$milliseconds=$weak=$weakGames=0;
    for ($i=1;$i<=$n;$i++) {
        $rating=($seed%2 ? 900 : 1400)+($seed%2 ? 45 : 8)*$i;
        $p[$i]=['rating'=>$rating,'mu'=>OpenSkill::toMu($rating),'sigma'=>4+($i%4),'points'=>0];
    }
    mt_srand($seed);
    for ($r=1;$r<=$rounds;$r++) {
        $field=$p;
        if ($absence && $r===3) unset($field[2]);
        $start=hrtime(true);
        $d=Rotation::draw($mode,$field,$h,$r,['seed'=>100*$seed+($mode==='whist'?0:$r),
            'rounds'=>$rounds,'allow_repeats'=>true]);
        $milliseconds+=(hrtime(true)-$start)/1e6;
        $h[]=$d;
        $streaks+=count(array_intersect($previous,$d['byes']));
        $previous=$d['byes'];
        foreach ($previous as $x) $p[$x]['points']+=$bye;
        foreach ($d['matches'] as [$a,$b]) {
            $forecast=OpenSkill::rate([$p[$a[0]],$p[$a[1]]],[$p[$b[0]],$p[$b[1]]],true)['probability'];
            $error+=abs($forecast-0.5);
            $games++;
            $winner=mt_rand(0,999999)<1000000*$forecast ? $a : $b;
            foreach ($winner as $x) $p[$x]['points']++;
            $weakGames+=(int)in_array(1,[...$a,...$b]);
            $weak+=(int)in_array(1,$winner);
        }
    }
    $q=Rotation::quality($p,$h);
    $s=$q['summary'];
    $spread=function($key) use($q) {
        $ratings=array_column($q['players'],$key);
        return max($ratings)-min($ratings);
    };
    if ($streaks || ($mode!=='random' && $s['identical'])) throw new LogicException('Invalid draw');
    $quartets=[];
    foreach ($h as $round) foreach ($round['matches'] as [$a,$b]) {
        $ids=[...$a,...$b];
        sort($ids);
        $quartets[]=implode(',',$ids);
    }
    return [2*$s['partner_repeats']/$n,2*$s['opponent_repeats']/$n,$s['identical'],$s['min_byes'],
        $s['max_byes'],$streaks,$spread('partner_rating'),$spread('opponent_rating'),$s['gap'],
        100*$error/$games,$s['fallbacks'],$milliseconds,(int)($p[$n]['points']===max(array_column($p,'points'))),
        $weak/max(1,$weakGames),count($quartets)-count(array_unique($quartets))];
}

echo "mode,trials,failed,partner,opponent,identical,minBye,maxBye,streak,partnerRange,opponentRange,gap,deviationPP,fallbacks,ms,strongTop,weakWin,quartetRepeats\n";
foreach (['random','classic','balanced','swiss','whist'] as $mode) {
    $result=[];
    $fail=0;
    $fields=$mode==='whist' ? [8,13,16,17,24] : [8,13,14,15,16,17,18,19,23,24];
    foreach ($fields as $n) foreach (range(1,6) as $seed) foreach ([0,0.5,1] as $bye) {
        try {
            $result[]=rotationTrial($mode,$n,$seed%3 ? 7 : 5,$seed,$bye,$mode!=='whist' && $seed>=5);
        } catch (RuntimeException $error) {
            $fail++;
            fwrite(STDERR,"$mode n=$n seed=$seed bye=$bye ".$error->getMessage()."\n");
        }
    }
    $means=array_map(fn($i)=>round(array_sum(array_column($result,$i))/count($result),3),range(0,14));
    echo implode(',',[$mode,count($result),$fail,...$means])."\n";
}

