<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Access\Access;
use Joomla\CMS\Table\Usergroup;

/** Explicit superuser-only provisioning. Never elevate or modify a pre-existing group. */
final class RoleSetup
{
    public const ROLES = [
        'Spielleiter'=>['core.manage','core.create','core.edit','matemate.organize','matemate.run','matemate.report','matemate.pair','matemate.correct'],
        'Jugendwart'=>['core.manage','matemate.organize','matemate.run','matemate.report','matemate.pair','matemate.correct'],
        'Turnierleiter'=>['matemate.run','matemate.report','matemate.pair','matemate.correct'],
    ];

    public static function provision(object $user, $db): array
    {
        if (($user->guest??false)||!$user->authorise('core.admin','root.1')) throw new \RuntimeException('Nur Superuser dürfen Benutzergruppen einrichten.',403);
        $parent=$db->setQuery('SELECT id, title FROM `#__usergroups` WHERE id = 2')->loadObject();
        if (!$parent) throw new \RuntimeException('Standardgruppe Registered fehlt. Bitte Benutzergruppen manuell einrichten.');
        // Never inherit elevated permissions from a site-customized Registered group.
        foreach(['core.admin','core.login.admin','core.manage','core.create','core.edit','core.delete','matemate.organize','matemate.run','matemate.correct'] as $action){
            if(Access::checkGroup(2,$action)||Access::checkGroup(2,$action,'com_matemate')) throw new \RuntimeException('Die Gruppe Registered besitzt erweiterte Rechte. Bitte Rollen mit geeigneter Eltern-Gruppe manuell einrichten.');
        }
        $db->transactionStart();
        try {
            $assets=[];$rules=[];
            foreach(['root.1','com_matemate'] as $name){
                $asset=$db->setQuery('SELECT id, rules FROM `#__assets` WHERE name = '.$db->quote($name).' FOR UPDATE')->loadObject();
                if(!$asset)throw new \RuntimeException('Berechtigungsdatensatz fehlt: '.$name);
                $assets[$name]=$asset;$rules[$name]=json_decode((string)$asset->rules,true,512,JSON_THROW_ON_ERROR);
                if(!is_array($rules[$name]))throw new \RuntimeException('Ungültiger Berechtigungsdatensatz.');
            }
            $created=[];$existing=[];
            foreach(self::ROLES as $name=>$actions){
                if($db->setQuery('SELECT id FROM `#__usergroups` WHERE title = '.$db->quote($name))->loadObject()){$existing[]=$name;continue;}
                $group=new Usergroup($db);
                if(!$group->bind(['title'=>$name,'parent_id'=>2])||!$group->check()||!$group->store())throw new \RuntimeException('Benutzergruppe konnte nicht angelegt werden: '.$name);
                $id=(int)$group->id;$stored=$db->setQuery('SELECT id, lft, rgt FROM `#__usergroups` WHERE id = '.$id)->loadObject();
                if(!$stored||$stored->lft<1||$stored->rgt<=$stored->lft)throw new \RuntimeException('Ungültige Gruppenhierarchie: '.$name);
                foreach($actions as $action)$rules['com_matemate'][$action][$id]=1;
                if($name!=='Turnierleiter')$rules['root.1']['core.login.admin'][$id]=1;
                $created[]=$name;
            }
            if($created)foreach($assets as $name=>$asset){
                // Joomla's DatabaseDriver::updateObject takes the object by reference.
                $row=(object)['id'=>(int)$asset->id,'rules'=>json_encode($rules[$name],JSON_THROW_ON_ERROR)];
                if(!$db->updateObject('#__assets',$row,'id'))throw new \RuntimeException('Berechtigungen konnten nicht gespeichert werden.');
            }
            $db->transactionCommit();
            return ['created'=>$created,'existing'=>$existing];
        }catch(\Throwable $e){$db->transactionRollback();throw $e;}
    }
}
