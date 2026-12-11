<?php
/**
 * Pure Tandem-ELO calculations (kept separate from Joomla database code).
 */
namespace Tandem\Component\Tandem\Administrator\Shared;

final class RatingEngine
{
    /** Explicit opt-in during creation only. Never recalculate from later imports. */
    public static function initial960(array $fields): int
    {
        foreach (['rapid_elo','elo','dwz','blitz_elo','chess960_elo'] as $name) {
            $value = (int)($fields[$name] ?? 0);
            if ($value >= 100 && $value <= 5000) return $value;
        }
        return 1500;
    }

    public const DEFAULT_POLICY = [
        'first_limit'=>30, 'second_limit'=>100, 'k_new'=>40,
        'k_intermediate'=>24, 'k_established'=>16,
    ];

    /** Validate and normalize a policy, including values from Joomla Registry. */
    public static function policy(array $settings = []): array
    {
        $policy = [];
        foreach (self::DEFAULT_POLICY as $key => $default) {
            $value = filter_var($settings[$key] ?? $default, FILTER_VALIDATE_INT);
            $max = str_ends_with($key, '_limit') ? 100000 : 100;
            if ($value === false || $value < 1 || $value > $max) {
                throw new \InvalidArgumentException('Ungültige Tandem-ELO-Konfiguration: ' . $key);
            }
            $policy[$key] = $value;
        }
        if ($policy['first_limit'] >= $policy['second_limit']) {
            throw new \InvalidArgumentException('Die zweite Erfahrungsgrenze muss größer als die erste sein.');
        }
        return $policy;
    }

    public static function kForGames(int $played, array $policy = self::DEFAULT_POLICY): int
    {
        return $played < $policy['first_limit'] ? $policy['k_new']
            : ($played < $policy['second_limit'] ? $policy['k_intermediate'] : $policy['k_established']);
    }

    public static function modeLabel(string $mode): string
    {
        return match ($mode) {
            'openskill'=>'Gewertet (Tandem-ELO)',
            'glicko2'=>'Gewertet (Chess960-ELO)',
            'auto'=>'Gewertet (automatisch)', 'unrated'=>'Ungewertet',
            'fixed'=>'Gewertet (bisheriger fester K-Faktor)',
            default=>throw new \InvalidArgumentException('Unbekannter Wertungsmodus.'),
        };
    }

    /**
     * Matches must be in round order. Entry Elo remains fixed for the event;
     * experience grows after each actual decisive match, not after a bye.
     * Return only players who played at least one rated match.
     */
    public static function tournamentChanges(array $entry, array $played, array $matches, string $mode, array $policy, int $fixedK): array
    {
        self::modeLabel($mode);
        if (in_array($mode, ['openskill', 'glicko2'], true)) {
            throw new \InvalidArgumentException('Für diesen Modus ist die moderne Wertungsengine erforderlich.');
        }
        if ($mode === 'unrated') return [];
        $policy = self::policy($policy);
        $changes = [];
        foreach ($matches as $match) {
            $a = $match['a']; $b = $match['b'];
            $ids = array_merge($a, $b);
            if (count($a) !== 2 || count($b) !== 2 || count(array_unique($ids)) !== 4) {
                throw new \InvalidArgumentException('Ungültige Tandembegegnung.');
            }
            foreach ($ids as $id) {
                if (!isset($entry[$id])) throw new \InvalidArgumentException('Fehlende Startwertung eines Spielers.');
            }
            $ra = self::teamRating($entry[$a[0]], $entry[$a[1]]);
            $rb = self::teamRating($entry[$b[0]], $entry[$b[1]]);
            $residual = self::matchDelta($ra, $rb, $match['aWon'], 1);
            foreach ($ids as $id) {
                $k = $mode === 'fixed' ? $fixedK : self::kForGames($played[$id] ?? 0, $policy);
                if ($k < 1 || $k > 100) throw new \InvalidArgumentException('Ungültiger K-Faktor.');
                $changes[$id] = ($changes[$id] ?? 0.0) + $k * (in_array($id, $a, true) ? $residual : -$residual);
                $played[$id] = ($played[$id] ?? 0) + 1;
            }
        }
        return $changes;
    }

    /** Capture the values used both by registration and by its preview. */
    public static function entryRatings(object $player, array $states): array
    {
        return [
            'entry_dwz' => (int)($player->dwz ?? 0),
            'entry_classic_elo' => (int)($player->elo ?? 0),
            'entry_rapid_elo' => (int)($player->rapid_elo ?? 0),
            'entry_blitz_elo' => (int)($player->blitz_elo ?? 0),
            'entry_chess960_elo' => max(0, (int)round($states['glicko2']['rating'] ?? $player->chess960_elo ?? 0)),
            'entry_elo' => (float)($player->tandem_elo ?? 0),
        ];
    }

    /** Display whole Elo points without modifying calculation precision. */
    public static function display(float $value): string
    {
        return (string) (int) round($value);
    }

    /** HTML number inputs require a decimal point; omit only redundant zeros. */
    public static function inputValue(float $value): string
    {
        return rtrim(rtrim(number_format($value, 2, '.', ''), '0'), '.');
    }

    public static function displayDelta(float $value): string
    {
        $rounded = (int) round($value);
        return ($rounded > 0 ? '+' : '') . $rounded;
    }

    public static function teamRating(float $playerA, float $playerB): float
    {
        return ($playerA + $playerB) / 2.0;
    }

    public static function expectedScore(float $teamA, float $teamB): float
    {
        return 1.0 / (1.0 + pow(10.0, ($teamB - $teamA) / 400.0));
    }

    /**
     * Calculates the rating change for team A in a decisive match.
     * Team B receives the exact opposite change.
     */
    public static function matchDelta(float $teamA, float $teamB, bool $teamAWon, int $kFactor): float
    {
        if ($kFactor < 1 || $kFactor > 100) {
            throw new \InvalidArgumentException('Ungültiger K-Faktor.');
        }
        $actual = $teamAWon ? 1.0 : 0.0;
        return $kFactor * ($actual - self::expectedScore($teamA, $teamB));
    }
}
