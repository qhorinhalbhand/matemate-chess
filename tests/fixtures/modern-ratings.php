<?php
// Included by rating-service.php. Exercise the service with real transactions in SQLite.
use Joomla\CMS\Component\ComponentHelper;
use Tandem\Component\Tandem\Administrator\Shared\ModernRatings as M;
use Tandem\Component\Tandem\Administrator\Shared\TandemService as S;

(static function () use ($db): void {
    $previous = ComponentHelper::$params;
    $players = static function (int $count): array {
        static $serial = 0;
        ComponentHelper::$params = [];
        $pool = [];
        for ($i = 0; $i < $count; ++$i) {
            $pool[] = S::savePlayer([
                'first_name' => 'Model' . ++$serial, 'last_name' => 'Fixture', 'active' => 1,
                'dwz' => 1370, 'elo' => 1430, 'rapid_elo' => 1280, 'blitz_elo' => 1350,
                'tandem_elo' => 1500, 'chess960_elo' => 1500,
            ]);
        }
        return $pool;
    };
    $event = static function (array $pool, string $format, int $rounds = 1, bool $rated = true, bool $public = true): int {
        $single = $format === 'single_swiss';
        $tid = S::createTournament([
            'title' => 'Model test', 'event_date' => '2026-12-06', 'format' => $format,
            'discipline' => $single ? '960' : 'tandem', 'rounds' => $rounds, 'published' => (int) $public,
            'rating_mode' => $rated ? ($single ? 'glicko2' : 'openskill') : 'unrated',
        ], 1);
        S::addParticipants($tid, $pool);
        if ($format === 'swiss_fixed') {
            foreach (array_chunk($pool, 2) as [$one, $two]) {
                S::createFixedTeam($tid, $one, $two);
            }
        }
        return $tid;
    };
    $edit = static function (int $id, array $fields): void {
        S::savePlayer($fields + (array) S::player($id), $id);
    };
    $rejects = static function (callable $action): bool {
        try {
            $action();
            return false;
        } catch (RuntimeException $error) {
            if (str_contains($error->getMessage(), ' SQL: ')) {
                throw $error;
            }
            return true;
        }
    };

    check('Migration backfills missing models once and keeps legacy results and manual ratings', static function () use ($players, $db, $edit) {
        $pool = $players(4);
        $id = $pool[0];
        $legacy = oldEvent($pool, [true, false]);
        $db->sql('DELETE FROM #__tandem_ratings WHERE player_id=?', [$id]);
        $db->sql('UPDATE #__tandem_players SET tandem_elo=1680, chess960_elo=1730 WHERE id=?', [$id]);
        M::initialize(S::player($id), true);
        $team = M::state($id, 'openskill');
        if ($team['rating'] != 1680 || $team['played'] != 2 || M::state($id, 'glicko2')['rating'] != 1730) return false;
        $edit($id, ['tandem_elo' => 1740]);
        M::initialize(S::player($id), true);
        ComponentHelper::$params = ['os_threshold' => 350, 'g2_threshold' => 110];
        return M::state($id, 'openskill')['rating'] == 1740 && !M::state($id, 'openskill')['provisional']
            && M::state($id, 'glicko2')['provisional'] && count(S::matches($legacy)) === 2;
    });

    check('OpenSkill fixed teams publish once, ignore penalties and preserve independent ratings', static function () use ($players, $event, $edit, $rejects) {
        $pool = $players(4);
        $tid = $event($pool, 'swiss_fixed');
        S::nextRound($tid);
        $m = S::matches($tid)[0];
        $id = (int) $m->t1p1;
        $other = M::state($id, 'glicko2');
        $before = M::state($id, 'openskill');
        S::addPointAdjustment($tid, $id, -1, 'Penalty', 1);
        S::setMatchResult((int) $m->id, (int) $m->team1_id, 1, true, $tid);
        if (M::state($id, 'openskill') !== $before || M::history($id, false)) return false;
        S::finalizeTournament($tid);
        $after = M::state($id, 'openskill');
        if ($after['rating'] <= 1500 || $after['rating'] !== M::state((int) $m->t1p2, 'openskill')['rating']
            || $after['uncertainty'] >= 350 || $after['played'] != 1 || !$after['last_played']
            || !$rejects(fn() => S::finalizeTournament($tid)) || $after !== M::state($id, 'openskill')) return false;
        $history = M::history($id, true);
        if (count($history) !== 1 || $history[0]->system !== 'openskill' || $history[0]->tournament_id != $tid
            || !$history[0]->algorithm || $history[0]->games != 1) return false;
        S::setTournamentFlag($tid,'published',0);
        if (S::ratingHistory($id) || M::history($id,true)) return false;
        S::setTournamentFlag($tid,'published',1);
        $row = $history[0];
        $start = json_decode($row->before_state, true, 512, JSON_THROW_ON_ERROR);
        $end = json_decode($row->after_state, true, 512, JSON_THROW_ON_ERROR);
        if ($start['rating'] != 1500 || $start['uncertainty'] != 350 || abs($end['mu'] - $after['mu']) > 1e-8) return false;
        $edit($id, ['tandem_elo' => 1700]);
        $corrected = M::state($id, 'openskill');
        if ($corrected['mu'] != 30 || $corrected['played'] != 1 || $corrected['sigma'] !== $after['sigma']) return false;
        $edit($id, ['reset_tandem' => 1]);
        $p = S::player($id);
        return M::state($id, 'openskill')['uncertainty'] == 350 && M::state($id, 'glicko2') === $other
            && $p->dwz == 1370 && $p->elo == 1430 && $p->blitz_elo == 1350 && $p->rapid_elo == 1280
            && M::history($id, true)[0]->after_state === $row->after_state;
    });

    check('DYP byes do not count and a failed prediction insert rolls back publication', static function () use ($players, $event, $db) {
        $pool = $players(5);
        $tid = $event($pool, 'monster_dyp', 2);
        $counts = array_fill_keys($pool, 0);
        $matches = [];
        for ($i = 0; $i < 2; ++$i) {
            $rid = S::nextRound($tid);
            $m = S::matches($tid, $rid)[0];
            $matches[] = (int) $m->id;
            foreach ([$m->t1p1, $m->t1p2, $m->t2p1, $m->t2p2] as $id) ++$counts[$id];
            S::setMatchResult((int) $m->id, (int) $m->team1_id, 1, true, $tid);
        }
        $db->sql('CREATE TRIGGER fail_second BEFORE INSERT ON #__tandem_predictions WHEN NEW.match_id = ' . $matches[1]
            . " BEGIN SELECT RAISE(ABORT, 'prediction failure'); END");
        try {
            S::finalizeTournament($tid);
            return false;
        } catch (RuntimeException $error) {
            if (!str_contains($error->getMessage(), 'prediction failure')) throw $error;
        } finally {
            $db->sql('DROP TRIGGER fail_second');
        }
        $predictions = fn() => $db->sql('SELECT * FROM #__tandem_predictions WHERE tournament_id=? ORDER BY match_id', [$tid])['rows'];
        if ($predictions() || S::tournament($tid)->status !== 'active') return false;
        foreach ($pool as $id) {
            if (M::state($id, 'openskill')['played'] || M::history($id, false)) return false;
        }
        S::finalizeTournament($tid);
        foreach ($counts as $id => $count) {
            if (M::state($id, 'openskill')['played'] != $count) return false;
        }
        $rows = $predictions();
        return array_column($rows, 'match_id') == $matches && $rows[0]['probability_a'] == 0.5
            && abs($rows[1]['probability_a'] + $rows[1]['probability_b'] - 1) < 1e-9;
    });

    check('Chess960 period handles pause, late entry, forfeit, bye and private history', static function () use ($players, $event, $edit) {
        [$a, $b, $c, $d, $e, $f] = $players(6);
        $tid = $event([$a, $b, $c, $d, $e], 'single_swiss', 2, true, false);
        S::nextRound($tid, false, 0, 'manual', [[$a, $b], [$c, $d]], $e);
        foreach (S::singleGames($tid) as $game) {
            S::setSingleResult($tid, (int) $game->id, $game->white_id == $a ? 'white' : 'white_forfeit', '', 1, true);
        }
        S::setParticipantActive($tid, $a, false, 1);
        $edit($f, ['chess960_elo' => 1800]);
        S::addParticipants($tid, [$f], 1);
        S::nextRound($tid, false, 1, 'manual', [[$b, $f], [$e, $c]], $d);
        foreach (S::singleGames($tid) as $game) {
            if ($game->result === null) S::setSingleResult($tid, (int) $game->id, 'draw', '', 1, true);
        }
        if (M::state($a, 'glicko2')['played'] || M::state($b, 'glicko2')['played']) return false;
        S::finalizeTournament($tid);
        foreach ([$a => 1, $b => 2, $c => 1, $d => 0, $e => 1, $f => 1] as $id => $count) {
            if (M::state($id, 'glicko2')['played'] != $count || M::history($id, true)) return false;
        }
        $history = array_values(array_filter(M::history($f, false), fn($h) => $h->tournament_id == $tid));
        if (count($history) !== 1 || json_decode($history[0]->before_state, true)['rating'] != 1800
            || M::history($d, false) || M::history($b, false)[0]->games != 2) return false;
        $after = M::state($a, 'glicko2');
        if ($after['rd'] >= 350 || $after['rating'] <= 1500) return false;
        $site = new \Tandem\Component\Tandem\Site\Service\SiteRenderer();
        $change = 'Chess960-ELO: 1500 → '.round($after['rating']).' (+'.round($after['rating']-1500).')';
        if (str_contains($site->render('player',$a),$change)) return false;
        S::setTournamentFlag($tid,'published',1);
        if (!str_contains($site->render('player',$a),$change)) return false;
        $edit($a, ['chess960_elo' => 1640]);
        $corrected = M::state($a, 'glicko2');
        if ($corrected['rating'] != 1640 || $corrected['rd'] !== $after['rd'] || $corrected['volatility'] !== $after['volatility']) return false;
        $edit($a, ['reset_chess960' => 1]);
        return M::state($a, 'glicko2')['rd'] == 350 && M::state($a, 'openskill')['rating'] == 1500;
    });

    check('Reservations reject same-discipline starts and manual edits, then release on completion', static function () use ($players, $event, $edit, $rejects) {
        $pool = $players(4);
        $first = $event($pool, 'monster_dyp');
        $second = $event($pool, 'monster_dyp');
        $other = $event($pool, 'single_swiss');
        S::nextRound($first);
        if (!$rejects(fn() => S::nextRound($second)) || S::rounds($second)
            || !$rejects(fn() => $edit($pool[0], ['tandem_elo' => 1900]))
            || M::state($pool[0], 'openskill')['rating'] != 1500) return false;
        S::nextRound($other);
        foreach (S::singleGames($other) as $g) S::setSingleResult($other, (int) $g->id, 'draw', '', 1, true);
        S::finalizeTournament($other);
        foreach ([$first, $second] as $tid) {
            if ($tid === $second) S::nextRound($tid);
            $m = S::matches($tid)[0];
            S::setMatchResult((int) $m->id, (int) $m->team1_id, 1, true, $tid);
            S::finalizeTournament($tid);
        }
        return M::state($pool[0], 'openskill')['played'] == 2 && M::state($pool[0], 'glicko2')['played'] == 1;
    });

    check('Stale Chess960 revision aborts the entire rating period', static function () use ($players, $event, $db, $rejects) {
        $pool = $players(4);
        $tid = $event($pool, 'single_swiss');
        S::nextRound($tid);
        foreach (S::singleGames($tid) as $g) S::setSingleResult($tid, (int) $g->id, 'white', '', 1, true);
        $db->sql("UPDATE #__tandem_ratings SET revision = revision + 1 WHERE player_id=? AND system='glicko2'", [$pool[3]]);
        if (!$rejects(fn() => S::finalizeTournament($tid)) || S::tournament($tid)->status !== 'active') return false;
        foreach ($pool as $id) {
            if (M::state($id, 'glicko2')['played'] || M::history($id, false)) return false;
        }
        return true;
    });

    check('An OpenSkill settings change affects only subsequent tournaments', static function () use ($players, $event) {
        $winnerRatings = [];
        foreach ([[4, 4], [4, 8], [8, 8]] as [$atStart, $atEnd]) {
            $pool = $players(4);
            ComponentHelper::$params = ['os_beta' => $atStart];
            $tid = $event($pool, 'monster_dyp');
            S::nextRound($tid);
            ComponentHelper::$params = ['os_beta' => $atEnd];
            $m = S::matches($tid)[0];
            S::setMatchResult((int) $m->id, (int) $m->team1_id, 1, true, $tid);
            S::finalizeTournament($tid);
            $winnerRatings[] = M::state((int) $m->t1p1, 'openskill')['rating'];
        }
        return $winnerRatings[0] === $winnerRatings[1] && $winnerRatings[1] > $winnerRatings[2];
    });

    check('Unrated DYP and Chess960 leave all model state and history untouched', static function () use ($players, $event) {
        $pool = $players(4);
        $states = fn() => array_map(fn($id) => [M::state($id, 'openskill'), M::state($id, 'glicko2'), M::history($id, false)], $pool);
        $before = $states();
        foreach (['monster_dyp', 'single_swiss'] as $format) {
            $tid = $event($pool, $format, 1, false);
            S::nextRound($tid);
            if ($format === 'single_swiss') {
                foreach (S::singleGames($tid) as $g) S::setSingleResult($tid, (int) $g->id, 'black', '', 1, true);
            } else {
                $m = S::matches($tid)[0];
                S::setMatchResult((int) $m->id, (int) $m->team2_id, 1, true, $tid);
            }
            S::finalizeTournament($tid);
        }
        return $before === $states();
    });
    check('Swiss seeding uses the selected discipline rating, including classic ELO', static function () use ($players, $edit) {
        $ids = $players(5);
        foreach (['dwz','elo','rapid_elo','blitz_elo','chess960_elo'] as $i=>$field) $edit($ids[$i],[$field=>800]);
        foreach (['classic','classic','rapid','blitz','960'] as $i=>$discipline) {
            $id = S::createTournament(['title'=>'Swiss seeds','format'=>'single_swiss','discipline'=>$discipline,
                'pairing_source'=>$i===1?'elo':'dwz','rating_mode'=>'unrated'],1);
            S::addParticipants($id,$ids);
            $round = S::nextRound($id);
            if ((int)S::individualByes($round)[0]->player_id !== $ids[$i]) return false;
        }
        return true;
    });

    check('New fractional Chess960 rating is preserved independently of the integer compatibility field', static function () {
        $pid=S::savePlayer(['first_name'=>'Precise','last_name'=>'Test','active'=>1,'chess960_elo'=>1678.875]);
        return M::state($pid,'glicko2')['rating']===1678.875 && S::player($pid)->chess960_elo==1679;
    });

    check('Inactivity is applied once at entry and Glicko-2 uses the frozen period settings', static function () use ($players,$event,$db) {
        $ids=$players(4);
        $pid=$ids[0];
        $s=M::state($pid,'glicko2');
        unset($s['provisional']);
        $s['rd']=$s['uncertainty']=100;
        $s['last_played']=$s['anchor']='2026-06-09 12:00:00';
        $db->sql("UPDATE #__tandem_ratings SET model=? WHERE player_id=? AND system='glicko2'",[json_encode($s),$pid]);
        $tid=$event($ids,'single_swiss');
        ComponentHelper::$params=['g2_tau'=>0.45];
        S::nextRound($tid);
        ComponentHelper::$params=['g2_tau'=>1.0,'inactivity_days'=>10];
        foreach(S::singleGames($tid) as $g) S::setSingleResult($tid,(int)$g->id,'draw','',1,true);
        S::finalizeTournament($tid);
        $h=M::history($pid,false)[0];
        $initial=json_decode($h->before_state,true);
        $params=json_decode($h->parameters,true);
        return abs($initial['rd']-sqrt(100**2+(173.7178*0.06)**2))<1e-8 && $initial['rating']==1500
            && $params['tau']==0.45 && $params['days']==90;
    });

    ComponentHelper::$params = $previous;
})();
