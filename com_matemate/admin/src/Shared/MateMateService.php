<?php
/**
 * MateMate Chess - shared persistence and tournament logic.
 * Joomla 6 / PHP 8.4+; deliberately dependency-free apart from Joomla DB.
 */
namespace MateMate\Component\MateMate\Administrator\Shared;

require_once __DIR__.'/RegistrationDesk.php';

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Database\DatabaseInterface;

require_once __DIR__.'/Withdrawal.php';
require_once __DIR__.'/Documents.php';
require_once __DIR__ . '/PlayerProfile.php';
require_once __DIR__ . '/Membership.php';
require_once __DIR__ . '/DrawScores.php';
require_once __DIR__ . '/Maintenance.php';
require_once __DIR__ . '/MatchForecast.php';
require_once __DIR__ . '/StrictRules.php';
require_once __DIR__ . '/GameFacts.php';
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
require_once __DIR__ . '/DoubleElimination.php';
require_once __DIR__ . '/Qualification.php';
require_once __DIR__ . '/KnockoutDuel.php';
require_once __DIR__ . '/KnockoutDuelRenderer.php';
require_once __DIR__ . '/KnockoutRenderer.php';
require_once __DIR__ . '/Consolation.php';
require_once __DIR__ . '/RankingView.php';
require_once __DIR__ . '/RankingTemplates.php';
require_once __DIR__ . '/SingleRenderer.php';
require_once __DIR__ . '/EventDetails.php';
require_once __DIR__ . '/DisplayDate.php';
require_once __DIR__ . '/OpeningBook.php';
require_once __DIR__.'/Venues.php';
require_once __DIR__ . '/AgeClass.php';
require_once __DIR__ . '/PlayerSearch.php';
require_once __DIR__ . '/PrizeEngine.php';
require_once __DIR__ . '/TournamentActions.php';
require_once __DIR__ . '/ReleaseInfo.php';
require_once __DIR__ . '/RoleSetup.php';
require_once __DIR__ . '/PlayerStatsRenderer.php';
require_once __DIR__ . '/SeriesService.php';

require_once __DIR__ . '/TeamKnockout.php';
require_once __DIR__ . '/TandemRotation.php';
require_once __DIR__ . '/RotationView.php';

require_once __DIR__.'/RoundOperations.php';

require_once __DIR__.'/Chess960.php';
require_once __DIR__.'/EventEdit.php';

require_once __DIR__.'/PhaseOperations.php';
final class MateMateService
{
    use PhaseOperations;
    use EventEdit;
    use RoundOperations;
    use TeamKnockout;
    use TandemRotation;
    use Consolation;
    public const FORMAT_SWISS_FIXED = 'swiss_fixed';
    public const FORMAT_RR_FIXED_DOUBLE = 'rr_fixed_double';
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
        if ($table==='rounds' && ($data->status??'')==='completed') $data->phase='ended';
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
    private static function lockTournament(int $id,?bool $boardEvent=false): object
    {
        $db = self::db();
        $t = self::fetchOne('SELECT * FROM ' . $db->quoteName('#__matemate_tournaments')
            . ' WHERE id = ' . $id . ' FOR UPDATE');
        if (!$t) throw new \RuntimeException('Turnier nicht gefunden.');
        if ($boardEvent!==null && ($t->format==='team_boards')!==$boardEvent) throw new \DomainException('COM_MATEMATE_SETUP_INVALID');
        return $t;
    }

    private static function ratingModeData(string $mode,string $discipline): array
    {
        $system = match ($discipline) {'960'=>'glicko2', 'tandem'=>'openskill', default=>'unrated'};
        if ($mode==='auto') $mode=$system;
        if ($mode!=='unrated' && $mode!==$system) throw new \InvalidArgumentException('Ungültiger Wertungsmodus für diese Disziplin.');
        return ['rating_mode'=>$mode];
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
        $q = $db->createQuery()->select('COUNT(*) AS played, COALESCE(SUM(CASE WHEN m.winner_team_id = tm.id THEN 1 ELSE 0 END), 0) AS wins')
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
        $q = $db->createQuery()->select('MAX(GREATEST(value_before, value_after))')
            ->from($db->quoteName('#__matemate_rating_history'))->where('player_id = ' . (int) $player->id);
        $db->setQuery($q);
        $stats['peak'] = max((float) $player->tandem_elo, (float) $db->loadResult());
        $chess = ['peak'=>(float)$player->chess960_elo, 'played'=>0, 'wins'=>0, 'draws'=>0, 'losses'=>0];
        // Include manual changes and retained historical states in the peak, never in the game count.
        $q = $db->createQuery()->select('before_state, after_state')
            ->from($db->quoteName('#__matemate_model_history'))->where('player_id = '.(int)$player->id)
            ->where($db->quoteName('system').' = '.$db->quote('glicko2'));
        foreach (self::fetchAll($q) as $row) {
            foreach ([$row->before_state, $row->after_state] as $json) {
                $chess['peak'] = max($chess['peak'], (float)json_decode($json,true)['rating']);
            }
        }
        $q = $db->createQuery()->select('g.white_id, g.result, g.ko_meta')
            ->from($db->quoteName('#__matemate_single_games','g'))
            ->join('INNER',$db->quoteName('#__matemate_tournaments','t').' ON t.id = g.tournament_id')
            ->where('(g.white_id = '.(int)$player->id.' OR g.black_id = '.(int)$player->id.')')
            ->where('t.status = '.$db->quote('completed'))->where('t.rating_mode = '.$db->quote('glicko2'));
        foreach (self::fetchAll($q) as $game) {
            $score = ModernRatings::chess960Score($game);
            if ($score===null) continue;
            if ((int)$game->white_id !== (int)$player->id) $score = 1.0 - $score;
            ++$chess['played'];
            ++$chess[match($score){1.0=>'wins',0.5=>'draws',default=>'losses'}];
        }
        $stats['chess960'] = $chess;
        return $stats;
    }

    /** Played games only, in completed events; walkovers, byes and bonus points are excluded. */
    public static function playerGameStats(int $playerId, bool $publishedOnly = true): array
    {
        $db=self::db();
        $out=array_fill_keys(['tandem','classic','rapid','blitz','960','opening','armageddon','unknown'],['events'=>0,'played'=>0,'wins'=>0,'draws'=>0,'losses'=>0]);
        $completed=static function($q)use($db,$publishedOnly){
            $q->where('t.status = '.$db->quote('completed'));
            if($publishedOnly)$q->where('t.published = 1');
            return $q;
        };
        $q=$db->createQuery()->select('t.discipline, COUNT(*) AS events')->from($db->quoteName('#__matemate_tournament_players','tp'))
            ->join('INNER',$db->quoteName('#__matemate_tournaments','t').' ON t.id = tp.tournament_id')->where('tp.player_id = '.$playerId)->group('t.discipline');
        foreach(self::fetchAll($completed($q)) as $row)if(isset($out[$row->discipline]))$out[$row->discipline]['events']=(int)$row->events;
        $q=$db->createQuery()->select('t.discipline, g.tournament_id, g.white_id, g.result, g.ko_meta')
            ->from($db->quoteName('#__matemate_single_games','g'))->join('INNER',$db->quoteName('#__matemate_tournaments','t').' ON t.id = g.tournament_id')
            ->where('(g.white_id = '.$playerId.' OR g.black_id = '.$playerId.')')->where('g.result IN ('.$db->quote('white').','.$db->quote('black').','.$db->quote('draw').')');
        $extra=[];
        foreach (self::fetchAll($completed($q)) as $row) {
            $key=GameFacts::discipline($row);
            if (!isset($out[$key])) $key='unknown';
            if ($key!==$row->discipline && !isset($extra[$key][$row->tournament_id])) {
                ++$out[$key]['events'];
                $extra[$key][$row->tournament_id]=true;
            }
            $side=(int)$row->white_id===$playerId?'white':'black';
            ++$out[$key]['played'];
            ++$out[$key][$row->result==='draw'?'draws':($row->result===$side?'wins':'losses')];
        }
        $q=$db->createQuery()->select('COUNT(*) AS played, COALESCE(SUM(CASE WHEN m.winner_team_id = tm.id THEN 1 ELSE 0 END),0) AS wins')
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
            'team_boards' => 'Team Chess',
            'team_ko' => 'Tandem – K.-o.',
            self::FORMAT_SWISS_FIXED => 'Schweizer System – feste Teams',
            self::FORMAT_RR_FIXED_DOUBLE => \Joomla\CMS\Language\Text::_('COM_MATEMATE_TANDEM_RETURN'),
            self::FORMAT_RR_FIXED => 'Rundenturnier – feste Teams',
            self::FORMAT_SWISS_RANDOM => 'Schweizer System – zufällige Teams',
            self::FORMAT_RR_RANDOM => 'Rundenturnier – zufällige Teams',
            'rotation_random' => \Joomla\CMS\Language\Text::_('COM_MATEMATE_ROTATION_RANDOM'),
            'monster_classic'=>'Monster-DYP Classic',
            'monster_balanced'=>'Monster-DYP Balanced',
            self::FORMAT_MONSTER_DYP => 'Monster-DYP Swiss',
            'monster_whist'=>'Monster-DYP Round Robin (Whist)',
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

    public static function formatLabel(object $t,bool $localized=false): string
    {
        if (!empty($t->phase_plan)) {
            $p=json_decode($t->phase_plan,true,64,JSON_THROW_ON_ERROR);
            if ($p['started']) return \Joomla\CMS\Language\Text::_('COM_MATEMATE_PHASE_EDITOR').' · '
                .\Joomla\CMS\Language\Text::_('COM_MATEMATE_PHASE_'.strtoupper($p['system'])).' → '
                .\Joomla\CMS\Language\Text::_('COM_MATEMATE_PHASE_'.strtoupper($p['mode'])).' · '
                .\Joomla\CMS\Language\Text::_('COM_MATEMATE_EVENT_'.strtoupper($t->discipline));
        }
        $base=self::formats()[$t->format]??$t->format;
        if ($t->format==='team_ko') $base=(self::isRandom($t)?'DYP':'BYP').' · '.$base;
        if ($localized) {
            $format=$t->format==='team_ko' && self::isRandom($t)?'team_ko_random':$t->format;
            $base=\Joomla\CMS\Language\Text::_('COM_MATEMATE_EDIT_'.strtoupper($format));
            if (self::isSingle($t)) $base.=' · '.\Joomla\CMS\Language\Text::_('COM_MATEMATE_EVENT_'.strtoupper($t->discipline??'classic'));
        }
        if ($t->format==='monster_whist' && !empty(self::rotationConfig($t)['shortened'])) $base.=' · '.\Joomla\CMS\Language\Text::_('COM_MATEMATE_ROTATION_SHORT_LABEL');
        if (StrictRules::active($t)) $base.=' · '.\Joomla\CMS\Language\Text::_('COM_MATEMATE_STRICT_NAME');
        return !$localized && self::isSingle($t)?$base.' · '.(SingleEngine::DISCIPLINES[$t->discipline??'classic']??'Schach'):$base;
    }

    public static function isDyp(object $tournament): bool
    {
        return isset(self::ROTATIONS[$tournament->format??'']);
    }

    public static function isRoundRobin(object $tournament): bool
    {
        return in_array($tournament->format, [self::FORMAT_RR_FIXED, self::FORMAT_RR_FIXED_DOUBLE, self::FORMAT_RR_RANDOM], true);
    }

    public static function isRandom(object $tournament): bool
    {
        return in_array($tournament->format, [self::FORMAT_SWISS_RANDOM, self::FORMAT_RR_RANDOM], true)
            || ($tournament->format==='team_ko' && !empty(self::rotationConfig($tournament)['fixed_draw']));
    }

    public static function players(bool $activeOnly = false): array
    {
        $db = self::db();
        $query = $db->createQuery()
            ->select('*')->from($db->quoteName('#__matemate_players'))
            ->order($db->quoteName('last_name') . ' ASC, ' . $db->quoteName('first_name') . ' ASC');
        if ($activeOnly) $query->where($db->quoteName('active') . ' = 1');
        return self::fetchAll($query);
    }

    public static function playerVisibility(object $user,object $post):void
    {
        $rows=(array)$post->get('visibility',[],'array');
        $changes=[];
        foreach (PlayerProfile::VISIBILITY as $field) {
            $value=$post->get($field,'','raw');
            if ($value!=='') $changes[$field]=$value;
        }
        if (!$rows || count($rows)>250 || !$changes || $post->getInt('confirmed')!==1
            || !TournamentRules::canManagePlayers($user) || !Rights::sport($user,'core.edit')) {
            throw new \DomainException('COM_MATEMATE_CATALOG_INVALID');
        }
        ksort($rows,SORT_NUMERIC);
        self::transactional(static function()use($rows,$changes,$user){
            foreach ($rows as $id=>$rev) {
                if (!is_int($id) || $id<1) throw new \DomainException('COM_MATEMATE_CATALOG_INVALID');
                $before=self::fetchOne('SELECT * FROM #__matemate_players WHERE id='.$id.' FOR UPDATE');
                if (!$before || $rev!==PlayerProfile::visibilityRevision($before)) throw new \DomainException('COM_MATEMATE_CATALOG_INVALID');
                $allowed=PlayerProfile::authorize($user,$id,$changes);
                if ($allowed!==$changes) throw new \DomainException('COM_MATEMATE_CATALOG_DENIED');
                $patch=(object)['id'=>$id,'modified'=>Factory::getDate()->toSql()];
                PlayerProfile::fields($allowed,$patch);
                self::update('players',$patch);
            }
        });
    }

    public static function memberships(object $user,object $post):void
    {
        $rows=(array)$post->get('members',[],'array');
        $changes=[];
        foreach(['membership_status','joined_on','permit_status'] as $field){
            $value=$post->getString($field,'');
            if($value!=='') $changes[$field]=$value;
        }
        if(Membership::enabled() || !$rows || count($rows)>250 || !$changes || $post->getInt('confirmed')!==1
            || !TournamentRules::canManagePlayers($user) || !Rights::sport($user,'core.edit')) throw new \DomainException('COM_MATEMATE_CATALOG_INVALID');
        ksort($rows,SORT_NUMERIC);
        self::transactional(static function()use($rows,$changes,$user){
            foreach($rows as $id=>$rev){
                if(!is_int($id) || $id<1) throw new \DomainException('COM_MATEMATE_CATALOG_INVALID');
                $before=self::fetchOne('SELECT * FROM #__matemate_players WHERE id='.$id.' FOR UPDATE');
                if(!$before || (defined('JPATH_ROOT') && Membership::managed(self::db(),$id)) || $rev!==PlayerProfile::membershipRevision($before)) throw new \DomainException('COM_MATEMATE_CATALOG_INVALID');
                $patch=(object)['id'=>$id];
                PlayerProfile::fields(PlayerProfile::authorize($user,$id,$changes),$patch);
                self::update('players',$patch);
            }
        });
    }

    public static function player(int $id): ?object
    {
        if ($id < 1) return null;
        $db = self::db();
        return self::fetchOne($db->createQuery()->select('*')->from($db->quoteName('#__matemate_players'))->where($db->quoteName('id') . ' = ' . $id));
    }

    public static function savePlayer(array $data, int $id = 0): int
    {
        return self::transactional(static fn() => self::savePlayerRecord($data, $id));
    }

    /** Caller owns the transaction covering player creation and any linked records. */
    public static function savePlayerRecord(array $data, int $id, string $origin = 'manual'): int
    {
        $first = trim(strip_tags((string) ($data['first_name'] ?? '')));
        $last = trim(strip_tags((string) ($data['last_name'] ?? '')));
        $nick = trim(strip_tags((string) ($data['nickname'] ?? '')));
        if ($first === '' || $last === '') throw new \RuntimeException('Vorname und Nachname sind Pflichtfelder.');
        $dwz = max(0, min(4000, (int) ($data['dwz'] ?? 0)));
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
            // Compare against the locked profile before changing ratings or any other fields.
            if (array_key_exists('visibility_revision',$data)
                && (isset($data['show_directory']) || isset($data['show_ranking']) || isset($data['public_visibility']))
                && $data['visibility_revision']!==PlayerProfile::visibilityRevision($old)) {
                throw new \DomainException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_VISIBILITY_STALE'));
            }
            if (defined('JPATH_ROOT') && (Membership::enabled() || Membership::managed($db,$id))) {
                unset($data['membership_status'],$data['joined_on'],$data['eligible_from'],$data['permit_status']);
            }
            if (!isset($data['active'])) $active=(int)$old->active;
            if (!isset($data['nickname'])) $nick=$old->nickname;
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
            if (isset($data['chess960_elo']) && (float)$old->chess960_elo!==(float)$data['chess960_elo']) $obj->automatic_960=0;
            if (isset($data['chess960_elo'])) $obj->chess960_elo=(int)round((float)$data['chess960_elo']);
            if (array_key_exists('club',$data)) $obj->club=$club;
            if (array_key_exists('gender',$data)) $obj->gender=$gender;
            PlayerProfile::fields($data,$obj);
            PlayerProfile::log($db,$id,$old,$obj,$origin);
            $db->updateObject('#__matemate_players', $obj, 'id', true);
            return $id;
        }
        $initial = [
            'openskill'=>InitialRating::resolve('tandem',$data,$origin),
            'glicko2'=>InitialRating::resolve('chess960',$data,$origin),
        ];
        $elo = $initial['openskill']['value'];
        $obj = (object) [
            'first_name' => $first, 'last_name' => $last, 'nickname' => $nick,
            'public_visibility'=>PublicIdentity::validate($data['public_visibility'] ?? 'full'),
            'dwz' => $dwz, 'tandem_elo' => $elo, 'active' => $active, 'age_prizes'=>(int)(bool)($data['age_prizes']??1), 'club'=>$club, 'birth_year'=>$year, 'birth_date'=>$birthDate!==''?$birthDate:null, 'gender'=>$gender,
            'created' => Factory::getDate()->toSql(), 'modified' => Factory::getDate()->toSql(),
        ];
        foreach(['elo','rapid_elo','blitz_elo'] as $field) $obj->$field=max(0,min(5000,(int)($data[$field]??0)));
        $initial960 = $initial['glicko2']['value'];
        $obj->automatic_960 = (int)!in_array($initial['glicko2']['source'],['manual','fixed'],true);
        $obj->chess960_elo = (int)round($initial960);
        PlayerProfile::fields($data,$obj);
        $id = self::insert('players', $obj);
        PlayerProfile::log($db,$id,null,$obj,$origin);
        $obj->chess960_elo = $initial960;
        ModernRatings::initialize($obj,$initial);
        return $id;
    }

    public static function deletePlayer(int $id): void
    {
        if ($id < 1) return;
        self::transactional(static function () use ($id): void {
            $db = self::db();
            $query = $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__matemate_tournament_players'))->where($db->quoteName('player_id') . ' = ' . $id);
            $db->setQuery($query);
            if ((int) $db->loadResult() > 0) throw new \RuntimeException('Diese Person hat Turnierhistorie und kann deshalb nicht gelöscht werden. Bitte stattdessen deaktivieren.');
            if (defined('JPATH_ROOT')) {
                if (Membership::managed($db,$id)) throw new \DomainException('COM_MATEMATE_CATALOG_CONFLICT');
                require_once __DIR__.'/ClubHistory.php';
                if (ClubHistory::inUse($db,$id,true)) throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_SQUAD_HISTORY'));
            }
            $db->setQuery('DELETE FROM #__matemate_model_history WHERE player_id='.$id)->execute();
            $db->setQuery('DELETE FROM #__matemate_ratings WHERE player_id='.$id)->execute();
            // Manual rating edits can exist before a player's first tournament;
            // remove those orphanable history rows together with the player.
            $db->setQuery($db->createQuery()->delete($db->quoteName('#__matemate_rating_history'))->where($db->quoteName('player_id') . ' = ' . $id))->execute();
            $db->setQuery($db->createQuery()->delete($db->quoteName('#__matemate_players'))->where($db->quoteName('id') . ' = ' . $id))->execute();
        });
    }

    public static function tournaments(?bool $archived = null, bool $publishedOnly = false): array
    {
        $db = self::db();
        $query = $db->createQuery()->select('*')->from($db->quoteName('#__matemate_tournaments'))
            ->order($db->quoteName('event_date') . ' DESC, ' . $db->quoteName('id') . ' DESC');
        if ($archived !== null) $query->where($db->quoteName('archived') . ' = ' . (int) $archived);
        if ($publishedOnly) $query->where($db->quoteName('published') . ' = 1');
        $rows=self::fetchAll($query);
        if ($publishedOnly) foreach ($rows as $row) unset($row->officials);
        return $rows;
    }

    public static function tournament(int $id): ?object
    {
        if ($id < 1) return null;
        $db = self::db();
        return self::fetchOne($db->createQuery()->select('*')->from($db->quoteName('#__matemate_tournaments'))->where($db->quoteName('id') . ' = ' . $id));
    }

    public static function setRuleMode(int $id,string $mode,bool $confirmed,string $revision): void
    {
        self::transactional(static function() use ($id,$mode,$confirmed,$revision) {
            $t=self::lockTournament($id);
            if ($t->status!=='planned' || $t->archived || self::rounds($id) || $t->format!=='single_rr'
                || !$confirmed || !hash_equals(StrictRules::revision($t),$revision) || !in_array($mode,['strict','club'],true)
                || StrictRules::active($t)===($mode==='strict')) throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_STRICT_BAD'));
            $profile=StrictRules::profile(['rule_mode'=>$mode,'rules_confirm'=>1]+(array)$t);
            $new=$profile?StrictRules::DEFAULTS:['active'=>Ranking::STANDARD,'info'=>[]];
            $row=(object)['id'=>$id,'rule_profile'=>$profile,'ranking_config'=>json_encode($new,JSON_THROW_ON_ERROR),'rr_start_order'=>null];
            self::db()->updateObject('#__matemate_tournaments',$row,'id',true);
            if (SeedRating::config($t)) {
                $t->rule_profile=$profile;
                self::applySeed($t,[],0,'',(int)(Factory::getApplication()->getIdentity()?->id??0));
            }
        });
    }

    public static function createTournament(array $data, int $userId): int
    {
        if (isset($data['venue']) || !empty($data['new_series'])) {
            return self::transactional(static function () use ($data,$userId): int {
                $sid=(int)($data['new_series']??0);
                $series=$sid ? SeriesService::lockForCreation($sid) : null;
                $choice=$data['venue']??[];
                $snapshot=$series && ($choice['mode']??'inherit')==='inherit'
                    ? ($series->venue_snapshot??'') : Venues::resolve($choice);
                if (!empty($data['youth_event'])) {
                    $defaults=Rights::youth();
                    if (($data['age_group']??'')==='' || (int)$data['age_group']<0) $data['age_group']=$defaults['age_group']??-1;
                    if (($data['rating_mode']??'auto')==='auto') $data['rating_mode']=$defaults['rating_mode']??'auto';
                    if (!empty($defaults['private'])) $data['published']=0;
                }
                $id=self::insertTournament($data,$userId,$snapshot);
                if (isset($data['alias_options'])) AliasBook::fill(self::db(),$id,$data['alias_options']);
                if (!empty($data['youth_event'])) Rights::registerYouthEvent(self::db(),$id);
                if ($sid) SeriesService::attach($sid,$id);
                return $id;
            });
        }
        return self::insertTournament($data,$userId,'');
    }

    public static function newFromTemplate(array $cfg,string $title,string $date,int $actor,string $token,array $players,int $series): int
    {
        return self::transactional(static function() use ($cfg,$title,$date,$actor,$token,$players,$series) {
            if ($series) SeriesService::lockForCreation($series);
            $input=$cfg+['title'=>$title,'event_date'=>$date];
            if (!empty($cfg['rule_profile'])) $input+=['rule_mode'=>'strict','rules_confirm'=>1];
            unset($input['ko_rules'],$input['officials']);
            $id=self::insertTournament($input,$actor,$cfg['venue_snapshot']??'');
            $copy=array_intersect_key($cfg,array_flip(['rating_policy','prize_config','officials','ko_rules','ranking_config','rotation_config']));
            self::update('tournaments',(object)(['id'=>$id,'template_token'=>$token]+$copy));
            $t=self::tournament($id);
            StrictRules::verify($t);
            Ranking::config($t);
            if ($players && self::registerParticipants($id,$players,0)!==count($players)) {
                throw new \DomainException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_TEMPLATE_INVALID'));
            }
            if ($series) SeriesService::attach($series,$id);
            return $id;
        });
    }

    public static function setVenue(int $id,array $choice): void
    {
        self::transactional(static function () use ($id,$choice): void {
            $t=self::lockTournament($id,null);
            if ($t->status==='completed' || $t->archived) throw new \DomainException('COM_MATEMATE_VENUE_INVALID');
            self::update('tournaments',(object)['id'=>$id,'venue_snapshot'=>Venues::resolve($choice),'modified'=>Factory::getDate()->toSql()]);
        });
    }

    private static function insertTournament(array $data,int $userId,string $snapshot,?array $boards=null): int
    {
        $title = trim(strip_tags((string) ($data['title'] ?? '')));
        if ($title === '') throw new \RuntimeException('Bitte einen Turniernamen angeben.');
        $format = (string) ($data['format'] ?? self::FORMAT_SWISS_FIXED);
        // Older internal imports may lack any clock field. Every creation form sends the time.
        $time=trim((string)($data['event_time']??''));
        if ($time==='' && (isset($data['tournament_type']) || array_key_exists('event_time',$data))) {
            throw new \InvalidArgumentException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_EVENT_BAD_TIME'));
        }
        if (($format==='team_boards')!==($boards!==null)) throw new \DomainException('COM_MATEMATE_SETUP_INVALID');
        $fixedDraw=$format==='team_ko_random';
        if ($fixedDraw) $format='team_ko';
        if (isset($data['tournament_type'])) {
            if ($data['tournament_type']==='single') {
                if(!isset($data['format']))$format=self::FORMAT_SINGLE_SWISS;
                if(!self::isSingle((object)['format'=>$format]))throw new \InvalidArgumentException('Ungültiger Einzelturniermodus.');
            } elseif ($data['tournament_type']!=='tandem'||self::isSingle((object)['format'=>$format])) throw new \InvalidArgumentException('Ungültige Turnierart.');
        }
        if (isset($data['tournament_type'])) {
            $ko=$format==='team_ko' || self::isSingleKnockout((object)['format'=>$format]);
            if ((!$ko && !empty($data['ko_rules'])) || ($format!=='monster_whist' && !empty($data['whist_short']))
                || (!empty($data['allow_repeats']) && (!str_starts_with($format,'monster_') || $format==='monster_whist'))
                || ($data['tournament_type']==='tandem' && !in_array($data['discipline']??'tandem',['classic','tandem'],true))
                || (isset($data['rounds']) && ($data['rounds']<1 || $data['rounds']>30))) {
                throw new \InvalidArgumentException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_SETUP_INVALID'));
            }
        }
        $nameMode=(int)($data['nickname_only']??(self::isSingle((object)['format'=>$format])?2:1));
        if (!in_array($nameMode,[0,1,2],true)) throw new \InvalidArgumentException('Ungültige Namensanzeige.');
        if (!isset(self::formats()[$format])) throw new \RuntimeException('Unbekannter Turniermodus.');
        $date = trim((string) ($data['event_date'] ?? ''));
        if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $date, $dateParts) || !checkdate((int) $dateParts[2], (int) $dateParts[3], (int) $dateParts[1])) {
            $date = Factory::getDate()->format('Y-m-d');
        }
        $prizeInput=(array)($data['prizes']??[]);
        $ages=AgeClass::settings($data);
        $year=AgeClass::year((object)($ages+['event_date'=>$date]));
        $prizes=PrizeEngine::validate($prizeInput ?: PrizeEngine::NEW_TOURNAMENT_DEFAULTS,(string)$year);
        $rounds = max(1, min(30, (int) ($data['rounds'] ?? 5)));
        $single = self::isSingle((object)['format'=>$format]);
        if (self::isSingleRoundRobin((object)['format'=>$format]) || self::isRoundRobin((object)['format'=>$format])) $rounds=0;
        $rotation=$boards ?? ($single ? null : self::rotationSettings($format,$data));
        if ($fixedDraw) $rotation['fixed_draw']=true;
        if ($format==='monster_whist' && !$rotation['shortened']) $rounds=1;
        $discipline = ($single || $boards) ? (string)($data['discipline']??'classic') : 'tandem';
        if ($single && !isset(SingleEngine::DISCIPLINES[$discipline])) throw new \RuntimeException('Unbekannte Schachdisziplin.');
        $profile=StrictRules::profile($data);
        $rating = self::ratingModeData((string)($data['rating_mode'] ?? 'auto'),$discipline);
        if ($discipline==='opening' && !in_array($format,[self::FORMAT_SINGLE_SWISS,self::FORMAT_SINGLE_SWISS_DOUBLE],true)) {
            throw new \InvalidArgumentException('Vorgabeturniere erfordern das Schweizer System.');
        }
        // Existing callers can still explicitly request the old registration policy.
        $rating['rating_policy']=isset($data['pairing_source']) && !isset($data['seed']) && !$profile
            ? json_encode(['pairing_source'=>$data['pairing_source']==='elo'?'elo':'dwz'],JSON_THROW_ON_ERROR)
            : SeedRating::policy((array)($data['seed']??[]),(bool)$profile);
        return self::insert('tournaments', (object) ($ages+[
            'venue_snapshot'=>$snapshot,
            'opening_plan'=>$discipline==='960'?Chess960::create($data['mode960']??'round',$data['position960']??-1,!empty($data['confirm960']),
                $data['publish960']??'pairs',$data['unique960']??true,$data['exclude518']??false):
                ($discipline==='opening' && isset($data['opening_config'])?OpeningPlan::create($data['opening_config'],$rounds):null),
            'event_comment'=>OpeningBook::comment($data['event_comment']??''),
            'ko_rules'=>self::isSingleKnockout((object)['format'=>$format])
                ? json_encode(KnockoutDuel::config((array)($data['ko_rules']??[]),self::koLegs((object)['format'=>$format]),$discipline),JSON_THROW_ON_ERROR)
                : ($format==='team_ko'?self::teamRules((array)($data['ko_rules']??[])):null),
            'registration_minutes'=>EventDetails::registration($time,$data['registration_minutes']??($time===''?0:30)),
            'officials'=>EventDetails::officials($data['officials']??[]),
            'title' => $title, 'event_date' => $date, 'format' => $format, 'discipline'=>$discipline,
            'expected_entries' => PlayingDays::expectation((object)['format'=>$format], (int)($data['expected_entries'] ?? 0)),
            'rounds' => $rounds,
            'published' => !empty($data['published']) ? 1 : 0,
            'show_calendar'=>(int)($data['show_calendar']??1),
            'calendar_config'=>$data['calendar_config']??null,
            'rule_profile'=>$profile,
            'rotation_config'=>$rotation===null?null:json_encode($rotation,JSON_THROW_ON_ERROR),
            'ranking_config'=>json_encode(Ranking::initial((object)['format'=>$format,'rule_profile'=>$profile],$data),JSON_THROW_ON_ERROR),
            'nickname_only' => $nameMode, 'prize_config'=>json_encode($prizes, JSON_THROW_ON_ERROR),
            'archived' => 0, 'status' => 'planned', 'created_by' => $userId,
            'created' => Factory::getDate()->toSql(), 'modified' => Factory::getDate()->toSql(),
        ] + $rating + PlayingDays::validate($date,(string)($data['round_days']??''),(object)['format'=>$format]) + EventDetails::validate($data['event_time'] ?? '', $data['time_control'] ?? '')));
    }

    public static function boardEvent(object $post,object $user): int
    {
        require_once __DIR__.'/TeamState.php';
        return self::transactional(static function () use ($post,$user): int {
            $id=$post->getInt('tournament_id',0);
            $op=$post->getCmd('board_action','');
            if ($id!==$post->getInt('return_id',0) || (!Rights::configured() && !$user->authorise('core.admin','com_matemate'))) throw new \RuntimeException('C01',403);
            $scope=$id?['tournament'=>$id]:[];
            $demand=static fn($code)=>TaskRights::demand($user,$code,$scope);
            if (!$id && $op==='create') {
                if ($post->getInt('youth_event')) throw new \DomainException('COM_MATEMATE_SETUP_INVALID');
                TaskRights::check($user,'create_tournament',$post);
                $demand('C02');
                $demand('C11');
                $system=$post->getCmd('system');
                $subject=(object)['format'=>'team_boards'];
                $template=$post->getCmd('ranking_template','');
                $order=$template!==''?RankingTemplates::apply($subject,$template)['active']
                    :array_values(array_filter($post->get('criteria',[],'array'),'strlen'));
                $s=TeamState::start(['system'=>$system,'tandem'=>false,'chain'=>explode(',',$post->getString('chain','berlin,manual')),'boards'=>$post->getInt('boards'),'groups'=>$post->getInt('groups'),'quota'=>$post->getInt('quota'),
                    'rounds'=>$post->getInt('rounds'),'pattern'=>$post->getCmd('pattern'),
                    'seats'=>$post->getCmd('seats'),'reverse'=>(bool)$post->getInt('reverse'),'custom'=>strtoupper($post->getCmd('custom')),
                    'lineup'=>$post->getCmd('lineup'),'order'=>$order,
                    'points'=>[$post->getInt('win'),$post->getInt('draw'),$post->getInt('loss')]]);
                if ($title=trim($post->getString('ranking_title',''))) {
                    $demand('J07');
                    RankingTemplates::save($subject,$title,['active'=>$s['cfg']['order'],'info'=>[]],(int)$user->id);
                }
                $sid=$post->getInt('new_series');
                if ($sid && !TournamentRules::canManageSeries($user)) throw new \RuntimeException('G04',403);
                $series=$sid?SeriesService::lockForCreation($sid):null;
                $choice=Venues::choice($post,$user,true);
                $snapshot=$series && ($choice['mode']??'inherit')==='inherit'?($series->venue_snapshot??''):Venues::resolve($choice);
                $id=self::insertTournament(TournamentCalendar::input($post)+['format'=>'team_boards','title'=>$post->getString('title'),
                    'event_time'=>$post->getString('event_time'),'registration_minutes'=>$post->get('registration_minutes','30','raw'),
                    'officials'=>$post->get('officials',[],'array'),'event_comment'=>$post->getString('event_comment',''),
                    'age_year'=>$post->get('age_year',null,'raw'),'age_group'=>$post->get('age_group',null,'raw'),
                    'round_days'=>$post->get('round_days','','raw'),'seed'=>$post->get('seed',[],'array'),
                    'nickname_only'=>$post->getInt('nickname_only',2),'prizes'=>$post->get('prizes',[],'array'),
                    'published'=>$post->getInt('published'),
                    'time_control'=>$post->getString('time_control'),'event_date'=>$post->getString('event_date'),
                    'show_calendar'=>1,'rating_mode'=>'unrated','rounds'=>$s['cfg']['rounds'],
                    'ranking'=>array_fill_keys($s['cfg']['order'],'active')],(int)$user->id,$snapshot,$s);
                AliasBook::fill(self::db(),$id,AliasBook::options($post));
                if ($sid) SeriesService::attach($sid,$id);
                return $id;
            }
            $demand('C01');
            $t=self::lockTournament($id,true);
            if ($op==='publish') {
                $demand('C05');
                $old=$post->getInt('published',-1);
                if ($old!==(int)$t->published || !hash_equals(hash('sha256',$t->rotation_config),$post->getString('revision'))
                    || (!$old && ($t->archived || (!empty(Rights::youth()['private']) && Rights::youthEvent($id)))))
                    throw new \DomainException('COM_MATEMATE_SETUP_INVALID');
                self::update('tournaments',(object)['id'=>$id,'published'=>1-$old,'modified'=>Factory::getDate()->toSql()]);
                return $id;
            }
            if ($t->status==='completed' || $t->archived || ($op!=='result' && !hash_equals(hash('sha256',$t->rotation_config),$post->getString('revision'))))
                throw new \DomainException('COM_MATEMATE_SETUP_INVALID');
            $s=json_decode($t->rotation_config,true,64,JSON_THROW_ON_ERROR);
            $index=$post->getInt('match_index',-1);
            if ($op==='team' || $op==='lineup') {
                $demand('D10');
                $demand('B03');
                $demand($t->status==='planned'?'D02':'D06');
                $copy=$post->getCmd('copy_entry','');
                $teamName=$post->getString('team_name');
                if ($copy!=='') {
                    if ($op!=='team' || $s['rounds']) throw new \DomainException('COM_MATEMATE_SETUP_INVALID');
                    if (!Rights::teamAccess($user)) throw new \RuntimeException('Access denied',403);
                    $source=((new Squads())->boardCopies()+SeriesTeams::copies($id))[$copy]??null;
                    if (!$source) throw new \DomainException('COM_MATEMATE_SETUP_INVALID');
                    $players=$source['ids'];
                    if (trim((string)$teamName)==='') $teamName=$source['name'];
                } else {
                    if (!$post->getInt('complete_roster')) throw new \DomainException('COM_MATEMATE_SETUP_INVALID');
                    $players=TeamState::entries($post->get('members',[],'array'),$op==='lineup');
                    if (!$s['rounds'] && array_diff($players,array_column(self::activeParticipants($id),'player_id')))
                        throw new \DomainException('COM_MATEMATE_SAVE_CONFLICT');
                }
                foreach (array_filter($players) as $pid) {
                    if (empty(self::player($pid)->active)) throw new \DomainException('COM_MATEMATE_SETUP_INVALID');
                }
                if ($op==='team' && array_diff($s['teams'][$post->getInt('team_id')]['ids']??[],$players)) $demand('D04');
                if ($op==='lineup') {
                    $demand('D09');
                    $demand('E04');
                }
                if ($op==='team') {
                    if ($teamName===null || trim($teamName)==='' || mb_strlen($teamName)>120) throw new \DomainException('COM_MATEMATE_BOARD_ROSTER');
                    foreach ($s['teams'] as $other=>$team) if ($other!==$post->getInt('team_id') &&
                        (array_intersect($team['ids'],$players) || mb_strtolower($team['name'])===mb_strtolower(trim($teamName))))
                        throw new \DomainException('COM_MATEMATE_BOARD_ROSTER');
                }
                $s=$op==='team'?TeamState::roster($s,$post->getInt('team_id'),$teamName,$players)
                    :TeamState::lineup($s,$index,$post->getInt('side',-1),$players);
                if ($op==='team') self::capturePlayers($t,$players,count($s['rounds'])+1);
            } elseif ($op==='formation') {
                $demand('D10');
                $demand('D02');
                $demand('B03');
                $pool=[];
                foreach (self::tournamentPlayers($id) as $player) {
                    if ($player->tournament_active && $player->player_active) $pool[]=(int)$player->player_id;
                }
                $groups=$post->get('groups114',[],'array');
                if (count($groups)!==$post->getInt('formation_count') || !$post->getInt('complete_formation'))
                    throw new \DomainException('COM_MATEMATE_SAVE_CONFLICT');
                $s=TeamState::formation($s,$pool,array_map(static fn($ids)=>TeamState::entries($ids,false),$groups));
            } elseif ($op==='draw') {
                $demand('E02');
                if ($s['rounds']) $demand('E15');
                $decisions=[];
                foreach ((array)$post->get('cut',[],'array') as $group=>$ties) {
                    $demand('E17');
                    $demand('E20');
                    foreach ((array)$ties as $rank=>$line) {
                        if (!is_string($line) || !preg_match('/^\d+(?:,\d+)*$/D',$line)) throw new \DomainException('COM_MATEMATE_PHASE_INVALID');
                        $decisions[$group][$rank]=array_map('intval',explode(',',$line));
                    }
                }
                if (!$s['rounds'] && (count($s['teams'])<2 || array_filter($s['teams'],static fn($row)=>!$row['ids'])))
                    throw new \DomainException('COM_MATEMATE_BOARD_EMPTY');
                if ($s['rounds']) foreach ($s['rounds'][array_key_last($s['rounds'])] as $match)
                    if ($match['score']['open']) throw new \DomainException('COM_MATEMATE_BOARD_OPEN');
                $s=$s['rounds']?TeamState::advance($s,$decisions):TeamState::draw($s);
            } elseif ($op==='playoff') {
                $demand('E17');
                $demand('E08');
                $results=$post->get('playoff',[],'array');
                foreach ($results as $item) if (is_string($item) && str_contains($item,'forfeit')) $demand('E10');
                $s=TeamState::playoff($s,$index,$results);
            } elseif ($op==='decide') {
                $demand('E17');
                $demand('E20');
                $s=TeamState::decide($s,$index,$post->getInt('side',-1),$post->getString('reason'));
            } elseif ($op==='result') {
                $board=$post->getInt('board',-1);
                $value=$post->getCmd('result','');
                if (!hash_equals(TeamState::revision($s,$index,$board),$post->getString('board_revision')))
                    throw new \RuntimeException('COM_MATEMATE_SAVE_CONFLICT',409);
                $old=$s['rounds'][array_key_last($s['rounds'])][$index]['results'][$board]??null;
                $demand('E08');
                if (isset($s['rounds'][array_key_last($s['rounds'])][$index]['decision'])) $demand('E20');
                if ($old!==null) $demand('E09');
                if (str_contains($value,'forfeit') || str_contains($old??'','forfeit')) $demand('E10');
                $s=TeamState::result($s,$index,$board,$value===''?null:$value);
            } else throw new \DomainException('COM_MATEMATE_SETUP_INVALID');
            if (in_array($op,['team','formation'],true)) AliasBook::syncTeams($t,$s);
            self::update('tournaments',(object)['id'=>$id,'rotation_config'=>json_encode($s,JSON_THROW_ON_ERROR),
                'status'=>$s['winner']!==null?'completed':($s['rounds']?'active':'planned'),
                'rounds'=>count($s['rounds']),'modified'=>Factory::getDate()->toSql()]);
            return $id;
        });
    }

    public static function setTournamentFlag(int $id, string $field, int $value): void
    {
        if (!in_array($field, ['published', 'archived', 'nickname_only'], true)) throw new \InvalidArgumentException('Ungültiges Feld.');
        $t = self::tournament($id);
        if (!$t) throw new \RuntimeException('Turnier nicht gefunden.');
        if ($t->format==='team_boards' && $field==='published' && $value) throw new \DomainException('COM_MATEMATE_SETUP_INVALID');
        if ($field === 'archived' && $value && $t->status !== 'completed') {
            throw new \RuntimeException('Nur abgeschlossene Turniere können archiviert werden.');
        }
        if ($field==='nickname_only' && !in_array($value,[0,1,2],true)) throw new \InvalidArgumentException('Ungültige Namensanzeige.');
        self::update('tournaments', (object) ['id' => $id, $field => $field==='nickname_only' ? $value : ($value ? 1 : 0), 'modified' => Factory::getDate()->toSql()]);
    }

    /** The caller holds the event lock and has already persisted the new round phase. */
    private static function release960(object $t,?string $prepared=null):void
    {
        if (($t->discipline??'')!=='960') return;
        $id=(int)$t->id;
        if ($prepared!==null) $t->opening_plan=$prepared;
        $json=Chess960::automatic($t,self::rounds($id))??$prepared;
        if ($json!==null) {
            self::update('tournaments',(object)['id'=>$id,'opening_plan'=>$json]);
            $t->opening_plan=$json;
        }
    }

    public static function set960(int $id,int $revision,int $round,string $op,int $n,array $options=[]):void
    {
        self::transactional(static function() use($id,$revision,$round,$op,$n,$options) {
            $t=self::lockTournament($id);
            if ($t->status==='completed' || $t->archived || (json_decode($t->opening_plan??'null',true)['revision']??0)!==$revision) {
                throw new \DomainException('Chess960 · 🔒');
            }
            $rounds=self::rounds($id);
            if ($op==='publish' && !$rounds) throw new \DomainException('Chess960 · 🔒');
            $json=Chess960::change($t,$round,$op,$n,$rounds,$options);
            self::update('tournaments',(object)['id'=>$id,'opening_plan'=>$json]);
        });
    }

    /** Always write the compatibility text and the frozen plan in the pairing transaction. */
    private static function storeOpening(object $t,object $round,string $json):void
    {
        $t->opening_plan=$json;
        self::update('tournaments',(object)['id'=>$t->id,'opening_plan'=>$json]);
        $snapshot=OpeningPlan::snapshot($t,$round);
        if (!$snapshot) return;
        $targets=OpeningPlan::read($t)['frequency']==='fixed'?self::visibleRounds((int)$t->id):[$round];
        foreach ($targets as $target) {
            if (empty($target->opening_text)) {
                self::update('rounds',(object)['id'=>$target->id,'opening_text'=>$snapshot['name'].' · '.$snapshot['moves']]);
            }
        }
    }

    public static function setOpening(int $tid,int $revision,int $rid,string $op,string $id,array $config=[]):void
    {
        self::transactional(static function () use ($tid,$revision,$rid,$op,$id,$config) {
            $t=self::lockTournament($tid);
            $plan=OpeningPlan::read($t);
            if ($t->discipline!=='opening' || $t->status==='completed' || $t->archived || ($plan['revision']??0)!==$revision) {
                throw new \DomainException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_PLAN_LOCKED'));
            }
            $rounds=self::rounds($tid);
            if (!$rounds && $op==='configure' && empty($plan['released']) && ($plan || !json_decode($t->opening_plan??'null',true))) {
                $next=json_decode(OpeningPlan::create($config,(int)$t->rounds),true,32,JSON_THROW_ON_ERROR);
                $next['revision']=$revision+1;
                self::update('tournaments',(object)['id'=>$tid,'opening_plan'=>json_encode($next,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE)]);
                return;
            }
            $round=array_column($rounds,null,'id')[$rid]??null;
            if (!$round || !$plan) throw new \DomainException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_PLAN_LOCKED'));
            self::storeOpening($t,$round,OpeningPlan::change($t,$round,$op,$id));
        });
    }

    public static function setComment(int $tid, string $comment, array $plan, int $drawn): void
    {
        self::transactional(static function () use ($tid,$comment,$plan,$drawn) {
            $t = self::lockTournament($tid);
            if ($t->status==='completed') throw new \RuntimeException('Turnier abgeschlossen.');
            $row = ['id'=>$tid,'event_comment'=>OpeningBook::comment($comment)];
            if ($t->discipline==='opening' && !OpeningPlan::read($t)) {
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

    public static function setEventDetails(int $id, string $date, string $time, string $control, ?string $roundDays=null, ?int $expectedEntries=null,
        ?string $period=null, ?array $officials=null, array $ages=[], array $calendar=[]): void
    {
        self::transactional(static function () use ($id, $date, $time, $control, $roundDays, $expectedEntries, $period, $officials, $ages, $calendar): void {
            $t = self::lockTournament($id,null);
            if ($t->status === 'completed') {
                throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_EVENT_LOCKED'));
            }
            if (!preg_match('/\A([1-9]\d{3})-(\d{2})-(\d{2})\z/', $date, $parts)
                || !checkdate((int)$parts[2], (int)$parts[3], (int)$parts[1])) {
                throw new \InvalidArgumentException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_EVENT_BAD_DATE'));
            }
            $row = ['id'=>$id, 'event_date'=>$date, 'modified'=>Factory::getDate()->toSql()]
                + EventDetails::validate($time, $control) + AgeClass::settings($ages);
            $row+=array_intersect_key($calendar,['show_calendar'=>true,'calendar_config'=>true]);
            $row['registration_minutes']=EventDetails::registration($time,$period??($row['event_time']===null?0:($t->registration_minutes??0)));
            if ($officials!==null) $row['officials']=EventDetails::officials($officials);
            if (StrictRules::active($t) && $row['time_control']!==$t->time_control) {
                if ($t->status!=='planned') throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_STRICT_BAD'));
                $row['rule_profile']=StrictRules::profile(['rule_mode'=>'strict','rules_confirm'=>1]+$row+(array)$t);
            }
            if ($roundDays !== null) {
                $row += PlayingDays::validate($date,$roundDays,$t);
                $old=Schedule::read($t);
                $new=Schedule::read((object)$row);
                if ($old!==$new) {
                    Schedule::protect($old,$new,Schedule::states($t));
                    $request=json_decode($roundDays,true);
                    if ($old && (($request['confirmed']??false)!==true || ($request['revision']??null)!==Schedule::revision($t))) {
                        throw new \InvalidArgumentException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_CAL_CONFIRM'));
                    }
                }
            }
            if ($t->status === 'planned' && $expectedEntries !== null) {
                $row['expected_entries'] = PlayingDays::expectation($t, $expectedEntries);
            }
            // Joomla skips nulls by default. Allow the organizer to clear either optional field.
            $record = (object)$row;
            self::db()->updateObject('#__matemate_tournaments', $record, 'id', true);
            if (isset($calendar['documentPost']) && class_exists(EventDocument::class))
                EventDocument::save('tournament',$id,$calendar['documentPost'],
                    Rights::allows(Factory::getApplication()->getIdentity(),'C20',['tournament'=>$id]));
        });
    }

    public static function setRanking(int $id, array $modes, bool $confirmed, int $userId, string $revision, string $template='', string $title=''): void
    {
        self::transactional(static function() use ($id,$modes,$confirmed,$userId,$revision,$template,$title): void {
            $t = self::lockTournament($id);
            self::phaseGuard(empty($t->phase_plan));
            if ($t->status==='completed' || $t->archived || $t->format==='team_ko' || self::isSingleKnockout($t)) {
                throw new \RuntimeException('COM_MATEMATE_RANK_LOCKED');
            }
            if (!hash_equals(hash('sha256',(string)($t->ranking_config??'')),$revision)) {
                throw new \RuntimeException('COM_MATEMATE_RANK_STALE');
            }
            if (StrictRules::active($t) && ($t->status!=='planned'||self::rounds($id))) throw new \RuntimeException('COM_MATEMATE_RANK_LOCKED');
            $active = $info = [];
            foreach ($modes as $key=>$mode) {
                if (!in_array($key,Ranking::available($t),true) || !in_array($mode,['active','info','off'],true)) {
                    throw new \InvalidArgumentException('COM_MATEMATE_RANK_INVALID');
                }
                if ($mode==='active') $active[] = $key;
                if ($mode==='info') $info[] = $key;
            }
            $new = $template!=='' ? RankingTemplates::apply($t,$template) : Ranking::validate($t,$active,$info);
            if (trim($title)!=='') RankingTemplates::save($t,$title,$new,$userId);
            $old = Ranking::config($t);
            if ($old===$new) return;
            if (!$confirmed && ($t->status!=='planned' || self::rounds($id))) {
                throw new \RuntimeException('COM_MATEMATE_RANK_CONFIRM');
            }
            $log = json_decode((string)($t->ranking_config??''),true)['log'] ?? [];
            $log[] = ['user'=>$userId,'time'=>Factory::getDate()->toSql(),'old'=>$old,'new'=>$new];
            self::update('tournaments',(object)['id'=>$id,'ranking_config'=>json_encode($new+['log'=>$log],JSON_THROW_ON_ERROR)]);
        });
    }

    public static function changeSeed(int $id,array $input,int $player,string $manual,int $user): void
    {
        self::transactional(static function() use ($id,$input,$player,$manual,$user) {
            self::applySeed(self::lockTournament($id),$input,$player,$manual,$user);
        });
    }

    private static function applySeed(object $t,array $input,int $player,string $manual,int $user): void
    {
        $id=(int)$t->id;
        if ($t->archived || $t->status==='completed' || !SeedRating::config($t) || !empty($t->phase_plan) || !empty($t->ko_plan)
            || ($t->status!=='planned' || self::rounds($id)) && (!$player || StrictRules::active($t))) {
            throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_SEED_LOCKED'));
        }
        if (!$player) {
            $t->rating_policy=SeedRating::policy($input,StrictRules::active($t));
            self::update('tournaments',(object)['id'=>$id,'rating_policy'=>$t->rating_policy]);
        }
        $people=[];
        foreach (self::tournamentPlayers($id) as $p) {
            $pid=(int)$p->player_id;
            $people[$pid]=$p;
            if ($player && $pid!==$player) continue;
            $data=SeedRating::resolve($t,$p,$player?SeedRating::number($manual):(int)$p->seed_manual);
            $before=array_intersect_key((array)$p,$data);
            if ($before==$data) continue;
            $audit=json_decode($p->seed_audit??'[]',true,512,JSON_THROW_ON_ERROR);
            $audit[]=['by'=>$user,'at'=>Factory::getDate()->toSql(),'before'=>$before,'after'=>$data];
            self::update('tournament_players',(object)($data+['id'=>(int)$p->id,'seed_audit'=>json_encode($audit,JSON_THROW_ON_ERROR)]));
            $p->seed_rating=$data['seed_rating'];
        }
        if ($player && !isset($people[$player])) throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_SEED_INVALID'));
        foreach (self::fixedTeams($id) as $team) {
            if ($player && !in_array($player,[(int)$team->player1_id,(int)$team->player2_id],true)) continue;
            self::update('teams',(object)['id'=>(int)$team->id,
                'team_rating'=>SeedRating::team($people[$team->player1_id],$people[$team->player2_id])]);
        }
    }

    public static function setPrizeConfig(int $id,array $config): void
    {
        self::transactional(static function()use($id,$config):void{
            $t=self::lockTournament($id,null);
            if($t->status==='completed')throw new \RuntimeException('Preise abgeschlossener Turniere sind gesperrt.');
            $config=PrizeEngine::validate($config,(string)AgeClass::year($t));
            self::update('tournaments',(object)['id'=>$id,'prize_config'=>json_encode($config,JSON_THROW_ON_ERROR)]);
        });
    }

    /** Delete only an unfinished event and its own dependent rows, never player profiles. */
    /** Keep editorial content private and recoverable when its source is removed. Called under the deletion lock. */
    public static function archiveCalendarSource(string $kind, int $id): void
    {
        $db = self::db();
        $db->setQuery("UPDATE #__matemate_calendar SET source_key=NULL, revision=revision+1,
            payload=JSON_SET(payload, '$.visibility', 'draft', '$.archived', 1)
            WHERE source_key=".$db->quote($kind.':'.$id))->execute();
    }

    public static function deleteTournament(int $id): void
    {
        self::transactional(static function()use($id):void{
            $t=self::lockTournament($id);$db=self::db();
            if (self::isSingleKnockout($t) && self::consolationChild($id)) throw new \RuntimeException('Das Hauptturnier besitzt ein Trostturnier.');
            if($t->status==='completed')throw new \RuntimeException('Abgeschlossene Turniere können nicht gelöscht werden.');
            $db->setQuery('SELECT COUNT(*) FROM '.$db->quoteName('#__matemate_rating_history').' WHERE tournament_id = '.$id);
            if((int)$db->loadResult()>0)throw new \RuntimeException('Turnier besitzt bereits Wertungshistorie.');
            ModernRatings::cancel($id);
            self::archiveCalendarSource('tournament',$id);
            foreach(['series_events','single_games','matches','individual_byes','byes','teams','rounds','tournament_players'] as $table){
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
            foreach ($ids as $pid) {
                if (isset($seen[$pid])) continue;
                $seen[$pid]=true;
                $p=self::player($pid);
                if (!$p) continue;
                // Unconfigured RC2 events retain the original one-winner allocation until opt-in.
                if (isset($t->ranking_config) || !empty($config['share_ties'])) $p->prize_rank=(int)$row->rank;
                $p->prize_rating=(float)($snapshots[$pid]->$ratingField??0);
                $people[]=$p;
            }
        }
        $rows=PrizeEngine::allocate($config,$people,AgeClass::year($t));
        $label=match($ratingField){'entry_classic_elo'=>'ELO','entry_dwz'=>'DWZ','entry_rapid_elo'=>'Rapid-ELO','entry_blitz_elo'=>'Blitz-ELO','entry_chess960_elo'=>'Chess960-ELO',default=>'Tandem-ELO'};
        foreach($rows as &$row)if(str_starts_with($row['key'],'rating'))$row['label'].=' '.$label;unset($row);
        return json_encode($rows,JSON_THROW_ON_ERROR);
    }

    public static function tournamentPlayers(int $tournamentId, ?object $seedOrder = null): array
    {
        $db = self::db();
        $query = $db->createQuery()
            ->select('tp.*, p.active AS player_active, p.show_directory, p.first_name AS public_first_name, COALESCE(p.public_visibility, '.$db->quote('hidden').') AS public_visibility')
            ->from($db->quoteName('#__matemate_tournament_players', 'tp'))
            ->join('LEFT', $db->quoteName('#__matemate_players', 'p') . ' ON p.id = tp.player_id')
            ->where('tp.tournament_id = ' . (int) $tournamentId)
            ->order(($seedOrder ? 'tp.'.RatingRenderer::seedField($seedOrder).' DESC, ' : '').'tp.snapshot_last ASC, tp.snapshot_first ASC, tp.player_id ASC');
        $players=self::fetchAll($query);
        if ($players && class_exists(AliasBook::class)) AliasBook::hydrate($db,$tournamentId,$players);
        return $players;
    }

    /** Profile, both identities and the entry commit together. Controllers hold UpdateGuard. */
    public static function registerOnsite(object $user,int $tid,array $choice): void
    {
        self::transactional(static function () use ($user,$tid,$choice): void {
            $event=self::lockTournament($tid,null);
            RegistrationDesk::authorize($user,$event);
            $scope=['tournament'=>$tid];
            TaskRights::demand($user,'D02',$scope);
            TaskRights::demand($user,'B03',$scope);
            if ($choice['source']==='internal') {
                $id=(int)$choice['key'];
                $profile=self::fetchOne('SELECT * FROM #__matemate_players WHERE id='.$id.' FOR UPDATE');
                if (!$profile || !$profile->active || !hash_equals(RegistrationDesk::revision($profile),$choice['revision'])) {
                    throw new \DomainException('COM_MATEMATE_REG_REVIEW');
                }
            } else {
                TaskRights::demand($user,'D13',$scope);
                TaskRights::demand($user,'D14',$scope);
                $id=CatalogService::onsite(self::db(),$choice);
            }
            if (self::registerParticipants($tid,[$id],0)!==1) throw new \DomainException('COM_MATEMATE_REG_REGISTERED');
        });
    }

    public static function onsitePlayer(int $tid,string $first,string $last): void
    {
        self::transactional(static function () use ($tid,$first,$last): void {
            $event=self::lockTournament($tid,null);
            if ($event->status!=='planned' || !empty($event->archived)) throw new \RuntimeException('Anmeldung geschlossen.');
            $db=self::db();
            $first=trim(strip_tags($first));
            $last=trim(strip_tags($last));
            $duplicate=self::fetchOne('SELECT id FROM #__matemate_players WHERE first_name='.$db->quote($first)
                .' AND last_name='.$db->quote($last).' FOR UPDATE');
            if ($duplicate) throw new \RuntimeException('Mögliche Dublette. Bitte Spielerverwaltung kontaktieren.');
            $id=self::savePlayerRecord(['first_name'=>$first,'last_name'=>$last,'active'=>1,'membership_status'=>'guest','public_visibility'=>'hidden'],0,'onsite');
            if (self::registerParticipants($tid,[$id],0)!==1) throw new \DomainException('COM_MATEMATE_REG_REVIEW');
        });
    }

    public static function addParticipants(int $tournamentId, array $playerIds, ?int $expectedRounds = null): int
    {
        return self::transactional(static fn()=>self::registerParticipants($tournamentId,$playerIds,$expectedRounds));
    }

    private static function registerParticipants(int $tournamentId,array $playerIds,?int $expectedRounds): int
    {
        // The shared participant pool is the only format-neutral registration path.
        $t = self::lockTournament($tournamentId,null);
        if ($t->format==='team_boards') {
            $s=json_decode($t->rotation_config,true,64,JSON_THROW_ON_ERROR);
            if ($t->archived || $t->status!=='planned' || $s['rounds'] || ($expectedRounds??0)!==0)
                throw new \DomainException('COM_MATEMATE_SAVE_CONFLICT');
            return self::capturePlayers($t,$playerIds,1);
        }
        $pool=self::consolationRoster($t,true);
        if ($pool!==null && array_diff(array_map('intval',$playerIds),$pool)) {
            throw new \RuntimeException('Nur endgültig ausgeschiedene Spieler des Hauptturniers können teilnehmen.');
        }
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
        $added=self::capturePlayers($t,$playerIds,count($rounds)+1);
        if ($added && $rounds) {
            ModernRatings::freeze($t);
            if (self::isDyp($t)) self::freezeRotation($t);
        }
        return $added;
    }

    /** Keep roster history in the same protected entry table as other formats. */
    private static function capturePlayers(object $t,array $playerIds,int $entryRound): int
    {
        $tournamentId=(int)$t->id;
        $added = 0;
        $db = self::db();
        $seeds = ($t->discipline==='960'||($t->discipline==='tandem' && SeedRating::config($t))) ? ModernRatings::states($playerIds) : [];
        foreach (array_unique(array_map('intval', $playerIds)) as $playerId) {
            $p = self::player($playerId);
            if (!$p || !(int) $p->active) continue;
            $query = $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__matemate_tournament_players'))
                ->where('tournament_id = ' . $tournamentId . ' AND player_id = ' . $playerId);
            $db->setQuery($query);
            if ((int) $db->loadResult() > 0) continue;
            self::insert('tournament_players', (object) (SeedRating::capture($t,$p,$seeds[$playerId] ?? []) + [
                'tournament_id' => $tournamentId, 'player_id' => $playerId,
                'snapshot_first' => $p->first_name, 'snapshot_last' => $p->last_name,
                'snapshot_nickname' => $p->nickname, 'tournament_active'=>1, 'entry_round'=>$entryRound,
                'elo_change' => null, 'elo_before' => null, 'elo_after' => null,
            ]));
            $added++;
        }
        if ($added && class_exists(AliasBook::class)) AliasBook::fill($db,$tournamentId);
        return $added;
    }

    /** Participant state is local to the event, never the global player flag. */
    public static function participantWindow(object $t,array $rounds): bool
    {
        if (!empty($t->phase_plan)) return false;
        if ($rounds && !StrictRules::active($t) && empty($t->ko_plan)
            && !BergerSchedule::fixed($t) && !self::isSingleKnockout($t) && $t->format!=='team_ko'
            && !self::isSingleRoundRobin($t) && !self::isRoundRobin($t) && $t->format!=='monster_whist'
            && $t->status==='active' && !$t->archived) return true;
        return (!$rounds||(!self::isSingleKnockout($t)&&$t->format!=='team_ko'))&&empty($t->ko_plan)&&!BergerSchedule::fixed($t)&&$t->status!=='completed'&&!(int)$t->archived&&(self::isRoundRobin($t)||self::isSingleRoundRobin($t)||self::isSingleKnockout($t)||count($rounds)<(int)$t->rounds)&&(!$rounds||end($rounds)->status==='completed');
    }
    private static function assertParticipantWindow(object $t,array $rounds): void
    {
        if(!self::participantWindow($t,$rounds))throw new \RuntimeException('Teilnehmeränderungen sind nur vor oder zwischen noch auszulösenden Runden möglich.');
    }
    public static function withdrawPlayer(int $tid,int $pid,int $drawn,string $revision,string $reason,int $actor): void
    {
        self::transactional(static function()use($tid,$pid,$drawn,$revision,$reason,$actor):void{
            $t=self::lockTournament($tid);
            $rounds=self::rounds($tid);
            self::roundGuard(Withdrawal::supported($t,$rounds) && count($rounds)===$drawn
                && hash_equals(Withdrawal::revision($t),$revision) && mb_strlen($reason)<=500);
            $players=array_column(self::tournamentPlayers($tid),null,'player_id');
            self::roundGuard(isset($players[$pid]));
            $previous=Withdrawal::state($t,$pid);
            $ids=[$pid];
            if(!self::isSingle($t) && !self::isDyp($t)){
                foreach(self::fixedTeams($tid) as $team){
                    $pair=[(int)$team->player1_id,(int)$team->player2_id];
                    if(in_array($pid,$pair,true)) $ids=$pair;
                }
                self::roundGuard(count($ids)===2);
            }
            if($previous) self::roundGuard($previous['from']===$drawn+1 && $previous['out']===$ids);
            $prior=[];
            foreach($ids as $id){
                $prior[$id]=(int)$players[$id]->tournament_active;
                self::update('tournament_players',(object)['id'=>(int)$players[$id]->id,
                    'tournament_active'=>$previous?$previous['prior'][$id]:0]);
            }
            $log=json_decode($t->decisions_json??'[]',true,32,JSON_THROW_ON_ERROR);
            $log[]=['out'=>$ids,'from'=>$drawn+1,'prior'=>$prior,'undo'=>(bool)$previous,
                'actor'=>$actor,'at'=>gmdate('Y-m-d H:i:s'),'reason'=>($previous?'↶ ':'').'#'.implode(', #',$ids).' · R'.($drawn+1).' · '.trim(strip_tags($reason))];
            self::update('tournaments',(object)['id'=>$tid,'decisions_json'=>json_encode($log,JSON_THROW_ON_ERROR)]);
        });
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
                foreach($ids as $target) self::roundGuard(!Withdrawal::state($t,$target));
                foreach(self::tournamentPlayers($tid) as $member)if(in_array((int)$member->player_id,$ids,true))self::update('tournament_players',(object)['id'=>(int)$member->id,'tournament_active'=>(int)$active]);
                if(self::isRoundRobin($t)&&$rounds)self::refreshRoundRobin($tid);return;
            }
            throw new \RuntimeException('Spieler/-in ist nicht für dieses Turnier gemeldet.');
        });
    }

    public static function removeParticipant(int $tid,int $pid): void
    {
        self::transactional(static function()use($tid,$pid):void{
            $t=self::lockTournament($tid,null);
            if ($t->format==='team_boards') {
                $s=json_decode($t->rotation_config,true,64,JSON_THROW_ON_ERROR);
                foreach ($s['teams'] as $team) if (in_array($pid,$team['ids'],true)) throw new \DomainException('COM_MATEMATE_SAVE_CONFLICT');
            }
            self::phaseGuard(empty($t->phase_plan));
            if($t->status!=='planned'||self::rounds($tid))throw new \RuntimeException('Entfernen nur vor der ersten Runde möglich.');
            if(!in_array($pid,array_map('intval',array_column(self::tournamentPlayers($tid),'player_id')),true))throw new \RuntimeException('Person nicht im Turnier.');
            foreach(self::tournamentPlayers($tid) as $p) if((int)$p->player_id===$pid) self::roundGuard(!self::adjustmentList($p));
            foreach(self::fixedTeams($tid) as $team)if(in_array($pid,[(int)$team->player1_id,(int)$team->player2_id],true))self::deleteTeamRecord((int)$team->id);
            $db=self::db();$db->setQuery('DELETE FROM '.$db->quoteName('#__matemate_tournament_players').' WHERE tournament_id = '.$tid .' AND player_id = '.$pid)->execute();
            if (class_exists(AliasBook::class)) AliasBook::fill($db,$tid);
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
            $t=self::lockTournament($tid);
            self::phaseGuard(empty($t->phase_plan));if(StrictRules::active($t)||$t->status!=='active'||(int)$t->archived)throw new \RuntimeException('Punktkorrektur nur im laufenden Turnier möglich.');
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
        return self::fetchAll($db->createQuery()->select('*')->from($db->quoteName('#__matemate_teams'))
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
        $q = $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__matemate_teams'))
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
        $elo = SeedRating::team($snapshotById[$player1],$snapshotById[$player2]);
        $teamId=self::insert('teams', (object) [
            'tournament_id' => $tournamentId, 'round_id' => null,
            'team_name' => mb_substr(trim(strip_tags($teamName)), 0, 120), 'player1_id' => $player1,
            'player2_id' => $player2, 'team_rating' => $elo,
            'signature' => PairingEngine::pairKey($player1, $player2),
        ]);
        if(self::isRoundRobin($t)&&self::rounds($tournamentId))self::refreshRoundRobin($tournamentId);
        if (class_exists(AliasBook::class)) AliasBook::syncTeams($t);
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
        $db->setQuery($db->createQuery()->delete($db->quoteName('#__matemate_teams'))->where('id = ' . $teamId))->execute();
        if (class_exists(AliasBook::class)) AliasBook::syncTeams($t);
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
                    'team_rating' => SeedRating::team($a,$b),
                    'signature' => PairingEngine::pairKey($a->player_id, $b->player_id),
                ]);
                $created++;
            }
            return $created;
        });
    }

    public static function setTeamName(int $teamId, string $teamName): void
    {
        self::transactional(static function () use ($teamId,$teamName): void {
        $team = self::fetchTeam($teamId);
        if (!$team || $team->round_id !== null) {
            throw new \RuntimeException('Dieses Team kann nicht bearbeitet werden.');
        }
        $t = self::lockTournament((int) $team->tournament_id);
        if (!$t || $t->status !== 'planned' || $t->archived) {
            throw new \RuntimeException('Teamnamen können nur vor der ersten Runde geändert werden.');
        }
        self::update('teams', (object) [
            'id' => $teamId,
            'team_name' => mb_substr(trim(strip_tags($teamName)), 0, 120),
        ]);
        if (class_exists(AliasBook::class)) AliasBook::syncTeams($t);
        });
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
                'team_rating' => SeedRating::team($a,$b),
                'signature' => PairingEngine::pairKey($a->player_id, $b->player_id),
            ]);
        }
        return self::fixedTeams($tid);
    }

    public static function rounds(int $tournamentId): array
    {
        $db = self::db();
        return self::fetchAll($db->createQuery()->select('*')->from($db->quoteName('#__matemate_rounds'))
            ->where('tournament_id = ' . (int) $tournamentId)->order('round_no ASC'));
    }

    public static function changeRoundCount(int $tournamentId, int $newCount): void
    {
        self::transactional(static function () use ($tournamentId, $newCount): void {
            $t = self::lockTournament($tournamentId);
            self::phaseGuard(empty($t->phase_plan));
            if ($t->format==='monster_whist' || !TournamentRules::canChangeRoundCount($newCount, count(self::rounds($tournamentId)), $t->status === 'completed', self::isRoundRobin($t)||self::isSingleRoundRobin($t)||self::isSingleKnockout($t)||$t->format==='team_ko')) {
                throw new \RuntimeException('Die Rundenzahl kann nur bei offenen Schweizer oder MonsterDYP-Turnieren geändert werden, zwischen der bereits erzeugten Rundenzahl (mindestens 1) und 30.');
            }
            if ($plan=OpeningPlan::read($t)) OpeningPlan::capacity($plan,$newCount);
            self::update('tournaments', (object)['id'=>$tournamentId,'rounds'=>$newCount,'modified'=>Factory::getDate()->toSql()]);
        });
    }

    /** Shared preflight for both renderers and the transactional draw. */
    public static function startProblem(object $t, int $players, int $teams): ?string
    {
        if (self::isSingle($t)) {
            if (StrictRules::active($t) && ($players<3 || $players>16)) return \Joomla\CMS\Language\Text::_('COM_MATEMATE_STRICT_BAD');
            if ($players < 2) return 'Mindestens zwei Teilnehmer werden benötigt.';
            if(self::isSingleRoundRobin($t)||self::isSingleKnockout($t))return null;
            // A rolling consolation field grows after each completed knockout round.
            if (in_array(self::consolationLink($t)['mode']??'',['rolling','automatic'],true)) return null;
            $max = TournamentRules::maxRematchFreeRounds($players,false);
            return (int)$t->rounds > $max ? 'Zu wenige Spieler für die geplanten Runden (höchstens '.$max.').' : null;
        }
        if ($players < 4) return 'Mindestens vier Teilnehmer werden benötigt. Bitte weitere Spieler hinzufügen.';
        if ($t->format==='rotation_random') return null;
        if ($t->format==='monster_whist') {
            $length=Rotation::whistRounds($players);
            if (!$length) return 'Whist benötigt 4k oder 4k+1 Teilnehmer in einer unterstützten Größe. Alternativ Classic wählen.';
            if (!empty(self::rotationConfig($t)['shortened']) && $t->rounds >= $length) return 'Verkürztes Whist erfordert weniger als '.$length.' Runden.';
            return null;
        }
        if (!self::isDyp($t)) {
            if ($players % 2 !== 0) return 'Für feste Tandemteams ist eine gerade Teilnehmerzahl erforderlich.';
            if ((!self::isRandom($t) || $teams > 0) && $teams * 2 !== $players) return 'Bitte alle Teilnehmer vollständigen Teams zuordnen.';
            $teams = intdiv($players,2);
            if (self::isRoundRobin($t)||$t->format==='team_ko') return null;
        }
        $upperBound = TournamentRules::maxRematchFreeRounds(self::isDyp($t) ? $players : $teams,self::isDyp($t));
        return (int)$t->rounds > $upperBound
            ? 'Mit '.$players.' Teilnehmern sind höchstens '.$upperBound.' Runden ohne Wiederholung möglich. Bitte die Rundenzahl reduzieren oder weitere Spieler hinzufügen.' : null;
    }

    public static function setStartNumbers(int $tid,array $numbers,string $mode): void
    {
        self::transactional(static function () use ($tid,$numbers,$mode): void {
            $t=self::lockTournament($tid);
            if (StrictRules::active($t) || $t->status!=='planned' || self::rounds($tid) || !(self::isSingleRoundRobin($t)||self::isRoundRobin($t)||$t->format==='monster_whist')) {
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
        if ($t->format==='monster_whist') return array_map('intval',array_column($players,'player_id'));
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
        $scores=self::isSingle($t)
            ? self::singleScores(SingleEngine::standings(self::tournamentPlayers($tid),[],[]))
            : array_column(self::teamStandings($tid),'points','team_id');
        $schedule=BergerSchedule::rounds($order,in_array($t->format,[self::FORMAT_SINGLE_RR_DOUBLE,self::FORMAT_RR_FIXED_DOUBLE],true));
        $created=Factory::getDate()->toSql();
        $first=0;
        foreach ($schedule as $index=>$pairs) {
            $rid=self::insert('rounds',(object)['tournament_id'=>$tid,'round_no'=>$index+1,'draw_scores'=>json_encode($scores,JSON_THROW_ON_ERROR),'status'=>'open','created'=>$created]);
            if (!$first) $first=$rid;
            $board=0;
            foreach ($pairs as [$white,$black]) {
                if (!$white || !$black) {
                    if (!self::isSingle($t) && isset($t->rotation_config)) {
                        self::insert('byes',(object)['tournament_id'=>$tid,'round_id'=>$rid,'team_id'=>$white?:$black]);
                    }
                    continue;
                }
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

    public static function nextRound(int $tournamentId, bool $publicOnly = false, ?int $expectedRounds = null,string $mode = 'swiss',array $manual = [],int $manualBye = 0, bool $confirmSchedule = true, bool $draft = false): int
    {
        return self::transactional(static function () use ($tournamentId,$publicOnly,$expectedRounds,$mode,$manual,$manualBye,$confirmSchedule,$draft) {
            $t=self::lockTournament($tournamentId);
            $last=self::isSingle($t)?null:(int)self::db()->setQuery(
                'SELECT MAX(id) FROM #__matemate_matches WHERE tournament_id='.$tournamentId
            )->loadResult();
            $before=count(self::rounds($tournamentId));
            self::roundGuard(count(self::visibleRounds($tournamentId))===$before);
            if ($draft) self::roundGuard(!self::isSingleKnockout($t) && $t->format!=='team_ko');
            // Blank plans from templates or a format change get the same preflight as creation.
            // Historical rounds and manual RC5 entries always retain their original format.
            if (!$before && $t->discipline==='opening' && in_array($t->opening_plan??null,[null,'','[]','{}'],true)) {
                $t->opening_plan=OpeningPlan::create([],(int)$t->rounds);
                self::update('tournaments',(object)['id'=>$tournamentId,'opening_plan'=>$t->opening_plan]);
            }
            $id=self::buildNextRound($tournamentId,$publicOnly,$expectedRounds,$mode,$manual,$manualBye,$confirmSchedule);
            $newRounds=array_slice(self::rounds($tournamentId),$before);
            foreach ($newRounds as $round) {
                $round->phase=$draft?'draft':'published';
                self::update('rounds',(object)['id'=>$round->id,'phase'=>$round->phase]);
                if (OpeningPlan::read($t)) {
                    self::storeOpening($t,$round,OpeningPlan::draw($t,(int)$round->round_no,!$draft));
                }
            }
            if (($t->discipline??'')==='960') {
                self::release960($t,Chess960::prepare($t,array_column($newRounds,'round_no')));
            }
            if ($last!==null) MatchForecast::capture($tournamentId,$last);
            return $id;
        });
    }

    private static function buildNextRound(int $tournamentId, bool $publicOnly, ?int $expectedRounds,string $mode,array $manual,int $manualBye,bool $confirmSchedule): int
    {
        $t = self::lockTournament($tournamentId);
        self::phaseGuard(empty($t->phase_plan));
        if ($publicOnly && (!(int) $t->published || (int) $t->archived)) throw new \RuntimeException('Nur veröffentlichte, nicht archivierte Turniere können im Frontend ausgelost werden.');
        if ($t->status === 'completed') throw new \RuntimeException('Das Turnier ist bereits abgeschlossen.');
        $rounds = self::rounds($tournamentId);
        if ($expectedRounds !== null && $expectedRounds !== count($rounds)) throw new \RuntimeException('Die Rundenzahl hat sich geändert. Bitte aktualisieren Sie die Seite.');
        if (!$rounds && !$confirmSchedule && PlayingDays::incomplete($t)) {
            throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_DAYS_CONFIRM'));
        }
        if ((self::consolationLink($t)['mode']??'')==='automatic') {
            $new=array_diff(self::consolationRoster($t,true),array_column(self::tournamentPlayers($tournamentId),'player_id'));
            if ($new) self::registerParticipants($tournamentId,$new,count($rounds));
        }
        if (StrictRules::active($t)) {
            StrictRules::verify($t);
            if ($mode!=='swiss'||$manual||$manualBye||!empty($t->rr_start_order)||$rounds) {
                throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_STRICT_BAD'));
            }
        }
        if (!$rounds) ModernRatings::freeze($t);
        if (BergerSchedule::fixed($t)) throw new \RuntimeException('Alle Runden sind bereits ausgelost.');
        if (!$rounds && (self::isSingleRoundRobin($t)||self::isRoundRobin($t))) {
            if ($mode!=='swiss'||$manual||$manualBye) throw new \InvalidArgumentException('Ungültiger Rundenturniermodus.');
            return self::drawBergerSchedule($t);
        }
        if ($t->format==='team_ko') {
            if (!$rounds && self::isRandom($t)) self::ensureTeams($t);
            return self::teamDraw($t,$rounds,$mode,$manual);
        }
        if (self::isSingle($t)) return self::buildSingleRound($t,$rounds,$mode,$manual,$manualBye);
        if($mode!=='swiss'||$manual||$manualBye)throw new \RuntimeException('Diese Paarungsoption ist nur für Einzelturniere verfügbar.');
        if ($rounds) {
            $last = end($rounds);
            $db = self::db();
            $q = $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__matemate_matches'))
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
        if (self::isDyp($t)) return self::drawRotation($t,$rounds);
        self::ensureTeams($t);
        $teams=self::activeTeams($tournamentId);
        if (count($teams) * 2 !== count(self::activeParticipants($tournamentId))) {
            throw new \RuntimeException('Bitte ordnen Sie alle Teilnehmer genau einem festen Team zu.');
        }
        if (count($teams) < 2) {
            throw new \RuntimeException('Ein Tandemturnier benötigt mindestens zwei vollständige Teams.');
        }
        $points=array_column(self::teamStandings($tournamentId),'points','team_id');
        if (self::isRoundRobin($t)) {
            $pairs = self::remainingRoundRobin($tournamentId)[0]??[];
        } else {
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
            $pairs=DrawScores::swiss($pairs,$points,array_column($teams,'team_rating','id'));
        }

        $roundId = self::insert('rounds', (object) [
            'draw_scores'=>json_encode($points,JSON_THROW_ON_ERROR),
            'tournament_id' => $tournamentId, 'round_no' => $roundNo,
            'status' => 'open', 'created' => Factory::getDate()->toSql(),
        ]);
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
        return self::fetchAll($db->createQuery()->select('g.*, r.round_no')
            ->from($db->quoteName('#__matemate_single_games','g'))
            ->join('INNER',$db->quoteName('#__matemate_rounds','r').' ON r.id=g.round_id AND r.tournament_id=g.tournament_id')
            ->where('g.tournament_id = '.$tournamentId)->order('r.round_no ASC, g.board_no ASC'));
    }

    /** The first successfully committed automatic draw selects the tournament's method.
     * Manual draws never select or change it. Legacy rounds did not record a method. */
    private static function singleStandings(object $t,array $participants,array $games,array $byes): array
    {
        if(self::isSingleDoubleSwiss($t))$byes=array_map(static fn($n)=>2*$n,$byes);
        if (self::isSingleKnockout($t)) {
            $participants=array_filter($participants,static fn($p)=>(int)$p->tournament_active===1);
        }
        $rows=SingleEngine::standings($participants,$games,$byes);
        if(!self::isSingleKnockout($t))return $rows;
        $plan=json_decode($t->ko_plan??'{}',true,512,JSON_THROW_ON_ERROR);
        $q=json_decode($t->ko_rules??'{}',true)['qual']??[];
        if ($q && !$plan) return Ranking::sort($rows,$q['criteria'],$games);
        $tail=[];
        if ($q) {
            $games=Qualification::bracket($games,$plan['offset']);
            $rows=array_values(array_filter($rows,static function($row) use($plan,&$tail) {
                $id=(int)$row->player->player_id;
                if (!isset($plan['tail'][$id])) return true;
                $row->rank=$plan['tail'][$id];
                $tail[]=$row;
                return false;
            }));
            usort($tail,static fn($a,$b)=>$a->rank<=>$b->rank);
        }
        if (!empty($plan['double'])) return array_merge(Knockout::rank($rows,DoubleElimination::state($plan,$games)['out'],[],$plan),$tail);
        $lost=[];
        $byRound=[];
        foreach ($games as $g) $byRound[(int)$g->round_no][]=$g;
        $legs=self::koLegs($t);
        foreach ($byRound as $number=>$boards) {
            foreach (SingleEngine::knockoutGroups($boards) as $group) {
                if ((KnockoutDuel::meta($group[0])['place']??1)!==1) continue;
                $winner=KnockoutDuel::state($group,$legs)['winner'];
                if (!$winner) continue;
                $a=(int)$group[0]->white_id;
                $b=(int)$group[0]->black_id;
                $lost[$winner===$a?$b:$a]=$number;
            }
        }
        $extra=empty($plan['placements'])?[]:KnockoutDuel::places($plan,$games,count($byRound)+1);
        return array_merge(Knockout::rank($rows,$lost,$extra,$plan),$tail);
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
        $plan=json_decode($t->ko_plan??'{}',true,512,JSON_THROW_ON_ERROR);
        if (!$plan) return $active;
        if (!empty($plan['double'])) {
            $state=DoubleElimination::state($plan,Qualification::bracket(self::singleGames((int)$t->id),$plan['offset']??0));
            return array_values(array_filter($active,static fn($p)=>!isset($state['out'][(int)$p->player_id]) && !isset($plan['tail'][(int)$p->player_id])));
        }
        $ids=self::koRoundWinners($t,(int)$last->id,$games);$next=count($rounds)+1;
        return array_values(array_filter($active,static fn($p)=>in_array((int)$p->player_id,$ids,true)||(int)$p->entry_round===$next));
    }

    public static function singleCanDraw(object $t): bool
    {
        if (!empty($t->phase_plan)) return !self::phaseState($t)['complete'];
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

    public static function playoffResult(int $id,string $revision,string $result): void
    {
        self::transactional(static function() use($id,$revision,$result) {
            $t=self::lockTournament($id);
            $rules=json_decode($t->ko_rules??'{}',true,32,JSON_THROW_ON_ERROR);
            $q=$rules['qual']??[];
            $rounds=self::rounds($id);
            if (!str_starts_with($q['tie']??'','play_') || !$rounds || end($rounds)->status!=='completed'
                || $t->archived || $t->status!=='active' || !empty($t->ko_plan)) throw new \RuntimeException('Kein offener Stichkampf.');
            $rows=self::standings($id);
            if (count($rounds)!==Qualification::rounds($q,count($rows))) throw new \RuntimeException('Qualifikation läuft.');
            $state=Qualification::playoff($rows,$q);
            if (!isset($state['pair']) || !hash_equals(hash('sha256',json_encode([$q,$state])),$revision)
                || !in_array($result,$state['lot']?['lot']:($t->format==='team_ko'?['a','b']:['a','b','draw']),true)) {
                throw new \RuntimeException('Stichkampfergebnis prüfen.');
            }
            if ($result==='lot') $result=random_int(0,1)?'a':'b';
            $rules['qual']['results'][]=[...$state['pair'],$result,$state['lot']];
            self::update('tournaments',(object)['id'=>$id,'ko_rules'=>json_encode($rules,JSON_THROW_ON_ERROR)]);
        });
    }

    private static function singleScores(array $rows): array
    {
        $scores=[];
        foreach ($rows as $row) {
            $scores[(int)$row->player->player_id]=$row->points;
        }
        return $scores;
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
        // Snapshot everyone registered, including paused players available for a later correction.
        $rows=SingleEngine::standings($participants,$games,self::isSingleDoubleSwiss($t)
            ? array_map(static fn($n)=>2*$n,$byes) : $byes);
        $scores=self::singleScores($rows);
        $swiss=false;
        $plan=null;
        $rules=json_decode($t->ko_rules??'{}',true,32,JSON_THROW_ON_ERROR);
        $q=$rules['qual']??[];
        $offset=Qualification::rounds($q,count($active));
        $local=$n-$offset;
        if ($q && ($q['count']>count($active) || $offset>=count($active)+count($active)%2
            || $offset+Qualification::depth($q['count'],$rules)>255)) throw new \RuntimeException('Teilnehmerzahl und Qualifikationsrunden prüfen.');
        if ($local<=0) {
            if ($mode!=='swiss'||$manual||$manualBye) throw new \RuntimeException('Automatische Qualifikationsauslosung erforderlich.');
            if ($q['mode']==='rr') {
                $draw=['pairs'=>SingleEngine::remainingRoundRobin(array_column($active,'player_id'),$games,false)[0]];
            } else {
                $swiss=true;
                $rows=SingleEngine::standings($active,$games,$byes);
                $field=RatingRenderer::seedField($t);
                foreach ($rows as $row) $row->player->entry_dwz=(int)$row->player->$field;
                $draw=SingleEngine::draw($rows,$games,$byes,$n,'swiss');
            }
        } elseif (self::isSingleKnockout($t)) {
            if ($local>1) $plan=json_decode($t->ko_plan,true,512,JSON_THROW_ON_ERROR);
            elseif ($q) {
                $plan=Qualification::qualify(self::standings($tid),$q,$manual);
                $plan['offset']=$offset;
            } else $plan=Knockout::plan($active,RatingRenderer::seedField($t),$mode,$manual,$manualBye);
            $games=Qualification::bracket($games,$offset);
            $plan['placements']=$rules['placements']??'0';
            $plan['cohort']=$rules['cohort']??'shared';
            $plan['double']=$rules['double']??'';
            if ($plan['double']) {
                $draw=DoubleElimination::state($plan,$games);
                $depth=DoubleElimination::length(count($plan['seeds']),$plan['double']);
                if (!$draw['pairs']) throw new \RuntimeException('Turnierbaum bereits vollständig.');
            } else {
                $frames=Knockout::frames($plan,$games,self::koLegs($t));
                $depth=count($frames);
                if (!isset($frames[$local-1])) throw new \RuntimeException('Turnierbaum bereits vollständig.');
                $draw=Knockout::draw($frames[$local-1]['slots']);
            }
            if ($local>1 && ($mode==='manual' || $manual || $manualBye)) {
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
            $swiss=$mode==='swiss';
            $seedField = RatingRenderer::seedField($t);
            foreach ($rows as $r) {
                // SingleEngine consumes entry_dwz on transient draw rows only.
                $r->player->entry_dwz = (int)($r->player->$seedField ?? 0);
            }
            $draw=SingleEngine::draw($rows,$games,$byes,$n,$mode,$manual,$manualBye);
        }
        if ($swiss) {
            $draw['pairs']=DrawScores::swiss($draw['pairs'],$scores,array_column($participants,'entry_dwz','player_id'));
        }
        if(self::isSingleDoubleSwiss($t)){
            $double=[];foreach($draw['pairs'] as $pair){$double[]=$pair;$double[]=array_reverse($pair);}$draw['pairs']=$double;
        }
        $opening=$t->discipline==='opening' && !OpeningPlan::read($t) ? OpeningBook::draw($t,$rounds) : null;
        $rid=self::insert('rounds',(object)['opening_text'=>$opening,'draw_scores'=>json_encode($scores,JSON_THROW_ON_ERROR),'tournament_id'=>$tid,'round_no'=>$n,'status'=>'open','created'=>Factory::getDate()->toSql()]);
        if ($plan) {
            $draws=[1=>$draw['pairs']];
            foreach (KnockoutDuel::places($plan,$games,$local) as $place=>$ids) {
                if (count($ids)>1) $draws[$place]=Knockout::draw(Knockout::slots($ids))['pairs'];
            }
            $balance=[];
            foreach ($games as $g) if (in_array($g->result,['white','black','draw'],true)) {
                $balance[$g->white_id]=($balance[$g->white_id]??0)+1;
                $balance[$g->black_id]=($balance[$g->black_id]??0)-1;
            }
            $board=0;
            foreach ($draws as $place=>$pairs) {
                $config=KnockoutDuel::forRound($rules,$local,$depth,$place,count($plan['seeds']),$draw['kind']??'');
                if ($config['main']['time']==='') $config['main']['time']=$t->time_control??'';
                foreach ($pairs as [$w,$b]) {
                    if ($config['main']['games']%2 && ($place>1 || !$manual) && ($balance[$w]??0)>($balance[$b]??0)) [$w,$b]=[$b,$w];
                    self::insertDuelGames($tid,$rid,$board,KnockoutDuel::start($w,$b,$place,$config));
                }
            }
        } else foreach ($draw['pairs'] as $i=>[$white,$black]) {
            self::insert('single_games',(object)['tournament_id'=>$tid,'round_id'=>$rid,'board_no'=>$i+1,'white_id'=>$white,'black_id'=>$black]);
        }
        foreach ($draw['byes']??array_filter([$draw['bye']??0]) as $bye) {
            self::insert('individual_byes',(object)['tournament_id'=>$tid,'round_id'=>$rid,'player_id'=>$bye]);
        }
        if ($plan && !$draw['pairs']) self::update('rounds',(object)['id'=>$rid,'status'=>'completed']);
        $update=(object)['id'=>$tid,'status'=>'active','modified'=>Factory::getDate()->toSql()];
        if(self::isSingleRoundRobin($t))$update->rounds=$n+count($remaining)-1;
        if ($plan) {
            $update->rounds=$depth+$offset;
            if ($local===1) $update->ko_plan=json_encode($plan,JSON_THROW_ON_ERROR);
        } elseif ($q) $update->rounds=$offset+Qualification::depth($q['count'],$rules);
        if(!self::isSingleRoundRobin($t) && $mode!=='manual' && (string)($t->automatic_pairing??'')==='') $update->automatic_pairing=$mode;
        self::update('tournaments',$update);
        return $rid;
    }

    public static function pairingRevision(array $games,int $bye): string
    {return hash('sha256',json_encode([array_map(static fn($g)=>[(int)$g->id,(int)$g->white_id,(int)$g->black_id,(string)$g->result],$games),$bye]));}
    public static function correctSinglePairings(int $tid,int $rid,array $pairs,int $bye,string $revision): void
    {
        self::transactional(static function()use($tid,$rid,$pairs,$bye,$revision):void{
            $t=self::lockTournament($tid);if(!empty($t->phase_plan)||BergerSchedule::fixed($t)||!self::isSingle($t)||$t->status==='completed'||(int)$t->archived)throw new \RuntimeException('Paarungskorrektur gesperrt.');
            $round=array_column(self::rounds($tid),null,'id')[$rid]??null;
            self::roundGuard($round && !StrictRules::active($t) && ($round->phase??'')!=='confirmed');
            $games=array_values(array_filter(self::singleGames($tid),static fn($g)=>(int)$g->round_id===$rid));
            if (self::isSingleKnockout($t) && empty($games[0]->ko_meta)) throw new \RuntimeException('Qualifikationspaarungen sind festgelegt.');
            $oldByes=self::individualByes($rid);$oldBye=(int)($oldByes[0]->player_id??0);
            if(!$games||!hash_equals(self::pairingRevision($games,$oldBye),$revision)||(!$oldBye!==!$bye))throw new \RuntimeException('Rundenstand geändert oder ungültig.');
            $double=self::isSingleDoubleSwiss($t);$ko=self::isSingleKnockout($t);$allGames=$games;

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
                foreach (SingleEngine::knockoutGroups($allGames) as $group) {
                    $first=$group[0];
                    if ((int)array_values($pairs[(int)$first->id])[0]!== (int)$first->white_id
                        && array_filter($group,static fn($g)=>$g->result!==null)) {
                        throw new \RuntimeException('Farbtausch nach dem ersten Ergebnis im Duell gesperrt.');
                    }
                }
                $expanded=[];foreach(SingleEngine::knockoutGroups($allGames) as $group){$first=$group[0];$pair=array_values($pairs[(int)$first->id]);foreach($group as $g)$expanded[(int)$g->id]=(int)$g->white_id===(int)$first->white_id?$pair:array_reverse($pair);}$pairs=$expanded;$games=$allGames;
            }
            if($double){
                $expanded=[];foreach($allGames as $i=>$g){$first=$allGames[$i-$i%2];$pair=array_values($pairs[(int)$first->id]);$expanded[(int)$g->id]=$i%2?array_reverse($pair):$pair;}$pairs=$expanded;$games=$allGames;
            }
            foreach ($games as $g) {
                [$white,$black]=array_map('intval',array_values($pairs[(int)$g->id]));
                if ($ko) {
                    if ($white===(int)$g->white_id) continue;
                    // Invalidate all open result forms for the old colour assignment.
                    self::removePendingGame((int)$g->id);
                    $board=(int)$g->board_no-1;
                    self::insertDuelGames($tid,$rid,$board,[[$white,$black,KnockoutDuel::meta($g)]]);
                } else self::update('single_games',(object)['id'=>(int)$g->id,'white_id'=>$white,'black_id'=>$black]);
            }
            if($oldBye&&$oldBye!==$bye)self::update('individual_byes',(object)['id'=>(int)$oldByes[0]->id,'player_id'=>$bye]);

        });
    }

    private static function insertDuelGames(int $tid,int $rid,int &$board,array $batch): void
    {
        foreach ($batch as [$w,$b,$meta]) {
            self::insert('single_games',(object)['tournament_id'=>$tid,'round_id'=>$rid,'board_no'=>++$board,
                'white_id'=>$w,'black_id'=>$b,'ko_meta'=>json_encode($meta,JSON_THROW_ON_ERROR)]);
        }
    }

    private static function removePendingGame(int $id): void
    {
        $db=self::db();
        $db->setQuery('DELETE FROM '.$db->quoteName('#__matemate_single_games').' WHERE id = '.$id.' AND result IS NULL')->execute();
    }

    private static function duelGroup(int $tid,object $game): array
    {
        $key=PairingEngine::pairKey((int)$game->white_id,(int)$game->black_id);
        return array_values(array_filter(self::singleGames($tid),static fn($g)=>
            (int)$g->round_id===(int)$game->round_id && PairingEngine::pairKey((int)$g->white_id,(int)$g->black_id)===$key));
    }

    /** Called under tournament lock. Never reassign a played result, even after confirmation. */
    private static function refreshKnockoutRound(object $t,object $game,array $options): void
    {
        $tid=(int)$t->id;
        $rid=(int)$game->round_id;
        $rn=(int)$game->round_no;
        $all=self::singleGames($tid);
        $games=array_values(array_filter($all,static fn($g)=>(int)$g->round_id===$rid));
        $rules=json_decode($t->ko_rules,true,32,JSON_THROW_ON_ERROR);
        $plan=json_decode($t->ko_plan,true,32,JSON_THROW_ON_ERROR);
        $board=max(array_column($games,'board_no'));
        $open=false;
        $future=array_filter($all,static fn($g)=>(int)$g->round_no>$rn);
        $phases=array_column(self::rounds($tid),'phase','id');
        foreach (SingleEngine::knockoutGroups($games) as $group) {
            $state=KnockoutDuel::state($group);
            if (!$state['winner']) $open=true;
            if (!in_array((int)$game->id,array_map('intval',array_column($group,'id')),true)) continue;
            $place=KnockoutDuel::meta($group[0])['place'];
            $kind=!empty($plan['double'])?DoubleElimination::state($plan,Qualification::bracket(array_filter($all,static fn($g)=>$g->round_no<$rn),$plan['offset']??0))['kind']:'';
            $config=KnockoutDuel::forRound($rules,$rn-($plan['offset']??0),(int)$t->rounds-($plan['offset']??0),$place,count($plan['seeds']),$kind);
            $config['main']['time']=KnockoutDuel::meta($group[0])['time'];
            $winner=$state['winner'];
            $old=max(array_map('intval',array_column($group,'ko_winner')));
            if ($old && $old!==$winner && ($child=self::consolationChild($tid))
                && array_intersect([(int)$game->white_id,(int)$game->black_id],array_column(self::tournamentPlayers((int)$child->id),'player_id'))) {
                throw new \RuntimeException('Siegerwechsel wegen Teilnahme am Trostturnier gesperrt.');
            }
            if ($future && $old!==$winner) {
                if (!$winner || !$old || $plan['reseed'] || $place!==1 || max(array_column($future,'round_no'))>$rn+1) {
                    throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_KO_STRUCTURE'));
                }
                $affected=[];
                foreach ($future as $g) {
                    if (!array_intersect([$old,$winner],[(int)$g->white_id,(int)$g->black_id])) continue;
                    if ($g->result!==null || ($phases[$g->round_id]??'')==='confirmed') {
                        throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_KO_PROTECTED').' #'.(int)$g->board_no);
                    }
                    $affected[]=$g;
                }
                $swap=[$old=>$winner,$winner=>$old];
                if (!empty($plan['double'])) {
                    // Replay both lanes before touching boards. A reset or a bye may disappear.
                    $through=array_filter($all,static fn($g)=>(int)$g->round_no<=$rn);
                    $next=DoubleElimination::state($plan,Qualification::bracket($through,$plan['offset']??0));
                    $actual=[];
                    foreach (SingleEngine::knockoutGroups($future) as $duel) {
                        $leg=$duel[0];
                        $actual[]=PairingEngine::pairKey($swap[$leg->white_id]??(int)$leg->white_id,$swap[$leg->black_id]??(int)$leg->black_id);
                    }
                    $expected=array_map(static fn($pair)=>PairingEngine::pairKey(...$pair),$next['pairs']);
                    $byes=array_map('intval',array_column(self::individualByes((int)reset($future)->round_id),'player_id'));
                    if (!$affected || $expected!==$actual || ($next['byes']??[])!==$byes) {
                        throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_KO_STRUCTURE'));
                    }
                }
                if (!in_array($options['confirm']??null,[1,'1',true],true)) {
                    throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_KO_REVIEW').' #'.implode(', ',array_column($affected,'board_no')));
                }
                foreach ($affected as $g) {
                    self::removePendingGame((int)$g->id);
                    $number=(int)$g->board_no-1;
                    self::insertDuelGames($tid,(int)$g->round_id,$number,[[$swap[$g->white_id]??(int)$g->white_id,
                        $swap[$g->black_id]??(int)$g->black_id,KnockoutDuel::meta($g)]]);
                }
            }
            foreach ($state['obsolete'] as $id) self::removePendingGame($id);
            foreach ($group as $g) {
                $cached=(int)$g->id===$state['deciding']?$winner:0;
                if ((int)$g->ko_winner!==$cached) self::update('single_games',(object)['id'=>(int)$g->id,'ko_winner'=>$cached]);
            }
            self::insertDuelGames($tid,$rid,$board,KnockoutDuel::next($group,$config,$state));
        }
        self::update('rounds',(object)['id'=>$rid,'status'=>$open?'open':'completed']);
    }

    public static function setSingleResult(int $tid,int $gameId,string $result,string $expected,int $userId,bool $admin=false,bool $historical=false,array $options=[]): void
    {
        if ($result!=='assign' && !isset(SingleEngine::RESULTS[$result])) throw new \RuntimeException('Ungültiges Partieergebnis.');
        self::transactional(static function () use ($tid,$gameId,$result,$expected,$userId,$admin,$historical,$options): void {
            $t=self::lockTournament($tid);
            if (!self::isSingle($t) || $t->status==='completed' || (!$admin && (!(int)$t->published || (int)$t->archived))) throw new \RuntimeException('Ergebnisänderung nicht erlaubt.');
            $game=null;
            foreach (self::singleGames($tid) as $g) if ((int)$g->id===$gameId) {$game=$g;break;}
            // A replay of an applied correction must not invalidate new result forms.
            if ($game && $historical && $expected!=='' && !empty($game->ko_meta)
                && $game->result===$result && !isset($options['decision'])) return;
            if ($game && !empty($t->phase_plan)) {
                if ((string)$game->result===$result) return;
                self::phaseCorrection($t,$game,$result,$expected,$userId,$historical,$options);
            }
            if (!$game || (string)$game->result!==$expected || ($historical && $expected==='')) throw new \RuntimeException('Partie oder Ergebnisstand ungültig. Bitte neu laden.',409);
            self::resultStarted($tid,(int)$game->round_id,$t);
            if (empty($t->phase_plan) && !$historical && (int)$game->round_no!==BergerSchedule::reportRound($t,self::rounds($tid))) throw new \RuntimeException('Ältere Ergebnisse sind gesperrt.');
            $ko=self::isSingleKnockout($t) && !empty($game->ko_meta);
            if (!$ko && self::isSingleKnockout($t) && (!empty($t->ko_plan)
                || !empty(json_decode($t->ko_rules??'{}',true)['qual']['results']) || (int)$game->round_no!==count(self::rounds($tid)))) {
                throw new \RuntimeException('Qualifikation nach Folgeauslosung gesperrt.');
            }
            if (isset($options['decision'])) {
                // Only the correction route can decide a configured, completed tie.
                $side=$options['decision'];
                if (!$ko || !$historical || $result!==$expected || !in_array($side,['white','black'],true)) {
                    throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_DUEL_DECISION'));
                }
                $group=self::duelGroup($tid,$game);
                $meta=KnockoutDuel::meta($game);
                if (KnockoutDuel::state($group)['manual']!==$gameId) {
                    throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_DUEL_DECISION'));
                }
                if (($meta['decision']??'')===$side) return;
                if (($meta['decision']??'')!==($options['previous']??'')) {
                    throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_KO_REVIEW'));
                }
                $meta['decision']=$side;
                $meta['decisionBy']=$userId;
                $meta['decisionAt']=Factory::getDate()->toSql();
                self::update('single_games',(object)['id'=>$gameId,'ko_meta'=>json_encode($meta,JSON_THROW_ON_ERROR)]);
                self::refreshKnockoutRound($t,$game,$options);
                return;
            }
            if ($result==='assign') {
                if (!$ko || $expected!=='') throw new \RuntimeException('Farbwahl gesperrt.');
                [$w,$b,$meta]=KnockoutDuel::assign($game,$options);
                self::update('single_games',(object)['id'=>$gameId,'white_id'=>$w,'black_id'=>$b,'ko_meta'=>json_encode($meta,JSON_THROW_ON_ERROR)]);
                return;
            }
            if ($ko && (KnockoutDuel::pending(KnockoutDuel::meta($game)) || $result==='double_forfeit')) {
                throw new \RuntimeException('Farbwahl abschließen und gültiges K.-o.-Ergebnis wählen.');
            }
            if ($ko && $expected!=='' && $result!==$expected) {
                foreach (self::duelGroup($tid,$game) as $leg) {
                    $meta=KnockoutDuel::meta($leg);
                    if (empty($meta['decision'])) continue;
                    unset($meta['decision'],$meta['decisionBy'],$meta['decisionAt']);
                    self::update('single_games',(object)['id'=>(int)$leg->id,'ko_meta'=>json_encode($meta,JSON_THROW_ON_ERROR)]);
                }
            }
            $record=['id'=>$gameId,'result'=>$result,'reported_by'=>$userId,'reported_at'=>Factory::getDate()->toSql()];
            if (StrictRules::active($t)) {
                StrictRules::verify($t);
                $reason=trim(strip_tags((string)($options['reason']??'')));
                if (($expected!=='' && (!$historical || $reason==='')) || mb_strlen($reason)>500 || $result===$expected) {
                    throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_STRICT_REASON'));
                }
                $withdrawn=[];
                foreach (['white','black'] as $side) {
                    if (empty($options['withdraw_'.$side])) continue;
                    if (!in_array($result,['double_forfeit',$side==='white'?'black_forfeit':'white_forfeit'],true) || $reason==='') {
                        throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_STRICT_REASON'));
                    }
                    $withdrawn[]=(int)$game->{$side.'_id'};
                }
                $audit=json_decode($game->result_audit??'[]',true,32,JSON_THROW_ON_ERROR);
                $audit[]=['before'=>$expected,'after'=>$result,'reason'=>$reason,'withdrawn'=>$withdrawn,'user'=>$userId,'at'=>$record['reported_at']];
                $record['result_audit']=json_encode($audit,JSON_THROW_ON_ERROR);
                $schedule=self::singleGames($tid);
                foreach ($schedule as $entry) {
                    if ((int)$entry->id!==$gameId) continue;
                    $entry->result=$result;
                    $entry->result_audit=$record['result_audit'];
                }
                StrictRules::validateWithdrawals($schedule);
            }
            self::update('single_games',(object)$record);
            if($ko){self::refreshKnockoutRound($t,$game,$options);return;}
            $open=false;
            foreach (self::singleGames($tid) as $g) if ((int)$g->round_id===(int)$game->round_id && $g->result===null) {$open=true;break;}
            if (!$open) {
                self::update('rounds',(object)['id'=>(int)$game->round_id,'status'=>'completed']);
                if (!$historical && BergerSchedule::fixed($t)) self::release960($t);
            }
        });
    }

    public static function individualByes(int $roundId): array
    {
        $db=self::db();
        return self::fetchAll($db->createQuery()->select('b.id, b.player_id, tp.snapshot_first, tp.snapshot_last, tp.snapshot_nickname')
            ->from($db->quoteName('#__matemate_individual_byes','b'))
            ->join('INNER',$db->quoteName('#__matemate_tournament_players','tp').' ON tp.tournament_id=b.tournament_id AND tp.player_id=b.player_id')
            ->where('b.round_id = '.(int)$roundId)->order('b.player_id ASC'));
    }

    private static function individualByeCounts(int $tournamentId): array
    {
        $db=self::db();
        $rows=self::fetchAll($db->createQuery()->select('player_id, COUNT(*) AS cnt')->from($db->quoteName('#__matemate_individual_byes'))->where("round_id NOT IN (SELECT id FROM #__matemate_rounds WHERE phase='draft')")
            ->where('tournament_id = '.(int)$tournamentId)->group('player_id'));
        $out=[]; foreach($rows as $r) $out[(int)$r->player_id]=(int)$r->cnt;
        return $out;
    }

    public static function byes(int $roundId): array
    {
        $db = self::db();
        $q = $db->createQuery()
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
        $rows = self::fetchAll($db->createQuery()
            ->select('t.player1_id, t.player2_id, COUNT(DISTINCT CASE WHEN t.round_id IS NULL THEN m.round_id ELSE t.round_id END) AS rounds_played')
            ->from($db->quoteName('#__matemate_teams', 't'))
            ->join('LEFT', $db->quoteName('#__matemate_matches', 'm') . ' ON (m.team1_id = t.id OR m.team2_id = t.id)')
            ->where('t.tournament_id = ' . (int) $tournamentId)
            ->where('(t.player1_id = ' . (int) $playerId . ' OR t.player2_id = ' . (int) $playerId . ')')
            ->group('t.player1_id, t.player2_id'));
        $out = [];
        foreach ($rows as $row) {
            $partnerId = (int) $row->player1_id === $playerId ? (int) $row->player2_id : (int) $row->player1_id;
            $snap = self::fetchOne($db->createQuery()->select('snapshot_first, snapshot_last, snapshot_nickname')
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

    public static function matches(int $tournamentId, ?int $roundId = null, int $afterId = 0): array
    {
        $db = self::db();
        $q = $db->createQuery()->select('m.*, r.round_no, t1.team_name AS team1_name, t2.team_name AS team2_name,
                t1.player1_id AS t1p1, t1.player2_id AS t1p2, t2.player1_id AS t2p1, t2.player2_id AS t2p2,
                t1.signature AS team1_signature, t2.signature AS team2_signature')
            ->from($db->quoteName('#__matemate_matches', 'm'))
            ->join('INNER', $db->quoteName('#__matemate_rounds', 'r') . ' ON r.id = m.round_id')
            ->join('INNER', $db->quoteName('#__matemate_teams', 't1') . ' ON t1.id = m.team1_id')
            ->join('INNER', $db->quoteName('#__matemate_teams', 't2') . ' ON t2.id = m.team2_id')
            ->where('m.tournament_id = ' . (int)$tournamentId)->order('r.round_no ASC, m.match_no ASC');
        if ($afterId) $q->where('m.id > '.$afterId);
        if ($roundId) $q->where('m.round_id = ' . (int)$roundId);
        return self::fetchAll($q);
    }

    public static function teamPlayers(int $teamId): array
    {
        $db = self::db();
        $team = self::fetchOne($db->createQuery()->select('*')->from($db->quoteName('#__matemate_teams'))->where('id = ' . (int)$teamId));
        if (!$team) return [];
        $players = [];
        foreach ([(int)$team->player1_id, (int)$team->player2_id] as $id) {
            $snapshot = self::fetchOne($db->createQuery()->select('*')->from($db->quoteName('#__matemate_tournament_players'))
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
        $row = self::fetchOne($db->createQuery()->select('tournament_id')->from($db->quoteName('#__matemate_matches'))->where('id = ' . $matchId));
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
        $m = self::fetchOne($db->createQuery()->select('*')->from($db->quoteName('#__matemate_matches'))->where('id = ' . $matchId));
        if (!$m || (int) $m->tournament_id !== (int) $tournament->id) throw new \RuntimeException('Paarung nicht gefunden.');
        if ($tournament->format==='team_ko' && empty($tournament->ko_plan) && !empty(json_decode($tournament->ko_rules,true)['qual']['results'])) {
            throw new \RuntimeException('Qualifikationsstichkampf bereits begonnen.');
        }
        self::resultStarted((int)$tournament->id,(int)$m->round_id);
        if ($canCorrectHistory && !$expectedWinner) throw new \RuntimeException('Nur bereits gemeldete Ergebnisse können korrigiert werden.');
        if ($tournament->status === 'completed') {
            throw new \RuntimeException('Ergebnisse abgeschlossener Turniere können nicht mehr geändert werden.');
        }
        if (!TournamentRules::canReportResult((bool) $tournament->published, $isAdministrator)) {
            throw new \RuntimeException('Für nicht veröffentlichte Turniere sind keine öffentlichen Ergebnismeldungen erlaubt.');
        }
        $matchRound = self::fetchOne($db->createQuery()->select('round_no')
            ->from($db->quoteName('#__matemate_rounds'))
            ->where('id = ' . (int) $m->round_id));
        $allRounds = self::rounds((int) $m->tournament_id);
        $latestRoundNo = BergerSchedule::reportRound($tournament,$allRounds);
        if (!$matchRound || (($tournament->format==='team_ko'||!$canCorrectHistory) && !PairingEngine::isResultEditable((int) $matchRound->round_no, $latestRoundNo, false))) {
            throw new \RuntimeException('Ergebnisse älterer Runden sind gesperrt, sobald eine spätere Runde erzeugt wurde.');
        }
        if (!in_array($winnerTeamId, [(int)$m->team1_id, (int)$m->team2_id], true)) throw new \RuntimeException('Das Gewinnerteam muss eines der beiden Teams sein.');
        // An open-match form cannot overwrite a result, and a correction must
        // refer to the winner currently stored. Check under the tournament lock.
        if ((int) $m->winner_team_id !== $expectedWinner || (bool)$m->forfeit!==$expectedForfeit) {
            throw new \RuntimeException('Das Ergebnis wurde inzwischen geändert. Bitte die Seite neu laden.',409);
        }
        if ($expectedWinner && !in_array($expectedWinner, [(int)$m->team1_id, (int)$m->team2_id], true)) throw new \RuntimeException('Ungültiges bisheriges Gewinnerteam.');
        if ($forfeit && !self::isDyp($tournament) && !BergerSchedule::fixed($tournament)) throw new \RuntimeException('Kampflose Tandemergebnisse sind nur im festen Rundenplan möglich.');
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
        $log=json_decode($m->result_log??'[]',true,32,JSON_THROW_ON_ERROR);
        if (!$log && $expectedWinner) {
            $log[]=['winner'=>$expectedWinner,'reported_at'=>$m->reported_at,'forfeit'=>$expectedForfeit,'legacy'=>true];
        }
        $log[]=['winner'=>$winnerTeamId,'reported_at'=>$result->reported_at,'corrected'=>(bool)$expectedWinner,
            'forfeit'=>$forfeit,'administrative'=>$forfeit,'played_at'=>null];
        $result->result_log=json_encode($log,JSON_THROW_ON_ERROR);
        $db->updateObject('#__matemate_matches', $result, 'id', true);
        if ($tournament->format==='team_ko' && !empty($tournament->ko_plan)) self::teamContinue($tournament,(int)$m->round_id);
        $q = $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__matemate_matches'))
            ->where('round_id = ' . (int)$m->round_id . ' AND winner_team_id IS NULL');
        $db->setQuery($q);
        if ((int) $db->loadResult() === 0) {
            self::update('rounds', (object) ['id' => (int) $m->round_id, 'status' => 'completed']);
        }
    }

    public static function recordDecision(int $tid,string $reason): void
    {
        $reason=trim(strip_tags($reason));
        if ($reason==='' || mb_strlen($reason)>1000) throw new \InvalidArgumentException('Begründung erforderlich.');
        self::transactional(static function () use ($tid,$reason): void {
            $event=self::lockTournament($tid);
            if ($event->status==='completed' || $event->archived) throw new \RuntimeException('Turnier gesperrt.');
            $entries=json_decode($event->decisions_json??'[]',true,32,JSON_THROW_ON_ERROR);
            $entries[]=['reason'=>$reason,'at'=>Factory::getDate()->toSql()];
            self::update('tournaments',(object)['id'=>$tid,'decisions_json'=>json_encode($entries,JSON_THROW_ON_ERROR)]);
        });
    }

    public static function finalizeTournament(int $tournamentId,bool $canRate=true): void
    {
        self::transactional(static function () use ($tournamentId,$canRate): void {
            if (!$canRate) {
                $event=self::lockTournament($tournamentId);
                if ($event->rating_mode!=='unrated') {
                    if ($event->status!=='active' || $event->archived) throw new \RuntimeException('Turnier gesperrt.');
                    self::update('tournaments',(object)['id'=>$tournamentId,'rating_approval_requested'=>1]);
                    return;
                }
            }
            self::buildTournamentFinalization($tournamentId);
            if (!empty(self::tournament($tournamentId)->rating_approval_requested)) {
                self::update('tournaments',(object)['id'=>$tournamentId,'rating_approval_requested'=>0]);
            }
        });
    }

    private static function buildTournamentFinalization(int $tournamentId): void
    {
        $t = self::lockTournament($tournamentId);
        self::roundGuard(count(self::visibleRounds($tournamentId))===count(self::rounds($tournamentId)));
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
            StrictRules::verify($t);
            if ($t->rating_mode==='glicko2') ModernRatings::finish($t);
            if (!empty(json_decode($t->ko_plan??'{}',true)['double']) && count($rounds)<(int)$t->rounds) {
                self::update('tournaments',(object)['id'=>$tournamentId,'rounds'=>count($rounds)]);
            }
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
        $q = $db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__matemate_matches'))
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
        return self::fetchOne($db->createQuery()->select('*')->from($db->quoteName('#__matemate_teams'))->where('id = ' . $id));
    }

    private static function teamByeCounts(int $tournamentId): array
    {
        $rows = self::fetchAll(self::db()->createQuery()->select('team_id, COUNT(*) AS cnt')->from(self::db()->quoteName('#__matemate_byes'))->where("round_id NOT IN (SELECT id FROM #__matemate_rounds WHERE phase='draft')")
            ->where('tournament_id = ' . $tournamentId)->group('team_id'));
        $out=[]; foreach ($rows as $r) $out[(int)$r->team_id]=(int)$r->cnt; return $out;
    }

    /** Canonical opponent signature keys already encountered in earlier rounds. */
    private static function opponentHistory(int $tournamentId): array
    {
        $tournament = self::tournament($tournamentId);
        $out = [];
        foreach (self::matches($tournamentId) as $match) {
            $a = $match->team1_signature ?: (string) $match->team1_id;
            $b = $match->team2_signature ?: (string) $match->team2_id;
            $out[] = PairingEngine::pairKey($a, $b);
        }
        return $out;
    }

    private static function teamStandings(int $tournamentId, array $criteria=Ranking::STANDARD): array
    {
        $teams = self::fixedTeams($tournamentId);
        if (!$teams) return [];
        $stats=[];
        foreach ($teams as $team) $stats[(int)$team->id]=(object)['team_id'=>(int)$team->id,'points'=>0.0,'buchholz'=>0.0,'sb'=>0.0,'rating'=>(float)$team->team_rating,'wins'=>0,'played_wins'=>0,'played'=>0];
        $byes = self::fetchAll(self::db()->createQuery()->select('team_id')->from(self::db()->quoteName('#__matemate_byes'))->where("round_id NOT IN (SELECT id FROM #__matemate_rounds WHERE phase='draft')")->where('tournament_id = ' . $tournamentId));
        $value=self::byeValue(self::tournament($tournamentId));
        foreach ($byes as $b) if (isset($stats[(int)$b->team_id])) $stats[(int)$b->team_id]->points+=$value;
        $adjustments=[];foreach(self::tournamentPlayers($tournamentId) as $p)$adjustments[(int)$p->player_id]=self::adjustmentTotal($p);
        foreach($teams as $team)$stats[(int)$team->id]->points+=($adjustments[(int)$team->player1_id]??0)+($adjustments[(int)$team->player2_id]??0);
        $matches = self::matches($tournamentId);
        foreach ($matches as $m) {
            $a=(int)$m->team1_id; $b=(int)$m->team2_id;
            if (!isset($stats[$a],$stats[$b]) || !$m->winner_team_id) continue;
            $winner=(int)$m->winner_team_id; $loser=$winner===$a?$b:$a;
            $stats[$winner]->points++; $stats[$winner]->wins++; $stats[$winner]->played++; $stats[$loser]->played++;
            if (!$m->forfeit) $stats[$winner]->played_wins++;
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
        foreach ($stats as $row) $row->all_wins = $row->wins;
        return Ranking::sort($stats,$criteria);
    }

    private static function playerPoints(int $tournamentId): array
    {
        $points=self::individualByeCounts($tournamentId);
        $value=self::byeValue(self::tournament($tournamentId));
        foreach ($points as $id=>$count) $points[$id]=$count*$value;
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
        if ($event->format==='team_boards') {
            $s=json_decode(self::tournament($id)->rotation_config,true,64,JSON_THROW_ON_ERROR);
            $attended=[];
            foreach (SeriesTeams::played($s) as $team) $attended+=$team;
            return $attended;
        }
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
        if ($t->format==='team_boards') return SeriesTeams::standings(json_decode($t->rotation_config,true,64,JSON_THROW_ON_ERROR));
        if (!empty($t->phase_plan) && json_decode($t->phase_plan,true)['started']) return self::phaseState($t)['rows'];
        $criteria = Ranking::config($t)['active'];
        if (self::isSingle($t)) {
            $games = self::singleGames($tournamentId);
            if (StrictRules::active($t)) return StrictRules::standings(self::activeParticipants($tournamentId),$games,$criteria);
            $rows = self::singleStandings($t,self::tournamentPlayers($tournamentId),$games,self::individualByeCounts($tournamentId));
            if (self::isSingleKnockout($t) || $criteria===Ranking::STANDARD) return $rows;
            $legs = self::isSingleDoubleSwiss($t) || $t->format===self::FORMAT_SINGLE_RR_DOUBLE ? 2 : 1;
            return Ranking::sort($rows,$criteria,$games,$legs);
        }
        if (!self::isDyp($t)) {
            $teamStats=self::teamStandings($tournamentId,$criteria);
            if ($t->format==='team_ko') $teamStats=self::teamRanks($t,$teamStats);
            $out=[];
            foreach ($teamStats as $s) {
                $team=self::fetchTeam((int)$s->team_id);
                $players=self::teamPlayers((int)$s->team_id);
                $s->team_name = $team->team_name ?? '';
                $s->players = $players;
                $out[] = $s;
            }
            return $out;
        }
        return self::rotationStandings($t,$criteria);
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
        $q=$db->createQuery()->select('tp.*, t.title, t.event_date, t.event_time, t.registration_minutes, t.time_control, t.archived, t.published, t.format, t.discipline, t.status, t.rating_mode, t.nickname_only')
            ->from($db->quoteName('#__matemate_tournament_players','tp'))
            ->join('INNER',$db->quoteName('#__matemate_tournaments','t').' ON t.id = tp.tournament_id')
            ->where('tp.player_id = '.(int)$playerId)->order('t.event_date DESC, t.id DESC');
        if($publishedOnly)$q->where('t.published = 1');
        $rows=self::fetchAll($q);
        $facts=[];
        $q=$db->createQuery()->select('t.discipline, g.tournament_id, g.ko_meta, g.result, g.ko_winner, g.white_id, t.rating_mode, r.round_no')
            ->from($db->quoteName('#__matemate_single_games','g'))
            ->join('INNER',$db->quoteName('#__matemate_tournaments','t').' ON t.id = g.tournament_id')
            ->join('INNER',$db->quoteName('#__matemate_rounds','r').' ON r.id = g.round_id')
            ->where('(g.white_id = '.$playerId.' OR g.black_id = '.$playerId.')')
            ->where('g.ko_meta IS NOT NULL AND t.status = '.$db->quote('completed'))
            ->order('r.round_no ASC, g.board_no ASC');
        if ($publishedOnly) $q->where('t.published = 1');
        foreach (self::fetchAll($q) as $game) $facts[$game->tournament_id][]=$game;
        foreach($rows as $row){
            $row->gameFacts=$facts[$row->tournament_id]??[];
            $s = $row->status === 'completed' ? self::tournamentStandingForPlayer((int) $row->tournament_id, $playerId) : null;
            $row->rank = $s->rank ?? null;
            $row->points = $s->points ?? null;
        }
        return $rows;
    }

    public static function ratingHistory(int $playerId): array
    {
        $db=self::db();
        return self::fetchAll($db->createQuery()->select('rh.*, t.title AS tournament_title, t.event_date, t.rating_mode')
            ->from($db->quoteName('#__matemate_rating_history','rh'))
            ->join('LEFT',$db->quoteName('#__matemate_tournaments','t').' ON t.id = rh.tournament_id')
            ->where('rh.player_id = '.(int)$playerId)
            ->where('rh.deleted_title IS NULL')->where('(rh.tournament_id IS NULL OR t.published = 1)')
            ->order('rh.created ASC, rh.id ASC'));
    }

    public static function dashboardCounts(): array
    {
        $db=self::db(); $out=[];
        foreach(['players','tournaments','matches'] as $table){$db->setQuery($db->createQuery()->select('COUNT(*)')->from($db->quoteName('#__matemate_'.$table)));$out[$table]=(int)$db->loadResult();}
        $db->setQuery($db->createQuery()->select('id,status,archived,event_date,event_time,registration_minutes,round_days,rounds')
            ->from($db->quoteName('#__matemate_tournaments'))->where("archived = 0 AND status IN ('planned','active')"));
        $out['current']=count(Overview::filter($db->loadObjectList(), 'current', '', Factory::getDate()->format('Y-m-d')));
        return $out;
    }
}
