<?php
use Joomla\CMS\Component\ComponentHelper;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\RegistrationDesk;
check('Local combined registration with two persistent identities, privacy, duplicates and rollback',function()use($db){
    require_once __DIR__.'/../../com_matemate/admin/src/Shared/RegistrationDesk.php';
    $tid=createEvent('unrated');
    $db->sql("UPDATE #__matemate_tournaments SET published=1 WHERE id=?",[$tid]);
    $db->sql("INSERT INTO #__matemate_catalog (source,external_id,fide_id,name,first_name,last_name,club,birth_year,birth_date,dwz,elo,rapid_elo,blitz_elo) VALUES
        ('dsb','NU671','90123','López, Iris','Iris','López','Testclub',2002,'2002-02-04',1510,0,0,0),
        ('fide','90123','','López, Iris','Iris','López','',2002,NULL,0,1600,1640,1550)");
    $user=new class{
        public $id=555;
        function authorise($a,$c){return $a==='matemate.run';}
        function getAuthorisedGroups(){return [];}
    };
    ComponentHelper::$params['rights_bindings']=[['user'=>555,'role'=>7,'tournament'=>[$tid]]];
    $search=fn($q)=>RegistrationDesk::search($user,$tid,$q,'all');
    foreach(['Iris López','Testclub','90123','NU671'] as $q){
        $rows=$search($q);
        if(count($rows)!==1 || str_contains(json_encode($rows),'2002-02-04'))return false;
    }
    $item=$rows[0];
    ComponentHelper::$params['rights_bindings'][0]['role']=8;
    try{S::registerOnsite($user,$tid,$item);return false;}catch(RuntimeException){}
    ComponentHelper::$params['rights_bindings'][0]['role']=7;
    S::registerOnsite($user,$tid,$item);
    $p=$db->setQuery("SELECT * FROM #__matemate_players WHERE last_name='López'")->loadObject();
    if(!$p || $p->membership_status!=='guest'||$p->public_visibility!=='hidden'||$p->birth_date||$p->birth_year!=2002||
        $p->dwz!=1510||$p->elo!=1600||$p->rapid_elo!=1640||$p->blitz_elo!=1550)return false;
    if(count($db->setQuery("SELECT * FROM #__matemate_catalog_links WHERE player_id=".$p->id)->loadObjectList())!==2)return false;
    try{S::registerOnsite($user,$tid,$item);return false;}catch(DomainException $e){if($e->getMessage()!=='COM_MATEMATE_REG_REGISTERED')return false;}
    try{S::onsitePlayer($tid,'Iris','López');return false;}catch(RuntimeException){}
    $rows=$search('López');
    return count($rows)===1 && $rows[0]['status']==='registered' && count(S::tournamentPlayers($tid,S::tournament($tid)))===1;
});
