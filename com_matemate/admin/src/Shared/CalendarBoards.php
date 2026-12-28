<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;

require_once __DIR__.'/PublicIdentity.php';
require_once __DIR__.'/AgeClass.php';

/** Optional details for HTML only. No private records in calendar payloads or ICS. */
final class CalendarBoards
{
    private static function load(array $ids,string $kind):array
    {
        $items=[];
        foreach (array_chunk(array_unique(array_map('intval',$ids)),500) as $chunk) {
            $sql="SELECT id,payload FROM #__matemate_club_records WHERE kind='$kind' AND id IN (".implode(',',$chunk).')';
            foreach (MateMateService::db()->setQuery($sql)->loadAssocList() as $row)
                $items[$row['id']]=json_decode($row['payload'],true,64,JSON_THROW_ON_ERROR);
        }
        return $items;
    }

    private static function linkedPlayer():int
    {
        $user=Factory::getApplication()->getIdentity();
        if (!$user->id || !empty($user->guest) || !empty($user->block)) return 0;
        $links=$owners=[];
        $db=MateMateService::db();
        foreach ($db->setQuery("SELECT payload FROM #__matemate_club_records WHERE kind='account'")->loadColumn() as $raw) {
            $link=json_decode($raw,true,32,JSON_THROW_ON_ERROR);
            if (!empty($link['revoked'])) continue;
            $owners[$link['player']][]=$link['user'];
            if ($link['user']===(int)$user->id) $links[]=$link['player'];
        }
        return count($links)===1 && count($owners[$links[0]])===1?(int)$links[0]:0;
    }

    public static function append(array &$events,array $sources,?callable $internal=null):void
    {
        $fixtures=array_filter(self::load(array_keys($sources),'fixture'),fn($m)=>!empty($m['boardIds']) && ($m['lineupView']??'none')!=='none');
        if (!$fixtures) return;
        $entries=self::load(array_column($fixtures,'entry'),'entry');
        $show=$ids=[];
        $now=new \DateTimeImmutable('now',CalendarDates::zone());
        foreach ($fixtures as $id=>$m) {
            $key=$sources[$id];
            $team=$entries[$m['entry']]??[];
            if (!$team || !empty($team['archived']) || $m['state']==='cancelled' || (int)$m['calendar']!==$events[$key]['id']) continue;
            $allowed=match($m['lineupView']) {
                'team'=>$internal && $internal($events[$key]['id']) && isset($team['roster'][$linked??=self::linkedPlayer()]),
                'public'=>true,
                'start'=>!empty($m['time']) && CalendarDates::local($m['date'],$m['time'])<=$now,
                'scheduled'=>!empty($m['lineupAt']) && $m['lineupAt']<=$now->format('Y-m-d\TH:i'),
                default=>false
            };
            if (!$allowed) continue;
            $show[$key]=$m['boardIds'];
            foreach ($m['boardIds'] as $pid) $ids[(int)$pid]=true;
        }
        $names=[];
        foreach (array_chunk(array_keys($ids),500) as $chunk) {
            $sql='SELECT id,first_name,last_name,public_visibility,birth_year FROM #__matemate_players WHERE active=1 AND id IN ('.implode(',',$chunk).')';
            foreach (MateMateService::db()->setQuery($sql)->loadObjectList() as $p) {
                // Do not infer adult status from team or school year. Require a known adult cohort.
                if (!AgeClass::senior((int)$p->birth_year,(int)$now->format('Y'),19) || !PublicIdentity::listed($p)) continue;
                $names[$p->id]=PublicIdentity::restrictedLabel($p)??trim($p->first_name.' '.$p->last_name);
            }
        }
        foreach ($show as $key=>$line) $events[$key]['lineup']=array_map(fn($id)=>$names[$id]??'–',$line);
    }
}
