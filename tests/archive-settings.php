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
