<?php
/**
 * Pure Tandem-ELO calculations (kept separate from Joomla database code).
 */
namespace MateMate\Component\MateMate\Administrator\Shared;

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

    public static function modeLabel(string $mode): string
    {
        return match ($mode) {
            'openskill'=>'Gewertet (Tandem-ELO)',
            'glicko2'=>'Gewertet (Chess960-ELO)',
            'unrated'=>'Ungewertet',
            default=>throw new \InvalidArgumentException('Unbekannter Wertungsmodus.'),
        };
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
}
