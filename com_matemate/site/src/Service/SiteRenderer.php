<?php
namespace MateMate\Component\MateMate\Site\Service;

\defined('_JEXEC') or die;

use MateMate\Component\MateMate\Administrator\Shared\AgeClass;
use MateMate\Component\MateMate\Administrator\Shared\PlayerSearch;
use MateMate\Component\MateMate\Administrator\Shared\BergerSchedule;
use MateMate\Component\MateMate\Administrator\Shared\PlayingDays;
use Joomla\CMS\Factory;
use MateMate\Component\MateMate\Administrator\Shared\EventDocument;
use MateMate\Component\MateMate\Administrator\Shared\Rights;
use MateMate\Component\MateMate\Administrator\Shared\Ranking;
use MateMate\Component\MateMate\Administrator\Shared\DrawScores;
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
use MateMate\Component\MateMate\Administrator\Shared\RatingTimeline;
use MateMate\Component\MateMate\Administrator\Shared\ModernRatings;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules as Rules;
use MateMate\Component\MateMate\Administrator\Shared\SingleRenderer;
use MateMate\Component\MateMate\Administrator\Shared\ReleaseInfo;
use MateMate\Component\MateMate\Administrator\Shared\PlayerStatsRenderer;
use MateMate\Component\MateMate\Administrator\Shared\SingleEngine;

require_once __DIR__.'/Presentation.php';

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

    private function playerAnchor(int $id, string $label, object $player): string
    {
        if (!PublicIdentity::visible($player)) return S::h($label);
        return '<a href="' . $this->url('player', '&id=' . $id) . '">' . S::h($label) . '</a>';
    }

    private function eventPlayer(int $id, string $first, string $last, string $nickname): string
    {
        $participant = $this->participantIndex[$id] ?? null;
        if (!$participant) return '–';
        $restricted = PublicIdentity::restrictedLabel($participant);
        if ($restricted !== null) return S::h($restricted);
        if ($this->nameOnly) return $this->playerAnchor($id, trim($first.' '.$last),$participant);
        $nickname = $this->eventAliases[$id] ?? trim($nickname);
        if ($this->nicknameOnly) return S::h($nickname !== '' ? $nickname : 'Spieler/-in #' . $id);
        return $this->playerAnchor($id, trim($first.' '.$last).($nickname !== '' ? ' ('.$nickname.')' : ''),$participant);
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

    private function teamLabel(object $match, bool $first,object $round,bool $isDyp): string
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
            $labels[] = $this->eventPlayer($id, $p->snapshot_first, $p->snapshot_last, $p->snapshot_nickname)
                .($isDyp?DrawScores::label($round,$id):'');
        }
        $teamName = trim((string) ($first ? ($match->team1_name ?? '') : ($match->team2_name ?? '')));
        return ($this->showTeamName($ids) && $teamName !== '' ? '<span class="matemate-team-name">' . S::h($teamName) . ' · </span>' : '') . implode(' + ', $labels)
            .($isDyp?'':DrawScores::label($round,(int)($first?$match->team1_id:$match->team2_id)));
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
        $showCalendar=!class_exists(\Joomla\CMS\Component\ComponentHelper::class) ||
            \Joomla\CMS\Component\ComponentHelper::getParams('com_matemate')->get('calendar_tab',1);
        $links=[];
        if ($showCalendar) $links['calendar']=Text::_('COM_MATEMATE_CLUB_CALENDAR');
        $user=Factory::getApplication()->getIdentity();
        if (method_exists(Rights::class,'teamAccess') && Rights::teamAccess($user)) $links['squads']=Text::_('COM_MATEMATE_SQUADS');
        $links+=$this->overviewLabels();
        $links['clubteams']=Text::_('COM_MATEMATE_PUBLIC_TEAM_LIST');
        $links['players']=Text::_('COM_MATEMATE_PROFILE_DIRECTORY');
        $links['ranking']='ELO · '.Text::_('COM_MATEMATE_PROFILE_RANKING');
        if (Rules::canFrontendManage($user)) $links['manage']=Text::_('COM_MATEMATE_NAV_DIRECTOR');
        $body = match ($view) {
            'clubteams','clubteam'=>\MateMate\Component\MateMate\Administrator\Shared\PublicSquads::render($view==='clubteams',$id),
            'squads'=>\MateMate\Component\MateMate\Administrator\Shared\Squads::render(),
            'calendar' => \MateMate\Component\MateMate\Administrator\Shared\ClubCalendar::site(),
            'tournament' => $this->tournament($id),
            'series' => $this->series($id),
            'serieslist', 'seriesarchive', 'runningseries' => $this->seriesList($view),
            'manage' => $this->management($id),
            'player' => $this->player($id),
            'players' => $this->directory(false),
            'ranking' => $this->directory(true),
            'archive' => $this->tournaments(true),
            default => $this->tournaments(),
        };

        return '<div class="matemate-public container">'.Branding::frontend('header').'<header class="matemate-head"><h1>'.S::h(Text::_('COM_MATEMATE_PUBLIC_TITLE')).'</h1>'.$this->navigation('nav',$links).'</header>' . $body . Branding::frontend('footer').'</div>';
    }

    private function management(int $id): string
    {
        $user=Factory::getApplication()->getIdentity();
        $controls=Presentation::controls($user,$id);
        if ($controls!=='' && (!Rules::canFrontendManage($user) || S::tournament($id)->status==='completed')) return $controls;
        return (new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer())->renderManagement($id,$controls);
    }

    private function overviewTabs(string $active): string
    {
        return $this->navigation('tabs',$this->overviewLabels(),$active);
    }

    private function overviewLabels(): array
    {
        return ['tournaments' => Text::_('COM_MATEMATE_NAV_CURRENT'), 'archive' => Text::_('COM_MATEMATE_COMPLETED_EVENTS'),
            'serieslist' => Text::_('COM_MATEMATE_SERIES_CURRENT'), 'seriesarchive' => Text::_('COM_MATEMATE_SERIES_ARCHIVED')];
    }

    private function navigation(string $area,array $labels,string $active=''): string
    {
        $app=Factory::getApplication();
        if (method_exists($app,'getMenu')) {
            $item=$app->getMenu()?->getActive();
            if (($item->component??'')==='com_matemate' && $item->getParams()->get('mm_hide_navigation',0)) return '';
        }
        $params=class_exists(\Joomla\CMS\Component\ComponentHelper::class)
            ? \Joomla\CMS\Component\ComponentHelper::getParams('com_matemate') : null;
        $mode=$params?->get($area.'_mode','auto');
        if ($mode==='off') return '';
        if ($mode==='custom') {
            $selected=(array)$params->get($area.'_items',[]);
            $labels=array_filter($labels,static fn($key)=>in_array($key,$selected,true),ARRAY_FILTER_USE_KEY);
        }
        if (!$labels) return '';
        $html=$area==='tabs'?'<nav class="matemate-tabs">':'<nav>';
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
            return $html . '<div class="matemate-empty">' . S::h(Text::_($archived?'COM_MATEMATE_NAV_NO_PAST':'COM_MATEMATE_NAV_NO_CURRENT')) . '</div>';
        }

        $html .= '<div class="matemate-grid">';
        foreach ($rows as $t) {
            $date = EventDetails::overviewSummary($t);
            $status = (int) $t->archived ? S::h(Text::_('COM_MATEMATE_NAV_ARCHIVED')) : S::h(Text::_(match ($t->status) { 'completed' => 'COM_MATEMATE_NAV_DONE', 'planned' => 'COM_MATEMATE_SERIES_PLANNED_STATUS', default => 'COM_MATEMATE_SERIES_RUNNING' }));
            $link = $this->url('tournament', '&id=' . (int) $t->id);
            $html .= '<article class="matemate-card"><div class="matemate-card-meta">' . S::h($date) . ' · ' . S::h(S::formatLabel($t,true)) . ' · ' . S::h(Text::_('COM_MATEMATE_NAV_'.strtoupper($t->rating_mode))) . '</div><h2><a href="' . $link . '">' . S::h($t->title) . '</a> '.$this->announcement((int)$t->id,true).'</h2><div class="matemate-card-foot"><span>' . $status . '</span><a href="' . $link . '">'.S::h(Text::_('COM_MATEMATE_NAV_OPEN')).' →</a></div></article>';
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
        foreach (array_merge($results['upcoming'],$results['events']) as $event) {
            foreach ($event->openings??[] as $round=>$board) {
                $html.='<details><summary>'.S::h($event->title).' · '.(int)$round.' · '.S::h($board['title']).'</summary>'
                    .\MateMate\Component\MateMate\Administrator\Shared\OpeningDisplay::figure($board).'</details>';
            }
            if (($event->discipline??'')!=='960') continue;
            foreach ($event->positions??[] as $round=>$number) {
                $html.='<details><summary>'.S::h($event->title).' · Chess960 · '.(int)$round.'</summary>'
                    .\MateMate\Component\MateMate\Administrator\Shared\Chess960::figure($number).'</details>';
            }
        }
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
            $html .= '<th scope="col">'.($label==='PLAYER' && !empty($results['team_unit'])?'Team':$text($label)).'</th>';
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

    private function announcement(int $id,bool $icon=false): string
    {
        if (class_exists(EventDocument::class) && !empty(Rights::youth()['private']) && Rights::youthEvent($id)) return '';
        return class_exists(EventDocument::class)?EventDocument::link('tournament',$id,
            $this->url('tournament','&id='.$id.'&format=raw&pdf=1'),$icon):'';
    }

    private function tournament(int $id): string
    {
        $t = S::tournament($id);
        if (!$t) {
            return '<div class="matemate-empty">Turnier nicht gefunden.</div>';
        }
        $user = Factory::getApplication()->getIdentity();
        $can=static fn($code)=>!Rights::configured() || Rights::allows($user,$code,['tournament'=>$id]);
        if (!(int) $t->published && (!$can('C01') || $user->guest || !$user->authorise('core.manage', 'com_matemate'))) {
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
        $paper='';
        if($t->published && Rights::allows($user,'K01',['public'=>true])){
            Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
                'com_matemate.print','com_matemate/print.js',['version'=>'auto'],['defer'=>true]);
            $paper='<button class="btn btn-outline-secondary" data-event-print type="button">'.S::h(Text::_('COM_MATEMATE_EVENT_PRINT')).'</button>';
        }
        if (class_exists(\MateMate\Component\MateMate\Administrator\Shared\SignupDesk::class)
            && !$t->archived && $t->status!=='completed' && !Rights::youthEvent($id))
            $paper.=\MateMate\Component\MateMate\Administrator\Shared\SignupDesk::listing('tournament',$id);
        if ($t->format==='team_boards') {
            if (!empty(Rights::youth()['private']) && Rights::youthEvent($id)) return '';
            $state=json_decode($t->rotation_config,true,64,JSON_THROW_ON_ERROR);
            $html='<h2>'.S::h($t->title).'</h2>'.$this->announcement($id).'<p>'.S::h(EventDetails::summary($t)).'</p>'.$paper
                .\MateMate\Component\MateMate\Administrator\Shared\Venues::html($t).EventDetails::contacts($t)
                .OpeningBook::commentHtml($t).PlayingDays::summary($t).EventDetails::offers($t);
            $participantsById=$this->participantIndex;
            $safeName=fn($pid)=>isset($participantsById[$pid])
                ?(PublicIdentity::restrictedLabel($participantsById[$pid])??($this->nicknameOnly ? ($this->eventAliases[$pid]??'–') : trim($participantsById[$pid]->snapshot_first.' '.$participantsById[$pid]->snapshot_last))):'–';
            if ($state['teams']) {
                $show=\MateMate\Component\MateMate\Administrator\Shared\AliasBook::showRoster($id);
                $html.='<ul class="mm-public-rosters">';
                foreach ($state['teams'] as $team) {
                    $html.='<li><strong>'.S::h($team['name']).'</strong>'.($show?' · '.S::h(implode(', ',array_map($safeName,$team['ids']))):'').'</li>';
                }
                $html.='</ul>';
            }
            foreach (\MateMate\Component\MateMate\Administrator\Shared\TeamState::panels($state,$safeName,true) as $panel) {
                $html.='<div class="matemate-table-wrap"><table class="matemate-table"><caption>'.S::h($panel['title']).'</caption><thead><tr>';
                foreach ($panel['head'] as $label) $html.='<th>'.S::h($label).'</th>';
                $html.='</tr></thead><tbody>';
                foreach ($panel['rows'] as $row) {
                    $html.='<tr>';
                    foreach ($row as $value) $html.='<td>'.S::h($value).'</td>';
                    $html.='</tr>';
                }
                $html.='</tbody></table></div>';
            }
            return $html;
        }
        $status=static fn($p)=>\MateMate\Component\MateMate\Administrator\Shared\Withdrawal::state($t,(int)$p->player_id)
            ?'<small>'.S::h(Text::_('COM_MATEMATE_EVENT_OUT')).'</small>':(!(int)$p->tournament_active?' <small>(pausiert)</small>':'');
        $offers=$paper.\MateMate\Component\MateMate\Administrator\Shared\Venues::html($t).EventDetails::contacts($t).OpeningBook::commentHtml($t).PlayingDays::summary($t).EventDetails::offers($t);
        $prizes=\MateMate\Component\MateMate\Administrator\Shared\PrizeEngine::render($t,$name,false);
        if (S::isSingle($t)) {
            $html='<div class="matemate-back"><a href="'.$this->url('tournaments').'">Zur Turnierübersicht</a></div><section class="matemate-title"><h2>'.S::h($t->title).'</h2>'.$this->announcement($id).'<p>'.S::h(S::formatLabel($t,true)).' · '.S::h(EventDetails::summary($t)).' · '.S::h(Text::_('COM_MATEMATE_NAV_'.strtoupper($t->rating_mode))).'</p></section>'.$offers.'<h3>Teilnehmer ('.count($participants).')</h3><div class="matemate-table-wrap"><table class="matemate-table"><thead><tr><th>Spieler/-in</th><th>'.Ratings::seedLabel($t).' bei Anmeldung</th></tr></thead><tbody>';
            foreach($participants as $p) $html.='<tr><td>'.$name((int)$p->player_id).$status($p).((int)$p->entry_round>1?' <small>(ab Runde '.(int)$p->entry_round.')</small>':'').'</td><td>'.Ratings::seedValue($t,$p).'</td></tr>';
            $allowed=(bool)$t->published&&!(int)$t->archived&&!$user->guest;
            return $html.'</tbody></table></div>'.$prizes.SingleRenderer::games($t,$name,Route::_('index.php?option=com_matemate&view=tournament&id='.$id,false),false,$allowed&&$can('E08')&&$can('E09')&&Rights::sport($user,'matemate.report'),$allowed&&$can('E09')&&Rights::sport($user,'matemate.correct'),$allowed&&$can('E02')&&Rights::sport($user,'matemate.pair'),false);
        }

        $standings = S::standings($id);
        $rounds = S::visibleRounds($id);
        $visible=array_column($rounds,null,'id');
        $matches = array_values(array_filter(S::matches($id),static fn($m)=>isset($visible[$m->round_id])));
        $isDyp = S::isDyp($t);
        $backTarget = $this->url((int) $t->archived ? 'archive' : 'tournaments');
        $html = '<div class="matemate-back"><a href="' . $backTarget . '">← Zur Turnierübersicht</a></div><section class="matemate-title"><div class="matemate-kicker">' . S::h(EventDetails::summary($t)) . ' · ' . S::h(S::formatLabel($t,true)) . ' · ' . S::h(Text::_('COM_MATEMATE_NAV_'.strtoupper($t->rating_mode))) . '</div><h2>' . S::h($t->title) . '</h2>'.$this->announcement($id).'<p>' . ((int) $t->archived ? 'Archiviertes Turnier' : S::h(match ($t->status) { 'completed' => 'Abgeschlossen', 'planned' => 'Geplant', default => 'Laufend' })) . '</p></section>';

        $html .= ($rounds?BergerSchedule::numbers($t,$name):'').$offers.'<section class="matemate-section"><h3>Teilnehmer (' . count($participants) . ')</h3><div class="matemate-table-wrap"><table class="matemate-table"><thead><tr><th>Spieler/-in</th><th>'.Ratings::seedLabel($t).' bei Anmeldung</th></tr></thead><tbody>';
        foreach ($participants as $p) {
            $html .= '<tr><td>' . $this->eventPlayer((int)$p->player_id, $p->snapshot_first, $p->snapshot_last, $p->snapshot_nickname) . $status($p).((int)$p->entry_round>1?' <small>(ab Runde '.(int)$p->entry_round.')</small>':'').' </td><td>' . Ratings::seedValue($t,$p) . '</td></tr>';
        }
        if (!$participants) $html .= '<tr><td colspan="2">Noch keine Teilnehmer eingetragen.</td></tr>';
        $html .= '</tbody></table></div></section>';
        $latest = BergerSchedule::reportRound($t,$rounds);
        $open = false;
        foreach ($matches as $m) if (!$m->winner_team_id) $open = true;
        $canPair = $can('E02') && (bool) $t->published && !(int) $t->archived && $t->status !== 'completed' && !$user->guest && Rights::sport($user,'matemate.pair');
        $teamLabels=[];
        if ($t->format==='team_ko') foreach ($standings as $row) {
            $names=[];
            foreach ($row->players as $p) $names[]=$this->eventPlayer((int)$p->id,$p->first_name,$p->last_name,$p->nickname);
            $teamLabels[(int)$row->team_id]=implode(' + ',$names);
        }
        $html.=S::teamTree($t,$rounds,$teamLabels);
        $pairButton='';
        if ($canPair) {
            $html .= '<section class="matemate-section"><h3>'.S::h(Text::_('COM_MATEMATE_NAV_DIRECTOR')).'</h3>';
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
        if ($rounds) $html.='<p class="small">'.Text::_('COM_MATEMATE_DRAW_NOTE').'</p>';
        $canReport = $can('E08') && (bool) $t->published && $t->status !== 'completed' && !$user->guest && Rights::sport($user,'matemate.report');
        $canCorrect = $can('E09') && (bool)$t->published && $t->status !== 'completed' && !$user->guest && Rights::sport($user,'matemate.correct');
        foreach ($rounds as $round) {
            $html .= '<details class="matemate-round"'.(BergerSchedule::fixed($t)||(int)$round->round_no===$latest?' open':'').'><summary>' . S::teamRoundLabel($t,(int)$round->round_no) . '</summary>';
            foreach ($matches as $m) {
                if ((int) $m->round_id !== (int) $round->id) {
                    continue;
                }
                $a = $this->teamLabel($m, true,$round,$isDyp);
                $b = $this->teamLabel($m, false,$round,$isDyp);
                $winner = '';
                if ($m->winner_team_id) {
                    $winner = (((int) $m->winner_team_id === (int) $m->team1_id) ? $a : $b) . ' gewinnt';
                }
                if ($m->forfeit) $winner.=' '.Text::_('COM_MATEMATE_RR_FORFEIT');
                $html .= '<article class="matemate-match"><div class="matemate-match-main"><span class="matemate-match-no">' . (int) $m->match_no . '</span><div class="matemate-match-body"><div class="matemate-team-pair"><div class="matemate-team-side"><small>Team 1 – links · wählt als Zweites</small><strong>' . $a . '</strong></div><span class="matemate-vs">gegen</span><div class="matemate-team-side"><small>Team 2 – rechts · wählt zuerst</small><strong>' . $b . '</strong></div></div><small>' . ($winner ? $winner : 'Ergebnis offen') . '</small>'.DrawScores::details($m,$this->participantIndex).'</div></div>';
                $normalReport = $canReport && (!$m->winner_team_id || $can('E09')) && (int)$round->round_no === $latest;
                $historical = !$normalReport && $canCorrect && (int)$m->winner_team_id > 0;
                if (($round->phase??'')!=='confirmed' && ($normalReport || $historical)) {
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
                $html .= '<div class="matemate-bye"><strong>Freilos:</strong> '.$this->eventPlayer((int)$bye->player_id,$bye->snapshot_first,$bye->snapshot_last,$bye->snapshot_nickname).DrawScores::label($round,(int)$bye->player_id).' · '.S::byeValue($t).' '.Text::_('COM_MATEMATE_RANK_POINTS').'</div>';
            }
            foreach (S::byes((int) $round->id) as $bye) {
                $html .= '<div class="matemate-bye"><strong>Freilos:</strong> ' . $this->playerListForTeam((int) $bye->team_id) . DrawScores::label($round,(int)$bye->team_id) . ' · '.S::byeValue($t).' '.Text::_('COM_MATEMATE_RANK_POINTS').'</div>';
            }
            $html .= '</details>';
        }
        if (!$rounds) {
            $html .= '<div class="matemate-empty">Die Paarungen erscheinen nach der Erzeugung der ersten Runde.</div>';
        }
        return $html . ($rounds?$pairButton:'') . '</section>';
    }

    private function directoryFilters(bool $ranking, array $players): array
    {
        $input = Factory::getApplication()->getInput();
        $view = $ranking ? 'ranking' : 'players';
        $year = AgeClass::year();
        $options = [];
        if ($ranking) {
            $clubs = [];
            foreach ($players as $p) {
                if (!PublicIdentity::visible($p) || PublicIdentity::restrictedLabel($p)!==null) continue;
                $club = trim($p->club ?? '');
                if ($club!=='') $clubs[$club] = $club;
            }
            natcasesort($clubs);
            $options = [
                'club'=>$clubs,
                'age'=>AgeClass::options($year)+['adult'=>'19–59','unknown'=>Text::_('COM_MATEMATE_DIRECTORY_UNKNOWN')],
                'gender'=>['f'=>Text::_('COM_MATEMATE_PROFILE_F'),'m'=>Text::_('COM_MATEMATE_PROFILE_M'),'d'=>Text::_('COM_MATEMATE_PROFILE_D')],
            ];
        }
        $query = trim(mb_substr($input->getString('mm_q',''),0,100));
        $html = '<form method="get" data-mm-directory class="d-flex flex-wrap gap-2 align-items-end mb-3">'
            .'<input type="hidden" name="option" value="com_matemate"><input type="hidden" name="view" value="'.$view.'">';
        foreach (['Itemid','lang'] as $name) {
            if ($value=$input->getCmd($name)) $html .= '<input type="hidden" name="'.$name.'" value="'.S::h($value).'">';
        }
        $html .= '<label class="mw-100">'.Text::_('COM_MATEMATE_DIRECTORY_SEARCH')
            .'<input class="form-control" type="search" name="mm_q" maxlength="100" value="'.S::h($query).'"></label>';
        $filters = [];
        foreach ($options as $key=>$items) {
            $value = $input->getString('mm_'.$key,'');
            if ($key==='age' && $value==='senior') $value='s60';
            $filters[$key] = isset($items[$value]) ? $value : '';
            $html .= '<label class="mw-100">'.Text::_('COM_MATEMATE_PROFILE_'.strtoupper($key))
                .'<select class="form-select" name="mm_'.$key.'"><option value="">'.Text::_('COM_MATEMATE_PROFILE_ALL').'</option>';
            foreach ($items as $id=>$item) {
                $html .= '<option value="'.S::h($id).'"'.($filters[$key]===(string)$id?' selected':'').'>'.S::h($item).'</option>';
            }
            $html .= '</select></label>';
        }
        $regular = $ranking && $input->getInt('mm_regular')===1;
        if ($ranking) {
            $html .= '<label><input type="checkbox" name="mm_regular" value="1"'.($regular?' checked':'').'> '.Text::_('COM_MATEMATE_PROFILE_REGULAR').'</label>';
        }
        $html .= '<button class="btn btn-primary">'.Text::_('COM_MATEMATE_PROFILE_FILTER').'</button>'
            .'<a data-mm-reset class="btn btn-secondary" href="'.$this->url($view).'">'.Text::_('COM_MATEMATE_DIRECTORY_RESET').'</a></form>'
            .'<div role="status" data-mm-status data-error="'.S::h(Text::_('COM_MATEMATE_DIRECTORY_ERROR')).'"></div>';
        if (array_filter($filters,'strlen')) {
            $players = array_filter($players,static function($p)use($filters,$year){
                if (!PublicIdentity::visible($p) || PublicIdentity::restrictedLabel($p)!==null) return false;
                if ($filters['club']!=='' && trim($p->club??'')!==$filters['club']) return false;
                if ($filters['gender']!=='' && ($p->gender??'')!==$filters['gender']) return false;
                return $filters['age']==='' || AgeClass::matches((int)($p->birth_year??0),$year,$filters['age']);
            });
        }
        $matches = null;
        if ($query!=='') {
            $terms = preg_split('/\s+/u',PlayerSearch::fold($query),-1,PREG_SPLIT_NO_EMPTY);
            $matches = static function($p)use($terms){
                $visible = PublicIdentity::restrictedLabel($p) ?? ($p->first_name.' '.$p->last_name.' '.$p->nickname);
                $name = PlayerSearch::fold($visible);
                return array_all($terms,static fn($term)=>str_contains($name,$term));
            };
        }
        $params = array_filter(['q'=>$query,'regular'=>(int)$regular]+$filters,static fn($value)=>$value!=='' && $value!==0);
        return [$html,$players,$regular,$matches,$params ? '&mm_'.http_build_query($params,'','&mm_',PHP_QUERY_RFC3986) : ''];
    }

    private function directory(bool $ranking): string
    {
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'com_matemate.directory', 'com_matemate/directory.js', ['version'=>'auto'], ['defer'=>true]
        );
        $input = Factory::getApplication()->getInput();
        $players = array_filter(S::players(), static fn($p)=>PublicIdentity::visible($p,$ranking));
        // Ranking permission alone does not grant alias search or profile filters.
        if ($ranking) {
            foreach ($players as $key=>$player) {
                if (!PublicIdentity::visible($player)) {
                    $players[$key] = clone $player;
                    $players[$key]->nickname = '';
                }
            }
        }
        [$form,$players,$regular,$matches,$params] = $this->directoryFilters($ranking,$players);
        if (!$ranking && $matches) $players = array_filter($players,$matches);
        $html = '<p class="matemate-footnote">'.Text::_('COM_MATEMATE_PROVISIONAL_HINT').'</p>'.$form;
        if ($ranking) $html .= '<p>'.Text::_('COM_MATEMATE_PROFILE_ORDER').'</p>';
        $html .= '<div data-mm-results>';
        $states = ModernRatings::states(array_column($players,'id'));
        $labels = [
            'name'=>Text::_('COM_MATEMATE_PROFILE_NAME'),'nickname'=>Text::_('COM_MATEMATE_PROFILE_ALIAS'),
            'dwz'=>'DWZ','openskill'=>'Tandem-ELO','glicko2'=>'Chess960-ELO',
            'elo'=>Text::_('COM_MATEMATE_PROFILE_CLASSIC'),'rapid_elo'=>'Rapid-ELO','blitz_elo'=>'Blitz-ELO',
            'played'=>Text::_('COM_MATEMATE_RATED_GAMES'),'active'=>Text::_('COM_MATEMATE_PROFILE_STATUS'),
        ];
        $ratings = ['dwz','openskill','glicko2','elo','rapid_elo','blitz_elo'];
        $sort = (string) $input->getCmd('mm_sort', '');
        if ($ranking ? !in_array($sort,['name','nickname','rating','dwz','played','active'],true)
            : (!isset($labels[$sort]) || $sort==='played')) $sort='';
        $ascending = $input->getCmd('mm_dir')==='asc';
        $values = [];
        foreach ($players as $p) {
            $restricted = PublicIdentity::restrictedLabel($p);
            $values[$p->id] = [
                'name'=>$restricted===null ? PlayerSearch::fold($p->last_name)."\0".PlayerSearch::fold($p->first_name) : PlayerSearch::fold($restricted),
                'nickname'=>$restricted===null?PlayerSearch::fold((string)$p->nickname):'',
                'active'=>(int)$p->active,
            ];
            foreach ($ratings as $field) {
                $values[$p->id][$field] = isset(Ratings::LABELS[$field])
                    ? (int)round($states[$p->id][$field]['rating']) : ((int)($p->$field??0) ?: null);
            }
        }
        foreach ($ranking ? array_keys(Ratings::LABELS) : [null] as $system) {
            $rows = $regular ? array_filter($players,static fn($p)=>!$states[$p->id][$system]['provisional']) : $players;
            $order = $ranking ? [$system,'dwz'] : $ratings;
            $columns = array_merge(['name','nickname'],$order,$ranking?['played']:[],['active']);
            $keys = array_fill_keys($order,-1)+['name'=>1];
            if ($sort==='played') {
                foreach ($rows as $p) $values[$p->id]['played'] = (int)$states[$p->id][$system]['played'];
            }
            $compare = static function($a,$b)use(&$keys,$values){
                foreach ($keys as $key=>$direction) {
                    $x=$values[$a->id][$key]; $y=$values[$b->id][$key];
                    if (($x===null)!==($y===null)) return $x===null?1:-1;
                    $cmp = is_string($x) ? strcmp($x,(string)$y) : ($x<=>$y);
                    if ($cmp) return $direction*$cmp;
                }
                return (int)$a->id <=> (int)$b->id;
            };
            // Name lookup preserves the place within the selected cohort.
            if ($ranking) {
                usort($rows,$compare);
                $places = array_flip(array_column($rows,'id'));
                if ($matches) $rows = array_filter($rows,$matches);
            }
            if ($sort!=='') $keys = [($sort==='rating'?$system:$sort)=>$ascending?1:-1]+$keys;
            if (!$ranking || $sort!=='') usort($rows,$compare);
            $html .= '<section class="matemate-section"><h2>'.($ranking ? $labels[$system].' · '.Text::_('COM_MATEMATE_PROFILE_RANKING') : Text::_('COM_MATEMATE_PROFILE_DIRECTORY')).'</h2>'
                .'<p><span data-mm-count>'.sprintf(Text::_('COM_MATEMATE_DIRECTORY_COUNT'),count($rows)).'</span> · '.Text::_('COM_MATEMATE_PROFILE_LINK').'</p><div class="matemate-table-wrap"><table class="matemate-table"><thead><tr>'
                .($ranking?'<th>'.Text::_('COM_MATEMATE_PROFILE_PLACE').'</th>':'');
            foreach ($columns as $key) {
                $title = $labels[$key];
                $field = $key===$system ? 'rating' : $key;
                $current = $sort===$field;
                $dir = ($current ? !$ascending : in_array($key,['name','nickname'],true))?'asc':'desc';
                $url = $this->url($ranking?'ranking':'players',$params.'&mm_sort='.$field.'&mm_dir='.$dir);
                $title = '<a data-mm-sort="'.$field.'" data-mm-dir="'.$dir.'" href="'.$url.'">'.$title.($current?($ascending?' ↑':' ↓'):'').'</a>';
                $html .= '<th scope="col"'.($current?' aria-sort="'.($ascending?'ascending':'descending').'"':'').'>'.$title.'</th>';
            }
            $html .= '</tr></thead><tbody>';
            foreach ($rows as $p) {
                $restricted = PublicIdentity::restrictedLabel($p);
                $html .= '<tr>'.($ranking?'<td>'.($places[$p->id]+1).'</td>':'');
                foreach ($columns as $key) {
                    $value = match ($key) {
                        'name'=>$restricted===null ? $this->playerAnchor((int)$p->id,trim($p->first_name.' '.$p->last_name),$p) : S::h($restricted),
                        'nickname'=>$restricted===null ? S::h($p->nickname) : '–',
                        'openskill','glicko2'=>Ratings::number($states[$p->id][$key]),
                        'played'=>(int)$states[$p->id][$system]['played'],
                        'active'=>Text::_($p->active?'COM_MATEMATE_PROFILE_ACTIVE':'COM_MATEMATE_PROFILE_INACTIVE'),
                        default=>$values[$p->id][$key]??'–',
                    };
                    $html .= '<td>'.$value.'</td>';
                }
                $html .= '</tr>';
            }
            if (!$rows) $html .= '<tr><td colspan="'.(count($columns)+(int)$ranking).'">'.Text::_('COM_MATEMATE_PROFILE_EMPTY').'</td></tr>';
            $html .= '</tbody></table></div></section>';
        }
        return $html.'</div>';
    }

    private function player(int $id): string
    {
        $tr = static fn($key)=>Text::_('COM_MATEMATE_PROFILE_'.$key);
        $p = S::player($id);
        if (!$p || !PublicIdentity::visible($p) || PublicIdentity::restrictedLabel($p) !== null) {
            return '<div class="matemate-empty">'.$tr('NOT_FOUND').'</div>';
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
        $html = '<div class="matemate-back"><a href="' . $this->url('tournaments') . '">← '.$tr('BACK').'</a></div><section class="matemate-profile"><div class="matemate-profile-head"><div class="matemate-avatar">' . S::h($initials) . '</div><div><div class="matemate-kicker">'.$tr('TITLE').'</div><h2>' . S::h($name) . '</h2>' . ($p->nickname ? '<p>'.$tr('ALIAS').': ' . S::h($p->nickname) . '</p>' : '') . '</div></div><h3>'.Text::_('COM_MATEMATE_PROFILE_EXTERNAL').'</h3><div class="matemate-ratings">';
        foreach (['DWZ'=>'dwz',Text::_('COM_MATEMATE_PROFILE_CLASSIC')=>'elo','Rapid-ELO'=>'rapid_elo','Blitz-ELO'=>'blitz_elo'] as $label=>$field) {
            $html.='<div><span>'.S::h($label).'</span><strong>'.((int)($p->$field??0)?:'–').'</strong></div>';
        }
        $html .= '</div></section>'.Ratings::profile($states, [], true, $stats);
        $html .= PlayerStatsRenderer::render(S::playerGameStats($id,true),true);
        $timeline = new RatingTimeline($rating,$modelHistory);
        $html .= $timeline->chart();

        $html .= '<section class="matemate-section"><h3>'.$tr('HISTORY').'</h3><div class="matemate-table-wrap"><table class="matemate-table"><thead><tr><th>'.$tr('TOURNAMENT').'</th><th>'.$tr('DATE').'</th><th>'.$tr('DISCIPLINE').'</th><th>'.$tr('PLACE').'</th><th>'.$tr('POINTS').'</th><th>'.$tr('CHANGE').'</th><th>'.$tr('PARTNERS').'</th><th>'.$tr('STATUS').'</th></tr></thead><tbody>';
        foreach ($history as $h) {
            $this->nicknameOnly = (int)$h->nickname_only===1; $this->nameOnly = (int)$h->nickname_only===2;
            $participants = S::tournamentPlayers((int) $h->tournament_id);
            $this->participantIndex = array_column($participants, null, 'player_id');
            $this->eventAliases = Rules::eventAliases((int) $h->tournament_id, $participants);
            $single=S::isSingle($h);
            $discipline=$single?(match ($h->discipline??'classic') {'classic'=>$tr('STANDARD'),'opening'=>$tr('OPENING'),default=>SingleEngine::DISCIPLINES[$h->discipline]??'–'}):'Tandem';
            if ($single && ($h->discipline??'')!=='960') {
                $delta=Text::_('COM_MATEMATE_PROFILE_NONE');
            } elseif ($h->rating_mode==='unrated') {
                $delta=($single?'Chess960-ELO':'Tandem-ELO').': '.Text::_('COM_MATEMATE_PROFILE_UNRATED');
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
                $partnerLabels[] = $this->eventPlayer((int)$partner->player_id, $partner->name, '', $partner->nickname) . ($partner->rounds_played > 1 ? ' <small>(' . (int) $partner->rounds_played . ' '.$tr('ROUNDS').')</small>' : '');
            }
            $html .= '<tr><td><a href="' . $this->url('tournament', '&id=' . (int) $h->tournament_id) . '">' . S::h($h->title) . '</a></td><td>' . S::h(EventDetails::summary($h)) . '</td><td>'.S::h($discipline).(!empty($h->gameFacts)?\MateMate\Component\MateMate\Administrator\Shared\GameFacts::history($h->gameFacts,$id):'').'</td><td>' . ($h->rank ? (int) $h->rank : '–') . '</td><td>'.S::h($h->points??'–').'</td><td>' . S::h($delta) . '</td><td>' . ($partnerLabels ? implode(', ', $partnerLabels) : '–') . '</td><td>' . ((int) $h->archived ? $tr('ARCHIVED') : $tr('RECENT')) . '</td></tr>';
        }
        if (!$history) {
            $html .= '<tr><td colspan="8">'.$tr('NO_HISTORY').'</td></tr>';
        }
        $html .= '</tbody></table></div><p class="matemate-footnote">'.$tr('PRIVACY').'</p></section>';

        return $html.$timeline->tables();
    }
}
