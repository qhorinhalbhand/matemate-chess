<?php
declare(strict_types=1);

namespace MateMate\Component\MateMate\Administrator\Shared;

use RuntimeException;

/** Stateless public API. A draw owns its history indexes and bounded search. */
final class Rotation
{
    private array $partners = [], $opponents = [], $meetings = [], $byes = [], $last = [];
    private array $partnerSum = [], $opponentSum = [], $games = [], $repeatLoad = [];
    private array $quartets = [];
    private int $backtracks = 0;
    private float $mean;

    private function __construct(
        private string $mode, private array $players, array $history,
        private int $round, private int $budget, private array $parameters = []
    ) {
        $this->mean = array_sum(array_column($players, 'rating')) / max(1, count($players));
        foreach ($history as $row) {
            $this->last = [];
            foreach ($row['byes'] as $x) {
                $this->byes[$x] = ($this->byes[$x] ?? 0) + 1;
            }
            foreach ($row['matches'] as [$a, $b]) {
                $set=self::quartet($a,$b);
                $this->quartets[$set]=($this->quartets[$set]??0)+1;
                $sig = self::signature($a, $b);
                $this->meetings[$sig] = ($this->meetings[$sig] ?? 0) + 1;
                foreach ([[$a,$b], [$b,$a]] as [[$x,$y],$other]) {
                    foreach ([[$x,$y],[$y,$x]] as [$i,$j]) {
                        $this->last[$i] = $j;
                        $times = $this->partners[$i][$j] = ($this->partners[$i][$j] ?? 0) + 1;
                        $this->games[$i] = ($this->games[$i] ?? 0) + 1;
                        $this->repeatLoad[$i] = ($this->repeatLoad[$i] ?? 0) + (int) ($times > 1);
                        $this->partnerSum[$i] = ($this->partnerSum[$i] ?? 0) + ($players[$j]['rating'] ?? $this->mean);
                        foreach ($other as $k) {
                            $this->opponents[$i][$k] = ($this->opponents[$i][$k] ?? 0) + 1;
                            $this->opponentSum[$i] = ($this->opponentSum[$i] ?? 0) + ($players[$k]['rating'] ?? $this->mean);
                        }
                    }
                }
            }
        }
    }

    private static function quartet(array $a,array $b): string
    {
        $ids=[...$a,...$b];
        sort($ids);
        return implode(',',$ids);
    }

    private static function signature(array $a, array $b): string
    {
        sort($a);
        sort($b);
        return implode(',', $a < $b ? [...$a,...$b] : [...$b,...$a]);
    }

    public static function limit(int $n): int
    {
        // Three partitions of every four-set, divided by tables per round.
        return $n < 4 ? 0 : (int) floor($n*($n-1)*($n-2)*($n-3)/(8*intdiv($n,4)));
    }

    public static function draw(string $mode, array $players, array $history, int $round, array $options = []): array
    {
        $ids = array_keys($players);
        $n = count($ids);
        if ($n < 4 || $round < 1 || !in_array($mode, ['random','classic','balanced','swiss','whist'], true)) {
            throw new RuntimeException('Ungültiger Modus, Runde oder weniger als vier Spieler.');
        }
        $seed = $options['seed'] ?? random_int(1, 2147483647);
        if ($mode !== 'whist' || (isset($options['seed']) && empty($options['manual']))) {
            // Stable seeded permutation without changing global RNG state.
            $keys = [];
            foreach ($ids as $id) {
                $keys[$id] = hash('sha256', $seed . '/' . $id);
            }
            asort($keys);
            $ids = array_keys($keys);
        }
        if ($mode === 'whist') {
            return self::whist($ids, $round, (int) ($options['rounds'] ?? self::whistRounds($n)), $seed);
        }
        $engine = new self($mode, $players, $history, $round, $options['budget'] ?? 200000, $options['parameters'] ?? []);
        if ($mode !== 'random' && $n === 4 && count($engine->meetings) >= 3) {
            // With a fixed quartet, three signatures exhaust all team partitions.
            foreach (array_slice($ids, 1) as $partner) {
                $team = [$ids[0], $partner];
                if (!isset($engine->meetings[self::signature($team, array_values(array_diff($ids, $team)))])) {
                    break;
                }
                if ($partner === end($ids)) {
                    throw new RuntimeException('Keine gültige Begegnung mehr für diese Vierergruppe.');
                }
            }
        }
        $previous = $history ? end($history)['byes'] : [];
        $result = $engine->search($ids, $previous, !empty($options['allow_repeats']));
        $result['log']['seed'] = $seed;
        return $result;
    }

    private function tick(): void
    {
        if (--$this->budget < 0) {
            throw new RuntimeException('Suchgrenze erreicht. Die Unmöglichkeit einer Paarung ist nicht bewiesen.');
        }
    }

    private function choices(array $eligible, int $need, array $chosen = []): \Generator
    {
        if (!$need) {
            yield $chosen;
        } else {
            while (count($eligible) >= $need) {
                $x = array_shift($eligible);
                yield from $this->choices($eligible, $need-1, [...$chosen,$x]);
            }
        }
    }

    private function search(array $ids, array $previous, bool $allow): array
    {
        $need = count($ids) % 4;
        $eligible = array_values(array_diff($ids, $previous));
        if (count($eligible) < $need) {
            throw new RuntimeException('Keine gültige Auslosung ohne aufeinanderfolgende Freilose.');
        }
        $rank = fn($x) => -($this->players[$x]['rank'] ?? -$this->players[$x]['points']);
        usort($eligible, fn($x,$y) => [$this->byes[$x] ?? 0,$rank($x)] <=> [$this->byes[$y] ?? 0,$rank($y)]);
        // Most events need only the best count profile. Generate poorer profiles lazily.
        $profile = fn($set) => array_map(fn($x) => $this->byes[$x] ?? 0, array_reverse($set));
        $target = $profile(array_slice($eligible, 0, $need));
        do {
            $next = null;
            $automatic = $need && min($target) < ($this->byes[end($eligible)] ?? 0);
            $max = ($allow || $automatic) ? intdiv(count($ids), 2) : 0;
            for ($repeats = 0; $repeats <= $max; $repeats++) {
                foreach ($this->choices($eligible, $need) as $byes) {
                    $this->tick();
                    $key = $profile($byes);
                    if ($key !== $target) {
                        if ($key > $target && ($next === null || $key < $next)) {
                            $next = $key;
                        }
                        continue;
                    }
                    $active = array_values(array_diff($ids, $byes));
                    $matches = $this->mode === 'random'
                        ? array_chunk(array_chunk($active, 2), 2)
                        : $this->teams($active, [], $repeats);
                    if ($matches !== null) {
                        $extra = array_values(array_filter($byes, fn($x) => isset($this->byes[$x])));
                        $level = $repeats && !$automatic ? 5 : ($extra ? 4 : ($repeats ? 3 : ($this->backtracks ? 2 : 1)));
                        return compact('matches','byes') + ['log'=>[
                            'level'=>$level, 'repeats'=>$repeats, 'extra_byes'=>$extra,
                            'confirmed'=>$allow, 'alternatives'=>$this->backtracks,
                        ]];
                    }
                    $this->backtracks++;
                }
            }
            if (!$allow && !$automatic) {
                throw new RuntimeException('Keine gültige Paarung mit neuen Partnern. Partnerwiederholungen ausdrücklich bestätigen.');
            }
            $target = $next;
        } while ($target !== null);
        throw new RuntimeException('Keine gültige Paarung unter den zwingenden Regeln.');
    }

    private function teamCost(int $x, int $y): array
    {
        $count = $this->partners[$x][$y] ?? 0;
        $key = [$count, (int)(($this->last[$x] ?? null) === $y),
            $count ? ($this->repeatLoad[$x] + $this->repeatLoad[$y]) : 0];
        $a = $this->players[$x];
        $b = $this->players[$y];
        if ($this->mode === 'swiss') {
            if ($this->round > 1) {
                $key[] = $b['points'];
            }
            $key[] = $b['rating'];
        } elseif ($this->mode === 'balanced') {
            $cost = abs($a['rating'] + $b['rating'] - 2*$this->mean);
            foreach ([[$x,$b],[$y,$a]] as [$i,$partner]) {
                $cost += abs((($this->partnerSum[$i] ?? 0)+$partner['rating'])/(1+($this->games[$i] ?? 0)) - $this->mean);
            }
            $key[] = $cost;
        }
        return $key;
    }

    private function teams(array $active, array $teams, int $left): ?array
    {
        $this->tick();
        if (!$active) {
            return $this->tables($teams);
        }
        if ($this->mode !== 'classic') {
            $strength = fn($i) => [
                $this->mode === 'swiss' && $this->round > 1 ? $this->players[$i]['points'] : 0,
                $this->players[$i]['rating'],
            ];
            usort($active, fn($i,$j) => $strength($j) <=> $strength($i));
        }
        $x = array_shift($active);
        $costs = [];
        foreach ($active as $y) {
            if ($left || !isset($this->partners[$x][$y])) {
                $costs[$y] = $this->teamCost($x, $y);
            }
        }
        asort($costs);
        foreach ($costs as $y=>$cost) {
            $result = $this->teams(array_diff($active, [$y]), [...$teams,[$x,$y]], $left-(int)($cost[0]>0));
            if ($result !== null) {
                return $result;
            }
            $this->backtracks++;
        }
        return null;
    }

    private function tableCost(array $a, array $b): array
    {
        $sum = fn($team,$field) => $this->players[$team[0]][$field] + $this->players[$team[1]][$field];
        $penalty = $drift = 0;
        foreach ($a as $x) {
            foreach ($b as $y) {
                $penalty += ($this->opponents[$x][$y] ?? 0) ** 2;
            }
        }
        $priorities=[$penalty,$this->quartets[self::quartet($a,$b)]??0];
        if ($this->mode === 'classic') return $priorities;
        if ($this->mode === 'swiss') return [...$priorities,abs($sum($a,'points')-$sum($b,'points'))];
        foreach ([[$a,$b],[$b,$a]] as [$side,$other]) {
            foreach ($side as $x) {
                $drift += abs((($this->opponentSum[$x] ?? 0)+$sum($other,'rating'))/(2+2*($this->games[$x] ?? 0))-$this->mean);
            }
        }
        $gap = abs($sum($a,'rating')-$sum($b,'rating'));
        if (isset($this->players[$a[0]]['mu'], $this->players[$a[0]]['sigma'])) {
            require_once __DIR__.'/OpenSkill.php';
            $states = fn($team) => [$this->players[$team[0]], $this->players[$team[1]]];
            $forecast = OpenSkill::rate($states($a), $states($b), true, $this->parameters);
            return [...$priorities,abs($forecast['probability']-0.5),$gap,$drift];
        }
        return [...$priorities,$gap,$drift];
    }

    private function tables(array $teams): ?array
    {
        $this->tick();
        if (!$teams) {
            return [];
        }
        $a = array_shift($teams);
        $costs = [];
        foreach ($teams as $i=>$b) {
            if (!isset($this->meetings[self::signature($a,$b)])) {
                $costs[$i] = $this->tableCost($a, $b);
            }
        }
        asort($costs);
        foreach ($costs as $i=>$_) {
            $rest = $teams;
            unset($rest[$i]);
            $result = $this->tables($rest);
            if ($result !== null) {
                return [[$a,$teams[$i]], ...$result];
            }
            $this->backtracks++;
        }
        return null;
    }

    // Adjacent entries are partners. For even orders, n-1 stays fixed.
    private const STARTERS = [
        4=>[0,1,2,3],
        8=>[3,7,1,0,4,6,2,5],
        9=>[1,2,3,6,4,8,5,7],
        12=>[3,1,5,6,10,2,0,7,11,8,9,4],
        16=>[12,14,3,2,9,1,8,11,7,13,4,0,5,10,15,6],
        20=>[10,2,15,6,8,11,9,14,16,4,7,19,3,5,13,17,18,12,0,1],
        21=>[14,5,10,9,19,8,6,20,3,11,13,17,2,4,1,16,7,12,15,18],
        24=>[3,8,22,1,16,13,17,21,11,4,14,23,15,2,10,9,5,19,7,18,6,0,20,12],
        28=>[9,25,22,12,17,23,24,11,0,7,5,2,10,14,18,26,16,27,6,15,3,1,20,21,19,4,8,13],
        32=>[0,28,7,23,17,8,5,26,27,3,13,2,20,6,19,15,30,25,10,11,22,4,31,29,12,18,16,14,24,1,9,21],
        33=>[26,12,27,7,6,13,9,10,21,4,11,15,1,19,3,24,18,20,29,32,31,8,14,23,2,30,22,28,16,5,25,17],
    ];

    // Product of two equal odd cyclic groups with an optional cyclic factor.
    // The last factor uses a quarter turn u satisfying u*u = -1 modulo m.
    private const PRODUCT = [45=>[3,5,2],49=>[7,1,0],81=>[9,1,0],117=>[3,13,5],121=>[11,1,0]];

    private static function translate(int $i,int $r,int $n): int
    {
        [$d,$m]=self::PRODUCT[$n];
        $q=$d*$d;
        return ($i%$d+$r%$d)%$d
            + $d*((intdiv($i,$d)+intdiv($r,$d))%$d)
            + $q*((intdiv($i,$q)+intdiv($r,$q))%$m);
    }

    private static function starter(int $n): array
    {
        if (isset(self::STARTERS[$n])) {
            return self::STARTERS[$n];
        }
        if (isset(self::PRODUCT[$n])) {
            [$d,$m,$u]=self::PRODUCT[$n];
            $row=$seen=[];
            for ($i=1;$i<$n;$i++) {
                if (isset($seen[$i])) continue;
                $x=$i%$d;
                $y=intdiv($i,$d)%$d;
                $z=intdiv($i,$d*$d);
                $pack=static fn($a,$b,$c)=>(($d+$a)%$d)+$d*(($d+$b)%$d)+$d*$d*((($c%$m)+$m)%$m);
                foreach ([$i,$pack(-$x,-$y,-$z),$pack(-$y,$x,$z*$u),$pack($y,-$x,-$z*$u)] as $v) {
                    $seen[$v]=true;
                    $row[]=$v;
                }
            }
            return $row;
        }
        // Orbits of an order-four unit with square -1.
        for ($u=2; $u<$n; $u++) {
            if (($u*$u+1)%$n === 0) {
                $row = [];
                for ($i=1; $i<$n; $i++) {
                    if (!in_array($i, $row, true)) {
                        $j = ($i*$u)%$n;
                        array_push($row, $i, $n-$i, $j, $n-$j);
                    }
                }
                return $row;
            }
        }
        return [];
    }

    public static function whistRounds(int $n): int
    {
        if ($n<4 || $n>128 || $n%4>1 || !self::starter($n)) {
            return 0;
        }
        return $n-1+$n%2;
    }

    private static function whist(array $ids, int $round, int $length, int $seed): array
    {
        $n = count($ids);
        $m = self::whistRounds($n);
        if (!$m || $length > $m || $length < $round) {
            throw new RuntimeException('Whist unterstützt diese Teilnehmer- oder Rundenzahl nicht. Alternativ Classic verwenden.');
        }
        $plan = [];
        $starter = self::starter($n);
        for ($r=0; $r<$m; $r++) {
            $row = [];
            foreach ($starter as $i) {
                // For nine players translate in Z3 x Z3 instead of Z9.
                $j = $n===9 ? (($i+$r)%3 + 3*((intdiv($i,3)+intdiv($r,3))%3))
                    : (isset(self::PRODUCT[$n]) ? self::translate($i,$r,$n) : ($i===$m ? $i : ($i+$r)%$m));
                $row[] = $ids[$j];
            }
            $plan[] = ['matches'=>array_chunk(array_chunk($row,2),2), 'byes'=>$n%2 ? [$ids[$r]] : []];
        }
        if (!self::validateWhist($ids, $plan)) {
            throw new RuntimeException('Whist-Validierung fehlgeschlagen.');
        }
        if ($length < $m) {
            $plan = self::shorten($plan, $length);
        }
        return $plan[$round-1] + ['log'=>[
            'level'=>1,'repeats'=>0,'extra_byes'=>[],'seed'=>$seed,'validated'=>true,'shortened'=>$length<$m,
        ]];
    }

    private static function shorten(array $plan, int $length): array
    {
        $edges = $seen = $out = [];
        foreach ($plan as $i=>$row) {
            foreach ($row['matches'] as [$a,$b]) {
                foreach ($a as $x) {
                    foreach ($b as $y) {
                        $edges[$i][min($x,$y).','.max($x,$y)] = true;
                    }
                }
            }
        }
        while (count($out)<$length) {
            $best = PHP_INT_MAX;
            foreach ($edges as $i=>$pairs) {
                $cost = count(array_intersect_key($pairs, $seen));
                if ($cost<$best) {
                    $best = $cost;
                    $index = $i;
                }
            }
            $seen += $edges[$index];
            $out[] = $plan[$index];
            unset($edges[$index]);
        }
        return $out;
    }

    public static function validateWhist(array $ids, array $history): bool
    {
        $n = count($ids);
        sort($ids);
        if ($n<4 || $n%4>1 || count(array_unique($ids))!==$n || count($history)!==$n-1+$n%2) {
            return false;
        }
        $partners = $opponents = $byes = [];
        foreach ($history as $row) {
            if (!is_array($row['byes'] ?? null) || count($row['byes'])!==$n%2 || !is_array($row['matches'] ?? null)) {
                return false;
            }
            $seen = $row['byes'];
            array_push($byes,...$seen);
            foreach ($row['matches'] as $match) {
                if (!is_array($match) || count($match)!==2 || !array_is_list($match)) {
                    return false;
                }
                foreach ($match as $team) {
                    if (!is_array($team) || count($team)!==2 || !array_is_list($team)) {
                        return false;
                    }
                    array_push($seen,...$team);
                    sort($team);
                    $partners[] = implode(',', $team);
                }
                foreach ($match[0] as $x) {
                    foreach ($match[1] as $y) {
                        $opponents[] = min($x,$y).','.max($x,$y);
                    }
                }
            }
            sort($seen);
            if ($seen!==$ids) {
                return false;
            }
        }
        sort($byes);
        return $byes===($n%2 ? $ids : [])
            && count(array_unique($partners))===$n*($n-1)/2 && max(array_count_values($opponents))===2;
    }

    public static function quality(array $players, array $history): array
    {
        $index = new self('', $players, $history, 0, 0);
        $gaps = $rows = [];
        $fallbacks = $total = $games = 0;
        foreach ($history as $row) {
            $fallbacks += (int)(($row['log']['level'] ?? 1)>1);
            foreach ($row['matches'] as [[$a,$b],[$c,$d]]) {
                $gap = abs($players[$a]['rating']+$players[$b]['rating']-$players[$c]['rating']-$players[$d]['rating'])/2;
                foreach ([$a,$b,$c,$d] as $x) {
                    $gaps[$x] = ($gaps[$x] ?? 0)+$gap;
                }
                $total += $gap;
                $games++;
            }
        }
        foreach ($players as $x=>$_) {
            $played = $index->games[$x] ?? 0;
            $partners = count($index->partners[$x] ?? []);
            $opponents = count($index->opponents[$x] ?? []);
            $byes = $index->byes[$x] ?? 0;
            $rows[$x] = compact('played','partners','opponents','byes') + [
                'partner_repeats'=>$played-$partners, 'opponent_repeats'=>2*$played-$opponents,
                'partner_rating'=>$played ? $index->partnerSum[$x]/$played : null,
                'opponent_rating'=>$played ? $index->opponentSum[$x]/(2*$played) : null,
                'gap'=>$played ? $gaps[$x]/$played : null,
                'unplayed'=>count($history)-$played-$byes,
            ];
        }
        $counts = array_column($rows,'byes') ?: [0];
        return ['players'=>$rows,'summary'=>[
            'min_byes'=>min($counts),'max_byes'=>max($counts),
            'partner_repeats'=>intdiv(array_sum(array_column($rows,'partner_repeats')),2),
            'opponent_repeats'=>intdiv(array_sum(array_column($rows,'opponent_repeats')),2),
            'quartet_repeats'=>$games-count($index->quartets),'identical'=>$games-count($index->meetings),'gap'=>$games ? $total/$games : null,
            'fallbacks'=>$fallbacks,
        ]];
    }
}

