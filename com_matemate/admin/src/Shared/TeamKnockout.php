<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** The bracket sees team IDs. Actual games always use the Tandem match table. */
trait TeamKnockout
{
    private static function teamRules(array $input): string
    {
        $legs=filter_var($input['games']??1,FILTER_VALIDATE_INT);
        $tie=filter_var($input['tie_games']??1,FILTER_VALIDATE_INT);
        $early=!empty($input['early']);
        $places=(string)($input['placements']??'0');
        $cohort=$input['cohort']??'shared';
        $double=$input['double']??'';
        if ($legs<1 || $legs>99 || $tie<1 || $tie>99 || !($tie%2)
            || !in_array($double,['','single','reset'],true) || ($double && $places!=='0')
            || !in_array($cohort,['shared','seed'],true) || !empty($input['stages'])
            || !in_array($places,['0','3','8','16','all'],true)) {
            throw new \InvalidArgumentException('Tandem: Matchlänge, ungeraden Stichkampf und Platzierungsspiele prüfen.');
        }
        $qual=Qualification::config($input);
        if ($qual) Ranking::validate((object)['format'=>'swiss_fixed'],$qual['criteria'],[]);
        return json_encode(compact('qual','cohort','double','early')+['games'=>$legs,'placements'=>$places,'tie_games'=>$tie],JSON_THROW_ON_ERROR);
    }

    private static function teamBoards(array $plan,array $matches): array
    {
        if (!$plan) return [];
        $boards=$counts=[];
        foreach ($matches as $m) {
            $a=(int)$m->team1_id;
            $b=(int)$m->team2_id;
            $r=(int)$m->round_no;
            $ref=PairingEngine::pairKey($a,$b);
            $number=$counts[$r][$ref]=($counts[$r][$ref]??0)+1;
            $meta=['place'=>$plan['places'][$r][$ref]??1,'games'=>$plan['games'],'game'=>$number,
                'mode'=>'aggregate','early'=>$plan['early']??false,'stage'=>0];
            if ($number>$plan['games']) {
                $meta['stage']=1;
                $meta['game']-=$plan['games'];
                $meta['games']=$plan['tie_games'];
            }
            $boards[]=(object)['id'=>$m->id,'round_no'=>$r,'white_id'=>$a,'black_id'=>$b,
                'result'=>!$m->winner_team_id?null:((int)$m->winner_team_id===$a?'white':'black'),
                'ko_meta'=>json_encode($meta,JSON_THROW_ON_ERROR)];
        }
        return $boards;
    }

    /** Called under tournament lock. A correction cannot invalidate played legs. */
    private static function teamContinue(object $t,int $rid): void
    {
        $plan=json_decode($t->ko_plan,true,32,JSON_THROW_ON_ERROR);
        if (!isset($plan['tie_games'])) return; // RC3 fixed batch
        $tid=(int)$t->id;
        $matches=self::matches($tid,$rid);
        $number=max(array_column($matches,'match_no'));
        foreach (SingleEngine::knockoutGroups(self::teamBoards($plan,$matches)) as $group) {
            $state=KnockoutDuel::state($group);
            if ($state['obsolete']) {
                $db=self::db();
                $db->setQuery($db->createQuery()->delete($db->quoteName('#__matemate_matches'))
                    ->where('round_id = '.$rid.' AND winner_team_id IS NULL AND id IN ('.implode(',',$state['obsolete']).')'))->execute();
            }
            if ($state['open'] || $state['winner']) continue;
            $last=end($group);
            self::insert('matches',(object)['tournament_id'=>$tid,'round_id'=>$rid,'match_no'=>++$number,
                'team1_id'=>$last->black_id,'team2_id'=>$last->white_id,'note'=>'']);
        }
        MatchForecast::capture($tid,(int)max(array_column($matches,'id')));
        self::update('rounds',(object)['id'=>$rid,'status'=>'open']);
        if (!empty($plan['double'])) {
            $offset=$plan['offset']??0;
            $state=DoubleElimination::state($plan,Qualification::bracket(self::teamBoards($plan,self::matches($tid)),$offset));
            $depth=DoubleElimination::length(count($plan['seeds']),$plan['double']);
            self::update('tournaments',(object)['id'=>$tid,'rounds'=>$offset+(isset($state['winner'])?count($state['frames']):$depth)]);
        }
    }

    private static function teamQualifier(object $t,array $teams,array $q,int $round,int $offset): int
    {
        $tid=(int)$t->id;
        $depth=$offset+Qualification::depth($q['count'],json_decode($t->ko_rules,true));
        if ($depth>255 || count($teams)<$q['count'] || $offset>=count($teams)+count($teams)%2) {
            throw new \RuntimeException('Teamzahl und Qualifikation prüfen.');
        }
        $points=array_column(self::teamStandings($tid),'points','team_id');
        $bye=null;
        if ($q['mode']==='rr') {
            $ids=array_map('intval',array_column($teams,'id'));
            if (count($ids)%2) $ids[]=0;
            $pairs=array_filter(PairingEngine::roundRobin($ids)[$round-1],static fn($p)=>min($p)>0);
        } else {
            $counts=self::teamByeCounts($tid);
            $items=[];
            foreach ($teams as $team) {
                $items[]=['id'=>(int)$team->id,'rating'=>$team->team_rating,'signature'=>$team->signature,
                    'points'=>$points[$team->id],'byes'=>$counts[$team->id]??0];
            }
            $draw=PairingEngine::swiss($items,self::opponentHistory($tid));
            $pairs=array_map(static fn($p)=>[$p[0]['id'],$p[1]['id']],$draw['pairs']);
            $pairs=DrawScores::swiss($pairs,$points,array_column($teams,'team_rating','id'));
            $bye=$draw['bye'];
        }
        $created=Factory::getDate()->toSql();
        $rid=self::insert('rounds',(object)['tournament_id'=>$tid,'round_no'=>$round,'draw_scores'=>json_encode($points,JSON_THROW_ON_ERROR),'created'=>$created,'status'=>'open']);
        if ($bye) self::insert('byes',(object)['tournament_id'=>$tid,'round_id'=>$rid,'team_id'=>$bye['id']]);
        $i=0;
        foreach ($pairs as [$a,$b]) self::insert('matches',(object)['tournament_id'=>$tid,'round_id'=>$rid,
            'match_no'=>++$i,'team1_id'=>$a,'team2_id'=>$b,'note'=>'']);
        self::update('tournaments',(object)['id'=>$tid,'status'=>'active','modified'=>$created,'rounds'=>$depth]);
        return $rid;
    }

    private static function teamDraw(object $t,array $rounds,string $mode,array $manual): int
    {
        $tid=(int)$t->id;
        $n=count($rounds)+1;
        if ($rounds && (end($rounds)->status!=='completed' || (!empty($t->ko_plan) && ($manual || $mode!=='swiss')))) {
            throw new \RuntimeException('Offene Runde oder geänderte Setzung.');
        }
        $teams=self::activeTeams($tid);
        if (count($teams)<2 || 2*count($teams)!==count(self::activeParticipants($tid))) {
            throw new \RuntimeException('Bitte alle Spieler festen Teams zuordnen.');
        }
        $rules=json_decode($t->ko_rules,true,32,JSON_THROW_ON_ERROR);
        $q=$rules['qual']??[];
        $offset=Qualification::rounds($q,count($teams));
        $local=$n-$offset;
        if ($local<=0) return self::teamQualifier($t,$teams,$q,$n,$offset);
        if ($local===1 && $q) {
            $rows=self::standings($tid);
            foreach ($rows as $row) $row->player=(object)['player_id'=>$row->team_id];
            $plan=Qualification::qualify($rows,$q,$manual)+$rules+['offset'=>$offset];
        } elseif (!$rounds) {
            $entries=[];
            foreach ($teams as $team) $entries[]=(object)['player_id'=>(int)$team->id,'rating'=>$team->team_rating];
            if (($manual['seeding']??'')==='sum') {
                foreach ($entries as $team) $team->rating*=2;
                $manual['seeding']='rating';
            }
            $plan=Knockout::plan($entries,'rating',$mode,$manual,0)+json_decode($t->ko_rules,true,32,JSON_THROW_ON_ERROR);
        } else $plan=json_decode($t->ko_plan,true,32,JSON_THROW_ON_ERROR);
        $games=Qualification::bracket(self::teamBoards($plan,self::matches($tid)),$offset);
        if (!empty($plan['double'])) {
            $draw=DoubleElimination::state($plan,$games);
            if (!$draw['pairs']) throw new \RuntimeException('Keine weitere K.-o.-Runde.');
            $depth=DoubleElimination::length(count($plan['seeds']),$plan['double']);
            $plan['kinds'][$n]=$draw['kind'];
        } else {
            $frames=Knockout::frames($plan,$games,$plan['games']);
            if (!isset($frames[$local-1])) throw new \RuntimeException('Keine weitere K.-o.-Runde.');
            $depth=count($frames);
            $draw=Knockout::draw($frames[$local-1]['slots']);
        }
        $pairs=[1=>$draw['pairs']];
        foreach (KnockoutDuel::places($plan,$games,$local) as $place=>$ids) {
            if (count($ids)>1) $pairs[$place]=Knockout::draw(Knockout::slots($ids))['pairs'];
        }
        $created=Factory::getDate()->toSql();
        $points=array_column(self::teamStandings($tid),'points','team_id');
        $rid=self::insert('rounds',(object)['tournament_id'=>$tid,'round_no'=>$n,'draw_scores'=>json_encode($points,JSON_THROW_ON_ERROR),'created'=>$created,'status'=>'open']);
        foreach ($draw['byes'] as $team) self::insert('byes',(object)['tournament_id'=>$tid,'round_id'=>$rid,'team_id'=>$team]);
        $i=0;
        foreach ($pairs as $place=>$boards) foreach ($boards as [$a,$b]) {
            if ($place>1) $plan['places'][$n][PairingEngine::pairKey($a,$b)]=$place;
            for ($j=0;$j<(empty($plan['early'])?$plan['games']:1);$j++) {
                self::insert('matches',(object)['tournament_id'=>$tid,'round_id'=>$rid,'match_no'=>++$i,
                    'team1_id'=>$a,'team2_id'=>$b,'note'=>'']);
                [$a,$b]=[$b,$a];
            }
        }
        self::update('tournaments',(object)['id'=>$tid,'status'=>'active','modified'=>$created,'rounds'=>$offset+$depth,
            'ko_plan'=>json_encode($plan,JSON_THROW_ON_ERROR)]);
        return $rid;
    }

    private static function teamRanks(object $t,array $rows): array
    {
        $plan=json_decode($t->ko_plan??'{}',true,32,JSON_THROW_ON_ERROR);
        $games=Qualification::bracket(self::teamBoards($plan,self::matches((int)$t->id)),$plan['offset']??0);
        $lost=$rounds=[];
        foreach ($games as $g) $rounds[$g->round_no][]=$g;
        foreach ($rounds as $n=>$boards) foreach (SingleEngine::knockoutGroups($boards) as $group) {
            $g=$group[0];
            if (KnockoutDuel::meta($g)['place']!==1) continue;
            $winner=KnockoutDuel::state($group)['winner'];
            if ($winner) $lost[$winner===$g->white_id?$g->black_id:$g->white_id]=$n;
        }
        $ids=array_column(self::activeTeams((int)$t->id),'id');
        $rows=array_values(array_filter($rows,static fn($r)=>in_array($r->team_id,$ids)));
        if (!$plan && !empty(json_decode($t->ko_rules,true)['qual'])) return Ranking::sort($rows,Ranking::config($t)['active']);
        $tail=[];
        foreach ($rows as $i=>$row) if (isset($plan['tail'][$row->team_id])) {
            $row->rank=$plan['tail'][$row->team_id];
            $tail[]=$row;
            unset($rows[$i]);
        }
        usort($tail,static fn($a,$b)=>$a->rank<=>$b->rank);
        if (!empty($plan['double'])) return array_merge(Knockout::rank($rows,DoubleElimination::state($plan,$games)['out'],[],$plan),$tail);
        return array_merge(Knockout::rank(array_values($rows),$lost,KnockoutDuel::places($plan,$games,count($rounds)+1),$plan),$tail);
    }

    public static function teamRoundLabel(object $t,int $number): string
    {
        if ($t->format!=='team_ko') return 'Runde '.$number;
        $plan=json_decode($t->ko_plan??'{}',true);
        $offset=$plan['offset']??0;
        if (!$plan || $number<=$offset) {
            $q=json_decode($t->ko_rules,true)['qual'];
            return Text::_('COM_MATEMATE_KO_QUALIFICATION').' '.$number.' · '.self::h($q['time']);
        }
        if (isset($plan['kinds'][$number])) return Text::_('COM_MATEMATE_KO_'.$plan['kinds'][$number]).' '.$number;
        return Knockout::roundName($number-$offset,(int)$t->rounds-$offset,count($plan['seeds']));
    }

    public static function teamTree(object $t,array $rounds,array $labels): string
    {
        if ($t->format!=='team_ko' || empty($t->ko_plan)) return '';
        $plan=json_decode($t->ko_plan,true,32,JSON_THROW_ON_ERROR);
        return KnockoutRenderer::tree($t,$rounds,self::teamBoards($plan,self::matches((int)$t->id)),
            static fn($id)=>$labels[$id]??'–');
    }

    public static function teamControls(object $t,array $rounds,array $labels): string
    {
        if ($t->format!=='team_ko' || !empty($t->ko_plan)) return '';
        $q=json_decode($t->ko_rules,true)['qual']??[];
        if ($q) {
            if (count($rounds)!==Qualification::rounds($q,count($labels))) return '';
            $html='<input type="hidden" name="pairing_mode" value="manual"><label><input type="checkbox" name="manual_pairs[reseed]" value="1">'.Text::_('COM_MATEMATE_KO_RESEED').'</label>';
            if ($q['tie']==='manual') {
                $i=0;
                foreach ($labels as $id=>$name) $html.='<label class="d-block">'.$name.' <input type="number" min="1" name="manual_pairs[order]['.(int)$id.']" value="'.(++$i).'"></label>';
                $html.='<label><input type="checkbox" required name="manual_pairs[confirm]" value="1">'.Text::_('COM_MATEMATE_KO_CONFIRM').'</label>';
            }
            return $html;
        }
        $html='<input type="hidden" name="pairing_mode" value="manual"><label>'.Text::_('COM_MATEMATE_KO_SEED').'<select class="form-select" name="manual_pairs[seeding]">';
        foreach (['rating','sum','random','manual'] as $key) $html.='<option value="'.$key.'">'.Text::_('COM_MATEMATE_KO_'.strtoupper($key)).'</option>';
        $html.='</select></label><label><input type="checkbox" name="manual_pairs[reseed]" value="1">'.Text::_('COM_MATEMATE_KO_RESEED').'</label><details><summary>'.Text::_('COM_MATEMATE_KO_MANUAL').'</summary>';
        $i=0;
        foreach ($labels as $id=>$name) $html.='<label class="d-block">'.$name.' <input type="number" min="1" name="manual_pairs[seeds]['.(int)$id.']" value="'.(++$i).'"></label>';
        return $html.'</details>';
    }
}
