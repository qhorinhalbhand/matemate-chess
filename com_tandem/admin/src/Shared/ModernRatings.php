<?php
declare(strict_types=1);

namespace Tandem\Component\Tandem\Administrator\Shared;

defined('_JEXEC') or die;

use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\Factory;

require_once __DIR__.'/OpenSkill.php';
require_once __DIR__.'/Glicko2.php';

/** Persistence boundary. All mutations run inside the caller's tournament or player transaction. */
final class ModernRatings
{
    private const SYSTEMS = ['openskill'=>'tandem_elo', 'glicko2'=>'chess960_elo'];
    private const VERSIONS = ['openskill'=>'Bradley-Terry Full / openskill.py 6.2.0 / PHP 1',
        'glicko2'=>'Glicko-2 / Glickman / PHP 1'];

    private static function config(string $system): array
    {
        $params = ComponentHelper::getParams('com_tandem');
        $read = static function(string $key, float $default, float $min, float $max) use ($params): float {
            $value = $params->get($key, $default);
            if (!is_numeric($value) || !is_finite((float)$value) || $value < $min || $value > $max) {
                throw new \InvalidArgumentException('Ungültiger Wertungsparameter '.$key);
            }
            return (float)$value;
        };
        $config = $system === 'openskill' ? [
            'beta'=>$read('os_beta',25/6,0.01,100), 'tau'=>$read('os_tau',25/300,0,10),
            'kappa'=>$read('os_kappa',0.0001,1e-9,1), 'max_sigma'=>$read('os_sigma',8.75,0.01,100),
            'threshold'=>$read('os_threshold',110,1,4000), 'scale'=>40, 'mu'=>25,
        ] : [
            'tau'=>$read('g2_tau',0.5,0.01,2), 'max_rd'=>$read('g2_max_rd',350,1,1000),
            'rd'=>$read('g2_rd',350,1,1000), 'volatility'=>$read('g2_volatility',0.06,0.0001,1),
            'threshold'=>$read('g2_threshold',110,1,4000),
        ];
        if (($config['rd'] ?? 0) > ($config['max_rd'] ?? 0)) throw new \InvalidArgumentException('Start-RD über maximaler RD.');
        return $config + ['days'=>$read('inactivity_days',90,1,3650), 'algorithm'=>self::VERSIONS[$system]];
    }

    private static function json(array $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR | JSON_PRESERVE_ZERO_FRACTION);
    }

    private static function decode(string $data): array
    {
        return json_decode($data,true,512,JSON_THROW_ON_ERROR);
    }

    private static function insert(string $table, array $data): void
    {
        $row = (object)$data;
        TandemService::db()->insertObject('#__tandem_'.$table,$row,'id');
    }

    private static function update(string $table, array $data): void
    {
        $row = (object)$data;
        TandemService::db()->updateObject('#__tandem_'.$table,$row,'id');
    }

    private static function normalize(array $state): array
    {
        if (isset($state['mu'])) {
            $state['rating'] = OpenSkill::toRating($state['mu']);
            $state['uncertainty'] = 40 * $state['sigma'];
        } else {
            $state['uncertainty'] = $state['rd'];
        }
        return $state;
    }

    /** Bootstrap only missing rows. A zero in the old Chess960 column meant no rating. */
    public static function initialize(object $player, bool $migration=false): void
    {
        $pid = (int)$player->id;
        $existing = $migration ? self::states([$pid]) : [];
        $now = Factory::getDate()->toSql();
        foreach (self::SYSTEMS as $system=>$field) {
            if (isset($existing[$pid][$system])) continue;
            $config = self::config($system);
            $rating = (float)$player->$field ?: 1500.0;
            $state = $system === 'openskill'
                ? ['mu'=>OpenSkill::toMu($rating),'sigma'=>$config['max_sigma']]
                : ['rating'=>$rating,'rd'=>$config['rd'],'volatility'=>$config['volatility']];
            $legacy = $migration && $system === 'openskill' ? TandemService::ratedMatchStats($pid,true) : [];
            $state += ['played'=>$legacy['played'] ?? 0,'initialized'=>$now,'last_played'=>$legacy['last_played'] ?? null,
                'updated'=>$now,'anchor'=>$legacy['last_played'] ?? $now];
            self::insert('ratings',['player_id'=>$pid,'system'=>$system,'revision'=>0,'reserved'=>0,
                'model'=>self::json(self::normalize($state))]);
        }
    }

    public static function states(array $playerIds): array
    {
        if (!$playerIds) return [];
        $ids = implode(',',array_map('intval',$playerIds));
        $rows = TandemService::db()->setQuery("SELECT * FROM #__tandem_ratings WHERE player_id IN ($ids)")->loadObjectList();
        $result = [];
        $settings = ComponentHelper::getParams('com_tandem');
        foreach ($rows as $row) {
            $state = self::decode($row->model);
            $key = $row->system === 'openskill' ? 'os_threshold' : 'g2_threshold';
            $state['provisional'] = $state['uncertainty'] > (float)$settings->get($key,110);
            $result[(int)$row->player_id][$row->system] = $state;
        }
        return $result;
    }

    public static function state(int $pid,string $system): array
    {
        return self::states([$pid])[$pid][$system] ?? throw new \RuntimeException('Wertung fehlt.');
    }

    public static function history(int $pid,bool $public): array
    {
        return TandemService::db()->setQuery('SELECT h.*, t.title FROM #__tandem_model_history h '
            .'LEFT JOIN #__tandem_tournaments t ON t.id=h.tournament_id WHERE h.player_id='.$pid
            .($public ? " AND t.published=1 AND t.status='completed'" : '').' ORDER BY h.id DESC')->loadObjectList();
    }

    private static function lock(int $pid,string $system): object
    {
        $db = TandemService::db();
        return $db->setQuery('SELECT * FROM #__tandem_ratings WHERE player_id='.$pid.' AND '
            .$db->quoteName('system').'='.$db->quote($system).' FOR UPDATE')->loadObject()
            ?: throw new \RuntimeException('Wertungsdatensatz fehlt.');
    }

    private static function record(object $row,array $before,array $after,array $params,?int $tid,int $games): void
    {
        $after['updated'] = Factory::getDate()->toSql();
        self::insert('model_history',['player_id'=>$row->player_id,'system'=>$row->system,'tournament_id'=>$tid,
            'before_state'=>self::json($before),'after_state'=>self::json($after),'parameters'=>self::json($params),
            'algorithm'=>$params['algorithm'],'change_value'=>$after['rating']-$before['rating'],
            'games'=>$games,'created'=>$after['updated']]);
        self::update('ratings',['id'=>$row->id,'reserved'=>0,'revision'=>(int)$row->revision+1,'model'=>self::json($after)]);
    }

    public static function edit(object $player,array $data): void
    {
        foreach (self::SYSTEMS as $system=>$field) {
            $reset = !empty($data[$system==='openskill'?'reset_tandem':'reset_chess960']);
            $change = isset($data[$field]) && (float)$data[$field] !== (float)$player->$field;
            if (!$reset && !$change) continue;
            $row = self::lock((int)$player->id,$system);
            if ($row->reserved) throw new \RuntimeException('Diese Wertung ist für ein laufendes Turnier reserviert.');
            $before = $after = self::decode($row->model);
            $config = self::config($system);
            if ($change) {
                $rating = (float)$data[$field];
                if (!is_finite($rating) || $rating < 100 || $rating > 5000) throw new \InvalidArgumentException('Wertung außerhalb des Bereichs 100–5000.');
                if ($system==='openskill') $after['mu'] = OpenSkill::toMu($rating);
                else $after['rating'] = $rating;
            }
            if ($reset) {
                if ($system==='openskill') $after['sigma'] = $config['max_sigma'];
                else $after['rd'] = $config['rd'];
                $after['anchor'] = Factory::getDate()->toSql();
            }
            self::record($row,$before,self::normalize($after),['algorithm'=>'manual','reset'=>$reset]+$config,null,0);
        }
    }

    /** Keep the new model aligned when a pre-upgrade K-factor event finishes. */
    public static function legacy(int $pid,float $rating,int $games): void
    {
        $row = self::lock($pid,'openskill');
        if ($row->reserved) throw new \RuntimeException('Zuerst das laufende OpenSkill-Turnier abschließen.');
        $state = self::decode($row->model);
        $state['mu'] = OpenSkill::toMu($rating);
        $state['played'] += $games;
        $state['anchor'] = $state['last_played'] = $state['updated'] = Factory::getDate()->toSql();
        self::update('ratings',['id'=>$row->id,'revision'=>(int)$row->revision+1,'model'=>self::json(self::normalize($state))]);
    }

    public static function freeze(object $t): void
    {
        $system = $t->rating_mode;
        if (!isset(self::SYSTEMS[$system])) return;
        $tid = (int)$t->id;
        $db = TandemService::db();
        $starts = $db->setQuery("SELECT * FROM #__tandem_rating_starts WHERE tournament_id=$tid")->loadObjectList();
        $config = $starts ? self::decode($starts[0]->parameters) : self::config($system);
        $existing = array_column($starts,'player_id');
        $ids = array_diff(array_column(TandemService::tournamentPlayers($tid),'player_id'),$existing);
        sort($ids,SORT_NUMERIC);
        $now = Factory::getDate()->toSql();
        foreach ($ids as $pid) {
            $row = self::lock((int)$pid,$system);
            if ($row->reserved) throw new \RuntimeException('Eine Person spielt bereits in einem laufenden Wertungsturnier derselben Disziplin.');
            $state = self::decode($row->model);
            $elapsed = strtotime($now.' UTC') - strtotime($state['anchor'].' UTC');
            $periods = $state['last_played'] ? max(0.0,$elapsed / (86400 * $config['days']) - 1) : 0.0;
            $state = $system === 'openskill' ? OpenSkill::inactivity($state,$periods,$config)
                : Glicko2::inactivity($state,$periods,$config);
            self::insert('rating_starts',['tournament_id'=>$tid,'player_id'=>$pid,'system'=>$system,
                'revision'=>$row->revision,'before_state'=>self::json(self::normalize($state)),
                'parameters'=>self::json($config)]);
            self::update('ratings',['id'=>$row->id,'reserved'=>$tid]);
        }
    }

    public static function cancel(int $tid): void
    {
        $db = TandemService::db();
        $db->setQuery("UPDATE #__tandem_ratings SET reserved=0 WHERE reserved=$tid")->execute();
        $db->setQuery("DELETE FROM #__tandem_rating_starts WHERE tournament_id=$tid")->execute();
    }

    public static function finish(object $t): void
    {
        $tid = (int)$t->id;
        $system = $t->rating_mode;
        $db = TandemService::db();
        $starts = $db->setQuery("SELECT * FROM #__tandem_rating_starts WHERE tournament_id=$tid ORDER BY player_id")->loadObjectList();
        $participants = array_column(TandemService::tournamentPlayers($tid),null,'player_id');
        if (!$starts || count($starts)!==count($participants)) throw new \RuntimeException('Unvollständige Wertungsdaten.');
        $config = self::decode($starts[0]->parameters);
        $rows = $before = [];
        foreach ($starts as $start) {
            $pid = (int)$start->player_id;
            $row = self::lock($pid,$system);
            if (!isset($participants[$pid]) || (int)$row->reserved!==$tid || (int)$row->revision!==(int)$start->revision
                || $start->system!==$system || $start->parameters!==$starts[0]->parameters || $config['algorithm']!==self::VERSIONS[$system]) {
                throw new \RuntimeException('Wertungsstand oder Algorithmus hat sich geändert. Abschluss abgebrochen.');
            }
            $rows[$pid] = $row;
            $before[$pid] = self::decode($start->before_state);
        }
        $after = $system==='openskill' ? self::tandem($t,$before,$config) : self::chess960($tid,$before,$config);
        foreach ($rows as $pid=>$row) {
            $games = $after[$pid]['played'] - $before[$pid]['played'];
            if (!$games) {
                self::update('ratings',['id'=>$row->id,'reserved'=>0]);
                continue;
            }
            self::record($row,$before[$pid],$after[$pid],$config,$tid,$games);
            $rating = $after[$pid]['rating'];
            $now = Factory::getDate()->toSql();
            // Compatibility projections only. The next calculation reads the full model JSON.
            self::update('players',['id'=>$pid,self::SYSTEMS[$system]=>$system==='openskill'?round($rating,2):max(0,round($rating)),'modified'=>$now]);
            if ($system==='openskill') {
                $old = $before[$pid]['rating'];
                self::update('tournament_players',['id'=>$participants[$pid]->id,'elo_before'=>$old,'elo_after'=>$rating,'elo_change'=>$rating-$old]);
                self::insert('rating_history',['player_id'=>$pid,'tournament_id'=>$tid,'value_before'=>$old,
                    'value_after'=>$rating,'change_value'=>$rating-$old,'source_type'=>'openskill','created'=>$now]);
            }
        }
    }

    private static function played(array $state,?string $time): array
    {
        ++$state['played'];
        $state['last_played'] = max($state['last_played'] ?? '',$time ?: Factory::getDate()->toSql());
        $state['anchor'] = $state['last_played'];
        return self::normalize($state);
    }

    private static function chess960(int $tid,array $start,array $config): array
    {
        $games = [];
        $after = $start;
        foreach (TandemService::singleGames($tid) as $game) {
            $score = match($game->result) {'white'=>1.0,'black'=>0.0,'draw'=>0.5,default=>null};
            if ($score===null) continue;
            $white = (int)$game->white_id;
            $black = (int)$game->black_id;
            if ($white===$black || !isset($start[$white],$start[$black])) throw new \RuntimeException('Ungültige Chess960-Paarung.');
            foreach ([[$white,$black,$score],[$black,$white,1-$score]] as [$pid,$opponent,$points]) {
                $games[$pid][] = ['score'=>$points,'rating'=>$start[$opponent]['rating'],'rd'=>$start[$opponent]['rd']];
                $after[$pid] = self::played($after[$pid],$game->reported_at);
            }
        }
        foreach ($games as $pid=>$results) {
            $after[$pid] = self::normalize(Glicko2::rate($after[$pid],$results,$config));
        }
        return $after;
    }

    private static function tandem(object $t,array $states,array $config): array
    {
        $tid = (int)$t->id;
        $seen = [];
        foreach (TandemService::matches($tid) as $m) {
            if ($m->forfeit) continue;
            $a = [(int)$m->t1p1,(int)$m->t1p2];
            $b = [(int)$m->t2p1,(int)$m->t2p2];
            $winner = (int)$m->winner_team_id;
            if (!in_array($winner,[(int)$m->team1_id,(int)$m->team2_id],true)) throw new \RuntimeException('Ungültiger Sieger.');
            $before = $after = [];
            foreach (array_merge($a,$b) as $pid) {
                if (!isset($states[$pid]) || isset($seen[$m->round_no][$pid])) throw new \RuntimeException('Ungültige oder doppelte Tandembesetzung.');
                $seen[$m->round_no][$pid] = true;
                $before[$pid] = $states[$pid];
            }
            $won = $winner===(int)$m->team1_id;
            $result = OpenSkill::rate([$states[$a[0]],$states[$a[1]]],[$states[$b[0]],$states[$b[1]]],$won,$config);
            foreach (['a'=>$a,'b'=>$b] as $side=>$ids) {
                foreach ($ids as $i=>$pid) $states[$pid] = $after[$pid] = self::played($result[$side][$i],$m->reported_at);
            }
            self::insert('predictions',['tournament_id'=>$tid,'match_id'=>$m->id,'round_no'=>$m->round_no,
                'played_at'=>$m->reported_at ?: Factory::getDate()->toSql(),'probability_a'=>$result['probability'],
                'probability_b'=>1-$result['probability'],'details'=>self::json([
                    'a'=>$a,'b'=>$b,'aWon'=>$won,'before'=>$before,'after'=>$after,'parameters'=>$config,
                    'format'=>$t->format,'event_date'=>$t->event_date,'event_time'=>$t->event_time ?? null,'round_id'=>$m->round_id,
                    'time_control'=>$t->time_control ?? null,'timestamp_source'=>$m->reported_at?'reported_at':'finalization',
                ])]);
        }
        return $states;
    }
}
