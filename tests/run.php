<?php
/** Dependency-free algorithm smoke tests. Run with: php tests/run.php */
require_once __DIR__ . '/../com_tandem/admin/src/Shared/PairingEngine.php';
require_once __DIR__ . '/../com_tandem/admin/src/Shared/RatingEngine.php';
require_once __DIR__ . '/../com_tandem/admin/src/Shared/TournamentRules.php';

use Tandem\Component\Tandem\Administrator\Shared\PairingEngine;
use Tandem\Component\Tandem\Administrator\Shared\RatingEngine;
use Tandem\Component\Tandem\Administrator\Shared\TournamentRules;

$assert = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException('FAIL: ' . $message);
    echo "PASS: {$message}\n";
};

foreach ([4, 6, 8, 10] as $n) {
    $schedule = PairingEngine::roundRobin(range(1, $n));
    $pairs = [];
    foreach ($schedule as $round) {
        $roundSeen = [];
        foreach ($round as [$a, $b]) {
            $assert(!isset($roundSeen[$a]) && !isset($roundSeen[$b]), "round-robin {$n} teams: no team twice in a round");
            $roundSeen[$a] = $roundSeen[$b] = true;
            $pairs[] = PairingEngine::pairKey($a, $b);
        }
    }
    $expected = $n * ($n - 1) / 2;
    $assert(count($schedule) === $n - 1, "round-robin {$n} teams: rounds = teams minus one");
    $assert(count(array_unique($pairs)) === $expected, "round-robin {$n} teams: every opponent pairing once");
}

$swissItems = [];
for ($i = 1; $i <= 8; $i++) {
    $swissItems[] = ['id' => $i, 'signature' => 'T' . $i, 'points' => ($i % 3), 'rating' => 1800 - $i * 20];
}
$already = [PairingEngine::pairKey('T1', 'T8'), PairingEngine::pairKey('T2', 'T7')];
$swiss = PairingEngine::swiss($swissItems, $already);
$swissPairs = [];
foreach ($swiss['pairs'] as [$a, $b]) {
    $key = PairingEngine::pairKey($a['signature'], $b['signature']);
    $swissPairs[] = $key;
    $assert(!in_array($key, $already, true), 'Swiss pairing avoids an existing rematch');
}
$assert(count($swissPairs) === 4, 'Swiss pairing matches all eight teams');

// MonsterDYP opponents must not repeat as the same four-player match-up,
// even if those four players have been paired into different teams.
$dypOpponentTeams = [
    ['id' => 1, 'signature' => '1|3', 'members' => [1, 3], 'points' => 0, 'rating' => 1800],
    ['id' => 2, 'signature' => '5|7', 'members' => [5, 7], 'points' => 0, 'rating' => 1700],
    ['id' => 3, 'signature' => '6|8', 'members' => [6, 8], 'points' => 0, 'rating' => 1600],
    ['id' => 4, 'signature' => '2|4', 'members' => [2, 4], 'points' => 0, 'rating' => 1500],
];
$dypOpponentSwiss = PairingEngine::swiss($dypOpponentTeams, ['quartet:1,2,3,4']);
foreach ($dypOpponentSwiss['pairs'] as [$a, $b]) {
    $quartet = array_merge($a['members'], $b['members']);
    sort($quartet, SORT_NUMERIC);
    $assert(implode(',', $quartet) !== '1,2,3,4', 'MonsterDYP avoids repeating the same four-player opponent match-up with new team combinations');
}
$firstRoundSwiss = PairingEngine::swiss(array_map(static fn($id) => ['id' => $id, 'signature' => 'S' . $id, 'points' => 0, 'rating' => 2000 - (($id - 1) * 100)], range(1, 8)));
$firstRoundKeys = array_map(static fn($pair) => PairingEngine::pairKey($pair[0]['id'], $pair[1]['id']), $firstRoundSwiss['pairs']);
$assert(in_array(PairingEngine::pairKey(1, 8), $firstRoundKeys, true), 'Swiss first round: top seed meets bottom seed');
$assert(in_array(PairingEngine::pairKey(2, 7), $firstRoundKeys, true), 'Swiss first round: second seed meets second-lowest seed');

$byeSwiss = PairingEngine::swiss([
    ['id' => 1, 'signature' => 'B1', 'points' => 2, 'rating' => 1800, 'byes' => 0],
    ['id' => 2, 'signature' => 'B2', 'points' => 1, 'rating' => 1700, 'byes' => 1],
    ['id' => 3, 'signature' => 'B3', 'points' => 1, 'rating' => 1600, 'byes' => 0],
]);
$assert((int) $byeSwiss['bye']['id'] === 3, 'Swiss bye: lowest score, then fewest previous byes, then lower rating');
$byeAvoidRepeat = PairingEngine::swiss([
    ['id' => 10, 'signature' => 'B10', 'points' => 0, 'rating' => 1900, 'byes' => 1],
    ['id' => 11, 'signature' => 'B11', 'points' => 2, 'rating' => 1600, 'byes' => 0],
    ['id' => 12, 'signature' => 'B12', 'points' => 3, 'rating' => 1500, 'byes' => 0],
]);
$assert((int) $byeAvoidRepeat['bye']['id'] === 11, 'Swiss bye: avoid a repeat bye before preferring a lower score');

$players = [];
foreach ([2400, 2200, 1800, 1600, 1400, 1200, 1000, 800] as $index => $rating) {
    $players[] = ['id' => $index + 1, 'points' => 0, 'rating' => $rating];
}
$firstRound = PairingEngine::dypPartners($players, [], true);
$history = [];
foreach ($firstRound as [$a, $b]) $history[] = PairingEngine::pairKey($a['id'], $b['id']);
$assert(in_array(PairingEngine::pairKey(1, 8), $history, true), 'MonsterDYP first round: highest rating with lowest');
$assert(in_array(PairingEngine::pairKey(2, 7), $history, true), 'MonsterDYP first round: second-highest with second-lowest');
$oppositePointPairs = PairingEngine::dypPartners([
    ['id' => 11, 'points' => 4, 'rating' => 1900],
    ['id' => 12, 'points' => 3, 'rating' => 1800],
    ['id' => 13, 'points' => 1, 'rating' => 1700],
    ['id' => 14, 'points' => 0, 'rating' => 1600],
], [], false);
$oppositeKeys = array_map(static fn($pair) => PairingEngine::pairKey($pair[0]['id'], $pair[1]['id']), $oppositePointPairs);
$assert(in_array(PairingEngine::pairKey(11, 14), $oppositeKeys, true), 'MonsterDYP: highest score pairs with lowest available score');
$assert(in_array(PairingEngine::pairKey(12, 13), $oppositeKeys, true), 'MonsterDYP: second-highest score pairs with second-lowest score');
for ($round = 2; $round <= 4; $round++) {
    foreach ($players as &$player) $player['points'] = (($player['id'] * $round) + $round) % 4;
    unset($player);
    $next = PairingEngine::dypPartners($players, $history, false);
    foreach ($next as [$a, $b]) {
        $key = PairingEngine::pairKey($a['id'], $b['id']);
        $assert(!in_array($key, $history, true), "MonsterDYP round {$round}: no teammate repeat");
        $history[] = $key;
    }
}

// End-to-end algorithm simulation: each round re-forms teams, then Swiss-pairs
// them while carrying forward the history of four-player match-ups.
$simPlayers = $players;
$partnerHistory = [];
$opponentHistory = [];
for ($round = 1; $round <= 5; $round++) {
    $formedTeams = PairingEngine::dypPartners($simPlayers, $partnerHistory, $round === 1);
    $teamItems = [];
    foreach ($formedTeams as $index => [$a, $b]) {
        $teamItems[] = [
            'id' => ($round * 100) + $index,
            'signature' => PairingEngine::pairKey($a['id'], $b['id']),
            'members' => [(int) $a['id'], (int) $b['id']],
            'points' => (($a['points'] ?? 0) + ($b['points'] ?? 0)) / 2,
            'rating' => (($a['rating'] ?? 1500) + ($b['rating'] ?? 1500)) / 2,
        ];
        $partnerHistory[] = PairingEngine::pairKey($a['id'], $b['id']);
    }
    $scheduled = PairingEngine::swiss($teamItems, $opponentHistory);
    $assert(count($scheduled['pairs']) === 2, "MonsterDYP round {$round}: all eight players are paired into two matches");
    foreach ($scheduled['pairs'] as [$teamA, $teamB]) {
        $key = PairingEngine::quartetKey($teamA['members'], $teamB['members']);
        $assert(!in_array($key, $opponentHistory, true), "MonsterDYP round {$round}: no four-player opponent match-up repeats");
        $opponentHistory[] = $key;
    }
    foreach ($simPlayers as &$player) {
        $player['points'] = (($player['id'] * ($round + 2)) + $round) % 5;
    }
    unset($player);
}

$equalWin = RatingEngine::matchDelta(1500, 1500, true, 24);
$equalLoss = RatingEngine::matchDelta(1500, 1500, false, 24);
$assert(abs($equalWin - 12.0) < 0.00001, 'equal teams: winner receives K/2');
$assert(abs($equalWin + $equalLoss) < 0.00001, 'ELO changes are zero-sum between teams');
$assert(RatingEngine::teamRating(1600, 1400) === 1500.0, 'team rating is the average of both player ratings');
$assert(RatingEngine::matchDelta(1800, 1500, true, 24) < 12.0, 'stronger winning team gains less than K/2');
$assert(RatingEngine::matchDelta(1800, 1500, false, 24) < 0.0, 'stronger losing team loses rating');

$assert(TournamentRules::canAddParticipants(true, true, false), 'random teams allow adding participants before team draw');
$assert(!TournamentRules::canAddParticipants(true, true, true), 'random teams lock participant list after team draw');
$assert(TournamentRules::canAddParticipants(true, false, true), 'fixed teams allow additional participants before round one');
$assert(!TournamentRules::canAddParticipants(false, false, false), 'completed or active tournament participants are locked');

// Result corrections are only safe until a later Swiss round has been generated.
$assert(PairingEngine::isResultEditable(2, 2, false), 'latest round result remains correctable');
$assert(!PairingEngine::isResultEditable(1, 2, false), 'earlier round result is locked after next round generation');
$assert(!PairingEngine::isResultEditable(2, 2, true), 'completed tournament results are locked');

// Christmas fallback names are stable per event and never replace personal nicknames.
$pool = TournamentRules::CHRISTMAS_NAMES;
$assert(count($pool) === 80 && count(array_unique($pool)) === 80, 'exactly 80 distinct Christmas nicknames');
$roster = [(object)['id'=>1,'player_id'=>101,'snapshot_nickname'=>'Knecht-Ruprecht']];
for ($i=2; $i<=85; $i++) $roster[] = (object)['id'=>$i,'player_id'=>100+$i,'snapshot_nickname'=>''];
$aliases = TournamentRules::eventAliases(51, $roster);
$assert($aliases[101] === 'Knecht-Ruprecht', 'existing personal nickname is preserved');
$assert(count($aliases) === 85 && count(array_unique($aliases)) === 85, 'generated aliases avoid personal names and remain unique beyond 80 participants');
$assert($aliases === TournamentRules::eventAliases(51, array_reverse($roster)), 'event aliases are stable regardless of display order');
$assert($aliases !== TournamentRules::eventAliases(52, $roster), 'different tournaments receive different pseudorandom distributions');
$assert($roster[1]->snapshot_nickname === '', 'generated alias does not modify participant snapshots');
$original = TournamentRules::eventAliases(51, array_slice($roster, 0, 10));
$assert(array_intersect_key($aliases, $original) === $original, 'new unnamed participants do not change existing aliases');

echo "All algorithm smoke tests passed.\n";
