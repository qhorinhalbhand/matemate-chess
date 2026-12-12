"""Development only: pip install openskill==6.2.0; python tests/openskill-reference.py [php]"""
import json
import random
import subprocess
import sys
from importlib.metadata import version
from pathlib import Path

from openskill.models import BradleyTerryFull

if version("openskill") != "6.2.0":
    raise RuntimeError("Reference fixtures require openskill==6.2.0")

rng = random.Random(960)
cases = []
expected = []
for index in range(512):
    config = {} if index % 2 == 0 else {"beta": 3.2, "tau": 0.1, "kappa": 1e-5}
    model = BradleyTerryFull(**config)
    players = [{"mu": rng.uniform(-5, 65), "sigma": rng.uniform(0.5, 8.75)} for _ in range(4)]
    if index < 2:
        players = [{"mu": 25.0, "sigma": 8.75}] * 4
    a_won = index % 4 < 2
    cases.append([players[:2], players[2:], a_won, config or []])
    teams = [[model.rating(**p) for p in team] for team in cases[-1][:2]]
    probability = model.predict_win(teams)[0]
    updated = model.rate(teams, ranks=[1, 2] if a_won else [2, 1])
    expected.append([probability] + [v for team in updated for p in team for v in (p.mu, p.sigma)])

driver = r"""
require 'com_matemate/admin/src/Shared/OpenSkill.php';
foreach (json_decode(stream_get_contents(STDIN), true, 512, JSON_THROW_ON_ERROR) as $case) {
    $out = \MateMate\Component\MateMate\Administrator\Shared\OpenSkill::rate(...$case);
    $row = [$out['probability']];
    foreach (array_merge($out['a'], $out['b']) as $player) {
        array_push($row, $player['mu'], $player['sigma']);
    }
    $rows[] = $row;
}
echo json_encode($rows, JSON_THROW_ON_ERROR);
"""
actual = json.loads(subprocess.run(
    [sys.argv[1] if len(sys.argv) > 1 else "php", "-r", driver],
    cwd=Path(__file__).resolve().parents[1], input=json.dumps(cases),
    text=True, capture_output=True, check=True,
).stdout)

maximum = 0.0
for index, (row, reference) in enumerate(zip(actual, expected, strict=True)):
    for x, y in zip(row, reference, strict=True):
        if not abs(x - y) <= 1e-10:
            raise AssertionError((index, x, y))
        maximum = max(maximum, abs(x - y))
print(f"OpenSkill.py 6.2.0, {len(actual)} matches x 9 values, max absolute error {maximum:.3g}")
