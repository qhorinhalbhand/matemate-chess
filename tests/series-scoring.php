<?php
define('_JEXEC', 1);
require __DIR__.'/../com_matemate/admin/src/Shared/SeriesScoring.php';

use MateMate\Component\MateMate\Administrator\Shared\SeriesScoring as Scoring;

function expectSame($expected, $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(var_export([$expected, $actual], true));
    }
}

$events = [];
for ($event = 1; $event <= 10; $event++) {
    $events[$event] = [1 => $event];
}
$settings = Scoring::settings('10', '4', '2', implode(',', range(15, 1)));
$row = Scoring::standings($settings, $events)[1];
expectSame(75, $row['placement']);
expectSame(20, $row['attendance']);
expectSame(95, $row['total']);
expectSame(false, $row['events'][7]['counted']);
expectSame(30, Scoring::standings($settings, [1 => [1 => 1], 2 => [1 => 5]])[1]['total']);

$single = Scoring::settings(1, 0, 0, implode(',', range(15, 1)));
$rows = Scoring::standings($single, [3 => [10 => 1, 20 => 2, 30 => 15, 40 => 16]]);
expectSame([15, 14, 1, 1], array_column($rows, 'total'));
expectSame([1, 2, 3, 3], array_column($rows, 'rank'));
expectSame(4, Scoring::standings(Scoring::settings(2, 0, 1, '8,3'), [1 => [5 => 4]])[5]['total']);
foreach ([[1, 1, 0, '15'], [3, 2, 0, '15'], [0, 0, 0, '15'], [2, '0.5', 0, '15'], [2, 0, -1, '15'], [1, 0, 0, '1,2']] as $invalid) {
    try {
        Scoring::settings(...$invalid);
        throw new RuntimeException('Invalid settings accepted');
    } catch (InvalidArgumentException $expected) {
    }
}
echo "Series scoring passed\n";
