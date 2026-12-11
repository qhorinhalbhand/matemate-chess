<?php
namespace Tandem\Component\Tandem\Administrator\Shared;

\defined('_JEXEC') or die;

use DomainException;
use InvalidArgumentException;
use Throwable;

require_once __DIR__.'/SeriesScoring.php';
require_once __DIR__.'/Overview.php';

final class SeriesService
{
    private const SELECT_SERIES = 'SELECT s.*, (a.series_id IS NOT NULL) AS archived FROM `#__tandem_series` s'
        .' LEFT JOIN `#__tandem_series_archive` a ON a.series_id = s.id';

    public static function publishedList(bool $archived): array
    {
        return Overview::filter(self::overview(true), $archived ? 'completed' : 'current', '', \Joomla\CMS\Factory::getDate()->format('Y-m-d'));
    }

    /** Fetch the events for the overview in one query, also on the public listing. */
    public static function overview(bool $public): array
    {
        $db = TandemService::db();
        $series = $db->setQuery(self::SELECT_SERIES.($public ? ' WHERE s.published = 1' : ''))->loadObjectList();
        $query = 'SELECT e.series_id, t.status, t.event_date, t.round_days, t.discipline, t.format FROM #__tandem_series_events e'
            .' JOIN #__tandem_tournaments t ON t.id = e.tournament_id'
            .' JOIN #__tandem_series s ON s.id = e.series_id'
            .($public ? ' WHERE s.published = 1 AND t.published = 1' : '');
        $events = [];
        foreach ($db->setQuery($query)->loadObjectList() as $event) {
            $events[(int)$event->series_id][] = $event;
        }
        return array_map(static fn($row) => Overview::series($row, $events[(int)$row->id] ?? []), $series);
    }

    public static function setArchived(int $id, bool $archived): void
    {
        self::locked($id, static function () use ($id, $archived): void {
            $db = TandemService::db();
            if ($archived) {
                if (!$db->setQuery('SELECT series_id FROM `#__tandem_series_archive` WHERE series_id = '.$id)->loadResult()) {
                    $db->setQuery('INSERT INTO `#__tandem_series_archive` (series_id) VALUES ('.$id.')')->execute();
                }
            } else {
                $db->setQuery('DELETE FROM `#__tandem_series_archive` WHERE series_id = '.$id)->execute();
            }
        });
    }

    public static function all(): array
    {
        return TandemService::db()->setQuery(self::SELECT_SERIES.' ORDER BY s.title, s.id')->loadObjectList();
    }

    public static function find(int $id, bool $public = false): ?object
    {
        return TandemService::db()->setQuery(self::SELECT_SERIES.' WHERE s.id = '.$id
            .($public ? ' AND published = 1' : ''))->loadObject() ?: null;
    }

    public static function events(int $id, bool $public = false): array
    {
        return TandemService::db()->setQuery(
            'SELECT t.id, t.title, t.status, t.published, t.archived, t.event_date, t.event_time, t.time_control, t.format'
            .' FROM `#__tandem_series_events` AS e JOIN `#__tandem_tournaments` AS t ON t.id = e.tournament_id'
            .' WHERE e.series_id = '.$id
            .($public ? ' AND t.published = 1' : '').' ORDER BY t.event_date, t.id'
        )->loadObjectList();
    }

    public static function save(int $id, string $title, mixed $planned, mixed $drops, mixed $bonus, string $points, bool $published): int
    {
        $title = trim($title);
        if ($id < 0 || !preg_match('/\A.{1,190}\z/us', $title)) {
            throw new InvalidArgumentException('COM_TANDEM_SERIES_INVALID_TITLE');
        }
        $settings = SeriesScoring::settings($planned, $drops, $bonus, $points);
        $row = (object) [
            'title' => $title, 'planned' => $settings['planned'], 'drops' => $settings['drops'],
            'bonus' => $settings['bonus'], 'placement_points' => implode(',', $settings['points']),
            'published' => (int) $published,
        ];
        if ($id === 0) {
            TandemService::db()->insertObject('#__tandem_series', $row, 'id');
            return (int) $row->id;
        }
        self::locked($id, static function () use ($id, $row): void {
            if (count(self::events($id)) > $row->planned) {
                throw new DomainException('COM_TANDEM_SERIES_TOO_MANY_LINKS');
            }
            $row->id = $id;
            TandemService::db()->updateObject('#__tandem_series', $row, 'id');
        });
        return $id;
    }

    public static function link(int $id, int $eventId): void
    {
        self::locked($id, static function (object $series) use ($id, $eventId): void {
            $events = self::events($id);
            if (in_array($eventId, array_map('intval', array_column($events, 'id')), true)) {
                throw new DomainException('COM_TANDEM_SERIES_DUPLICATE');
            }
            if (count($events) >= (int) $series->planned) {
                throw new DomainException('COM_TANDEM_SERIES_TOO_MANY_LINKS');
            }
            if (!TandemService::tournament($eventId)) {
                throw new DomainException('COM_TANDEM_SERIES_EVENT_MISSING');
            }
            TandemService::db()->setQuery('INSERT INTO `#__tandem_series_events` (series_id, tournament_id)'
                .' VALUES ('.$id.', '.$eventId.')')->execute();
        });
    }

    public static function unlink(int $id, int $eventId): void
    {
        self::locked($id, static function () use ($id, $eventId): void {
            TandemService::db()->setQuery('DELETE FROM `#__tandem_series_events` WHERE series_id = '.$id
                .' AND tournament_id = '.$eventId)->execute();
        });
    }

    private static function locked(int $id, callable $operation): void
    {
        $db = TandemService::db();
        $db->transactionStart();
        try {
            $row = $db->setQuery('SELECT * FROM `#__tandem_series` WHERE id = '.$id.' FOR UPDATE')->loadObject();
            if (!$row) {
                throw new DomainException('COM_TANDEM_SERIES_MISSING');
            }
            $operation($row);
            $db->transactionCommit();
        } catch (Throwable $error) {
            $db->transactionRollback();
            throw $error;
        }
    }

    public static function results(int $id, bool $public): ?array
    {
        $series = self::find($id, $public);
        if (!$series) {
            return null;
        }
        $settings = SeriesScoring::settings($series->planned, $series->drops, $series->bonus, $series->placement_points);
        $events = $upcoming = $placements = $names = [];
        foreach (self::events($id, $public) as $event) {
            if ($event->status !== 'completed') {
                if (!$event->archived) {
                    $upcoming[] = $event;
                }
                continue;
            }
            $eventId = (int) $event->id;
            $events[$eventId] = $event;
            $attended = TandemService::seriesAttendance($event);
            foreach (TandemService::standings($eventId) as $row) {
                $players = isset($row->player) ? [(int) $row->player->player_id] : array_column($row->players, 'id');
                foreach ($players as $playerId) {
                    if (!isset($attended[$playerId])) {
                        continue;
                    }
                    $rank = (int) $row->rank;
                    $placements[$eventId][$playerId] = min($placements[$eventId][$playerId] ?? $rank, $rank);
                }
            }
            $participants = TandemService::tournamentPlayers($eventId);
            foreach ($participants as $player) {
                $playerId = (int) $player->player_id;
                if (!isset($placements[$eventId][$playerId])) {
                    continue;
                }
                $names[$playerId] = trim($player->snapshot_first.' '.$player->snapshot_last);
            }
        }
        return ['series' => $series, 'events' => $events, 'rows' => SeriesScoring::standings($settings, $placements),
            'names' => $names, 'upcoming' => $upcoming];
    }
}
