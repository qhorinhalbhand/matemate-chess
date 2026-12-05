<?php
namespace Tandem\Component\Tandem\Site\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Tandem\Component\Tandem\Administrator\Shared\TandemService as Service;

class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        $app = Factory::getApplication();
        $input = $app->getInput();
        $task = $input->post->getCmd('tandem_task', '');
        if ($task === 'submit_result') {
            try {
                if (!Session::checkToken('post')) throw new \RuntimeException('Ungültiges Sicherheitstoken.');
                $user = $app->getIdentity();
                if ($user->guest || !$user->authorise('tandem.report', 'com_tandem')) {
                    throw new \RuntimeException('Nur angemeldete Benutzer mit der Berechtigung „Ergebnisse melden“ dürfen Ergebnisse eintragen.');
                }
                Service::setMatchResult(
                    $input->post->getInt('match_id'),
                    $input->post->getInt('winner_team_id'),
                    $input->post->getInt('deciding_board'),
                    (int)$user->id,
                    false
                );
                $app->enqueueMessage('Ergebnis wurde gespeichert.', 'message');
            } catch (\Throwable $e) {
                $app->enqueueMessage($e->getMessage(), 'error');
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
