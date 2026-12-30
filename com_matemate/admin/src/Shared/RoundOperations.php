<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

/** All writes run inside the service transaction with the parent event locked. */
trait RoundOperations
{
    private static function roundGuard(bool $allowed): void
    {
        if (!$allowed) throw new \RuntimeException(Text::_('COM_MATEMATE_ROUND_BLOCK'));
    }

    public static function adjustmentRevision(object $p): string
    {
        return hash('sha256', $p->id.'|'.($p->point_adjustments??''));
    }

    public static function removeAdjustment(int $tid,int $pid,int $index,string $revision): void
    {
        self::transactional(static function() use ($tid,$pid,$index,$revision) {
            $t=self::lockTournament($tid);
            self::phaseGuard(empty($t->phase_plan));
            self::roundGuard(!StrictRules::active($t) && !$t->archived && $t->status!=='completed');
            $p=array_column(self::tournamentPlayers($tid),null,'player_id')[$pid]??null;
            self::roundGuard($p && hash_equals(self::adjustmentRevision($p),$revision));
            $entries=self::adjustmentList($p);
            self::roundGuard($index>=0 && array_is_list($entries) && isset($entries[$index]));
            array_splice($entries,$index,1);
            self::update('tournament_players',(object)['id'=>$p->id,'point_adjustments'=>json_encode($entries,JSON_THROW_ON_ERROR)]);
        });
    }

    public static function visibleRounds(int $tid): array
    {
        return array_values(array_filter(self::rounds($tid),static fn($r)=>($r->phase??'')!=='draft'));
    }

    public static function visibleStandings(int $tid): array
    {
        // Draft rounds cannot have results. Bye queries exclude their awards.
        return self::standings($tid);
    }

    public static function roundPhase(object $r): string
    {
        if (($r->phase??'')==='confirmed') return 'confirmed';
        if ($r->status==='completed') return 'ended';
        return $r->phase??'running'; // Legacy draws have no trustworthy start flag.
    }

    public static function roundRevision(int $tid,int $rid,?array $rounds=null,?array $games=null): string
    {
        $rounds??=self::rounds($tid);
        $games??=self::isSingle(self::tournament($tid))?self::singleGames($tid):self::matches($tid);
        $state=[];
        foreach ($rounds as $r) $state[]=[$r->id,$r->status,$r->phase??null,$r->edit_no??0];
        foreach ($games as $g) if ((int)$g->round_id===$rid) {
            $state[]=[$g->id,$g->white_id??$g->team1_id,$g->black_id??$g->team2_id,
                $g->result??$g->winner_team_id??null,$g->forfeit??0];
        }
        return hash('sha256',json_encode([$tid,$rid,$state],JSON_THROW_ON_ERROR));
    }

    private static function resultStarted(int $tid,int $rid,?object $event=null): void
    {
        $r=array_column(self::rounds($tid),null,'id')[$rid]??null;
        self::roundGuard($r && !in_array($r->phase??'',['draft','confirmed'],true));
        if (($r->phase??'')==='published') {
            self::update('rounds',(object)['id'=>$rid,'phase'=>'running']);
            if ($event) self::release960($event);
        }
    }

    public static function roundAction(int $tid,int $rid,string $op,string $rev,int $from,int $to,int $user): void
    {
        self::transactional(static function() use($tid,$rid,$op,$rev,$from,$to,$user){
            $t=self::lockTournament($tid);
            self::phaseGuard(empty($t->phase_plan));
            $rounds=self::rounds($tid);
            $r=array_column($rounds,null,'id')[$rid]??null;
            self::roundGuard($r && $t->status==='active' && !$t->archived && hash_equals(self::roundRevision($tid,$rid,$rounds),$rev));
            $phase=self::roundPhase($r);
            if ($op==='reset') {
                self::resetDraw($t,$rounds,$r);
                return;
            }
            if ($op==='replace'||$op==='team') {
                self::roundGuard(!StrictRules::active($t) && $phase!=='confirmed' && !BergerSchedule::fixed($t)
                    && !self::isSingleKnockout($t) && $t->format!=='team_ko' && $t->format!=='monster_whist');
                if ($op==='team') self::correctTeam($t,$r,$from,$to,$user);
                else self::replaceSeat($t,$r,$from,$to,$user);
                $next=$r->phase??'running';
            } else {
                $next=match($op.'-'.$phase) {
                    'publish-draft'=>'published','start-published'=>'running',
                    'confirm-ended'=>'confirmed','reopen-confirmed'=>'running','reopen-ended'=>'running',
                    default=>null,
                };
                self::roundGuard($next!==null);
                if ($op==='start') self::roundGuard((int)$r->round_no===BergerSchedule::reportRound($t,$rounds));
            }
            foreach ($rounds as $item) {
                if ((int)$item->id!==$rid && !($op==='publish' && ($item->phase??'')==='draft')) continue;
                self::update('rounds',(object)['id'=>$item->id,'phase'=>$next,'edit_no'=>(int)($item->edit_no??0)+1]);
            }
            if ($op==='publish' && OpeningPlan::read($t)) {
                $r->phase=$next;
                if ($json=OpeningPlan::automatic($t,$r)) self::storeOpening($t,$r,$json);
            }
            if ($op==='publish' || $op==='start') self::release960($t);
        });
    }

    public static function canResetBracket(object $t,array $rounds): bool
    {
        return count($rounds)===1 && (int)$rounds[0]->round_no===1
            && empty(json_decode($t->ko_rules??'{}',true)['qual']['results'])
            && !self::consolationLink($t) && !self::consolationChild((int)$t->id);
    }

    private static function resetDraw(object $t,array $rounds,object $round): void
    {
        $tid=(int)$t->id;
        $schedule=BergerSchedule::fixed($t);
        self::roundGuard($schedule || (int)end($rounds)->id===(int)$round->id);
        if (self::isSingleKnockout($t) || $t->format==='team_ko') {
            self::roundGuard(self::canResetBracket($t,$rounds));
            self::roundGuard(!self::db()->setQuery("SELECT COUNT(*) FROM #__matemate_single_games WHERE tournament_id=$tid AND ko_winner IS NOT NULL")->loadResult());
        }
        $drop=$schedule?$rounds:[$round];
        foreach ($drop as $r) {
            self::roundGuard(self::roundPhase($r)==='draft' ||
                (!StrictRules::active($t) && self::roundPhase($r)==='published'));
        }
        foreach(self::tournamentPlayers($tid) as $player){
            $out=Withdrawal::state($t,(int)$player->player_id);
            self::roundGuard(!$out || $out['from']<=count($rounds)-count($drop)+1);
        }
        $ids=array_map('intval',array_column($drop,'id'));
        $list=implode(',',$ids);
        $db=self::db();
        foreach (['single_games'=>'result','matches'=>'winner_team_id'] as $table=>$field) {
            self::roundGuard(!(int)$db->setQuery("SELECT COUNT(*) FROM #__matemate_$table WHERE tournament_id=$tid AND round_id IN ($list) AND ".$db->quoteName($field)." IS NOT NULL")->loadResult());
        }
        foreach (['matches','single_games','byes','individual_byes','teams','rounds'] as $table) {
            $column=$table==='rounds'?'id':'round_id';
            $db->setQuery("DELETE FROM #__matemate_$table WHERE tournament_id=$tid AND $column IN ($list)")->execute();
        }
        $count=count($rounds)-count($drop);
        $db->setQuery("UPDATE #__matemate_tournament_players SET entry_round=".($count+1)." WHERE tournament_id=$tid AND entry_round>".($count+1))->execute();
        if (!$count) {
            if (self::isDyp($t)) {
                $config=self::rotationConfig($t);
                unset($config['states'],$config['parameters'],$config['model']);
                self::update('tournaments',(object)['id'=>$tid,'rotation_config'=>json_encode($config,JSON_THROW_ON_ERROR)]);
            }
            ModernRatings::cancel($tid);
            $db->setQuery("UPDATE #__matemate_tournaments SET status='planned',automatic_pairing='',rr_start_order=NULL,ko_plan=NULL WHERE id=$tid")->execute();
        }
    }

    private static function correctTeam(object $t,object $round,int $from,int $to,int $user): void
    {
        $tid=(int)$t->id;
        $rid=(int)$round->id;
        $teams=array_column(self::fixedTeams($tid),null,'id');
        self::roundGuard(in_array($t->format,['swiss_fixed','swiss_random'],true) && $from!==$to
            && isset($teams[$from],$teams[$to]));
        $byeIds=array_map('intval',array_column(self::byes($rid),'team_id'));
        self::roundGuard(!in_array($to,$byeIds,true));
        $found=false;
        foreach (self::matches($tid,$rid) as $m) {
            $sides=[(int)$m->team1_id,(int)$m->team2_id];
            $changed=[];
            foreach ($sides as $i=>$team) {
                if ($team!==$from && $team!==$to) continue;
                if ($team===$from) $found=true;
                $next=$team===$from?$to:$from;
                $changed['team'.($i+1).'_id']=$next;
                if ($team===(int)$m->winner_team_id) $changed['winner_team_id']=$next;
            }
            if (!$changed) continue;
            $log=json_decode($m->result_log??'[]',true,32,JSON_THROW_ON_ERROR);
            $log[]=compact('from','to','user','sides')+['original_forecast'=>$m->forecast,'winner'=>$m->winner_team_id];
            self::update('matches',(object)($changed+['id'=>$m->id,'result_log'=>json_encode($log,JSON_THROW_ON_ERROR)]));
            self::db()->setQuery("UPDATE #__matemate_matches SET forecast=NULL WHERE id=".(int)$m->id)->execute();
        }
        self::roundGuard($found);
        foreach (self::tournamentPlayers($tid) as $p) {
            if ($p->entry_round>$round->round_no && in_array($p->player_id,[$teams[$to]->player1_id,$teams[$to]->player2_id])) {
                self::update('tournament_players',(object)['id'=>$p->id,'entry_round'=>$round->round_no]);
            }
        }
    }

    private static function replaceSeat(object $t,object $r,int $from,int $to,int $user): void
    {
        $tid=(int)$t->id;
        $rid=(int)$r->id;
        $players=array_column(self::tournamentPlayers($tid),null,'player_id');
        self::roundGuard(isset($players[$from],$players[$to]) && $from!==$to);
        $byes=array_map('intval',array_column(self::individualByes($rid),'player_id'));
        self::roundGuard(!in_array($to,$byes,true));
        $found=false;
        if (self::isSingle($t)) {
            foreach(self::singleGames($tid) as $g) {
                if ((int)$g->round_id!==$rid) continue;
                self::roundGuard(!in_array($to,[(int)$g->white_id,(int)$g->black_id],true));
                foreach(['white_id','black_id'] as $field) if ((int)$g->$field===$from) {
                    $log=json_decode($g->result_audit??'[]',true,32,JSON_THROW_ON_ERROR);
                    $log[]=compact('from','to','user','field');
                    self::update('single_games',(object)['id'=>$g->id,$field=>$to,'result_audit'=>json_encode($log,JSON_THROW_ON_ERROR)]);
                    $found=true;
                }
            }
        } else {
            // Fixed team identities are shared across rounds. Only edit round-local DYP teams.
            self::roundGuard(self::isDyp($t));
            foreach(self::matches($tid,$rid) as $m) {
                foreach([1,2] as $side) {
                    $team=[(int)$m->{'t'.$side.'p1'},(int)$m->{'t'.$side.'p2'}];
                    self::roundGuard(!in_array($to,$team,true));
                    $slot=array_search($from,$team,true);
                    if ($slot===false) continue;
                    $id=(int)$m->{'team'.$side.'_id'};
                    $record=self::fetchTeam($id);
                    self::roundGuard(!$found && (int)$record->round_id===$rid && (int)$record->tournament_id===$tid);
                    $team[$slot]=$to;
                    self::update('teams',(object)['id'=>$id,'player'.($slot+1).'_id'=>$to,
                        'signature'=>PairingEngine::pairKey(...$team),
                        'team_rating'=>SeedRating::team($players[$team[0]],$players[$team[1]])]);
                    $log=json_decode($m->result_log??'[]',true,32,JSON_THROW_ON_ERROR);
                    $log[]=compact('from','to','user','side')+['original_forecast'=>$m->forecast];
                    self::update('matches',(object)['id'=>$m->id,'result_log'=>json_encode($log,JSON_THROW_ON_ERROR)]);
                    self::db()->setQuery("UPDATE #__matemate_matches SET forecast=NULL WHERE id=".(int)$m->id)->execute();
                    $found=true;
                }
            }
        }
        self::roundGuard($found);
        if ($players[$to]->entry_round>$r->round_no) {
            // A genuine late admission had no games or points at this earlier draw.
            $scores=json_decode($r->draw_scores??'null',true);
            if (is_array($scores) && !isset($scores[$to]) && !self::adjustmentList($players[$to])) {
                $scores[$to]=0;
                self::update('rounds',(object)['id'=>$rid,'draw_scores'=>json_encode($scores,JSON_THROW_ON_ERROR)]);
            }
            self::update('tournament_players',(object)['id'=>$players[$to]->id,'entry_round'=>$r->round_no]);
        }
    }
}
