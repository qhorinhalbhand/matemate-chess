<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Factory;
require_once __DIR__.'/Rotation.php';



/** Persistence boundary for individual tandem formats. All writes use the tournament lock. */
trait TandemRotation
{
    public const ROTATIONS = [
        'rotation_random'=>'random', 'monster_classic'=>'classic', 'monster_balanced'=>'balanced',
        'monster_dyp'=>'swiss', 'monster_whist'=>'whist',
    ];

    private static function rotationSettings(string $format,array $data): array
    {
        if (isset(self::ROTATIONS[$format]) && !empty($data['ko_rules'])) {
            throw new \InvalidArgumentException('Bei wechselnden Partnern ist keine Ausscheidungsphase möglich.');
        }
        $value=(string)($data['bye_points']??'');
        if ($value==='') $value=str_starts_with($format,'monster_')?'0.5':'1';
        if (!in_array($value,['0','0.5','1'],true)) throw new \InvalidArgumentException('Ungültige Freilospunkte.');
        return ['bye_points'=>(float)$value,'shortened'=>!empty($data['whist_short']),
            'allow_repeats'=>!empty($data['allow_repeats'])];
    }

    public static function rotationConfig(object $t): array
    {
        return json_decode($t->rotation_config??'{}',true,512,JSON_THROW_ON_ERROR);
    }

    public static function byeValue(object $t): float
    {
        return self::rotationConfig($t)['bye_points']??1.0;
    }

    /** Independent snapshots, including for unrated events. Rated starts include inactivity. */
    private static function freezeRotation(object $t): void
    {
        $tid=(int)$t->id;
        $config=self::rotationConfig($t);
        $config['model']??='Bradley-Terry Full / normal CDF v1';
        $config['parameters']??=ModernRatings::config('openskill');
        $ids=array_diff(array_column(self::tournamentPlayers($tid),'player_id'),array_keys($config['states']??[]));
        $states=ModernRatings::states($ids);
        if ($t->rating_mode==='openskill') {
            foreach (self::db()->setQuery("SELECT * FROM #__matemate_rating_starts WHERE tournament_id=$tid")->loadObjectList() as $row) {
                $states[$row->player_id]['openskill']=json_decode($row->before_state,true,512,JSON_THROW_ON_ERROR);
                $config['parameters']=json_decode($row->parameters,true,512,JSON_THROW_ON_ERROR);
            }
        }
        foreach ($ids as $id) {
            $state=$states[$id]['openskill']??throw new \RuntimeException('OpenSkill-Ausgangswertung fehlt.');
            $config['states'][$id]=['mu'=>$state['mu'],'sigma'=>$state['sigma'],'rating'=>$state['rating']];
        }
        $t->rotation_config=json_encode($config,JSON_THROW_ON_ERROR);
        self::update('tournaments',(object)['id'=>$tid,'rotation_config'=>$t->rotation_config]);
    }

    private static function splitMatch(object $m): array
    {
        return [[(int)$m->t1p1,(int)$m->t1p2],[(int)$m->t2p1,(int)$m->t2p2]];
    }

    public static function rotationHistory(int $tid,array $rounds,bool $playedOnly=false): array
    {
        $history=[];
        foreach ($rounds as $r) {
            $history[$r->id]=['matches'=>[], 'byes'=>array_map('intval',array_column(self::individualByes($r->id),'player_id')),
                'log'=>json_decode($r->pairing_log??'{}',true)];
        }
        foreach (self::matches($tid) as $m) {
            if ($playedOnly && (!$m->winner_team_id || $m->forfeit)) continue;
            $history[$m->round_id]['matches'][]=self::splitMatch($m);
        }
        return array_values($history);
    }

    private static function drawRotation(object $t,array $rounds): int
    {
        $tid=(int)$t->id;
        if (!$rounds) self::freezeRotation($t);
        $options=self::rotationConfig($t);
        $mode=self::ROTATIONS[$t->format];
        $points=self::playerPoints($tid);
        $players=[];
        foreach (self::activeParticipants($tid) as $p) {
            $id=(int)$p->player_id;
            $players[$id]=$options['states'][$id]+['points'=>$points[$id]??0];
            if (isset($p->seed_rating)) $players[$id]['rating']=(float)$p->seed_rating;
        }
        if (count($players)<4) throw new \RuntimeException('Mindestens vier aktive Teilnehmer erforderlich.');
        $history=self::rotationHistory($tid,$rounds);
        if ($mode==='swiss') {
            $ranks=$ratings=[];
            foreach (self::rotationStandings($t,Ranking::config($t)['active']) as $row) {
                $id=(int)$row->player->player_id;
                $ranks[$id]=$row->rank;
                $ratings[$id]=(float)$row->player->entry_elo;
            }
        }
        $start=count($history)+1;
        $end=$start;
        $changes=['id'=>$tid,'status'=>'active','modified'=>Factory::getDate()->toSql()];
        if ($mode==='whist') {
            $end=$options['shortened']?(int)$t->rounds:Rotation::whistRounds(count($players));
            $options['rounds']=$end;
            $options['manual']=true;
            $ids=json_decode($t->rr_start_order??'[]',true);
            if (!$ids) {
                $ids=array_keys($players);
                shuffle($ids);
            }
            if (count(array_unique($ids))!==count($players) || array_diff($ids,array_keys($players))) {
                throw new \RuntimeException('Startnummern nach Teilnehmeränderung neu vergeben.');
            }
            $players=array_replace(array_flip($ids),$players);
            $changes+=['rounds'=>$end,'rr_start_order'=>json_encode($ids,JSON_THROW_ON_ERROR)];
        }
        for ($r=$start;$r<=$end;$r++) {
            $draw=Rotation::draw($mode,$players,$history,$r,$options);
            if ($mode==='swiss') {
                $draw['matches']=DrawScores::monster($draw['matches'],$points,$ranks,$ratings);
            }
            $history[]=$draw;
            $rid=self::insert('rounds',(object)['tournament_id'=>$tid,'round_no'=>$r,'status'=>'open',
                'draw_scores'=>json_encode($points,JSON_THROW_ON_ERROR),
                'created'=>$changes['modified'],'pairing_log'=>json_encode($draw['log'],JSON_THROW_ON_ERROR)]);
            $first??=$rid;
            $row=['tournament_id'=>$tid,'round_id'=>$rid];
            foreach ($draw['byes'] as $pid) self::insert('individual_byes',(object)($row+['player_id'=>$pid]));
            foreach ($draw['matches'] as $index=>$match) {
                $teams=[];
                foreach ($match as [$a,$b]) {
                    $teams[]=self::insert('teams',(object)($row+['team_name'=>'','player1_id'=>$a,'player2_id'=>$b,
                        'team_rating'=>($players[$a]['rating']+$players[$b]['rating'])/2,'signature'=>PairingEngine::pairKey($a,$b)]));
                }
                self::insert('matches',(object)($row+['match_no'=>$index+1,'team1_id'=>$teams[0],'team2_id'=>$teams[1],'note'=>'']));
            }
        }
        self::update('tournaments',(object)$changes);
        return $first;
    }

    private static function rotationStandings(object $t,array $criteria): array
    {
        $tid=(int)$t->id;
        $config=self::rotationConfig($t);
        $states=$config['states']??[];
        $points=self::playerPoints($tid);
        $stats=[];
        foreach (self::tournamentPlayers($tid) as $p) {
            $id=(int)$p->player_id;
            $stats[$id]=(object)['player'=>$p,'points'=>$points[$id],'buchholz'=>0.0,'sb'=>0.0,'played'=>0,
                'wins'=>0,'played_wins'=>0,'rating'=>$states[$id]['rating']??(float)$p->entry_elo,
                'partner_buchholz'=>null,'partner_rating'=>null,'opponent_rating'=>null,'win_rate'=>null,
                'expected'=>null,'overperformance'=>null,'name'=>trim($p->snapshot_first.' '.$p->snapshot_last),
                'nickname'=>$p->snapshot_nickname];
        }
        foreach (self::matches($tid) as $m) {
            if (!$m->winner_team_id) continue;
            [$a,$b]=self::splitMatch($m);
            if ((int)$m->winner_team_id===(int)$m->team2_id) [$a,$b]=[$b,$a];
            foreach ($a as $id) $stats[$id]->wins++;
            if ($m->forfeit) continue;
            $probability=null;
            if ($states) {
                $probability=OpenSkill::rate([$states[$a[0]],$states[$a[1]]],[$states[$b[0]],$states[$b[1]]],
                    true,$config['parameters'])['probability'];
            }
            foreach ([$a,$b] as $side=>$team) {
                [$x,$y]=$side?$a:$b;
                foreach ($team as $index=>$id) {
                    $row=$stats[$id];
                    $row->played++;
                    $row->played_wins+=(int)!$side;
                    $opponents=$stats[$x]->points+$stats[$y]->points;
                    $row->buchholz+=$opponents;
                    if (!$side) $row->sb+=$opponents;
                    $partner=$stats[$team[1-$index]];
                    $row->partner_buchholz+=$partner->points;
                    $row->partner_rating+=$partner->rating;
                    $row->opponent_rating+=$stats[$x]->rating+$stats[$y]->rating;
                    if ($probability!==null) $row->expected+=$side?1-$probability:$probability;
                }
            }
        }
        foreach ($stats as $row) {
            $row->all_wins=$row->wins;
            if (!$row->played) continue;
            $row->partner_rating/=$row->played;
            $row->opponent_rating/=2*$row->played;
            $row->win_rate=$row->played_wins/$row->played;
            if ($row->expected!==null) $row->overperformance=$row->played_wins-$row->expected;
        }
        return Ranking::sort($stats,$criteria);
    }
}
