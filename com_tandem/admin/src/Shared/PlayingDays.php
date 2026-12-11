<?php
namespace Tandem\Component\Tandem\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class PlayingDays
{
    /** Simple controls use minutes plus an optional increment in seconds. */
    public static function baseMinutes(string $control,string $stated): ?int
    {
        if (preg_match('/^\s*(\d{1,4})\s*(?:min(?:uten|utes)?\.?)?(?:\s*(?:\+|plus)\s*\d+\s*(?:s(?:ek(?:unden)?|ec(?:onds)?)?\.?)?(?:\s+(?:je Zug|pro Zug|per move))?)?\s*$/iu',$control,$m)) {
            return (int)$m[1];
        }
        if ($stated==='') return null;
        if ($control==='' || !preg_match('/^[1-9]\d{0,3}$/D',$stated)) throw new \InvalidArgumentException('Bitte die Grundbedenkzeit der ersten Zeitkontrolle in Minuten angeben.');
        return (int)$stated;
    }

    /** Each line assigns the next consecutive rounds to a local calendar date. */
    public static function validate(string $start,string $control,string $stated,string $input,int $rounds): array
    {
        $base=self::baseMinutes($control,$stated);
        $days=[];
        foreach (preg_split('/\R/u',trim($input)) as $line) {
            if (trim($line)==='') continue;
            if (($base??0)<60) throw new \InvalidArgumentException('Mehrtägige Turniere benötigen mindestens 60 Minuten Grundbedenkzeit.');
            if (!preg_match('/^\s*((\d{4})-(\d{2})-(\d{2}))\s+([1-9]\d{0,2})\s*$/D',$line,$m) || !checkdate((int)$m[3],(int)$m[4],(int)$m[2])) {
                throw new \InvalidArgumentException('Je Zeile ein gültiges Datum (JJJJ-MM-TT) und die Anzahl der Runden eingeben.');
            }
            if ((!$days && $m[1]!==$start) || ($days && $m[1]<=array_key_last($days))) {
                throw new \InvalidArgumentException('Mit dem Turnierdatum beginnen und Spieltage aufsteigend eintragen.');
            }
            $days[$m[1]]=(int)$m[5];
        }
        self::checkRoundCount($days,$rounds);
        return ['base_minutes'=>$base,'round_days'=>$days?json_encode($days,JSON_THROW_ON_ERROR):null];
    }

    public static function checkRoundCount(array $days,int $rounds): void
    {
        if ($days && ($rounds>0 && array_sum($days)!==$rounds || array_sum($days)>255)) {
            throw new \InvalidArgumentException('Die Spieltage müssen alle vorgesehenen Runden abdecken (höchstens 255).');
        }
    }

    public static function fields(?object $t): string
    {
        $days=json_decode($t->round_days??'[]',true) ?: [];
        $lines=[];
        foreach ($days as $date=>$count) $lines[]=$date.' '.$count;
        return '<details class="mb-3"'.($days?' open':'').'><summary>'.Text::_('COM_TANDEM_DAYS_PLAN').'</summary>'
            .'<label class="d-block">'.Text::_('COM_TANDEM_DAYS_BASE').' <input class="form-control" type="number" name="base_minutes" min="1" max="9999" value="'.TandemService::h($t->base_minutes??'').'"></label>'
            .'<label class="d-block">'.Text::_('COM_TANDEM_DAYS_INPUT').' <textarea class="form-control" name="round_days" rows="3" placeholder="2027-01-09 2&#10;2027-01-10 2&#10;2027-01-17 1">'.TandemService::h(implode("\n",$lines)).'</textarea></label></details>';
    }

    public static function summary(object $t): string
    {
        $days=json_decode($t->round_days??'[]',true) ?: [];
        if (!$days) return '';
        $html='<section class="tandem-section"><h3>'.Text::_('COM_TANDEM_DAYS_TITLE').'</h3><ul>';
        $first=1;
        foreach ($days as $date=>$count) {
            $last=$first+(int)$count-1;
            $html.='<li>'.TandemService::h(implode('.',array_reverse(explode('-',$date)))).' · '.($last===$first?(Text::_('COM_TANDEM_DAYS_ROUND').' '.$first):(Text::_('COM_TANDEM_DAYS_ROUNDS').' '.$first).'–'.$last).'</li>';
            $first=$last+1;
        }
        return $html.'</ul></section>';
    }
}
