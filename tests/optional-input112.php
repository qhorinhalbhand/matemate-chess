<?php
namespace Joomla\CMS {
    class Factory {
        static function getApplication() { return new self(); }
        function getIdentity() { return (object)['id'=>10]; }
    }
}
namespace MateMate\Component\MateMate\Administrator\Shared {
    define('_JEXEC',1);
    require __DIR__.'/../com_matemate/admin/src/Shared/TournamentActions.php';
    class TaskRights { static function check(...$args) {} }
    class Venues {
        static function saveFromForm(object $user,int $id,array $data) { verify($id===0); }
    }
    class OpeningBook {
        static function save(int $id,string $name,string $moves,string $eco,string $notation) { verify($id===0 && $notation==='auto'); }
    }
    class MateMateService {
        static function createFixedTeam(int $id,int $a,int $b,string $name) { verify($name===''); }
        static function correctSinglePairings(int $id,int $round,array $pairs,int $bye,string $revision) { verify($bye===0); }
        static function setRanking(int $id,array $ranking,bool $confirmed,int $user,string $revision,string $template,string $title) {
            verify($template==='' && $title==='');
        }
    }
    function verify(bool $ok): void {
        if (!$ok) throw new \RuntimeException('Unexpected optional field value');
    }
    $post=new class {
        function getInt($key,$default=null) {
            return ['tournament_id'=>2,'player1_id'=>3,'player2_id'=>4,'round_id'=>5][$key]??$default;
        }
        function getString($key,$default=null) { return ['revision'=>'a','ranking_revision'=>'b','opening_name'=>'Test'][$key]??$default; }
        function getCmd($key,$default=null) { return $default; }
        function get($key,$default=null,$filter=null) { return $default; }
    };
    $fail=[];
    foreach (['save_venue','save_opening','create_fixed_team','correct_single_pairings','change_ranking'] as $task) {
        try { TournamentActions::execute($task,(object)['post'=>$post]); }
        catch (\TypeError $e) { $fail[]=$task.' '.$e->getMessage(); }
    }
    if ($fail) throw new \RuntimeException(implode("\n",$fail));
    echo "PASS: optional action inputs\n";
}
