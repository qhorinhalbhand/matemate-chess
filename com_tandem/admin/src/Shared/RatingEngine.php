<?php
/**
 * Pure Tandem-ELO calculations (kept separate from Joomla database code).
 */
namespace Tandem\Component\Tandem\Administrator\Shared;

final class RatingEngine
{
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
