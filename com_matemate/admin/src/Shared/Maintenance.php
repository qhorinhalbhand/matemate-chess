<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** Explicit administrator-only purge. Regular finalization and delete rules are unchanged. */
final class Maintenance
{
    public static function allowed(object $actor): bool
    {
        return !empty($actor->id) && empty($actor->guest)
            && ($actor->authorise('core.admin','root.1') ||
                ($actor->authorise('core.login.admin','root.1') && $actor->authorise('core.manage','com_users')
                && $actor->authorise('core.delete','com_matemate') && $actor->authorise('core.manage','com_matemate')));
    }

    private static function label(string $key): string
    {
        return Text::_('COM_MATEMATE_PURGE_'.$key);
    }

    private static function guard(bool $ok): void
    {
        if (!$ok) throw new \DomainException(self::label('INVALID'));
    }

    private static function inspect(string $kind,int $id,bool $lock): array
    {
        self::guard($id>0 && in_array($kind,['series','event'],true));
        $db=S::db();
        $suffix=$lock?' FOR UPDATE':'';
        $series=$kind==='series';
        $table=$series?'series':'tournaments';
        $target=$db->setQuery("SELECT * FROM #__matemate_$table WHERE id=$id".$suffix)->loadObject();
        self::guard((bool)$target);
        $events=$series ? $db->setQuery("SELECT t.* FROM #__matemate_series_events e JOIN #__matemate_tournaments t ON t.id=e.tournament_id WHERE e.series_id=$id ORDER BY t.id".$suffix)->loadObjectList() : [$target];
        $remove=$keep=$links=[];
        foreach ($events as $t) {
            $tid=(int)$t->id;
            $related=$db->setQuery("SELECT s.id,s.title FROM #__matemate_series_events e JOIN #__matemate_series s ON s.id=e.series_id WHERE e.tournament_id=$tid ORDER BY s.id".$suffix)->loadObjectList();
            $links[$tid]=$related;
            if ($series && count($related)>1) $keep[$tid]=$t->title;
            else $remove[$tid]=$t->title;
        }
        $revision=hash('sha256',json_encode([$kind,$target,$events,$links],JSON_THROW_ON_ERROR));
        return compact('remove','keep','links','revision');
    }

    public static function panel(string $kind,object $row,string $fields): string
    {
        if (!self::allowed(Factory::getApplication()->getIdentity())) return '';
        $id=(int)$row->id;
        $plan=self::inspect($kind,$id,false);
        $html='<details class="mt-4 border border-danger rounded p-3"><summary>'.self::label('TITLE').'</summary>'
            .'<form method="post">'.$fields.'<input type="hidden" name="purge_kind" value="'.$kind.'">'
            .'<input type="hidden" name="purge_id" value="'.$id.'"><input type="hidden" name="revision" value="'.$plan['revision'].'">'
            .'<p class="alert alert-warning">'.self::label('WARNING').'</p><strong>'.S::h($row->title).' #'.$id.'</strong>';
        if ($kind==='series') {
            $html.='<label class="d-block"><input type="radio" name="scope" value="only" checked> '.self::label('ONLY').'</label>'
                .'<label class="d-block"><input type="radio" name="scope" value="cascade"> '.self::label('CASCADE').'</label>';
            foreach (['remove','keep'] as $action) {
                if (!$plan[$action]) continue;
                $html.='<p>'.self::label(strtoupper($action)).'</p><ul>';
                foreach ($plan[$action] as $tid=>$title) $html.='<li>#'.$tid.' '.S::h($title).'</li>';
                $html.='</ul>';
            }
            $html.='<label class="d-block"><input type="checkbox" name="cascade_confirm" value="1"> '.self::label('EXTRA').'</label>';
        } else {
            $html.='<input type="hidden" name="scope" value="only">';
            foreach ($plan['links'][$id] as $link) $html.='<p>'.self::label('LINK').' '.S::h($link->title).'</p>';
        }
        return $html.'<label class="d-block my-2">'.self::label('TYPE').' <strong>DELETE '.$id.'</strong>'
            .'<input class="form-control" name="phrase" autocomplete="off" required></label>'
            .'<button type="submit" class="btn btn-danger">'.self::label('DELETE').'</button></form></details>';
    }

    public static function execute(object $post): void
    {
        $actor=Factory::getApplication()->getIdentity();
        self::guard(self::allowed($actor));
        $id=$post->getInt('purge_id');
        $kind=$post->getCmd('purge_kind');
        $scope=$post->getCmd('scope');
        self::guard($post->getString('phrase')==='DELETE '.$id);
        self::guard($scope==='only' || ($kind==='series' && $scope==='cascade' && $post->getInt('cascade_confirm')===1));
        $db=S::db();
        require_once __DIR__.'/Archive.php';
        Archive::automatic($db,'purge');
        $db->transactionStart();
        try {
            $plan=self::inspect($kind,$id,true);
            self::guard(hash_equals($plan['revision'],$post->getString('revision')));
            $remove=$kind==='event'||$scope==='cascade'?$plan['remove']:[];
            foreach ($remove as $tid=>$title) {
                $child=S::consolationChild($tid);
                if ($child && !isset($remove[$child->id])) throw new \DomainException(self::label('CHILD'));
                ModernRatings::cancel($tid);
                S::archiveCalendarSource('tournament',$tid);
                foreach (['rating_history','model_history'] as $table) {
                    $db->setQuery("UPDATE #__matemate_$table SET tournament_id=NULL, deleted_title=".$db->quote($title)." WHERE tournament_id=$tid")->execute();
                }
                foreach (['series_events','predictions','single_games','matches','individual_byes','byes','teams','rounds','tournament_players'] as $table) {
                    $db->setQuery("DELETE FROM #__matemate_$table WHERE tournament_id=$tid")->execute();
                }
                $db->setQuery("DELETE FROM #__matemate_tournaments WHERE id=$tid")->execute();
            }
            if ($kind==='series') {
                S::archiveCalendarSource('series',$id);
                foreach (['series_events','series_archive'] as $table) $db->setQuery("DELETE FROM #__matemate_$table WHERE series_id=$id")->execute();
                $db->setQuery("DELETE FROM #__matemate_series WHERE id=$id")->execute();
            }
            $entry=(object)['actor_id'=>(int)$actor->id,'created'=>Factory::getDate()->toSql(),
                'operation'=>$kind.'_'.$scope,'target_id'=>$id,'affected_ids'=>json_encode(array_keys($remove),JSON_THROW_ON_ERROR)];
            $db->insertObject('#__matemate_maintenance_log',$entry,'id');
            $db->transactionCommit();
        } catch (\Throwable $e) {
            $db->transactionRollback();
            throw $e;
        }
    }
}
