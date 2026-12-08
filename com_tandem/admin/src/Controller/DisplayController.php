<?php
namespace Tandem\Component\Tandem\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Tandem\Component\Tandem\Administrator\Shared\TandemService as Service;
use Tandem\Component\Tandem\Administrator\Shared\TournamentRules as Rules;
use Tandem\Component\Tandem\Administrator\Shared\TournamentActions;
require_once __DIR__.'/../Shared/TournamentActions.php';

class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        $app = Factory::getApplication();
        $input = $app->getInput();
        $task = $input->post->getCmd('tandem_task', '');
        if (!$app->getIdentity()->authorise('core.manage', 'com_tandem')) {
            throw new \RuntimeException('Keine Berechtigung zur Verwaltung der Tandem-Turniere.', 403);
        }
        if ($task !== '') {
            try {
                if (!Session::checkToken('post')) throw new \RuntimeException('Ungültiges Sicherheitstoken.');
                if ($task === 'setup_roles') {
                    $result=\Tandem\Component\Tandem\Administrator\Shared\RoleSetup::provision($app->getIdentity(),Service::db());
                    if($result['created'])$app->enqueueMessage('Angelegt: '.implode(', ',$result['created']).'. Bitte Benutzer zuordnen.','message');
                    if($result['existing'])$app->enqueueMessage('Bereits vorhandene Gruppen unverändert: '.implode(', ',$result['existing']).'. Bitte deren Berechtigungen prüfen.','notice');
                } elseif (!Rules::canAdminTask($app->getIdentity(), $task, $input->post->getInt('id', 0))) {
                    throw new \RuntimeException('Für diese Aktion fehlt die erforderliche Berechtigung.');
                } else {
                    TournamentActions::execute($task, $input);
                    $app->enqueueMessage('Änderung gespeichert.', 'message');
                }
            } catch (\Throwable $e) {
                $app->enqueueMessage($e->getMessage(), 'error');
            }
            $view = $input->post->getCmd('return_view', 'dashboard');
            $id = $input->post->getInt('return_id', 0);
            $url = 'index.php?option=com_tandem&view=' . rawurlencode($view) . ($id ? '&id=' . $id : '');
            $app->redirect(Route::_($url, false));
            return $this;
        }

        $view = $input->getCmd('view', 'dashboard');
        if ($view === 'players' && !Rules::canManagePlayers($app->getIdentity())) throw new \RuntimeException('Keine Berechtigung zur Spielerverwaltung.', 403);
        $id = $input->getInt('id', 0);
        $renderer = new \Tandem\Component\Tandem\Administrator\Service\AdminRenderer();
        $html = $renderer->render($view, $id);
        // Joomla's ComponentHelper captures echoed dispatcher output.
        echo $html;
        return $this;
    }

}
