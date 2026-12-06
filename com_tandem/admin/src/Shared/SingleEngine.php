<?php
namespace Tandem\Component\Tandem\Administrator\Shared;

/** Club-level individual results and standings. No external rating writes. */
final class SingleEngine
{
    public const RESULTS = ['white'=>'1:0', 'draw'=>'½:½', 'black'=>'0:1', 'white_forfeit'=>'+:−', 'black_forfeit'=>'−:+', 'double_forfeit'=>'−:−'];
    public const DISCIPLINES = ['classic'=>'Klassisches Schach', 'rapid'=>'Rapid / Schnellschach', 'blitz'=>'Blitzschach', '960'=>'Chess960'];

    public static function scores(string $result): array
    {
        return match ($result) {
            'white','white_forfeit' => [1.0,0.0],
            'black','black_forfeit' => [0.0,1.0],
            'draw' => [0.5,0.5],
            'double_forfeit' => [0.0,0.0],
            default => throw new \InvalidArgumentException('Ungültiges Partieergebnis.'),
        };
    }

    public static function standings(array $participants, array $games, array $byes): array
    {
        $stats=[];
        foreach ($participants as $p) {
            $id=(int)$p->player_id;
            $stats[$id]=(object)['player'=>$p,'points'=>(float)($byes[$id]??0),'buchholz'=>0.0,'sb'=>0.0,'played'=>0,'wins'=>0,'rating'=>(float)$p->entry_dwz];
        }
        foreach ($games as $g) {
            if ($g->result===null) continue;
            $w=(int)$g->white_id; $b=(int)$g->black_id;
            [$a,$z]=self::scores($g->result);
            $stats[$w]->points+=$a; $stats[$b]->points+=$z;
            if (in_array($g->result,['white','draw','black'],true)) {
                $stats[$w]->played++; $stats[$b]->played++;
                $stats[$w]->wins+=(int)($a===1.0); $stats[$b]->wins+=(int)($z===1.0);
            }
        }
        // Interim club convention: no direct BH/SB contribution from unplayed games.
        foreach ($games as $g) {
            if (!in_array($g->result,['white','draw','black'],true)) continue;
            $w=(int)$g->white_id; $b=(int)$g->black_id; [$a,$z]=self::scores($g->result);
            $stats[$w]->buchholz+=$stats[$b]->points; $stats[$b]->buchholz+=$stats[$w]->points;
            $stats[$w]->sb+=$a*$stats[$b]->points; $stats[$b]->sb+=$z*$stats[$w]->points;
        }
        $list=array_values($stats);
        usort($list,static fn($a,$b)=>($b->points<=>$a->points)?:($b->buchholz<=>$a->buchholz)?:($b->sb<=>$a->sb)?:((int)$a->player->player_id<=>(int)$b->player->player_id));
        $prev=null; $rank=0;
        foreach ($list as $i=>$row) {
            $key=[$row->points,$row->buchholz,$row->sb];
            if ($key!==$prev) $rank=$i+1;
            $row->rank=$rank; $prev=$key;
        }
        return $list;
    }

    /** Prefer equal color counts, then avoid same last color. Not a certified Dutch algorithm. */
    public static function colors(int $a,int $b,array $games,int $roundNo): array
    {
        $balance=[$a=>0,$b=>0]; $last=[$a=>0,$b=>0];
        foreach ($games as $g) {
            if (!in_array($g->result,['white','draw','black'],true)) continue;
            foreach ([(int)$g->white_id=>1,(int)$g->black_id=>-1] as $id=>$color) {
                if (isset($balance[$id])) { $balance[$id]+=$color; $last[$id]=$color; }
            }
        }
        $cost=fn($w,$s)=>abs($balance[$w]+1)*4+abs($balance[$s]-1)*4+(int)($last[$w]===1)+(int)($last[$s]===-1);
        $x=$cost($a,$b);$y=$cost($b,$a);
        return $x<$y||($x===$y&&$roundNo%2===1)?[$a,$b]:[$b,$a];
    }
}
