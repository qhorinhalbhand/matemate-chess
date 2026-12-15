<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class BergerSchedule
{
    /** IDs in start-number order. Zero represents the unoccupied final slot. */
    public static function rounds(array $ids, bool $double): array
    {
        if (count($ids)<2) throw new \InvalidArgumentException('Mindestens zwei Startnummern erforderlich.');
        if (count($ids)%2) $ids[]=0;
        $size=count($ids);
        $ring=$size-1;
        if ($ring*($double?2:1)>255) throw new \RuntimeException('Höchstens 255 Runden sind möglich.');
        $half=intdiv($size,2);
        $rounds=[];
        for ($round=0;$round<$ring;$round++) {
            $pivot=($round*$half)%$ring;
            $pairs=[($round%2) ? [$ids[$ring],$ids[$pivot]] : [$ids[$pivot],$ids[$ring]]];
            for ($board=1;$board<$half;$board++) {
                $pairs[]=[$ids[($pivot+$board)%$ring],$ids[($pivot-$board+$ring)%$ring]];
            }
            $rounds[]=$pairs;
        }
        if ($double) {
            $return=array_map(static fn($pairs)=>array_map('array_reverse',$pairs),$rounds);
            $rounds=array_merge($rounds,$return);
        }
        return $rounds;
    }

    public static function startOrder(array $ids,array $numbers): array
    {
        $ordered=[];
        foreach ($ids as $id) {
            $number=filter_var($numbers[$id]??null,FILTER_VALIDATE_INT);
            if (!$number || $number<1 || $number>count($ids) || isset($ordered[$number])) {
                throw new \InvalidArgumentException('Jede Startnummer von 1 bis zur Feldgröße genau einmal eintragen.');
            }
            $ordered[$number]=$id;
        }
        if (count($numbers)!==count($ids)) throw new \InvalidArgumentException('Teilnehmerfeld geändert. Bitte neu laden.');
        ksort($ordered);
        return array_values($ordered);
    }

    public static function fixed(object $t): bool
    {
        return !empty($t->rr_start_order) && $t->status!=='planned';
    }

    /** The first open round accepts reports. Later pairings are already visible. */
    public static function reportRound(object $t,array $rounds): int
    {
        if (self::fixed($t)) foreach ($rounds as $round) {
            if ($round->status!=='completed') return (int)$round->round_no;
        }
        return count($rounds);
    }

    /** A rest scores zero and therefore has no record in the scored bye tables. */
    public static function rest(object $t,int $round): int
    {
        $ids=json_decode($t->rr_start_order??'[]',true) ?: [];
        $n=count($ids);
        if (isset($t->rotation_config) || !self::fixed($t) || $n%2===0) return 0;
        return (int)$ids[(($round-1)*intdiv($n+1,2))%$n];
    }

    public static function forfeitField(object $t,object $match): string
    {
        if (!self::fixed($t) && !MateMateService::isDyp($t)) return '';
        return '<input type="hidden" name="expected_forfeit" value="'.(int)$match->forfeit.'">'
            .'<label><input type="checkbox" name="forfeit" value="1"'.($match->forfeit?' checked':'').'> '.Text::_('COM_MATEMATE_RR_FORFEIT').'</label>';
    }

    public static function numbers(object $t,callable $name): string
    {
        $ids=json_decode($t->rr_start_order??'[]',true) ?: [];
        if (!$ids) return '';
        $html='<details><summary>'.Text::_('COM_MATEMATE_RR_NUMBERS').'</summary><ol>';
        foreach ($ids as $id) {
            if (MateMateService::isSingle($t)||MateMateService::isDyp($t)) $label=$name((int)$id);
            else $label=implode(' / ',array_map(static fn($p)=>$name((int)$p->id),MateMateService::teamPlayers((int)$id)));
            $html.='<li>'.$label.'</li>';
        }
        return $html.'</ol></details>';
    }

    public static function numberForm(object $t,array $names,string $action): string
    {
        if (!empty($t->rule_profile) || !$names || $t->status!=='planned') return '';
        $order=array_flip(json_decode($t->rr_start_order??'[]',true) ?: []);
        $html='<details><summary>'.Text::_('COM_MATEMATE_RR_ASSIGN').'</summary>'.SingleRenderer::form('set_start_numbers',(int)$t->id,$action,true);
        $i=0;
        foreach ($names as $id=>$name) {
            $i++;
            $number=isset($order[$id]) ? $order[$id]+1 : $i;
            $html.='<label class="d-block">'.$name.' <input type="number" min="1" max="'.count($names).'" name="start_numbers['.$id.']" value="'.$number.'"></label>';
        }
        return $html.'<button name="number_mode" value="manual">'.Text::_('COM_MATEMATE_RR_SAVE').'</button> <button name="number_mode" value="random" formnovalidate>'.Text::_('COM_MATEMATE_RR_RANDOM').'</button></form></details>';
    }
}
