<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

/**
 * Stateless tournament phases. Only the scoring adapter needs participant records.
 * Groups and decisions use unit IDs, never database IDs as sporting tiebreakers.
 */
final class PhaseEngine
{
    private static function ensure(bool $valid): void
    {
        if (!$valid) throw new \InvalidArgumentException('COM_MATEMATE_PHASE_INVALID');
    }

    /** The input is already in tournament seed order. Manual group indices start at zero. */
    public static function assign(array $ids,int $count,string $method,array $manual=[]): array
    {
        self::ensure($count>0 && 2*$count<=count($ids) && in_array($method,['rating','random','snake','manual'],true));
        $ids=array_values(array_map('intval',$ids));
        self::ensure(min($ids)>0 && count(array_unique($ids))===count($ids));
        if ($method==='random') shuffle($ids);
        if ($method==='manual') self::ensure(count($manual)===count($ids));
        $groups=array_fill(0,$count,[]);
        foreach ($ids as $i=>$id) {
            $index=$i%$count;
            if ($method==='snake' && intdiv($i,$count)%2) $index=$count-1-$index;
            if ($method==='manual') {
                $index=filter_var($manual[$id]??null,FILTER_VALIDATE_INT);
                self::ensure($index!==false && isset($groups[$index]));
            }
            $groups[$index][]=$id;
        }
        self::ensure(min(array_map('count',$groups))>=2);
        return $groups;
    }

    /** References only. All counted encounters replace the return pairing in the final pool. */
    public static function carry(array $ids,array $prelimGames,string $mode): array
    {
        if ($mode==='none') return [];
        self::ensure(in_array($mode,['first','all'],true));
        $members=array_fill_keys($ids,true);
        $seen=$out=[];
        foreach ($prelimGames as $game) {
            if ($game->result===null || !isset($members[$game->white_id],$members[$game->black_id])) continue;
            $key=PairingEngine::pairKey($game->white_id,$game->black_id);
            if ($mode==='first' && isset($seen[$key])) continue;
            $seen[$key]=true;
            $out[]=$game;
        }
        return $out;
    }

    private static function scores(array $ids,array $participants,array $games,array $byes): array
    {
        $members=array_intersect_key($participants,array_fill_keys($ids,true));
        self::ensure(count($members)===count($ids));
        foreach ($games as $g) self::ensure(isset($members[$g->white_id],$members[$g->black_id]));
        return SingleEngine::standings($members,$games,$byes);
    }

    /** Local games only. A Berger rest never scores a point. Empty carried rounds disappear. */
    public static function group(array $ids,array $participants,array $games,array $byes,string $system,
        int $swissRounds,array $criteria,array $carry=[]): array
    {
        self::ensure(in_array($system,['rr','double','swiss'],true) && $ids!==[]);
        $all=array_merge($carry,$games);
        $rows=Ranking::sort(self::scores($ids,$participants,$all,$byes),$criteria,$all,$system==='double'?2:1,$system!=='swiss');
        $open=in_array(null,array_column($games,'result'),true);
        $n=count($ids);
        $next=null;
        $blocked=false;
        if ($n===1) {
            $rounds=0;
            $complete=true;
        } elseif ($system==='swiss') {
            self::ensure(!$carry && $swissRounds>0);
            $rounds=min($swissRounds,$n-1+$n%2);
            $played=intdiv(count($games),intdiv($n,2));
            $complete=!$open && $played>=$rounds;
            if (!$complete && !$open) {
                try {
                    $next=SingleEngine::draw($rows,$games,$byes,$played+1,'swiss');
                } catch (\RuntimeException) {
                    // The Swiss search may exhaust all legal pairings. Preserve
                    // finished boards and other pools, without declaring qualifiers.
                    $blocked=true;
                }
            }
        } else {
            $skip=[];
            foreach ($carry as $g) $skip[PairingEngine::pairKey($g->white_id,$g->black_id)]=true;
            $rounds=$expected=0;
            foreach (BergerSchedule::rounds($ids,$system==='double') as $boards) {
                $pairs=[];
                foreach ($boards as [$w,$b]) {
                    if ($w && $b && !isset($skip[PairingEngine::pairKey($w,$b)])) $pairs[]=[$w,$b];
                }
                if (!$pairs) continue;
                if (!$open && $expected===count($games)) $next=['pairs'=>$pairs,'bye'=>0];
                ++$rounds;
                $expected+=count($pairs);
            }
            $complete=!$open && $expected===count($games);
            self::ensure($open || $complete || $next!==null);
        }
        return compact('rows','rounds','complete','next','blocked');
    }

    /** Every tied entrant plays every other before a knockout for any residual ties.
     * A three-way tie must not award second place just for drawing the opening bye. */
    public static function playoff(array $ids,array $games): array
    {
        $rows=array_map(static fn($id)=>(object)['rank'=>1,'team_id'=>$id],$ids);
        $results=[];
        foreach ($games as $game) {
            if ($game->result===null) return ['pair'=>null];
            [$w,$b]=SingleEngine::scores($game->result);
            $results[]=[(int)$game->white_id,(int)$game->black_id,$w===$b?'draw':($w>$b?'a':'b')];
        }
        return Qualification::playoff($rows,['count'=>count($ids),'tie'=>'play_rr','seed'=>'rank',
            'play_games'=>1,'extra'=>0,'finish'=>'sudden','results'=>$results]);
    }

    private static function unit(object $row): int
    {
        return (int)($row->team_id??$row->player->player_id);
    }

    /**
     * Resolve only ties that affect membership or seeding. An explicit decision must
     * permute the exact tied population, so an outdated decision cannot admit a newcomer.
     */
    public static function transition(array $tables,int|array $quota,string $mode,array $decisions=[]): array
    {
        self::ensure($tables!==[] && in_array($mode,['final','placement','split','ko'],true));
        $ties=$groups=$source=$top=$rest=$pools=[];
        foreach ($tables as $group=>$rows) {
            $limit=is_array($quota)?($quota[$group]??0):$quota;
            self::ensure($limit>=1 && $limit<=count($rows));
            $ranks=[];
            foreach ($rows as $row) {
                $id=self::unit($row);
                self::ensure($id>0 && !isset($source[$id]));
                $source[$id]=$group;
                $ranks[$row->rank][]=$id;
            }
            foreach ($ranks as $rank=>$ids) {
                if (count($ids)>1 && ($mode==='placement' || ($rank<=$limit && ($mode==='ko' || $rank+count($ids)>$limit+1)))) {
                    $order=$decisions[$group][$rank]??null;
                    if (!$order) {
                        $ties[]=compact('group','rank','ids');
                        continue;
                    }
                    self::ensure(is_array($order) && count($order)===count($ids) && !array_diff($ids,$order));
                    $ids=array_values(array_map('intval',$order));
                }
                foreach ($ids as $offset=>$id) {
                    $place=$rank+$offset;
                    $pools[$place][]=$id;
                    if ($place<=$limit) $top[$place][]=$id;
                    else $rest[]=$id;
                }
            }
        }
        $qualified=[];
        if (!$ties) {
            ksort($top);
            ksort($pools);
            $qualified=array_merge(...array_values($top));
            $groups=match ($mode) {
                'ko'=>[self::cross($qualified,$source)],
                'placement'=>array_values($pools),
                'split'=>$rest?[$qualified,$rest]:[$qualified],
                default=>[$qualified],
            };
        }
        return compact('ties','groups','qualified');
    }

    /** In a reflected bracket seed i faces size+1-i. Preserve the bye recipients
     * and high seeds. Swap lower seeds only when this removes a same-pool duel. */
    private static function cross(array $seeds,array $source): array
    {
        self::ensure(count($seeds)>=2);
        $size=count(Knockout::slots($seeds));
        $first=$size-count($seeds);
        $half=intdiv($size,2);
        for ($i=$first;$i<$half;++$i) {
            $a=$size-1-$i;
            if ($source[$seeds[$i]]!==$source[$seeds[$a]]) continue;
            for ($j=$first;$j<$half;++$j) {
                $b=$size-1-$j;
                if ($source[$seeds[$i]]===$source[$seeds[$b]] || $source[$seeds[$j]]===$source[$seeds[$a]]) continue;
                [$seeds[$a],$seeds[$b]]=[$seeds[$b],$seeds[$a]];
                break;
            }
        }
        return $seeds;
    }

    /** Replay the fixed bracket. A drawn pairing is replayed with reversed colours.
     * Reject stale games outside the reconstructed bracket, including played descendants. */
    public static function knockout(array $ids,array $participants,array $games,bool $bronze): array
    {
        self::ensure(count($ids)>=2);
        $stats=self::scores($ids,$participants,$games,[]);
        $slots=Knockout::slots($ids);
        $rounds=(int)log(count($slots),2);
        $history=$losses=$placements=$third=[];
        foreach ($games as $g) $history[PairingEngine::pairKey($g->white_id,$g->black_id)][]=$g;
        $next=null;
        $complete=false;
        for ($round=1;$round<=$rounds;++$round) {
            $draw=Knockout::draw($slots);
            $byes=$draw['byes'];
            $boards=$draw['pairs'];
            if (count($third)===2) $boards[]=$third;
            $pairs=$places=$winners=$third=[];
            $open=false;
            foreach ($boards as $index=>[$a,$b]) {
                $place=$index<count($draw['pairs'])?1:3;
                $key=PairingEngine::pairKey($a,$b);
                $duel=$history[$key]??[];
                unset($history[$key]);
                if (!$duel) {
                    $pairs[]=[$a,$b];
                    $places[]=$place;
                    continue;
                }
                $byes=[];
                // Plain phase games lack the per-stage snapshots of a standalone
                // bracket. Each replay is an independent sudden-death stage.
                foreach ($duel as $i=>$board) {
                    if ($i && empty($board->ko_meta)) {
                        $duel[$i]=clone $board;
                        $duel[$i]->ko_meta='{"game":1,"games":1,"mode":"sudden"}';
                    }
                }
                $state=KnockoutDuel::state($duel);
                self::ensure(!$state['obsolete']);
                if ($state['open']) {
                    $open=true;
                    continue;
                }
                $winner=$state['winner'];
                if (!$winner) {
                    $last=end($duel);
                    $pairs[]=[(int)$last->black_id,(int)$last->white_id];
                    $places[]=$place;
                    continue;
                }
                $loser=$winner===$a?$b:$a;
                if ($place===3) {
                    $placements=[3=>[$winner],4=>[$loser]];
                } else {
                    $winners[]=$winner;
                    $losses[$loser]=$round;
                    if ($bronze && count($slots)===4) $third[]=$loser;
                }
            }
            if ($open) break;
            if ($pairs) {
                $next=compact('pairs','places','byes')+['bye'=>0];
                break;
            }
            $slots=Knockout::advance($slots,$winners,$ids,false);
            $complete=count($slots)===1;
        }
        self::ensure(!$history);
        $rows=Knockout::rank($stats,$losses,$placements);
        return compact('rows','rounds','complete','next');
    }

    /** Each final pool occupies a contiguous rank interval. Remaining entrants share
     * places by preliminary rank, never by comparing points from different pools. */
    public static function overall(array $tables,array $finalTables): array
    {
        $out=$seen=$eliminated=[];
        foreach ($finalTables as $rows) {
            $offset=count($out);
            foreach ($rows as $row) {
                $id=self::unit($row);
                self::ensure(!isset($seen[$id]));
                $seen[$id]=true;
                $copy=clone $row;
                $copy->rank+=$offset;
                if (isset($copy->rank_end)) $copy->rank_end+=$offset;
                $out[]=$copy;
            }
        }
        foreach ($tables as $rows) {
            // After a playoff for the last qualifying place the remaining members
            // of the tied cohort occupy the first non-qualifying place together.
            $cut=count(array_filter($rows,static fn($row)=>isset($seen[self::unit($row)])));
            foreach ($rows as $row) {
                if (!isset($seen[self::unit($row)])) $eliminated[max($row->rank,$cut+1)][]=$row;
            }
        }
        ksort($eliminated);
        foreach ($eliminated as $cohort) {
            $rank=count($out)+1;
            foreach ($cohort as $row) {
                $copy=clone $row;
                $copy->rank=$rank;
                $copy->rank_end=$rank+count($cohort)-1;
                $out[]=$copy;
            }
        }
        return $out;
    }
}
