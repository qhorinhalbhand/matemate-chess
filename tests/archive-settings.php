<?php
define('_JEXEC',1);
use MateMate\Component\MateMate\Administrator\Shared\ArchiveSettings;
require __DIR__.'/../com_matemate/admin/src/Shared/ArchiveSettings.php';
$old=['age_group'=>18,'rights_bindings'=>[1],'secret'=>'excluded','rules'=>['admin']];
$copy=ArchiveSettings::select($old);
if ($copy!==['age_group'=>18]) throw new RuntimeException('Scope');
$proposed=ArchiveSettings::merge($old,['organizer_name'=>'Test','rights_bindings'=>[],'rules'=>[]]);
if (isset($proposed['age_group']) || $proposed['rights_bindings']!==[1] || $proposed['rules']!==['admin'] || $proposed['organizer_name']!=='Test') throw new RuntimeException('ACL');
echo "PASS settings exclude ACL and secrets\n";

$bindings=[['tournament'=>[2],'player'=>[3]]];
$live=['tournaments'=>[['id'=>2,'uuid'=>'event']], 'players'=>[['id'=>3,'uuid'=>'person']]];
if (!ArchiveSettings::sameAssignments($bindings,$live,$live)) throw new RuntimeException('Identity');
$other=$live;
$other['players'][0]['uuid']='replacement';
if (ArchiveSettings::sameAssignments($bindings,$live,$other) || ArchiveSettings::sameAssignments($bindings,[],$live)) throw new RuntimeException('Changed assignment');

require __DIR__.'/../com_matemate/admin/src/Shared/ArchiveZip.php';
$calendar=['id'=>9,'uuid'=>'event-9','payload'=>json_encode(['owner'=>3,'groups'=>[5]])];
$snapshot=['calendar'=>[$calendar],'settings'=>[
    'identities'=>['user'=>[3=>'person'],'group'=>[5=>'group']],
    'rights'=>['rights_draft'=>['bindings'=>[['user'=>3,'calendar'=>[9]]]]],
    'placements'=>[],
]];
ArchiveSettings::checkRestore($snapshot,$snapshot,false);
ArchiveSettings::checkRestore($snapshot,$snapshot,true);
foreach (['calendar','user','group'] as $type) {
    $changed=$snapshot;
    if ($type==='calendar') $changed['calendar'][0]['uuid']='different';
    else $changed['settings']['identities'][$type][$type==='user'?3:5]='different';
    try {
        ArchiveSettings::checkRestore($changed,$snapshot,true);
        throw new RuntimeException('Identity mismatch accepted '.$type);
    } catch (DomainException) {}
}
$original=['cc_count'=>10,'cache'=>0,'access'=>2];
$values=ArchiveSettings::mergePlacement($original,['cc_categories'=>[4],'cache'=>1,'access'=>1]);
if ($values!==['cache'=>0,'access'=>2,'cc_categories'=>[4]]) throw new RuntimeException('Module settings');
echo "PASS calendar assignments, group and user identities, isolated module settings\n";

$module=$snapshot;
$module['categories']=[['id'=>6,'uuid'=>'cat-6']];
$module['settings']['placements']['modules'][3]=['values'=>['cc_categories'=>[6]]];
$redirected=$module;
$redirected['categories'][0]['uuid']='cat-7';
try {
    ArchiveSettings::checkRestore($module,$redirected);
    throw new RuntimeException('Calendar category redirected');
} catch (DomainException) {}
$account=$snapshot;
$account['settings']['rights']['rights_bindings']=[['user'=>77,'role'=>12]];
$account['settings']['identities']['user'][77]='old';
$replacement=$account;
$replacement['settings']['identities']['user'][77]='new';
ArchiveSettings::checkRestore($replacement,$account,false);
try {
    ArchiveSettings::checkRestore($replacement,$account,true);
    throw new RuntimeException('Redirected grant');
} catch (DomainException) {}
echo "PASS no implicit rights restore, mismatched user and module category rejected\n";

$linked=$snapshot;
$linked['players']=[['id'=>8,'uuid'=>'player8']];
$linked['club_records']=[
    ['id'=>10,'uuid'=>'account10','kind'=>'account','payload'=>json_encode(['player'=>8,'user'=>3])],
    ['id'=>11,'uuid'=>'entry11','kind'=>'entry','payload'=>json_encode(['team'=>2,'season'=>5,'stage'=>'draft',
        'leaders'=>[['captain'=>8,'accounts'=>['captain'=>3],'grant'=>['captain'=>true]]]])],
];
ArchiveSettings::checkRestore($linked,$linked);
ArchiveSettings::checkRestore($snapshot,$linked,true);
foreach (['user','player'] as $field) {
    $changed=$linked;
    if ($field==='user') $changed['settings']['identities']['user'][3]='other';
    else $changed['players'][0]['uuid']='other';
    try {
        ArchiveSettings::checkRestore($changed,$linked,$field==='user');
        throw new RuntimeException('Silent redirect of '.$field);
    } catch (DomainException) {}
}
foreach ([0,1] as $i) {
    $changed=$linked;
    unset($changed['club_records'][$i]);
    try {
        ArchiveSettings::checkRestore($changed,$linked);
        throw new RuntimeException('Silent profile or appointment restore');
    } catch (DomainException) {}
}
echo "PASS appointments and links require explicit permission restore\n";
