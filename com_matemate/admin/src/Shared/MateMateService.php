<?php
/**
 * MateMate Chess - shared persistence and tournament logic.
 * Joomla 6 / PHP 8.3+; deliberately dependency-free apart from Joomla DB.
 */
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

require_once __DIR__ . '/PublicIdentity.php';
require_once __DIR__ . '/PairingEngine.php';
require_once __DIR__ . '/RatingEngine.php';
require_once __DIR__ . '/Branding.php';
require_once __DIR__ . '/ModernRatings.php';
require_once __DIR__ . '/RatingRenderer.php';
require_once __DIR__ . '/TournamentRules.php';
require_once __DIR__ . '/PlayingDays.php';
require_once __DIR__ . '/BergerSchedule.php';
require_once __DIR__ . '/SingleEngine.php';
require_once __DIR__ . '/Knockout.php';
require_once __DIR__ . '/KnockoutRenderer.php';
require_once __DIR__ . '/SingleRenderer.php';
require_once __DIR__ . '/EventDetails.php';
require_once __DIR__ . '/OpeningBook.php';
require_once __DIR__ . '/PrizeEngine.php';
require_once __DIR__ . '/TournamentActions.php';
require_once __DIR__ . '/ReleaseInfo.php';
require_once __DIR__ . '/RoleSetup.php';
require_once __DIR__ . '/PlayerStatsRenderer.php';
require_once __DIR__ . '/SeriesService.php';

final class MateMateService
{
    public const FORMAT_SWISS_FIXED = 'swiss_fixed';
    public const FORMAT_RR_FIXED = 'rr_fixed';
    public const FORMAT_SWISS_RANDOM = 'swiss_random';
    public const FORMAT_RR_RANDOM = 'rr_random';
    public const FORMAT_MONSTER_DYP = 'monster_dyp';
    public const FORMAT_SINGLE_SWISS = 'single_swiss';
    public const FORMAT_SINGLE_KO = 'single_ko';
    public const FORMAT_SINGLE_KO_DOUBLE = 'single_ko_double';
    public const FORMAT_SINGLE_SWISS_DOUBLE = 'single_swiss_double';
    public const FORMAT_SINGLE_RR = 'single_rr';
    public const FORMAT_SINGLE_RR_DOUBLE = 'single_rr_double';

    public static function db(): DatabaseInterface
    {
        return Factory::getContainer()->get(DatabaseInterface::class);
    }

    private static function fetchAll($query): array
    {
        $db = self::db();
        $db->setQuery($query);
        return $db->loadObjectList() ?: [];
    }

    private static function fetchOne($query): ?object
    {
        $db = self::db();
        $db->setQuery($query);
        $row = $db->loadObject();
        return $row ?: null;
    }

    private static function insert(string $table, object $data): int
    {
        $db = self::db();
        $db->insertObject('#__matemate_' . $table, $data, 'id');
        return (int) $data->id;
    }

    private static function update(string $table, object $data): void
    {
        self::db()->updateObject('#__matemate_' . $table, $data, 'id');
    }

    /** Execute a write-heavy operation atomically. */
    private static function transactional(callable $callback)
    {
        $db = self::db();
        $db->transactionStart();
        try {
            $result = $callback();
            $db->transactionCommit();
            return $result;
        } catch (\Throwable $e) {
            $db->transactionRollback();
            throw $e;
        }
    }

    /** Serialize round generation, rating-mode changes and finalization. */
    private static function lockTournament(int $id): object
    {
        $db = self::db();
        $t = self::fetchOne('SELECT * FROM ' . $db->quoteName('#__matemate_tournaments')
            . ' WHERE id = ' . $id . ' FOR UPDATE');
        if (!$t) throw new \RuntimeException('Turnier nicht gefunden.');
        return $t;
    }

    private static function ratingModeData(string $mode,string $discipline): array
    {
        $system = match ($discipline) {'960'=>'glicko2', 'tandem'=>'openskill', default=>'unrated'};
        if ($mode==='auto') $mode=$system;
        if ($mode!=='unrated' && $mode!==$system) throw new \InvalidArgumentException('Ungültiger Wertungsmodus für diese Disziplin.');
        return ['rating_mode'=>$mode, 'rating_policy'=>''];
    }

    public static function changeRatingMode(int $id, string $mode): void
    {
        self::transactional(static function () use ($id, $mode): void {
            $t = self::lockTournament($id);
            if (!in_array($t->discipline,['tandem','960'],true) || !TournamentRules::canChangeRatingMode($t->status, count(self::rounds($id)))) {
                throw new \RuntimeException('Der Wertungsmodus ist für dieses Turnier gesperrt.');
            }
            self::update('tournaments', (object) (['id'=>$id, 'modified'=>Factory::getDate()->toSql()] + self::ratingModeData($mode,$t->discipline)));
        });
    }

    /** Count real matches in finalized rated events, including archived events. */
    public static function ratedMatchStats(int $playerId): array
    {
        $db = self::db();
        $q = $db->getQuery(true)->select('COUNT(*) AS played, COALESCE(SUM(CASE WHEN m.winner_team_id = tm.id THEN 1 ELSE 0 END), 0) AS wins')
            ->from($db->quoteName('#__matemate_matches', 'm'))
            ->join('INNER', $db->quoteName('#__matemate_teams', 'tm') . ' ON (tm.id = m.team1_id OR tm.id = m.team2_id) AND tm.tournament_id = m.tournament_id')
            ->join('INNER', $db->quoteName('#__matemate_tournaments', 't') . ' ON t.id = m.tournament_id')
            ->where('(tm.player1_id = ' . $playerId . ' OR tm.player2_id = ' . $playerId . ')')
            ->where('m.forfeit = 0')->where('m.winner_team_id IN (m.team1_id, m.team2_id)')
            ->where('t.status = ' . $db->quote('completed'))
            ->where('t.rating_mode = ' . $db->quote('openskill'));
        $row = self::fetchOne($q);
        $played = (int) ($row->played ?? 0);
        $wins = (int) ($row->wins ?? 0);
        return ['played'=>$played, 'wins'=>$wins, 'losses'=>$played-$wins];
    }

    public static function playerRatingStats(object $player): array
    {
        $stats = self::ratedMatchStats((int) $player->id);
        $db = self::db();
        $q = $db->getQuery(true)->select('MAX(GREATEST(value_before, value_after))')
            ->from($db->quoteName('#__matemate_rating_history'))->where('player_id = ' . (int) $player->id);
        $db->setQuery($q);
        $stats['peak'] = max((float) $player->tandem_elo, (float) $db->loadResult());
        return $stats;
    }

    /** Played games only, in completed events; walkovers, byes and bonus points are excluded. */
    public static function playerGameStats(int $playerId, bool $publishedOnly = true): array
    {
        $db=self::db();
        $out=array_fill_keys(['tandem','classic','rapid','blitz','960','opening'],['events'=>0,'played'=>0,'wins'=>0,'draws'=>0,'losses'=>0]);
        $completed=static function($q)use($db,$publishedOnly){
            $q->where('t.status = '.$db->quote('completed'));
            if($publishedOnly)$q->where('t.published = 1');
            return $q;
        };
        $q=$db->getQuery(true)->select('t.discipline, COUNT(*) AS events')->from($db->quoteName('#__matemate_tournament_players','tp'))
            ->join('INNER',$db->quoteName('#__matemate_tournaments','t').' ON t.id = tp.tournament_id')->where('tp.player_id = '.$playerId)->group('t.discipline');
        foreach(self::fetchAll($completed($q)) as $row)if(isset($out[$row->discipline]))$out[$row->discipline]['events']=(int)$row->events;
        $q=$db->getQuery(true)->select('t.discipline, COUNT(*) AS played, SUM(CASE WHEN (g.white_id = '.$playerId.' AND g.result = '.$db->quote('white').') OR (g.black_id = '.$playerId.' AND g.result = '.$db->quote('black').') THEN 1 ELSE 0 END) AS wins, SUM(CASE WHEN g.result = '.$db->quote('draw').' THEN 1 ELSE 0 END) AS draws')
            ->from($db->quoteName('#__matemate_single_games','g'))->join('INNER',$db->quoteName('#__matemate_tournaments','t').' ON t.id = g.tournament_id')
            ->where('(g.white_id = '.$playerId.' OR g.black_id = '.$playerId.')')->where('g.result IN ('.$db->quote('white').','.$db->quote('black').','.$db->quote('draw').')')->group('t.discipline');
        foreach(self::fetchAll($completed($q)) as $row)if(isset(SingleEngine::DISCIPLINES[$row->discipline])){
            $played=(int)$row->played;$wins=(int)$row->wins;$draws=(int)$row->draws;
            $out[$row->discipline]=['events'=>$out[$row->discipline]['events'],'played'=>$played,'wins'=>$wins,'draws'=>$draws,'losses'=>$played-$wins-$draws];
        }
        $q=$db->getQuery(true)->select('COUNT(*) AS played, COALESCE(SUM(CASE WHEN m.winner_team_id = tm.id THEN 1 ELSE 0 END),0) AS wins')
            ->from($db->quoteName('#__matemate_matches','m'))->join('INNER',$db->quoteName('#__matemate_teams','tm').' ON (tm.id = m.team1_id OR tm.id = m.team2_id) AND tm.tournament_id = m.tournament_id')
            ->join('INNER',$db->quoteName('#__matemate_tournaments','t').' ON t.id = m.tournament_id')->where('(tm.player1_id = '.$playerId.' OR tm.player2_id = '.$playerId.')')->where('m.forfeit = 0')->where('m.winner_team_id IN (m.team1_id, m.team2_id)');
        $row=self::fetchOne($completed($q));$played=(int)($row->played??0);$wins=(int)($row->wins??0);
        $out['tandem']=['events'=>$out['tandem']['events'],'played'=>$played,'wins'=>$wins,'draws'=>0,'losses'=>$played-$wins];
        return $out;
    }

    public static function h($value): string
    {
        return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public static function formatName(?object $player): string
    {
        if (!$player) return 'Unbekannt';
        $name = trim(($player->first_name ?? '') . ' ' . ($player->last_name ?? ''));
        return $name . (!empty($player->nickname) ? ' (' . $player->nickname . ')' : '');
    }

    public static function formats(): array
    {
        return [
            self::FORMAT_SWISS_FIXED => 'Schweizer System – feste Teams',
            self::FORMAT_RR_FIXED => 'Rundenturnier – feste Teams',
            self::FORMAT_SWISS_RANDOM => 'Schweizer System – zufällige Teams',
            self::FORMAT_RR_RANDOM => 'Rundenturnier – zufällige Teams',
            self::FORMAT_MONSTER_DYP => 'MonsterDYP – wechselnde Teams',
            self::FORMAT_SINGLE_SWISS => 'Einzel – Schweizer System (Vereinsmodus)',
            self::FORMAT_SINGLE_KO => 'Einzel – KO-System',
            self::FORMAT_SINGLE_KO_DOUBLE => 'Einzel – KO-System mit Doppelpartien',
            self::FORMAT_SINGLE_SWISS_DOUBLE => 'Einzel – Schweizer System mit Doppelpartien',
            self::FORMAT_SINGLE_RR => 'Einzel – Rundenturnier',
            self::FORMAT_SINGLE_RR_DOUBLE => 'Einzel – Doppelrundenturnier',
        ];
    }

    public static function isSingle(object $tournament): bool
    {
        return in_array($tournament->format,[self::FORMAT_SINGLE_SWISS,self::FORMAT_SINGLE_SWISS_DOUBLE,self::FORMAT_SINGLE_RR,self::FORMAT_SINGLE_RR_DOUBLE,self::FORMAT_SINGLE_KO,self::FORMAT_SINGLE_KO_DOUBLE],true);
    }

    public static function isSingleKnockout(object $t): bool
    {return in_array($t->format,[self::FORMAT_SINGLE_KO,self::FORMAT_SINGLE_KO_DOUBLE],true);}

    public static function isSingleDoubleSwiss(object $t): bool
    {return $t->format===self::FORMAT_SINGLE_SWISS_DOUBLE;}

    public static function isSingleRoundRobin(object $t): bool
    {
        return in_array($t->format,[self::FORMAT_SINGLE_RR,self::FORMAT_SINGLE_RR_DOUBLE],true);
    }

    public static function formatLabel(object $t): string
    {
        $base=self::formats()[$t->format]??$t->format;
        return self::isSingle($t)?$base.' · '.(SingleEngine::DISCIPLINES[$t->discipline??'classic']??'Schach'):$base;
    }

    public static function isDyp(object $tournament): bool
    {
        return $tournament->format === self::FORMAT_MONSTER_DYP;
    }

    public static function isRoundRobin(object $tournament): bool
    {
        return in_array($tournament->format, [self::FORMAT_RR_FIXED, self::FORMAT_RR_RANDOM], true);
    }

    public static function isRandom(object $tournament): bool
    {
        return in_array($tournament->format, [self::FORMAT_SWISS_RANDOM, self::FORMAT_RR_RANDOM], true);
    }

    public static function players(bool $activeOnly = false): array
    {
        $db = self::db();
        $query = $db->getQuery(true)
            ->select('*')->from($db->quoteName('#__matemate_players'))
            ->order($db->quoteName('last_name') . ' ASC, ' . $db->quoteName('first_name') . ' ASC');
        if ($activeOnly) $query->where($db->quoteName('active') . ' = 1');
        return self::fetchAll($query);
    }

    public static function player(int $id): ?object
    {
        if ($id < 1) return null;
        $db = self::db();
        return self::fetchOne($db->getQuery(true)->select('*')->from($db->quoteName('#__matemate_players'))->where($db->quoteName('id') . ' = ' . $id));
    }

    public static function savePlayer(array $data, int $id = 0): int
    {
        return self::transactional(static fn() => self::savePlayerRecord($data, $id));
    }

    /** Caller owns the transaction covering player creation and any linked records. */
    public static function savePlayerRecord(array $data, int $id): int
    {
        $first = trim(strip_tags((string) ($data['first_name'] ?? '')));
        $last = trim(strip_tags((string) ($data['last_name'] ?? '')));
        $nick = trim(strip_tags((string) ($data['nickname'] ?? '')));
        if ($first === '' || $last === '') throw new \RuntimeException('Vorname und Nachname sind Pflichtfelder.');
        $dwz = max(0, min(4000, (int) ($data['dwz'] ?? 0)));
        $elo = (float) ($data['tandem_elo'] ?? 1500);
        if (!is_finite($elo) || $elo < 100 || $elo > 5000) throw new \RuntimeException('Die Tandem-ELO muss zwischen 100 und 5000 liegen.');
        $active = !empty($data['active']) ? 1 : 0;
        $year = (int)($data['birth_year'] ?? 0);
        $gender = (string)($data['gender'] ?? '');
        $club = trim((string)($data['club'] ?? ''));
        if (mb_strlen($club)>190) throw new \InvalidArgumentException('Vereinsname zu lang.');
        $birthDate = trim((string)($data['birth_date'] ?? ''));
        $today = Factory::getDate()->format('Y-m-d');
        if ($birthDate !== '') {
            if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $birthDate, $parts)
                || (int)$parts[1]<1900 || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1]) || $birthDate>$today) {
                throw new \InvalidArgumentException('Ungültiges Geburtsdatum.');
            }
            $year=(int)$parts[1];
        }
        if ($year !== 0 && ($year < 1900 || $year > (int)substr($today,0,4))) throw new \InvalidArgumentException('Ungültiges Geburtsjahr.');
        if (!in_array($gender, ['', 'f', 'm', 'd'], true)) throw new \InvalidArgumentException('Ungültige Geschlechtsangabe.');
        $db = self::db();
        if ($id > 0) {
            $old = self::fetchOne('SELECT * FROM ' . $db->quoteName('#__matemate_players') . ' WHERE id = ' . $id . ' FOR UPDATE');
            if (!$old) throw new \RuntimeException('Spieler/-in nicht gefunden.');
            ModernRatings::edit($old,$data);
            $elo = (float)($data['tandem_elo'] ?? $old->tandem_elo);
            $dwz = isset($data['dwz']) ? $dwz : (int)$old->dwz;
            $obj = (object) [
                'id' => $id, 'first_name' => $first, 'last_name' => $last,
                'nickname' => $nick, 'dwz' => $dwz, 'tandem_elo' => $elo,
                'public_visibility'=>PublicIdentity::validate($data['public_visibility'] ?? $old->public_visibility ?? 'full'),
                'age_prizes'=>(int)(bool)($data['age_prizes']??$old->age_prizes??1),
                'active' => $active, 'modified' => Factory::getDate()->toSql(),
            ];
            if ((float) $old->tandem_elo !== $elo) {
                self::insert('rating_history', (object) [
                    'player_id' => $id, 'tournament_id' => null,
                    'value_before' => (float) $old->tandem_elo, 'value_after' => $elo,
                    'change_value' => $elo - (float) $old->tandem_elo,
                    'source_type' => 'manual', 'created' => Factory::getDate()->toSql(),
                ]);
            }
            if (array_key_exists('birth_date',$data)) {
                $obj->birth_date=$birthDate!==''?$birthDate:null;
                $obj->birth_year=$birthDate!==''||array_key_exists('birth_year',$data)?$year:(int)$old->birth_year;
            } elseif (array_key_exists('birth_year',$data)) {
                $obj->birth_year=$year;
                if ($year!==(int)$old->birth_year) $obj->birth_date=null;
            }
            foreach(['elo','rapid_elo','blitz_elo'] as $field) if(array_key_exists($field,$data)) $obj->$field=max(0,min(5000,(int)$data[$field]));
            if (isset($data['chess960_elo'])) $obj->chess960_elo=(int)round((float)$data['chess960_elo']);
            if (array_key_exists('club',$data)) $obj->club=$club;
            if (array_key_exists('gender',$data)) $obj->gender=$gender;
            $db->updateObject('#__matemate_players', $obj, 'id', true);
            return $id;
        }
        $obj = (object) [
            'first_name' => $first, 'last_name' => $last, 'nickname' => $nick,
            'public_visibility'=>PublicIdentity::validate($data['public_visibility'] ?? 'full'),
            'dwz' => $dwz, 'tandem_elo' => $elo, 'active' => $active, 'age_prizes'=>(int)(bool)($data['age_prizes']??1), 'club'=>$club, 'birth_year'=>$year, 'birth_date'=>$birthDate!==''?$birthDate:null, 'gender'=>$gender,
            'created' => Factory::getDate()->toSql(), 'modified' => Factory::getDate()->toSql(),
        ];
        foreach(['elo','rapid_elo','blitz_elo'] as $field) $obj->$field=max(0,min(5000,(int)($data[$field]??0)));
        $initial960 = !empty($data['estimate_960'])
            ? RatingEngine::initial960((array)$obj + $data)
            : (float)($data['chess960_elo'] ?? 1500);
        $obj->chess960_elo = (int)round($initial960);
        if (isset($data['chess960_elo']) && (!is_finite((float)$data['chess960_elo']) || $data['chess960_elo']<0 || $data['chess960_elo']>5000)) {
            throw new \InvalidArgumentException('Ungültige Chess960-ELO.');
        }
        $id = self::insert('players', $obj);
        $obj->chess960_elo = $initial960;
        ModernRatings::initialize($obj);
        return $id;
    }

    public static function deletePlayer(int $id): void
    {
        if ($id < 1) return;
        self::transactional(static function () use ($id): void {
            $db = self::db();
            $query = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__matemate_tournament_players'))->where($db->quoteName('player_id') . ' = ' . $id);
            $db->setQuery($query);
            if ((int) $db->loadResult() > 0) throw new \RuntimeException('Diese Person hat Turnierhistorie und kann deshalb nicht gelöscht werden. Bitte stattdessen deaktivieren.');
            $db->setQuery('DELETE FROM #__matemate_model_history WHERE player_id='.$id)->execute();
            $db->setQuery('DELETE FROM #__matemate_ratings WHERE player_id='.$id)->execute();
            // Manual rating edits can exist before a player's first tournament;
            // remove those orphanable history rows together with the player.
            $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__matemate_rating_history'))->where($db->quoteName('player_id') . ' = ' . $id))->execute();
            $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__matemate_players'))->where($db->quoteName('id') . ' = ' . $id))->execute();
        });
    }

    public static function tournaments(?bool $archived = null, bool $publishedOnly = false): array
    {
        $db = self::db();
        $query = $db->getQuery(true)->select('*')->from($db->quoteName('#__matemate_tournaments'))
            ->order($db->quoteName('event_date') . ' DESC, ' . $db->quoteName('id') . ' DESC');
        if ($archived !== null) $query->where($db->quoteName('archived') . ' = ' . (int) $archived);
        if ($publishedOnly) $query->where($db->quoteName('published') . ' = 1');
        return self::fetchAll($query);
    }

    public static function tournament(int $id): ?object
    {
        if ($id < 1) return null;
        $db = self::db();
        return self::fetchOne($db->getQuery(true)->select('*')->from($db->quoteName('#__matemate_tournaments'))->where($db->quoteName('id') . ' = ' . $id));
    }

    public static function createTournament(array $data, int $userId): int
    {
        $title = trim(strip_tags((string) ($data['title'] ?? '')));
        if ($title === '') throw new \RuntimeException('Bitte einen Turniernamen angeben.');
        $format = (string) ($data['format'] ?? self::FORMAT_SWISS_FIXED);
        if (isset($data['tournament_type'])) {
            if ($data['tournament_type']==='single') {
                if(!isset($data['format']))$format=self::FORMAT_SINGLE_SWISS;
                if(!self::isSingle((object)['format'=>$format]))throw new \InvalidArgumentException('Ungültiger Einzelturniermodus.');
            } elseif ($data['tournament_type']!=='tandem'||self::isSingle((object)['format'=>$format])) throw new \InvalidArgumentException('Ungültige Turnierart.');
        }
        $nameMode=(int)($data['nickname_only']??(self::isSingle((object)['format'=>$format])?2:1));
        if (!in_array($nameMode,[0,1,2],true)) throw new \InvalidArgumentException('Ungültige Namensanzeige.');
        if (!isset(self::formats()[$format])) throw new \RuntimeException('Unbekannter Turniermodus.');
        $date = trim((string) ($data['event_date'] ?? ''));
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $dateParts) || !checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1])) {
            $date = Factory::getDate()->format('Y-m-d');
        }
        $prizeInput=(array)($data['prizes']??[]);
        $prizes=PrizeEngine::validate($prizeInput ?: PrizeEngine::NEW_TOURNAMENT_DEFAULTS,$date);
        $rounds = max(1, min(30, (int) ($data['rounds'] ?? 5)));
        $single = self::isSingle((object)['format'=>$format]);
        if (self::isSingleRoundRobin((object)['format'=>$format]) || self::isRoundRobin((object)['format'=>$format])) $rounds=0;
        $discipline = $single ? (string)($data['discipline']??'classic') : 'tandem';
        if ($single && !isset(SingleEngine::DISCIPLINES[$discipline])) throw new \RuntimeException('Unbekannte Schachdisziplin.');
        $rating = self::ratingModeData((string)($data['rating_mode'] ?? 'auto'),$discipline);
        if ($discipline==='opening' && !in_array($format,[self::FORMAT_SINGLE_SWISS,self::FORMAT_SINGLE_SWISS_DOUBLE],true)) {
            throw new \InvalidArgumentException('Vorgabeturniere erfordern das Schweizer System.');
        }
        if (in_array($discipline,['classic','opening'],true)) {
            $rating['rating_policy']=json_encode(['pairing_source'=>($data['pairing_source']??'dwz')==='elo'?'elo':'dwz'],JSON_THROW_ON_ERROR);
        }
        return self::insert('tournaments', (object) ([
            'event_comment'=>OpeningBook::comment($data['event_comment']??''),
            'title' => $title, 'event_date' => $date, 'format' => $format, 'discipline'=>$discipline,
            'expected_entries' => PlayingDays::expectation((object)['format'=>$format], (int)($data['expected_entries'] ?? 0)),
            'rounds' => $rounds,
            'published' => !empty($data['published']) ? 1 : 0,
            'nickname_only' => $nameMode, 'prize_config'=>json_encode($prizes, JSON_THROW_ON_ERROR),
            'archived' => 0, 'status' => 'planned', 'created_by' => $userId,
            'created' => Factory::getDate()->toSql(), 'modified' => Factory::getDate()->toSql(),
        ] + $rating + PlayingDays::validate($date,(string)($data['round_days']??'')) + EventDetails::validate($data['event_time'] ?? '', $data['time_control'] ?? '')));
    }

    public static function setTournamentFlag(int $id, string $field, int $value): void
    {
        if (!in_array($field, ['published', 'archived', 'nickname_only'], true)) throw new \InvalidArgumentException('Ungültiges Feld.');
        $t = self::tournament($id);
        if (!$t) throw new \RuntimeException('Turnier nicht gefunden.');
        if ($field === 'archived' && $value && $t->status !== 'completed') {
            throw new \RuntimeException('Nur abgeschlossene Turniere können archiviert werden.');
        }
        if ($field==='nickname_only' && !in_array($value,[0,1,2],true)) throw new \InvalidArgumentException('Ungültige Namensanzeige.');
        self::update('tournaments', (object) ['id' => $id, $field => $field==='nickname_only' ? $value : ($value ? 1 : 0), 'modified' => Factory::getDate()->toSql()]);
    }

    public static function setComment(int $tid, string $comment, array $plan, int $drawn): void
    {
        self::transactional(static function () use ($tid,$comment,$plan,$drawn) {
            $t = self::lockTournament($tid);
            if ($t->status==='completed') throw new \RuntimeException('Turnier abgeschlossen.');
            $row = ['id'=>$tid,'event_comment'=>OpeningBook::comment($comment)];
            if ($t->discipline==='opening') {
                $rounds=self::rounds($tid);
                if (count($rounds)!==$drawn) throw new \RuntimeException('Rundenstand geändert. Bitte neu laden.');
                $entries=json_decode($t->opening_plan??'[]',true,512,JSON_THROW_ON_ERROR);
                foreach ($plan as $number=>$text) {
                    if (!is_int($number) || $number<=$drawn || $number>(int)$t->rounds) throw new \InvalidArgumentException('Ungültige Runde.');
                    $entries[$number]=EventDetails::plain($text,2200);
                }
                $fixed=array_filter($entries,static fn($entry)=>$entry!=='');
                if (count(array_unique($fixed))!==count($fixed)) throw new \InvalidArgumentException('Doppelte Eröffnung.');
                $row['opening_plan']=json_encode($fixed,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            }
            self::update('tournaments',(object)$row);
        });
    }

    public static function setEventDetails(int $id, string $date, string $time, string $control, ?string $roundDays=null, ?int $expectedEntries=null): void
    {
        self::transactional(static function () use ($id, $date, $time, $control, $roundDays, $expectedEntries): void {
            $t = self::lockTournament($id);
            if ($t->status === 'completed') {
                throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_EVENT_LOCKED'));
            }
            if (!preg_match('/\A([1-9]\d{3})-(\d{2})-(\d{2})\z/', $date, $parts)
                || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
                throw new \InvalidArgumentException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_EVENT_BAD_DATE'));
            }
            $row = ['id'=>$id, 'event_date'=>$date, 'modified'=>Factory::getDate()->toSql()]
                + EventDetails::validate($time, $control);
            $row += PlayingDays::validate($date, $roundDays ?? PlayingDays::lines($t));
            if ($t->status === 'planned' && $expectedEntries !== null) {
                $row['expected_entries'] = PlayingDays::expectation($t, $expectedEntries);
            }
            // Joomla skips nulls by default. Allow the organizer to clear either optional field.
            $record = (object)$row;
            self::db()->updateObject('#__matemate_tournaments', $record, 'id', true);
        });
    }

    public static function setPrizeConfig(int $id,array $config): void
    {
        self::transactional(static function()use($id,$config):void{
            $t=self::lockTournament($id);
            if($t->status==='completed')throw new \RuntimeException('Preise abgeschlossener Turniere sind gesperrt.');
            $config=PrizeEngine::validate($config,(string)$t->event_date);
            self::update('tournaments',(object)['id'=>$id,'prize_config'=>json_encode($config,JSON_THROW_ON_ERROR)]);
        });
    }

    /** Delete only an unfinished event and its own dependent rows, never player profiles. */
    public static function deleteTournament(int $id): void
    {
        self::transactional(static function()use($id):void{
            $t=self::lockTournament($id);$db=self::db();
            if($t->status==='completed')throw new \RuntimeException('Abgeschlossene Turniere können nicht gelöscht werden.');
            $db->setQuery('SELECT COUNT(*) FROM '.$db->quoteName('#__matemate_rating_history').' WHERE tournament_id = '.$id);
            if((int)$db->loadResult()>0)throw new \RuntimeException('Turnier besitzt bereits Wertungshistorie.');
            ModernRatings::cancel($id);
            foreach(['single_games','matches','individual_byes','byes','teams','rounds','tournament_players'] as $table){
                $db->setQuery('DELETE FROM '.$db->quoteName('#__matemate_'.$table).' WHERE tournament_id = '.$id)->execute();
            }
            $db->setQuery('DELETE FROM '.$db->quoteName('#__matemate_tournaments').' WHERE id = '.$id)->execute();
        });
    }

    private static function finalizePrizes(object $t): string
    {
        $config=json_decode((string)($t->prize_config??''),true);
        // Existing unfinished tournaments have no saved configuration after an upgrade.
        // Use the same podium defaults shown in the administration form.
        if(!is_array($config)||!$config)$config=PrizeEngine::DEFAULTS;
        $people=[];$seen=[];$id=(int)$t->id;
        $snapshots=[];foreach(self::tournamentPlayers($id) as $p)$snapshots[(int)$p->player_id]=$p;
        $ratingField=match($t->discipline??'tandem'){'classic','opening'=>($config['rating_source']??'dwz')==='elo'?'entry_classic_elo':'entry_dwz','rapid'=>'entry_rapid_elo','blitz'=>'entry_blitz_elo','960'=>'entry_chess960_elo',default=>'entry_elo'};
        foreach(self::standings($id) as $row){
            $ids=isset($row->player)?[(int)$row->player->player_id]:array_map(static fn($p)=>(int)$p->id,$row->players??[]);
            sort($ids,SORT_NUMERIC);
            foreach($ids as $pid){if(isset($seen[$pid]))continue;$seen[$pid]=true;$p=self::player($pid);if($p){$p->prize_rating=(float)($snapshots[$pid]->$ratingField??0);$people[]=$p;}}
        }
        $rows=PrizeEngine::allocate($config,$people,(string)$t->event_date);
        $label=match($ratingField){'entry_classic_elo'=>'ELO','entry_dwz'=>'DWZ','entry_rapid_elo'=>'Rapid-ELO','entry_blitz_elo'=>'Blitz-ELO','entry_chess960_elo'=>'Chess960-ELO',default=>'Tandem-ELO'};
        foreach($rows as &$row)if(str_starts_with($row['key'],'rating'))$row['label'].=' '.$label;unset($row);
        return json_encode($rows,JSON_THROW_ON_ERROR);
    }

    public static function tournamentPlayers(int $tournamentId, ?object $seedOrder = null): array
    {
        $db = self::db();
        $query = $db->getQuery(true)
            ->select('tp.*, p.active AS player_active, p.first_name AS public_first_name, COALESCE(p.public_visibility, '.$db->quote('hidden').') AS public_visibility')
            ->from($db->quoteName('#__matemate_tournament_players', 'tp'))
            ->join('LEFT', $db->quoteName('#__matemate_players', 'p') . ' ON p.id = tp.player_id')
            ->where('tp.tournament_id = ' . (int) $tournamentId)
            ->order(($seedOrder ? 'tp.'.RatingRenderer::seedField($seedOrder).' DESC, ' : '').'tp.snapshot_last ASC, tp.snapshot_first ASC, tp.player_id ASC');
        return self::fetchAll($query);
    }

    public static function addParticipants(int $tournamentId, array $playerIds, ?int $expectedRounds = null): int
    {
        return self::transactional(static function () use ($tournamentId, $playerIds, $expectedRounds): int {
            $t = self::lockTournament($tournamentId);
            $teamsAlreadyDrawn = (bool) self::fixedTeams($tournamentId);
            $rounds=self::rounds($tournamentId);
            if($expectedRounds!==null&&$expectedRounds!==count($rounds))throw new \RuntimeException('Rundenstand geändert. Bitte neu laden.');
            if(self::isSingle($t)||self::isDyp($t)||$rounds)self::assertParticipantWindow($t,$rounds);
            elseif (!TournamentRules::canAddParticipants($t->status === 'planned', self::isRandom($t), $teamsAlreadyDrawn)) {
                if ($t->status !== 'planned') {
                    throw new \RuntimeException('Teilnehmer können nur vor der ersten Runde ergänzt werden.');
                }
                throw new \RuntimeException('Bei Zufallsteams ist die Teilnehmerliste nach der Auslosung gesperrt. Löschen Sie zuerst alle Teams, bevor Sie weitere Spieler hinzufügen.');
            }
            $added = 0;
            $db = self::db();
            $seeds = $t->discipline==='960' ? ModernRatings::states($playerIds) : [];
            foreach (array_unique(array_map('intval', $playerIds)) as $playerId) {
                $p = self::player($playerId);
                if (!$p || !(int) $p->active) continue;
                $query = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__matemate_tournament_players'))
                    ->where('tournament_id = ' . $tournamentId . ' AND player_id = ' . $playerId);
                $db->setQuery($query);
                if ((int) $db->loadResult() > 0) continue;
                self::insert('tournament_players', (object) (RatingEngine::entryRatings($p,$seeds[$playerId] ?? []) + [
                    'tournament_id' => $tournamentId, 'player_id' => $playerId,
                    'snapshot_first' => $p->first_name, 'snapshot_last' => $p->last_name,
                    'snapshot_nickname' => $p->nickname, 'tournament_active'=>1, 'entry_round'=>count($rounds)+1,
                    'elo_change' => null, 'elo_before' => null, 'elo_after' => null,
                ]));
                $added++;
            }
            if ($added && $rounds) ModernRatings::freeze($t);
            return $added;
        });
    }

    /** Participant state is local to the event, never the global player flag. */
    public static function participantWindow(object $t,array $rounds): bool
    {
        return empty($t->ko_plan)&&!BergerSchedule::fixed($t)&&$t->status!=='completed'&&!(int)$t->archived&&(self::isRoundRobin($t)||self::isSingleRoundRobin($t)||self::isSingleKnockout($t)||count($rounds)<(int)$t->rounds)&&(!$rounds||end($rounds)->status==='completed');
    }
    private static function assertParticipantWindow(object $t,array $rounds): void
    {
        if(!self::participantWindow($t,$rounds))throw new \RuntimeException('Teilnehmeränderungen sind nur vor oder zwischen noch auszulösenden Runden möglich.');
    }
    public static function setParticipantActive(int $tid,int $pid,bool $active,int $expectedRounds): void
    {
        self::transactional(static function()use($tid,$pid,$active,$expectedRounds):void{
            $t=self::lockTournament($tid);$rounds=self::rounds($tid);
            if(count($rounds)!==$expectedRounds)throw new \RuntimeException('Rundenstand geändert. Bitte neu laden.');
            self::assertParticipantWindow($t,$rounds);
            foreach(self::tournamentPlayers($tid) as $p)if((int)$p->player_id===$pid){
                $ids=[$pid];
                if(!self::isSingle($t)&&!self::isDyp($t))foreach(self::fixedTeams($tid) as $team)if(in_array($pid,[(int)$team->player1_id,(int)$team->player2_id],true))$ids=[(int)$team->player1_id,(int)$team->player2_id];
                foreach(self::tournamentPlayers($tid) as $member)if(in_array((int)$member->player_id,$ids,true))self::update('tournament_players',(object)['id'=>(int)$member->id,'tournament_active'=>(int)$active]);
                if(self::isRoundRobin($t)&&$rounds)self::refreshRoundRobin($tid);return;
            }
            throw new \RuntimeException('Spieler/-in ist nicht für dieses Turnier gemeldet.');
        });
    }

    public static function removeParticipant(int $tid,int $pid): void
    {
        self::transactional(static function()use($tid,$pid):void{
            $t=self::lockTournament($tid);if($t->status!=='planned'||self::rounds($tid))throw new \RuntimeException('Entfernen nur vor der ersten Runde möglich.');
            if(!in_array($pid,array_map('intval',array_column(self::tournamentPlayers($tid),'player_id')),true))throw new \RuntimeException('Person nicht im Turnier.');
            foreach(self::fixedTeams($tid) as $team)if(in_array($pid,[(int)$team->player1_id,(int)$team->player2_id],true))self::deleteTeamRecord((int)$team->id);
            $db=self::db();$db->setQuery('DELETE FROM '.$db->quoteName('#__matemate_tournament_players').' WHERE tournament_id = '.$tid.' AND player_id = '.$pid)->execute();
        });
    }
    public static function activeParticipants(int $tid): array
    {return array_values(array_filter(self::tournamentPlayers($tid),static fn($p)=>(int)($p->tournament_active??1)===1));}
    public static function activeTeams(int $tid): array
    {
        $ids=array_map('intval',array_column(self::activeParticipants($tid),'player_id'));
        return array_values(array_filter(self::fixedTeams($tid),static fn($t)=>in_array((int)$t->player1_id,$ids,true)&&in_array((int)$t->player2_id,$ids,true)));
    }
    public static function adjustmentList(object $p): array
    {return json_decode((string)($p->point_adjustments??''),true)?:[];}
    public static function adjustmentTotal(object $p): int|float
    {return array_sum(array_column(self::adjustmentList($p),'points'));}
    public static function addPointAdjustment(int $tid,int $pid,float $points,string $reason,int $userId): void
    {
        if(!is_finite($points)||$points==0||abs($points)>100||round($points,2)!=$points)throw new \InvalidArgumentException('Ungültige Punktkorrektur (max. 100 Punkte, zwei Nachkommastellen).');
        self::transactional(static function()use($tid,$pid,$points,$reason,$userId):void{
            $t=self::lockTournament($tid);if($t->status!=='active'||(int)$t->archived)throw new \RuntimeException('Punktkorrektur nur im laufenden Turnier möglich.');
            foreach(self::tournamentPlayers($tid) as $p)if((int)$p->player_id===$pid){$entries=self::adjustmentList($p);$entries[]=['points'=>$points,'reason'=>mb_substr(trim(strip_tags($reason)),0,500),'by'=>$userId,'date'=>Factory::getDate()->toSql()];self::update('tournament_players',(object)['id'=>(int)$p->id,'point_adjustments'=>json_encode($entries,JSON_THROW_ON_ERROR)]);return;}
            throw new \RuntimeException('Person nicht im Turnier.');
        });
    }
    public static function adjustmentText(object $p, bool $public = false): string
    {
        // An older free-text explanation can contain the affected person's name.
        $showReason = !$public || PublicIdentity::restrictedLabel($p) === null;
        return implode('; ', array_map(
            static fn($e) => sprintf('%+.2f', (float)$e['points'])
                .($showReason && $e['reason'] !== '' ? ' ('.$e['reason'].')' : ''),
            self::adjustmentList($p)
        ));
    }

    public static function fixedTeams(int $tournamentId): array
    {
        $db = self::db();
        return self::fetchAll($db->getQuery(true)->select('*')->from($db->quoteName('#__matemate_teams'))
            ->where('tournament_id = ' . (int) $tournamentId . ' AND round_id IS NULL')->order('id ASC'));
    }

    public static function createFixedTeam(int $tournamentId, int $player1, int $player2, string $teamName = ''): int
    {
        return self::transactional(static fn()=>self::createFixedTeamRecord($tournamentId,$player1,$player2,$teamName));
    }
    private static function createFixedTeamRecord(int $tournamentId,int $player1,int $player2,string $teamName): int
    {
        $t = self::lockTournament($tournamentId);
        if (!$t || !self::participantWindow($t,self::rounds($tournamentId)) || self::isSingle($t)||self::isDyp($t)||($t->status==='planned'&&self::isRandom($t))) throw new \RuntimeException('Neue feste Teams können nur vor oder zwischen noch auszulösenden Runden gebildet werden.');
        if ($player1 < 1 || $player2 < 1 || $player1 === $player2) throw new \RuntimeException('Bitte zwei unterschiedliche Spieler auswählen.');
        $participants = array_column(self::activeParticipants($tournamentId), 'player_id');
        if (!in_array($player1, array_map('intval', $participants), true) || !in_array($player2, array_map('intval', $participants), true)) throw new \RuntimeException('Beide Spieler müssen Teilnehmer dieses Turniers sein.');
        $db = self::db();
        $q = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__matemate_teams'))
            ->where('tournament_id = ' . $tournamentId . ' AND round_id IS NULL AND (player1_id IN (' . $player1 . ',' . $player2 . ') OR player2_id IN (' . $player1 . ',' . $player2 . '))');
        $db->setQuery($q);
        if ((int) $db->loadResult() > 0) throw new \RuntimeException('Mindestens einer der Spieler ist bereits einem festen Team zugeordnet.');
        $snapshotById = [];
        foreach (self::tournamentPlayers($tournamentId) as $participant) {
            $snapshotById[(int) $participant->player_id] = $participant;
        }
        if (!isset($snapshotById[$player1], $snapshotById[$player2])) {
            throw new \RuntimeException('Die Spielerdaten für dieses Turnier fehlen.');
        }
        // Team rating must use the registration snapshot, not a later edited player value.
        $elo = ((float) $snapshotById[$player1]->entry_elo + (float) $snapshotById[$player2]->entry_elo) / 2;
        $teamId=self::insert('teams', (object) [
            'tournament_id' => $tournamentId, 'round_id' => null,
            'team_name' => mb_substr(trim(strip_tags($teamName)), 0, 120), 'player1_id' => $player1,
            'player2_id' => $player2, 'team_rating' => $elo,
            'signature' => PairingEngine::pairKey($player1, $player2),
        ]);
        if(self::isRoundRobin($t)&&self::rounds($tournamentId))self::refreshRoundRobin($tournamentId);
        return $teamId;
    }

    public static function deleteTeam(int $teamId): void
    {
        self::transactional(static fn()=>self::deleteTeamRecord($teamId));
    }

    private static function deleteTeamRecord(int $teamId): void
    {
        $team = self::fetchTeam($teamId);
        if (!$team || $team->round_id !== null) {
            throw new \RuntimeException('Dieses Team kann nicht gelöscht werden.');
        }
        $t = self::lockTournament((int) $team->tournament_id);
        if (!$t || $t->status !== 'planned') {
            throw new \RuntimeException('Teams können nur vor der ersten Runde gelöscht werden.');
        }
        $db = self::db();
        $db->setQuery($db->getQuery(true)->delete($db->quoteName('#__matemate_teams'))->where('id = ' . $teamId))->execute();
    }

    public static function createRandomTeams(int $tournamentId): int
    {
        return self::transactional(static function () use ($tournamentId): int {
            $t = self::lockTournament($tournamentId);
            if (!$t || $t->status !== 'planned' || !self::isRandom($t)) {
                throw new \RuntimeException('Zufallsteams können nur bei einem geplanten Turnier mit zufälliger Teamzuordnung erstellt werden.');
            }
            if (self::fixedTeams($tournamentId)) {
                throw new \RuntimeException('Die Teams wurden bereits erstellt.');
            }
            $participants = self::activeParticipants($tournamentId);
            if (count($participants) < 4 || count($participants) % 2 !== 0) {
                throw new \RuntimeException('Für zufällige Tandemteams werden mindestens vier Spieler und eine gerade Teilnehmerzahl benötigt.');
            }
            shuffle($participants);
            $created = 0;
            for ($i = 0; $i < count($participants); $i += 2) {
                $a = $participants[$i];
                $b = $participants[$i + 1];
                self::insert('teams', (object) [
                    'tournament_id' => $tournamentId, 'round_id' => null,
                    'team_name' => '', 'player1_id' => (int) $a->player_id,
                    'player2_id' => (int) $b->player_id,
                    'team_rating' => ((float) $a->entry_elo + (float) $b->entry_elo) / 2,
                    'signature' => PairingEngine::pairKey($a->player_id, $b->player_id),
                ]);
                $created++;
            }
            return $created;
        });
    }

    public static function setTeamName(int $teamId, string $teamName): void
    {
        $team = self::fetchTeam($teamId);
        if (!$team || $team->round_id !== null) {
            throw new \RuntimeException('Dieses Team kann nicht bearbeitet werden.');
        }
        $t = self::tournament((int) $team->tournament_id);
        if (!$t || $t->status !== 'planned') {
            throw new \RuntimeException('Teamnamen können nur vor der ersten Runde geändert werden.');
        }
        self::update('teams', (object) [
            'id' => $teamId,
            'team_name' => mb_substr(trim(strip_tags($teamName)), 0, 120),
        ]);
    }

    private static function ensureTeams(object $tournament): array
    {
        $tid = (int) $tournament->id;
        if (self::isDyp($tournament)) return [];
        $teams = self::fixedTeams($tid);
        if ($teams) return $teams;
        if (!self::isRandom($tournament)) return [];
        $participants = self::activeParticipants($tid);
        if (count($participants) < 4 || count($participants) % 2 !== 0) throw new \RuntimeException('Für zufällige Tandemteams wird eine gerade Teilnehmerzahl von mindestens vier Spielern benötigt.');
        shuffle($participants);
        for ($i = 0; $i < count($participants); $i += 2) {
            $a = $participants[$i]; $b = $participants[$i + 1];
            self::insert('teams', (object) [
                'tournament_id' => $tid, 'round_id' => null,
                'team_name' => '', 'player1_id' => (int) $a->player_id,
                'player2_id' => (int) $b->player_id,
                'team_rating' => ((float) $a->entry_elo + (float) $b->entry_elo) / 2,
                'signature' => PairingEngine::pairKey($a->player_id, $b->player_id),
            ]);
        }
        return self::fixedTeams($tid);
    }

    public static function rounds(int $tournamentId): array
    {
        $db = self::db();
        return self::fetchAll($db->getQuery(true)->select('*')->from($db->quoteName('#__matemate_rounds'))
            ->where('tournament_id = ' . (int) $tournamentId)->order('round_no ASC'));
    }

    public static function changeRoundCount(int $tournamentId, int $newCount): void
    {
        self::transactional(static function () use ($tournamentId, $newCount): void {
            $t = self::lockTournament($tournamentId);
            if (!TournamentRules::canChangeRoundCount($newCount, count(self::rounds($tournamentId)), $t->status === 'completed', self::isRoundRobin($t)||self::isSingleRoundRobin($t)||self::isSingleKnockout($t))) {
                throw new \RuntimeException('Die Rundenzahl kann nur bei offenen Schweizer oder MonsterDYP-Turnieren geändert werden, zwischen der bereits erzeugten Rundenzahl (mindestens 1) und 30.');
            }
            self::update('tournaments', (object)['id'=>$tournamentId,'rounds'=>$newCount,'modified'=>Factory::getDate()->toSql()]);
        });
    }

    /** Shared preflight for both renderers and the transactional draw. */
    public static function startProblem(object $t, int $players, int $teams): ?string
    {
        if (self::isSingle($t)) {
            if ($players < 2) return 'Mindestens zwei Teilnehmer werden benötigt.';
            if(self::isSingleRoundRobin($t)||self::isSingleKnockout($t))return null;
            $max = TournamentRules::maxRematchFreeRounds($players,false);
            return (int)$t->rounds > $max ? 'Zu wenige Spieler für die geplanten Runden (höchstens '.$max.').' : null;
        }
        if ($players < 4) return 'Mindestens vier Teilnehmer werden benötigt. Bitte weitere Spieler hinzufügen.';
        if (!self::isDyp($t)) {
            if ($players % 2 !== 0) return 'Für feste Tandemteams ist eine gerade Teilnehmerzahl erforderlich.';
            if ((!self::isRandom($t) || $teams > 0) && $teams * 2 !== $players) return 'Bitte alle Teilnehmer vollständigen Teams zuordnen.';
            $teams = intdiv($players,2);
            if (self::isRoundRobin($t)) return null;
        }
        $upperBound = TournamentRules::maxRematchFreeRounds(self::isDyp($t) ? $players : $teams,self::isDyp($t));
        return (int)$t->rounds > $upperBound
            ? 'Mit '.$players.' Teilnehmern sind höchstens '.$upperBound.' Runden ohne Wiederholung möglich. Bitte die Rundenzahl reduzieren oder weitere Spieler hinzufügen.' : null;
    }

    public static function setStartNumbers(int $tid,array $numbers,string $mode): void
    {
        self::transactional(static function () use ($tid,$numbers,$mode): void {
            $t=self::lockTournament($tid);
            if ($t->status!=='planned' || self::rounds($tid) || !(self::isSingleRoundRobin($t)||self::isRoundRobin($t))) {
                throw new \RuntimeException('Startnummern können nur vor der Auslosung vergeben werden.');
            }
            $ids=self::roundRobinField($t);
            if ($mode==='random') shuffle($ids);
            elseif ($mode==='manual') $ids=BergerSchedule::startOrder($ids,$numbers);
            else throw new \InvalidArgumentException('Ungültige Startnummernvergabe.');
            self::update('tournaments',(object)['id'=>$tid,'rr_start_order'=>json_encode($ids,JSON_THROW_ON_ERROR)]);
        });
    }

    private static function roundRobinField(object $t): array
    {
        $tid=(int)$t->id;
        $players=self::activeParticipants($tid);
        if (!self::isSingle($t)) self::ensureTeams($t);
        $teams=self::isSingle($t) ? [] : self::activeTeams($tid);
        $problem=self::startProblem($t,count($players),count($teams));
        if ($problem!==null) throw new \RuntimeException($problem);
        return array_map('intval',self::isSingle($t) ? array_column($players,'player_id') : array_column($teams,'id'));
    }

    private static function drawBergerSchedule(object $t): int
    {
        $tid=(int)$t->id;
        $ids=self::roundRobinField($t);
        $order=json_decode($t->rr_start_order??'[]',true) ?: [];
        if (!$order) {
            shuffle($ids);
            $order=$ids;
        } elseif (count($order)!==count($ids) || array_diff($ids,$order)) {
            throw new \RuntimeException('Teilnehmerfeld geändert. Bitte Startnummern erneut vergeben.');
        }
        $schedule=BergerSchedule::rounds($order,$t->format===self::FORMAT_SINGLE_RR_DOUBLE);
        $created=Factory::getDate()->toSql();
        $first=0;
        foreach ($schedule as $index=>$pairs) {
            $rid=self::insert('rounds',(object)['tournament_id'=>$tid,'round_no'=>$index+1,'status'=>'open','created'=>$created]);
            if (!$first) $first=$rid;
            $board=0;
            foreach ($pairs as [$white,$black]) {
                if (!$white || !$black) continue;
                $board++;
                $row=['tournament_id'=>$tid,'round_id'=>$rid];
                if (self::isSingle($t)) {
                    self::insert('single_games',(object)($row+['board_no'=>$board,'white_id'=>$white,'black_id'=>$black]));
                } else {
                    self::insert('matches',(object)($row+['match_no'=>$board,'team1_id'=>$white,'team2_id'=>$black,'note'=>'']));
                }
            }
        }
        self::update('tournaments',(object)['id'=>$tid,'status'=>'active','rounds'=>count($schedule),'rr_start_order'=>json_encode($order,JSON_THROW_ON_ERROR),'modified'=>$created]);
        return $first;
    }

    public static function nextRound(int $tournamentId, bool $publicOnly = false, ?int $expectedRounds = null,string $mode = 'swiss',array $manual = [],int $manualBye = 0, bool $confirmSchedule = true): int
    {
        return self::transactional(static fn() => self::buildNextRound($tournamentId, $publicOnly, $expectedRounds,$mode,$manual,$manualBye,$confirmSchedule));
    }

    private static function buildNextRound(int $tournamentId, bool $publicOnly, ?int $expectedRounds,string $mode,array $manual,int $manualBye,bool $confirmSchedule): int
    {
        $t = self::lockTournament($tournamentId);
        if ($publicOnly && (!(int) $t->published || (int) $t->archived)) throw new \RuntimeException('Nur veröffentlichte, nicht archivierte Turniere können im Frontend ausgelost werden.');
        if ($t->status === 'completed') throw new \RuntimeException('Das Turnier ist bereits abgeschlossen.');
        $rounds = self::rounds($tournamentId);
        if ($expectedRounds !== null && $expectedRounds !== count($rounds)) throw new \RuntimeException('Die Rundenzahl hat sich geändert. Bitte aktualisieren Sie die Seite.');
        if (!$rounds && !$confirmSchedule && PlayingDays::incomplete($t)) {
            throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_DAYS_CONFIRM'));
        }
        if (!$rounds) ModernRatings::freeze($t);
        if (BergerSchedule::fixed($t)) throw new \RuntimeException('Alle Runden sind bereits ausgelost.');
        if (!$rounds && (self::isSingleRoundRobin($t)||self::isRoundRobin($t))) {
            if ($mode!=='swiss'||$manual||$manualBye) throw new \InvalidArgumentException('Ungültiger Rundenturniermodus.');
            return self::drawBergerSchedule($t);
        }
        if (self::isSingle($t)) return self::buildSingleRound($t,$rounds,$mode,$manual,$manualBye);
        if($mode!=='swiss'||$manual||$manualBye)throw new \RuntimeException('Diese Paarungsoption ist nur für Einzelturniere verfügbar.');
        if ($rounds) {
            $last = end($rounds);
            $db = self::db();
            $q = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__matemate_matches'))
                ->where('round_id = ' . (int) $last->id . ' AND winner_team_id IS NULL');
            $db->setQuery($q);
            if ((int) $db->loadResult() > 0) throw new \RuntimeException('Die vorherige Runde ist noch nicht vollständig gemeldet.');
        }
        // A changed RR roster keeps already played games and schedules only outstanding active pairings.
        if (self::isRoundRobin($t)) {
            self::ensureTeams($t);
            $activeTeams=self::activeTeams($tournamentId);
            if(count($activeTeams)*2!==count(self::activeParticipants($tournamentId)))throw new \RuntimeException('Bitte alle aktiven Teilnehmer vollständigen Teams zuordnen.');
            if(!$rounds&&(count($activeTeams)<2||count($activeTeams)%2!==0))throw new \RuntimeException('Ein Rundenturnier benötigt zum Start eine gerade Anzahl von mindestens zwei Teams.');
            $remaining=self::remainingRoundRobin($tournamentId);
            if(!$remaining)throw new \RuntimeException('Keine offenen Begegnungen aktiver Teams.');
            $derivedRounds=count($rounds)+count($remaining);
            if($derivedRounds>30)throw new \RuntimeException('Mehr als 30 Runden erforderlich.');
            if((int)$t->rounds!==$derivedRounds){self::update('tournaments',(object)['id'=>$tournamentId,'rounds'=>$derivedRounds]);$t->rounds=$derivedRounds;}
        }
        if (!$rounds) {
            $error = self::startProblem($t, count(self::activeParticipants($tournamentId)), count(self::activeTeams($tournamentId)));
            if ($error !== null) throw new \RuntimeException($error);
        }
        $roundNo = count($rounds) + 1;
        $maxRounds = (int) $t->rounds;
        if ($roundNo > $maxRounds) throw new \RuntimeException('Die konfigurierte Rundenzahl ist erreicht.');

        $byeTeam = null;
        $pairs = [];
        $dypTeams = [];
        $roundId = 0;

        if (self::isDyp($t)) {
            $participants = self::activeParticipants($tournamentId);
            if(count($participants)<4)throw new \RuntimeException('Mindestens vier aktive Teilnehmer erforderlich.');
            $byeCounts = self::individualByeCounts($tournamentId);
            $points = self::playerPoints($tournamentId);
            $partnerHistory = self::partnerHistory($tournamentId);
            $playerRows = [];
            foreach ($participants as $p) {
                $playerRows[] = [
                    'id' => (int) $p->player_id,
                    'points' => (float) ($points[(int) $p->player_id] ?? 0),
                    'rating' => (float) $p->entry_elo,
                    'participant' => $p,
                    'byes' => $byeCounts[(int)$p->player_id] ?? 0,
                ];
            }
            $draw = PairingEngine::dypRound($playerRows, $partnerHistory, self::opponentHistory($tournamentId), $roundNo === 1);
            $partnerPairs = $draw['partners'];
            $roundId = self::insert('rounds', (object) [
                'tournament_id' => $tournamentId, 'round_no' => $roundNo,
                'status' => 'open', 'created' => Factory::getDate()->toSql(),
            ]);
            foreach ($draw['byes'] as $bye) {
                self::insert('individual_byes',(object)['tournament_id'=>$tournamentId,'round_id'=>$roundId,'player_id'=>(int)$bye['id']]);
            }
            foreach ($partnerPairs as $pair) {
                $a = $pair[0]; $b = $pair[1];
                $pa = $a['participant']; $pb = $b['participant'];
                $teamId = self::insert('teams', (object) [
                    'tournament_id' => $tournamentId, 'round_id' => $roundId,
                    'team_name' => '', 'player1_id' => (int) $pa->player_id,
                    'player2_id' => (int) $pb->player_id,
                    'team_rating' => ((float) $pa->entry_elo + (float) $pb->entry_elo) / 2,
                    'signature' => PairingEngine::pairKey($pa->player_id, $pb->player_id),
                ]);
                $dypTeams[] = ['id' => $teamId, 'points' => (($points[(int)$pa->player_id] ?? 0) + ($points[(int)$pb->player_id] ?? 0)) / 2,
                    'rating' => ((float)$pa->entry_elo + (float)$pb->entry_elo) / 2,
                    'signature' => PairingEngine::pairKey($pa->player_id, $pb->player_id),
                    'members' => [(int) $pa->player_id, (int) $pb->player_id]];
            }
            $opponentHistory = self::opponentHistory($tournamentId);
            $swiss = PairingEngine::swiss($dypTeams, $opponentHistory);
            $byeTeam = $swiss['bye'];
            foreach ($swiss['pairs'] as $pair) $pairs[] = [(int)$pair[0]['id'], (int)$pair[1]['id']];
        } else {
            $teams = self::ensureTeams($t);
            $teams=self::activeTeams($tournamentId);
            if (count($teams) * 2 !== count(self::activeParticipants($tournamentId))) {
                throw new \RuntimeException('Bitte ordnen Sie alle Teilnehmer genau einem festen Team zu.');
            }
            if (count($teams) < 2) {
                throw new \RuntimeException('Ein Tandemturnier benötigt mindestens zwei vollständige Teams.');
            }
            if (self::isRoundRobin($t)) {
                $pairs = self::remainingRoundRobin($tournamentId)[0]??[];
            } else {
                $standing = self::teamStandings($tournamentId);
                $points = [];
                foreach ($standing as $s) $points[(int)$s->team_id] = (float)$s->points;
                $byeCounts = self::teamByeCounts($tournamentId);
                $items = [];
                foreach ($teams as $team) {
                    $items[] = ['id' => (int)$team->id, 'points' => (float)($points[(int)$team->id] ?? 0),
                        'rating' => (float)$team->team_rating, 'signature' => (string)$team->signature,
                        'byes' => (int)($byeCounts[(int)$team->id] ?? 0)];
                }
                $rematches = self::opponentHistory($tournamentId);
                $swiss = PairingEngine::swiss($items, $rematches);
                $byeTeam = $swiss['bye'];
                foreach ($swiss['pairs'] as $pair) $pairs[] = [(int)$pair[0]['id'], (int)$pair[1]['id']];
            }
        }

        if (!$roundId) {
            $roundId = self::insert('rounds', (object) [
                'tournament_id' => $tournamentId, 'round_no' => $roundNo,
                'status' => 'open', 'created' => Factory::getDate()->toSql(),
            ]);
        }
        if ($byeTeam) {
            self::insert('byes', (object) ['tournament_id' => $tournamentId, 'round_id' => $roundId, 'team_id' => (int)$byeTeam['id']]);
        }
        foreach ($pairs as $i => $pair) {
            self::insert('matches', (object) [
                'tournament_id' => $tournamentId, 'round_id' => $roundId,
                'match_no' => $i + 1, 'team1_id' => (int)$pair[0], 'team2_id' => (int)$pair[1],
                'winner_team_id' => null,
                'reported_by' => null, 'reported_at' => null, 'note' => '',
            ]);
        }
        self::update('tournaments', (object) ['id' => $tournamentId, 'status' => 'active', 'modified' => Factory::getDate()->toSql()]);
        return $roundId;
    }

    /** Circle schedule filtered against immutable, previously generated matches. Idle teams receive no points. */
    public static function remainingRoundRobin(int $tid): array
    {
        $ids=array_map(static fn($team)=>(int)$team->id,self::activeTeams($tid));
        if(count($ids)<2)return [];
        if(count($ids)%2)$ids[]=0;
        $seen=[];foreach(self::matches($tid) as $m)$seen[PairingEngine::pairKey((int)$m->team1_id,(int)$m->team2_id)]=true;
        $out=[];foreach(PairingEngine::roundRobin($ids) as $round){
            $round=array_values(array_filter($round,static fn($pair)=>$pair[0]&&$pair[1]&&!isset($seen[PairingEngine::pairKey($pair[0],$pair[1])])));
            if($round)$out[]=$round;
        }return $out;
    }
    private static function refreshRoundRobin(int $tid): void
    {
        $n=count(self::rounds($tid))+count(self::remainingRoundRobin($tid));
        if($n>30)throw new \RuntimeException('Mehr als 30 Runden erforderlich.');
        self::update('tournaments',(object)['id'=>$tid,'rounds'=>$n]);
    }

    public static function singleGames(int $tournamentId): array
    {
        $db=self::db();
        return self::fetchAll($db->getQuery(true)->select('g.*, r.round_no')
            ->from($db->quoteName('#__matemate_single_games','g'))
            ->join('INNER',$db->quoteName('#__matemate_rounds','r').' ON r.id=g.round_id AND r.tournament_id=g.tournament_id')
            ->where('g.tournament_id = '.$tournamentId)->order('r.round_no ASC, g.board_no ASC'));
    }

    /** The first successfully committed automatic draw selects the tournament's method.
     * Manual draws never select or change it. Legacy rounds did not record a method. */
    private static function singleStandings(object $t,array $participants,array $games,array $byes): array
    {
        if(self::isSingleDoubleSwiss($t))$byes=array_map(static fn($n)=>2*$n,$byes);
        $rows=SingleEngine::standings($participants,$games,$byes);
        if(!self::isSingleKnockout($t))return $rows;
        $progress=[];$rounds=self::rounds((int)$t->id);
        foreach($rounds as $r){
            $rn=(int)$r->round_no;$rg=array_values(array_filter($games,static fn($g)=>(int)$g->round_id===(int)$r->id));
            foreach($rg as $g)foreach([(int)$g->white_id,(int)$g->black_id] as $pid)$progress[$pid]=$rn;
            foreach(self::koRoundWinners($t,(int)$r->id,$rg) as $pid)$progress[$pid]=$rn+1;
        }
        $eligible=self::singleEligibleParticipants($t);$champion=$rounds&&end($rounds)->status==='completed'&&count($eligible)===1?(int)$eligible[0]->player_id:0;
        foreach($rows as $r){$pid=(int)$r->player->player_id;$r->ko_progress=$pid===$champion?PHP_INT_MAX:($progress[$pid]??0);}
        usort($rows,static fn($a,$b)=>($b->ko_progress<=>$a->ko_progress)?:($b->points<=>$a->points)?:($b->buchholz<=>$a->buchholz)?:($b->sb<=>$a->sb)?:((int)$a->player->player_id<=>(int)$b->player->player_id));
        $prev=null;$rank=0;foreach($rows as $i=>$r){$key=[$r->ko_progress,$r->points,$r->buchholz,$r->sb];if($key!==$prev)$rank=$i+1;$r->rank=$rank;$prev=$key;}
        return $rows;
    }

    private static function koLegs(object $t): int
    {return $t->format===self::FORMAT_SINGLE_KO_DOUBLE?2:1;}

    private static function koRoundWinnerSlots(object $t,int $rid,array $games): array
    {
        $ids=SingleEngine::knockoutState($games,self::koLegs($t))['slots'];
        foreach(self::individualByes($rid) as $bye)$ids['bye:'.(int)$bye->id]=(int)$bye->player_id;
        return $ids;
    }
    private static function koRoundWinners(object $t,int $rid,array $games): array
    {return array_values(self::koRoundWinnerSlots($t,$rid,$games));}

    public static function singleEligibleParticipants(object $t): array
    {
        $active=self::activeParticipants((int)$t->id);
        if(!self::isSingleKnockout($t))return $active;
        $rounds=self::rounds((int)$t->id);if(!$rounds)return $active;
        $last=end($rounds);$games=array_values(array_filter(self::singleGames((int)$t->id),static fn($g)=>(int)$g->round_id===(int)$last->id));
        $ids=self::koRoundWinners($t,(int)$last->id,$games);$next=count($rounds)+1;
        return array_values(array_filter($active,static fn($p)=>in_array((int)$p->player_id,$ids,true)||(int)$p->entry_round===$next));
    }

    public static function singleCanDraw(object $t): bool
    {
        if(BergerSchedule::fixed($t))return false;
        if(self::isSingleKnockout($t))return count(self::singleEligibleParticipants($t))>=2;
        $rounds=self::rounds((int)$t->id);
        if(!self::isSingleRoundRobin($t))return count($rounds)<(int)$t->rounds;
        if(!$rounds)return count(self::activeParticipants((int)$t->id))>=2;
        return (bool)self::singleRoundRobinRemaining($t);
    }
    private static function singleRoundRobinRemaining(object $t): array
    {
        return SingleEngine::remainingRoundRobin(array_column(self::activeParticipants((int)$t->id),'player_id'),self::singleGames((int)$t->id),$t->format===self::FORMAT_SINGLE_RR_DOUBLE);
    }

    public static function automaticPairingModes(object $t): array
    {
        if(self::isSingleRoundRobin($t))return ['swiss'=>'Rundenturnier (automatisch)'];
        $locked=(string)($t->automatic_pairing??'');
        $modes=self::isSingleKnockout($t)?['swiss'=>'Setzung nach Wertung','random'=>'Zufall']:['swiss'=>'Schweizer System','random'=>'Zufall (ohne Wiederholungen)'];
        if ($locked==='') return $modes;
        if (!isset($modes[$locked])) throw new \RuntimeException('Ungültiger gespeicherter Paarungsmodus.');
        return [$locked=>$modes[$locked]];
    }

    private static function buildSingleRound(object $t,array $rounds,string $mode,array $manual,int $manualBye): int
    {
        $tid=(int)$t->id;
        if (!in_array($mode,['swiss','random','manual'],true)) throw new \InvalidArgumentException('Ungültiger Paarungsmodus.');
        if (empty($t->ko_plan) && $mode!=='manual' && !isset(self::automaticPairingModes($t)[$mode])) {
            throw new \RuntimeException('Der automatische Paarungsmodus ist bereits festgelegt. Manuelle Paarungen bleiben möglich.');
        }
        if ($rounds && end($rounds)->status!=='completed') throw new \RuntimeException('Die vorherige Runde ist noch offen.');
        $n=count($rounds)+1;
        if (!self::singleCanDraw($t)) throw new \RuntimeException('Alle vorgesehenen Paarungen sind ausgelost.');
        $participants=self::tournamentPlayers($tid);
        $active=array_filter($participants,static fn($p)=>(int)$p->tournament_active===1);
        if (!$rounds && ($error=self::startProblem($t,count($active),0))!==null) throw new \RuntimeException($error);
        $games=self::singleGames($tid); $byes=self::individualByeCounts($tid);
        // Running RC1 events have no frozen plan. Keep their established draw policy.
        $plan=null;
        if (self::isSingleKnockout($t) && (!$rounds || !empty($t->ko_plan))) {
            $plan=$rounds ? json_decode($t->ko_plan,true,512,JSON_THROW_ON_ERROR)
                : Knockout::plan($active,RatingRenderer::seedField($t),$mode,$manual,$manualBye);
            $frames=Knockout::frames($plan,$games,self::koLegs($t));
            if (!isset($frames[$n-1])) throw new \RuntimeException('Turnierbaum bereits vollständig.');
            $draw=Knockout::draw($frames[$n-1]['slots']);
            if ($rounds && ($mode==='manual' || $manual || $manualBye)) {
                // Older clients may explicitly choose colors, never other opponents.
                if (count($manual)!==count($draw['pairs']) || $manualBye || $draw['byes']) {
                    throw new \RuntimeException('Der Turnierbaum ist bereits festgelegt.');
                }
                foreach (array_values($manual) as $index=>$pair) {
                    if (!is_array($pair) || count($pair)!==2 || !isset($pair[0],$pair[1])
                        || array_diff($draw['pairs'][$index],$pair)) {
                        throw new \RuntimeException('K.-o.-Gegner sind bereits festgelegt.');
                    }
                    $draw['pairs'][$index]=[(int)$pair[0],(int)$pair[1]];
                }
            }
        } elseif(self::isSingleRoundRobin($t)){
            if($mode!=='swiss'||$manual||$manualBye)throw new \RuntimeException('Rundenturniere werden automatisch geplant; Korrekturen sind im Backend möglich.');
            $remaining=self::singleRoundRobinRemaining($t);$draw=['pairs'=>$remaining[0],'bye'=>0];
        }else {
            $rows=self::singleStandings($t,$participants,$games,$byes);
            if(self::isSingleKnockout($t)){
                $ids=array_map('intval',array_column(self::singleEligibleParticipants($t),'player_id'));
                $rows=array_values(array_filter($rows,static fn($r)=>in_array((int)$r->player->player_id,$ids,true)));
                foreach($rows as $r) $r->points=0.0;
            }
            $seedField = RatingRenderer::seedField($t);
            foreach ($rows as $r) {
                // SingleEngine consumes entry_dwz on transient draw rows only.
                $r->player->entry_dwz = (int)($r->player->$seedField ?? 0);
            }
            $draw=SingleEngine::draw($rows,$games,$byes,$n,$mode,$manual,$manualBye);
        }
        if(self::isSingleDoubleSwiss($t)||$t->format===self::FORMAT_SINGLE_KO_DOUBLE){
            $double=[];foreach($draw['pairs'] as $pair){$double[]=$pair;$double[]=array_reverse($pair);}$draw['pairs']=$double;
        }
        $opening=$t->discipline==='opening' ? OpeningBook::draw($t,$rounds) : null;
        $rid=self::insert('rounds',(object)['opening_text'=>$opening,'tournament_id'=>$tid,'round_no'=>$n,'status'=>'open','created'=>Factory::getDate()->toSql()]);
        foreach ($draw['pairs'] as $i=>[$white,$black]) {
            self::insert('single_games',(object)['tournament_id'=>$tid,'round_id'=>$rid,'board_no'=>$i+1,'white_id'=>$white,'black_id'=>$black]);
        }
        foreach ($draw['byes']??array_filter([$draw['bye']??0]) as $bye) {
            self::insert('individual_byes',(object)['tournament_id'=>$tid,'round_id'=>$rid,'player_id'=>$bye]);
        }
        if ($plan && !$draw['pairs']) self::update('rounds',(object)['id'=>$rid,'status'=>'completed']);
        $update=(object)['id'=>$tid,'status'=>'active','modified'=>Factory::getDate()->toSql()];
        if(self::isSingleRoundRobin($t))$update->rounds=$n+count($remaining)-1;
        if ($plan) {
            $update->rounds=count($frames);
            if (!$rounds) $update->ko_plan=json_encode($plan,JSON_THROW_ON_ERROR);
        } elseif(self::isSingleKnockout($t)) $update->rounds=$n;
        if(!self::isSingleRoundRobin($t) && $mode!=='manual' && (string)($t->automatic_pairing??'')==='') $update->automatic_pairing=$mode;
        self::update('tournaments',$update);
        return $rid;
    }

    public static function pairingRevision(array $games,int $bye): string
    {return hash('sha256',json_encode([array_map(static fn($g)=>[(int)$g->id,(int)$g->white_id,(int)$g->black_id,(string)$g->result],$games),$bye]));}
    public static function correctSinglePairings(int $tid,int $rid,array $pairs,int $bye,string $revision): void
    {
        self::transactional(static function()use($tid,$rid,$pairs,$bye,$revision):void{
            $t=self::lockTournament($tid);if(BergerSchedule::fixed($t)||!self::isSingle($t)||$t->status==='completed'||(int)$t->archived)throw new \RuntimeException('Paarungskorrektur gesperrt.');
            $games=array_values(array_filter(self::singleGames($tid),static fn($g)=>(int)$g->round_id===$rid));
            $oldByes=self::individualByes($rid);$oldBye=(int)($oldByes[0]->player_id??0);
            if(!$games||!hash_equals(self::pairingRevision($games,$oldBye),$revision)||(!$oldBye!==!$bye))throw new \RuntimeException('Rundenstand geändert oder ungültig.');
            $double=self::isSingleDoubleSwiss($t);$ko=self::isSingleKnockout($t);$allGames=$games;
            $oldWinners=$ko?self::koRoundWinnerSlots($t,$rid,$games):[];
            if($double)$games=array_values(array_filter($games,static fn($g)=>(int)$g->board_no%2===1));
            if($ko)$games=array_map(static fn($group)=>$group[0],SingleEngine::knockoutGroups($games));
            if(count($games)!==count($pairs))throw new \RuntimeException('Ungültige Zahl der Brettzuordnungen.');
            $before=$oldBye?[$oldBye]:[];$after=$bye?[$bye]:[];
            foreach($games as $g){$before[]=(int)$g->white_id;$before[]=(int)$g->black_id;$pair=$pairs[(int)$g->id]??null;if(!is_array($pair)||count($pair)!==2)throw new \RuntimeException('Ungültige Brettzuordnung.');foreach($pair as $pid){if(!is_scalar($pid)||!ctype_digit((string)$pid))throw new \RuntimeException('Ungültige Personenzuordnung.');$after[]=(int)$pid;}}
            sort($before);sort($after);if($before!==$after||count(array_unique($after))!==count($after))throw new \RuntimeException('Alle bisherigen Personen genau einmal einsetzen.');
            if(self::isSingleRoundRobin($t)){
                $seen=[];$rrDouble=$t->format===self::FORMAT_SINGLE_RR_DOUBLE;
                foreach(self::singleGames($tid) as $g){
                    [$w,$b]=(int)$g->round_id===$rid?array_map('intval',array_values($pairs[(int)$g->id])):[(int)$g->white_id,(int)$g->black_id];
                    $key=$rrDouble?$w.':'.$b:PairingEngine::pairKey($w,$b);
                    if(isset($seen[$key]))throw new \RuntimeException('Diese Begegnung wurde bereits ausgelost.');$seen[$key]=true;
                }
            }
            if($ko){
                if (!empty($t->ko_plan)) {
                    if ($bye!==$oldBye) throw new \RuntimeException('Freilose sind im K.-o.-Baum festgelegt.');
                    foreach ($games as $g) {
                        if (array_diff([(int)$g->white_id,(int)$g->black_id],$pairs[(int)$g->id])) {
                            throw new \RuntimeException('Im gesetzten K.-o.-Baum ist nur ein Farbtausch möglich.');
                        }
                    }
                }
                $expanded=[];foreach(SingleEngine::knockoutGroups($allGames) as $group){$first=$group[0];$pair=array_values($pairs[(int)$first->id]);foreach($group as $g)$expanded[(int)$g->id]=(int)$g->white_id===(int)$first->white_id?$pair:array_reverse($pair);}$pairs=$expanded;$games=$allGames;
            }
            if($double){
                $expanded=[];foreach($allGames as $i=>$g){$first=$allGames[$i-$i%2];$pair=array_values($pairs[(int)$first->id]);$expanded[(int)$g->id]=$i%2?array_reverse($pair):$pair;}$pairs=$expanded;$games=$allGames;
            }
            foreach($games as $g){$pair=array_values($pairs[(int)$g->id]);self::update('single_games',(object)['id'=>(int)$g->id,'white_id'=>(int)$pair[0],'black_id'=>(int)$pair[1]]);}
            if($oldBye&&$oldBye!==$bye)self::update('individual_byes',(object)['id'=>(int)$oldByes[0]->id,'player_id'=>$bye]);
            if($ko)self::refreshKnockoutRound($t,$rid,$oldWinners);
        });
    }

    private static function refreshKnockoutRound(object $t,int $rid,array $oldWinners): void
    {
        $tid=(int)$t->id;$all=self::singleGames($tid);$games=array_values(array_filter($all,static fn($g)=>(int)$g->round_id===$rid));
        $rounds=self::rounds($tid);$rn=(int)$games[0]->round_no;$state=SingleEngine::knockoutState($games,self::koLegs($t));
        if($rn<count($rounds)){
            if($state['open']||$state['replays'])throw new \RuntimeException('Die Korrektur würde einen neuen Stichkampf vor einer bereits ausgelosten Runde erfordern.');
            $new=self::koRoundWinnerSlots($t,$rid,$games);$removed=array_values(array_diff($oldWinners,$new));$added=array_values(array_diff($new,$oldWinners));
            if ($removed && !empty($t->ko_plan) && json_decode($t->ko_plan,true,512,JSON_THROW_ON_ERROR)['reseed']) {
                throw new \RuntimeException('Siegerwechsel nach dynamischer Neusetzung würde die Folgepaarungen verändern.');
            }
            if(count($removed)!==count($added))throw new \RuntimeException('Korrektur würde die Anzahl der KO-Qualifizierten ändern.');
            $map=[];$links=[];foreach($oldWinners as $slot=>$pid)if(isset($new[$slot]))$links[$pid]=$new[$slot];
            foreach($removed as $pid){$next=$pid;$seen=[];while(!in_array($next,$added,true)&&isset($links[$next])&&!isset($seen[$next])){$seen[$next]=true;$next=$links[$next];}
                if(!in_array($next,$added,true)||in_array($next,$map,true))throw new \RuntimeException('Mehrdeutige Änderung des KO-Baums.');$map[$pid]=$next;}
            if($map){
                foreach($all as $g)if((int)$g->round_no>$rn){if(in_array((int)$g->white_id,$added,true)||in_array((int)$g->black_id,$added,true))throw new \RuntimeException('Neue Person ist bereits in einer späteren Runde vorhanden.');}
                foreach($rounds as $r)if((int)$r->round_no>$rn)foreach(self::individualByes((int)$r->id) as $bye)if(in_array((int)$bye->player_id,$added,true))throw new \RuntimeException('Neue Person hat bereits ein späteres Freilos.');
                foreach($all as $g)if((int)$g->round_no>$rn&&(isset($map[(int)$g->white_id])||isset($map[(int)$g->black_id])))self::update('single_games',(object)['id'=>(int)$g->id,'white_id'=>$map[(int)$g->white_id]??(int)$g->white_id,'black_id'=>$map[(int)$g->black_id]??(int)$g->black_id]);
                foreach($rounds as $r)if((int)$r->round_no>$rn)foreach(self::individualByes((int)$r->id) as $bye)if(isset($map[(int)$bye->player_id]))self::update('individual_byes',(object)['id'=>(int)$bye->id,'player_id'=>$map[(int)$bye->player_id]]);
            }
            return;
        }
        foreach($state['obsolete'] as $id){$db=self::db();$db->setQuery('DELETE FROM '.$db->quoteName('#__matemate_single_games').' WHERE id = '.(int)$id)->execute();}
        if(!$state['open']&&$state['replays']){
            $board=max(array_map('intval',array_column($games,'board_no')));
            foreach($state['replays'] as [$w,$b])self::insert('single_games',(object)['tournament_id'=>$tid,'round_id'=>$rid,'board_no'=>++$board,'white_id'=>$w,'black_id'=>$b]);
        }
        self::update('rounds',(object)['id'=>$rid,'status'=>$state['open']||$state['replays']?'open':'completed']);
    }

    public static function setSingleResult(int $tid,int $gameId,string $result,string $expected,int $userId,bool $admin=false,bool $historical=false): void
    {
        if (!isset(SingleEngine::RESULTS[$result])) throw new \RuntimeException('Ungültiges Partieergebnis.');
        self::transactional(static function () use ($tid,$gameId,$result,$expected,$userId,$admin,$historical): void {
            $t=self::lockTournament($tid);
            if (!self::isSingle($t) || $t->status==='completed' || (!$admin && (!(int)$t->published || (int)$t->archived))) throw new \RuntimeException('Ergebnisänderung nicht erlaubt.');
            $game=null;
            foreach (self::singleGames($tid) as $g) if ((int)$g->id===$gameId) {$game=$g;break;}
            if (!$game || (string)$game->result!==$expected || ($historical && $expected==='')) throw new \RuntimeException('Partie oder Ergebnisstand ungültig. Bitte neu laden.');
            if (!$historical && (int)$game->round_no!==BergerSchedule::reportRound($t,self::rounds($tid))) throw new \RuntimeException('Ältere Ergebnisse sind gesperrt.');
            $ko=self::isSingleKnockout($t);$oldWinners=$ko?self::koRoundWinnerSlots($t,(int)$game->round_id,array_values(array_filter(self::singleGames($tid),static fn($g)=>(int)$g->round_id===(int)$game->round_id))):[];
            self::update('single_games',(object)['id'=>$gameId,'result'=>$result,'reported_by'=>$userId,'reported_at'=>Factory::getDate()->toSql()]);
            if($ko){self::refreshKnockoutRound($t,(int)$game->round_id,$oldWinners);return;}
            $open=false;
            foreach (self::singleGames($tid) as $g) if ((int)$g->round_id===(int)$game->round_id && $g->result===null) {$open=true;break;}
            if (!$open) self::update('rounds',(object)['id'=>(int)$game->round_id,'status'=>'completed']);
        });
    }

    public static function individualByes(int $roundId): array
    {
        $db=self::db();
        return self::fetchAll($db->getQuery(true)->select('b.id, b.player_id, tp.snapshot_first, tp.snapshot_last, tp.snapshot_nickname')
            ->from($db->quoteName('#__matemate_individual_byes','b'))
            ->join('INNER',$db->quoteName('#__matemate_tournament_players','tp').' ON tp.tournament_id=b.tournament_id AND tp.player_id=b.player_id')
            ->where('b.round_id = '.(int)$roundId)->order('b.player_id ASC'));
    }

    private static function individualByeCounts(int $tournamentId): array
    {
        $db=self::db();
        $rows=self::fetchAll($db->getQuery(true)->select('player_id, COUNT(*) AS cnt')->from($db->quoteName('#__matemate_individual_byes'))
            ->where('tournament_id = '.(int)$tournamentId)->group('player_id'));
        $out=[]; foreach($rows as $r) $out[(int)$r->player_id]=(int)$r->cnt;
        return $out;
    }

    public static function byes(int $roundId): array
    {
        $db = self::db();
        $q = $db->getQuery(true)
            ->select('b.team_id, t.team_name, t.player1_id, t.player2_id, t.tournament_id')
            ->from($db->quoteName('#__matemate_byes', 'b'))
            ->join('INNER', $db->quoteName('#__matemate_teams', 't') . ' ON t.id = b.team_id')
            ->where('b.round_id = ' . (int) $roundId);
        return self::fetchAll($q);
    }

    /** Team-mates shown in the player's historical profile, grouped by partner. */
    public static function playerPartnersInTournament(int $tournamentId, int $playerId): array
    {
        $db = self::db();
        $rows = self::fetchAll($db->getQuery(true)
            ->select('t.player1_id, t.player2_id, COUNT(DISTINCT CASE WHEN t.round_id IS NULL THEN m.round_id ELSE t.round_id END) AS rounds_played')
            ->from($db->quoteName('#__matemate_teams', 't'))
            ->join('LEFT', $db->quoteName('#__matemate_matches', 'm') . ' ON (m.team1_id = t.id OR m.team2_id = t.id)')
            ->where('t.tournament_id = ' . (int) $tournamentId)
            ->where('(t.player1_id = ' . (int) $playerId . ' OR t.player2_id = ' . (int) $playerId . ')')
            ->group('t.player1_id, t.player2_id'));
        $out = [];
        foreach ($rows as $row) {
            $partnerId = (int) $row->player1_id === $playerId ? (int) $row->player2_id : (int) $row->player1_id;
            $snap = self::fetchOne($db->getQuery(true)->select('snapshot_first, snapshot_last, snapshot_nickname')
                ->from($db->quoteName('#__matemate_tournament_players'))
                ->where('tournament_id = ' . (int) $tournamentId . ' AND player_id = ' . $partnerId));
            if ($snap) {
                $out[] = (object) [
                    'player_id' => $partnerId,
                    'name' => trim($snap->snapshot_first . ' ' . $snap->snapshot_last),
                    'nickname' => $snap->snapshot_nickname,
                    'rounds_played' => (int) $row->rounds_played,
                ];
            }
        }
        return $out;
    }

    public static function matches(int $tournamentId, ?int $roundId = null): array
    {
        $db = self::db();
        $q = $db->getQuery(true)->select('m.*, r.round_no, t1.team_name AS team1_name, t2.team_name AS team2_name,
                t1.player1_id AS t1p1, t1.player2_id AS t1p2, t2.player1_id AS t2p1, t2.player2_id AS t2p2,
                t1.signature AS team1_signature, t2.signature AS team2_signature')
            ->from($db->quoteName('#__matemate_matches', 'm'))
            ->join('INNER', $db->quoteName('#__matemate_rounds', 'r') . ' ON r.id = m.round_id')
            ->join('INNER', $db->quoteName('#__matemate_teams', 't1') . ' ON t1.id = m.team1_id')
            ->join('INNER', $db->quoteName('#__matemate_teams', 't2') . ' ON t2.id = m.team2_id')
            ->where('m.tournament_id = ' . (int)$tournamentId)->order('r.round_no ASC, m.match_no ASC');
        if ($roundId) $q->where('m.round_id = ' . (int)$roundId);
        return self::fetchAll($q);
    }

    public static function teamPlayers(int $teamId): array
    {
        $db = self::db();
        $team = self::fetchOne($db->getQuery(true)->select('*')->from($db->quoteName('#__matemate_teams'))->where('id = ' . (int)$teamId));
        if (!$team) return [];
        $players = [];
        foreach ([(int)$team->player1_id, (int)$team->player2_id] as $id) {
            $snapshot = self::fetchOne($db->getQuery(true)->select('*')->from($db->quoteName('#__matemate_tournament_players'))
                ->where('player_id = ' . $id . ' AND tournament_id = ' . (int)$team->tournament_id));
            if ($snapshot) {
                $players[] = (object)[
                    'id' => $id, 'first_name' => $snapshot->snapshot_first,
                    'last_name' => $snapshot->snapshot_last, 'nickname' => $snapshot->snapshot_nickname,
                    'dwz' => $snapshot->entry_dwz, 'tandem_elo' => $snapshot->entry_elo,
                ];
            } else {
                $p = self::player($id);
                if ($p) $players[] = $p;
            }
        }
        return $players;
    }

    public static function setMatchResult(int $matchId, int $winnerTeamId, int $userId, bool $isAdministrator = false, ?int $expectedTournament = null, int $expectedWinner = 0, bool $canCorrectHistory = false, bool $forfeit=false, bool $expectedForfeit=false): void
    {
        $db = self::db();
        $row = self::fetchOne($db->getQuery(true)->select('tournament_id')->from($db->quoteName('#__matemate_matches'))->where('id = ' . $matchId));
        if (!$row) throw new \RuntimeException('Paarung nicht gefunden.');
        $tid = (int) $row->tournament_id;
        if ($expectedTournament !== null && $tid !== $expectedTournament) throw new \RuntimeException('Paarung gehört nicht zu diesem Turnier.');
        self::transactional(static function () use ($tid, $matchId, $winnerTeamId, $userId, $isAdministrator, $expectedWinner, $canCorrectHistory, $forfeit, $expectedForfeit): void {
            $tournament = self::lockTournament($tid);
            self::saveMatchResult($tournament, $matchId, $winnerTeamId, $userId, $isAdministrator, $expectedWinner, $canCorrectHistory, $forfeit, $expectedForfeit);
        });
    }

    private static function saveMatchResult(object $tournament, int $matchId, int $winnerTeamId, int $userId, bool $isAdministrator, int $expectedWinner, bool $canCorrectHistory, bool $forfeit, bool $expectedForfeit): void
    {
        $db = self::db();
        $m = self::fetchOne($db->getQuery(true)->select('*')->from($db->quoteName('#__matemate_matches'))->where('id = ' . $matchId));
        if (!$m || (int) $m->tournament_id !== (int) $tournament->id) throw new \RuntimeException('Paarung nicht gefunden.');
        if ($canCorrectHistory && !$expectedWinner) throw new \RuntimeException('Nur bereits gemeldete Ergebnisse können korrigiert werden.');
        if ($tournament->status === 'completed') {
            throw new \RuntimeException('Ergebnisse abgeschlossener Turniere können nicht mehr geändert werden.');
        }
        if (!TournamentRules::canReportResult((bool) $tournament->published, $isAdministrator)) {
            throw new \RuntimeException('Für nicht veröffentlichte Turniere sind keine öffentlichen Ergebnismeldungen erlaubt.');
        }
        $matchRound = self::fetchOne($db->getQuery(true)->select('round_no')
            ->from($db->quoteName('#__matemate_rounds'))
            ->where('id = ' . (int) $m->round_id));
        $allRounds = self::rounds((int) $m->tournament_id);
        $latestRoundNo = BergerSchedule::reportRound($tournament,$allRounds);
        if (!$matchRound || (!$canCorrectHistory && !PairingEngine::isResultEditable((int) $matchRound->round_no, $latestRoundNo, false))) {
            throw new \RuntimeException('Ergebnisse älterer Runden sind gesperrt, sobald eine spätere Runde erzeugt wurde.');
        }
        if (!in_array($winnerTeamId, [(int)$m->team1_id, (int)$m->team2_id], true)) throw new \RuntimeException('Das Gewinnerteam muss eines der beiden Teams sein.');
        // An open-match form cannot overwrite a result, and a correction must
        // refer to the winner currently stored. Check under the tournament lock.
        if ((int) $m->winner_team_id !== $expectedWinner || (bool)$m->forfeit!==$expectedForfeit) {
            throw new \RuntimeException('Das Ergebnis wurde inzwischen geändert. Bitte die Seite neu laden.');
        }
        if ($expectedWinner && !in_array($expectedWinner, [(int)$m->team1_id, (int)$m->team2_id], true)) throw new \RuntimeException('Ungültiges bisheriges Gewinnerteam.');
        if ($forfeit && !BergerSchedule::fixed($tournament)) throw new \RuntimeException('Kampflose Tandemergebnisse sind nur im festen Rundenplan möglich.');
        if ($expectedWinner === $winnerTeamId && $expectedForfeit===$forfeit) {
            throw new \RuntimeException('Dieses Gewinnerteam ist bereits gespeichert.');
        }
        // Keep the nullable legacy column for upgrades/rollback. Do not invent
        // a deciding board for new or corrected results.
        $result = (object) [
            'id' => $matchId, 'winner_team_id' => $winnerTeamId, 'forfeit'=>(int)$forfeit,
            'deciding_board' => null, 'reported_by' => $userId,
            'reported_at' => Factory::getDate()->toSql(),
        ];
        $db->updateObject('#__matemate_matches', $result, 'id', true);
        $q = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__matemate_matches'))
            ->where('round_id = ' . (int)$m->round_id . ' AND winner_team_id IS NULL');
        $db->setQuery($q);
        if ((int) $db->loadResult() === 0) {
            self::update('rounds', (object) ['id' => (int) $m->round_id, 'status' => 'completed']);
        }
    }

    public static function finalizeTournament(int $tournamentId): void
    {
        self::transactional(static function () use ($tournamentId): void {
            self::buildTournamentFinalization($tournamentId);
        });
    }

    private static function buildTournamentFinalization(int $tournamentId): void
    {
        $t = self::lockTournament($tournamentId);
        if ($t->status === 'completed') throw new \RuntimeException('Das Turnier wurde bereits abgeschlossen.');
        if (self::ratingModeData($t->rating_mode,$t->discipline)['rating_mode'] !== $t->rating_mode) {
            throw new \RuntimeException('Ungültiger gespeicherter Wertungsmodus.');
        }
        $db = self::db();
        if (self::isSingle($t)) {
            $rounds=self::rounds($tournamentId);
            if (!$rounds || self::singleCanDraw($t) || array_filter($rounds,static fn($r)=>$r->status!=='completed')) throw new \RuntimeException('Nicht alle vorgesehenen Runden sind abgeschlossen.');
            if(self::isSingleKnockout($t)&&count(self::singleEligibleParticipants($t))!==1)throw new \RuntimeException('KO-Abschluss benötigt genau eine verbleibende Person.');
            foreach (self::singleGames($tournamentId) as $g) if ($g->result===null) throw new \RuntimeException('Nicht alle Partien haben ein Ergebnis.');
            if ($t->rating_mode==='glicko2') ModernRatings::finish($t);
            self::update('tournaments',(object)['id'=>$tournamentId,'status'=>'completed','prize_results'=>self::finalizePrizes($t),'modified'=>Factory::getDate()->toSql()]);
            return;
        }
        if(self::isRoundRobin($t)&&!BergerSchedule::fixed($t)&&(self::remainingRoundRobin($tournamentId)||count(self::activeTeams($tournamentId))*2!==count(self::activeParticipants($tournamentId))))throw new \RuntimeException('Rundenturnier hat noch offene Begegnungen oder nicht zugeordnete aktive Teilnehmer.');
        if ($t->rating_mode !== 'unrated') {
            self::fetchAll('SELECT p.id FROM ' . $db->quoteName('#__matemate_players', 'p')
                . ' INNER JOIN ' . $db->quoteName('#__matemate_tournament_players', 'tp')
                . ' ON tp.player_id = p.id WHERE tp.tournament_id = ' . $tournamentId . ' ORDER BY p.id FOR UPDATE');
        }
        $rounds = self::rounds($tournamentId);
        if (!$rounds) throw new \RuntimeException('Es gibt noch keine Runden.');
        if (count($rounds) < (int) $t->rounds) {
            throw new \RuntimeException('Es sind noch nicht alle vorgesehenen Turnierrunden gespielt.');
        }
        $db = self::db();
        $q = $db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__matemate_matches'))
            ->where('tournament_id = ' . $tournamentId . ' AND winner_team_id IS NULL');
        $db->setQuery($q);
        if ((int)$db->loadResult() > 0) throw new \RuntimeException('Nicht alle Paarungen haben ein Ergebnis.');

        if ($t->rating_mode==='openskill') {
            ModernRatings::finish($t);
        }
        self::update('tournaments', (object)['id'=>$tournamentId,'status'=>'completed','prize_results'=>self::finalizePrizes($t),'modified'=>Factory::getDate()->toSql()]);
    }

    private static function fetchTeam(int $id): ?object
    {
        $db = self::db();
        return self::fetchOne($db->getQuery(true)->select('*')->from($db->quoteName('#__matemate_teams'))->where('id = ' . $id));
    }

    private static function teamByeCounts(int $tournamentId): array
    {
        $rows = self::fetchAll(self::db()->getQuery(true)->select('team_id, COUNT(*) AS cnt')->from(self::db()->quoteName('#__matemate_byes'))
            ->where('tournament_id = ' . $tournamentId)->group('team_id'));
        $out=[]; foreach ($rows as $r) $out[(int)$r->team_id]=(int)$r->cnt; return $out;
    }

    /** Canonical opponent signature keys already encountered in earlier rounds. */
    private static function opponentHistory(int $tournamentId): array
    {
        $tournament = self::tournament($tournamentId);
        $out = [];
        foreach (self::matches($tournamentId) as $match) {
            if ($tournament && self::isDyp($tournament)) {
                // In MonsterDYP a match-up is the same four players meeting,
                // regardless of the partner split used for that round.
                $out[] = PairingEngine::quartetKey(
                    [(int) $match->t1p1, (int) $match->t1p2],
                    [(int) $match->t2p1, (int) $match->t2p2]
                );
                continue;
            }
            $a = $match->team1_signature ?: (string) $match->team1_id;
            $b = $match->team2_signature ?: (string) $match->team2_id;
            $out[] = PairingEngine::pairKey($a, $b);
        }
        return $out;
    }

    /** Teammate pair keys from all previous MonsterDYP rounds. */
    private static function partnerHistory(int $tournamentId): array
    {
        $db = self::db();
        $rows = self::fetchAll($db->getQuery(true)->select('signature')->from($db->quoteName('#__matemate_teams'))
            ->where('tournament_id = ' . $tournamentId . ' AND round_id IS NOT NULL'));
        return array_map(static fn($r) => (string)$r->signature, $rows);
    }

    private static function teamStandings(int $tournamentId): array
    {
        $teams = self::fixedTeams($tournamentId);
        if (!$teams) return [];
        $stats=[];
        foreach ($teams as $team) $stats[(int)$team->id]=(object)['team_id'=>(int)$team->id,'points'=>0.0,'buchholz'=>0.0,'sb'=>0.0,'rating'=>(float)$team->team_rating,'wins'=>0,'played'=>0];
        $byes = self::fetchAll(self::db()->getQuery(true)->select('team_id')->from(self::db()->quoteName('#__matemate_byes'))->where('tournament_id = ' . $tournamentId));
        foreach ($byes as $b) if (isset($stats[(int)$b->team_id])) $stats[(int)$b->team_id]->points++;
        $adjustments=[];foreach(self::tournamentPlayers($tournamentId) as $p)$adjustments[(int)$p->player_id]=self::adjustmentTotal($p);
        foreach($teams as $team)$stats[(int)$team->id]->points+=($adjustments[(int)$team->player1_id]??0)+($adjustments[(int)$team->player2_id]??0);
        $matches = self::matches($tournamentId);
        foreach ($matches as $m) {
            $a=(int)$m->team1_id; $b=(int)$m->team2_id;
            if (!isset($stats[$a],$stats[$b]) || !$m->winner_team_id) continue;
            $winner=(int)$m->winner_team_id; $loser=$winner===$a?$b:$a;
            $stats[$winner]->points++; $stats[$winner]->wins++; $stats[$winner]->played++; $stats[$loser]->played++;
            // Tie-breaks use opponents' final tournament scores.
            $stats[$winner]->sb += 0; // filled below once points are final
        }
        foreach ($matches as $m) {
            $a=(int)$m->team1_id; $b=(int)$m->team2_id;
            if (!isset($stats[$a],$stats[$b]) || !$m->winner_team_id) continue;
            $winner=(int)$m->winner_team_id; $loser=$winner===$a?$b:$a;
            if ($m->forfeit) continue;
            $stats[$a]->buchholz += $stats[$b]->points; $stats[$b]->buchholz += $stats[$a]->points;
            if ($winner===$a) $stats[$a]->sb += $stats[$b]->points;
            else $stats[$b]->sb += $stats[$a]->points;
        }
        $list=array_values($stats);
        usort($list, static function($a,$b): int {
            foreach (['points','buchholz','sb'] as $f) { $c=$b->$f <=> $a->$f; if ($c!==0) return $c; }
            return $a->team_id <=> $b->team_id;
        });
        $rank = 0;
        $previous = null;
        foreach ($list as $i => $s) {
            $key = [(float) $s->points, (float) $s->buchholz, (float) $s->sb];
            if ($previous === null || $key !== $previous) $rank = $i + 1;
            $s->rank = $rank;
            $previous = $key;
        }
        return $list;
    }

    private static function playerPoints(int $tournamentId): array
    {
        $points=self::individualByeCounts($tournamentId);
        foreach(self::tournamentPlayers($tournamentId) as $p)$points[(int)$p->player_id]=($points[(int)$p->player_id]??0)+self::adjustmentTotal($p);
        foreach (self::matches($tournamentId) as $m) {
            if (!$m->winner_team_id) continue;
            $winner=(int)$m->winner_team_id;
            foreach ([(int)$m->t1p1,(int)$m->t1p2] as $pid) if ($winner===(int)$m->team1_id) $points[$pid]=($points[$pid]??0)+1;
            foreach ([(int)$m->t2p1,(int)$m->t2p2] as $pid) if ($winner===(int)$m->team2_id) $points[$pid]=($points[$pid]??0)+1;
        }
        return $points;
    }

    /** Player IDs with a recorded game, an awarded bye or a won forfeit. */
    public static function seriesAttendance(object $event): array
    {
        $id = (int) $event->id;
        $attended = self::individualByeCounts($id);
        if (self::isSingle($event)) {
            foreach (self::singleGames($id) as $game) {
                if (in_array($game->result, ['white', 'draw', 'black', 'white_forfeit'], true)) {
                    $attended[(int) $game->white_id] = true;
                }
                if (in_array($game->result, ['white', 'draw', 'black', 'black_forfeit'], true)) {
                    $attended[(int) $game->black_id] = true;
                }
            }
            return $attended;
        }
        foreach (self::matches($id) as $match) {
            if ($match->winner_team_id) {
                $members=[$match->t1p1,$match->t1p2,$match->t2p1,$match->t2p2];
                if ($match->forfeit) $members=array_slice($members,(int)$match->winner_team_id===(int)$match->team1_id?0:2,2);
                foreach ($members as $playerId) {
                    $attended[(int) $playerId] = true;
                }
            }
        }
        foreach (self::teamByeCounts($id) as $teamId => $count) {
            foreach (self::teamPlayers($teamId) as $player) {
                $attended[(int) $player->id] = true;
            }
        }
        return $attended;
    }

    public static function standings(int $tournamentId): array
    {
        $t=self::tournament($tournamentId);
        if (!$t) return [];
        if (self::isSingle($t)) return self::singleStandings($t,self::tournamentPlayers($tournamentId),self::singleGames($tournamentId),self::individualByeCounts($tournamentId));
        if (!self::isDyp($t)) {
            $teamStats=self::teamStandings($tournamentId);
            $out=[];
            foreach ($teamStats as $s) {
                $team=self::fetchTeam((int)$s->team_id);
                $players=self::teamPlayers((int)$s->team_id);
                $out[]=(object)[
                    'rank'=>$s->rank,'team_id'=>$s->team_id,'team_name'=>$team->team_name ?? '',
                    'players'=>$players,'points'=>$s->points,'buchholz'=>$s->buchholz,
                    'sb'=>$s->sb,'rating'=>$s->rating,'wins'=>$s->wins,'played'=>$s->played,
                ];
            }
            return $out;
        }
        $participant=self::tournamentPlayers($tournamentId);
        $stats=[];
        $byeCounts=self::individualByeCounts($tournamentId);
        foreach ($participant as $p) $stats[(int)$p->player_id]=(object)['player'=>$p,'points'=>($byeCounts[(int)$p->player_id]??0)+self::adjustmentTotal($p),'buchholz'=>0.0,'sb'=>0.0,'played'=>0,'wins'=>0,'rating'=>(float)$p->entry_elo];
        $matches=self::matches($tournamentId);
        foreach ($matches as $m) {
            if (!$m->winner_team_id) continue;
            $a=[(int)$m->t1p1,(int)$m->t1p2]; $b=[(int)$m->t2p1,(int)$m->t2p2];
            $winner=(int)$m->winner_team_id;
            foreach ($a as $pid) if (isset($stats[$pid])) { $stats[$pid]->played++; if($winner===(int)$m->team1_id){$stats[$pid]->points++;$stats[$pid]->wins++;} }
            foreach ($b as $pid) if (isset($stats[$pid])) { $stats[$pid]->played++; if($winner===(int)$m->team2_id){$stats[$pid]->points++;$stats[$pid]->wins++;} }
        }
        foreach ($matches as $m) {
            if (!$m->winner_team_id) continue;
            $a=[(int)$m->t1p1,(int)$m->t1p2]; $b=[(int)$m->t2p1,(int)$m->t2p2];
            $oppA = ($stats[$b[0]]->points ?? 0) + ($stats[$b[1]]->points ?? 0);
            $oppB = ($stats[$a[0]]->points ?? 0) + ($stats[$a[1]]->points ?? 0);
            $winner=(int)$m->winner_team_id;
            foreach ($a as $pid) if (isset($stats[$pid])) { $stats[$pid]->buchholz += $oppA; if($winner===(int)$m->team1_id)$stats[$pid]->sb += $oppA; }
            foreach ($b as $pid) if (isset($stats[$pid])) { $stats[$pid]->buchholz += $oppB; if($winner===(int)$m->team2_id)$stats[$pid]->sb += $oppB; }
        }
        $list=array_values($stats);
        usort($list,static function($a,$b):int{ foreach(['points','buchholz','sb'] as $f){$c=$b->$f <=> $a->$f;if($c!==0)return $c;}return (int)$a->player->player_id <=>(int)$b->player->player_id;});
        $rank = 0;
        $previous = null;
        foreach($list as $i=>$s){
            $key = [(float)$s->points, (float)$s->buchholz, (float)$s->sb];
            if ($previous === null || $key !== $previous) $rank = $i + 1;
            $s->rank=$rank;
            $s->name=trim($s->player->snapshot_first.' '.$s->player->snapshot_last);
            $s->nickname=$s->player->snapshot_nickname;
            $previous = $key;
        }
        return $list;
    }

    public static function tournamentStandingForPlayer(int $tournamentId, int $playerId): ?object
    {
        $t=self::tournament($tournamentId); if(!$t)return null;
        $standing=self::standings($tournamentId);
        if(self::isDyp($t)||self::isSingle($t)){
            foreach($standing as $row) if((int)$row->player->player_id===$playerId)return $row;
            return null;
        }
        foreach($standing as $row) foreach($row->players as $p) if((int)$p->id===$playerId)return $row;
        return null;
    }

    public static function playerTournamentHistory(int $playerId, bool $publishedOnly = true): array
    {
        $db=self::db();
        $q=$db->getQuery(true)->select('tp.*, t.title, t.event_date, t.event_time, t.time_control, t.archived, t.published, t.format, t.discipline, t.status, t.rating_mode, t.nickname_only')
            ->from($db->quoteName('#__matemate_tournament_players','tp'))
            ->join('INNER',$db->quoteName('#__matemate_tournaments','t').' ON t.id = tp.tournament_id')
            ->where('tp.player_id = '.(int)$playerId)->order('t.event_date DESC, t.id DESC');
        if($publishedOnly)$q->where('t.published = 1');
        $rows=self::fetchAll($q);
        foreach($rows as $row){
            $s = $row->status === 'completed' ? self::tournamentStandingForPlayer((int) $row->tournament_id, $playerId) : null;
            $row->rank = $s->rank ?? null;
            $row->points = $s->points ?? null;
        }
        return $rows;
    }

    public static function ratingHistory(int $playerId): array
    {
        $db=self::db();
        return self::fetchAll($db->getQuery(true)->select('rh.*, t.title AS tournament_title, t.event_date, t.rating_mode')
            ->from($db->quoteName('#__matemate_rating_history','rh'))
            ->join('LEFT',$db->quoteName('#__matemate_tournaments','t').' ON t.id = rh.tournament_id')
            ->where('rh.player_id = '.(int)$playerId)
            ->where('(rh.tournament_id IS NULL OR t.published = 1)')
            ->order('rh.created ASC, rh.id ASC'));
    }

    public static function dashboardCounts(): array
    {
        $db=self::db(); $out=[];
        foreach(['players','tournaments','matches'] as $table){$db->setQuery($db->getQuery(true)->select('COUNT(*)')->from($db->quoteName('#__matemate_'.$table)));$out[$table]=(int)$db->loadResult();}
        $db->setQuery($db->getQuery(true)->select('id,status,archived,event_date,event_time,round_days,rounds')
            ->from($db->quoteName('#__matemate_tournaments'))->where("archived = 0 AND status IN ('planned','active')"));
        $out['current']=count(Overview::filter($db->loadObjectList(), 'current', '', Factory::getDate()->format('Y-m-d')));
        return $out;
    }
}
