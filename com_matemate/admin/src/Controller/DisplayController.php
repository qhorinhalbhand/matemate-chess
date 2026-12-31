<?php
namespace MateMate\Component\MateMate\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use MateMate\Component\MateMate\Administrator\Shared\Rights;
use MateMate\Component\MateMate\Administrator\Shared\RightsPanel;
use MateMate\Component\MateMate\Administrator\Shared\TaskRights;
use MateMate\Component\MateMate\Administrator\Shared\Venues;
use MateMate\Component\MateMate\Administrator\Shared\TournamentCalendar;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\MVC\Controller\BaseController;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Session\Session;
use MateMate\Component\MateMate\Administrator\Shared\UpdateGuard;
use MateMate\Component\MateMate\Administrator\Service\UpdatePanel;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as Service;
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules as Rules;
use MateMate\Component\MateMate\Administrator\Shared\TournamentActions;
use MateMate\Component\MateMate\Administrator\Shared\SeriesService;
require_once __DIR__.'/../Shared/TournamentActions.php';

class DisplayController extends BaseController
{
    public function display($cachable = false, $urlparams = [])
    {
        $app = Factory::getApplication();
        $input = $app->getInput();
        $task = $input->post->getCmd('matemate_task', '');
        if (!$app->getIdentity()->authorise('core.manage', 'com_matemate')) {
            throw new \RuntimeException('Keine Berechtigung zur Verwaltung von MateMate Chess.', 403);
        }
        $directory=$task==='' && $input->getCmd('view')==='players' && $input->getInt('members')===1;
        if ($directory) {
            if (!Rights::memberAccess($app->getIdentity())) throw new \RuntimeException(Text::_('JERROR_ALERTNOAUTHOR'),403);
        } elseif (Rights::configured()) TaskRights::demand($app->getIdentity(),'A04');
        $quick=$task!=='' && TournamentActions::quick($task,$input->post);
        if ($task==='event_alias') {
            \MateMate\Component\MateMate\Administrator\Shared\AliasBook::respond($app);
            return $this;
        }
        if ($task==='signup_admin') {
            \MateMate\Component\MateMate\Administrator\Shared\SignupDesk::respond($app,false);
            return $this;
        }
        if ($task==='squads_save') {\MateMate\Component\MateMate\Administrator\Shared\Squads::submit();return $this;}
        if ($task !== '') {
            $seriesAction = in_array($task, ['series_team','series_save', 'series_link', 'series_unlink', 'series_archive', 'series_unarchive'], true);
            $seriesId = $input->post->getInt('series_id', 0);
            try {
                if (!Session::checkToken('post')) throw new \RuntimeException('Ungültiges Sicherheitstoken.');
                if ($task==='registration_search' || $task==='registration_submit') {
                    \MateMate\Component\MateMate\Administrator\Shared\RegistrationDesk::respond($app,$task,$input->post);
                    return $this;
                }
                if ($task==='event_document') {
                    \MateMate\Component\MateMate\Administrator\Shared\Documents::send($app,$input->post);
                    return $this;
                }
                if ($task==='calendar_preview') {
                    \MateMate\Component\MateMate\Administrator\Shared\ClubCalendar::sourcePreview($app,$input->post);
                    return $this;
                }
                if ($task==='plan_preview') {
                    \MateMate\Component\MateMate\Administrator\Shared\OpeningPlan::preview($app,$input->post);
                    return $this;
                }
                if ($task==='opening_preview') {
                    TaskRights::demand($app->getIdentity(),'J01');
                    $post=$input->post;
                    $result=\MateMate\Component\MateMate\Administrator\Shared\OpeningPosition::parse($post->get('moves','','raw'),$post->getCmd('notation','auto'));
                    $app->setHeader('Content-Type','application/json',true);
                    $app->setHeader('Cache-Control','no-store',true);
                    $app->sendHeaders();
                    echo json_encode($result,JSON_THROW_ON_ERROR);
                    $app->close();
                    return $this;
                }
                $software = str_starts_with($task, 'software_');
                $scope = $software ? 'site' : 'write';
                UpdateGuard::lock(Service::db(), $scope);
                $locked = true;
                if ($seriesAction || $software || in_array($task,['maintenance_purge','setup_roles'],true)) {
                    TaskRights::check($app->getIdentity(),$task,$input->post);
                }
                if ($task==='alias_edit') {
                    \MateMate\Component\MateMate\Administrator\Shared\AliasBook::edit($input->post);
                } elseif ($task==='board_event') {
                    $input->post->set('return_id',Service::boardEvent($input->post,$app->getIdentity()));
                } elseif (str_starts_with($task,'calendar_')) {
                    $manage=static fn()=>\MateMate\Component\MateMate\Administrator\Shared\ClubCalendar::manage($task,$input);
                    if ($task==='calendar_save') {
                        \MateMate\Component\MateMate\Administrator\Shared\Archive::atomic(Service::db(),$manage);
                    } else $manage();
                } elseif (str_starts_with($task,'template_')) {
                    $created=\MateMate\Component\MateMate\Administrator\Shared\TemplateDesk::execute($task,$input->post);
                } elseif ($task==='opponent') {
                    \MateMate\Component\MateMate\Administrator\Shared\Opponents::execute($input->post);
                    $app->enqueueMessage(Text::_('COM_MATEMATE_DATA_DONE'),'message');
                } elseif ($task==='player_visibility') {
                    Service::playerVisibility($app->getIdentity(),$input->post);
                    $app->enqueueMessage(Text::_('COM_MATEMATE_DATA_DONE'),'message');
                } elseif ($task==='memberships') {
                    Service::memberships($app->getIdentity(),$input->post);
                    $app->enqueueMessage(Text::_('COM_MATEMATE_DATA_DONE'),'message');
                } elseif ($task==='rights_save') {
                    RightsPanel::save($app->getIdentity(),$input->post);
                } elseif (str_starts_with($task,'data_')) {
                    $download = \MateMate\Component\MateMate\Administrator\Service\DataPanel::execute(Service::db(),substr($task,5));
                    if ($download === null) $app->enqueueMessage(Text::_('COM_MATEMATE_DATA_DONE'),'message');
                } elseif ($task==='maintenance_purge') {
                    \MateMate\Component\MateMate\Administrator\Shared\Maintenance::execute($input->post);
                    $app->enqueueMessage(Text::_('COM_MATEMATE_PURGE_DONE'),'message');
                } elseif ($software) {
                    $app->enqueueMessage(UpdatePanel::execute($task), 'message');
                } elseif (str_starts_with($task,'catalog_')) {
                    require_once __DIR__.'/../Shared/CatalogPanel.php';
                    $message = \MateMate\Component\MateMate\Administrator\Shared\CatalogPanel::execute($app->getIdentity(), $input);
                    $app->enqueueMessage($message,'message');
                } elseif ($seriesAction) {
                    if (!Rules::canManageSeries($app->getIdentity())) {
                        throw new \DomainException('COM_MATEMATE_SERIES_FORBIDDEN');
                    }
                    $post = $input->post;
                    switch ($task) {
                        case 'series_team':
                            \MateMate\Component\MateMate\Administrator\Shared\SeriesTeams::update($seriesId,$post);
                            break;
                        case 'series_save':
                            $venue=Venues::choice($post,$app->getIdentity(),false);
                            $snapshot=($venue['mode']??'keep')==='keep' ? null : Venues::resolve($venue);
                            $seriesId = SeriesService::save($seriesId, $post->getString('title'),
                                $post->getString('planned'), $post->getString('drops'), $post->getString('bonus'),
                                $post->getString('placement_points'), $post->getInt('published') === 1, $post->get('ranking_order',null,'array'),$snapshot,
                                TournamentCalendar::input($post)['calendar_config']??null,$post->getCmd('unit','player')==='team');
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
                    $app->enqueueMessage(Text::_('COM_MATEMATE_SERIES_SAVED'), 'message');
                } elseif ($task === 'setup_roles') {
                    $result=\MateMate\Component\MateMate\Administrator\Shared\RoleSetup::provision($app->getIdentity(),Service::db());
                    if($result['created'])$app->enqueueMessage('Angelegt: '.implode(', ',$result['created']).'. Bitte Benutzer zuordnen.','message');
                    if($result['existing'])$app->enqueueMessage('Bereits vorhandene Gruppen unverändert: '.implode(', ',$result['existing']).'. Bitte deren Berechtigungen prüfen.','notice');
                } elseif (!Rules::canAdminTask($app->getIdentity(), $task, $input->post->getInt('id', 0))) {
                    throw new \RuntimeException('Für diese Aktion fehlt die erforderliche Berechtigung.');
                } else {
                    TournamentActions::execute($task, $input);
                    if (!$quick) $app->enqueueMessage('Änderung gespeichert.', 'message');
                }
            } catch (\Throwable $e) {
                $message = $e->getMessage();
                if ($task==='maintenance_purge' && !($e instanceof \DomainException)) {
                    $message=Text::_('COM_MATEMATE_PURGE_INVALID');
                }
                if (str_starts_with($message,'COM_MATEMATE_PHASE_') || str_starts_with($message,'COM_MATEMATE_RANK_') || str_starts_with($message,'COM_MATEMATE_DUEL_')) $message = Text::_($message);
                if (str_starts_with($task,'catalog_') && str_starts_with($message,'COM_MATEMATE_CATALOG_')) {
                    $message = Text::_($message);
                }
                if (str_starts_with($message,'COM_MATEMATE_VENUE_')) {
                    $message=Text::_($message);
                } elseif ($seriesAction) {
                    $message = Text::_(str_starts_with($message, 'COM_MATEMATE_SERIES_') ? $message : 'COM_MATEMATE_SERIES_SAVE_FAILED');
                }
                if (($software ?? false) && !($e instanceof \DomainException)) {
                    $message = Text::_('COM_MATEMATE_UPDATE_FAILED');
                }
                if (in_array($task,['memberships','player_visibility'],true)) $message=Text::_('COM_MATEMATE_CATALOG_INVALID');
                if ($task==='event_document') $message=Text::_('COM_MATEMATE_TRF_INVALID');
                if (str_starts_with($task,'data_')) $message = Text::_('COM_MATEMATE_DATA_INVALID');
                if (!$quick) $app->enqueueMessage($message, 'error');
            } finally {
                if ($locked ?? false) UpdateGuard::unlock(Service::db(), $scope);
            }
            if ($quick || $input->post->getInt('event_feedback')
                && in_array($task,['create_tournament','template_create','change_event_details','change_format','change_prizes','change_ranking','change_venue','rename_event'],true)) {
                $app->setHeader('Content-Type','application/json',true);
                $app->setHeader('Cache-Control','private, no-store',true);
                $app->sendHeaders();
                if (!isset($e)) {
                    echo json_encode(['id'=>(int)($created??$input->post->getInt('return_id',0))],JSON_THROW_ON_ERROR);
                    $app->close();
                    return $this;
                }
                $error=$e instanceof \InvalidArgumentException || $e instanceof \DomainException
                    ? Text::_($message) : Text::_($quick ? ($e->getCode()===409?'COM_MATEMATE_SAVE_CONFLICT':'COM_MATEMATE_SAVE_FAILED') : 'COM_MATEMATE_SETUP_INVALID');
                echo json_encode(['error'=>$error],JSON_THROW_ON_ERROR);
                $app->close();
                return $this;
            }
            if (isset($download)) {
                $app->setHeader('Content-Type','application/zip',true);
                $app->setHeader('Content-Disposition','attachment; filename="matemate.zip"',true);
                $app->setHeader('Cache-Control','private, no-store',true);
                $app->sendHeaders();
                echo $download;
                $app->close();
                return $this;
            }
            $view = $seriesAction ? 'series' : $input->post->getCmd('return_view', 'dashboard');
            $id = $seriesAction ? $seriesId : $input->post->getInt('return_id', 0);
            if (!isset($e) && $view==='tournaments' && $input->post->getInt('close_event')) $id=0;
            $url = 'index.php?option=com_matemate&view=' . rawurlencode($view) . ($id ? '&id=' . $id : '');
            if (!empty($created)) $url='index.php?option=com_matemate&view=tournaments&id='.(int)$created;
            if ($task==='rights_save') $url.='&section='.rawurlencode($input->post->getCmd('section','')).'&pane='.rawurlencode($input->post->getCmd('pane','')).'&role='.$input->post->getInt('role');
            if (str_starts_with($task,'data_')) $url.='&tab='.rawurlencode($input->post->getCmd('tab',''));
            if (($e??null) instanceof \MateMate\Component\MateMate\Administrator\Shared\PrizeValidationException) {
                if ($task==='change_prizes') $url.='&prize_error=edit';
                if ($task==='create_tournament') {
                    $url.='&prize_error=create&kind='.($input->post->getCmd('tournament_type')==='single'?'single':'tandem');
                }
            }
            $app->redirect(Route::_($url, false));
            return $this;
        }

        $view = $input->getCmd('view', 'dashboard');
        if ($view==='venues') TaskRights::demand($app->getIdentity(),'I02');
        if ($view==='series' && !Rules::canManageSeries($app->getIdentity())) {
            throw new \RuntimeException(Text::_('COM_MATEMATE_SERIES_FORBIDDEN'), 403);
        }
        if ($view === 'players' && !$directory && !Rules::canManagePlayers($app->getIdentity())) throw new \RuntimeException('Keine Berechtigung zur Spielerverwaltung.', 403);
        $id = $input->getInt('id', 0);
        $app->getDocument()->setTitle(Text::_('COM_MATEMATE'));
        $renderer = new \MateMate\Component\MateMate\Administrator\Service\AdminRenderer();
        $html = $renderer->render($view, $id);
        // Joomla's ComponentHelper captures echoed dispatcher output.
        echo $html;
        return $this;
    }

}
