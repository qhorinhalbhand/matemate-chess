<?php
namespace Tandem\Component\Tandem\Site\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use Tandem\Component\Tandem\Administrator\Shared\TandemService as S;
use Tandem\Component\Tandem\Administrator\Shared\RatingEngine as R;

class SiteRenderer
{
    /** @var array<int, object> */
    private array $participantIndex = [];

    private function url(string $view, string $query = ''): string
    {
        return S::h(Route::_('index.php?option=com_tandem&view=' . $view . $query, false));
    }

    private function token(): string
    {
        return HTMLHelper::_('form.token');
    }

    private function playerAnchor(int $id, string $label): string
    {
        return '<a href="' . $this->url('player', '&id=' . $id) . '">' . S::h($label) . '</a>';
    }

    private function teamLabel(object $match, bool $first): string
    {
        $ids = $first
            ? [(int) $match->t1p1, (int) $match->t1p2]
            : [(int) $match->t2p1, (int) $match->t2p2];
        $labels = [];
        foreach ($ids as $id) {
            $p = $this->participantIndex[$id] ?? null;
            if (!$p) {
                $labels[] = 'Unbekannt';
                continue;
            }
            $name = trim($p->snapshot_first . ' ' . $p->snapshot_last);
            if ($p->snapshot_nickname !== '') {
                $name .= ' (' . $p->snapshot_nickname . ')';
            }
            $labels[] = $this->playerAnchor($id, $name);
        }
        $teamName = trim((string) ($first ? ($match->team1_name ?? '') : ($match->team2_name ?? '')));
        return ($teamName !== '' ? '<span class="tandem-team-name">' . S::h($teamName) . ' · </span>' : '') . implode(' + ', $labels);
    }

    private function boardAssignments(object $match): string
    {
        $ids = [
            (int) $match->t1p1,
            (int) $match->t1p2,
            (int) $match->t2p1,
            (int) $match->t2p2,
        ];
        $labels = [];
        foreach ($ids as $id) {
            $p = $this->participantIndex[$id] ?? null;
            if (!$p) {
                $labels[$id] = 'Unbekannt';
                continue;
            }
            $name = trim($p->snapshot_first . ' ' . $p->snapshot_last);
            if ($p->snapshot_nickname !== '') {
                $name .= ' (' . $p->snapshot_nickname . ')';
            }
            $labels[$id] = $this->playerAnchor($id, $name);
        }
        // Fixed board arrangement: Team 1 player 1 has White on board 1;
        // Team 2 player 2 has White on board 2. Partners play opposite colours.
        return '<small class="tandem-boards"><span>Brett 1: ' . $labels[$ids[0]] . ' (Weiß) – ' . $labels[$ids[2]] . ' (Schwarz)</span><span>Brett 2: ' . $labels[$ids[3]] . ' (Weiß) – ' . $labels[$ids[1]] . ' (Schwarz)</span></small>';
    }

    private function playerListForTeam(int $teamId): string
    {
        $parts = [];
        foreach (S::teamPlayers($teamId) as $p) {
            $name = trim($p->first_name . ' ' . $p->last_name);
            if (!empty($p->nickname)) {
                $name .= ' (' . $p->nickname . ')';
            }
            $parts[] = $this->playerAnchor((int) $p->id, $name);
        }
        return implode(' + ', $parts);
    }

    public function render(string $view, int $id = 0): string
    {
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseStyle('com_tandem.site', Uri::root(true) . '/media/com_tandem/css/site.css', ['version' => 'auto']);
        $body = match ($view) {
            'tournament' => $this->tournament($id),
            'player' => $this->player($id),
            'players' => $this->directory(false),
            'ranking' => $this->directory(true),
            'archive' => $this->tournaments(true),
            default => $this->tournaments(),
        };

        return '<div class="tandem-public container"><header class="tandem-head"><div><div class="tandem-kicker">Turnierübersicht</div><h1>Tandem-Schach</h1><p>Turniere, Paarungen, Tabellen und Spielerhistorien</p></div><nav><a href="' . $this->url('tournaments') . '">Aktuelle Turniere</a><a href="' . $this->url('archive') . '">Archiviert</a><a href="' . $this->url('players') . '">Spielerverzeichnis</a><a href="' . $this->url('ranking') . '">ELO-Rangliste</a></nav></header>' . $body . '</div>';
    }

    private function tournaments(bool $archiveView = false): string
    {
        $archived = $archiveView || Factory::getApplication()->getInput()->getInt('archived', 0) === 1;
        $rows = S::tournaments($archived, true);
        $html = '<div class="tandem-tabs"><a class="' . (!$archived ? 'is-active' : '') . '" href="' . $this->url('tournaments') . '">Aktuelle Turniere</a><a class="' . ($archived ? 'is-active' : '') . '" href="' . $this->url('archive') . '">Archiviert</a></div>';
        if (!$rows) {
            return $html . '<div class="tandem-empty">' . ($archived ? 'Keine archivierten Turniere veröffentlicht.' : 'Derzeit sind keine Turniere veröffentlicht.') . '</div>';
        }

        $html .= '<div class="tandem-grid">';
        foreach ($rows as $t) {
            $date = date('d.m.Y', strtotime($t->event_date));
            $status = (int) $t->archived ? 'Archiviert' : S::h(match ($t->status) { 'completed' => 'Abgeschlossen', 'planned' => 'Geplant', default => 'Laufend' });
            $link = $this->url('tournament', '&id=' . (int) $t->id);
            $html .= '<article class="tandem-card"><div class="tandem-card-meta">' . S::h($date) . ' · ' . S::h(S::formats()[$t->format] ?? $t->format) . ' · ' . S::h(R::modeLabel($t->rating_mode)) . '</div><h2><a href="' . $link . '">' . S::h($t->title) . '</a></h2><div class="tandem-card-foot"><span>' . $status . '</span><a href="' . $link . '">Turnier öffnen →</a></div></article>';
        }
        return $html . '</div>';
    }

    private function tournament(int $id): string
    {
        $t = S::tournament($id);
        if (!$t) {
            return '<div class="tandem-empty">Turnier nicht gefunden.</div>';
        }
        $user = Factory::getApplication()->getIdentity();
        if (!(int) $t->published && !$user->authorise('core.manage', 'com_tandem')) {
            return '<div class="tandem-empty">Dieses Turnier ist nicht öffentlich freigegeben.</div>';
        }

        $participants = S::tournamentPlayers($id);
        $this->participantIndex = [];
        foreach ($participants as $participant) {
            $this->participantIndex[(int) $participant->player_id] = $participant;
        }

        $standings = S::standings($id);
        $rounds = S::rounds($id);
        $matches = S::matches($id);
        $isDyp = $t->format === S::FORMAT_MONSTER_DYP;
        $backTarget = $this->url((int) $t->archived ? 'archive' : 'tournaments');
        $html = '<div class="tandem-back"><a href="' . $backTarget . '">← Zur Turnierübersicht</a></div><section class="tandem-title"><div class="tandem-kicker">' . S::h(date('d.m.Y', strtotime($t->event_date))) . ' · ' . S::h(S::formats()[$t->format] ?? $t->format) . ' · ' . S::h(R::modeLabel($t->rating_mode)) . '</div><h2>' . S::h($t->title) . '</h2><p>' . ((int) $t->archived ? 'Archiviertes Turnier' : S::h(match ($t->status) { 'completed' => 'Abgeschlossen', 'planned' => 'Geplant', default => 'Laufend' })) . '</p></section>';

        $html .= '<section class="tandem-section"><h3>Teilnehmer (' . count($participants) . ')</h3><div class="tandem-table-wrap"><table class="tandem-table"><thead><tr><th>Spieler</th><th>Tandem-ELO bei Anmeldung</th></tr></thead><tbody>';
        foreach ($participants as $p) {
            $name = trim($p->snapshot_first . ' ' . $p->snapshot_last) . ($p->snapshot_nickname !== '' ? ' (' . $p->snapshot_nickname . ')' : '');
            $html .= '<tr><td>' . $this->playerAnchor((int) $p->player_id, $name) . '</td><td>' . R::display((float) $p->entry_elo) . '</td></tr>';
        }
        if (!$participants) $html .= '<tr><td colspan="2">Noch keine Teilnehmer eingetragen.</td></tr>';
        $html .= '</tbody></table></div></section>';
        $latest = $rounds ? (int) end($rounds)->round_no : 0;
        $open = false;
        foreach ($matches as $m) if (!$m->winner_team_id) $open = true;
        $canPair = (bool) $t->published && !(int) $t->archived && $t->status !== 'completed' && !$user->guest && $user->authorise('tandem.pair', 'com_tandem');
        if ($canPair) {
            $html .= '<section class="tandem-section"><h3>Turnierleitung</h3>';
            $startProblem = !$rounds ? S::startProblem($t,count($participants),count(S::fixedTeams($id))) : null;
            if ($startProblem !== null) $html .= '<p>'.S::h($startProblem).'</p>';
            elseif ($open) $html .= '<p>Die laufende Runde muss zuerst vollständig gemeldet werden.</p>';
            elseif ($latest >= (int) $t->rounds && !(!$rounds && S::isRoundRobin($t))) $html .= '<p>Alle vorgesehenen Runden wurden ausgelost. Der Turnierabschluss erfolgt im Backend.</p>';
            else $html .= '<form class="tandem-report" method="post" action="' . $this->url('tournament', '&id=' . $id) . '">' . $this->token() . '<input type="hidden" name="tandem_task" value="generate_round"><input type="hidden" name="tournament_id" value="' . $id . '"><input type="hidden" name="expected_rounds" value="' . count($rounds) . '"><button type="submit">' . ($rounds ? 'Nächste Runde auslosen' : 'Erste Runde auslosen') . '</button></form>';
            $html .= '</section>';
        }

        $html .= '<section class="tandem-section"><h3>Tabelle</h3><div class="tandem-table-wrap"><table class="tandem-table"><thead><tr><th>Platz</th><th>' . ($isDyp ? 'Spieler' : 'Team') . '</th><th>Punkte</th><th>Buchholz</th><th>Sonneborn-Berger</th></tr></thead><tbody>';
        foreach ($standings as $row) {
            if ($isDyp) {
                $p = $row->player;
                $name = trim($p->snapshot_first . ' ' . $p->snapshot_last);
                if ($p->snapshot_nickname !== '') {
                    $name .= ' (' . $p->snapshot_nickname . ')';
                }
                $label = $this->playerAnchor((int) $p->player_id, $name);
            } else {
                $names = [];
                foreach ($row->players as $p) {
                    $name = trim($p->first_name . ' ' . $p->last_name);
                    if (!empty($p->nickname)) {
                        $name .= ' (' . $p->nickname . ')';
                    }
                    $names[] = $this->playerAnchor((int) $p->id, $name);
                }
                $label = ($row->team_name ? '<span class="tandem-team-name">' . S::h($row->team_name) . ' · </span>' : '') . implode(' + ', $names);
            }
            $html .= '<tr><td>' . (int) $row->rank . '</td><td>' . $label . '</td><td>' . S::h($row->points) . '</td><td>' . number_format((float) $row->buchholz, 2, ',', '.') . '</td><td>' . number_format((float) $row->sb, 2, ',', '.') . '</td></tr>';
        }
        if (!$standings) {
            $html .= '<tr><td colspan="5">Die Tabelle wird angezeigt, sobald die ersten Ergebnisse vorliegen.</td></tr>';
        }

        $html .= '</tbody></table></div></section><section class="tandem-section"><h3>Paarungen und Ergebnisse</h3>';
        $canReport = (bool) $t->published && $t->status !== 'completed' && !$user->guest && $user->authorise('tandem.report', 'com_tandem');
        foreach ($rounds as $round) {
            $html .= '<div class="tandem-round"><h4>Runde ' . (int) $round->round_no . '</h4>';
            foreach ($matches as $m) {
                if ((int) $m->round_id !== (int) $round->id) {
                    continue;
                }
                $a = $this->teamLabel($m, true);
                $b = $this->teamLabel($m, false);
                $winner = '';
                if ($m->winner_team_id) {
                    $winner = (((int) $m->winner_team_id === (int) $m->team1_id) ? $a : $b) . ' gewinnt auf Brett ' . (int) $m->deciding_board;
                }
                $html .= '<article class="tandem-match"><div class="tandem-match-main"><span class="tandem-match-no">' . (int) $m->match_no . '</span><div><strong>' . $a . '</strong><span class="tandem-vs">gegen</span><strong>' . $b . '</strong>' . $this->boardAssignments($m) . '<small>' . ($winner ? $winner : 'Ergebnis offen') . '</small></div></div>';
                if (!$m->winner_team_id) {
                    if ($canReport && (int) $round->round_no === $latest) {
                        $html .= '<form class="tandem-report" method="post" action="' . $this->url('tournament', '&id=' . $id) . '">' . $this->token() . '<input type="hidden" name="tandem_task" value="submit_result"><input type="hidden" name="tournament_id" value="' . $id . '"><input type="hidden" name="match_id" value="' . (int) $m->id . '"><label>Sieger <select name="winner_team_id"><option value="' . (int) $m->team1_id . '">Team 1</option><option value="' . (int) $m->team2_id . '">Team 2</option></select></label><label>Entscheidendes Brett <select name="deciding_board"><option value="1">1</option><option value="2">2</option></select></label><button type="submit">Ergebnis melden</button></form>';
                    } elseif ($user->guest && $t->status !== 'completed' && (int) $round->round_no === $latest) {
                        $return = base64_encode('index.php?option=com_tandem&view=tournament&id=' . $id);
                        $html .= '<div class="tandem-login"><a href="' . Route::_('index.php?option=com_users&view=login&return=' . urlencode($return)) . '">Anmelden, um ein Ergebnis zu melden</a></div>';
                    } elseif (!$user->guest && $t->status !== 'completed' && (int) $round->round_no === $latest) {
                        $html .= '<div class="tandem-login">Für die Ergebnismeldung fehlt die Berechtigung.</div>';
                    }
                }
                $html .= '</article>';
            }

            if ($isDyp) foreach (S::individualByes((int)$round->id) as $bye) {
                $html .= '<div class="tandem-bye"><strong>Freilos:</strong> '.$this->playerAnchor((int)$bye->player_id,trim($bye->snapshot_first.' '.$bye->snapshot_last)).' – erhält einen Punkt.</div>';
            }
            foreach (S::byes((int) $round->id) as $bye) {
                $html .= '<div class="tandem-bye"><strong>Freilos:</strong> ' . $this->playerListForTeam((int) $bye->team_id) . ' – erhält einen Punkt.</div>';
            }
            $html .= '</div>';
        }
        if (!$rounds) {
            $html .= '<div class="tandem-empty">Die Paarungen erscheinen nach der Erzeugung der ersten Runde.</div>';
        }
        return $html . '</section>';
    }

    private function directory(bool $ranking): string
    {
        $players = S::players();
        if ($ranking) usort($players, static fn($a, $b) => (float) $b->tandem_elo <=> (float) $a->tandem_elo ?: strcasecmp($a->last_name, $b->last_name) ?: strcasecmp($a->first_name, $b->first_name) ?: (int) $a->id <=> (int) $b->id);
        $html = '<section class="tandem-section"><h2>' . ($ranking ? 'Tandem-ELO-Rangliste' : 'Spielerverzeichnis') . '</h2><p>' . count($players) . ' Spieler · Profil durch Klick auf den Namen öffnen.</p><div class="tandem-table-wrap"><table class="tandem-table"><thead><tr>' . ($ranking ? '<th>Platz</th>' : '') . '<th>Spieler</th><th>Kampfname</th><th>DWZ</th><th>Tandem-ELO</th><th>Status</th></tr></thead><tbody>';
        $rank = 0; $previous = null;
        foreach ($players as $i => $p) {
            $elo = (float) $p->tandem_elo;
            if ($previous === null || $elo !== $previous) $rank = $i + 1;
            $previous = $elo;
            $html .= '<tr>' . ($ranking ? '<td>' . $rank . '</td>' : '') . '<td>' . $this->playerAnchor((int) $p->id, trim($p->first_name . ' ' . $p->last_name)) . '</td><td>' . S::h($p->nickname) . '</td><td>' . (int) $p->dwz . '</td><td>' . R::display($elo) . '</td><td>' . ((int) $p->active ? 'Aktiv' : 'Inaktiv') . '</td></tr>';
        }
        if (!$players) $html .= '<tr><td colspan="' . ($ranking ? 6 : 5) . '">Noch keine Spieler vorhanden.</td></tr>';
        return $html . '</tbody></table></div></section>';
    }

    private function player(int $id): string
    {
        $p = S::player($id);
        if (!$p) {
            return '<div class="tandem-empty">Spieler nicht gefunden.</div>';
        }
        $history = S::playerTournamentHistory($id, true);
        $rating = S::ratingHistory($id);
        $stats = S::playerRatingStats($p);
        $name = trim($p->first_name . ' ' . $p->last_name);
        $initials = mb_strtoupper(mb_substr($p->first_name, 0, 1) . mb_substr($p->last_name, 0, 1));
        $html = '<div class="tandem-back"><a href="' . $this->url('tournaments') . '">← Zur Turnierübersicht</a></div><section class="tandem-profile"><div class="tandem-profile-head"><div class="tandem-avatar">' . S::h($initials) . '</div><div><div class="tandem-kicker">Spielerprofil</div><h2>' . S::h($name) . '</h2>' . ($p->nickname ? '<p>Kampfname: ' . S::h($p->nickname) . '</p>' : '') . '</div></div><div class="tandem-ratings"><div><span>DWZ</span><strong>' . (int) $p->dwz . '</strong></div><div><span>Aktuelle Tandem-ELO</span><strong>' . R::display((float) $p->tandem_elo) . '</strong></div>';
        foreach (['Höchste Tandem-ELO'=>R::display($stats['peak']), 'Gewertete Begegnungen'=>$stats['played'], 'Siege'=>$stats['wins'], 'Niederlagen'=>$stats['losses'], 'Aktueller K-Faktor'=>$stats['k'] ?? '–', 'Wertungsstatus'=>$stats['status']] as $label=>$value) {
            $html .= '<div><span>' . S::h($label) . '</span><strong>' . S::h($value) . '</strong></div>';
        }
        $html .= '</div><p class="tandem-footnote">Die Wertungsstatistik umfasst alle abgeschlossenen gewerteten Begegnungen, auch aus nicht veröffentlichten Turnieren. Freilose zählen nicht. Der aktuelle K-Faktor gilt nach den globalen Regeln für neue Turniere.</p></section>';

        $values = [];
        foreach ($rating as $r) {
            $values[] = (float) $r->value_after;
        }
        if (count($values) > 1) {
            $min = min($values);
            $max = max($values);
            $range = max(1, $max - $min);
            $points = [];
            $count = count($values);
            foreach ($values as $i => $value) {
                $x = 8 + ($count === 1 ? 0 : ($i * 284 / ($count - 1)));
                $y = 86 - (($value - $min) / $range * 72);
                $points[] = round($x, 1) . ',' . round($y, 1);
            }
            $html .= '<section class="tandem-section"><h3>Tandem-ELO-Verlauf</h3><div class="tandem-chart"><svg viewBox="0 0 300 100" role="img" aria-label="Grafik des Tandem-ELO-Verlaufs"><polyline points="' . S::h(implode(' ', $points)) . '" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg></div></section>';
        }

        $html .= '<section class="tandem-section"><h3>Turnierhistorie</h3><div class="tandem-table-wrap"><table class="tandem-table"><thead><tr><th>Turnier</th><th>Datum</th><th>Platzierung</th><th>ELO-Änderung</th><th>Mitspieler</th><th>Status</th></tr></thead><tbody>';
        foreach ($history as $h) {
            $delta = $h->rating_mode === 'unrated' ? 'Ungewertet' : ($h->elo_change === null ? '–' : R::displayDelta((float) $h->elo_change));
            $partners = S::playerPartnersInTournament((int) $h->tournament_id, $id);
            $partnerLabels = [];
            foreach ($partners as $partner) {
                $partnerName = $partner->name . ($partner->nickname !== '' ? ' (' . $partner->nickname . ')' : '');
                $partnerLabels[] = $this->playerAnchor((int) $partner->player_id, $partnerName) . ($partner->rounds_played > 1 ? ' <small>(' . (int) $partner->rounds_played . ' Runden)</small>' : '');
            }
            $html .= '<tr><td><a href="' . $this->url('tournament', '&id=' . (int) $h->tournament_id) . '">' . S::h($h->title) . '</a></td><td>' . S::h(date('d.m.Y', strtotime($h->event_date))) . '</td><td>' . ($h->rank ? (int) $h->rank . '. Platz' : '–') . '</td><td>' . S::h($delta) . '</td><td>' . ($partnerLabels ? implode(', ', $partnerLabels) : '–') . '</td><td>' . ((int) $h->archived ? 'Archiviert' : 'Aktuell') . '</td></tr>';
        }
        if (!$history) {
            $html .= '<tr><td colspan="6">Für diesen Spieler liegen noch keine veröffentlichten Turnierteilnahmen vor.</td></tr>';
        }
        $html .= '</tbody></table></div><p class="tandem-footnote">Archivierte, veröffentlichte Turniere bleiben hier dauerhaft sichtbar. Nicht veröffentlichte Turniere bleiben privat.</p></section>';

        $html .= '<section class="tandem-section"><h3>Wertungsänderungen</h3><div class="tandem-table-wrap"><table class="tandem-table"><thead><tr><th>Datum</th><th>Anlass</th><th>Vorher</th><th>Änderung</th><th>Nachher</th></tr></thead><tbody>';
        foreach (array_reverse($rating) as $r) {
            $cause = $r->source_type === 'tournament' ? ($r->tournament_title ?: 'Tandemturnier') : 'Manuelle Korrektur';
            $html .= '<tr><td>' . S::h(date('d.m.Y', strtotime($r->created))) . '</td><td>' . S::h($cause) . '</td><td>' . R::display((float) $r->value_before) . '</td><td>' . R::displayDelta((float) $r->change_value) . '</td><td>' . R::display((float) $r->value_after) . '</td></tr>';
        }
        if (!$rating) {
            $html .= '<tr><td colspan="5">Noch keine Wertungsänderungen protokolliert.</td></tr>';
        }
        return $html . '</tbody></table></div></section>';
    }
}
