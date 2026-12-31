<?php
namespace MateMate\Component\MateMate\Administrator\Shared;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Router\Route;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

/** Read-only projection. A menu item never grants publication rights. */
final class PublicSquads
{
    public static function select(array $entries,array $seasons,int $fixed,string $day,bool $private): array
    {
        $best=[];
        foreach ($entries as $row) {
            $season=$seasons[$row['season']]??null;
            if (!$season || ($fixed ? $fixed!==$row['season'] : ($day<$season['start'] || $day>$season['end']))) continue;
            $team=$row['team'];
            $key=[$season['start'],$row['season'],$row['id']];
            if (!isset($best[$team]) || $key>$best[$team][0]) $best[$team]=[$key,$row];
        }
        // Never fall back to last season when the current release is missing.
        return array_filter(array_map(fn($pair)=>$pair[1],$best),static fn($e)=>
            !empty($e['publishPage']) && ($fixed || empty($e['archived'])) && (!$private || empty($e['youth'])));
    }

    private static function label(string $key): string
    {
        return S::h(Text::_('COM_MATEMATE_PUBLIC_TEAM_'.strtoupper($key)));
    }

    private static function url(string $view,int $id): string
    {
        return S::h(Route::_('index.php?option=com_matemate&view='.$view.'&id='.$id,false));
    }

    public static function render(bool $list,int $id): string
    {
        $active=Factory::getApplication()->getMenu()->getActive();
        $params=($active->query['option']??'')==='com_matemate'
            && ($active->query['view']??'')===($list?'clubteams':'clubteam') ? $active->getParams() : null;
        $season=(string)$params?->get('mm_season','');
        $team=(string)$params?->get('mm_team','');
        $show=static fn($key,$default=1)=>(bool)($params?->get('mm_show_'.$key,$default)??$default);
        $records=[];
        $db=S::db();
        $sql="SELECT id,uuid,title,kind,payload FROM #__matemate_club_records WHERE kind IN ('entry','season','team')";
        foreach ($db->setQuery($sql)->loadAssocList() as $item) {
            $key=(int)$item['id'];
            $records[$item['kind']][$key]=['id'=>$key,'title'=>$item['title'],'uuid'=>$item['uuid']]
                +json_decode($item['payload'],true,64,JSON_THROW_ON_ERROR);
        }
        $fixed=$season===''?0:-1;
        foreach ($records['season']??[] as $sid=>$s) if ($s['uuid']===$season) $fixed=$sid;
        if ($team!=='') {
            $id=0;
            foreach ($records['team']??[] as $tid=>$t) if ($t['uuid']===$team) $id=$tid;
        }
        $private=!empty(Rights::youth()['private']);
        $now=(new \DateTimeImmutable('now',CalendarDates::zone()))->format('Y-m-d H:i');
        $entries=self::select($records['entry']??[],$records['season']??[],$fixed,substr($now,0,10),$private);
        $rows=[];
        foreach ($entries as $tid=>$e) {
            $t=$records['team'][$tid]??null;
            if (!$t || (!$list && $tid!==$id) || ($private && !empty($t['youth']))) continue;
            $e['title']=$e['clubTitle']??(!empty($e['simple'])?$e['title']:$t['title']);
            $rows[$e['id']]=$e;
        }
        if (!$rows) return '<p>'.self::label('empty').'</p>';
        $events=[];
        $sql="SELECT id,JSON_EXTRACT(payload,'$.entry') AS entry,JSON_EXTRACT(payload,'$.away') AS away FROM #__matemate_club_records WHERE kind='fixture'";
        $fixtures=$db->setQuery($sql)->loadAssocList('id');
        foreach (ClubCalendar::squadDates() as $event) {
            $fixture=$fixtures[$event['fixture']]??null;
            if (!$fixture || !isset($rows[$fixture['entry']])) continue;
            $past=$event['start'].' '.($event['time']?:'23:59')<$now;
            $events[$fixture['entry']][$past?'past':'future'][]=$event+['away'=>(int)$fixture['away']];
        }
        uasort($rows,fn($a,$b)=>strnatcasecmp($a['title'],$b['title']));
        if ($list) {
            $html='<div class="table-responsive"><table class="table"><caption>'.self::label('list').'</caption><thead><tr>';
            foreach (['team','competition','next'] as $key) $html.='<th>'.self::label($key).'</th>';
            $html.='</tr></thead><tbody>';
            foreach ($rows as $eid=>$e) {
                $next=null;
                foreach ($events[$eid]['future']??[] as $event) if ($event['status']!=='cancelled') {$next=$event;break;}
                $html.='<tr><th><a href="'.self::url('clubteam',$e['team']).'">'.S::h(TeamOrder::title($e)).'</a></th><td>'
                    .S::h($e['competition']??'').'</td><td>'.($next?S::h(DisplayDate::compact($next['start']).' '.$next['time']):'–').'</td></tr>';
            }
            return $html.'</tbody></table></div>';
        }
        $e=reset($rows);
        $html='<h2>'.S::h(TeamOrder::title($e)).'</h2><p>'.S::h(implode(' · ',array_filter([
            $records['season'][$e['season']]['title'],$e['competition']??'',$e['time']??'']))).'</p>';
        if ($show('description')) $html.='<p>'.nl2br(S::h($e['description']??'')).'</p>';
        if ($show('captain') && !empty($e['publicCaptain']) && !empty($e['captain'])) {
            $name=$db->setQuery('SELECT name FROM #__users WHERE block=0 AND id='.(int)$e['captain'])->loadResult();
            if ($name && !str_contains($name,'@')) $html.='<p>'.self::label('captain').' · '.S::h($name).'</p>';
        }
        if (!empty($e['venue'])) {
            $place=$db->setQuery('SELECT name FROM #__matemate_venues WHERE active=1 AND id='.(int)$e['venue'])->loadResult();
            if ($place) $html.='<p>'.self::label('venue').' · '.S::h($place).'</p>';
        }
        if ($show('roster') && !empty($e['publicRoster'])) $html.=self::roster($e,$show,$private);
        foreach (['future','past'] as $period) {
            $dates=$events[$e['id']][$period]??[];
            if (!$dates || !$show($period,(int)($period==='future'))) continue;
            $html.='<h3>'.self::label($period).'</h3><ul>';
            foreach ($period==='past'?array_reverse($dates):$dates as $event) {
                $url=Route::_('index.php?option=com_matemate&view=calendar&event='.(int)$event['id'],false);
                $html.='<li><a href="'.S::h($url).'">'.S::h(DisplayDate::compact($event['start']).' '.$event['time'].' · '.$event['title'])
                    .'</a> · '.self::label($event['away']?'away':'home').' · '.S::h($event['location'].' · '.$event['caption']).'</li>';
            }
            $html.='</ul>';
        }
        if ($show('links')) foreach ($e['links']??[] as $link) {
            $url=$link['url']??'';
            if (str_starts_with($url,'https://') && filter_var($url,FILTER_VALIDATE_URL) && !isset(parse_url($url)['user']))
                $html.='<p><a rel="noreferrer" href="'.S::h($url).'">'.S::h($link['label']??$url).'</a></p>';
        }
        return $html;
    }

    private static function roster(array $e,callable $show,bool $private): string
    {
        $roster=$e['roster']??[];
        if (!$roster) return '';
        uasort($roster,fn($a,$b)=>(($a['order']??0)?:PHP_INT_MAX)<=>(($b['order']??0)?:PHP_INT_MAX));
        $ids=implode(',',array_map('intval',array_keys($roster)));
        $sql="SELECT id,first_name,last_name,public_visibility,show_directory,birth_year,dwz,elo FROM #__matemate_players WHERE id IN ($ids)";
        $players=S::db()->setQuery($sql)->loadObjectList('id');
        $html='<div class="table-responsive"><table class="table"><caption>'.self::label('roster').'</caption><thead><tr><th>#</th><th>'.self::label('player').'</th>';
        foreach (['dwz','elo'] as $key) if ($show($key)) $html.='<th>'.strtoupper($key).'</th>';
        $html.='</tr></thead><tbody>';
        foreach ($roster as $pid=>$member) {
            $p=$players[$pid]??null;
            $reserve=($member['role']??'')==='reserve';
            if (!$p || ($reserve && !$show('reserve'))) continue;
            if ($private && (!$p->birth_year || AgeClass::youth((int)$p->birth_year,AgeClass::year(),18))) continue;
            $restricted=PublicIdentity::restrictedLabel($p);
            $name=S::h($restricted??trim($p->first_name.' '.$p->last_name));
            if ($restricted===null && PublicIdentity::visible($p)) $name='<a href="'.self::url('player',$pid).'">'.$name.'</a>';
            $html.='<tr><td>'.((int)($member['order']??0)?:'–').'</td><th>'.$name.($reserve?' · '.self::label('reserve'):'').'</th>';
            foreach (['dwz','elo'] as $key) if ($show($key)) $html.='<td>'.($restricted===null && (int)$p->$key?(int)$p->$key:'–').'</td>';
            $html.='</tr>';
        }
        return $html.'</tbody></table></div>';
    }
}
