<?php
declare(strict_types=1);

use MateMate\Component\MateMate\Administrator\Shared\{Glicko2, OpenSkill};

require __DIR__ . '/../com_matemate/admin/src/Shared/OpenSkill.php';
require __DIR__ . '/../com_matemate/admin/src/Shared/Glicko2.php';

function near(float $actual, float $expected, float $epsilon = 1e-10): void
{
    if (!is_finite($actual) || abs($actual - $expected) > $epsilon) {
        throw new RuntimeException("Expected $expected, got $actual");
    }
}

$team = [['mu'=>35, 'sigma'=>3], ['mu'=>15, 'sigma'=>5]];
$other = [['mu'=>12, 'sigma'=>8.75], ['mu'=>24, 'sigma'=>6]];
$result = OpenSkill::rate($team, $other, false);
near($result['probability'], 0.8507822613906126);
near($result['a'][0]['mu'], 34.50581731432696);
near($result['b'][0]['sigma'], 8.464777818325949);
near(OpenSkill::rate(array_reverse($team), $other, false)['a'][1]['mu'], $result['a'][0]['mu']);
near(OpenSkill::rate($other, $team, true)['probability'], 1 - $result['probability']);
near(OpenSkill::rate($other, $team, true)['a'][0]['mu'], $result['b'][0]['mu']);
near(OpenSkill::rate($team, $team, true)['probability'], 0.5);
near(OpenSkill::toMu(1500), 25);
near(OpenSkill::toRating(OpenSkill::toMu(1876.3)), 1876.3);
near(OpenSkill::inactivity($team[0], 1.5)['sigma'], sqrt(9 + 1.5 / 144));
near(OpenSkill::inactivity($team[0], 1e6)['sigma'], 8.75);
near(OpenSkill::inactivity($team[0], 1e6)['mu'], 35);
$extreme = array_fill(0, 2, ['mu'=>1e6, 'sigma'=>2.0]);
near(OpenSkill::rate($team, $extreme, true)['probability'], 0);
near(OpenSkill::rate($extreme, $team, true)['a'][0]['mu'], 1e6);

$player = ['rating'=>1500, 'rd'=>200, 'volatility'=>0.06, 'id'=>7];
$games = [
    ['rating'=>1400, 'rd'=>30, 'score'=>1],
    ['rating'=>1550, 'rd'=>100, 'score'=>0],
    ['rating'=>1700, 'rd'=>300, 'score'=>0],
];
$after = Glicko2::rate($player, $games);
// The worked example rounds intermediate values. Also check the full precision result.
near($after['rating'], 1464.06, 0.01);
near($after['rating'], 1464.0506705393, 1e-8);
near($after['rd'], 151.52, 0.005);
near($after['volatility'], 0.059996, 0.0000005);
near($after['id'], 7);
near(Glicko2::rate($player, array_reverse($games))['rating'], $after['rating']);
near(Glicko2::rate($player, [['score'=>0.5] + $player])['rating'], 1500);
near(Glicko2::inactivity($player, 2.5)['rd'], sqrt(200**2 + 2.5 * (173.7178 * 0.06)**2));
near(Glicko2::inactivity($player, 1e6)['rd'], 350);
near(Glicko2::inactivity($player, 1e6)['rating'], 1500);
near(Glicko2::rate($player, [])['rd'], 200);
$upset = Glicko2::rate(['volatility'=>0.1] + $player, array_fill(0, 5, ['rating'=>2200, 'rd'=>30, 'score'=>1]));
if ($upset['volatility'] <= 0.1 || $upset['rating'] <= 1500) {
    throw new RuntimeException('Unexpected wins should increase volatility and rating');
}
echo "Rating model fixtures OK\n";

// Two simultaneous disjoint matches, including an upset. Database order cannot change either state.
$players = array_merge($team, $other, $other, $team);
$replay = static function (array $order) use ($players): array {
    $out = $players;
    foreach ($order as $offset) {
        $result = OpenSkill::rate(array_slice($out,$offset,2), array_slice($out,$offset+2,2), true);
        array_splice($out,$offset,4,array_merge($result['a'],$result['b']));
    }
    return $out;
};
if ($replay([0,4]) !== $replay([4,0])) throw new RuntimeException('Disjoint boards are order dependent');
echo "PASS: simultaneous disjoint tandem boards commute\n";
