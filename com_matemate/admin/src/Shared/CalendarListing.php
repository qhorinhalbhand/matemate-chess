<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Router\Route;
use Joomla\CMS\Uri\Uri;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;
use MateMate\Component\MateMate\Administrator\Shared\CalendarDates as D;

require_once __DIR__.'/CalendarBoards.php';

trait CalendarListing
{
    private static function section(string $key): string
    {
        return isset(self::DEFAULTS[$key])?self::tr($key):$key;
    }

    private static function address(string $snapshot): string
    {
        $v=json_decode($snapshot,true)?:[];
        return implode(', ',array_filter(array_map(fn($k)=>$v[$k]??'',['name','room','street','postal_code','city','country','directions'])));
    }

    /** A legacy start inside a daylight-saving gap must not break the entire feed. */
    private static function validStart(string $date,string $time): bool
    {
        try {
            D::local($date,$time);
            return true;
        } catch (\DomainException) {
            return false;
        }
    }

    /** A reserved, undated slot is not a public playing day. Keep local ISO dates. */
    private static function schedule(object $t): array
    {
        $parts=[];
        $days=[];
        foreach (Schedule::read($t) as $day) {
            if (!$day['date']) continue;
            $day['events']=array_filter($day['events']??[],fn($a)=>empty($a['internal']) && ($a['state']??'')!=='cancelled');
            if ($day['times'] || $day['events']) $days[]=$day;
        }
        if (!$days && !empty($t->event_date)) $days[]=['date'=>$t->event_date,'uid'=>'event','times'=>[],'events'=>[]];
        foreach ($days as $day) {
            if (!preg_match('/^([1-9]\d{3})-(\d{2})-(\d{2})$/D',$day['date'],$m) || !checkdate($m[2],$m[3],$m[1])) continue;
            $times=array_values(array_filter($day['times']));
            $notes=[$day['note']??''];
            if ($day['date']===($t->event_date??'') && !empty($t->event_time)
                && self::validStart($day['date'],substr($t->event_time,0,5))) {
                $time=substr($t->event_time,0,5);
                $times[]=$time;
                if (!empty($t->registration_minutes)) $notes[]=self::tr('registration').' '.$time;
                $begin=EventDetails::start($t);
                $notes[]=self::tr('begin').' '.$begin->format($begin->format('Y-m-d')===$day['date']?'H:i':'d.m.Y H:i');
            }
            $rounds=array_filter($day['times']);
            if ($rounds) $notes[]=self::tr('round_times').' '.implode(', ',$rounds);
            $until='';
            foreach ($day['events'] as $a) {
                if (!empty($a['time'])) $times[]=$a['time'];
                if (!empty($a['end'])) $until=max($until,$a['end']);
                $notes[]=trim(($a['name']??'').' '.($a['time']??'').(!empty($a['end'])?'–'.$a['end']:''));
            }
            sort($times);
            // A break ending before the final round is not the end of the event.
            if (!$times || $until<=end($times)) $until='';
            $end=$day['date'];
            $stamp=null;
            foreach ($day['durations']??[] as $i=>$duration) {
                if (!$duration || !isset($rounds[$i])) continue;
                $finish=Schedule::roundEnd($day,$i);
                if ($finish && $finish->getTimestamp()>=($stamp??D::local($end,$until?:end($times))->getTimestamp())) {
                    $end=$finish->format('Y-m-d');
                    $until=$finish->format('H:i');
                    $stamp=$finish->getTimestamp();
                }
            }
            $parts[]=['uid'=>'t'.(int)$t->id.'-'.$day['uid'],'start'=>$day['date'],'end'=>$end,'end_stamp'=>$stamp,
                'time'=>$times[0]??'','until'=>$until,'label'=>$day['name']??'','note'=>implode("\n",array_filter($notes)),
                'status'=>!empty($day['tentative'])?'tentative':'','snapshot'=>$t->venue_snapshot??'','place'=>$t->location??'',
                'modified'=>max(0,(int)strtotime(($t->modified??$t->created??'2000-01-01').' UTC')-946684800)];
        }
        return $parts;
    }

    private static function projection(array $e): ?array
    {
        if (!$e['source_key'] || str_starts_with($e['source_key'],'match:')) return $e;
        [$kind,$id]=explode(':',$e['source_key']);
        $id=(int)$id;
        $e['parts']=[];
        if ($kind==='series') {
            $source=SeriesService::find($id,true);
            if (!$source) return null;
            foreach (SeriesService::events($id,true) as $item) {
                $t=S::tournament((int)$item->id);
                if (!$t || !self::calendarTournament($t,$e)) continue;
                foreach (self::schedule($t) as $p) {
                    $p['label']=trim($t->title.' '.$p['label']);
                    $e['parts'][]=$p;
                }
            }
        } else {
            $source=$e['automatic']??S::tournament($id);
            if (!$source || !self::calendarTournament($source,$e)) return null;
            $e['parts']=self::schedule($source);
            unset($e['automatic']);
        }
        $e['title']=($e['custom_title']??'')?:$source->title;
        $e['snapshot']=$source->venue_snapshot??'';
        $e['location']=$source->location??'';
        $e['room']='';
        $e['origin']='index.php?option=com_matemate&view='.$kind.'&id='.$id;
        return $e;
    }

    private static function calendarTournament(object $t,array $row): bool
    {
        return !empty($t->published) && ($t->show_calendar??1)
            && (($row['visibility']??'')==='groups' || empty(Rights::youth()['private']) || !Rights::youthEvent((int)$t->id));
    }

    /** Read-only fallback. Negative event IDs cannot collide with stored calendar IDs. */
    private static function automaticTournaments(array $rows,array $cats,int $event): array
    {
        $protected=$defaults=$out=[];
        foreach ($rows as $row) {
            if ($row['source_key'] && ($row['visibility']!=='public' || !empty($row['archived'])
                || !self::visible($row,true))) $protected[$row['source_key']]=true;
        }
        $active=array_filter($cats,fn($c)=>empty($c['disabled']));
        foreach ($active as $id=>$cat) {
            if (isset($cat['default_key'])) $defaults[$cat['section']][$cat['default_key']]=$id;
        }
        $sql='SELECT t.id,t.title,t.event_date,t.event_time,t.registration_minutes,t.round_days,t.round_times,
            t.venue_snapshot,t.modified,t.published,t.show_calendar,t.calendar_config,
            e.series_id,s.title AS series_title,s.calendar_config AS series_config
            FROM #__matemate_tournaments t
            LEFT JOIN #__matemate_series_events e ON e.tournament_id=t.id
            LEFT JOIN #__matemate_series s ON s.id=e.series_id AND s.published=1
            WHERE t.published=1 AND t.show_calendar=1'.($event?' AND t.id='.abs($event):'').' ORDER BY t.id,s.id IS NULL,s.id';
        foreach (S::db()->setQuery($sql)->loadObjectList() as $t) {
            $id=(int)$t->id;
            $source='tournament:'.$id;
            if (isset($protected['series:'.$t->series_id])) {
                $protected[$source]=true;
                unset($out[-$id]);
            }
            if (isset($protected[$source]) || isset($out[-$id])) continue;
            $youth=Rights::youthEvent($id);
            $individual=json_decode($t->calendar_config??'',true)?:[];
            $series=json_decode($t->series_config??'',true)?:[];
            $color=($individual['color']??'')?:($series['color']??'');
            $categories=[];
            foreach ([$individual,$series] as $config) {
                $categories=array_values(array_intersect($config['categories']??[],array_keys($active)));
                if ($categories) break;
            }
            if (!$categories) $categories=array_values(array_filter([
                $defaults['kind']['tournament']??null,$defaults['level']['club']??null,
                $defaults['audience'][$youth?'youth':'all']??null
            ]));
            $out[-$id]=['automatic'=>$t,'source_key'=>$source,
                'visibility'=>'public','status'=>'confirmed','revision'=>1,'youth'=>$youth,'links'=>[],
                'categories'=>$categories,'color'=>$color,'season'=>'','description'=>$t->series_title??'']+array_fill_keys(self::META,'');
        }
        return $out;
    }

    private static function menuMismatch(object $params,array $ids,array $sections): string
    {
        $required=array_filter((array)$params->get('cc_sections',[]));
        if (array_diff($required,array_intersect_key($sections,array_flip($ids)))) return self::tr('missing_group');
        foreach (array_keys(self::DEFAULTS) as $group) {
            $choice=array_filter((array)$params->get('cc_'.$group,[]));
            if ($choice && !array_intersect($ids,$choice,array_keys($sections,$group,true))) return self::tr('wrong_'.$group);
        }
        return D::matches($ids,array_filter((array)$params->get('cc_categories',[])),$sections)?'':self::tr('old_categories');
    }

    /** Resolve immutable team/season UUIDs through season entries, including older links. */
    private static function teamFilter(object $params,string $only=""): ?array
    {
        $teams=$only==='season'?[]:array_filter((array)$params->get('cc_squads',[]));
        $seasons=$only==='team'?[]:array_filter((array)$params->get('cc_seasons',[]));
        if (!$teams && !$seasons) return null;
        $matches=[];
        $sql="SELECT f.id,t.uuid AS team_uuid,s.uuid AS season_uuid FROM #__matemate_club_records f
            JOIN #__matemate_club_records e ON e.id=JSON_EXTRACT(f.payload,'$.entry') AND e.kind='entry'
            JOIN #__matemate_club_records t ON t.id=JSON_EXTRACT(e.payload,'$.team') AND t.kind='team'
            JOIN #__matemate_club_records s ON s.id=JSON_EXTRACT(e.payload,'$.season') AND s.kind='season'
            WHERE f.kind='fixture'";
        foreach (S::db()->setQuery($sql)->loadAssocList() as $row)
            if ((!$teams || in_array($row['team_uuid'],$teams,true)) && (!$seasons || in_array($row['season_uuid'],$seasons,true)))
                $matches['match:'.$row['id']]=true;
        return $matches;
    }

    /** A filter can select another title or category, but cannot undo a public cancellation. */
    private static function tournamentNotices(array $rows): array
    {
        $notices=$series=[];
        $merge=static function(int $id,array $row) use (&$notices): void {
            $priority=['confirmed'=>0,'tentative'=>1,'moved'=>2,'cancelled'=>3];
            $notice=$notices[$id]??['status'=>'confirmed','revision'=>1];
            if ($priority[$row['status']]>$priority[$notice['status']]) $notice['status']=$row['status'];
            $notice['revision']=max($notice['revision'],(int)$row['revision']);
            $notices[$id]=$notice;
        };
        foreach ($rows as $row) {
            if (!preg_match('/^(series|tournament):([1-9]\d*)$/D',$row['source_key']??'',$m)
                || !self::visible($row,true)) continue;
            if ($m[1]==='series') $series[(int)$m[2]]=$row;
            else $merge((int)$m[2],$row);
        }
        if ($series) {
            $sql='SELECT e.tournament_id,e.series_id FROM #__matemate_series_events e
                JOIN #__matemate_series s ON s.id=e.series_id AND s.published=1
                WHERE e.series_id IN ('.implode(',',array_keys($series)).')';
            foreach (S::db()->setQuery($sql)->loadObjectList() as $pair)
                $merge((int)$pair->tournament_id,$series[$pair->series_id]);
        }
        return $notices;
    }

    public static function squadDates(): array
    {
        $params=new \Joomla\Registry\Registry(['cc_sources'=>['match']]);
        return self::events($params,false,[],'',0,'',true);
    }

    private static function events(object $params,bool $feed,array $filters,string $search,int $event,string $part,bool $squadOnly=false): array
    {
        $cats=self::categories();
        $sections=array_column($cats,'section','id');
        $rows=self::rows();
        $notices=self::tournamentNotices($rows);
        $fixtures=self::teamFilter($params);
        $results=[];
        $boardSources=[];
        $sources=array_filter((array)$params->get('cc_sources',[]));
        if ($event<=0 && $fixtures===null && (!$sources || in_array('tournament',$sources,true)))
            $rows+=self::automaticTournaments($rows,$cats,$event);
        foreach ($rows as $id=>$row) {
            if (($event && $event!==$id) || !self::visible($row,$feed)) continue;
            $kind=$row['source_key']?explode(':',$row['source_key'])[0]:($row['external']?'external':'manual');
            if ($sources && !in_array($kind,$sources,true)) continue;
            if ($fixtures!==null && ($row['source_key']===null || !isset($fixtures[$row['source_key']]))) continue;
            $ids=$row['categories'];
            if (self::menuMismatch($params,$ids,$sections) || !D::matches($ids,$filters,$sections)) continue;
            $e=self::projection($row);
            if (!$e) continue;
            $names=[];
            $fallback=self::colour($e['color']??'')===($e['color']??'')?$e['color']:self::eventColour($cats,$ids);
            $short=$e['short_title']??'';
            $links=$e['links'];
            foreach ($ids as $cat) {
                if (!isset($cats[$cat]) || !empty($cats[$cat]['disabled'])) continue;
                $names[]=$cats[$cat]['title'];
                array_push($links,...($cats[$cat]['links']??[]));
            }
            $links=array_filter($links,fn($link)=>!$link['season'] || $link['season']===$e['season']);
            foreach ($e['parts'] as $p) {
                if ($part!=='' && $p['uid']!==$part) continue;
                $linked=in_array($kind,['series','tournament'],true);
                $tid=$kind!=='match' && preg_match('/^t([1-9]\d*)-/D',$p['uid'],$match)?(int)$match[1]:0;
                $notice=$linked?($notices[$tid]??null):null;
                $state=$notice && ($notice['status']==='cancelled' || $e['status']==='confirmed')?$notice['status']:$e['status'];
                $status=$state==='cancelled'?'cancelled':(($p['status']??'')?:$state);
                $location=($p['place']??'')?:self::address(($p['snapshot']??'')?:$e['snapshot']);
                $location=implode(' · ',array_filter([$location?:$e['location'],$e['room']]));
                $title=implode(' · ',array_filter([$e['title'],$p['label']??'']));
                $description=implode("\n",array_filter([$e['description'],$p['note']??'']));
                if ($search!=='' && mb_stripos(implode(' ',[$title,$short,$description,$location,...$names]),$search)===false) continue;
                // Detached copies keep the original day UID, but may be moved independently.
                $key=$tid?$tid.':'.$p['start']:$id.':'.$p['uid'];
                if (($kind==='series' || isset($row['automatic'])) && isset($results[$key])) continue;
                $color=self::colour($p['color']??'')===($p['color']??'')?$p['color']:$fallback;
                if ($squadOnly) {
                    if ($kind==='match' && empty($row['archived']) && empty($row['pending_sync'])) {
                        $results[$key]=['fixture'=>(int)substr($row['source_key'],6),'caption'=>self::tr($status)]
                            +compact('id','title','status','location')+array_intersect_key($p,array_flip(['start','time','uid']));
                    }
                    continue;
                }
                if (!$feed && $kind==='match' && $status!=='cancelled')
                    $boardSources[(int)substr($row['source_key'],6)]=$key;
                $results[$key]=['isPublic'=>$e['visibility']==='public']+compact('id','color','short','status','title','description','location','links','names','ids','kind')
                    +['revision'=>max((int)$e['revision'],$notice['revision']??0)+($p['modified']??0),
                      'ics_id'=>$linked && $tid?-$tid:$id,'caption'=>self::tr($status),'origin'=>$e['origin']??'']
                    +array_intersect_key($p,array_flip(['start','end','time','until','uid','end_stamp']))
                    +array_intersect_key($e,array_flip([...self::META,'unknownTime','unknownEnd']));
            }
        }
        if ($boardSources) CalendarBoards::append($results,$boardSources,
            static fn(int $id)=>self::can('H02',['visibility'=>'team']+$rows[$id]));
        usort($results,fn($a,$b)=>[$a['start'],$a['time'],$a['title'],$a['id'],$a['uid']]<=>[$b['start'],$b['time'],$b['title'],$b['id'],$b['uid']]);
        return $results;
    }

    private static function pageSize(object $params,array $options): int
    {
        $menu=(string)$params->get('cc_page_size','');
        $choice=$menu!==''?$menu:($options['page_size']??'12');
        if ($choice==='all') return 0;
        if ($choice==='custom') {
            $number=(int)($menu!==''?$params->get('cc_custom_size',12):($options['custom_size']??12));
            return $number>0 && $number<=10000?$number:12;
        }
        return in_array((string)$choice,['6','12','20','25','50','100'],true)?(int)$choice:12;
    }

    private static function paginate(array &$events,int $size,int $requested,array $query): string
    {
        $total=count($events);
        if (!$size || $total<=$size) return '';
        $last=(int)ceil($total/$size);
        $page=min($last,max(1,$requested));
        $offset=($page-1)*$size;
        $events=array_slice($events,$offset,$size);
        $link=fn($n,$label)=>$n===$page?'<span aria-current="page">'.$label.'</span>'
            :'<a data-cc-page="'.$n.'" href="'.self::link(['ccpage'=>$n]+$query).'">'.$label.'</a>';
        $html='<nav data-cc-pages aria-label="'.self::tr('page_size').'"><strong>'
            .sprintf(self::tr('range'),$offset+1,$offset+count($events),$total).'</strong>';
        if ($page>1) $html.=$link(1,self::tr('first')).$link($page-1,self::tr('previous_page'));
        $prev=0;
        foreach (array_unique([1,...range(max(1,$page-2),min($last,$page+2)),$last]) as $n) {
            if ($n>$prev+1) $html.=' … ';
            $html.=$link($n,$n);
            $prev=$n;
        }
        if ($page<$last) $html.=$link($page+1,self::tr('next_page')).$link($last,self::tr('last'));
        return $html.'</nav>';
    }

    private static function link(array $query=[]): string
    {
        $input=Factory::getApplication()->getInput();
        $url='index.php?option=com_matemate&view=calendar';
        if ($input->getCmd('view')==='calendar' && $input->getInt('Itemid')) $url.='&Itemid='.$input->getInt('Itemid');
        return S::h(Route::_($url.'&'.http_build_query($query),false));
    }

    private static function feedUrl(array $query=[]): string
    {
        $item=Factory::getApplication()->getInput()->getInt('Itemid');
        return S::h(Uri::root().'index.php?option=com_matemate&view=calendar&format=raw&ics=1'.($item?'&Itemid='.$item:'').'&'.http_build_query($query));
    }

    private static function attributes(array $e): string
    {
        $text=implode(' ',[$e['title'],$e['short'],$e['description'],$e['location'],...$e['names']]);
        return ' data-cc-item data-cc-ids="'.implode(',',array_map('intval',$e['ids'])).'" data-cc-kind="'.S::h($e['kind'])
            .'" data-cc-text="'.S::h($text).'" data-cc-status="'.S::h($e['status']).'" style="--cc-color:'.$e['color'].'"';
    }

    private static function card(array $e,bool $details,bool $ics,bool $open=false): string
    {
        $query=['event'=>$e['id'],'part'=>$e['uid']];
        $link=self::link($query);
        $document='';
        if (class_exists(EventDocument::class)) {
            $owner=$e['ics_id']<0?'tournament':'calendar';
            $document=EventDocument::link($owner,abs($e['ics_id']),self::link($query+['format'=>'raw','pdf'=>1]));
        }
        $days=D::local($e['start'])->diff(D::local($e['end']))->days;
        $date=DisplayDate::compact($e['start'],true);
        $time=$e['time']?:self::tr(!empty($e['unknownTime'])?'time_open':'all_day');
        if ($e['until']) $time.='–'.$e['until'];
        if ($days===1 && $e['until']) $time.=' (+1)';
        elseif ($days) $date.=' '.self::tr('to').' '.DisplayDate::compact($e['end']);
        $summary='<time datetime="'.$e['start'].'">'.S::h($date).'</time><span>'.S::h($time).'</span>'
            .'<strong>'.($document?'📎 ':'').S::h($e['short']?:$e['title']).'</strong><span>'.S::h(explode(',',explode(' · ',$e['location'])[0])[0]).'</span>'
            .($e['status']==='confirmed'?'':'<b>'.S::h($e['caption']).'</b>');
        $html='<article class="mm-cc-row"'.self::attributes($e).(!empty($e['next'])?' data-cc-next':'').'>';
        if (!$details) return $html.'<a class="mm-cc-line" href="'.$link.'">'.$summary.'</a></article>';
        $when=DisplayDate::full($e['start']).' '.($e['time']?:self::tr(!empty($e['unknownTime'])?'time_open':'all_day'));
        if ($days || $e['until']) $when.=' – '.($days?DisplayDate::full($e['end']).' ':'').$e['until'];
        if ($e['time']) $when.=self::tr('clock');
        if ($e['until']) {
            $minutes=D::minutes($e);
            $when.=' · '.self::tr('duration').' '.intdiv($minutes,60).' h '.($minutes%60?($minutes%60).' min':'');
        }
        $html.='<details'.($open?' open':'').'><summary class="mm-cc-line">'.$summary.'</summary><div class="mm-cc-body">'
            .'<h3><a href="'.$link.'">'.S::h($e['title']).'</a></h3><p>'.S::h($when).' · '.S::h($e['caption']).'</p>'
            .'<p>'.S::h(implode(' · ',array_filter([$e['location'],...$e['names']]))).'</p>';
        $html.=$document.'<p>'.nl2br(S::h($e['description'])).'</p>';
        foreach (['organiser','directions','meeting','meettime','deadline'] as $key)
            if ($e[$key]) $html.='<p><b>'.self::tr($key).'</b> '.S::h(in_array($key,['meettime','deadline'])?DisplayDate::full($e[$key]).' '.substr($e[$key],11,5):$e[$key]).'</p>';
        if (!empty($e['lineup'])) {
            $html.='<ol>';
            foreach ($e['lineup'] as $name) $html.='<li>'.S::h($name).'</li>';
            $html.='</ol>';
        }
        if ($e['origin']) $html.='<a href="'.S::h(Route::_($e['origin'],false)).'">'.self::tr($e['kind']).'</a> ';
        if ($e['map']) $e['links'][]=['url'=>$e['map'],'label'=>self::tr('map')];
        foreach ($e['links'] as $link) if (preg_match('~^https?://~i',$link['url']))
            $html.='<a rel="noreferrer" href="'.S::h($link['url']).'">'.S::h($link['label']).'</a> ';
        if ($ics) $html.='<a href="'.self::feedUrl($query).'">ICS</a>';
        if ($open && class_exists(SignupDesk::class) && !empty($e['ics_id']))
            $html.=SignupDesk::listing($e['ics_id']<0?'tournament':'calendar',abs($e['ics_id']));
        return $html.'</div></details></article>';
    }

    private static function monthGrid(string $month,array $events,string $today,bool $feeds): string
    {
        $first=D::local($month.'-01');
        $url=fn($value)=>self::link(['ccmode'=>'month','month'=>$value]);
        $html='<div data-cc-month-view><nav class="mm-cc-nav"><a data-cc-prev aria-label="'.self::tr('prev').'" href="'.$url($first->modify('-1 month')->format('Y-m')).'">←</a>'
            .'<h3>'.S::h(DisplayDate::month($month)).'</h3><a data-cc-forward aria-label="'.self::tr('forward').'" href="'.$url($first->modify('+1 month')->format('Y-m')).'">→</a>'
            .'<a data-cc-today href="'.$url(substr($today,0,7)).'">'.self::tr('today').'</a>'
            .'<select data-cc-month aria-label="'.self::tr('month').'">';
        for ($i=1;$i<=12;$i++) {
            $value=sprintf('%02d',$i);
            $html.='<option value="'.$value.'"'.($value===$first->format('m')?' selected':'').'>'.$value.'</option>';
        }
        $html.='</select><input data-cc-year aria-label="'.self::tr('year').'" type="number" min="1000" max="9999" value="'.$first->format('Y').'">'
            .'<button type="button" data-cc-jump="'.self::link(['ccmode'=>'month']).'">'.self::tr('go').'</button></nav><div class="mm-cc-month">';
        for ($n=1;$n<=7;$n++) {
            $monday='2024-01-0'.$n;
            $html.='<strong><span>'.DisplayDate::weekday($monday).'</span><abbr>'.DisplayDate::weekday($monday,true).'</abbr></strong>';
        }
        $offset=(int)$first->format('N')-1;
        $html.=str_repeat('<div class="mm-cc-gap"></div>',$offset);
        $days='';
        $count=(int)$first->format('t');
        for ($n=1;$n<=$count;$n++) {
            $day=$month.'-'.sprintf('%02d',$n);
            $label=DisplayDate::full($day);
            $items=array_filter($events,fn($e)=>D::overlaps($e,$day,$day));
            $html.='<div class="mm-cc-cell" data-cc-day="'.$day.'"'.($day===$today?' aria-current="date"':($day<$today?' data-cc-past':'')).'>'
                .'<button type="button" aria-label="'.S::h($label).'" data-cc-select><time datetime="'.$day.'">'.$n.'</time></button>';
            $days.='<section hidden data-cc-date="'.$day.'"><h3 tabindex="-1">'.S::h($label).'</h3>';
            foreach ($items as $e) {
                $title=($e['status']==='confirmed'?'':$e['caption'].' · ').($e['start']===$day?$e['time']:'↪').' '.($e['short']?:$e['title']);
                $html.='<article'.self::attributes($e).'><a href="'.self::link(['event'=>$e['id'],'part'=>$e['uid']]).'" title="'.S::h($title).'">'.S::h($title).'</a></article>';
                $days.=self::card($e,true,$feeds && $e['isPublic']);
            }
            $days.='<p data-cc-day-empty>'.self::tr('empty').'</p></section>';
            $html.='<button type="button" hidden data-cc-more="'.self::tr('more').'"></button></div>';
        }
        return $html.str_repeat('<div class="mm-cc-gap"></div>',(7-($offset+$count)%7)%7).'</div><div data-cc-day-list>'.$days.'</div></div>';
    }

    public static function site(?object $module=null,bool $feed=false): string
    {
        $app=Factory::getApplication();
        $input=$app->getInput();
        // Only a matching calendar MenuItem owns calendar filters. A tournaments
        // parent used to build a SEF route is not a calendar configuration.
        $active=$app->getMenu()->getActive();
        $params=$module??(($active->query['option']??'')==='com_matemate' && ($active->query['view']??'')==='calendar'
            && (int)$active->id===$input->getInt('Itemid')?$active->getParams():new \Joomla\Registry\Registry());
        $opts=self::options();
        $now=new \DateTimeImmutable('now',D::zone());
        $archive=$opts['archive'] && $params->get('cc_archive',1);
        $event=$module?0:$input->getInt('event',0);
        $part=$event?$input->getCmd('part',''):'';
        $filterable=!$module && $params->get('cc_filters',1);
        $serverFilters=$filterable && !$event;
        $filters=$serverFilters?$input->get('category',[],'array'):[];
        if (!is_array($filters) || array_filter($filters,fn($i)=>!is_scalar($i) || !ctype_digit((string)$i))) $filters=[-1];
        $search=$serverFilters?trim($input->getString('q','')):'';
        $events=self::events($params,$feed,$filters,$search,$event,$part);
        $current=fn($p)=>($p['end'].' '.($p['until']?:'23:59'))>=$now->format('Y-m-d H:i');
        if (!$archive || $module) $events=array_filter($events,$current);
        if (!$module && !$feed && $input->getCmd('format')==='raw' && $input->getInt('pdf')) {
            if (!$event || count($events)!==1) throw new \RuntimeException('404',404);
            $visible=reset($events);
            $owner=(int)$visible['ics_id'];
            EventDocument::send($owner<0?'tournament':'calendar',abs($owner));
        }
        if ($feed) return D::feed($opts['feeds']?$events:[],Uri::getInstance()->getHost());
        $wa=$app->getDocument()->getWebAssetManager();
        $wa->registerAndUseStyle('com_matemate.calendar','com_matemate/calendar.css',['version'=>'auto']);
        $wa->registerAndUseScript('com_matemate.calendar','com_matemate/calendar.js',['version'=>'auto'],['defer'=>true]);
        $html='<section class="mm-cc"'.($module?'':' data-cc-public').'>';
        foreach ($events as &$candidate) if ($current($candidate) && $candidate['status']!=='cancelled') {
            $candidate['next']=true;
            break;
        }
        unset($candidate);
        if ($module) {
            foreach (array_slice($events,0,max(1,min(100,(int)$params->get('cc_count',5)))) as $e) $html.=self::card($e,(bool)$params->get('cc_details',0),false);
            if (!$events) $html.=self::tr('empty');
            if ($params->get('cc_link',1)) $html.='<a href="'.self::link().'">'.Text::_('COM_MATEMATE_CLUB_CALENDAR').'</a>';
            return $html.'</section>';
        }
        $mode=$event?'detail':$input->getCmd('ccmode',$params->get('cc_view','list'));
        $modes=$archive?['list','month','archive']:['list','month'];
        if (!$event && !in_array($mode,$modes,true)) $mode='list';
        $html.='<h2>'.Text::_('COM_MATEMATE_CLUB_CALENDAR').'</h2><nav class="mm-tabs">';
        foreach ($modes as $tab) $html.='<a href="'.self::link(['ccmode'=>$tab]).'"'.($mode===$tab?' aria-current="page"':'').'>'.self::tr($tab).'</a>';
        $html.='</nav>';
        if ($filterable && !$event) {
            $html.='<div class="mm-cc-form mm-cc-tools"><label>'.self::tr('search').' <input type="search" data-cc-search value="'.S::h($search).'"></label>';
            $html.='<button hidden type="button" data-cc-toggle aria-expanded="false">'.self::tr('filter_toggle').'</button><div data-cc-filters>';
            $sections=[];
            foreach (self::categories(true) as $id=>$c) $sections[$c['section']][$id]=$c['title'];
            foreach ($sections as $section=>$choices) {
                $html.='<details><summary>'.S::h(self::section($section)).'</summary>';
                foreach ($choices as $key=>$name) $html.='<label><input type="checkbox" data-cc-group="'.S::h($section).'" value="'.$key.'"'.(in_array($key,$filters)?' checked':'').'> '.S::h($name).'</label>';
                $html.='</details>';
            }
            $html.='</div><button type="button" data-cc-reset>'.self::tr('reset').'</button><div data-cc-active></div></div>';
        }
        if ($mode==='month') {
            $month=$input->getString('month','');
            if (!preg_match('/^[1-9]\d{3}-(0[1-9]|1[0-2])$/D',$month)) $month=$now->format('Y-m');
            $html.=self::monthGrid($month,$events,$now->format('Y-m-d'),(bool)$opts['feeds']);
        } else {
            if (!$event) $events=array_filter($events,fn($e)=>$current($e)===($mode==='list'));
            $desc=$input->getCmd('ccsort',$mode==='archive'?'desc':'asc')==='desc';
            if ($desc) $events=array_reverse($events);
            $query=['ccmode'=>$mode,'ccsort'=>$desc?'desc':'asc','q'=>$search,'category'=>$filters];
            $pages=$event?'':self::paginate($events,self::pageSize($params,$opts),$input->getInt('ccpage',1),$query);
            if (!$event) $html.='<div data-cc-results aria-live="polite">';
            $month='';
            if (!$event) $html.='<button type="button" data-cc-sort aria-pressed="'.($desc?'true':'false').'">'.self::tr('sort').' ↕</button>';
            $html.='<div data-cc-list>';
            foreach ($events as $e) {
                if ($month!==substr($e['start'],0,7)) {
                    if ($month) $html.='</section>';
                    $month=substr($e['start'],0,7);
                    $html.='<section data-cc-period>'.($event?'':'<h3>'.S::h(DisplayDate::month($month)).'</h3>');
                }
                $html.=self::card($e,true,$opts['feeds'] && $e['isPublic'],(bool)$event);
            }
            $html.=($month?'</section>':'').'</div>';
            $html.='<p data-cc-empty'.($events?' hidden':'').'>'.self::tr('empty').'</p>';
            if (!$event) $html.=$pages.'</div>';
        }
        $subscription=self::feedUrl(array_filter(['q'=>$search,'category'=>$filters],fn($value)=>$value!=='' && $value!==[]));
        if ($opts['feeds'] && !$event) $html.='<label>'.self::tr('subscribe').' <input data-cc-feed readonly value="'.$subscription.'"></label> <button type="button" data-cc-copy>'.self::tr('copy_link').'</button> <a data-cc-download href="'.$subscription.'">ICS</a>';
        return $html.'</section>';
    }
}
