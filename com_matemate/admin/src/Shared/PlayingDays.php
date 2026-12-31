<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Language\Text;

\defined('_JEXEC') or die;

require_once __DIR__.'/Schedule.php';

final class PlayingDays
{
    public static function validate(string $start, string $input, ?object $t=null): array
    {
        if (str_starts_with(ltrim($input),'{')) return Schedule::store($start,$input,$t);
        $days = $times = [];
        foreach (preg_split('/\R/u', trim($input)) as $line) {
            if (trim($line) === '') continue;
            $parts = preg_split('/\s+/', trim($line));
            $day = array_shift($parts);
            $count = array_shift($parts) ?? '';
            if (!preg_match('/^(\d{2})-(\d{2})-(\d{4})$/D', $day, $m)
                || !checkdate((int)$m[2], (int)$m[1], (int)$m[3])
                || !preg_match('/^[1-9]\d{0,2}$/D', $count) || count($parts) > (int)$count) {
                throw new \InvalidArgumentException('Datum (TT-MM-JJJJ), Rundenzahl und optional Startzeiten je Runde eingeben.');
            }
            $date = "$m[3]-$m[2]-$m[1]";
            if (!$days ? $date !== $start : $date <= array_key_last($days)) {
                throw new \InvalidArgumentException('Mit dem Turnierdatum beginnen und Spieltage aufsteigend eintragen.');
            }
            $previous = '';
            foreach ($parts as $time) {
                if ($time === '-') continue;
                if (!preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/D', $time) || $time <= $previous) {
                    throw new \InvalidArgumentException('Startzeiten aufsteigend als HH:MM oder - angeben.');
                }
                $previous = $time;
            }
            $days[$date] = (int)$count;
            if ($parts) $times[$date] = $parts;
        }
        if (array_sum($days)>255) {
            throw new \InvalidArgumentException('Höchstens 255 Zeitfenster sind möglich.');
        }
        return ['round_days'=>$days ? json_encode($days, JSON_THROW_ON_ERROR) : null,
                'round_times'=>$times ? json_encode($times, JSON_THROW_ON_ERROR) : null];
    }

    public static function lines(?object $t): string
    {
        $times = json_decode($t->round_times ?? '[]', true);
        $lines = [];
        foreach (json_decode($t->round_days ?? '[]', true) ?: [] as $date=>$count) {
            $lines[] = implode(' ', [implode('-', array_reverse(explode('-', $date))), $count, ...($times[$date] ?? [])]);
        }
        return implode("\n", $lines);
    }

    private static function automatic(object $t): bool
    {
        return ($t->format==='monster_whist' && empty(json_decode($t->rotation_config??'{}',true)['shortened'])) || MateMateService::isSingleRoundRobin($t) || MateMateService::isRoundRobin($t)
            || $t->format==='team_ko' || MateMateService::isSingleKnockout($t);
    }

    private static function rounds(object $t, int $entries): int
    {
        if ($entries < 2) return 0;
        if ($t->format==='monster_whist') {
            require_once __DIR__.'/Rotation.php';
            return Rotation::whistRounds($entries);
        }
        if ($t->format==='team_ko' || MateMateService::isSingleKnockout($t)) {
            $q=json_decode($t->ko_rules??'{}',true)['qual']??[];
            if ($q) return Qualification::rounds($q,$entries)+(!empty(json_decode($t->ko_rules,true)['double'])?DoubleElimination::length($q['count'],json_decode($t->ko_rules,true)['double']):(int)ceil(log($q['count'],2)));
            $policy=json_decode($t->ko_rules??'{}',true)['double']??'';
            if ($policy) return DoubleElimination::length($entries,$policy);
            return (int)ceil(log($entries, 2));
        }
        // An odd Berger field includes an empty slot.
        return ($entries - 1 + $entries % 2) * (in_array($t->format,[MateMateService::FORMAT_SINGLE_RR_DOUBLE,MateMateService::FORMAT_RR_FIXED_DOUBLE],true) ? 2 : 1);
    }

    public static function expectation(object $t, int $entries): int
    {
        if (!self::automatic($t)) return 0;
        if ($entries < 0 || $entries === 1 || $entries > 4294967295 || self::rounds($t, $entries) > 255) {
            throw new \InvalidArgumentException(Text::_('COM_MATEMATE_DAYS_BAD_EXPECTED'));
        }
        return $entries;
    }

    /** Derive the projection from current entries, never write it over the draw or saved dates. */
    public static function plan(object $t, ?int $entries = null): array
    {
        $provisional = $t->status === 'planned';
        $actual = (int)$t->rounds;
        $forecast = 0;
        $auto = self::automatic($t);
        if ($provisional && $auto) {
            if ($entries === null) {
                $id = (int)$t->id;
                $entries = match ($t->format) {
                     'team_ko',MateMateService::FORMAT_RR_FIXED_DOUBLE,MateMateService::FORMAT_RR_FIXED => count(MateMateService::activeTeams($id)),
                    MateMateService::FORMAT_RR_RANDOM => intdiv(count(MateMateService::activeParticipants($id)), 2),
                    default => count(MateMateService::activeParticipants($id)),
                };
            }
            $actual = self::rounds($t, $entries);
            $forecast = self::rounds($t, (int)($t->expected_entries ?? 0));
        }

        $days = Schedule::read($t);
        $slots = array_sum(array_map(static fn($day)=>count($day['times']),$days));
        $target = $actual ?: ($forecast ?: $slots);
        $unused = max(0, $slots - $target);
        $untimed = $dated = $round = $undated = 0;
        foreach ($days as $day) {
            foreach ($day['times'] as $time) {
                if ($day['date']) $dated++;
                if (++$round > $target) continue;
                if (!$day['date']) $undated++;
                if (!$time) $untimed++;
            }
        }
        $missing = max(0, $target - $slots) + $undated;
        return compact('slots','entries','provisional','auto','actual','forecast','target','dated','missing','unused','untimed');
    }

    public static function incomplete(object $t): bool
    {
        $plan = self::plan($t);
        return $plan['missing'] > 0 || $plan['untimed'] > 0;
    }

    public static function confirmation(object $t): string
    {
        if ($t->status !== 'planned' || !self::incomplete($t)) return '';
        return '<label class="d-block alert alert-warning"><input type="checkbox" required name="confirm_schedule" value="1"> '
            .Text::_('COM_MATEMATE_DAYS_CONFIRM').'</label>';
    }

    public static function fields(?object $t): string
    {
        $expected = '';
        if (!$t || (($t->status ?? '') === 'planned' && self::automatic($t))) {
            $expected = '<label data-expected-entries>'.Text::_('COM_MATEMATE_DAYS_EXPECTED')
                .'<input class="form-control" type="number" name="expected_entries" min="2" value="'
                .((int)($t->expected_entries ?? 0) ?: '').'"></label>';
        }
        $days=Schedule::read($t);
        $plan=$t && isset($t->status,$t->format) ? self::plan($t) : [];
        $labels=[];
        foreach (explode(' ',Schedule::LABELS) as $key) $labels[$key]=Text::_('COM_MATEMATE_CAL_'.strtoupper($key));
        foreach (['round','rounds','unused','missing','slots','pending','untimed','forecast'] as $key) $labels[$key]=Text::_('COM_MATEMATE_DAYS_'.strtoupper($key));
        for ($i=1;$i<=31;$i++) $labels['ko'.$i]=Knockout::roundName(1,$i,0);
        $labels['prelim']=Knockout::roundName(1,2,3);
        $settings=json_decode($t->ko_rules??'{}',true);
        $whist=[];
        if (!$t || ($t->format??'')==='monster_whist') {
            require_once __DIR__.'/Rotation.php';
            for ($n=4;$n<=128;$n++) {
                if ($rounds=Rotation::whistRounds($n)) $whist[$n]=$rounds;
            }
        }
        $data=['zone'=>CalendarDates::zone()->getName(),'labels'=>$labels,'whist'=>$whist,'qual'=>$settings['qual']??null,'double'=>$settings['double']??'','format'=>$t->format??'','actual'=>$plan['actual']??0,'players'=>$plan['entries']??0,
            'rules'=>$settings,'shortened'=>!empty(json_decode($t->rotation_config??'{}',true)['shortened']),
            'states'=>Schedule::states($t),'revision'=>$t ? Schedule::revision($t) : null];
        $escape=static fn($value)=>MateMateService::h(json_encode($value,JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE));
        return '<details class="mb-3 mm-calendar"'.($days||!empty($t->expected_entries)?' open':'').'><summary>'.Text::_('COM_MATEMATE_DAYS_PLAN').'</summary>'
            .$expected.'<input type="hidden" name="round_days" value="'.$escape(['days'=>$days,'revision'=>$data['revision']]).'">'
            .'<div data-schedule="'.$escape($data).'"></div><noscript>'.Text::_('COM_MATEMATE_CAL_SCRIPT').'</noscript></details>';
    }

    private static function range(int $first, int $last): string
    {
        return $first === $last ? Text::_('COM_MATEMATE_DAYS_ROUND').' '.$first
            : Text::_('COM_MATEMATE_DAYS_ROUNDS').' '.$first.'–'.$last;
    }

    public static function summary(object $t, bool $management = false): string
    {
        $plan = self::plan($t);
        $target = $plan['target'];
        $states=Schedule::states($t);
        $days=Schedule::linked($t,$states);
        $rules=json_decode($t->ko_rules??'{}',true);
        $ko=($t->format==='team_ko'||MateMateService::isSingleKnockout($t)) && empty($rules['double']);
        $players=$plan['entries']>1 ? $plan['entries'] : (int)($t->expected_entries??0);
        if ($ko && !$plan['provisional'] && !empty($t->id)) $players=count($t->format==='team_ko'?MateMateService::activeTeams($t->id):MateMateService::activeParticipants($t->id));
        $offset=!empty($rules['qual']) ? max(0,$target-(int)ceil(log($rules['qual']['count'],2))) : 0;
        if ($offset) $players=$rules['qual']['count'];
        $roundName=static fn($n)=>$n<=$offset ? Text::_('COM_MATEMATE_KO_QUALIFICATION').' '.$n : ($ko && $n<=$target && $target-$offset<=31 ? Knockout::roundName($n-$offset,$target-$offset,$players) : self::range($n,$n));
        $label=static fn($key)=>Text::_('COM_MATEMATE_CAL_'.strtoupper($key));
        $h=[MateMateService::class,'h'];
        $state = $plan['provisional'] ? 'PROVISIONAL' : 'FINAL';
        $html = '<section class="matemate-section"><h3>'.Text::_('COM_MATEMATE_DAYS_TITLE').' · '.Text::_('COM_MATEMATE_DAYS_'.$state).'</h3>';
        if ($management) {
            $stats = [];
            if ($plan['forecast']) $stats[] = Text::_('COM_MATEMATE_DAYS_FORECAST').' '.$plan['forecast'];
            foreach (['actual','dated','missing','untimed','unused'] as $key) {
                $stats[] = Text::_('COM_MATEMATE_DAYS_'.strtoupper($key)).' '.$plan[$key];
            }
            $html .= '<p>'.implode(' · ', $stats).'</p>';
        }
        if (!$target && !$days) return $html.'<p>'.Text::_('COM_MATEMATE_DAYS_PENDING').'</p></section>';
        $first=1;
        $next=1;
        while (($states[$next]??'')==='done') $next++;
        $downloads=!$management && !empty($t->id) && class_exists(\Joomla\CMS\Factory::class);
        foreach ($days as $day) {
            $entries=[];
            $date=$day['date'];
            $last=min($first+count($day['times'])-1,$target);
            foreach ($day['times'] as $i=>$time) {
                $n=$first++;
                if ($n>$target && !$management) continue;
                $text=$n>$target ? Text::_('COM_MATEMATE_DAYS_UNUSED') : $roundName($n);
                if (isset($states[$n])) $text.=' · '.$label($states[$n]);
                if ($n===$next && $t->status==='active') $text='<strong>'.$text.' · '.$label('next').'</strong>';
                $end=Schedule::roundEnd($day,$i);
                $finish=$end ? $end->format($end->format('Y-m-d')===$date?'H:i':'d.m.Y H:i') : '';
                $entries[]=[$time,$text,$finish,'r'.$n];
            }
            foreach ($day['events']??[] as $event) {
                if ($event['internal'] && !$management) continue;
                $parts=[];
                if ($event['internal']) $parts[]=$label('private');
                if ($event['round']) $parts[]=$roundName($event['round']);
                if ($event['kind']!=='extra') $parts[]=$label($event['kind']);
                if ($event['name']!=='') $parts[]=$h($event['name']);
                if ($event['state']!=='planned') $parts[]=$label($event['state']);
                if ($event['note']!=='') $parts[]=$h($event['note']);
                if ($management && isset($event['manual']) && $event['manual']!==$event['state']) $parts[]=$label('state').' → '.$label($event['manual']);
                foreach (['stage','leg'] as $k) if (!empty($event[$k])) $parts[]=$label($k).' '.$event[$k];
                $entries[]=[$event['time'],implode(' · ',$parts),$event['end'],$event['uid']];
            }
            if (!$entries) continue;
            $heading=Text::_('COM_MATEMATE_DAYS_PENDING');
            if ($date) {
                $d=new \DateTimeImmutable($date,new \DateTimeZone('UTC'));
                $heading=$d->format('d.m.Y');
                if (class_exists(\IntlDateFormatter::class)) {
                    $en=$label('locale')==='en-GB';
                    $formatter=new \IntlDateFormatter($en?'en-GB':'de-DE',0,0,'UTC',null,$en?'EEEE, d MMMM y':'EEEE, dd.MM.y');
                    $heading=$formatter->format($d);
                }
            }
            if (!empty($day['name'])) $heading.=' · '.$h($day['name']);
            if (!empty($day['tentative'])) $heading.=' · '.$label('tentative');
            $from=$first-count($day['times']);
            if (!$ko && $last>$from) $heading.=' · '.self::range($from,$last);
            $html.='<h4>'.$heading.'</h4>';
            if ($downloads && $date) $html.='<button hidden type="button" class="btn btn-link" data-ics-day="'.$day['uid'].'">'.$label('export').'</button>';
            if (!empty($day['note'])) $html.='<p>'.$h($day['note']).'</p>';
            if ($management && !empty($day['internal'])) $html.='<p>'.$label('private').' · '.$h($day['internal']).'</p>';
            usort($entries,static fn($a,$b)=>($a[0]?:'99')<=>($b[0]?:'99'));
            $html.='<ul>';
            foreach ($entries as $entry) {
                $time=$entry[0] ?: Text::_('COM_MATEMATE_DAYS_NO_TIME');
                if (!empty($entry[2])) $time.='–'.$entry[2];
                $html.='<li>'.$h($time).' · ' . $entry[1];
                if ($downloads && $date) $html.=' <button hidden type="button" class="btn btn-link" data-ics-entry="'.$entry[3].'">.ics</button>';
                $html.='</li>';
            }
            $html.='</ul>';
        }
        if ($first<=$target) $html.='<p>'.self::range($first,$target).' · '.Text::_('COM_MATEMATE_DAYS_PENDING').'</p>';
        if (!$management && $days && !empty($t->id) && class_exists(\Joomla\CMS\Factory::class)) {
            $app=\Joomla\CMS\Factory::getApplication();
            if (method_exists($app,'get')) {
                $ics=Schedule::calendar($t,$target,$roundName,CalendarDates::zone()->getName(),$days);
                if ($ics!=='' && method_exists($app,'getDocument')) {
                    $assets=$app->getDocument()->getWebAssetManager();
                    if (!$assets->assetExists('script','com_matemate.schedule')) $assets->registerScript('com_matemate.schedule','com_matemate/schedule.js',['version'=>'auto'],['defer'=>true]);
                    $assets->useScript('com_matemate.schedule');
                }
                if ($ics!=='') $html.='<a data-ics-all download="matemate-'.(int)$t->id.'.ics" href="data:text/calendar;charset=utf-8;base64,'.base64_encode($ics).'">'.$label('export').'</a>';
            }
        }
        return $html.'</section>';
    }
}
