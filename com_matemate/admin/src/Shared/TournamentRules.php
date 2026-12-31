<?php
/**
 * Pure tournament workflow rules, shared by administration and tests.
 */
namespace MateMate\Component\MateMate\Administrator\Shared;

require_once __DIR__.'/TaskRights.php';

final class TournamentRules
{
    /** Stable v1 pool: keep these names unchanged to preserve historical aliases. */
    public const CHRISTMAS_NAMES = [
        'Knecht-Ruprecht',
        'Weihnachtsspringer',
        'Isolierter-Freibauer-ohne-Geschenk',
        'Schachmatt-im-Schnee',
        'Rudolf-mit-der-roten-Dame',
        'Glühwein-Gambit',
        'Zimtstern-Zwischenzug',
        'Lametta-Läufer',
        'Tannenbaum-Taktiker',
        'Plätzchen-Patzzer',
        'Advents-Angreifer',
        'Nikolaus-Narrenmatt',
        'Christkind-Kombination',
        'Rentier-Rochade',
        'Lebkuchen-Legende',
        'Schlitten-Schach',
        'Stollen-Springer',
        'Spekulatius-Spezialist',
        'Marzipan-Matt',
        'Schneemann-Sizilianer',
        'Geschenke-Gabel',
        'Kamin-König',
        'Krippen-Kibitzer',
        'Weihnachtswichtel',
        'Frostiger-Fesselmeister',
        'Mistelzweig-Mattsetzer',
        'Punsch-Pin',
        'Zuckerstangen-Zugzwang',
        'Schneeflocken-Freibauer',
        'Nussknacker-Nachziehender',
        'Tannenzapfen-Turm',
        'Keks-König',
        'Engel-im-Endspiel',
        'Eiskalter-En-Passant',
        'Stern-von-Bethlehem-Gambit',
        'Bauer-mit-Bommelmütze',
        'Santa-Sacrifice',
        'Santas-Schwarzfelderläufer',
        'Dame-im-Dirndl-aus-Lametta',
        'Rochade-unterm-Tannenbaum',
        'Weihnachtsmanns-Wilde-Jagd',
        'Schneeball-Schwindler',
        'Heiligabend-Halbzug',
        'König-ohne-Kerze',
        'Hirten-mit-Hängepartie',
        'Rentiere-im-Rückstand',
        'Zimt-und-Zugzwang',
        'Stille-Nacht-lautes-Matt',
        'Schlittenfahrer-ohne-Bremse',
        'Advents-Kalender-Kombinierer',
        'Turm-mit-Tannengrün',
        'Nikolaus-im-Zeitnotmodus',
        'Keksdose-der-Verdammnis',
        'Freibauer-vom-Nordpol',
        'Der-letzte-Lebkuchen',
        'Weihnachtsbaum-mit-Doppelbauer',
        'Läufer-auf-dem-Lametta',
        'Matt-mit-Marzipan',
        'Patt-am-Polarkreis',
        'Sternschnuppen-Springer',
        'Wichtel-mit-Winterschlaf',
        'Opfer-am-Opfertischchen',
        'Tannenbaum-Tandem-Terror',
        'Glöckchen-Gabeler',
        'Nordpol-Najdorf',
        'Heißer-Punsch-kalter-König',
        'Schoko-Nikolaus-Schach',
        'Frostbeulen-Fianchetto',
        'Advents-Abzugsschach',
        'Schneesturm-Schachmeister',
        'Lametta-Legionär',
        'Rentier-im-Regenponcho',
        'Gingerbread-Großmeister',
        'Weihnachtskugel-Königsgambit',
        'Kaminfeuer-Konter',
        'Christbaum-Königsjäger',
        'Der-grimmige-Grinch-Gambit',
        'Kerzenlicht-Kombinator',
        'Weihnachtswunder-ohne-Dame',
        'Feliz-Navimatt',
    ];

    /** Pseudorandom, event-specific aliases, stable without database writes.
     * Reserve existing names and allocate in snapshot insertion order. For larger
     * events, numbered variants keep generated aliases unique within the event.
     */
    public static function eventAliases(int $tournamentId, array $participants): array
    {
        $used = [];
        $aliases = [];
        $key = static fn(string $name): string => function_exists('mb_strtolower') ? mb_strtolower($name, 'UTF-8') : strtolower($name);
        foreach ($participants as $p) {
            $nickname = trim((string) ($p->event_alias??$p->snapshot_nickname));
            if ($nickname !== '') {
                $used[$key($nickname)] = true;
                $aliases[(int) $p->player_id] = $nickname;
            }
        }
        usort($participants, static fn(object $a, object $b): int => (int) $a->id <=> (int) $b->id);
        foreach ($participants as $p) {
            $id = (int) $p->player_id;
            if (isset($aliases[$id])) continue;
            $pool = self::CHRISTMAS_NAMES;
            $seed = $tournamentId . ':' . $id . ':';
            usort($pool, static fn(string $a, string $b): int => strcmp(hash('sha256', $seed . $a), hash('sha256', $seed . $b)));
            $i = 0;
            do {
                $cycle = intdiv($i, count($pool));
                $name = $pool[$i % count($pool)] . ($cycle ? '-' . ($cycle + 1) : '');
                $i++;
            } while (isset($used[$key($name)]));
            $aliases[$id] = $name;
            $used[$key($name)] = true;
        }
        return $aliases;
    }

    /** Map administrator mutations to their required component ACL action. */
    public static function permissionForTask(string $task, int $playerId = 0): string
    {
        return match ($task) {
            'save_venue','status_venue'=>'matemate.organize',
            'delete_venue'=>'core.delete',
            'save_opening', 'save_player' => $playerId > 0 ? 'core.edit' : 'core.create',
            'create_tournament' => 'core.create',
            'change_opening','change_position','rename_event','change_format','change_venue','change_rule_profile' => 'core.edit',
            'create_consolation' => 'core.create',
            'delete_opening', 'delete_player', 'delete_tournament' => 'core.delete',
            'edit_round', 'correct_result', 'single_correct', 'correct_single_pairings' => 'matemate.correct',
            'onsite_player', 'round_state', 'remove_adjustment', 'add_participants', 'withdraw_player','set_participant_active', 'remove_participant', 'add_point_adjustment', 'create_fixed_team', 'delete_team', 'randomize_teams',
            'set_start_numbers', 'set_team_name', 'generate_round', 'playoff_result', 'set_result', 'single_result', 'finalize_tournament',
            'toggle_published', 'toggle_archived', 'change_nickname_only', 'change_ranking','change_prizes','change_seed', 'change_event_details', 'change_comment', 'change_round_count', 'change_rating_mode' => 'core.edit',
            default => throw new \InvalidArgumentException('Unbekannte Aktion.'),
        };
    }

    /** Additional roles do not inherit generic Joomla player-write permissions. */
    public static function canAdminTask(object $user, string $task, int $playerId = 0): bool
    {
        if (($user->guest ?? false) || !$user->authorise('core.manage', 'com_matemate')) return false;
        if (in_array($task,['save_venue','status_venue','delete_venue'],true)) {
            if (Rights::configured()) {
                return Rights::allows($user,'I02') && Rights::allows($user,$task==='delete_venue'?'I06':($task==='status_venue'?'I05':($playerId?'I04':'I03')),['venue'=>$playerId])
                    && ($task!=='delete_venue' || Rights::sport($user,'core.delete'));
            }
            return self::canManageSeries($user) && ($task!=='delete_venue' || Rights::sport($user,'core.delete'));
        }
        // TaskRights checks the concrete object and fields in TournamentActions.
        if (Rights::central()) return Rights::allows($user,'A04');
        $permission = self::permissionForTask($task, $playerId);
        if ($user->authorise($permission, 'com_matemate')) return true;
        if (in_array($task, ['save_player','delete_player','delete_tournament'], true)) return false;
        return $user->authorise('matemate.organize', 'com_matemate')
            && in_array($permission, ['core.create','core.edit','matemate.correct'], true);
    }

    public static function canManageSeries(object $user): bool
    {
        return !($user->guest ?? false) && $user->authorise('core.manage', 'com_matemate')
            && (Rights::central()?Rights::allows($user,'G01'):$user->authorise('matemate.organize', 'com_matemate'));
    }

    public static function canManagePlayers(object $user): bool
    {
        return !($user->guest ?? false) && $user->authorise('core.manage','com_matemate')
            && (Rights::central()?Rights::allows($user,'B02'):$user->authorise('core.create','com_matemate') || $user->authorise('core.edit','com_matemate') || $user->authorise('core.delete','com_matemate'));
    }

    public static function canFrontendManage(object $user): bool
    {
        return !($user->guest ?? false) && (!Rights::configured() || Rights::allows($user,'A03')) && (Rights::central() || $user->authorise('matemate.run','com_matemate') || $user->authorise('matemate.organize','com_matemate'));
    }

    public static function canFrontendTask(object $user, string $task): bool
    {
        return self::canFrontendManage($user) && in_array($task, [
            'board_event','onsite_player','record_decision','round_state','edit_round','remove_adjustment','add_participants','withdraw_player','set_participant_active','remove_participant','add_point_adjustment',
            'create_fixed_team','delete_team','randomize_teams','set_start_numbers','set_team_name','generate_round',
            'set_result','single_result','correct_result','single_correct','correct_single_pairings',
            'change_opening','change_position','rename_event','change_format','change_venue','change_event_details','finalize_tournament','change_ranking','change_prizes','change_seed','change_nickname_only','change_round_count','change_rating_mode',
            'toggle_published','toggle_archived',
        ], true);
    }

    public static function canChangeRatingMode(string $status, int $generated): bool
    {
        return $status === 'planned' && $generated === 0;
    }

    /** Upper bound only; historical pairings may make fewer rounds feasible. */
    public static function maxRematchFreeRounds(int $count, bool $isDyp): int
    {
        if ($isDyp) {
            if ($count < 4) return 0;
            $matches = intdiv($count, 4);
            // Three distinct splits of each four-player subset.
            return intdiv($count * ($count - 1) * ($count - 2) * ($count - 3), 8 * $matches);
        }
        if ($count < 2) return 0;
        return $count % 2 === 0 ? max(0, $count - 1) : $count;
    }

    public static function canChangeRoundCount(int $newCount, int $generated, bool $completed, bool $roundRobin): bool
    {
        return !$completed && !$roundRobin && $newCount >= max(1, $generated) && $newCount <= 30;
    }

    public static function canReportResult(bool $published, bool $isAdministrator): bool
    {
        return $published || $isAdministrator;
    }

    /**
     * Random teams must be drawn from the final participant list. Adding a
     * player after that draw would leave them unassigned to a team.
     */
    public static function canAddParticipants(bool $isPlanned, bool $isRandomFormat, bool $teamsAlreadyDrawn): bool
    {
        return $isPlanned && (!$isRandomFormat || !$teamsAlreadyDrawn);
    }
}
