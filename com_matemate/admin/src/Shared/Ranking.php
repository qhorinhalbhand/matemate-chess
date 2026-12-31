<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** Competition ranks. IDs stabilize display within a shared place only. */
final class Ranking
{
    public const TEAM = ['mp','bp','bh_mp','sb_mp','bh_bp','sb_bp','direct','berlin','match_wins','board_wins'];

    public const STANDARD = ['points','buchholz','sb'];

    public const MONSTER = ['points','played_wins','buchholz','partner_buchholz','sb','overperformance','partner_rating','opponent_rating','win_rate'];

    public static function available(object $t): array
    {
        if (!empty($t->rule_profile)) return StrictRules::CRITERIA;
        if (($t->format??'')==='team_boards') return self::TEAM;
        if (($t->format??'')==='team_ko' || S::isSingleKnockout($t)) return [];
        $keys = [...self::STANDARD,'all_wins','played_wins'];
        if (S::isDyp($t)) return array_values(array_unique([...$keys,...self::MONSTER]));
        return S::isSingle($t) ? [...$keys,'black_wins','direct'] : $keys;
    }

    public static function validate(object $t, array $active, array $info): array
    {
        if (($t->format??'')==='team_boards' && !in_array($active[0]??'',['mp','bp'],true)) throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
        if (!empty($t->rule_profile) && ($active[0]??null)!=='points') throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
        $allowed = self::available($t);
        $seen = [];
        foreach ([...$active,...$info] as $key) {
            if (!in_array($key,$allowed,true) || isset($seen[$key])) {
                throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
            }
            $seen[$key] = true;
        }
        if (!$active || !array_is_list($active) || !array_is_list($info) || in_array('direct',$info,true)) {
            throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
        }
        return compact('active','info');
    }

    public static function initial(object $t,array $data): array
    {
        $preset=$data['ranking_template']??'';
        $order=$data['ranking']??[];
        if ($preset!=='' && !$order) return RankingTemplates::apply($t,$preset);
        if ($order) {
            if ($preset!=='' || array_diff($order,['active','info','off'])) {
                throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
            }
            return self::validate($t,array_keys($order,'active',true),array_keys($order,'info',true));
        }
        return (defined('JPATH_ROOT') ? RankingTemplates::preferred($t) : null)
            ?? (!empty($t->rule_profile) ? StrictRules::DEFAULTS :
                (str_starts_with($t->format,'monster_') ? ['active'=>self::MONSTER,'info'=>[]] : self::config($t)));
    }

    public static function config(object $t): array
    {
        if (($t->format??'')==='team_boards') {
            if (empty($t->ranking_config)) return ['active'=>['mp','bp','bh_mp','sb_mp'],'info'=>[]];
            $config=json_decode($t->ranking_config,true,16,JSON_THROW_ON_ERROR);
            return self::validate($t,$config['active'],$config['info']);
        }
        if (($t->format??'')==='team_ko' || S::isSingleKnockout($t)) {
            $qual=json_decode($t->ko_rules??'{}',true)['qual']??[];
            return ['active'=>empty($t->ko_plan)?($qual['criteria']??[]):[], 'info'=>[]];
        }
        if (empty($t->ranking_config)) return ['active'=>self::STANDARD,'info'=>[]];
        $saved = json_decode($t->ranking_config,true,512,JSON_THROW_ON_ERROR);
        return self::validate($t,$saved['active'],$saved['info']);
    }

    private static function id(object $row): int
    {
        return (int)($row->team_id ?? $row->player->player_id);
    }

    public static function sort(array $rows, array $criteria, array $games=[], int $legs=1,bool $predetermined=false): array
    {
        usort($rows,static fn($a,$b)=>self::id($a)<=>self::id($b));
        $groups = [$rows];
        $encounters = [];
        if (in_array('direct',$criteria,true)) {
            foreach ($rows as $row) $row->direct = null;
            foreach ($games as $g) {
                if ($g->result===null || (!$predetermined && !in_array($g->result,['white','black','draw'],true))) continue;
                [$w,$b] = SingleEngine::scores($g->result);
                $encounters[$g->white_id][$g->black_id][] = $w;
                $encounters[$g->black_id][$g->white_id][] = $b;
            }
        }
        return self::sortGroups($groups,$criteria,$encounters,$legs);
    }

    public static function sortGroups(array $groups,array $criteria,array $encounters,int $legs): array
    {
        foreach ($criteria as $key) {
            $next = [];
            foreach ($groups as $group) {
                foreach (self::split($group,$key,$encounters,$legs) as $subset) $next[] = $subset;
            }
            $groups = $next;
        }
        $out = [];
        foreach ($groups as $group) {
            $rank = count($out)+1;
            foreach ($group as $row) {
                $row->rank = $rank;
                $out[] = $row;
            }
        }
        return $out;
    }

    /** Direct encounter is only defined for a complete mini-table. Reapply on strictly smaller ties. */
    private static function split(array $group, string $key, array $encounters, int $legs): array
    {
        if (count($group)<2) return [$group];
        if ($key==='direct') {
            $scores = [];
            foreach ($group as $row) {
                $id = self::id($row);
                $scores[$id] = 0.0;
                foreach ($group as $other) {
                    $opponent = self::id($other);
                    if ($id===$opponent) continue;
                    $results = $encounters[$id][$opponent] ?? [];
                    if (count($results)<$legs) return [$group];
                    $scores[$id] += array_sum($results)/count($results);
                }
            }
            foreach ($group as $row) $row->direct = $scores[self::id($row)];
        }
        $inverse=in_array($key,['partner_buchholz','partner_rating'],true);
        usort($group,static fn($a,$b)=>(($a->$key===null)<=>($b->$key===null))
            ?: ($inverse ? $a->$key<=>$b->$key : $b->$key<=>$a->$key));
        $index = -1;
        $parts = [];
        foreach ($group as $row) {
            $value = $row->$key===null ? null : (float)$row->$key;
            if ($index<0 || $value!==$last) $index++;
            $parts[$index][] = $row;
            $last = $value;
        }
        if ($key!=='direct' || $index===0) return $parts;
        $out = [];
        foreach ($parts as $part) {
            foreach (self::split($part,$key,$encounters,$legs) as $subset) $out[] = $subset;
        }
        return $out;
    }
}
