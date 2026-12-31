<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

require_once __DIR__.'/Rights.php';

/** Extra gates after Joomla access and CSRF validation. */
final class TaskRights
{
    public static function demand(object $user,string $code,array $scope=[]): void
    {
        if (!Rights::allows($user,$code,$scope)) throw new \RuntimeException('Keine Berechtigung · '.$code,403);
    }

    public static function check(object $user,string $task,object $post,bool $dispatcher=false): void
    {
        if (!Rights::configured()) return;
        $id=$post->getInt('id',0);
        $tid=$post->getInt('tournament_id',0);
        if (in_array($task,['single_result','set_result','single_correct','correct_result'],true)
            && $dispatcher) {
            $target=$post->getInt('return_id');
            if ($target<=0 || ($tid && $tid!==$target)) throw new \RuntimeException('Ungültiges Turnier.',403);
            $tid=$target;
        }
        $scope=['tournament'=>$tid];
        $codes=match($task){
            'save_player'=>$id?'B07':'B06','delete_player'=>'B09',
            'save_venue'=>$id?'I04':'I03','status_venue'=>'I05','delete_venue'=>'I06',
            'save_opening'=>$id?'J01 J03':'J01 J02','delete_opening'=>'J01 J04',
            'create_tournament','create_consolation'=>'C02',
            'board_event'=>'C01',
            'rename_event','change_nickname_only'=>'C03',
            'change_position'=>'E18',
            'change_opening'=>'E19 J01 J05',
            'change_comment'=>(array)$post->get('opening_plan',[],'array')?'C03 E19 J01 J05':'C03 E19 J05',
            'toggle_published','toggle_archived'=>'C05',
            'delete_tournament'=>MateMateService::tournament($tid)?->status==='planned'?'C06':'C07',
            'change_format'=>'C09','change_round_count'=>'C10',
            'change_ranking','change_rule_profile'=>'C11',
            'change_rating_mode'=>'C12','change_venue'=>'C14 I01',
            'change_event_details'=>'C10 C15','change_prizes'=>'C16',
            'add_participants'=>MateMateService::tournament($tid)?->status==='planned'?'D02':'D06',
            'onsite_player'=>'D02 D03','remove_participant'=>'D04','set_participant_active'=>'D07','withdraw_player'=>'D08',
            'create_fixed_team','delete_team','randomize_teams','set_team_name'=>'D10',
            'change_seed'=>'D11','set_start_numbers'=>'D12',
            'generate_round'=>$post->getCmd('pairing_mode')==='manual'?'E03':'E02',
            'correct_single_pairings'=>'E04 E11',
            'round_state'=>match($post->getCmd('op')){'publish'=>'E05','start'=>'E06','confirm'=>'E14',default=>'-'},
            'edit_round'=>match($post->getCmd('op')){'replace','team'=>'E04 D09',default=>'E07'},
            'single_result','set_result','submit_result'=>'E08',
            'correct_result','single_correct'=>'E09','playoff_result'=>'E17',
            'add_point_adjustment'=>'E12','remove_adjustment'=>'E13',
            'finalize_tournament'=>'E15','record_decision'=>'E20',
            'series_team'=>'G03 G04 G05','series_save'=>$post->getInt('series_id')?'G03 G05 G07':'G02 G05 G07',
            'series_archive','series_unarchive'=>'G08','series_link','series_unlink'=>'G04',
            'software_approve'=>'N13','software_settings'=>'N11','software_check'=>'N12',
            'setup_roles','rights_save'=>'N08','maintenance_purge'=>'N14',
            default=>'-',
        };
        if ($task==='generate_round' && ($phase=$post->get('phase_action',[],'array'))) {
            $codes='E02 '.match($phase['op']??'') {
                'preview','cancel'=>'C03 C09 C10 C11 E03',
                'start'=>'E01 E05',
                'advance'=>isset($phase['order'])?'E03 E05':'E05',
                'decide'=>'E17 E20','play'=>'E17 E05',
                'shorten'=>'C10','undo','revert'=>'E07','next'=>'E05',default=>'-',
            };
        }
        if (str_starts_with($task,'series_')) {
            $scope=['series'=>$post->getInt('series_id')];
            if ($post->getInt('event_id')) $scope['tournament']=$post->getInt('event_id');
        }
        if (in_array($task,['save_player','delete_player'],true)) $scope=[];
        if (in_array($task,['save_venue','status_venue','delete_venue'],true)) $scope=['venue'=>$id];
        if ($task==='change_format' && (str_ends_with($post->getString('target_format'),':960')
            || MateMateService::tournament($tid)?->discipline==='960')) $codes.=' E18';
        if ($task==='change_format' && (str_ends_with($post->getString('target_format'),':opening')
            || MateMateService::tournament($tid)?->discipline==='opening')) $codes.=' E19 J01 J05';
        if ($task==='change_opening') {
            $event=MateMateService::tournament($tid);
            if (!$event || ($event->discipline??'')!=='opening') throw new \RuntimeException('E19',403);
            if (!$event->published) $codes.=' C01';
        }
        if ($task==='change_position') {
            $event=MateMateService::tournament($tid);
            if (!$event || ($event->discipline??'')!=='960') throw new \RuntimeException('Chess960',403);
            if (!$event->published) $codes.=' C01';
        }
        if ($task==='change_ranking' && $post->getString('ranking_title','')!=='') $codes.=' J07';
        if ($task==='create_tournament') {
            if ($post->getCmd('discipline')==='opening') $codes.=' E19 J01 J05';
            if ($post->getCmd('discipline')==='960') $codes.=' E18';
            $scope=Rights::central() && $post->getInt('youth_event')===1?['area'=>1]:[];
            if ($post->getInt('new_series')) self::demand($user,'G04',['series'=>$post->getInt('new_series')]);
            if (Rights::central()) {
                $codes.=' C09 C10 C11 C12 C13 C14 C15 C16';
                if ($scope && !empty(Rights::youth()['private']) && $post->getInt('published')) throw new \RuntimeException('N06',403);
            }
            if ($post->getInt('published')) $codes.=' C05';
        }
        if (in_array($task,['change_prizes','create_tournament'],true)) {
            $amounts=static fn(array $p)=>array_filter($p,static fn($v,$k)=>str_ends_with($k,'_amount') && $v!=='',ARRAY_FILTER_USE_BOTH);
            $previous=$task==='change_prizes'?json_decode(MateMateService::tournament($tid)?->prize_config??'{}',true):[];
            if ($amounts((array)$post->get('prizes',[],'array'))!=$amounts((array)$previous)) $codes.=' C17';
        }
        if ($task==='toggle_published' && !empty(Rights::youth()['private']) && Rights::youthEvent($tid)
            && !MateMateService::tournament($tid)?->published) throw new \RuntimeException('N06',403);
        if ($codes==='E08' || $codes==='E09') {
            if ($tid<=0) throw new \RuntimeException('Ungültiges Turnier.',403);
            if ($post->getString('expected_result','')!=='' || $post->getInt('expected_winner')) $codes.=' E09';
            if ($post->getInt('forfeit') || str_contains($post->getCmd('result',''),'forfeit')) $codes.=' E10';
            if ($post->getCmd('result','')==='assign') $codes.=' E04';
            if ($duel=(array)$post->get('duel',[],'array')) {
                $codes.=' E09';
                if (isset($duel['decision'])) $codes.=' E20';
            }
        }
        if (in_array($task,['delete_team','set_team_name'],true)
            && !in_array($post->getInt('team_id'),array_map('intval',array_column(MateMateService::fixedTeams($tid),'id')),true)) {
            throw new \RuntimeException('Ungültiges Team.',403);
        }
        foreach (explode(' ',$codes) as $code) self::demand($user,$code,$scope);
        if ($dispatcher && (str_starts_with($codes,'E08') || str_starts_with($codes,'E09'))) {
            $event=MateMateService::tournament($tid);
            if (!$event || $event->archived || $event->status!=='active') throw new \RuntimeException('Turnier gesperrt.',403);
            if (!$event->published) self::demand($user,'C01',$scope);
        }
    }
}
