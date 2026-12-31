<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

/** All changes are serialized with drawing, corrections and rating publication. */
trait EventEdit
{
    public static function editRevision(object $t): string
    {
        $teams=array_map(static fn($team)=>[(int)$team->id,$team->team_name??''],self::fixedTeams((int)$t->id));
        return hash('sha256',json_encode([(array)$t,$teams],JSON_THROW_ON_ERROR));
    }

    private static function assertEditable(object $t,string $revision,bool $allowed): void
    {
        if (!$allowed || !hash_equals(self::editRevision($t),$revision)) {
            throw new \RuntimeException(Text::_('COM_MATEMATE_EDIT_LOCK'));
        }
    }

    public static function renameEvent(int $id,string $title,string $revision,bool $administrator): void
    {
        self::transactional(static function() use($id,$title,$revision,$administrator){
            $t=self::lockTournament($id,null);
            self::assertEditable($t,$revision,$administrator || (!$t->archived && $t->status!=='completed'));
            $name=EventDetails::plain($title,190);
            if ($name==='') throw new \InvalidArgumentException(Text::_('COM_MATEMATE_EVENT_BAD_TEXT'));
            self::update('tournaments',(object)['id'=>$id,'title'=>$name,'modified'=>Factory::getDate()->toSql()]);
        });
    }

    public static function editTargets(): array
    {
        $out=[];
        foreach (self::formats()+['team_ko_random'=>'Tandem DYP – K.-o.'] as $format=>$label) {
            if ($format==='team_boards') continue;
            if (!self::isSingle((object)compact('format'))) {
                $out[$format.':tandem']=Text::_('COM_MATEMATE_EDIT_'.strtoupper($format));
                continue;
            }
            foreach (SingleEngine::DISCIPLINES as $discipline=>$name) {
                if ($discipline==='opening' && !in_array($format,[self::FORMAT_SINGLE_SWISS,self::FORMAT_SINGLE_SWISS_DOUBLE],true)) continue;
                $out[$format.':'.$discipline]=Text::_('COM_MATEMATE_EVENT_'.strtoupper($discipline)).' · '.Text::_('COM_MATEMATE_EDIT_'.strtoupper($format));
            }
        }
        return $out;
    }

    /** Keep qualification, placement and tie-break settings on a change of discipline. */
    private static function revisedDuel(object $t,object $next): string
    {
        $legs=self::koLegs($next);
        if (!self::isSingleKnockout($t) || empty($t->ko_rules)) {
            return json_encode(KnockoutDuel::config([],$legs,$next->discipline),JSON_THROW_ON_ERROR);
        }
        $config=json_decode($t->ko_rules,true,32,JSON_THROW_ON_ERROR);
        $adapt=static function(array &$rules) use($t,$next,$legs) {
            if ($rules['main']['games']===self::koLegs($t)) $rules['main']['games']=$legs;
            foreach (['rating','discipline'] as $field) {
                if ($rules['main'][$field]===$t->discipline) $rules['main'][$field]=$next->discipline;
            }
            foreach ($rules['stages'] as &$stage) {
                if ($stage['rating']==='960' && $next->discipline!=='960') $stage['rating']='none';
            }
        };
        $adapt($config);
        foreach (array_keys($config['overrides']??[]) as $key) $adapt($config['overrides'][$key]);
        return json_encode($config,JSON_THROW_ON_ERROR);
    }

    public static function changeFormat(int $id,string $target,string $revision,bool $confirmed,int $user): void
    {
        self::transactional(static function() use($id,$target,$revision,$confirmed,$user){
            $t=self::lockTournament($id);
            self::assertEditable($t,$revision,$confirmed && isset(self::editTargets()[$target])
                && $t->status==='planned' && !$t->archived && !StrictRules::active($t)
                && empty($t->phase_plan) && empty($t->ko_plan) && !self::consolationLink($t)
                && (!self::isSingleKnockout($t) || !self::consolationChild($id))
                && !self::rounds($id) && !self::singleGames($id) && !self::matches($id));

            [$format,$discipline]=explode(':',$target);
            $draw=$format==='team_ko_random';
            if ($draw) $format='team_ko';
            $next=(object)compact('format','discipline');
            $single=self::isSingle($next);
            $sameTeams=!$single && !self::isDyp($next) && !self::isSingle($t) && !self::isDyp($t);
            $rotation=$single?null:self::rotationSettings($format,[]);
            if (!$single && !self::isSingle($t)) {
                $old=self::rotationConfig($t);
                foreach (['allow_repeats','bye_points'] as $key) {
                    if (isset($old[$key]) && ($sameTeams || (self::isDyp($t) && self::isDyp($next)))) $rotation[$key]=$old[$key];
                }
            }
            if ($draw) $rotation['fixed_draw']=true;
            $next->rotation_config=$rotation===null?null:json_encode($rotation,JSON_THROW_ON_ERROR);
            if (class_exists(SeriesTeams::class) && !SeriesTeams::supported($next)) {
                foreach (self::db()->setQuery("SELECT series_id FROM #__matemate_series_events WHERE tournament_id=$id")->loadColumn() as $sid)
                    if (SeriesTeams::config((int)$sid)) throw new \DomainException('COM_MATEMATE_SERIES_EVENT_MISSING');
            }
            $keepTeams=$sameTeams && self::isRandom($t)===self::isRandom($next);
            if ($t->format===$format && $t->discipline===$discipline && self::isRandom($t)===self::isRandom($next)) return;

            $next->ko_rules=match(true) {
                self::isSingleKnockout($next)=>self::revisedDuel($t,$next),
                $format==='team_ko'=>$t->format==='team_ko'?$t->ko_rules:self::teamRules([]),
                default=>null,
            };
            $ranking=Ranking::config($t);
            $allowed=Ranking::available($next);
            foreach (['active','info'] as $list) {
                $ranking[$list]=array_values(array_intersect($ranking[$list],$allowed));
            }
            if (!$ranking['active'] || (str_starts_with($format,'monster_') && $ranking===['active'=>Ranking::STANDARD,'info'=>[]])) {
                $ranking['active']=str_starts_with($format,'monster_')?Ranking::MONSTER:Ranking::STANDARD;
                $ranking['info']=array_values(array_diff($ranking['info'],$ranking['active']));
            }
            $next->ranking_config=json_encode($ranking,JSON_THROW_ON_ERROR);
            $next->rating_mode=self::ratingModeData($t->rating_mode==='unrated' && in_array($t->discipline,['960','tandem'],true)?'unrated':'auto',$discipline)['rating_mode'];
            $legacy=json_decode($t->rating_policy??'',true)['pairing_source']??null;
            $fallback=$legacy && in_array($discipline,['classic','opening'],true)?['mode'=>$legacy==='elo'?'classic':'dwz']:[];
            $next->rating_policy=SeedRating::config($t)?$t->rating_policy:SeedRating::policy($fallback,false);
            $next->rounds=match(true){
                self::isRoundRobin($next),self::isSingleRoundRobin($next)=>0,
                $format==='monster_whist'=>1,
                default=>($t->rounds && $t->rounds<=30 && $t->format!=='monster_whist')?(int)$t->rounds:5,
            };
            $next->expected_entries=PlayingDays::expectation($next,($single && self::isSingle($t)) || $keepTeams ? (int)$t->expected_entries:0);
            $next->rr_start_order=(self::isSingleRoundRobin($t) || self::isRoundRobin($t)) && (self::isSingleRoundRobin($next) || self::isRoundRobin($next))
                && (($single && self::isSingle($t)) || $keepTeams)?$t->rr_start_order:null;
            if ($discipline!==$t->discipline) {
                if (!empty(OpeningPlan::read($t)['released'])) throw new \DomainException(Text::_('COM_MATEMATE_PLAN_LOCKED'));
                if ($t->discipline==='960' && !empty(json_decode($t->opening_plan??'null',true)['released'])) throw new \DomainException('Chess960 · 🔒');
                $next->opening_plan=$discipline==='960'?Chess960::create('round',-1,false):null;
            }
            if (!$keepTeams) {
                self::db()->setQuery("DELETE FROM #__matemate_teams WHERE tournament_id=$id AND round_id IS NULL")->execute();
            }
            $next->id=$id;
            $next->modified=Factory::getDate()->toSql();
            self::db()->updateObject('#__matemate_tournaments',$next,'id',true);
            // Entry ratings stay frozen. Only the internal rating's eligibility is discipline-specific.
            $participants=self::tournamentPlayers($id);
            $states=in_array($discipline,['960','tandem'],true)?ModernRatings::states(array_column($participants,'player_id')):[];
            foreach ($participants as $p) {
                $source='';
                if ($states) {
                    $pid=(int)$p->player_id;
                    $source=SeedRating::capture($next,self::player($pid),$states[$pid]??[])['seed_internal'];
                }
                self::update('tournament_players',(object)['id'=>(int)$p->id,'seed_internal'=>$source]);
            }
            self::applySeed(self::tournament($id),SeedRating::config($next),0,'',$user);
        });
    }
}
