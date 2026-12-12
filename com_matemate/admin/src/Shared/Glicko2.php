<?php
declare(strict_types=1);

namespace MateMate\Component\MateMate\Administrator\Shared;

/** Mark Glickman, Example of the Glicko-2 system. One call = one complete rating period. */
final class Glicko2
{
    private const SCALE = 173.7178;

    public static function inactivity(array $player, float $periods, array $config = []): array
    {
        if ($periods > 0) {
            $player['rd'] = min($config['max_rd'] ?? 350,
                sqrt($player['rd'] ** 2 + $periods * (self::SCALE * $player['volatility']) ** 2));
        }
        return $player;
    }

    /** All opponents must be taken from the same unmodified period snapshot. */
    public static function rate(array $player, array $games, array $config = []): array
    {
        if (!$games) {
            return $player;
        }
        $tau = $config['tau'] ?? 0.5;
        $maximum = $config['max_rd'] ?? 350;
        if ($player['rd'] <= 0 || $player['volatility'] <= 0 || $tau <= 0 || $maximum <= 0) {
            throw new \InvalidArgumentException('Invalid Glicko-2 configuration or rating');
        }
        $phi = $player['rd'] / self::SCALE;
        $information = $residual = 0.0;
        // A fixed summation order also avoids last-bit differences after database reordering.
        usort($games, static fn(array $a, array $b): int =>
            [$a['rating'], $a['rd'], $a['score']] <=> [$b['rating'], $b['rd'], $b['score']]);
        foreach ($games as $game) {
            if ($game['rd'] <= 0 || !in_array((float) $game['score'], [0.0, 0.5, 1.0], true)) {
                throw new \InvalidArgumentException('Invalid Glicko-2 opponent or score');
            }
            $g = 1 / sqrt(1 + 3 * ($game['rd'] / self::SCALE / M_PI) ** 2);
            $gap = $g * ($player['rating'] - $game['rating']) / self::SCALE;
            $e = exp(-abs($gap));
            $expected = ($gap >= 0 ? 1 : $e) / (1 + $e);
            $information += $g ** 2 * $e / (1 + $e) ** 2;
            $residual += $g * ($game['score'] - $expected);
        }

        $sigma = self::volatility($phi, (float) $player['volatility'], $tau, $information, $residual);
        $variance = 1 / (1 / ($phi ** 2 + $sigma ** 2) + $information);
        $player['rating'] += self::SCALE * $variance * $residual;
        $player['rd'] = min($maximum, self::SCALE * sqrt($variance));
        $player['volatility'] = $sigma;
        return $player;
    }

    /** Step 5, Illinois algorithm. I = 1/v and S = Delta/v avoid overflow at tiny I. */
    private static function volatility(float $phi, float $sigma, float $tau, float $i, float $s): float
    {
        $a = 2 * log($sigma);
        $d = $s ** 2 - $i - $phi ** 2 * $i ** 2;
        $f = static function (float $x) use ($a, $tau, $phi, $i, $d): float {
            $ex = exp($x);
            return $ex * ($d - $ex * $i ** 2) / (2 * (1 + ($phi ** 2 + $ex) * $i) ** 2)
                - ($x - $a) / $tau ** 2;
        };
        $left = $a;
        $fl = $f($left);
        if ($d > 0 && $i > 0) {
            $right = log($d) - 2 * log($i);
        } else {
            for ($k = 1; $k <= 100; ++$k) {
                $right = $a - $k * $tau;
                if ($f($right) >= 0) {
                    break;
                }
            }
        }
        $fr = $f($right);
        if (!is_finite($fr) || !is_finite($fl) || $fl * $fr > 0) {
            throw new \RuntimeException('Cannot bracket Glicko-2 volatility');
        }
        for ($step = 0; $step < 100; ++$step) {
            if (abs($right - $left) <= 1e-6 || $fl === 0.0) {
                return exp($left / 2);
            }
            $candidate = $left + ($left - $right) * $fl / ($fr - $fl);
            $fc = $f($candidate);
            if ($fc * $fr <= 0) {
                $left = $right;
                $fl = $fr;
            } else {
                $fl /= 2;
            }
            $right = $candidate;
            $fr = $fc;
        }
        throw new \RuntimeException('Glicko-2 volatility did not converge');
    }
}
