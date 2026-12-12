<?php
declare(strict_types=1);

use MateMate\Component\MateMate\Administrator\Shared\{Glicko2, OpenSkill};

require __DIR__ . '/../com_matemate/admin/src/Shared/OpenSkill.php';
require __DIR__ . '/../com_matemate/admin/src/Shared/Glicko2.php';

function simulationMetrics(array $truth, array $estimate): array
{
    $mean = array_sum($estimate) / count($estimate);
    $xx = $yy = $xy = $error = 0.0;
    foreach ($truth as $id => $r) {
        $x = $r - 1500;
        $y = $estimate[$id] - $mean;
        $xx += $x * $x;
        $yy += $y * $y;
        $xy += $x * $y;
        $error += ($r - $estimate[$id]) ** 2;
    }
    return [$xy / sqrt($xx * $yy), sqrt($error / count($truth))];
}

$truth = range(1155, 1845, 30);
foreach (['Monster-DYP', 'Fixed', 'Chess960'] as $mode) {
    mt_srand(9616);
    $players = array_fill(0, count($truth), ['mu'=>25, 'sigma'=>8.75]);
    if ($mode === 'Chess960') {
        $players = array_fill(0, count($truth), ['rating'=>1500, 'rd'=>350, 'volatility'=>0.06]);
    }
    $ids = array_keys($truth);
    $fixed = array_chunk([0,17,1,16,2,15,3,14,4,13,5,12,6,23,7,22,8,21,9,20,10,19,11,18], 2);
    for ($round = 1; $round <= 400; ++$round) {
        shuffle($ids);
        if ($mode === 'Chess960') {
            // Five simultaneous-snapshot rounds form one rating period.
            foreach (array_chunk($ids, 2) as [$a, $b]) {
                $win = mt_rand() / mt_getrandmax() < 1 / (1 + 10 ** (($truth[$b] - $truth[$a]) / 400));
                $games[$a][] = ['score'=>(int) $win] + $players[$b];
                $games[$b][] = ['score'=>(int) !$win] + $players[$a];
            }
            if ($round % 5 === 0) {
                foreach ($players as $id => $player) {
                    $players[$id] = Glicko2::rate($player, $games[$id]);
                }
                $games = [];
            }
        } else {
            shuffle($fixed);
            $seating = $mode === 'Fixed' ? array_merge(...$fixed) : $ids;
            foreach (array_chunk($seating, 4) as [$a, $b, $c, $d]) {
                $gap = $truth[$a] + $truth[$b] - $truth[$c] - $truth[$d];
                $win = mt_rand() / mt_getrandmax() < 1 / (1 + exp(-$gap / (sqrt(2) * 40 * 25 / 6)));
                $result = OpenSkill::rate([$players[$a], $players[$b]], [$players[$c], $players[$d]], $win);
                [$players[$a], $players[$b]] = $result['a'];
                [$players[$c], $players[$d]] = $result['b'];
            }
        }
        if (in_array($round, [20, 100, 400], true)) {
            $ratings = array_map(static fn($p) => $p['rating'] ?? OpenSkill::toRating($p['mu']), $players);
            [$r, $rmse] = simulationMetrics($truth, $ratings);
            printf("%s %d: r=%.4f RMSE=%.2f\n", $mode, $round, $r, $rmse);
            if ($round === 20) {
                $baseline = $rmse;
            }
        }
    }
    if ($mode !== 'Fixed' && ($r < 0.94 || $rmse >= $baseline)) {
        throw new RuntimeException("Insufficient convergence: $mode");
    }
    if ($mode === 'Fixed' && $ratings[0] !== $ratings[17]) {
        throw new RuntimeException('Permanent partners with identical priors must be indistinguishable');
    }
}
