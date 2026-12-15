<?php
namespace MateMate\Component\MateMate\Site\Service;

\defined('_JEXEC') or die;

use MateMate\Component\MateMate\Administrator\Shared\BergerSchedule;
use MateMate\Component\MateMate\Administrator\Shared\PlayingDays;
use Joomla\CMS\Factory;
use MateMate\Component\MateMate\Administrator\Shared\Ranking;
use MateMate\Component\MateMate\Administrator\Shared\RankingView;
use MateMate\Component\MateMate\Administrator\Shared\PublicIdentity;
use MateMate\Component\MateMate\Administrator\Shared\Overview;
use MateMate\Component\MateMate\Administrator\Shared\Branding;
use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\OpeningBook;
use MateMate\Component\MateMate\Administrator\Shared\EventDetails;
use MateMate\Component\MateMate\Administrator\Shared\SeriesService;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\RatingEngine as R;
use MateMate\Component\MateMate\Administrator\Shared\RatingRenderer as Ratings;
use MateMate\Component\MateMate\Administrator\Shared\ModernRatings;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules as Rules;
use MateMate\Component\MateMate\Administrator\Shared\SingleRenderer;
use MateMate\Component\MateMate\Administrator\Shared\ReleaseInfo;
use MateMate\Component\MateMate\Administrator\Shared\PlayerStatsRenderer;
use MateMate\Component\MateMate\Administrator\Shared\SingleEngine;

class SiteRenderer
{
    /** @var array<int, object> */
    private array $participantIndex = [];
    private bool $nicknameOnly = false;
    private bool $nameOnly = false;
    private array $eventAliases = [];

    private function url(string $view, string $query = ''): string
    {
        return S::h(Route::_('index.php?option=com_matemate&view=' . $view . $query, false));
    }

    private function token(): string
    {
        return HTMLHelper::_('form.token');
    }

    private function playerAnchor(int $id, string $label): string
    {
        return '<a href="' . $this->url('player', '&id=' . $id) . '">' . S::h($label) . '</a>';
    }

    private function eventPlayer(int $id, string $first, string $last, string $nickname): string
    {
        $participant = $this->participantIndex[$id] ?? null;
        if (!$participant) return '–';
        $restricted = PublicIdentity::restrictedLabel($participant);
        if ($restricted !== null) return S::h($restricted);
        if ($this->nameOnly) return $this->playerAnchor($id, trim($first.' '.$last));
        $nickname = $this->eventAliases[$id] ?? trim($nickname);
        if ($this->nicknameOnly) return S::h($nickname !== '' ? $nickname : 'Spieler/-in #' . $id);
        return $this->playerAnchor($id, trim($first.' '.$last).($nickname !== '' ? ' ('.$nickname.')' : ''));
    }

    /** A team label can contain members' full names. */
    private function showTeamName(array $ids): bool
    {
        if ($this->nicknameOnly || $this->nameOnly) return false;
        foreach ($ids as $id) {
            $p = $this->participantIndex[$id] ?? null;
            if (!$p || PublicIdentity::restrictedLabel($p) !== null) return false;
        }
        return true;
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
            $labels[] = $this->eventPlayer($id, $p->snapshot_first, $p->snapshot_last, $p->snapshot_nickname);
        }
        $teamName = trim((string) ($first ? ($match->team1_name ?? '') : ($match->team2_name ?? '')));
        return ($this->showTeamName($ids) && $teamName !== '' ? '<span class="matemate-team-name">' . S::h($teamName) . ' · </span>' : '') . implode(' + ', $labels);
    }

    private function playerListForTeam(int $teamId): string
    {
        $parts = [];
        foreach (S::teamPlayers($teamId) as $p) {
            $parts[] = $this->eventPlayer((int)$p->id, $p->first_name, $p->last_name, $p->nickname);
        }
        return implode(' + ', $parts);
    }

    public function render(string $view, int $id = 0): string
    {
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseStyle('com_matemate.site', 'com_matemate/site.css', ['version' => 'auto']);
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseStyle('com_matemate.branding', 'com_matemate/branding.css', ['version' => 'auto']);
        $this->nicknameOnly = false; $this->nameOnly = false;
        $this->eventAliases = [];
        $this->participantIndex = [];
        $body = match ($view) {
            'tournament' => $this->tournament($id),
            'series' => $this->series($id),
            'serieslist', 'seriesarchive', 'runningseries' => $this->seriesList($view),
            'manage' => (new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer())->renderManagement($id),
            'player' => $this->player($id),
            'players' => $this->directory(false),
            'ranking' => $this->directory(true),
            'archive' => $this->tournaments(true),
            default => $this->tournaments(),
        };

        return '<div class="matemate-public container">'.Branding::frontend('header').'<header class="matemate-head"><h1>'.S::h(Text::_('COM_MATEMATE_PUBLIC_TITLE')).'</h1><nav><a href="' . $this->url('tournaments') . '">Aktuelle Turniere</a><a href="' . $this->url('archive') . '">'.S::h(Text::_('COM_MATEMATE_COMPLETED_EVENTS')).'</a><a href="' . $this->url('serieslist') . '">' . S::h(Text::_('COM_MATEMATE_SERIES_CURRENT')) . '</a><a href="' . $this->url('seriesarchive') . '">' . S::h(Text::_('COM_MATEMATE_SERIES_ARCHIVED')) . '</a><a href="' . $this->url('players') . '">Spielerverzeichnis</a><a href="' . $this->url('ranking') . '">ELO-Rangliste</a>' . (Rules::canFrontendManage(Factory::getApplication()->getIdentity()) ? '<a href="'.$this->url('manage').'">Turnierleitung</a>' : '') . '</nav></header>' . $body . Branding::frontend('footer').'</div>';
    }

    private function overviewTabs(string $active): string
    {
        $labels = ['tournaments' => 'Aktuelle Turniere', 'archive' => Text::_('COM_MATEMATE_COMPLETED_EVENTS'),
            'serieslist' => Text::_('COM_MATEMATE_SERIES_CURRENT'), 'seriesarchive' => Text::_('COM_MATEMATE_SERIES_ARCHIVED')];
        $html = '<nav class="matemate-tabs">';
        foreach ($labels as $view => $label) {
            $html .= '<a'.($active === $view ? ' class="is-active" aria-current="page"' : '')
                .' href="'.$this->url($view).'">'.S::h($label).'</a>';
        }
        return $html.'</nav>';
    }

    private function seriesList(string $view): string
    {
        $archived = $view === 'seriesarchive';
        $html = $this->overviewTabs($view);
        $list = SeriesService::publishedList($archived);
        if ($view === 'runningseries') {
            $list = array_filter($list, static fn($series) => $series->status === 'active');
            $html .= '<h2>'.Text::_('COM_MATEMATE_RUNNING_SERIES').'</h2>';
        }
        if (!$list) {
            return $html.'<p class="matemate-empty">'.S::h(Text::_('COM_MATEMATE_SERIES_LIST_EMPTY')).'</p>';
        }
        $html .= '<div class="matemate-grid">';
        foreach ($list as $series) {
            $html .= '<article class="matemate-card"><h2><a href="'.$this->url('series', '&id='.(int) $series->id)
                .'">'.S::h($series->title).'</a></h2>'.($series->next_date?'<p>'.S::h(EventDetails::nextDate($series)).'</p>':'').'</article>';
        }
        return $html.'</div>';
    }

    private function tournaments(bool $archiveView = false): string
    {
        $archived = $archiveView || Factory::getApplication()->getInput()->getInt('archived', 0) === 1;
        $rows = Overview::filter(S::tournaments(null, true), $archived ? 'completed' : 'current', '', Factory::getDate()->format('Y-m-d'));
        $html = $this->overviewTabs($archived ? 'archive' : 'tournaments');
        if (!$rows) {
            return $html . '<div class="matemate-empty">' . ($archived ? 'Keine abgeschlossenen Turniere veröffentlicht.' : 'Derzeit sind keine Turniere veröffentlicht.') . '</div>';
        }

        $html .= '<div class="matemate-grid">';
        foreach ($rows as $t) {
            $date = EventDetails::overviewSummary($t);
            $status = (int) $t->archived ? 'Archiviert' : S::h(match ($t->status) { 'completed' => 'Abgeschlossen', 'planned' => 'Geplant', default => 'Laufend' });
            $link = $this->url('tournament', '&id=' . (int) $t->id);
            $html .= '<article class="matemate-card"><div class="matemate-card-meta">' . S::h($date) . ' · ' . S::h(S::formatLabel($t)) . ' · ' . S::h(R::modeLabel($t->rating_mode)) . '</div><h2><a href="' . $link . '">' . S::h($t->title) . '</a></h2><div class="matemate-card-foot"><span>' . $status . '</span><a href="' . $link . '">Turnier öffnen →</a></div></article>';
        }
        return $html . '</div>';
    }

    private function series(int $id): string
    {
        $results = SeriesService::results($id, true);
        if (!$results) {
            throw new \RuntimeException(Text::_('COM_MATEMATE_SERIES_MISSING'), 404);
        }
        $text = static fn(string $key): string => S::h(Text::_('COM_MATEMATE_SERIES_'.$key));
        $series = $results['series'];
        $html = '<section class="matemate-section"><h2>'.S::h($series->title).'</h2><p>'
            .S::h(Text::sprintf('COM_MATEMATE_SERIES_PUBLIC_RULES', (int) $series->planned,
                (int) $series->planned - (int) $series->drops, (int) $series->bonus)).'</p>';
        $participations = 0;
        foreach ($results['rows'] as $row) {
            $participations += count($row['events']);
        }
        $html .= '<p>'.S::h(Text::sprintf('COM_MATEMATE_SERIES_STATS', count($results['events']),
            count($results['rows']), $participations)).'</p>';
        if ($results['upcoming']) {
            $html .= '<h3>'.$text('DATES').'</h3><ul>';
            foreach ($results['upcoming'] as $event) {
                $html .= '<li>'.S::h(EventDetails::summary($event)).' · '.$text($event->status === 'planned' ? 'PLANNED_STATUS' : 'RUNNING')
                    .' · <a href="'.$this->url('tournament', '&id='.(int) $event->id).'">'.S::h($event->title).'</a></li>';
            }
            $html .= '</ul>';
        }
        if (!$results['rows']) {
            return $html.'<p>'.$text('EMPTY').'</p></section>';
        }
        $html .= '<div class="matemate-table-wrap"><table class="table matemate-table"><thead><tr>';
        $criteria = explode(',',$series->ranking_order??'total');
        foreach (['RANK', 'PLAYER', 'PLACEMENT', 'BONUS'] as $label) {
            $html .= '<th scope="col">'.$text($label).'</th>';
        }
        foreach ($criteria as $key) $html .= '<th scope="col">'.S::h(Text::_('COM_MATEMATE_RANK_'.strtoupper($key))).'</th>';
        $html .= '<th scope="col">'.$text('BREAKDOWN').'</th></tr></thead><tbody>';
        foreach ($results['rows'] as $playerId => $row) {
            $html .= '<tr><td>'.$row['rank'].'</td><th scope="row">'.S::h($results['names'][$playerId] ?? Text::_('COM_MATEMATE_SERIES_PLAYER'))
                .'</th><td>'.$row['placement'].'</td><td>'.$row['attendance'].'</td>';
            foreach ($criteria as $key) $html .= '<td>'.(int)$row[$key].'</td>';
            $html .= '<td><details><summary>'.$text('BREAKDOWN').'</summary><ul>';
            foreach ($results['events'] as $eventId => $event) {
                $result = $row['events'][$eventId] ?? null;
                $line = $result
                    ? Text::sprintf('COM_MATEMATE_SERIES_EVENT_POINTS', $result['rank'], $result['points'], (int) $series->bonus)
                    : Text::_('COM_MATEMATE_SERIES_ABSENT');
                $html .= '<li>'.S::h(EventDetails::summary($event).' · '.$event->title).' · '.S::h($line)
                    .($result && !$result['counted'] ? ' · '.$text('DROPPED') : '').'</li>';
            }
            $html .= '</ul></details></td></tr>';
        }
        return $html.'</tbody></table></div></section>';
    }

    private function tournament(int $id): string
    {
        $t = S::tournament($id);
        if (!$t) {
            return '<div class="matemate-empty">Turnier nicht gefunden.</div>';
        }
        $user = Factory::getApplication()->getIdentity();
        if (!(int) $t->published && ($user->guest || !$user->authorise('core.manage', 'com_matemate'))) {
            return '<div class="matemate-empty">Dieses Turnier ist nicht öffentlich freigegeben.</div>';
        }

        $this->nicknameOnly = (int)$t->nickname_only===1; $this->nameOnly = (int)$t->nickname_only===2;
        $participants = S::tournamentPlayers($id,$t);
        $this->eventAliases = Rules::eventAliases($id, $participants);
        $this->participantIndex = [];
        foreach ($participants as $participant) {
            $this->participantIndex[(int) $participant->player_id] = $participant;
        }

        $name=function(int $pid): string {
                $p=$this->participantIndex[$pid]??null;
                return $p?$this->eventPlayer($pid,$p->snapshot_first,$p->snapshot_last,$p->snapshot_nickname):'Unbekannt';
            };
        $offers=OpeningBook::commentHtml($t).PlayingDays::summary($t).EventDetails::offers($t);
        $prizes=\MateMate\Component\MateMate\Administrator\Shared\PrizeEngine::render($t,$name,false);
        if (S::isSingle($t)) {
            $html='<div class="matemate-back"><a href="'.$this->url('tournaments').'">Zur Turnierübersicht</a></div><section class="matemate-title"><h2>'.S::h($t->title).'</h2><p>'.S::h(S::formatLabel($t)).' · '.S::h(EventDetails::summary($t)).' · '.S::h(R::modeLabel($t->rating_mode)).'</p></section>'.$offers.'<h3>Teilnehmer ('.count($participants).')</h3><div class="matemate-table-wrap"><table class="matemate-table"><thead><tr><th>Spieler/-in</th><th>'.Ratings::seedLabel($t).' bei Anmeldung</th></tr></thead><tbody>';
            foreach($participants as $p) $html.='<tr><td>'.$name((int)$p->player_id).(!(int)$p->tournament_active?' <small>(pausiert)</small>':'').((int)$p->entry_round>1?' <small>(ab Runde '.(int)$p->entry_round.')</small>':'').'</td><td>'.Ratings::seedValue($t,$p).'</td></tr>';
            $allowed=(bool)$t->published&&!(int)$t->archived&&!$user->guest;
            return $html.'</tbody></table></div>'.$prizes.SingleRenderer::games($t,$name,Route::_('index.php?option=com_matemate&view=tournament&id='.$id,false),false,$allowed&&$user->authorise('matemate.report','com_matemate'),$allowed&&$user->authorise('matemate.correct','com_matemate'),$allowed&&$user->authorise('matemate.pair','com_matemate'),false);
        }

        $standings = S::standings($id);
        $rounds = S::rounds($id);
        $matches = S::matches($id);
        $isDyp = S::isDyp($t);
        $backTarget = $this->url((int) $t->archived ? 'archive' : 'tournaments');
        $html = '<div class="matemate-back"><a href="' . $backTarget . '">← Zur Turnierübersicht</a></div><section class="matemate-title"><div class="matemate-kicker">' . S::h(EventDetails::summary($t)) . ' · ' . S::h(S::formatLabel($t)) . ' · ' . S::h(R::modeLabel($t->rating_mode)) . '</div><h2>' . S::h($t->title) . '</h2><p>' . ((int) $t->archived ? 'Archiviertes Turnier' : S::h(match ($t->status) { 'completed' => 'Abgeschlossen', 'planned' => 'Geplant', default => 'Laufend' })) . '</p></section>';

        $html .= BergerSchedule::numbers($t,$name).$offers.'<section class="matemate-section"><h3>Teilnehmer (' . count($participants) . ')</h3><div class="matemate-table-wrap"><table class="matemate-table"><thead><tr><th>Spieler/-in</th><th>Tandem-ELO bei Anmeldung</th></tr></thead><tbody>';
        foreach ($participants as $p) {
            $html .= '<tr><td>' . $this->eventPlayer((int)$p->player_id, $p->snapshot_first, $p->snapshot_last, $p->snapshot_nickname) . (!(int)$p->tournament_active?' <small>(pausiert)</small>':'').((int)$p->entry_round>1?' <small>(ab Runde '.(int)$p->entry_round.')</small>':'').' </td><td>' . Ratings::seedValue($t,$p) . '</td></tr>';
        }
        if (!$participants) $html .= '<tr><td colspan="2">Noch keine Teilnehmer eingetragen.</td></tr>';
        $html .= '</tbody></table></div></section>';
        $latest = BergerSchedule::reportRound($t,$rounds);
        $open = false;
        foreach ($matches as $m) if (!$m->winner_team_id) $open = true;
        $canPair = (bool) $t->published && !(int) $t->archived && $t->status !== 'completed' && !$user->guest && $user->authorise('matemate.pair', 'com_matemate');
        $teamLabels=[];
        if ($t->format==='team_ko') foreach ($standings as $row) {
            $names=[];
            foreach ($row->players as $p) $names[]=$this->eventPlayer((int)$p->id,$p->first_name,$p->last_name,$p->nickname);
            $teamLabels[(int)$row->team_id]=implode(' + ',$names);
        }
        $html.=S::teamTree($t,$rounds,$teamLabels);
        $pairButton='';
        if ($canPair) {
            $html .= '<section class="matemate-section"><h3>Turnierleitung</h3>';
            $startProblem = !$rounds ? S::startProblem($t,count(S::activeParticipants($id)),count(S::activeTeams($id))) : null;
            if ($startProblem !== null) $html .= '<p>'.S::h($startProblem).'</p>';
            elseif ($open) $html .= '<p>Die laufende Runde muss zuerst vollständig gemeldet werden.</p>';
            elseif ($latest >= (int) $t->rounds && !(!$rounds && S::isRoundRobin($t))) $html .= '<p>Alle vorgesehenen Runden wurden ausgelost. Der Turnierabschluss erfolgt im Backend.</p>';
            else $html .= $pairButton = '<form class="matemate-report" method="post" action="' . $this->url('tournament', '&id=' . $id) . '">' . $this->token() . PlayingDays::confirmation($t) . S::teamControls($t,$rounds,$teamLabels) . '<input type="hidden" name="matemate_task" value="generate_round"><input type="hidden" name="tournament_id" value="' . $id . '"><input type="hidden" name="expected_rounds" value="' . count($rounds) . '"><button type="submit">' . ($rounds ? 'Nächste Runde auslosen' : (S::isRoundRobin($t)?Text::_('COM_MATEMATE_RR_DRAW'):'Erste Runde auslosen')) . '</button></form>';
            $html .= '</section>';
        }

        $html .= $prizes;
        $html .= RankingView::header($t);
        $config = Ranking::config($t);
        foreach ($standings as $row) {
            if ($isDyp) {
                $p = $row->player;
                $label = $this->eventPlayer((int)$p->player_id, $p->snapshot_first, $p->snapshot_last, $p->snapshot_nickname);
            } else {
                $names = [];
                foreach ($row->players as $p) {
                    $names[] = $this->eventPlayer((int)$p->id, $p->first_name, $p->last_name, $p->nickname);
                }
                $label = ($this->showTeamName(array_column($row->players, 'id')) && $row->team_name ? '<span class="matemate-team-name">' . S::h($row->team_name) . ' · </span>' : '') . implode(' + ', $names);
            }
            $adjust=[];foreach($isDyp?[(int)$row->player->player_id]:array_map(static fn($p)=>(int)$p->id,$row->players) as $pid){$p=$this->participantIndex[$pid]??null;if($p&&S::adjustmentList($p))$adjust[]=$name($pid).': '.S::h(S::adjustmentText($p, true));}
            $html .= RankingView::row($config,$row,$label,$adjust?'<br><small>Punktkorrektur: '.implode('; ',$adjust).'</small>':'');
        }
        $html .= '</tbody></table></div></section><section class="matemate-section"><h3>Paarungen und Ergebnisse</h3><p class="matemate-seat-rule"><strong>Sitzplatzwahl:</strong> Team 2 wählt zuerst (rechts), Team 1 wählt danach (links). Die Partner spielen an verschiedenen Brettern mit entgegengesetzten Farben. Die Reihenfolge der Namen legt keine Sitzplätze fest.</p>';
        $canReport = (bool) $t->published && $t->status !== 'completed' && !$user->guest && $user->authorise('matemate.report', 'com_matemate');
        $canCorrect = (bool)$t->published && $t->status !== 'completed' && !$user->guest && $user->authorise('matemate.correct','com_matemate');
        foreach ($rounds as $round) {
            $html .= '<details class="matemate-round"'.(BergerSchedule::fixed($t)||(int)$round->round_no===$latest?' open':'').'><summary>' . S::teamRoundLabel($t,(int)$round->round_no) . '</summary>';
            foreach ($matches as $m) {
                if ((int) $m->round_id !== (int) $round->id) {
                    continue;
                }
                $a = $this->teamLabel($m, true);
                $b = $this->teamLabel($m, false);
                $winner = '';
                if ($m->winner_team_id) {
                    $winner = (((int) $m->winner_team_id === (int) $m->team1_id) ? $a : $b) . ' gewinnt';
                }
                if ($m->forfeit) $winner.=' '.Text::_('COM_MATEMATE_RR_FORFEIT');
                $html .= '<article class="matemate-match"><div class="matemate-match-main"><span class="matemate-match-no">' . (int) $m->match_no . '</span><div class="matemate-match-body"><div class="matemate-team-pair"><div class="matemate-team-side"><small>Team 1 – links · wählt als Zweites</small><strong>' . $a . '</strong></div><span class="matemate-vs">gegen</span><div class="matemate-team-side"><small>Team 2 – rechts · wählt zuerst</small><strong>' . $b . '</strong></div></div><small>' . ($winner ? $winner : 'Ergebnis offen') . '</small></div></div>';
                $normalReport = $canReport && (int)$round->round_no === $latest;
                $historical = !$normalReport && $canCorrect && (int)$m->winner_team_id > 0;
                if ($normalReport || $historical) {
                    if ($historical) $html .= '<p class="small">Nachträgliche Korrektur: Bereits ausgeloste Runden bleiben unverändert.' . '</p>';
                    $current = (int) $m->winner_team_id;
                    $html .= '<form class="matemate-report matemate-result-buttons" method="post" action="' . $this->url('tournament', '&id=' . $id) . '">' . $this->token()
                        . '<input type="hidden" name="matemate_task" value="' . ($historical ? 'correct_result' : 'submit_result') . '"><input type="hidden" name="tournament_id" value="' . $id . '"><input type="hidden" name="match_id" value="' . (int) $m->id . '"><input type="hidden" name="expected_winner" value="' . $current . '">';
                    $html.=BergerSchedule::forfeitField($t,$m);
                    foreach ([(int) $m->team1_id, (int) $m->team2_id] as $side => $teamId) {
                        if ($current === $teamId && !BergerSchedule::fixed($t)) continue;
                        $label = ($current ? 'Korrigieren: ' : '') . 'Team ' . ($side + 1) . ' gewinnt';
                        $html .= '<button class="' . ($current ? 'matemate-correction' : 'matemate-winner-button') . '" type="submit" name="winner_team_id" value="' . $teamId . '">' . $label . '</button>';
                    }
                    $html .= '</form>';
                } elseif (!$m->winner_team_id && $t->status !== 'completed' && (int) $round->round_no === $latest) {
                    if ($user->guest) {
                        $return = base64_encode('index.php?option=com_matemate&view=tournament&id=' . $id);
                        $html .= '<div class="matemate-login"><a href="' . Route::_('index.php?option=com_users&view=login&return=' . urlencode($return)) . '">Anmelden, um ein Ergebnis zu melden</a></div>';
                    } else {
                        $html .= '<div class="matemate-login">Für die Ergebnismeldung fehlt die Berechtigung.</div>';
                    }
                }
                $html .= '</article>';
            }

            if ($rest=BergerSchedule::rest($t,(int)$round->round_no)) {
                $members=S::teamPlayers($rest);
                $html.='<p>'.Text::_('COM_MATEMATE_RR_REST').' · '.implode(' / ',array_map(static fn($p)=>$name((int)$p->id),$members)).' · '.Text::_('COM_MATEMATE_RR_ZERO').'</p>';
            }
            if ($isDyp) foreach (S::individualByes((int)$round->id) as $bye) {
                $html .= '<div class="matemate-bye"><strong>Freilos:</strong> '.$this->eventPlayer((int)$bye->player_id,$bye->snapshot_first,$bye->snapshot_last,$bye->snapshot_nickname).' · '.S::byeValue($t).' '.Text::_('COM_MATEMATE_RANK_POINTS').'</div>';
            }
            foreach (S::byes((int) $round->id) as $bye) {
                $html .= '<div class="matemate-bye"><strong>Freilos:</strong> ' . $this->playerListForTeam((int) $bye->team_id) . ' · '.S::byeValue($t).' '.Text::_('COM_MATEMATE_RANK_POINTS').'</div>';
            }
            $html .= '</details>';
        }
        if (!$rounds) {
            $html .= '<div class="matemate-empty">Die Paarungen erscheinen nach der Erzeugung der ersten Runde.</div>';
        }
        return $html . ($rounds?$pairButton:'') . '</section>';
    }

    private function directory(bool $ranking): string
    {
        $players = array_values(array_filter(S::players(), [PublicIdentity::class, 'listed']));
        $states = ModernRatings::states(array_column($players, 'id'));
        $html = '<p class="matemate-footnote">'.Text::_('COM_MATEMATE_PROVISIONAL_HINT').'</p>';
        foreach (($ranking ? array_keys(Ratings::LABELS) : ['openskill']) as $system) {
            if ($ranking) {
                usort($players, static fn($a, $b) => $states[$b->id][$system]['rating'] <=> $states[$a->id][$system]['rating']
                    ?: strcasecmp($a->last_name, $b->last_name) ?: strcasecmp($a->first_name, $b->first_name) ?: (int)$a->id <=> (int)$b->id);
            }
            $html .= '<section class="matemate-section"><h2>'.($ranking ? Ratings::LABELS[$system].'-Rangliste' : 'Spielerverzeichnis').'</h2>'
                .'<p>'.count($players).' Spieler · Profil durch Klick auf den Namen öffnen.</p>'
                .'<div class="matemate-table-wrap"><table class="matemate-table"><thead><tr>'.($ranking ? '<th>Platz</th>' : '')
                .'<th>Spieler/-in</th><th>Kampfname</th><th>DWZ</th><th>'.Ratings::LABELS[$system].'</th><th>'
                .($ranking ? Text::_('COM_MATEMATE_RATED_GAMES') : 'Chess960-ELO').'</th><th>Status</th></tr></thead><tbody>';
            $rank = 0;
            $previous = null;
            foreach ($players as $i=>$p) {
                $state = $states[$p->id][$system];
                if ($previous === null || (float)$state['rating'] !== $previous) $rank = $i + 1;
                $previous = (float)$state['rating'];
                $restricted = PublicIdentity::restrictedLabel($p);
                $label = $restricted === null
                    ? $this->playerAnchor((int)$p->id, trim($p->first_name.' '.$p->last_name))
                    : S::h($restricted);
                $html .= '<tr>'.($ranking ? '<td>'.$rank.'</td>' : '').'<td>'.$label
                    .'</td><td>'.($restricted === null ? S::h($p->nickname) : '–').'</td><td>'.(int)$p->dwz.'</td><td>'.Ratings::number($state)
                    .'</td><td>'.($ranking ? (int)$state['played'] : Ratings::number($states[$p->id]['glicko2']))
                    .'</td><td>'.((int)$p->active ? 'Aktiv' : 'Inaktiv').'</td></tr>';
            }
            if (!$players) $html .= '<tr><td colspan="'.($ranking ? 7 : 6).'">Noch keine Spieler vorhanden.</td></tr>';
            $html .= '</tbody></table></div></section>';
        }
        return $html;
    }

    private function player(int $id): string
    {
        $p = S::player($id);
        if (!$p || PublicIdentity::restrictedLabel($p) !== null) {
            return '<div class="matemate-empty">Spieler/-in nicht gefunden.</div>';
        }
        $history = S::playerTournamentHistory($id, true);
        $rating = S::ratingHistory($id);
        $states = ModernRatings::states([$id])[$id];
        $modelHistory = ModernRatings::history($id, true);
        $deltas = [];
        foreach ($modelHistory as $event) {
            if (!$event->tournament_id) continue;
            $deltas[$event->tournament_id][$event->system] = Ratings::change(
                json_decode($event->before_state,true)['rating'], json_decode($event->after_state,true)['rating']);
        }
        $stats = S::playerRatingStats($p);
        $name = trim($p->first_name . ' ' . $p->last_name);
        $initials = mb_strtoupper(mb_substr($p->first_name, 0, 1) . mb_substr($p->last_name, 0, 1));
        $html = '<div class="matemate-back"><a href="' . $this->url('tournaments') . '">← Zur Turnierübersicht</a></div><section class="matemate-profile"><div class="matemate-profile-head"><div class="matemate-avatar">' . S::h($initials) . '</div><div><div class="matemate-kicker">Spielerprofil</div><h2>' . S::h($name) . '</h2>' . ($p->nickname ? '<p>Kampfname: ' . S::h($p->nickname) . '</p>' : '') . '</div></div><div class="matemate-ratings"><div><span>DWZ</span><strong>' . (int) $p->dwz . '</strong></div><div><span>Chess960-ELO</span><strong>' . Ratings::number($states['glicko2']) . '</strong></div><div><span>Aktuelle Tandem-ELO</span><strong>' . Ratings::number($states['openskill']) . '</strong></div>';
        foreach (['Klassik-ELO'=>'elo','Rapid-ELO'=>'rapid_elo','Blitz-ELO'=>'blitz_elo'] as $label=>$field) {
            $html.='<div><span>'.S::h($label).'</span><strong>'.((int)($p->$field??0)?:'–').'</strong></div>';
        }
        foreach (['Höchste Tandem-ELO'=>R::display($stats['peak']), 'Gewertete Begegnungen (Tandem)'=>$stats['played'], 'Siege (gewertet, Tandem)'=>$stats['wins'], 'Niederlagen (gewertet, Tandem)'=>$stats['losses']] as $label=>$value) {
            $html .= '<div><span>' . S::h($label) . '</span><strong>' . S::h($value) . '</strong></div>';
        }
        $html .= '</div><p class="matemate-footnote">Die Tandem-ELO-Statistik umfasst alle abgeschlossenen gewerteten Tandembegegnungen, auch aus nicht veröffentlichten Turnieren. Freilose zählen nicht. '.Text::_('COM_MATEMATE_PROVISIONAL_HINT').'</p></section>';
        $html .= Ratings::profile($states, $modelHistory, true);
        $html .= PlayerStatsRenderer::render(S::playerGameStats($id,true),true);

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
            $html .= '<section class="matemate-section"><h3>Tandem-ELO-Verlauf</h3><div class="matemate-chart"><svg viewBox="0 0 300 100" role="img" aria-label="Grafik des Tandem-ELO-Verlaufs"><polyline points="' . S::h(implode(' ', $points)) . '" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"/></svg></div></section>';
        }

        $html .= '<section class="matemate-section"><h3>Turnierhistorie</h3><div class="matemate-table-wrap"><table class="matemate-table"><thead><tr><th>Turnier</th><th>Datum</th><th>Disziplin</th><th>Platzierung</th><th>Punkte</th><th>Interne ELO-Änderung</th><th>Mitspieler</th><th>Status</th></tr></thead><tbody>';
        foreach ($history as $h) {
            $this->nicknameOnly = (int)$h->nickname_only===1; $this->nameOnly = (int)$h->nickname_only===2;
            $participants = S::tournamentPlayers((int) $h->tournament_id);
            $this->participantIndex = array_column($participants, null, 'player_id');
            $this->eventAliases = Rules::eventAliases((int) $h->tournament_id, $participants);
            $single=S::isSingle($h);
            $discipline=$single?(SingleEngine::DISCIPLINES[$h->discipline??'classic']??'Schach'):'Tandem';
            if ($single && ($h->discipline??'')!=='960') {
                $delta='Keine interne Wertung';
            } elseif ($h->rating_mode==='unrated') {
                $delta=$single?'Chess960-ELO: ungewertet':'Tandem: ungewertet';
            } else {
                $system=$single?'glicko2':'openskill';
                $change=$deltas[$h->tournament_id][$system]??null;
                if ($change===null && !$single && $h->elo_change!==null) {
                    $change=$h->elo_before!==null && $h->elo_after!==null
                        ? Ratings::change($h->elo_before,$h->elo_after) : R::displayDelta((float)$h->elo_change);
                }
                $delta=Ratings::LABELS[$system].': '.($change??'–');
            }
            $partners = S::playerPartnersInTournament((int) $h->tournament_id, $id);
            $partnerLabels = [];
            foreach ($partners as $partner) {
                $partnerLabels[] = $this->eventPlayer((int)$partner->player_id, $partner->name, '', $partner->nickname) . ($partner->rounds_played > 1 ? ' <small>(' . (int) $partner->rounds_played . ' Runden)</small>' : '');
            }
            $html .= '<tr><td><a href="' . $this->url('tournament', '&id=' . (int) $h->tournament_id) . '">' . S::h($h->title) . '</a></td><td>' . S::h(EventDetails::summary($h)) . '</td><td>'.S::h($discipline).(!empty($h->gameFacts)?\MateMate\Component\MateMate\Administrator\Shared\GameFacts::history($h->gameFacts,$id):'').'</td><td>' . ($h->rank ? (int) $h->rank . '. Platz' : '–') . '</td><td>'.S::h($h->points??'–').'</td><td>' . S::h($delta) . '</td><td>' . ($partnerLabels ? implode(', ', $partnerLabels) : '–') . '</td><td>' . ((int) $h->archived ? 'Archiviert' : 'Aktuell') . '</td></tr>';
        }
        if (!$history) {
            $html .= '<tr><td colspan="8">Für diese Person liegen noch keine veröffentlichten Turnierteilnahmen vor.</td></tr>';
        }
        $html .= '</tbody></table></div><p class="matemate-footnote">Archivierte, veröffentlichte Turniere bleiben hier dauerhaft sichtbar. Nicht veröffentlichte Turniere bleiben privat.</p></section>';

        $html .= '<section class="matemate-section"><h3>Tandem-ELO-Wertungsänderungen</h3><div class="matemate-table-wrap"><table class="matemate-table"><thead><tr><th>Datum</th><th>Anlass</th><th>Vorher</th><th>Änderung</th><th>Nachher</th></tr></thead><tbody>';
        foreach (array_reverse($rating) as $r) {
            $cause = $r->tournament_id ? ($r->tournament_title ?: 'Tandemturnier').' · '.match($r->rating_mode) {
                'openskill'=>'OpenSkill', 'auto'=>'ELO (K automatisch)', default=>'ELO (K fest)',
            } : 'Manuelle Korrektur';
            $html .= '<tr><td>' . S::h(date('d.m.Y', strtotime($r->created))) . '</td><td>' . S::h($cause) . '</td><td>' . R::display((float) $r->value_before) . '</td><td>' . R::displayDelta((float) $r->change_value) . '</td><td>' . R::display((float) $r->value_after) . '</td></tr>';
        }
        if (!$rating) {
            $html .= '<tr><td colspan="5">Noch keine Wertungsänderungen protokolliert.</td></tr>';
        }
        return $html . '</tbody></table></div></section>';
    }
}
