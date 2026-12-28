<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

// Stored dates and starts are local wall times. Durations are elapsed minutes.
require_once __DIR__.'/CalendarDates.php';
require_once __DIR__.'/ScheduleLinks.php';

final class Schedule
{
    use ScheduleLinks;
    public const LABELS = 'invalid badtime baddate limit stale locked phase confirm script mode single individual consecutive recurring partial add day sort date copy remove name note internal tentative extra reserve game tie armageddon third placement qualifier consolation winners losers grand reset planned conditional after cancelled private event kind time end state done started drawn next before proposal apply cancel move fill wizard start until max duration calculate pause lunch resume repeat daily weekly fortnight monthly ordinal days weeks interval generate shift delta minutes all change export locale required omitted playoff duel leg stage capacity merge replace keep daycount combine suggest risk split tomorrow nextday estimate badzone overlap shortwindow shortplan baddates badbreak nodate endlimit monthstep daystep weekstep';

    private static function check(bool $valid, string $key='invalid'): void
    {
        if (!$valid) throw new \InvalidArgumentException(Text::_('COM_MATEMATE_CAL_'.strtoupper($key)));
    }

    /** RC2 maps stay readable. The reserved metadata key only exists for extended schedules. */
    public static function read(?object $t): array
    {
        $counts = json_decode($t->round_days ?? '[]', true, 512, JSON_THROW_ON_ERROR) ?: [];
        $times = json_decode($t->round_times ?? '[]', true, 512, JSON_THROW_ON_ERROR) ?: [];
        $days = [];
        foreach ($counts as $date=>$n) {
            $day = ['date'=>$date,'times'=>str_replace('-', '', array_pad($times[$date] ?? [], $n, ''))];
            $days[] = $day + ($times['_meta'][$date] ?? []);
        }
        foreach ($times['_open'] ?? [] as $index=>$day) array_splice($days,$index,0,[$day]);
        foreach ($days as $i=>&$day) {
            $day['uid']??='d'.$i;
            foreach ($day['events']??[] as $j=>$e) $day['events'][$j]['uid']??="d$i-e$j";
        }
        return $days;
    }

    public static function revision(object $t): string
    {
        return hash('sha256',json_encode([$t->round_days??null,$t->round_times??null,$t->event_date??null,$t->expected_entries??null]));
    }

    private static function time(mixed $value): string
    {
        self::check(is_string($value) && ($value==='' || preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D',$value)),'badtime');
        return $value;
    }

    /** A local start without a UTC offset must identify exactly one instant. */
    private static function start(string $date,string $time): \DateTimeImmutable
    {
        $zone=CalendarDates::zone();
        $wall="$date $time";
        $dt=new \DateTimeImmutable($wall,$zone);
        self::check($dt->format('Y-m-d H:i')===$wall,'badzone');
        $ts=$dt->getTimestamp();
        foreach ($zone->getTransitions($ts-86400,$ts+86400)?:[] as $transition) {
            $other=$ts+$dt->getOffset()-$transition['offset'];
            self::check($other===$ts || $dt->setTimestamp($other)->format('Y-m-d H:i')!==$wall,'badzone');
        }
        return $dt;
    }

    public static function roundEnd(array $day,int $i,?string $zone=null): ?\DateTimeImmutable
    {
        $duration=$day['durations'][$i]??null;
        $time=$day['times'][$i]??'';
        if (!$duration || !$time || !$day['date']) return null;
        $start=new \DateTimeImmutable($day['date'].' '.$time,$zone ? new \DateTimeZone($zone) : CalendarDates::zone());
        return $start->setTimestamp($start->getTimestamp()+60*$duration);
    }

    public static function store(string $start, string $json, ?object $t): array
    {
        $input=json_decode($json,true,16);
        $days=$input['days']??null;
        self::check(is_array($days) && array_is_list($days) && count($days)<=255);
        if ($t && isset($input['revision'])) self::check($input['revision']===self::revision($t),'stale');
        $counts=$times=[];
        $previous='';
        $total=0;
        $busyUntil=null;
        $used=[];
        foreach ($days as $index=>$day) {
            $date=$day['date']??null;
            $slots=$day['times']??null;
            self::check(is_string($date) && is_array($slots) && array_is_list($slots));
            $total+=count($slots);
            self::check($total<=255,'limit');
            if ($date!=='') {
                self::check(preg_match('/^([1-9]\d{3})-(\d\d)-(\d\d)$/D',$date,$m)
                    && checkdate($m[2],$m[3],$m[1]) && $date>=$start && $date>$previous,'baddate');
                $previous=$date;
                $counts[$date]=count($slots);
            }
            $last='';
            $values=[];
            $durations=$day['durations']??[];
            self::check(is_array($durations) && array_is_list($durations) && (!$durations || count($durations)===count($slots)));
            foreach ($slots as $i=>$slot) {
                $duration=$durations[$i]??null;
                self::check($duration===null || (is_int($duration) && $duration>=1 && $duration<=1440));
                $time=self::time($slot);
                if ($time!=='') {
                    self::check($time>$last,'badtime');
                    $last=$time;
                    if ($date) {
                        $begin=self::start($date,$time);
                        self::check(!$busyUntil || $begin>=$busyUntil,'overlap');
                        $busyUntil=self::roundEnd($day,$i);
                        self::check(!$busyUntil || $busyUntil->format('Y')<=9999,'baddate');
                    }
                }
                $values[]=$time ?: '-';
            }
            $meta=['uid'=>self::uid($day,$used)];
            if (array_filter($durations)) $meta['durations']=$durations;
            if (!empty($day['capacity'])) {
                self::check(is_int($day['capacity']) && $day['capacity']>0 && $day['capacity']<=255);
                $meta['capacity']=$day['capacity'];
            }
            foreach (['name','note','internal'] as $field) {
                $value=EventDetails::plain($day[$field]??'',500);
                if ($value!=='') $meta[$field]=$value;
            }
            if (($day['tentative']??false)===true) $meta['tentative']=true;
            $events=$day['events']??[];
            self::check(is_array($events) && array_is_list($events) && count($events)<=255 && ($events || $slots));
            foreach ($events as $event) {
                self::check(is_array($event));
                $name=EventDetails::plain($event['name']??'',160);
                $note=EventDetails::plain($event['note']??'',500);
                $time=self::time($event['time']??'');
                $end=self::time($event['end']??'');
                self::check(!$end || !$time || $end>$time,'badtime');
                $kind=$event['kind']??'extra';
                $state=$event['state']??'planned';
                $round=$event['round']??0;
                self::check(in_array($kind,['extra','reserve','game','tie','armageddon','third','placement','playoff','qualifier','consolation','winners','losers','grand','reset'],true)
                    && in_array($state,['planned','conditional','after','cancelled','tentative'],true)
                    && ($kind!=='extra'||$name!==''));
                if (!in_array($kind,['extra','reserve'],true)) {
                    self::check($t && ($t->format==='team_ko'||MateMateService::isSingleKnockout($t)) && is_int($round) && $round>=1 && $round<=255,'phase');
                    if (($t->status??'planned')!=='planned' && !in_array($kind,['reset','consolation'],true)) self::check($round<=(int)$t->rounds,'phase');

                } else $round=0;
                $internal=$event['internal']??false;
                self::check(is_bool($internal));
                $item=compact('kind','state','round','name','note','time','end','internal');
                if ($round) foreach (['duel','stage','leg'] as $field) {
                    if (empty($event[$field])) continue;
                    self::check(is_int($event[$field]) && $event[$field]>0 && $event[$field]<=($field==='duel'?4294967295:255),'phase');
                    $item[$field]=$event[$field];
                }
                $item['uid']=self::uid($event,$used);
                $meta['events'][]=$item;
            }
            if (!$date) {
                $times['_open'][$index]=compact('date')+['times'=>$slots]+$meta;
            } else {
                if ($meta) $times['_meta'][$date]=$meta;
                while (end($values)==='-') array_pop($values);
                if ($values) $times[$date]=$values;
            }
        }
        $record=[];
        foreach (['round_days'=>$counts,'round_times'=>$times] as $key=>$data) {
            $record[$key]=$data ? json_encode($data,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE) : null;
            self::check(strlen($record[$key]??'')<=65535,'limit');
        }
        if ($t && self::read($t)===self::read((object)$record)) {
            return ['round_days'=>$t->round_days??null,'round_times'=>$t->round_times??null];
        }
        self::conflicts(self::read((object)$record),$t);
        return $record;
    }

    /** Public-only iCalendar projection. Timed entries use the site's zone, never the PHP default. */
    public static function calendar(object $t,int $target,callable $roundName,string $zone,?array $projection=null): string
    {
        $tz=new \DateTimeZone($zone);
        $utc=new \DateTimeZone('UTC');
        $escape=static fn($s)=>strtr($s,["\\"=>"\\\\",","=>"\\,",";"=>"\\;","\r"=>"","\n"=>"\\n"]);
        $lines=['BEGIN:VCALENDAR','VERSION:2.0','PRODID:-//MateMate//Tournament//EN'];
        $n=0;
        $stamp=gmdate('Ymd\THis\Z');
        foreach ($projection??self::linked($t,self::states($t)) as $index=>$day) {
            $date=$day['date'];
            $entries=[];
            foreach ($day['times'] as $i=>$time) {
                if (++$n<=$target) $entries['r'.$n]=[$time,self::roundEnd($day,$i,$zone),$roundName($n),'','planned'];
            }
            if (!$date) continue;
            foreach ($day['events']??[] as $i=>$event) {
                if ($event['internal']) continue;
                $name=$event['round'] ? $roundName($event['round']).' · ' : '';
                if ($event['kind']!=='extra') $name.=Text::_('COM_MATEMATE_CAL_'.strtoupper($event['kind'])).' ';
                $entries[$event['uid']]=[$event['time'],$event['end'],trim($name.$event['name']),$event['note'],$event['state']];
            }
            foreach ($entries as $id=>[$time,$end,$name,$note,$state]) {
                $start=new \DateTimeImmutable($date.' '.($time?:'00:00'),$tz);
                if ($time && $start->format('H:i')!==$time) continue;
                $lines[]='BEGIN:VEVENT';
                $lines[]='UID:matemate-'.$t->id.'-'.$id.'@matemate.local';
                $lines[]='DTSTAMP:'.$stamp;
                $lines[]='SEQUENCE:'.max(0,(int)strtotime(($t->modified??$t->created??'2000-01-01').' UTC')-946684800);
                $lines[]='X-MATEMATE-DAY:'.$day['uid'];
                $lines[]=$time ? 'DTSTART:'.$start->setTimezone($utc)->format('Ymd\THis\Z') : 'DTSTART;VALUE=DATE:'.str_replace('-','',$date);
                if ($time && $end) {
                    $finish=is_string($end) ? new \DateTimeImmutable("$date $end",$tz) : $end;
                    $lines[]='DTEND:'.$finish->setTimezone($utc)->format('Ymd\THis\Z');
                }
                if (!$time) $name.=' · '.Text::_('COM_MATEMATE_DAYS_NO_TIME');
                if ($state!=='planned') $name.=' · '.Text::_('COM_MATEMATE_CAL_'.strtoupper($state));
                if (in_array($state,['cancelled','omitted'],true)) $lines[]='STATUS:CANCELLED';
                elseif (!empty($day['tentative']) || in_array($state,['tentative','conditional','after'],true) || !$time || $t->status==='planned') $lines[]='STATUS:TENTATIVE';
                else $lines[]='STATUS:CONFIRMED';
                $lines[]='SUMMARY:'.$escape($t->title.' · '.$name);
                $lines[]='DESCRIPTION:'.$escape(implode(' · ',array_filter([$day['name']??'',$day['note']??'',$note])));
                if (!empty($t->location)) $lines[]='LOCATION:'.$escape($t->location);
                $lines[]='END:VEVENT';
            }
        }
        if (count($lines)===3) return '';
        $lines[]='END:VCALENDAR';
        $ics='';
        foreach ($lines as $line) {
            while (strlen($line)>74) {
                $cut=74;
                while ((ord($line[$cut])&0xc0)===0x80) $cut--;
                $ics.=substr($line,0,$cut)."\r\n ";
                $line=substr($line,$cut);
            }
            $ics.=$line."\r\n";
        }
        return $ics;
    }

    public static function states(?object $t): array
    {
        if (empty($t->id) || ($t->status??'planned')==='planned') return [];
        $started=$states=[];
        $single=MateMateService::isSingle($t);
        $games=$single ? MateMateService::singleGames($t->id) : MateMateService::matches($t->id);
        foreach ($games as $g) {
            if (($single ? $g->result : $g->winner_team_id)!==null) $started[$g->round_id]=true;
        }
        foreach (MateMateService::rounds($t->id) as $round) {
            $states[$round->round_no]=$round->status==='completed' ? 'done' : (isset($started[$round->id])?'started':'drawn');
        }
        return $states;
    }

    private static function appointments(array $days): array
    {
        $result=[];
        $n=0;
        foreach ($days as $day) {
            foreach ($day['times'] as $i=>$time) $result[++$n]['start']=[$day['date'],$time,$day['durations'][$i]??null];
            foreach ($day['events']??[] as $event) {
                if (!empty($event['round'])) $result[$event['round']]['events'][]=[$day['date'],$event];
            }
        }
        return $result;
    }

    public static function protect(array $before, array $after, array $states): void
    {
        $old=self::appointments($before);
        $new=self::appointments($after);
        foreach ($states as $n=>$state) {
            if ($state==='done' || $state==='started') self::check(($old[$n]??null)===($new[$n]??null),'locked');
        }
    }
}
