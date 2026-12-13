<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

/** Club-level individual results and standings. No external rating writes. */
final class SingleEngine
{
    public const RESULTS = ['white'=>'1:0', 'draw'=>'½:½', 'black'=>'0:1', 'white_forfeit'=>'+:−', 'black_forfeit'=>'−:+', 'double_forfeit'=>'−:−'];
    public const DISCIPLINES = ['classic'=>'Klassisches Schach', 'opening'=>'Vorgabeturnier', 'rapid'=>'Rapid / Schnellschach', 'blitz'=>'Blitzschach', '960'=>'Chess960'];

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
            $stats[$id]=(object)['player'=>$p,'points'=>(float)($byes[$id]??0)+(float)array_sum(array_column(json_decode((string)($p->point_adjustments??''),true)?:[],'points')),'buchholz'=>0.0,'sb'=>0.0,'played'=>0,'wins'=>0,'rating'=>(float)$p->entry_dwz];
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

    public static function knockoutGroups(array $games): array
    {
        $groups=[];foreach($games as $g)$groups[PairingEngine::pairKey((int)$g->white_id,(int)$g->black_id)][]=$g;
        return array_values($groups);
    }

    /** Regulation games are summed; further games are individual sudden-death tiebreaks. */
    public static function knockoutState(array $games,int $legs): array
    {
        $out=['winners'=>[],'slots'=>[],'replays'=>[],'open'=>false,'obsolete'=>[]];
        foreach(self::knockoutGroups($games) as $group){
            $a=(int)$group[0]->white_id;$b=(int)$group[0]->black_id;$score=[$a=>0.0,$b=>0.0];$winner=0;$decided=false;
            if(count($group)<$legs)throw new \RuntimeException('Unvollständige KO-Begegnung.');
            foreach(array_slice($group,0,$legs) as $g){if($g->result===null){$out['open']=true;continue 2;}[$w,$s]=self::scores($g->result);$score[(int)$g->white_id]+=$w;$score[(int)$g->black_id]+=$s;}
            if($score[$a]!==$score[$b]){$winner=$score[$a]>$score[$b]?$a:$b;$decided=true;}
            elseif($score[$a]===0.0)$decided=true;
            foreach(array_slice($group,$legs) as $g){
                if($decided){if($g->result===null)$out['obsolete'][]=(int)$g->id;continue;}
                if($g->result===null){$out['open']=true;continue 2;}
                [$w,$s]=self::scores($g->result);
                if($g->result!=='draw'){$winner=$w>$s?(int)$g->white_id:($s>$w?(int)$g->black_id:0);$decided=true;}
            }
            if($winner){$out['winners'][]=$winner;$out['slots']['game:'.(int)$group[0]->id]=$winner;}
            if(!$decided){$last=end($group);$out['replays'][]=[(int)$last->black_id,(int)$last->white_id];}
        }
        return $out;
    }

    /** Berger-style schedule. A zero slot is a rest, never a point. */
    public static function remainingRoundRobin(array $ids,array $games,bool $double): array
    {
        $ids=array_values(array_unique(array_map('intval',$ids)));sort($ids,SORT_NUMERIC);
        if(count($ids)<2)return [];
        if(count($ids)%2)$ids[]=0;
        $history=[];
        foreach($games as $g){$w=(int)$g->white_id;$b=(int)$g->black_id;$history[$double?$w.':'.$b:PairingEngine::pairKey($w,$b)]=true;}
        $first=[];
        foreach(PairingEngine::roundRobin($ids) as $r=>$pairs){
            $round=[];
            foreach($pairs as $i=>[$w,$b]){if(!$w||!$b)continue;if($i===0&&$r%2)[$w,$b]=[$b,$w];$round[]=[$w,$b];}
            $first[]=$round;
        }
        $schedule=$first;
        if($double)foreach($first as $round)$schedule[]=array_map(static fn($p)=>array_reverse($p),$round);
        $remaining=[];
        foreach($schedule as $round){
            $open=array_values(array_filter($round,static fn($p)=>!isset($history[$double?$p[0].':'.$p[1]:PairingEngine::pairKey(...$p)])));
            if($open)$remaining[]=$open;
        }
        return $remaining;
    }

    /** Club Swiss draw with bounded search, score-group preferences and color costs.
     * Random mode ignores score/rating for opponents, but keeps bye fairness and no repeats.
     * Manual mode preserves explicit colors and board order; every active player appears exactly once.
     */
    public static function draw(array $rows,array $games,array $byes,int $roundNo,string $mode,array $manual=[],int $manualBye=0): array
    {
        if(!in_array($mode,['swiss','random','manual'],true)) throw new \InvalidArgumentException('Ungültiger Paarungsmodus.');
        $items=[];$history=[];$byeCounts=$byes;
        foreach($games as $g){
            $w=(int)$g->white_id;$b=(int)$g->black_id;
            $history[PairingEngine::pairKey($w,$b)]=true;
            if($g->result==='white_forfeit')$byeCounts[$w]=($byeCounts[$w]??0)+1;
            if($g->result==='black_forfeit')$byeCounts[$b]=($byeCounts[$b]??0)+1;
        }
        foreach($rows as $r){$p=$r->player;if(!(int)($p->tournament_active??1))continue;$id=(int)$p->player_id;$items[$id]=['id'=>$id,'points'=>$r->points,'rating'=>(int)$p->entry_dwz,'byes'=>$byeCounts[$id]??0];}
        if(count($items)<2)throw new \RuntimeException('Mindestens zwei aktive Teilnehmer werden benötigt.');
        $ids=array_keys($items);$odd=count($ids)%2===1;
        $min=min(array_column($items,'byes'));
        if($mode==='manual'){
            $used=[];$pairs=[];
            foreach($manual as $pair){
                if(!is_array($pair)||count($pair)!==2||!isset($pair[0],$pair[1]))throw new \InvalidArgumentException('Jedes Brett benötigt Weiß und Schwarz.');
                foreach($pair as $value)if(!is_scalar($value)||!ctype_digit((string)$value)||(int)$value<1)throw new \InvalidArgumentException('Ungültige Spielerauswahl.');
                [$w,$b]=array_map('intval',$pair);
                if($w===$b||!isset($items[$w],$items[$b])||isset($used[$w])||isset($used[$b]))throw new \RuntimeException('Jeder aktive Spieler darf nur einmal gepaart werden.');
                if(isset($history[PairingEngine::pairKey($w,$b)]))throw new \RuntimeException('Diese Gegner wurden bereits gepaart.');
                $used[$w]=$used[$b]=true;$pairs[]=[$w,$b];
            }
            if($odd){if(!isset($items[$manualBye])||isset($used[$manualBye])||$items[$manualBye]['byes']!==$min)throw new \RuntimeException('Ungültiges Freilos: ein noch nicht gepaarter Spieler mit möglichst wenigen Freilosen/kampflosen Siegen ist erforderlich.');$used[$manualBye]=true;}
            elseif($manualBye!==0)throw new \RuntimeException('Bei gerader Teilnehmerzahl ist kein Freilos erlaubt.');
            if(count($used)!==count($ids))throw new \RuntimeException('Die manuelle Paarung muss alle aktiven Spieler enthalten.');
            return ['pairs'=>$pairs,'bye'=>$odd?$manualBye:0];
        }
        if($mode==='random')shuffle($ids);
        else usort($ids,static fn($a,$b)=>($items[$b]['points']<=>$items[$a]['points'])?:($items[$b]['rating']<=>$items[$a]['rating'])?:($a<=>$b));
        $seed=array_flip($ids);$color=self::colorHistory($ids,$games);
        $byeCandidates=[0];
        if($odd){
            $byeCandidates=array_values(array_filter($ids,static fn($id)=>$items[$id]['byes']===$min));
            if($mode!=='random')usort($byeCandidates,static fn($a,$b)=>($items[$a]['points']<=>$items[$b]['points'])?:($items[$a]['rating']<=>$items[$b]['rating'])?:($seed[$b]<=>$seed[$a]));
        }
        // Try compatible colors first, then permit a club-mode exception if necessary.
        // Bound both passes independently so an impossible strict pass cannot consume the relaxed budget.
        foreach($mode==='swiss'?[true,false]:[false] as $strict){
            $nodes=0;
            foreach($byeCandidates as $bye){
                $remaining=array_values(array_filter($ids,static fn($id)=>$id!==$bye));
                $searchSeed=array_flip($remaining);
                $pairs=self::searchPairs($remaining,$items,$history,$color,$searchSeed,$mode,$roundNo,$nodes,$strict);
                if($pairs!==null){
                    if($roundNo===1){
                        // Initial colors alternate by board after a coin toss, not by player rating.
                        $start=random_int(0,1);
                        foreach($pairs as $i=>&$pair){usort($pair,static fn($a,$b)=>$searchSeed[$a]<=>$searchSeed[$b]);if(($start+$i)%2)$pair=array_reverse($pair);}unset($pair);
                    }
                    return ['pairs'=>$pairs,'bye'=>$bye];
                }
                if($nodes>=25000)break;
            }
        }
        throw new \RuntimeException('Keine vollständige Paarung ohne Wiederholungen und mit zulässigem Freilos gefunden (begrenzte Suche). Bitte Teilnehmer oder Rundenzahl prüfen.');
    }

    private static function colorHistory(array $ids,array $games): array
    {
        $out=array_fill_keys($ids,[]);
        foreach($games as $g){if(!in_array($g->result,['white','draw','black'],true))continue;
            foreach([(int)$g->white_id=>1,(int)$g->black_id=>-1] as $id=>$color)if(isset($out[$id]))$out[$id][]=$color;
        }return $out;
    }
    private static function colorCost(array $history,int $next): int
    {
        $balance=array_sum($history)+$next;$last=array_slice($history,-2);
        return (abs($balance)>2?100:0)+(count($last)===2&&$last[0]===$next&&$last[1]===$next?100:0)+4*abs($balance)+(end($history)===$next?1:0);
    }
    private static function orientation(int $a,int $b,array $color,int $roundNo): array
    {
        $x=self::colorCost($color[$a],1)+self::colorCost($color[$b],-1);$y=self::colorCost($color[$b],1)+self::colorCost($color[$a],-1);
        return [$x<$y||($x===$y&&$roundNo%2===1)?[$a,$b]:[$b,$a],min($x,$y)];
    }
    private static function searchPairs(array $ids,array $items,array $history,array $color,array $seed,string $mode,int $roundNo,int &$nodes,bool $strict): ?array
    {
        if(!$ids)return [];
        if(++$nodes>25000)return null;
        // Most constrained player first, then original seed order. This avoids common dead ends.
        $pick=$ids[0];$fewest=PHP_INT_MAX;
        foreach($ids as $a){$n=0;foreach($ids as $b)if($a!==$b&&!isset($history[PairingEngine::pairKey($a,$b)])&&(!$strict||self::orientation($a,$b,$color,$roundNo)[1]<100))$n++;if($n<$fewest){$pick=$a;$fewest=$n;}}
        if(!$fewest)return null;
        $others=array_values(array_filter($ids,static fn($id)=>$id!==$pick));$candidates=[];
        foreach($others as $b){if(isset($history[PairingEngine::pairKey($pick,$b)]))continue;
            [$pair,$cost]=self::orientation($pick,$b,$color,$roundNo);
            if($strict&&$cost>=100)continue;
            // Approximate Dutch preferences: score proximity, color constraints, then top/bottom half.
            $group=array_values(array_filter(array_keys($seed),static fn($id)=>$items[$id]['points']===$items[$pick]['points']));
            $pos=array_flip($group);$half=max(1,intdiv(count($group),2));
            $distance=isset($pos[$b])?abs(abs($pos[$pick]-$pos[$b])-$half):abs($seed[$pick]-$seed[$b]);
            $candidates[]=['id'=>$b,'pair'=>$pair,'key'=>$mode==='random'?[$seed[$b]]:[abs($items[$pick]['points']-$items[$b]['points']),$cost,$distance,$seed[$b]]];
        }
        usort($candidates,static fn($a,$b)=>$a['key']<=>$b['key']);
        foreach($candidates as $c){$rest=self::searchPairs(array_values(array_filter($others,static fn($id)=>$id!==$c['id'])),$items,$history,$color,$seed,$mode,$roundNo,$nodes,$strict);if($rest!==null){array_unshift($rest,$c['pair']);return $rest;}if($nodes>=25000)break;}
        return null;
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
