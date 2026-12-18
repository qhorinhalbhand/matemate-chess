<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

trait Consolation
{
    private static function consolationLink(object $t): array
    {
        return json_decode($t->ko_rules??'{}',true,32,JSON_THROW_ON_ERROR)['consolation']??[];
    }

    /** The child owns the link. Creating it never writes to the main event. */
    public static function consolationChild(int $id): ?object
    {
        $db=self::db();
        $sql='SELECT id, title, ko_rules FROM '.$db->quoteName('#__matemate_tournaments')
            .' WHERE ko_rules LIKE '.$db->quote('%"consolation":%');
        foreach (self::fetchAll($sql) as $row) {
            if ((self::consolationLink($row)['parent']??0)===$id) return $row;
        }
        return null;
    }

    /** Ignore incomplete rounds and reserve players still needed by placement brackets. */
    public static function eliminatedPlayers(object $t): array
    {
        if (!self::isSingleKnockout($t) || empty($t->ko_plan) || self::consolationLink($t)) return [];
        $plan=json_decode($t->ko_plan,true,512,JSON_THROW_ON_ERROR);
        $offset=$plan['offset']??0;
        $completed=0;
        foreach (self::rounds((int)$t->id) as $round) {
            if ($round->status!=='completed') break;
            ++$completed;
        }
        $games=array_filter(self::singleGames((int)$t->id),static fn($g)=>$g->round_no<=$completed);
        $games=Qualification::bracket($games,$offset);
        $out=array_keys($plan['tail']??[]);
        if (!empty($plan['double'])) {
            return array_merge($out,array_keys(DoubleElimination::state($plan,$games)['out']));
        }
        $limit=$plan['placements']??'0';
        $size=count(Knockout::slots($plan['seeds']));
        $byRound=[];
        foreach ($games as $g) $byRound[(int)$g->round_no][]=$g;
        foreach ($byRound as $number=>$boards) {
            $remaining=$size >> $number;
            if ($completed<(int)$t->rounds && $remaining>=2 && ($limit==='all'||$remaining<(int)$limit)) continue;
            foreach (SingleEngine::knockoutGroups($boards) as $group) {
                $g=$group[0];
                if ((KnockoutDuel::meta($g)['place']??1)!==1) continue;
                $winner=KnockoutDuel::state($group,self::koLegs($t))['winner'];
                if ($winner) $out[]=$winner===(int)$g->white_id?(int)$g->black_id:(int)$g->white_id;
            }
        }
        return $out;
    }

    /** Null denotes an ordinary tournament with unrestricted registration. */
    public static function consolationRoster(object $t,bool $lock=false): ?array
    {
        $link=self::consolationLink($t);
        if (!$link) return null;
        $parent=$lock?self::lockTournament($link['parent']):self::tournament($link['parent']);
        if (!$parent) return [];
        $eligible=self::eliminatedPlayers($parent);
        return isset($link['pool'])?array_intersect($eligible,$link['pool']):$eligible;
    }

    public static function createConsolation(int $id,string $mode,int $rounds,int $userId,string $time,string $period='30',array $officials=[]): int
    {
        return self::transactional(static function() use ($id,$mode,$rounds,$userId,$time,$period,$officials): int {
            $main=self::lockTournament($id);
            if ($main->archived || !in_array($mode,['swiss','ko','rolling','automatic'],true)
                || $rounds<1 || $rounds>30 || self::consolationChild($id)) {
                throw new \RuntimeException(Text::_('COM_MATEMATE_CONSOLATION_INVALID'));
            }
            $pool=self::eliminatedPlayers($main);
            if (count($pool)<2) throw new \RuntimeException(Text::_('COM_MATEMATE_CONSOLATION_INVALID'));
            $child=self::createTournament([
                'title'=>Text::_('COM_MATEMATE_CONSOLATION').' #'.$id.' · '.mb_substr($main->title,0,100),
                'format'=>$mode==='ko'?self::FORMAT_SINGLE_KO:self::FORMAT_SINGLE_SWISS,
                'age_year'=>$main->age_year,'age_group'=>$main->age_group,
                'event_time'=>$time,'registration_minutes'=>$period,'officials'=>$officials,
                'discipline'=>$main->discipline,'event_date'=>$main->event_date,'rounds'=>$rounds,
                'nickname_only'=>$main->nickname_only,'rating_mode'=>'unrated','time_control'=>$main->time_control??'',
                'pairing_source'=>json_decode($main->rating_policy??'',true)['pairing_source']??'dwz',
            ],$userId);
            $rules=json_decode(self::tournament($child)->ko_rules??'{}',true,32,JSON_THROW_ON_ERROR);
            $rules['consolation']=['parent'=>$id,'mode'=>$mode];
            if (!in_array($mode,['rolling','automatic'],true)) $rules['consolation']['pool']=$pool;
            self::update('tournaments',(object)['id'=>$child,'ko_rules'=>json_encode($rules,JSON_THROW_ON_ERROR)]);
            if ($mode==='automatic') self::registerParticipants($child,$pool,0);
            return $child;
        });
    }
}
