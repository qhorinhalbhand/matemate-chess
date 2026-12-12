<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class PlayingDays
{
    public static function validate(string $start, string $input, int $rounds): array
    {
        $days = $times = [];
        foreach (preg_split('/\R/u', trim($input)) as $line) {
            if (trim($line) === '') continue;
            $parts = preg_split('/\s+/', trim($line));
            $day = array_shift($parts);
            $count = array_shift($parts) ?? '';
            if (!preg_match('/^(\d{2})-(\d{2})-(\d{4})$/D', $day, $m)
                || !checkdate((int)$m[2], (int)$m[1], (int)$m[3])
                || !preg_match('/^[1-9]\d{0,2}$/D', $count) || count($parts) > (int)$count) {
                throw new \InvalidArgumentException('Datum (TT-MM-JJJJ), Rundenzahl und optional Startzeiten je Runde eingeben.');
            }
            $date = "$m[3]-$m[2]-$m[1]";
            if (!$days ? $date !== $start : $date <= array_key_last($days)) {
                throw new \InvalidArgumentException('Mit dem Turnierdatum beginnen und Spieltage aufsteigend eintragen.');
            }
            $previous = '';
            foreach ($parts as $time) {
                if ($time === '-') continue;
                if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time) || $time <= $previous) {
                    throw new \InvalidArgumentException('Startzeiten aufsteigend als HH:MM oder - angeben.');
                }
                $previous = $time;
            }
            $days[$date] = (int)$count;
            if ($parts) $times[$date] = $parts;
        }
        self::checkRoundCount($days, $rounds);
        return ['round_days'=>$days ? json_encode($days, JSON_THROW_ON_ERROR) : null,
                'round_times'=>$times ? json_encode($times, JSON_THROW_ON_ERROR) : null];
    }

    public static function lines(?object $t): string
    {
        $times = json_decode($t->round_times ?? '[]', true);
        $lines = [];
        foreach (json_decode($t->round_days ?? '[]', true) ?: [] as $date=>$count) {
            $lines[] = implode(' ', [implode('-', array_reverse(explode('-', $date))), $count, ...($times[$date] ?? [])]);
        }
        return implode("\n", $lines);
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
        return '<details class="mb-3"'.($days?' open':'').'><summary>'.Text::_('COM_MATEMATE_DAYS_PLAN').'</summary>'
            .'<label class="d-block">'.Text::_('COM_MATEMATE_DAYS_INPUT').' <textarea class="form-control" name="round_days" rows="3" placeholder="09-01-2027 2 09:00 11:30&#10;10-01-2027 1 10:00">'.MateMateService::h(self::lines($t)).'</textarea></label></details>';
    }

    public static function summary(object $t): string
    {
        $days=json_decode($t->round_days??'[]',true) ?: [];
        if (!$days) return '';
        $html='<section class="matemate-section"><h3>'.Text::_('COM_MATEMATE_DAYS_TITLE').'</h3><ul>';
        $times = json_decode($t->round_times ?? '[]', true);
        $first=1;
        foreach ($days as $date=>$count) {
            $last=$first+(int)$count-1;
            if (isset($times[$date])) {
                for ($i=0; $i<$count; $i++) {
                    $time = $times[$date][$i] ?? '-';
                    $html .= '<li>'.MateMateService::h(implode('.', array_reverse(explode('-', $date))))
                        .' · '.Text::_('COM_MATEMATE_DAYS_ROUND').' '.$first++.($time==='-'?'':' · '.MateMateService::h($time)).'</li>';
                }
                continue;
            }
            $html.='<li>'.MateMateService::h(implode('.',array_reverse(explode('-',$date)))).' · '.($last===$first?(Text::_('COM_MATEMATE_DAYS_ROUND').' '.$first):(Text::_('COM_MATEMATE_DAYS_ROUNDS').' '.$first).'–'.$last).'</li>';
            $first=$last+1;
        }
        return $html.'</ul></section>';
    }
}
