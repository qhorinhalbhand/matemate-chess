<?php
require __DIR__.'/../com_matemate/admin/src/Shared/TournamentRules.php';
use MateMate\Component\MateMate\Administrator\Shared\TournamentRules as T;
$failed=0;
function check($name,$fn){global $failed;try{if(!$fn())throw new RuntimeException('unexpected result');echo "PASS: $name\n";}catch(Throwable $e){++$failed;echo "FAIL: $name: {$e->getMessage()}\n";}}
$identity=fn($rights)=>new class($rights){function __construct(private array $rights){} function authorise($a,$c){return in_array($a,$this->rights,true);} public bool $guest=false;};
check('Event edit ACL',function()use($identity){
    foreach(['rename_event','change_format'] as $task){
        if(!T::canFrontendTask($identity(['matemate.run']),$task) || T::canFrontendTask($identity(['matemate.report']),$task)
            || T::canAdminTask($identity(['core.manage']),$task) || !T::canAdminTask($identity(['core.manage','core.edit']),$task))return false;
    }
    return true;
});
check('Youth role can create and manage events, not player records',function()use($identity){$u=$identity(['core.manage','matemate.organize','matemate.run','matemate.correct']);return T::canAdminTask($u,'create_tournament')&&T::canAdminTask($u,'add_participants')&&!T::canAdminTask($u,'save_player',0)&&!T::canAdminTask($u,'save_player',1)&&!T::canAdminTask($u,'delete_player');});
check('Frontend-only director cannot administer or create/delete events',function()use($identity){$u=$identity(['matemate.run']);return T::canFrontendManage($u)&&T::canFrontendTask($u,'add_participants')&&T::canFrontendTask($u,'finalize_tournament')&&!T::canFrontendTask($u,'create_tournament')&&!T::canFrontendTask($u,'delete_tournament')&&!T::canFrontendTask($u,'save_player')&&!T::canAdminTask($u,'add_participants');});
check('Guest cannot enter management even if ACL is misconfigured',function()use($identity){$u=$identity(['matemate.run']);$u->guest=true;return !T::canFrontendManage($u)&&!T::canFrontendTask($u,'add_participants');});
check('Legacy admin rights and separate corrections are preserved',function()use($identity){$u=$identity(['core.manage','core.edit','core.create']);return T::canAdminTask($u,'save_player',1)&&T::canAdminTask($u,'create_tournament')&&!T::canAdminTask($u,'correct_result')&&!T::canFrontendManage($u);});
check('Round and adjustment actions require the right Joomla role',function()use($identity){
    $guest=$identity(['matemate.run']); $guest->guest=true;
    foreach (['edit_round','remove_adjustment','round_state'] as $task) {
        if (T::canFrontendTask($identity(['matemate.report']),$task)
            || T::canFrontendTask($guest,$task)
            || T::canAdminTask($identity(['core.manage']),$task)
            || !T::canAdminTask($identity(['core.manage','matemate.organize']),$task)
            || !T::canFrontendTask($identity(['matemate.run']),$task)) return false;
    }
    return true;
});
class ReleaseTestLanguage {
    public static function _($key) {
        $labels = parse_ini_file(__DIR__.'/../com_matemate/admin/language/de-DE/com_matemate.ini', false, INI_SCANNER_RAW);
        return $labels[$key] ?? $key;
    }
}
class_alias(ReleaseTestLanguage::class, 'Joomla\\CMS\\Language\\Text');
check('Release metadata has correct version and roadmap',function(){require __DIR__.'/../com_matemate/admin/src/Shared/ReleaseInfo.php';$r=\MateMate\Component\MateMate\Administrator\Shared\ReleaseInfo::class;return str_contains(file_get_contents(__DIR__.'/../com_matemate/matemate.xml'),'<version>'.$r::VERSION.'</version>')&&!str_contains($r::render(),'Beta 16')&&str_contains($r::render(),$r::VERSION.(str_contains($r::VERSION,'-rc.')?' Release Candidate':' Stable'))&&str_contains($r::render(),'Vereinsmannschaften')&&str_contains($r::render(),'1.5.0')&&substr_count($r::render(),'<li>')===8;});
exit($failed?1:0);
