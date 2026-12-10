<?php
namespace Tandem\Component\Tandem\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Tandem\Component\Tandem\Administrator\Shared\TandemService as Service;
use Tandem\Component\Tandem\Administrator\Shared\TournamentRules as Rules;
use Tandem\Component\Tandem\Administrator\Shared\TournamentActions;

class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        $app = Factory::getApplication();
        $input = $app->getInput();
        $task = $input->post->getCmd('tandem_task', '');
        if ($task !== '') {
            try {
                if (!Session::checkToken('post')) throw new \RuntimeException('Ungültiges Sicherheitstoken.');
                $user = $app->getIdentity();
                // Protected management forms use the same event action dispatcher as the backend.
                if ($input->post->getCmd('return_view','') === 'tournaments') {
                    if (!Rules::canFrontendTask($user,$task)) throw new \RuntimeException('Für diese Aktion fehlt die erforderliche Berechtigung.');
                    $tid=$input->post->getInt('return_id');
                    $postedTid=$input->post->getInt('tournament_id',$tid);
                    if ($tid<1 || $tid!==$postedTid || !Service::tournament($tid)) throw new \RuntimeException('Ungültiges Turnier.');
                    if (in_array($task,['delete_team','set_team_name'],true) && !in_array($input->post->getInt('team_id'),array_map('intval',array_column(Service::fixedTeams($tid),'id')),true)) throw new \RuntimeException('Team gehört nicht zum Turnier.');
                    TournamentActions::execute($task,$input);
                    $app->enqueueMessage('Änderung gespeichert.','message');
                    $app->redirect(Route::_('index.php?option=com_tandem&view=manage&id='.$tid,false));
                    return $this;
                }
                $permission = match ($task) {
                    'submit_result', 'single_result' => 'tandem.report',
                    'correct_result', 'single_correct' => 'tandem.correct',
                    'generate_round' => 'tandem.pair',
                    default => throw new \RuntimeException('Unbekannte Aktion.'),
                };
                if ($user->guest || !$user->authorise($permission, 'com_tandem')) {
                    throw new \RuntimeException('Für diese Aktion fehlt die erforderliche Berechtigung.');
                }
                $tid = $input->post->getInt('tournament_id');
                if ($task === 'generate_round') {
                    $expected = $input->post->getInt('expected_rounds', -1);
                    if ($expected < 0) throw new \RuntimeException('Ungültiger Rundenstand.');
                    $mode=$input->post->getCmd('pairing_mode','swiss');
                    Service::nextRound($tid,true,$expected,$mode,$mode==='manual'?(array)$input->post->get('manual_pairs',[],'array'):[],$input->post->getInt('manual_bye',0));
                    $app->enqueueMessage('Runde wurde ausgelost.', 'message');
                } elseif ($task==='single_result'||$task==='single_correct') {
                    Service::setSingleResult($tid,$input->post->getInt('game_id'),$input->post->getCmd('result'),$input->post->getCmd('expected_result',''),(int)$user->id,false,$task==='single_correct');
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
                $app->enqueueMessage($e->getMessage(), 'error');
            }
            if ($input->post->getCmd('return_view','') === 'tournaments') {
                $app->redirect(Route::_('index.php?option=com_tandem&view=manage&id='.$input->post->getInt('return_id'),false));
                return $this;
            }
            $tid = $input->post->getInt('tournament_id');
            $app->redirect(Route::_('index.php?option=com_tandem&view=tournament&id=' . $tid, false));
            return $this;
        }

        $view = $input->getCmd('view', 'tournaments');
        $id = $input->getInt('id', 0);
        $renderer = new \Tandem\Component\Tandem\Site\Service\SiteRenderer();
        $html = $renderer->render($view, $id);
        // Joomla's ComponentHelper captures echoed dispatcher output.
        echo $html;
        return $this;
    }
}
