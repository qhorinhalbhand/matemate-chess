<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

/** Only reorder whole encounters. A pair's orientation and each quartet stay intact. */
final class DrawScores
{
    /** Starting order mirrors SingleEngine and PairingEngine at zero points. */
    public static function swiss(array $pairs,array $points,array $ratings): array
    {
        $keys=[];
        foreach ($pairs as $i=>[$a,$b]) {
            $pa=round($points[$a],2);
            $pb=round($points[$b],2);
            $best=min([-$pa,-$ratings[$a],$a],[-$pb,-$ratings[$b],$b]);
            $keys[$i]=[$best[0],-round($pa+$pb,2),$best[1],$best[2]];
        }
        asort($keys,SORT_REGULAR);
        return array_map(static fn($i)=>$pairs[$i],array_keys($keys));
    }

    /** Local Monster-DYP rule. Ranking places may be shared. */
    public static function monster(array $matches,array $points,array $ranks,array $ratings): array
    {
        $keys=[];
        foreach ($matches as $i=>$match) {
            $ids=array_merge(...$match);
            sort($ids,SORT_NUMERIC);
            $scores=array_map(static fn($id)=>round($points[$id],2),$ids);
            $keys[$i]=[-max($scores),-round(array_sum($scores),2),
                min(array_map(static fn($id)=>$ranks[$id],$ids)),
                -max(array_map(static fn($id)=>$ratings[$id],$ids)),$ids];
        }
        asort($keys,SORT_REGULAR);
        return array_map(static fn($i)=>$matches[$i],array_keys($keys));
    }

    public static function details(object $match,array $players): string
    {
        $rating=static function($id) use ($players): string {
            $value=(float)($players[$id]->entry_elo??0);
            return $value>0?RatingEngine::display($value):'–';
        };
        return '<details><summary>'.Text::_('COM_MATEMATE_DRAW_DETAILS').'</summary>Tandem-ELO · '
            .$rating($match->t1p1).' + '.$rating($match->t1p2).' / '.$rating($match->t2p1).' + '.$rating($match->t2p2)
            .MatchForecast::render($match).'</details>';
    }

    /** Read only the original draw, including substitutes who were then registered. */
    public static function label(object $round,int $id): string
    {
        static $cache;
        $cache??=new \WeakMap();
        $scores=$cache[$round]??=json_decode($round->draw_scores??'null',true)?:[];
        if (!isset($scores[$id])) return ' (–)';
        $point=round((float)$scores[$id],2);
        $decimal=class_exists(Text::class) && Text::_('COM_MATEMATE_DRAW_DECIMAL')==='.' ? '.' : ',';
        return ' ('.number_format($point,round($point,1)===$point?1:2,$decimal,'').')';
    }
}
