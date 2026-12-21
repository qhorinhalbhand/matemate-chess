<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

/** Pairing only. Never write these values back to ratings or entry fields. */
final class SeedRating
{
    private const ORDER=[
        'classic'=>['classic','dwz','rapid','blitz'],
        'rapid'=>['rapid','classic','dwz','blitz'],
        'blitz'=>['blitz','classic','rapid','dwz'],
        '960'=>['960','dwz','classic','rapid','blitz'],
        'tandem'=>['tandem','dwz','classic','blitz','rapid'],
    ];
    public const SOURCES=['discipline','classic','dwz','rapid','blitz','manual','default'];
    public const MODES=['auto','discipline','dwz','classic','custom'];

    public static function config(object $t): ?array
    {
        $config=json_decode($t->rating_policy??'',true);
        return isset($config['mode'])?$config:null;
    }

    public static function number(mixed $value): int
    {
        if ($value==='' || $value===null) return 0;
        if (filter_var($value,FILTER_VALIDATE_INT,['options'=>['min_range'=>1,'max_range'=>5000]])===false) {
            throw new \InvalidArgumentException(Text::_('COM_MATEMATE_SEED_INVALID'));
        }
        return (int)$value;
    }

    public static function policy(array $input,bool $strict): string
    {
        if ($strict) return json_encode(['mode'=>'discipline'],JSON_THROW_ON_ERROR);
        $mode=$input['mode']??'auto';
        $default=self::number($input['default']??1200);
        $order=$mode==='custom'?array_values(array_filter((array)($input['order']??[]),static fn($k)=>$k!=='')):[];
        if (!in_array($mode,self::MODES,true) || !$default || ($mode==='custom' && !$order)
            || count($order)>count(self::SOURCES) || array_filter($order,static fn($k)=>!in_array($k,self::SOURCES,true))
            || count(array_unique($order))!==count($order)) {
            throw new \InvalidArgumentException(Text::_('COM_MATEMATE_SEED_INVALID'));
        }
        return json_encode(compact('mode','default','order'),JSON_THROW_ON_ERROR);
    }

    public static function capture(object $t,object $player,array $states): array
    {
        $entry=RatingEngine::entryRatings($player,$states);
        if (!self::config($t)) return $entry;
        $system=match ($t->discipline) {'960'=>'glicko2','tandem'=>'openskill',default=>null};
        $internal='';
        if ($system) {
            $value=$entry[$system==='glicko2'?'entry_chess960_elo':'entry_elo'];
            if (!empty($states[$system]['played'])) $internal='played';
            elseif (isset($states[$system]['initial'])) {
                if ($states[$system]['initial']['source']==='manual' || !empty($states[$system]['manual_estimate'])) {
                    $internal='estimate';
                }
            }
            // Older models have no source metadata. Preserve their existing seeding convention.
            elseif ($value!=1500 && ($system!=='glicko2' || empty($player->automatic_960))) $internal='estimate';
        }
        $entry['seed_internal']=$internal;
        return $entry+self::resolve($t,(object)$entry,0);
    }

    public static function resolve(object $t,object $p,int $manual): array
    {
        $config=self::config($t);
        $priority=self::ORDER[$t->discipline]??self::ORDER['classic'];
        $order=match ($config['mode']) {
            'auto'=>[...$priority,'manual','default'],
            'custom'=>$config['order'],
            default=>[$config['mode'],'manual'],
        };
        $source='missing';
        $rating=0;
        foreach ($order as $key) {
            if ($key==='discipline') $key=$priority[0];
            if (in_array($key,['960','tandem'],true)) {
                if (empty($p->seed_internal)) continue;
                $value=$key==='960'?$p->entry_chess960_elo:$p->entry_elo;
                if ($p->seed_internal==='estimate') $key='estimate';
            } else {
                $value=match ($key) {
                    'manual'=>$manual,'default'=>$config['default'],'dwz'=>$p->entry_dwz??0,
                    default=>$p->{'entry_'.$key.'_elo'}??0,
                };
            }
            if (!is_numeric($value) || $value<=0 || $value>5000) continue;
            $source=$key;
            $rating=$value;
            break;
        }
        return ['seed_rating'=>$rating,'seed_source'=>$source,'seed_manual'=>$manual];
    }

    public static function team(object $a,object $b): float
    {
        return (($a->seed_rating??$a->entry_elo)+($b->seed_rating??$b->entry_elo))/2;
    }
}
