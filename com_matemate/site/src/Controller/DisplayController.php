<?php
namespace MateMate\Component\MateMate\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use MateMate\Component\MateMate\Administrator\Shared\TaskRights;
use MateMate\Component\MateMate\Administrator\Shared\Rights;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use MateMate\Component\MateMate\Administrator\Shared\UpdateGuard;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as Service;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules as Rules;
use MateMate\Component\MateMate\Administrator\Shared\TournamentActions;

class DisplayController extends BaseController
{
    private function editorReply(array $result):void
    {
        $app=Factory::getApplication();
        $app->setHeader('Content-Type','application/json',true);
        $app->setHeader('Cache-Control','private, no-store',true);
        $app->sendHeaders();
        echo json_encode($result,JSON_THROW_ON_ERROR);
        $app->close();
    }

    public function display($cachable = false, $urlparams = [])
    {
        $app = Factory::getApplication();
        $input = $app->getInput();
        $task = $input->post->getCmd('matemate_task', '');
        $quick=$task!=='' && TournamentActions::quick($task,$input->post);
        if ($task==='signup_link' || in_array($input->getCmd('signup_link',''),['verify','withdraw'],true)) {
            \MateMate\Component\MateMate\Administrator\Shared\SignupDesk::respond($app,true);
            return $this;
        }
        if ($task==='squads_save') {\MateMate\Component\MateMate\Administrator\Shared\Squads::submit();return $this;}
        $feedback=$quick || $input->post->getInt('event_feedback') && $input->post->getCmd('return_view')==='tournaments'
            && in_array($task,['change_event_details','change_format','change_prizes','change_ranking','change_venue','rename_event'],true);
        if ($task !== '') {
            try {
                if (!Session::checkToken('post')) throw new \RuntimeException('Ungültiges Sicherheitstoken.');
                $user = $app->getIdentity();
                if ($user->guest) throw new \RuntimeException('Keine Berechtigung.');
                if ($task==='registration_search' || $task==='registration_submit') {
                    \MateMate\Component\MateMate\Administrator\Shared\RegistrationDesk::respond($app,$task,$input->post);
                    return $this;
                }
                if ($task==='plan_preview') {
                    \MateMate\Component\MateMate\Administrator\Shared\OpeningPlan::preview($app,$input->post);
                    return $this;
                }
                if ($task==='event_document') {
                    $tid=$input->post->getInt('return_id');
                    $event=Service::tournament($tid);
                    if (!Rights::configured() || !Rules::canFrontendManage($user) || !$event || $event->archived
                        || !(Rights::allows($user,'C03',['tournament'=>$tid]) || Rights::allows($user,'E08',['tournament'=>$tid]))) {
                        throw new \RuntimeException('Access denied',403);
                    }
                    \MateMate\Component\MateMate\Administrator\Shared\Documents::send($app,$input->post);
                    return $this;
                }
                UpdateGuard::lock(Service::db());
                $locked = true;
                // Protected management forms use the same event action dispatcher as the backend.
                if ($input->post->getCmd('return_view','') === 'tournaments') {
                    if (!Rules::canFrontendTask($user,$task)) throw new \RuntimeException('Für diese Aktion fehlt die erforderliche Berechtigung.');
                    $tid=$input->post->getInt('return_id');
                    $postedTid=$input->post->getInt('tournament_id',$tid);
                    if ($tid<1 || $tid!==$postedTid || !Service::tournament($tid)) throw new \RuntimeException('Ungültiges Turnier.');
                    if (in_array($task,['delete_team','set_team_name'],true) && !in_array($input->post->getInt('team_id'),array_map('intval',array_column(Service::fixedTeams($tid),'id')),true)) throw new \RuntimeException('Team gehört nicht zum Turnier.');
                    TournamentActions::execute($task,$input);
                    if (!$quick) $app->enqueueMessage('Änderung gespeichert.','message');
                    if ($feedback) {
                        UpdateGuard::unlock(Service::db());
                        $locked=false;
                        $this->editorReply(['id'=>$tid]);
                        return $this;
                    }
                    $app->redirect(Route::_('index.php?option=com_matemate&view=manage&id='.$tid,false));
                    return $this;
                }
                $permission = match ($task) {
                    'submit_result', 'single_result' => 'matemate.report',
                    'correct_result', 'single_correct' => 'matemate.correct',
                    'generate_round' => 'matemate.pair',
                    default => throw new \RuntimeException('Unbekannte Aktion.'),
                };
                if ($user->guest || !Rights::sport($user,$permission)) {
                    throw new \RuntimeException('Für diese Aktion fehlt die erforderliche Berechtigung.');
                }
                $tid = $input->post->getInt('tournament_id');
                TaskRights::check($user,$task,$input->post);
                if ($task==='generate_round' && ($phase=$input->post->get('phase_action',[],'array'))) {
                    Service::phaseAction($tid,(int)$user->id,$phase,true);
                } elseif ($task === 'generate_round') {
                    $expected = $input->post->getInt('expected_rounds', -1);
                    if ($expected < 0) throw new \RuntimeException('Ungültiger Rundenstand.');
                    $mode=$input->post->getCmd('pairing_mode','swiss');
                    Service::nextRound($tid,true,$expected,$mode,$mode==='manual'?(array)$input->post->get('manual_pairs',[],'array'):[],$input->post->getInt('manual_bye',0),
                    $input->post->getInt('confirm_schedule',0)===1);
                    $app->enqueueMessage('Runde wurde ausgelost.', 'message');
                } elseif ($task==='single_result'||$task==='single_correct') {
                    Service::setSingleResult($tid,$input->post->getInt('game_id'),$input->post->getCmd('result'),$input->post->getCmd('expected_result',''),(int)$user->id,false,$task==='single_correct',(array)$input->post->get('duel',[],'array'));
                    $app->enqueueMessage('Ergebnis wurde gespeichert.', 'message');
                } else {
                    Service::setMatchResult(
                        $input->post->getInt('match_id'),
                        $input->post->getInt('winner_team_id'),
                        (int) $user->id,
                        false,
                        $tid,
                        $input->post->getInt('expected_winner', 0),
                        $task === 'correct_result', (bool)$input->post->getInt('forfeit'), (bool)$input->post->getInt('expected_forfeit')
                    );
                    $app->enqueueMessage('Ergebnis wurde gespeichert.', 'message');
                }
            } catch (\Throwable $e) {
                $message = $task==='event_document' ? \Joomla\CMS\Language\Text::_('COM_MATEMATE_TRF_INVALID') : $e->getMessage();
                if (!$quick) $app->enqueueMessage((str_starts_with($message,'COM_MATEMATE_PHASE_') || str_starts_with($message,'COM_MATEMATE_RANK_') || str_starts_with($message,'COM_MATEMATE_VENUE_')) ? \Joomla\CMS\Language\Text::_($message) : $message, 'error');
            } finally {
                if ($locked ?? false) UpdateGuard::unlock(Service::db());
            }
            if ($feedback && isset($e)) {
                $this->editorReply(['error'=>\Joomla\CMS\Language\Text::_($e instanceof \DomainException || $e instanceof \InvalidArgumentException
                    ? $message : ($quick ? ($e->getCode()===409?'COM_MATEMATE_SAVE_CONFLICT':'COM_MATEMATE_SAVE_FAILED') : 'COM_MATEMATE_SETUP_INVALID'))]);
                return $this;
            }
            if ($input->post->getCmd('return_view','') === 'tournaments') {
                $flag=$task==='change_prizes' ? '&prize_error=edit' : '';
                $app->redirect(Route::_('index.php?option=com_matemate&view=manage&id='.$input->post->getInt('return_id').$flag,false));
                return $this;
            }
            $tid = $input->post->getInt('tournament_id');
            $app->redirect(Route::_('index.php?option=com_matemate&view=tournament&id=' . $tid, false));
            return $this;
        }

        $view = $input->getCmd('view', 'tournaments');
        $id = $input->getInt('id', 0);
        $renderer = new \MateMate\Component\MateMate\Site\Service\SiteRenderer();
        if (in_array($view, ['clubteam','clubteams','player','players','ranking','tournament','series','manage','squads','calendar'], true)) {
            // Profile choices may change after a page is first requested.
            if (method_exists($app, 'getDispatcher')) {
                $app->getDispatcher()->addListener('onPageCacheIsExcluded', static function ($event): void {
                    $event->addResult(true);
                });
            }
            if (method_exists($app, 'setHeader')) {
                $app->setHeader('Cache-Control', 'private, no-store', true);
            }
        }
        if ($view==='tournament' && $input->getCmd('format')==='raw' && $input->getInt('pdf')) {
            $event=Service::tournament($id);
            if (!$event || !$event->published || (!empty(Rights::youth()['private']) && Rights::youthEvent($id))) throw new \RuntimeException('404',404);
            \MateMate\Component\MateMate\Administrator\Shared\EventDocument::send('tournament',$id);
        }
        if ($view==='calendar' && $input->getCmd('format')==='raw' && $input->getInt('ics')===1) {
            $data=\MateMate\Component\MateMate\Administrator\Shared\ClubCalendar::site(null,true);
            $app->getDocument()->setMimeEncoding('text/calendar');
            $app->setHeader('Content-Disposition','attachment; filename="matemate.ics"',true);
            echo $data;
            return $this;
        }
        if ($view === 'manage' && $input->getInt('presentation') === 1) {
            $live = $input->getCmd('format') === 'raw';
            $content = \MateMate\Component\MateMate\Site\Service\Presentation::response($app->getIdentity(),$id,$live,$input);
            if ($live) $app->getDocument()->setMimeEncoding('application/json');
            echo $content;
            return $this;
        }
        $html = $renderer->render($view, $id);
        // Joomla's ComponentHelper captures echoed dispatcher output.
        echo $html;
        return $this;
    }
}
