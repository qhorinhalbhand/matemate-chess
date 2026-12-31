<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as Service;

final class TournamentActions
{
    private static function afterPlay(string $trigger): void
    {
        try {
            require_once __DIR__.'/Archive.php';
            Archive::automatic(Service::db(),$trigger);
        } catch (\Throwable) {
            // The sporting transaction has already committed.
            Factory::getApplication()->enqueueMessage(\Joomla\CMS\Language\Text::_('COM_MATEMATE_DATA_AUTO_FAILED'),'warning');
        }
    }

    private static function positionNumber(object $post):int
    {
        $raw=$post->getString('position960','');
        return preg_match('/^[0-9]{1,3}$/D',$raw)?(int)$raw:-1;
    }

    public static function quick(string $task,object $post): bool
    {
        return $post->getInt('event_feedback') && $post->getCmd('return_view')==='tournaments'
            && (($task==='board_event' && in_array($post->getCmd('board_action'),['result','formation','team','lineup'],true)) || in_array($task,['single_result','single_correct','set_result','correct_result',
                'onsite_player','add_participants','remove_participant','set_participant_active',
                'withdraw_player','create_fixed_team','delete_team','set_team_name','set_start_numbers'],true));
    }

    public static function execute(string $task, $input): void
    {
        $userId = (int) Factory::getApplication()->getIdentity()->id;
        TaskRights::check(Factory::getApplication()->getIdentity(),$task,$input->post,true);
        switch ($task) {
            case 'board_event':
                if ($input->post->getInt('tournament_id')<1) throw new \RuntimeException('C01',403);
                Service::boardEvent($input->post,Factory::getApplication()->getIdentity());
                break;
            case 'record_decision':
                if (!Rights::configured()) throw new \RuntimeException('E20',403);
                Service::recordDecision($input->post->getInt('tournament_id'),$input->post->getString('reason'));
                break;
            case 'onsite_player':
                if (!Rights::configured()) throw new \RuntimeException('D03',403);
                RegistrationDesk::authorize(Factory::getApplication()->getIdentity(),Service::tournament($input->post->getInt('tournament_id')));
                Service::onsitePlayer($input->post->getInt('tournament_id'),$input->post->getString('first_name'),$input->post->getString('last_name'));
                break;
            case 'save_player':
                // A profile-only edit must never persist the rounded presentation value.
                $ratings = [];
                foreach (['tandem_elo', 'chess960_elo'] as $field) {
                    $value = $input->post->getString($field, '');
                    $original = $input->post->getString('original_' . $field, '');
                    if ($value !== '' && ($original === '' || (float)$value !== (float)$original)) {
                        if (!is_numeric($value) || !is_finite((float)$value)) {
                            throw new \InvalidArgumentException('Ungültige Wertungszahl.');
                        }
                        $ratings[$field] = (float)$value;
                    }
                }
                $id=$input->post->getInt('id',0);
                Service::savePlayer(PlayerProfile::authorize(Factory::getApplication()->getIdentity(),$id,$ratings + [
                    'membership_status'=>$input->post->getCmd('membership_status',null),
                    'joined_on'=>$input->post->getString('joined_on',null),
                    'permit_status'=>$input->post->getCmd('permit_status',null),
                    'first_name' => $input->post->getString('first_name'),
                    'last_name' => $input->post->getString('last_name'),
                    'nickname' => $input->post->getString('nickname'),
                    'club' => $input->post->getString('club',''),
                    'birth_year' => $input->post->getInt('birth_year',0), 'birth_date' => $input->post->getString('birth_date',''), 'gender' => $input->post->getCmd('gender',''),
                    'elo'=>$input->post->getInt('elo',0),
                    'rapid_elo'=>$input->post->getInt('rapid_elo',0),
                    'blitz_elo'=>$input->post->getInt('blitz_elo',0),
                    'estimate_960'=>(bool)$input->post->getInt('estimate_960',0),
                    'reset_chess960'=>(bool)$input->post->getInt('reset_chess960',0),
                    'dwz' => $input->post->getInt('dwz'),
                    'reset_tandem'=>(bool)$input->post->getInt('reset_tandem',0),
                    'active' => $input->post->getInt('active', 0),
                    'age_prizes' => $input->post->getInt('age_prizes', 0),
                    'visibility_revision'=>$input->post->get('visibility_revision','','raw'),
                    'show_directory'=>$input->post->get('show_directory',null,'raw'),
                    'show_ranking'=>$input->post->get('show_ranking',null,'raw'),
                    'public_visibility' => $input->post->getString('public_visibility', '') ?: null,
                ]),$id);
                break;
            case 'delete_player':
                if (!Rights::allows(Factory::getApplication()->getIdentity(),'B09',['player'=>$input->post->getInt('id')])) {
                    throw new \DomainException('COM_MATEMATE_CATALOG_DENIED');
                }
                Service::deletePlayer($input->post->getInt('id'));
                break;
            case 'save_venue':
                Venues::saveFromForm(Factory::getApplication()->getIdentity(),$input->post->getInt('id',0),(array)$input->post->get('venue',[],'raw'));
                break;
            case 'status_venue':
                Venues::status(Factory::getApplication()->getIdentity(),$input->post->getInt('id'),$input->post->getInt('active',-1));
                break;
            case 'delete_venue':
                Venues::remove($input->post->getInt('id'),$input->post->get('confirm_name','','raw'));
                break;
            case 'change_venue':
                Service::setVenue($input->post->getInt('tournament_id'),
                    Venues::choice($input->post,Factory::getApplication()->getIdentity(),true));
                break;
            case 'save_opening':
                OpeningBook::save($input->post->getInt('id',0),$input->post->getString('opening_name'),$input->post->get('opening_moves','','raw'),
                    $input->post->getString('eco',''),$input->post->getCmd('notation','auto'));
                break;
            case 'delete_opening':
                OpeningBook::remove($input->post->getInt('id'),$input->post->get('confirm_name','','raw'));
                break;
            case 'rename_event':
                Service::renameEvent($input->post->getInt('tournament_id'),$input->post->getString('title'),
                    $input->post->getString('event_revision'),Factory::getApplication()->getIdentity()->authorise('core.admin','com_matemate'));
                break;
            case 'change_format':
                Service::changeFormat($input->post->getInt('tournament_id'),$input->post->getString('target_format'),
                    $input->post->getString('event_revision'),$input->post->getInt('confirm_format')===1,$userId);
                break;
            case 'change_opening':
                $post=$input->post;
                Service::setOpening($post->getInt('tournament_id'),$post->getInt('plan_revision',-1),$post->getInt('plan_round'),
                    $post->getCmd('plan_op'),$post->getString('plan_id',''),OpeningPlan::input($post));
                break;
            case 'change_position':
                if ($input->post->getInt('confirm960')!==1) throw new \DomainException('Chess960');
                Service::set960($input->post->getInt('tournament_id'),$input->post->getInt('revision960',-1),
                    $input->post->getInt('round960'),$input->post->getCmd('op960'),self::positionNumber($input->post),
                    ['unique'=>$input->post->getInt('unique960')===1,'exclude518'=>$input->post->getInt('exclude518')===1]);
                break;
            case 'change_comment':
                Service::setComment($input->post->getInt('tournament_id'),$input->post->getString('event_comment',''),
                    $input->post->get('opening_plan',[],'array'),$input->post->getInt('drawn',0));
                break;
            case 'change_rule_profile':
                Service::setRuleMode($input->post->getInt('tournament_id'),$input->post->getCmd('rule_mode'),
                    $input->post->getInt('rules_confirm')===1,$input->post->getString('rules_revision'));
                break;
            case 'create_tournament':
                $user=Factory::getApplication()->getIdentity();
                $sid=$input->post->getInt('new_series');
                if ($sid && !TournamentRules::canManageSeries($user)) throw new \DomainException('COM_MATEMATE_VENUE_INVALID');
                if ($input->post->getString('ranking_template','')!=='') TaskRights::demand($user,'J06');
                $id = Service::createTournament(TournamentCalendar::input($input->post)+[
                    'alias_options'=>AliasBook::options($input->post),
                    'opening_config'=>$input->post->getCmd('discipline')==='opening'?OpeningPlan::input($input->post):null,
                    'mode960'=>$input->post->getCmd('mode960','round'),'position960'=>self::positionNumber($input->post),'confirm960'=>$input->post->getInt('confirm960')===1,
                    'publish960'=>$input->post->getCmd('publish960','pairs'),
                    'unique960'=>$input->post->getInt('unique960',1)===1,'exclude518'=>$input->post->getInt('exclude518')===1,
                    'ranking_template'=>$input->post->getString('ranking_template',''),
                    'ranking'=>(array)$input->post->get('ranking',[],'array'),
                    'youth_event'=>Rights::central() && $input->post->getInt('youth_event')===1,
                    'new_series'=>$sid,'venue'=>Venues::choice($input->post,$user,true),
                    'rule_mode'=>$input->post->getCmd('rule_mode','club'),'rules_confirm'=>$input->post->getInt('rules_confirm'),
                    'official'=>$input->post->getCmd('official','none'),'acceleration'=>$input->post->getCmd('acceleration','none'),
                    'event_comment'=>$input->post->getString('event_comment',''),
                    'bye_points'=>$input->post->getString('bye_points',''),
                    'allow_repeats'=>$input->post->getInt('allow_repeats',0),
                    'whist_short'=>$input->post->getInt('whist_short',0),
                    'ko_rules'=>(array)$input->post->get('ko_rules',[],'array'),
                    'seed'=>(array)$input->post->get('seed',[],'array'),
                    'round_days'=>$input->post->get('round_days','','raw'),
                    'expected_entries'=>$input->post->getInt('expected_entries',0),
                    'registration_minutes'=>$input->post->get('registration_minutes','30','raw'),
                    'officials'=>(array)$input->post->get('officials',[],'array'),
                    'event_time'=>$input->post->getString('event_time',''), 'time_control'=>$input->post->getString('time_control',''),
                    'age_year'=>$input->post->get('age_year',null,'raw'),
                    'age_group'=>$input->post->get('age_group',null,'raw'),
                    'title'=>$input->post->getString('title'), 'event_date'=>$input->post->getString('event_date'),
                    'tournament_type'=>$input->post->getCmd('tournament_type','tandem'), 'prizes'=>(array)$input->post->get('prizes', [], 'array'), 'format'=>$input->post->getCmd('format','swiss_fixed'), 'discipline'=>$input->post->getCmd('discipline','classic'), 'rounds'=>$input->post->getInt('rounds',5),
                    'nickname_only'=>$input->post->getInt('nickname_only',$input->post->getCmd('tournament_type','tandem')==='single'?2:1), 'rating_mode'=>$input->post->getCmd('rating_mode','auto'), 'published'=>$input->post->getInt('published',0),
                ], $userId);
                $input->post->set('return_view', 'tournaments');
                $input->post->set('return_id', $id);
                break;
            case 'playoff_result':
                Service::playoffResult($input->post->getInt('tournament_id'),$input->post->getString('revision'),$input->post->getCmd('result'));
                break;
            case 'create_consolation':
                $id=Service::createConsolation($input->post->getInt('tournament_id'),
                    $input->post->getCmd('consolation_mode'),$input->post->getInt('rounds',5),$userId,
                    $input->post->getString('event_time',''),$input->post->get('registration_minutes','30','raw'),
                    (array)$input->post->get('officials',[],'array'));
                $input->post->set('return_view','tournaments');
                $input->post->set('return_id',$id);
                break;
            case 'add_participants':
                $ids=(array)$input->post->get('player_ids', [], 'array');
                if ($input->post->getInt('picker_start')) {
                    $packed=$input->post->get('picker_ids',null,'raw');
                    if (!$input->post->getInt('picker_end') || ($packed!==null &&
                        (!is_string($packed) || !preg_match('/^\d++(?:,\d++)*+$/D',$packed)))) {
                        throw new \InvalidArgumentException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_PICK_INCOMPLETE'));
                    }
                    if ($packed!==null) $ids=explode(',',$packed);
                }
                if (Rights::configured()) {
                    $user=Factory::getApplication()->getIdentity();
                    foreach ($ids as $player) TaskRights::demand($user,'B03',['player'=>(int)$player]);
                }
                Service::addParticipants($input->post->getInt('tournament_id'), $ids, ($expected=$input->post->getInt('expected_rounds',-1))>=0?$expected:null);
                break;
            case 'remove_participant':
                Service::removeParticipant($input->post->getInt('tournament_id'),$input->post->getInt('player_id'));break;
            case 'round_state':
            case 'edit_round':
                $op=$input->post->getCmd('op','');
                $permitted=$task==='round_state'?['publish','start','confirm']:['reset','replace','team','reopen'];
                if (!in_array($op,$permitted,true) || (in_array($op,['reset','replace','team'],true) && $input->post->getInt('ack')!==1)) {
                    throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_ROUND_BLOCK'));
                }
                Service::roundAction($input->post->getInt('tournament_id'),$input->post->getInt('round_id',0),$op,
                    $input->post->getString('revision',''),$input->post->getInt('from',0),$input->post->getInt('to',0),$userId);
                if ($op==='confirm') self::afterPlay('round');
                break;
            case 'remove_adjustment':
                if ($input->post->getInt('ack')!==1) throw new \RuntimeException(\Joomla\CMS\Language\Text::_('COM_MATEMATE_ROUND_BLOCK'));
                Service::removeAdjustment($input->post->getInt('tournament_id'),$input->post->getInt('player_id'),
                    $input->post->getInt('entry',-1),$input->post->getString('revision',''));
                break;
            case 'add_point_adjustment':
                Service::addPointAdjustment($input->post->getInt('tournament_id'),$input->post->getInt('player_id'),EventDetails::points($input->post->getString('points')),$input->post->getString('reason'),$userId);break;
            case 'correct_single_pairings':
                Service::correctSinglePairings($input->post->getInt('tournament_id'),$input->post->getInt('round_id'),(array)$input->post->get('correct_pairs',[],'array'),$input->post->getInt('correct_bye',0),$input->post->getString('revision'));break;
            case 'withdraw_player':
                $post=$input->post;
                if ($post->getInt('confirmed')!==1) throw new \RuntimeException('Confirmation required.');
                Service::withdrawPlayer($post->getInt('tournament_id'),$post->getInt('player_id'),
                    $post->getInt('expected_rounds'),$post->getString('revision'),$post->getString('reason'),$userId);
                break;
            case 'set_participant_active':
                $active=$input->post->getInt('active',-1);
                if(!in_array($active,[0,1],true))throw new \RuntimeException('Ungültiger Teilnehmerstatus.');
                Service::setParticipantActive($input->post->getInt('tournament_id'),$input->post->getInt('player_id'),(bool)$active,$input->post->getInt('expected_rounds',-1));
                break;
            case 'create_fixed_team':
                Service::createFixedTeam($input->post->getInt('tournament_id'), $input->post->getInt('player1_id'), $input->post->getInt('player2_id'), $input->post->getString('team_name',''));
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
            case 'set_start_numbers':
                Service::setStartNumbers($input->post->getInt('tournament_id'),(array)$input->post->get('start_numbers',[],'array'),$input->post->getCmd('number_mode'));
                break;
            case 'generate_round':
                if ($phase=$input->post->get('phase_action',[],'array')) {
                    Service::phaseAction($input->post->getInt('tournament_id',0),$userId,$phase);
                    break;
                }
                $mode=$input->post->getCmd('pairing_mode','swiss');
                $expected=$input->post->getInt('expected_rounds',-1);
                if($mode!=='swiss'&&$expected<0)throw new \RuntimeException('Ungültiger Rundenstand.');
                Service::nextRound($input->post->getInt('tournament_id'),false,$expected>=0?$expected:null,$mode,$mode==='manual'?(array)$input->post->get('manual_pairs',[],'array'):[],$input->post->getInt('manual_bye',0),
                    $input->post->getInt('confirm_schedule',0)===1,$input->post->getInt('draft',0)===1);
                break;
            case 'delete_tournament':
                Service::deleteTournament($input->post->getInt('tournament_id'));
                $input->post->set('return_view','tournaments');
                $input->post->set('return_id',0);
                break;
            case 'change_event_details':
                Service::setEventDetails($input->post->getInt('tournament_id'), $input->post->getString('event_date'),
                    $input->post->getString('event_time',''), $input->post->getString('time_control',''),$input->post->get('round_days','','raw'),
                    $input->post->getInt('expected_entries',0),
                    $input->post->get('registration_minutes',null,'raw'),(!Rights::configured() || Rights::allows(Factory::getApplication()->getIdentity(),'C13',['tournament'=>$input->post->getInt('tournament_id')]))
                        ?$input->post->get('officials',null,'array'):null,
                    ['age_year'=>$input->post->get('age_year',null,'raw'),'age_group'=>$input->post->get('age_group',null,'raw')],
                    TournamentCalendar::input($input->post)+['documentPost'=>$input->post]);
                break;
            case 'change_ranking':
                Service::setRanking($input->post->getInt('tournament_id'),(array)$input->post->get('ranking',[],'array'),
                    $input->post->getInt('confirm_ranking')===1,$userId,$input->post->getString('ranking_revision'),
                    $input->post->getString('ranking_template',''),$input->post->getString('ranking_title',''));
                break;
            case 'change_seed':
                Service::changeSeed($input->post->getInt('tournament_id'),(array)$input->post->get('seed',[],'array'),
                    $input->post->getInt('seed_player',0),$input->post->getString('seed_manual',''),$userId);
                break;
            case 'change_prizes':
                Service::setPrizeConfig($input->post->getInt('tournament_id'),(array)$input->post->get('prizes',[],'array'));
                break;
            case 'change_nickname_only':
                Service::setTournamentFlag($input->post->getInt('tournament_id'), 'nickname_only', $input->post->getInt('nickname_only',0));
                break;
            case 'single_result':
            case 'single_correct':
                Service::setSingleResult($input->post->getInt('return_id'), $input->post->getInt('game_id'), $input->post->getCmd('result'), $input->post->getCmd('expected_result',''), $userId, true, $task==='single_correct',(array)$input->post->get('duel',[],'array'));
                break;
            case 'correct_result':
            case 'set_result':
                Service::setMatchResult($input->post->getInt('match_id'), $input->post->getInt('winner_team_id'), $userId, true, $input->post->getInt('return_id'), $input->post->getInt('expected_winner', 0), $task === 'correct_result',(bool)$input->post->getInt('forfeit'),(bool)$input->post->getInt('expected_forfeit'));
                break;
            case 'finalize_tournament':
                $tid=$input->post->getInt('tournament_id');
                Service::finalizeTournament($tid,!Rights::configured() || Rights::allows(Factory::getApplication()->getIdentity(),'E16',['tournament'=>$tid]));
                self::afterPlay('final');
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
