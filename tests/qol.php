<?php
require __DIR__.'/../com_tandem/admin/src/Shared/TournamentRules.php';
use Tandem\Component\Tandem\Administrator\Shared\TournamentRules as T;
$failed=0;
function check($name,$fn){global $failed;try{if(!$fn())throw new RuntimeException('unexpected result');echo "PASS: $name\n";}catch(Throwable $e){++$failed;echo "FAIL: $name: {$e->getMessage()}\n";}}
$identity=fn($rights)=>new class($rights){function __construct(private array $rights){} function authorise($a,$c){return in_array($a,$this->rights,true);} public bool $guest=false;};
check('Youth role can create and manage events, not player records',function()use($identity){$u=$identity(['core.manage','tandem.organize','tandem.run','tandem.correct']);return T::canAdminTask($u,'create_tournament')&&T::canAdminTask($u,'add_participants')&&!T::canAdminTask($u,'save_player',0)&&!T::canAdminTask($u,'save_player',1)&&!T::canAdminTask($u,'delete_player');});
check('Frontend-only director cannot administer or create/delete events',function()use($identity){$u=$identity(['tandem.run']);return T::canFrontendManage($u)&&T::canFrontendTask($u,'add_participants')&&T::canFrontendTask($u,'finalize_tournament')&&!T::canFrontendTask($u,'create_tournament')&&!T::canFrontendTask($u,'delete_tournament')&&!T::canFrontendTask($u,'save_player')&&!T::canAdminTask($u,'add_participants');});
check('Guest cannot enter management even if ACL is misconfigured',function()use($identity){$u=$identity(['tandem.run']);$u->guest=true;return !T::canFrontendManage($u)&&!T::canFrontendTask($u,'add_participants');});
check('Legacy admin rights and separate corrections are preserved',function()use($identity){$u=$identity(['core.manage','core.edit','core.create']);return T::canAdminTask($u,'save_player',1)&&T::canAdminTask($u,'create_tournament')&&!T::canAdminTask($u,'correct_result')&&!T::canFrontendManage($u);});
class ReleaseTestLanguage {
    public static function _($key) {
        $labels = parse_ini_file(__DIR__.'/../com_tandem/admin/language/de-DE/com_tandem.ini', false, INI_SCANNER_RAW);
        return $labels[$key] ?? $key;
    }
}
class_alias(ReleaseTestLanguage::class, 'Joomla\\CMS\\Language\\Text');
check('Release metadata has correct version and roadmap',function(){require __DIR__.'/../com_tandem/admin/src/Shared/ReleaseInfo.php';$r=\Tandem\Component\Tandem\Administrator\Shared\ReleaseInfo::class;return str_contains(file_get_contents(__DIR__.'/../com_tandem/tandem.xml'),'<version>'.$r::VERSION.'</version>')&&!str_contains($r::render(),'Beta 16')&&str_contains($r::render(),'1.0.0-beta19')&&str_contains($r::render(),'1.0.0 RC1')&&str_contains($r::render(),'Startnummern');});
exit($failed?1:0);
