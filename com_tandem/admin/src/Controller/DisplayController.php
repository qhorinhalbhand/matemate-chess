<?php
namespace Tandem\Component\Tandem\Administrator\Controller;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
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
        if (!$app->getIdentity()->authorise('core.manage', 'com_tandem')) {
            throw new \RuntimeException('Keine Berechtigung zur Verwaltung der Tandem-Turniere.', 403);
        }
        if ($task !== '') {
            try {
                if (!Session::checkToken('post')) throw new \RuntimeException('Ungültiges Sicherheitstoken.');
                $permission = \Tandem\Component\Tandem\Administrator\Shared\TournamentRules::permissionForTask($task, $input->post->getInt('id', 0));
                if (!$app->getIdentity()->authorise($permission, 'com_tandem')) {
                    throw new \RuntimeException('Für diese Aktion fehlt die erforderliche Berechtigung.');
                }
                $this->handleTask($task, $input);
                $app->enqueueMessage('Änderung gespeichert.', 'message');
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
        $id = $input->getInt('id', 0);
        $renderer = new \Tandem\Component\Tandem\Administrator\Service\AdminRenderer();
        $html = $renderer->render($view, $id);
        // Joomla's ComponentHelper captures echoed dispatcher output.
        echo $html;
        return $this;
    }

    private function handleTask(string $task, $input): void
    {
        $userId = (int) Factory::getApplication()->getIdentity()->id;
        switch ($task) {
            case 'save_player':
                Service::savePlayer([
                    'first_name' => $input->post->getString('first_name'),
                    'last_name' => $input->post->getString('last_name'),
                    'nickname' => $input->post->getString('nickname'),
                    'birth_year' => $input->post->getInt('birth_year',0), 'birth_date' => $input->post->getString('birth_date',''), 'gender' => $input->post->getCmd('gender',''),
                    'elo'=>$input->post->getInt('elo',0),
                    'rapid_elo'=>$input->post->getInt('rapid_elo',0),
                    'blitz_elo'=>$input->post->getInt('blitz_elo',0),
                    'chess960_elo'=>$input->post->getInt('chess960_elo',0),
                    'dwz' => $input->post->getInt('dwz'),
                    'tandem_elo' => $input->post->getFloat('tandem_elo', 1500),
                    'active' => $input->post->getInt('active', 0),
                ], $input->post->getInt('id', 0));
                break;
            case 'delete_player':
                Service::deletePlayer($input->post->getInt('id'));
                break;
            case 'create_tournament':
                $id = Service::createTournament([
                    'title'=>$input->post->getString('title'), 'event_date'=>$input->post->getString('event_date'),
                    'tournament_type'=>$input->post->getCmd('tournament_type','tandem'), 'prizes'=>(array)$input->post->get('prizes', [], 'array'), 'format'=>$input->post->getCmd('format','swiss_fixed'), 'discipline'=>$input->post->getCmd('discipline','classic'), 'rounds'=>$input->post->getInt('rounds',5),
                    'nickname_only'=>$input->post->getInt('nickname_only',$input->post->getCmd('tournament_type','tandem')==='single'?2:1), 'rating_mode'=>$input->post->getCmd('rating_mode','auto'), 'published'=>$input->post->getInt('published',0),
                ], $userId);
                $input->post->set('return_view', 'tournaments');
                $input->post->set('return_id', $id);
                break;
            case 'add_participants':
                Service::addParticipants($input->post->getInt('tournament_id'), (array)$input->post->get('player_ids', [], 'array'), ($expected=$input->post->getInt('expected_rounds',-1))>=0?$expected:null);
                break;
            case 'remove_participant':
                Service::removeParticipant($input->post->getInt('tournament_id'),$input->post->getInt('player_id'));break;
            case 'add_point_adjustment':
                Service::addPointAdjustment($input->post->getInt('tournament_id'),$input->post->getInt('player_id'),$input->post->getFloat('points'),$input->post->getString('reason'),$userId);break;
            case 'correct_single_pairings':
                Service::correctSinglePairings($input->post->getInt('tournament_id'),$input->post->getInt('round_id'),(array)$input->post->get('correct_pairs',[],'array'),$input->post->getInt('correct_bye'),$input->post->getString('revision'));break;
            case 'set_participant_active':
                $active=$input->post->getInt('active',-1);
                if(!in_array($active,[0,1],true))throw new \RuntimeException('Ungültiger Teilnehmerstatus.');
                Service::setParticipantActive($input->post->getInt('tournament_id'),$input->post->getInt('player_id'),(bool)$active,$input->post->getInt('expected_rounds',-1));
                break;
            case 'create_fixed_team':
                Service::createFixedTeam($input->post->getInt('tournament_id'), $input->post->getInt('player1_id'), $input->post->getInt('player2_id'), $input->post->getString('team_name'));
                break;
            case 'delete_team':
                Service::deleteTeam($input->post->getInt('team_id'));
                break;
            case 'randomize_teams':
                Service::createRandomTeams($input->post->getInt('tournament_id'));
                break;
            case 'set_team_name':
                Service::setTeamName($input->post->getInt('team_id'), $input->post->getString('team_name'));
                break;
            case 'change_rating_mode':
                Service::changeRatingMode($input->post->getInt('tournament_id'), $input->post->getCmd('rating_mode'));
                break;
            case 'change_round_count':
                Service::changeRoundCount($input->post->getInt('tournament_id'), $input->post->getInt('rounds'));
                break;
            case 'generate_round':
                $mode=$input->post->getCmd('pairing_mode','swiss');
                $expected=$input->post->getInt('expected_rounds',-1);
                if($mode!=='swiss'&&$expected<0)throw new \RuntimeException('Ungültiger Rundenstand.');
                Service::nextRound($input->post->getInt('tournament_id'),false,$expected>=0?$expected:null,$mode,$mode==='manual'?(array)$input->post->get('manual_pairs',[],'array'):[],$input->post->getInt('manual_bye',0));
                break;
            case 'delete_tournament':
                Service::deleteTournament($input->post->getInt('tournament_id'));
                $input->post->set('return_view','tournaments');
                $input->post->set('return_id',0);
                break;
            case 'change_prizes':
                Service::setPrizeConfig($input->post->getInt('tournament_id'),(array)$input->post->get('prizes',[],'array'));
                break;
            case 'change_nickname_only':
                Service::setTournamentFlag($input->post->getInt('tournament_id'), 'nickname_only', $input->post->getInt('nickname_only',0));
                break;
            case 'single_result':
            case 'single_correct':
                Service::setSingleResult($input->post->getInt('return_id'), $input->post->getInt('game_id'), $input->post->getCmd('result'), $input->post->getCmd('expected_result',''), $userId, true, $task==='single_correct');
                break;
            case 'correct_result':
            case 'set_result':
                Service::setMatchResult($input->post->getInt('match_id'), $input->post->getInt('winner_team_id'), $userId, true, $input->post->getInt('return_id'), $input->post->getInt('expected_winner', 0), $task === 'correct_result');
                break;
            case 'finalize_tournament':
                Service::finalizeTournament($input->post->getInt('tournament_id'));
                break;
            case 'toggle_published':
                Service::setTournamentFlag($input->post->getInt('tournament_id'), 'published', $input->post->getInt('value'));
                break;
            case 'toggle_archived':
                Service::setTournamentFlag($input->post->getInt('tournament_id'), 'archived', $input->post->getInt('value'));
                break;
            default:
                throw new \RuntimeException('Unbekannte Aktion.');
        }
    }
}
