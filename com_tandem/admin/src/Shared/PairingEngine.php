<?php
/**
 * Pure pairing helpers for Tandem Tournament Manager.
 * No Joomla dependency; used by the component and the standalone test suite.
 */
namespace Tandem\Component\Tandem\Administrator\Shared;

final class PairingEngine
{
    /**
     * Swiss pairing by score group, then seeded rating order. Within a score
     * group, high seeds are preferentially paired against low seeds. Existing
     * pairings are supplied as canonical signature keys. A bye is assigned to
     * the lowest ranked item with the fewest previous byes.
     *
     * @param array $items Items: id, points, rating, signature, byes (optional)
     * @param array $rematches Array of canonical pair keys.
     * @return array{pairs: array, bye: mixed}
     */
    public static function swiss(array $items, array $rematches = []): array
    {
        $rematchSet = array_fill_keys($rematches, true);
        usort($items, static function ($a, $b): int {
            $p = ($b['points'] ?? 0) <=> ($a['points'] ?? 0);
            if ($p !== 0) return $p;
            $r = ($b['rating'] ?? 0) <=> ($a['rating'] ?? 0);
            if ($r !== 0) return $r;
            return ($a['id'] ?? 0) <=> ($b['id'] ?? 0);
        });

        $bye = null;
        if (count($items) % 2 === 1) {
            $byeCandidates = $items;
            usort($byeCandidates, static function ($a, $b): int {
                // Avoid giving a second bye while another team is still eligible.
                $byes = ($a['byes'] ?? 0) <=> ($b['byes'] ?? 0);
                if ($byes !== 0) return $byes;
                $p = ($a['points'] ?? 0) <=> ($b['points'] ?? 0);
                if ($p !== 0) return $p;
                return ($a['rating'] ?? 0) <=> ($b['rating'] ?? 0);
            });
            $nodes = 0;
            foreach ($byeCandidates as $candidate) {
                $remaining = array_values(array_filter($items, static fn($x) => (string)$x['id'] !== (string)$candidate['id']));
                $pairs = self::pairRecursively($remaining, $rematchSet, $nodes, 0);
                if ($pairs !== null) return ['pairs' => $pairs, 'bye' => $candidate];
                if ($nodes > 50000) break;
            }
            throw new \RuntimeException('Es ist keine wiederholungsfreie Schweizer Paarung mit Freilos möglich.');
        }

        $nodes = 0;
        $pairs = self::pairRecursively($items, $rematchSet, $nodes, 0);
        if ($pairs === null) {
            throw new \RuntimeException('Es ist keine rematchfreie Schweizer Paarung möglich. Bitte prüfen Sie die Rundenzahl und die bisherigen Paarungen.');
        }
        return ['pairs' => $pairs, 'bye' => $bye];
    }

    /**
     * Round one partner assignment: strongest rating with weakest rating.
     * Later rounds: maximize points difference, without repeating partners.
     */
    public static function dypPartners(array $players, array $previousPairs = [], bool $firstRound = false, ?callable $accept = null): array
    {
        if (count($players) % 2 !== 0) {
            throw new \RuntimeException('MonsterDYP benötigt eine gerade Spielerzahl.');
        }
        if ($firstRound) {
            usort($players, static fn($a, $b) => ($b['rating'] ?? 0) <=> ($a['rating'] ?? 0));
            $pairs = [];
            while (count($players) > 1) {
                $high = array_shift($players);
                $low  = array_pop($players);
                $pairs[] = [$high, $low];
            }
            return $pairs;
        }

        $previousSet = array_fill_keys($previousPairs, true);
        usort($players, static function ($a, $b): int {
            $p = ($b['points'] ?? 0) <=> ($a['points'] ?? 0);
            if ($p !== 0) return $p;
            return ($b['rating'] ?? 0) <=> ($a['rating'] ?? 0);
        });
        $nodes = 0;
        $pairs = self::partnerRecursively($players, $previousSet, $nodes, [], $accept);
        if ($pairs === null) {
            throw new \RuntimeException('MonsterDYP hat innerhalb der Suchgrenze keine vollständig neue Partner- und Gegnerkombination gefunden. Die Rundenzahl kann angepasst werden.');
        }
        return $pairs;
    }

    /** Choose partners whose teams can also be paired without quartet repeats. */
    public static function dypRoundPartners(array $players, array $previousPairs, array $previousOpponents, bool $firstRound): array
    {
        if ($firstRound) return self::dypPartners($players, $previousPairs, true);
        $attempts = 0;
        $accept = static function (array $pairs) use ($previousOpponents, &$attempts): bool {
            if (++$attempts > 250) throw new \RuntimeException('MonsterDYP: Suchgrenze für alternative Partnerkombinationen erreicht.');
            $teams = [];
            foreach ($pairs as $i => [$a, $b]) {
                $teams[] = ['id'=>$i+1, 'members'=>[(int)$a['id'], (int)$b['id']],
                    'points'=>(($a['points']??0)+($b['points']??0))/2,
                    'rating'=>(($a['rating']??0)+($b['rating']??0))/2];
            }
            try {
                return self::swiss($teams, $previousOpponents)['bye'] === null;
            } catch (\RuntimeException $e) {
                return false;
            }
        };
        return self::dypPartners($players, $previousPairs, false, $accept);
    }

    /** Select individual byes jointly with legal partners and opponents.
     * Fairness is strict: never skip a player with fewer previous byes in
     * favour of a player with more. Within the eligible group try low scores first.
     */
    public static function dypRound(array $players, array $previousPairs, array $previousOpponents, bool $firstRound): array
    {
        if (count($players) < 4) throw new \RuntimeException('MonsterDYP benötigt mindestens vier Teilnehmer.');
        $needed = count($players) % 4;
        usort($players, static fn($a,$b) => (($a['byes']??0) <=> ($b['byes']??0))
            ?: (($a['points']??0) <=> ($b['points']??0))
            ?: (($a['rating']??0) <=> ($b['rating']??0)) ?: ($a['id'] <=> $b['id']));
        $cutoff = $needed ? ($players[$needed-1]['byes']??0) : -1;
        $mandatory = []; $eligible = [];
        foreach ($players as $p) {
            if (($p['byes']??0) < $cutoff) $mandatory[] = $p;
            elseif (($p['byes']??0) === $cutoff) $eligible[] = $p;
        }
        $attempts = 0;
        foreach (self::byeCombinations($eligible, $needed-count($mandatory)) as $choice) {
            if (++$attempts > 250) break;
            $byes = array_merge($mandatory,$choice);
            $ids = array_column($byes,'id');
            $active = array_values(array_filter($players, static fn($p)=>!in_array($p['id'],$ids,true)));
            try {
                $partners = self::dypRoundPartners($active,$previousPairs,$previousOpponents,$firstRound);
                return ['partners'=>$partners,'byes'=>$byes];
            } catch (\RuntimeException $e) { /* try another fair bye combination */ }
        }
        throw new \RuntimeException('MonsterDYP: keine gültige Paarung mit fairen Freilosen innerhalb der Suchgrenze gefunden. Bitte die Rundenzahl prüfen.');
    }

    private static function byeCombinations(array $eligible, int $needed, int $offset = 0, array $selected = []): \Generator
    {
        if ($needed === 0) { yield $selected; return; }
        for ($i=$offset; $i<=count($eligible)-$needed; $i++) {
            yield from self::byeCombinations($eligible,$needed-1,$i+1,array_merge($selected,[$eligible[$i]]));
        }
    }

    /** Returns the complete circle-method schedule for an even number of teams. */
    public static function roundRobin(array $ids): array
    {
        $n = count($ids);
        if ($n < 2 || $n % 2 !== 0) {
            throw new \RuntimeException('Ein Rundenturnier benötigt eine gerade Anzahl von mindestens zwei Teams.');
        }
        $fixed = array_shift($ids);
        $ring = array_values($ids);
        $schedule = [];
        for ($round = 0; $round < $n - 1; $round++) {
            $line = array_merge([$fixed], $ring);
            $pairs = [];
            for ($i = 0; $i < $n / 2; $i++) {
                $pairs[] = [$line[$i], $line[$n - 1 - $i]];
            }
            $schedule[] = $pairs;
            // Rotate all except the fixed first slot.
            $last = array_pop($ring);
            array_unshift($ring, $last);
        }
        return $schedule;
    }

    private static function pairRecursively(array $items, array $rematches, int &$nodes, int $depth): ?array
    {
        if (!$items) return [];
        if (++$nodes > 50000 || $depth > 100) return null;

        // Pick the most constrained item (fewest legal opponents), then best rank.
        $pickIndex = 0;
        $fewest = PHP_INT_MAX;
        foreach ($items as $i => $item) {
            $count = 0;
            foreach ($items as $j => $candidate) {
                if ($i === $j) continue;
                if (!isset($rematches[self::opponentKey($item, $candidate)])) $count++;
            }
            if ($count < $fewest) { $fewest = $count; $pickIndex = $i; }
        }
        $picked = $items[$pickIndex];
        array_splice($items, $pickIndex, 1);

        $candidates = [];
        foreach ($items as $i => $candidate) {
            $key = self::opponentKey($picked, $candidate);
            if (isset($rematches[$key])) continue;
            $candidates[] = ['i' => $i, 'item' => $candidate];
        }
        usort($candidates, static function ($a, $b) use ($picked): int {
            $pa = abs(($picked['points'] ?? 0) - ($a['item']['points'] ?? 0));
            $pb = abs(($picked['points'] ?? 0) - ($b['item']['points'] ?? 0));
            if ($pa !== $pb) return $pa <=> $pb;
            $ra = abs(($picked['rating'] ?? 0) - ($a['item']['rating'] ?? 0));
            $rb = abs(($picked['rating'] ?? 0) - ($b['item']['rating'] ?? 0));
            // In a Swiss score group the first seed should face a lower seed,
            // not the immediately adjacent rating. Therefore prefer the
            // largest rating gap after the score gap has been minimized.
            return $rb <=> $ra;
        });
        foreach ($candidates as $candidate) {
            $remaining = $items;
            array_splice($remaining, $candidate['i'], 1);
            $rest = self::pairRecursively($remaining, $rematches, $nodes, $depth + 1);
            if ($rest !== null) {
                array_unshift($rest, [$picked, $candidate['item']]);
                return $rest;
            }
        }
        return null;
    }

    private static function partnerRecursively(array $players, array $previous, int &$nodes, array $chosen = [], ?callable $accept = null): ?array
    {
        if (!$players) return (!$accept || $accept($chosen)) ? [] : null;
        if (++$nodes > 50000) return null;
        $first = array_shift($players);
        $candidates = [];
        foreach ($players as $i => $candidate) {
            $key = self::pairKey($first['id'], $candidate['id']);
            if (isset($previous[$key])) continue;
            // Strongly prefer opposite points, then similar rating is a minor tiebreak.
            $gap = abs(($first['points'] ?? 0) - ($candidate['points'] ?? 0));
            $ratingGap = abs(($first['rating'] ?? 0) - ($candidate['rating'] ?? 0));
            $candidates[] = ['i' => $i, 'item' => $candidate, 'gap' => $gap, 'ratingGap' => $ratingGap];
        }
        usort($candidates, static function ($a, $b): int {
            if ($a['gap'] !== $b['gap']) return $b['gap'] <=> $a['gap'];
            return $a['ratingGap'] <=> $b['ratingGap'];
        });
        foreach ($candidates as $candidate) {
            $remaining = $players;
            array_splice($remaining, $candidate['i'], 1);
            $rest = self::partnerRecursively($remaining, $previous, $nodes, array_merge($chosen, [[$first, $candidate['item']]]), $accept);
            if ($rest !== null) {
                array_unshift($rest, [$first, $candidate['item']]);
                return $rest;
            }
        }
        return null;
    }

    /**
     * Canonical signature for a four-player team-versus-team encounter.
     * This deliberately ignores which two players were partners, because in
     * MonsterDYP the same quartet must not meet again under a new team split.
     */
    public static function quartetKey(array $teamA, array $teamB): string
    {
        $members = array_map('intval', array_merge($teamA, $teamB));
        sort($members, SORT_NUMERIC);
        return 'quartet:' . implode(',', $members);
    }

    /** Use quartet rematch checks for DYP items, regular team signatures otherwise. */
    private static function opponentKey(array $teamA, array $teamB): string
    {
        if (isset($teamA['members'], $teamB['members'])
            && is_array($teamA['members']) && is_array($teamB['members'])) {
            return self::quartetKey($teamA['members'], $teamB['members']);
        }

        return self::pairKey(
            $teamA['signature'] ?? $teamA['id'],
            $teamB['signature'] ?? $teamB['id']
        );
    }

    /**
     * A reported result may be corrected only while its round is still the
     * latest generated round. Earlier results have already influenced later
     * Swiss/DYP pairings and must not be silently rewritten.
     */
    public static function isResultEditable(int $matchRoundNo, int $latestRoundNo, bool $tournamentCompleted): bool
    {
        return !$tournamentCompleted
            && $matchRoundNo > 0
            && $latestRoundNo > 0
            && $matchRoundNo === $latestRoundNo;
    }

    public static function pairKey($a, $b): string
    {
        $parts = [(string)$a, (string)$b];
        sort($parts, SORT_STRING);
        return $parts[0] . '|' . $parts[1];
    }
}
