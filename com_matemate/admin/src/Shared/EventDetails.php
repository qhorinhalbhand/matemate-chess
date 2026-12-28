<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

require_once __DIR__.'/CalendarDates.php';

/** Venue-local time, independent of server and viewer time zones. */
final class EventDetails
{
    public static function validate(string $time, string $control): array
    {
        $time = trim($time);
        if ($time !== '' && !preg_match('/\A(?:[01]\d|2[0-3]):[0-5]\d\z/', $time)) {
            throw new \InvalidArgumentException(Text::_('COM_MATEMATE_EVENT_BAD_TIME'));
        }
        $control = self::plain($control, 160);
        return ['event_time'=>$time === '' ? null : $time, 'time_control'=>$control === '' ? null : $control];
    }

    public static function plain(mixed $raw, int $max): string
    {
        if (!is_string($raw) || !preg_match('/\A[^<>\p{Cc}]{0,'.$max.'}\z/u', $raw)) {
            throw new \InvalidArgumentException(Text::_('COM_MATEMATE_EVENT_BAD_TEXT'));
        }
        return trim($raw);
    }

    public static function registration(string $time, mixed $raw): int
    {
        if (!is_int($raw) && !is_string($raw) || !preg_match('/^\d+$/D', (string)$raw)
            || (int)$raw > 4294967295 || (trim($time)==='' && (int)$raw>0)) {
            throw new \InvalidArgumentException(Text::_('COM_MATEMATE_EVENT_PERIOD_ERROR'));
        }
        return (int)$raw;
    }

    /** Registration lasts the specified elapsed minutes even across clock changes. */
    public static function start(object $t): ?\DateTimeImmutable
    {
        if (empty($t->event_time)) return null;
        $date = new \DateTimeImmutable($t->event_date.' '.$t->event_time, CalendarDates::zone());
        return $date->setTimestamp($date->getTimestamp()+60*(int)($t->registration_minutes ?? 0));
    }

    public static function points(string $raw): float
    {
        $raw = str_replace(',', '.', trim($raw));
        if (!preg_match('/^[+-]?(?:\d+(?:\.\d{0,2})?|\.\d{1,2})$/D', $raw)) {
            throw new \InvalidArgumentException(Text::_('COM_MATEMATE_EVENT_POINTS_ERROR'));
        }
        return (float)$raw;
    }

    public static function officials(array $roles): ?string
    {
        $staff=[];
        for ($i=0;$i<=8;$i++) {
            $role=$roles[$i]??[];
            if (!is_array($role)) throw new \InvalidArgumentException(Text::_('COM_MATEMATE_EVENT_BAD_TEXT'));
            $name=self::plain($role['name']??'',120);
            $email=self::plain($role['email']??'',254);
            $phone=self::plain($role['phone']??'',60);
            if ($email!=='' && !filter_var($email,FILTER_VALIDATE_EMAIL)) {
                throw new \InvalidArgumentException(Text::_('COM_MATEMATE_EVENT_EMAIL_ERROR'));
            }
            if ($name==='' && $email==='' && $phone==='') continue;
            $staff[$i]=compact('name','email','phone')+[
                'show_email'=>$email!=='' && ($role['show_email']??'')==='1',
                'show_phone'=>$phone!=='' && ($role['show_phone']??'')==='1',
            ];
        }
        return $staff ? json_encode($staff,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE) : null;
    }

    public static function contacts(object $t): string
    {
        if (empty($t->published)) return '';
        $html='';
        foreach (json_decode($t->officials??'[]',true) ?: [] as $i=>$role) {
            $parts=[$role['name']];
            foreach (['email','phone'] as $field) {
                if (($role['show_'.$field]??false)===true) $parts[]=$role[$field];
            }
            $line=implode(' · ',array_filter($parts,'strlen'));
            if ($line!=='') $html.='<dt>'.Text::_('COM_MATEMATE_EVENT_ROLE_'.$i).'</dt><dd>'.MateMateService::h($line).'</dd>';
        }
        return $html==='' ? '' : '<section class="matemate-section"><h3>'.Text::_('COM_MATEMATE_EVENT_STAFF').'</h3><dl>'.$html.'</dl></section>';
    }

    public static function summary(object $t): string
    {
        $date = implode('.', array_reverse(explode('-', $t->event_date)));
        if ($start=self::start($t)) {
            if (!empty($t->registration_minutes)) $date .= ' · '.Text::_('COM_MATEMATE_EVENT_FROM').' '.$t->event_time;
            $date .= ' · '.Text::_('COM_MATEMATE_EVENT_START').' '.$start->format($start->format('Y-m-d')===$t->event_date ? 'H:i' : 'd.m.Y H:i');
        }
        if (($t->time_control ?? '') !== '') $date .= ' · '.Text::_('COM_MATEMATE_EVENT_CONTROL').' '.$t->time_control;
        return $date;
    }

    public static function nextDate(object $row): string
    {
        if (empty($row->next_date)) return '';
        return Text::_('COM_MATEMATE_DAYS_NEXT').' '.implode('.',array_reverse(explode('-',$row->next_date)));
    }

    public static function overviewSummary(object $row): string
    {
        $summary=self::summary($row);
        if (!empty($row->next_date) && $row->next_date!==$row->event_date) $summary.=' · '.self::nextDate($row);
        return $summary;
    }

    public static function offers(object $t): string
    {
        $raw = json_decode((string)($t->prize_config ?? ''), true);
        if (!$raw && $t->status === 'completed') return '';
        try {
            $config = PrizeEngine::validate(is_array($raw) ? $raw : PrizeEngine::DEFAULTS, (string)AgeClass::year($t));
        } catch (\InvalidArgumentException) {
            return '';
        }
        $html = '<section class="matemate-section"><h3>'.Text::_('COM_MATEMATE_EVENT_PRIZES').'</h3><ul>';
        foreach (PrizeEngine::KEYS as $key) {
            if (!isset($config[$key])) continue;
            $label = match (true) {
                str_starts_with($key,'rank') => sprintf(Text::_('COM_MATEMATE_EVENT_RANK'), substr($key,4)),
                $key === 'female' => Text::_('COM_MATEMATE_EVENT_FEMALE'),
                $key[0] === 'u' => Text::_('COM_MATEMATE_EVENT_YOUTH').' '.$config[$key.'_year'],
                // A completed event may have used the older birthday-based rule.
                $key[0] === 'o' && $t->status==='completed' => $config[$key.'_age'].'+',
                $key[0] === 'o' => sprintf(Text::_('COM_MATEMATE_AGE_OLDER'), $config[$key.'_age'],
                    AgeClass::cutoff(AgeClass::year($t), $config[$key.'_age'])),
                default => Text::_('COM_MATEMATE_EVENT_RATING').' '.$config[$key.'_limit'].' '.match ($t->discipline ?? 'tandem') {
                    'classic','opening' => strtoupper($config['rating_source']),
                    'rapid' => 'Rapid-ELO', 'blitz' => 'Blitz-ELO', '960' => 'Chess960-ELO', default => 'Tandem-ELO',
                },
            };
            if (isset($config[$key.'_amount'])) $label .= ' · '.$config[$key.'_amount'];
            $html .= '<li>'.MateMateService::h($label).'</li>';
        }
        return $html.'</ul></section>';
    }
}
