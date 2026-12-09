<?php
namespace Tandem\Component\Tandem\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use Tandem\Component\Tandem\Administrator\Shared\TandemService as Service;
use Tandem\Component\Tandem\Administrator\Shared\TournamentRules as Rules;
use Tandem\Component\Tandem\Administrator\Shared\TournamentActions;
use Tandem\Component\Tandem\Administrator\Shared\SeriesService;
require_once __DIR__.'/../Shared/TournamentActions.php';

class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        $app = Factory::getApplication();
        $input = $app->getInput();
        $task = $input->post->getCmd('tandem_task', '');
        if (!$app->getIdentity()->authorise('core.manage', 'com_tandem')) {
            throw new \RuntimeException('Keine Berechtigung zur Verwaltung von MateMate Chess.', 403);
        }
        if ($task !== '') {
            $seriesAction = in_array($task, ['series_save', 'series_link', 'series_unlink', 'series_archive', 'series_unarchive'], true);
            $seriesId = $input->post->getInt('series_id', 0);
            try {
                if (!Session::checkToken('post')) throw new \RuntimeException('Ungültiges Sicherheitstoken.');
                if (str_starts_with($task,'catalog_')) {
                    require_once __DIR__.'/../Shared/CatalogPanel.php';
                    $message = \Tandem\Component\Tandem\Administrator\Shared\CatalogPanel::execute($app->getIdentity(), $input);
                    $app->enqueueMessage($message,'message');
                } elseif ($seriesAction) {
                    if (!Rules::canManageSeries($app->getIdentity())) {
                        throw new \DomainException('COM_TANDEM_SERIES_FORBIDDEN');
                    }
                    $post = $input->post;
                    switch ($task) {
                        case 'series_save':
                            $seriesId = SeriesService::save($seriesId, $post->getString('title'),
                                $post->getString('planned'), $post->getString('drops'), $post->getString('bonus'),
                                $post->getString('placement_points'), $post->getInt('published') === 1);
                            break;
                        case 'series_archive':
                        case 'series_unarchive':
                            SeriesService::setArchived($seriesId, $task === 'series_archive');
                            break;
                        case 'series_link':
                            SeriesService::link($seriesId, $post->getInt('event_id'));
                            break;
                        case 'series_unlink':
                            SeriesService::unlink($seriesId, $post->getInt('event_id'));
                            break;
                    }
                    $app->enqueueMessage(Text::_('COM_TANDEM_SERIES_SAVED'), 'message');
                } elseif ($task === 'setup_roles') {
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
                $message = $e->getMessage();
                if (str_starts_with($task,'catalog_') && str_starts_with($message,'COM_TANDEM_CATALOG_')) {
                    $message = Text::_($message);
                }
                if ($seriesAction) {
                    $message = Text::_(str_starts_with($message, 'COM_TANDEM_SERIES_') ? $message : 'COM_TANDEM_SERIES_SAVE_FAILED');
                }
                $app->enqueueMessage($message, 'error');
            }
            $view = $seriesAction ? 'series' : $input->post->getCmd('return_view', 'dashboard');
            $id = $seriesAction ? $seriesId : $input->post->getInt('return_id', 0);
            $url = 'index.php?option=com_tandem&view=' . rawurlencode($view) . ($id ? '&id=' . $id : '');
            $app->redirect(Route::_($url, false));
            return $this;
        }

        $view = $input->getCmd('view', 'dashboard');
        if ($view === 'series' && !Rules::canManageSeries($app->getIdentity())) {
            throw new \RuntimeException(Text::_('COM_TANDEM_SERIES_FORBIDDEN'), 403);
        }
        if ($view === 'players' && !Rules::canManagePlayers($app->getIdentity())) throw new \RuntimeException('Keine Berechtigung zur Spielerverwaltung.', 403);
        $id = $input->getInt('id', 0);
        $app->getDocument()->setTitle(Text::_('COM_TANDEM'));
        $renderer = new \Tandem\Component\Tandem\Administrator\Service\AdminRenderer();
        $html = $renderer->render($view, $id);
        // Joomla's ComponentHelper captures echoed dispatcher output.
        echo $html;
        return $this;
    }

}
