<?php
use MateMate\Component\MateMate\Administrator\Shared\{Maintenance,MatchForecast};
define('_JEXEC',1);
$root=__DIR__.'/../com_matemate';
function verify101(bool $test,string $reason):void {if (!$test) throw new RuntimeException($reason);}
foreach (['forecast','result_log','deleted_title','registration_minutes','officials','club_id','fide_id'] as $name) {
    verify101(str_contains(file_get_contents("$root/admin/sql/install.mysql.utf8.sql"),'`'.$name.'`')
        && str_contains(file_get_contents("$root/script.php"),"'$name'"),"Missing $name");
}
foreach (['catalog_clubs','maintenance_log'] as $table) {
    verify101(str_contains(file_get_contents("$root/admin/sql/updates/mysql/1.0.1.sql"),'#__matemate_'.$table),'migration '.$table);
}
require "$root/admin/src/Shared/Maintenance.php";
$actor=new class {
    public $id=1, $guest=false, $rights=[];
    public function authorise($a,$c=null){return in_array($a,$this->rights,true);}
};
$actor->rights=['core.manage','core.delete','matemate.organize'];
verify101(!Maintenance::allowed($actor),'ordinary manager');
$actor->rights[]='core.admin';
verify101(Maintenance::allowed($actor),'super user');
$actor->guest=true;
verify101(!Maintenance::allowed($actor),'guest');
echo "PASS 1.0.1 schema and maintenance permissions\n";

require "$root/admin/src/Shared/OpenSkill.php";
$engine=\MateMate\Component\MateMate\Administrator\Shared\OpenSkill::class;
$a=[['mu'=>18,'sigma'=>5],['mu'=>39,'sigma'=>7]];
$b=[['mu'=>26,'sigma'=>3],['mu'=>22,'sigma'=>4]];
foreach ([true,false] as $win) verify101($engine::predict($a,$b)===$engine::rate($a,$b,$win)['probability'],'Same forecast before either result');
echo "PASS prospective probabilities\n";
