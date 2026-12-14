<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

final class SeriesScoring
{
    public const DEFAULT_POINTS = '15,14,13,12,11,10,9,8,7,6,5,4,3,2,1';

    public const CRITERIA = ['total','first','second','third'];

    public static function order(array $input): array
    {
        $keys = [];
        foreach ($input as $key) {
            if ($key==='') continue;
            if (!in_array($key,self::CRITERIA,true) || in_array($key,$keys,true)) {
                throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
            }
            $keys[] = $key;
        }
        if (!$keys) throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
        return $keys;
    }

    public static function settings(mixed $planned, mixed $drops, mixed $bonus, string $points): array
    {
        $planned = self::integer($planned, 1, 65535);
        $drops = self::integer($drops, 0, max(0, $planned - 2));
        $bonus = self::integer($bonus, 0, 65535);
        $schedule = explode(',', $points, 256);
        if (count($schedule) > 255) {
            throw new \InvalidArgumentException('COM_MATEMATE_SERIES_INVALID_SCORING');
        }
        $schedule = array_map(static fn(string $point): int => self::integer(trim($point), 0, 65535), $schedule);
        for ($i = 1; $i < count($schedule); $i++) {
            if ($schedule[$i] > $schedule[$i - 1]) {
                throw new \InvalidArgumentException('COM_MATEMATE_SERIES_INVALID_SCORING');
            }
        }
        return ['planned' => $planned, 'drops' => $drops, 'bonus' => $bonus, 'points' => $schedule];
    }

    private static function integer(mixed $value, int $min, int $max): int
    {
        if ((!is_int($value) && (!is_string($value) || !ctype_digit($value)))
            || (int) $value < $min || (int) $value > $max) {
            throw new \InvalidArgumentException('COM_MATEMATE_SERIES_INVALID_SCORING');
        }
        return (int) $value;
    }

    /** Each event contains a map from player ID to the official event rank. */
    public static function standings(array $settings, array $events): array
    {
        ksort($events, SORT_NUMERIC);
        $players = [];
        $points = $settings['points'];
        foreach ($events as $eventId => $placements) {
            foreach ($placements as $playerId => $rank) {
                if ($eventId < 1 || $playerId < 1 || !is_int($rank) || $rank < 1) {
                    throw new \InvalidArgumentException('Invalid series placement');
                }
                $players[$playerId]['events'][$eventId] = [
                    'rank' => $rank,
                    'points' => $points[min($rank, count($points)) - 1],
                    'counted' => false,
                ];
            }
        }
        ksort($players, SORT_NUMERIC);
        foreach ($players as &$player) {
            $ordered = $player['events'];
            uasort($ordered, static fn(array $a, array $b): int => $b['points'] <=> $a['points']);
            $player['placement'] = 0;
            $player['first'] = $player['second'] = $player['third'] = 0;
            foreach (array_slice($ordered, 0, $settings['planned'] - $settings['drops'], true) as $eventId => $event) {
                $player['events'][$eventId]['counted'] = true;
                $player['placement'] += $event['points'];
                if ($event['rank']<=3) $player[self::CRITERIA[$event['rank']]]++;
            }
            $player['attendance'] = count($ordered) * $settings['bonus'];
            $player['total'] = $player['placement'] + $player['attendance'];
        }
        unset($player);
        $order = self::order($settings['order'] ?? ['total']);
        $key = static fn(array $player): array => array_map(static fn($field)=>$player[$field],$order);
        uasort($players, static fn(array $a, array $b): int => $key($b) <=> $key($a));
        $previous = null;
        $position = 0;
        foreach ($players as &$player) {
            $position++;
            if ($key($player) !== $previous) {
                $rank = $position;
                $previous = $key($player);
            }
            $player['rank'] = $rank;
        }
        return $players;
    }
}
