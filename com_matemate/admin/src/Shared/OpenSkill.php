<?php
declare(strict_types=1);

namespace MateMate\Component\MateMate\Administrator\Shared;

/** OpenSkill.py 6.2.0, Bradley-Terry Full, two teams. See LICENSE-OpenSkill.txt. */
final class OpenSkill
{
    private const TAU = 25 / 300;

    public static function toMu(float $rating): float
    {
        return 25 + ($rating - 1500) / 40;
    }

    public static function toRating(float $mu): float
    {
        return 1500 + 40 * ($mu - 25);
    }

    /** Extra elapsed periods only. The regular dynamics are applied by rate(). */
    public static function inactivity(array $player, float $periods, array $config = []): array
    {
        if ($periods > 0) {
            $player['sigma'] = min($config['max_sigma'] ?? 8.75,
                sqrt($player['sigma'] ** 2 + $periods * ($config['tau'] ?? self::TAU) ** 2));
        }
        return $player;
    }

    public static function predict(array $teamA, array $teamB, array $config = []): float
    {
        return self::prior($teamA,$teamB,$config)['prediction'];
    }

    private static function prior(array $teamA,array $teamB,array $config): array
    {
        $beta = $config['beta'] ?? 25 / 6;
        $tau = $config['tau'] ?? self::TAU;
        $kappa = $config['kappa'] ?? 0.0001;
        if (count($teamA) !== 2 || count($teamB) !== 2 || $beta <= 0 || $tau < 0 || $kappa <= 0 || $kappa > 1) {
            throw new \InvalidArgumentException('Invalid Bradley-Terry Full match or configuration');
        }

        $variance = [];
        foreach ([$teamA, $teamB] as $i => $team) {
            $variance[$i] = 0.0;
            foreach ($team as $player) {
                if (!is_finite((float) $player['mu']) || !is_finite((float) $player['sigma']) || $player['sigma'] <= 0) {
                    throw new \InvalidArgumentException('Invalid OpenSkill rating');
                }
                $variance[$i] += $player['sigma'] ** 2;
            }
        }
        $gap = array_sum(array_column($teamA, 'mu')) - array_sum(array_column($teamB, 'mu'));
        $prior = array_sum($variance) + 2 * $beta ** 2;
        $prediction = self::normalCdf($gap / sqrt($prior));
        return compact('gap','variance','prior','prediction','tau','kappa');
    }

    /** @return array{a:array,b:array,probability:float} Probability of A winning before dynamics. */
    public static function rate(array $teamA, array $teamB, bool $aWon, array $config = []): array
    {
        ['gap'=>$gap,'variance'=>$variance,'prior'=>$prior,'prediction'=>$prediction,'tau'=>$tau,'kappa'=>$kappa]
            = self::prior($teamA,$teamB,$config);
        $c = sqrt($prior + 4 * $tau ** 2);
        // Algebraically equivalent to 1/(1+exp(-gap/c)), including extreme gaps.
        $e = exp(-abs($gap / $c));
        $p = ($gap >= 0 ? 1 : $e) / (1 + $e);
        $residual = (int) $aWon - $p;
        $teams = [$teamA, $teamB];
        foreach ($teams as $i => $team) {
            $gamma = sqrt($variance[$i] + 2 * $tau ** 2) / $c;
            foreach ($team as $j => $player) {
                // In the unweighted case the team's variance cancels from omega and delta.
                $v = $player['sigma'] ** 2 + $tau ** 2;
                $teams[$i][$j]['mu'] += ($i === 0 ? $residual : -$residual) * $v / $c;
                $teams[$i][$j]['sigma'] = sqrt($v * max($kappa, 1 - $v * $gamma * $p * (1 - $p) / $c ** 2));
            }
        }
        return ['a'=>$teams[0], 'b'=>$teams[1], 'probability'=>$prediction];
    }

    /** Integrate the standard normal density by its positive-term series for x >= 0. */
    private static function normalCdf(float $x): float
    {
        if (abs($x) >= 8.3) {
            return $x > 0 ? 1.0 : 0.0;
        }
        $term = $sum = $x;
        for ($i = 3; $i <= 401; $i += 2) {
            $term *= $x * $x / $i;
            $sum += $term;
            if (abs($term) < 1e-16 * abs($sum) || $term === 0.0) {
                break;
            }
        }
        return min(1.0, max(0.0, 0.5 + $sum * exp(-$x * $x / 2) / sqrt(2 * M_PI)));
    }
}
