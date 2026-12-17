<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

final class Overview
{
    /** A series is complete once every planned event has been completed. */
    public static function series(object $series, array $events): object
    {
        $row = clone $series;
        $finished = 0;
        $started = false;
        $dates = [];
        $row->types = [];
        foreach ($events as $event) {
            $finished += (int) ($event->status === 'completed');
            $started = $started || $event->status !== 'planned';
            if ($event->status !== 'completed') {
                array_push($dates,...self::dates($event));
            }
            $row->types[] = self::type($event);
            $row->types[] = $event->format;
        }
        $row->status = $row->archived || $finished >= $row->planned ? 'completed' : ($started ? 'active' : 'planned');
        $row->playing_dates = $dates;
        $row->event_date = $dates ? min($dates) : '';
        return $row;
    }

    private static function dates(object $event): array
    {
        if (isset($event->playing_dates)) return $event->playing_dates;
        $days=json_decode($event->round_days??'[]',true) ?: [];
        // After the draw, surplus dates remain available to staff but cannot advertise a playing day.
        if ($days && ($event->status ?? '') !== 'planned' && ($event->rounds ?? 0)>0) {
            $remaining = (int)$event->rounds;
            $dates = [];
            foreach ($days as $date=>$count) {
                $dates[] = $date;
                $remaining -= $count;
                if ($remaining <= 0) break;
            }
            return $dates;
        }
        if ($days) return array_keys($days);
        $dates=array_filter([$event->event_date]);
        if (!empty($event->registration_minutes) && ($start=EventDetails::start($event))) {
            $dates[]=$start->format('Y-m-d');
        }
        return array_unique($dates);
    }

    private static function type(object $event): string
    {
        return str_starts_with($event->format, 'single_') ? ($event->discipline ?? 'classic') : 'tandem';
    }

    public static function filter(array $rows, string $status, string $type, string $today): array
    {
        $selected = [];
        foreach ($rows as $row) {
            $state = $row->archived ? 'completed' : $row->status;
            $upcoming=array_filter(self::dates($row),static fn($date)=>$date>=$today);
            $next=$state!=='completed' && $upcoming ? min($upcoming) : '';
            if ($status === 'current') {
                if ($state === 'completed' || ($state === 'planned' && $row->event_date && $next === '')) {
                    continue;
                }
            } elseif ($status !== 'all' && $status !== $state) {
                continue;
            }
            if ($type !== '' && !in_array($type, $row->types ?? [self::type($row), $row->format], true)) {
                continue;
            }
            $item=clone $row;
            $item->next_date=$next;
            $selected[] = $item;
        }
        $order = ['active'=>0, 'planned'=>1, 'completed'=>2];
        $sort = static fn(object $r): array => [$order[$r->archived ? 'completed' : $r->status] ?? 3,
            ($r->next_date ?: (($r->archived || $r->status==='completed') ? $r->event_date : '')) ?: '9999-12-31', $r->event_time ?? '', (int)$r->id];
        usort($selected, static fn(object $a, object $b): int => $sort($a) <=> $sort($b));
        return $selected;
    }
}
