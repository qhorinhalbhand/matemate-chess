<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Language\Text;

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

    public static function summary(object $t): string
    {
        $date = implode('.', array_reverse(explode('-', $t->event_date)));
        if (!empty($t->event_time)) $date .= ' '.$t->event_time;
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
            $config = PrizeEngine::validate(is_array($raw) ? $raw : PrizeEngine::DEFAULTS, $t->event_date);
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
                $key[0] === 'o' => Text::_('COM_MATEMATE_EVENT_SENIOR').' '.$config[$key.'_age'],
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
