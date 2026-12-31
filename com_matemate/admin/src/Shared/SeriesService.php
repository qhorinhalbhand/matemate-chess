<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use DomainException;
use InvalidArgumentException;
use Throwable;

require_once __DIR__.'/SeriesScoring.php';
require_once __DIR__.'/Chess960.php';
require_once __DIR__.'/Overview.php';

final class SeriesService
{
    private const SELECT_SERIES = 'SELECT s.*, (a.series_id IS NOT NULL) AS archived FROM `#__matemate_series` s'
        .' LEFT JOIN `#__matemate_series_archive` a ON a.series_id = s.id';

    public static function publishedList(bool $archived): array
    {
        return Overview::filter(self::overview(true), $archived ? 'completed' : 'current', '', \Joomla\CMS\Factory::getDate()->format('Y-m-d'));
    }

    /** Fetch the events for the overview in one query, also on the public listing. */
    public static function overview(bool $public): array
    {
        $db = MateMateService::db();
        $series = $db->setQuery(self::SELECT_SERIES.($public ? ' WHERE s.published = 1' : ''))->loadObjectList();
        $query = 'SELECT e.series_id, t.status, t.event_date, t.event_time, t.registration_minutes, t.round_days, t.rounds, t.discipline, t.format FROM #__matemate_series_events e'
            .' JOIN #__matemate_tournaments t ON t.id = e.tournament_id'
            .' JOIN #__matemate_series s ON s.id = e.series_id'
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
            $db = MateMateService::db();
            if ($archived) {
                if (!$db->setQuery('SELECT series_id FROM `#__matemate_series_archive` WHERE series_id = '.$id)->loadResult()) {
                    $db->setQuery('INSERT INTO `#__matemate_series_archive` (series_id) VALUES ('.$id.')')->execute();
                }
            } else {
                $db->setQuery('DELETE FROM `#__matemate_series_archive` WHERE series_id = '.$id)->execute();
            }
        });
    }

    public static function all(): array
    {
        return MateMateService::db()->setQuery(self::SELECT_SERIES.' ORDER BY s.title, s.id')->loadObjectList();
    }

    public static function find(int $id, bool $public = false): ?object
    {
        return MateMateService::db()->setQuery(self::SELECT_SERIES.' WHERE s.id = '.$id
            .($public ? ' AND published = 1' : ''))->loadObject() ?: null;
    }

    public static function events(int $id, bool $public = false): array
    {
        $events=MateMateService::db()->setQuery(
            'SELECT t.id, t.title, t.status, t.published, t.archived, t.event_date, t.event_time, t.registration_minutes, t.time_control, t.nickname_only, t.format, t.discipline, t.opening_plan'
            .' FROM `#__matemate_series_events` AS e JOIN `#__matemate_tournaments` AS t ON t.id = e.tournament_id'
            .' WHERE e.series_id = '.$id
            .($public ? ' AND t.published = 1' : '').' ORDER BY t.event_date, t.id'
        )->loadObjectList();
        foreach ($events as $event) {
            $event->positions=Chess960::releases($event);
            if ($public && ($event->discipline??'')==='opening') {
                foreach (MateMateService::rounds((int)$event->id) as $round) {
                    $board=OpeningDisplay::data(OpeningPlan::snapshot($event,$round));
                    if ($board) $event->openings[(int)$round->round_no]=$board;
                }
            }
            unset($event->opening_plan);
        }
        return $events;
    }

    public static function save(int $id, string $title, mixed $planned, mixed $drops, mixed $bonus, string $points, bool $published, ?array $order=null, ?string $venue=null, ?string $calendar=null,bool $teams=false): int
    {
        $title = trim($title);
        if ($id < 0 || !preg_match('/\A.{1,190}\z/us', $title)) {
            throw new InvalidArgumentException('COM_MATEMATE_SERIES_INVALID_TITLE');
        }
        $settings = SeriesScoring::settings($planned, $drops, $bonus, $points);
        $row = (object) [
            'title' => $title, 'planned' => $settings['planned'], 'drops' => $settings['drops'],
            'bonus' => $settings['bonus'], 'placement_points' => implode(',', $settings['points']),
            'published' => (int) $published,
        ];
        if ($venue!==null) $row->venue_snapshot=$venue;
        if ($calendar!==null) $row->calendar_config=$calendar;
        if ($order!==null) $row->ranking_order = implode(',',SeriesScoring::order($order));
        if ($id === 0) {
            $db=MateMateService::db();
            $db->transactionStart();
            try {
                $db->insertObject('#__matemate_series', $row, 'id');
                if ($teams) SeriesTeams::create((int)$row->id);
                $db->transactionCommit();
            } catch (Throwable $e) { $db->transactionRollback(); throw $e; }
            return (int) $row->id;
        }
        self::locked($id, static function () use ($id, $row): void {
            if (count(self::events($id)) > $row->planned) {
                throw new DomainException('COM_MATEMATE_SERIES_TOO_MANY_LINKS');
            }
            $row->id = $id;
            MateMateService::db()->updateObject('#__matemate_series', $row, 'id');
        });
        return $id;
    }

    /** Caller owns the transaction covering insertion of the new event and its link. */
    public static function lockForCreation(int $id): object
    {
        $series=MateMateService::db()->setQuery('SELECT * FROM #__matemate_series WHERE id='.$id.' FOR UPDATE')->loadObject();
        if (!$series || self::find($id)->archived || count(self::events($id)) >= (int)$series->planned) {
            throw new DomainException('COM_MATEMATE_VENUE_SERIES_INVALID');
        }
        return $series;
    }

    public static function attach(int $id,int $eventId): void
    {
        $event=MateMateService::tournament($eventId);
        if (!$event || (class_exists(SeriesTeams::class) && SeriesTeams::config($id) && !SeriesTeams::supported($event))) {
            throw new DomainException('COM_MATEMATE_SERIES_EVENT_MISSING');
        }
        MateMateService::db()->setQuery("INSERT INTO #__matemate_series_events (series_id,tournament_id) VALUES ($id,$eventId)")->execute();
    }

    public static function link(int $id, int $eventId): void
    {
        self::locked($id, static function (object $series) use ($id, $eventId): void {
            $events = self::events($id);
            if (in_array($eventId, array_map('intval', array_column($events, 'id')), true)) {
                throw new DomainException('COM_MATEMATE_SERIES_DUPLICATE');
            }
            if (count($events) >= (int) $series->planned) {
                throw new DomainException('COM_MATEMATE_SERIES_TOO_MANY_LINKS');
            }
            self::attach($id,$eventId);
        });
    }

    public static function unlink(int $id, int $eventId): void
    {
        self::locked($id, static function () use ($id, $eventId): void {
            if (class_exists(SeriesTeams::class)) SeriesTeams::detach($id,$eventId);
            MateMateService::db()->setQuery('DELETE FROM `#__matemate_series_events` WHERE series_id = '.$id
                .' AND tournament_id = '.$eventId)->execute();
        });
    }

    private static function locked(int $id, callable $operation): void
    {
        $db = MateMateService::db();
        $db->transactionStart();
        try {
            $row = $db->setQuery('SELECT * FROM `#__matemate_series` WHERE id = '.$id.' FOR UPDATE')->loadObject();
            if (!$row) {
                throw new DomainException('COM_MATEMATE_SERIES_MISSING');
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
        $settings['order'] = explode(',',$series->ranking_order??'total');
        $teamConfig=class_exists(SeriesTeams::class)?SeriesTeams::config($id):null;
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
            if ($teamConfig) {
                $entries=SeriesTeams::entries(MateMateService::tournament($eventId));
                foreach (MateMateService::standings($eventId) as $row) {
                    $local=(int)($row->team_id??0);
                    if (!isset($entries[$local])) continue;
                    $ref=SeriesTeams::eligible($teamConfig,$eventId,$local,$entries[$local]);
                    if (!$ref) continue;
                    $placements[$eventId][$ref]=(int)$row->rank;
                    $names[$ref]=$teamConfig['teams'][$ref]['name'];
                }
                continue;
            }
            $attended = MateMateService::seriesAttendance($event);
            foreach (MateMateService::standings($eventId) as $row) {
                $players = isset($row->player) ? [(int) $row->player->player_id] : array_column($row->players, 'id');
                foreach ($players as $playerId) {
                    if (!isset($attended[$playerId])) {
                        continue;
                    }
                    $rank = (int) $row->rank;
                    $placements[$eventId][$playerId] = min($placements[$eventId][$playerId] ?? $rank, $rank);
                }
            }
            $participants = MateMateService::tournamentPlayers($eventId);
            $aliases=$public && (int)($event->nickname_only??0)===1?TournamentRules::eventAliases($eventId,$participants):[];
            foreach ($participants as $player) {
                $playerId = (int) $player->player_id;
                if (!isset($placements[$eventId][$playerId])) {
                    continue;
                }
                $restricted = $public ? PublicIdentity::restrictedLabel($player) : null;
                $names[$playerId] = $restricted ?? $aliases[$playerId] ?? trim($player->snapshot_first.' '.$player->snapshot_last);
            }
        }
        return ['team_unit'=>(bool)$teamConfig,'series' => $series, 'events' => $events, 'rows' => SeriesScoring::standings($settings, $placements),
            'names' => $names, 'upcoming' => $upcoming];
    }
}
