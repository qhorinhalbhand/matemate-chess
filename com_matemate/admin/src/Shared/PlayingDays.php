<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

final class PlayingDays
{
    public static function validate(string $start, string $input): array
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
        if (array_sum($days)>255) {
            throw new \InvalidArgumentException('Höchstens 255 Zeitfenster sind möglich.');
        }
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

    private static function automatic(object $t): bool
    {
        return MateMateService::isSingleRoundRobin($t) || MateMateService::isRoundRobin($t)
            || MateMateService::isSingleKnockout($t);
    }

    private static function rounds(object $t, int $entries): int
    {
        if ($entries < 2) return 0;
        if (MateMateService::isSingleKnockout($t)) {
            return (int)ceil(log($entries, 2));
        }
        // An odd Berger field includes an empty slot.
        return ($entries - 1 + $entries % 2) * ($t->format === MateMateService::FORMAT_SINGLE_RR_DOUBLE ? 2 : 1);
    }

    public static function expectation(object $t, int $entries): int
    {
        if (!self::automatic($t)) return 0;
        if ($entries < 0 || $entries === 1 || $entries > 4294967295 || self::rounds($t, $entries) > 255) {
            throw new \InvalidArgumentException(Text::_('COM_MATEMATE_DAYS_BAD_EXPECTED'));
        }
        return $entries;
    }

    /** Derive the projection from current entries, never write it over the draw or saved dates. */
    public static function plan(object $t, ?int $entries = null): array
    {
        $provisional = $t->status === 'planned';
        $actual = (int)$t->rounds;
        $forecast = 0;
        $auto = self::automatic($t);
        if ($provisional && $auto) {
            if ($entries === null) {
                $id = (int)$t->id;
                $entries = match ($t->format) {
                    MateMateService::FORMAT_RR_FIXED => count(MateMateService::activeTeams($id)),
                    MateMateService::FORMAT_RR_RANDOM => intdiv(count(MateMateService::activeParticipants($id)), 2),
                    default => count(MateMateService::activeParticipants($id)),
                };
            }
            $actual = self::rounds($t, $entries);
            $forecast = self::rounds($t, (int)($t->expected_entries ?? 0));
        }

        $days = json_decode($t->round_days ?? '[]', true) ?: [];
        $times = json_decode($t->round_times ?? '[]', true) ?: [];
        $dated = array_sum($days);
        // Until enough participants register, show dates against the estimate.
        $target = $actual ?: ($forecast ?: $dated);
        $missing = max(0, $target - $dated);
        $unused = max(0, $dated - $target);
        $untimed = 0;
        $round = 0;
        foreach ($days as $date=>$count) {
            for ($i=0; $i<$count && $round<$target; $i++, $round++) {
                if (($times[$date][$i] ?? '-') === '-') $untimed++;
            }
        }
        return compact('provisional','auto','actual','forecast','target','dated','missing','unused','untimed');
    }

    public static function incomplete(object $t): bool
    {
        $plan = self::plan($t);
        return $plan['missing'] > 0 || $plan['untimed'] > 0;
    }

    public static function confirmation(object $t): string
    {
        if ($t->status !== 'planned' || !self::incomplete($t)) return '';
        return '<label class="d-block alert alert-warning"><input type="checkbox" required name="confirm_schedule" value="1"> '
            .Text::_('COM_MATEMATE_DAYS_CONFIRM').'</label>';
    }

    public static function fields(?object $t): string
    {
        $expected = '';
        if (!$t || (($t->status ?? '') === 'planned' && self::automatic($t))) {
            $expected = '<label data-expected-entries>'.Text::_('COM_MATEMATE_DAYS_EXPECTED')
                .'<input class="form-control" type="number" name="expected_entries" min="2" value="'
                .((int)($t->expected_entries ?? 0) ?: '').'"></label>';
        }
        return '<details class="mb-3"'.(!empty($t->round_days)||!empty($t->expected_entries)?' open':'').'><summary>'.Text::_('COM_MATEMATE_DAYS_PLAN').'</summary>'
            .$expected.'<label class="d-block">'.Text::_('COM_MATEMATE_DAYS_INPUT').' <textarea class="form-control" name="round_days" rows="3" placeholder="09-01-2027 2 09:00 11:30&#10;10-01-2027 1 10:00">'.MateMateService::h(self::lines($t)).'</textarea></label>'
            .'<output class="small" data-format="'.MateMateService::h($t->format ?? '').'" data-calendar-preview data-rounds="'.Text::_('COM_MATEMATE_DAYS_ROUNDS').'" data-slots="'.Text::_('COM_MATEMATE_DAYS_SLOTS').'"></output></details>';
    }

    private static function range(int $first, int $last): string
    {
        return $first === $last ? Text::_('COM_MATEMATE_DAYS_ROUND').' '.$first
            : Text::_('COM_MATEMATE_DAYS_ROUNDS').' '.$first.'–'.$last;
    }

    public static function summary(object $t, bool $management = false): string
    {
        $plan = self::plan($t);
        $target = $plan['target'];
        $days = json_decode($t->round_days ?? '[]', true) ?: [];
        $times = json_decode($t->round_times ?? '[]', true) ?: [];
        $state = $plan['provisional'] ? 'PROVISIONAL' : 'FINAL';
        $html = '<section class="matemate-section"><h3>'.Text::_('COM_MATEMATE_DAYS_TITLE').' · '.Text::_('COM_MATEMATE_DAYS_'.$state).'</h3>';
        if ($management) {
            $stats = [];
            if ($plan['forecast']) $stats[] = Text::_('COM_MATEMATE_DAYS_FORECAST').' '.$plan['forecast'];
            foreach (['actual','dated','missing','untimed','unused'] as $key) {
                $stats[] = Text::_('COM_MATEMATE_DAYS_'.strtoupper($key)).' '.$plan[$key];
            }
            $html .= '<p>'.implode(' · ', $stats).'</p>';
        }
        if (!$target) return $html.'<p>'.Text::_('COM_MATEMATE_DAYS_PENDING').'</p></section>';

        $html .= '<ul>';
        $first = 1;
        foreach ($days as $date=>$count) {
            $label = MateMateService::h(implode('.', array_reverse(explode('-', $date))));
            $end = $first + $count - 1;
            $last = min($end, $target);
            if ($first <= $last && !isset($times[$date])) {
                $html .= '<li>'.$label.' · '.self::range($first,$last).' · '.Text::_('COM_MATEMATE_DAYS_NO_TIME').'</li>';
            } else {
                for ($i=$first; $i<=$last; $i++) {
                    $time = $times[$date][$i-$first] ?? '-';
                    $html .= '<li>'.$label.' · '.self::range($i,$i).' · '
                        .($time === '-' ? Text::_('COM_MATEMATE_DAYS_NO_TIME') : MateMateService::h($time)).'</li>';
                }
            }
            if ($management && $end > $target) {
                for ($i=max($target+1,$first); $i<=$end; $i++) {
                    $time = $times[$date][$i-$first] ?? '-';
                    $html .= '<li>'.Text::_('COM_MATEMATE_DAYS_UNUSED').' · '.$label
                        .($time === '-' ? '' : ' · '.MateMateService::h($time)).'</li>';
                }
            }
            $first = $end + 1;
        }
        if ($plan['missing']) {
            $html .= '<li>'.self::range($first,$target).' · '.Text::_('COM_MATEMATE_DAYS_PENDING').'</li>';
        }
        return $html.'</ul></section>';
    }
}
