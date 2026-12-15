<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

/** Player IDs, not registration numbers. Zero denotes a vacant slot, never a game. */
final class Knockout
{
    public static function roundKey(int $round,int $total,int $players): string
    {
        if ($round<1 || $round>$total || $total>31) throw new \InvalidArgumentException('Invalid bracket depth');
        if ($round===1 && $players>1 && $players<(1<<$total)) return 'PRELIMINARY';
        return (string)(1<<($total-$round+1));
    }

    public static function roundName(int $round,int $total,int $players=0): string
    {
        $key=self::roundKey($round,$total,$players);
        $large=(int)$key>256;
        $label=\Joomla\CMS\Language\Text::_('COM_MATEMATE_KO_STAGE_'.($large?'LARGE':$key));
        return $large?sprintf($label,(int)$key):$label;
    }

    /** Active players share first. Each loss cohort starts after all later survivors.
     * Placement matches precede an optional initial seed tiebreak. */
    public static function rank(array $rows,array $eliminated,array $placements=[],array $plan=[]): array
    {
        $priority=($plan['cohort']??'shared')==='seed'?array_flip($plan['seeds']):[];
        $sub=[];
        foreach ($placements as $place=>$ids) foreach ($ids as $id) $sub[$id]=(int)$place;
        foreach ($rows as $row) {
            $id=(int)($row->team_id??$row->player->player_id);
            $row->ko_progress=$eliminated[$id]??PHP_INT_MAX;
        }
        $key=static fn($r)=>[-$r->ko_progress,$sub[(int)($r->team_id??$r->player->player_id)]??0,
            $priority[(int)($r->team_id??$r->player->player_id)]??0];
        usort($rows,static fn($a,$b)=>($key($a)<=>$key($b))?:((int)($a->team_id??$a->player->player_id)<=>(int)($b->team_id??$b->player->player_id)));
        for ($i=0,$n=count($rows);$i<$n;$i=$end) {
            $end=$i+1;
            while ($end<$n && $key($rows[$i])===$key($rows[$end])) ++$end;
            for ($j=$i;$j<$end;++$j) {
                $rows[$j]->rank=$i+1;
                $rows[$j]->rank_end=$end;
            }
        }
        return $rows;
    }

    /** Stable order for editable defaults only. No drawing of lots while rendering a form. */
    public static function manualDefaults(array $players, string $field): array
    {
        usort($players, self::compareRating($field));
        return array_map('intval',array_column($players,'player_id'));
    }

    private static function compareRating(string $field): \Closure
    {
        return static fn($a,$b) => (float)($b->$field ?? 0) <=> (float)($a->$field ?? 0);
    }

    /** Shuffle before stable sorting so ties are resolved by lot, including the unrated tail. */
    public static function seeds(array $players, string $field, string $method, array $manual=[], ?\Random\Randomizer $rng=null): array
    {
        if (count($players)<2) throw new \InvalidArgumentException('Mindestens zwei Spieler erforderlich.');
        if ($method==='rating' || $method==='random') {
            $players=($rng ?? new \Random\Randomizer())->shuffleArray($players);
            if ($method==='rating') usort($players, self::compareRating($field));
            return array_map('intval',array_column($players,'player_id'));
        }
        $ids=array_map('intval',array_column($players,'player_id'));
        if ($method!=='manual' || count($manual)!==count($ids)) {
            throw new \InvalidArgumentException('Ungültige K.-o.-Setzung.');
        }
        $order=[];
        foreach ($ids as $id) {
            $number=$manual[$id]??null;
            if (!is_scalar($number) || !ctype_digit((string)$number) || $number<1
                || $number>count($ids) || isset($order[(int)$number])) {
                throw new \InvalidArgumentException('Jede Setznummer genau einmal vergeben.');
            }
            $order[(int)$number]=$id;
        }
        ksort($order,SORT_NUMERIC);
        return array_values($order);
    }

    /** Reflect each half-sized bracket around N+1, keeping its winners in the same lanes. */
    public static function slots(array $seeds): array
    {
        $positions=[1];
        while (count($positions)<count($seeds)) {
            $sum=2*count($positions)+1;
            $next=[];
            foreach ($positions as $rank) {
                $next[]=$rank;
                $next[]=$sum-$rank;
            }
            $positions=$next;
        }
        return array_map(static fn($rank)=>$seeds[$rank-1]??0,$positions);
    }

    public static function draw(array $slots): array
    {
        $pairs=$byes=[];
        foreach (array_chunk($slots,2) as [$left,$right]) {
            if ($left && $right) $pairs[]=[$left,$right];
            elseif ($left || $right) $byes[]=$left?:$right;
        }
        return compact('pairs','byes');
    }

    /** Winners are in original board order, skipping byes. Reseeding retains initial priority. */
    public static function advance(array $slots,array $winners,array $seeds,bool $reseed): array
    {
        $next=[]; $played=0;
        foreach (array_chunk($slots,2) as [$left,$right]) {
            $next[]=$left && $right ? ($winners[$played++]??0) : ($left?:$right);
        }
        if ($reseed) {
            $remaining=array_fill_keys(array_filter($next),true);
            $ranked=array_values(array_filter($seeds,static fn($id)=>isset($remaining[$id])));
            return self::slots(array_pad($ranked,count($next),0));
        }
        return $next;
    }

    /** Map the previous explicit board form to equivalent seeds, preserving board colors. */
    private static function explicitOrder(array $players,array $pairs,int $bye): array
    {
        $ids=array_map('intval',array_column($players,'player_id'));
        $template=self::draw(self::slots(range(1,count($ids))));
        if (count($pairs)!==count($template['pairs']) || count($template['byes'])!==(int)($bye!==0)) {
            throw new \InvalidArgumentException('K.-o.-Setznummern vollständig angeben.');
        }
        $order=$bye ? [1=>$bye] : [];
        foreach (array_values($pairs) as $board=>$pair) {
            if (!is_array($pair) || count($pair)!==2 || !isset($pair[0],$pair[1])) {
                throw new \InvalidArgumentException('Ungültiges Brett.');
            }
            [$white,$black]=$template['pairs'][$board];
            $order[$white]=(int)$pair[0];
            $order[$black]=(int)$pair[1];
        }
        if (array_diff($ids,$order)) throw new \InvalidArgumentException('Alle Personen genau einmal setzen.');
        ksort($order,SORT_NUMERIC);
        return array_values($order);
    }

    /** Only the first draw chooses a seeding method. No new draw of ranks on reload. */
    public static function plan(array $players,string $field,string $mode,array $options,int $bye): array
    {
        $method=$mode==='manual' ? ($options['seeding']??'manual') : ($mode==='random'?'random':'rating');
        if ($mode==='manual' && !array_key_exists('seeding',$options)) {
            $seeds=self::explicitOrder($players,$options,$bye);
            return ['method'=>'manual','seeds'=>$seeds,'reseed'=>false];
        }
        if (!is_string($method) || $bye || !is_array($options['seeds']??[])) throw new \InvalidArgumentException('Ungültige Setzung.');
        $seeds=self::seeds($players,$field,$method,$options['seeds']??[]);
        return ['method'=>$method,'seeds'=>$seeds,'reseed'=>in_array($options['reseed']??0,[1,'1'],true)];
    }

    /** A lane corresponds to a match (including replay games) or a free pass.
     * Each frame contains all slots before play and advances in bracket order.
     */
    public static function frames(array $plan,array $games,int $legs): array
    {
        $seeds=$plan['seeds'];
        $slots=self::slots($seeds);
        $frames=$byRound=[];
        foreach ($games as $game) if (KnockoutDuel::meta($game)['place']===1) $byRound[(int)$game->round_no][]=$game;
        while (count($slots)>1) {
            $round=count($frames)+1;
            $groups=SingleEngine::knockoutGroups($byRound[$round]??[]);
            $winners=[];
            foreach ($groups as $group) {
                $winner=SingleEngine::knockoutState($group,$legs)['winners'][0]??0;
                $winners[]=$winner;
            }
            $frames[]=['slots'=>$slots,'groups'=>$groups,'winners'=>$winners];
            $slots=self::advance($slots,$winners,$seeds,$plan['reseed']);
        }
        return $frames;
    }
}
