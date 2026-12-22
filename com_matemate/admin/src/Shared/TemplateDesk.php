<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

use Joomla\CMS\Factory;
use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Language\Text;
use Joomla\CMS\Component\ComponentHelper;
use MateMate\Component\MateMate\Administrator\Shared\MateMateService as S;

defined('_JEXEC') or die;

final class TemplateDesk
{
    private const EVENTS='#__matemate_event_templates';
    private const RANK='#__matemate_ranking_templates';

    private static function check(bool $valid): void
    {
        if (!$valid) throw new \DomainException(Text::_('COM_MATEMATE_TEMPLATE_INVALID'));
    }

    private static function user(): object { return Factory::getApplication()->getIdentity(); }
    private static function de(): bool { return str_starts_with(Factory::getApplication()->getLanguage()->getTag(),'de'); }
    private static function label(string $de,string $en): string {return self::de()?$de:$en;}
    private static function club(): string {return (string)ComponentHelper::getParams('com_matemate')->get('organizer_name','');}

    public static function snapshot(array $source,bool $prizes,bool $officials): array
    {
        $fields=['format','discipline','rounds','rating_mode','rating_policy','rule_profile','ranking_config',
            'time_control','rotation_config','nickname_only','ko_rules','age_group','venue_snapshot','event_time','registration_minutes'];
        if ($prizes) $fields[]='prize_config';
        if ($officials) $fields[]='officials';
        return array_intersect_key($source,array_flip($fields));
    }

    public static function expand(string $pattern,string $date,string $discipline,int $number,string $series,string $club,bool $de): string
    {
        $d=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);
        self::check($d && $date===$d->format('Y-m-d'));
        $year=(int)$d->format('Y')-((int)$d->format('n')<7?1:0);
        $months=explode(' ','Januar Februar März April Mai Juni Juli August September Oktober November Dezember');
        return trim(strtr($pattern,['{Monat}'=>$de?$months[$d->format('n')-1]:$d->format('F'),
            '{Jahr}'=>$d->format('Y'),'{Datum}'=>$d->format('d.m.Y'),'{Disziplin}'=>$discipline,
            '{Saison}'=>$year.'/'.substr((string)($year+1),-2),'{Serienname}'=>$series,'{Nummer}'=>(string)$number,'{Verein}'=>$club]));
    }

    private static function rows(bool $ranking): array
    {
        return S::db()->setQuery('SELECT * FROM '.($ranking?self::RANK:self::EVENTS).' ORDER BY title,id')->loadObjectList('id');
    }

    public static function options(): array
    {
        if (!Rights::allows(self::user(),'C02') && !Rights::allows(self::user(),'C18')) return [];
        return array_column(self::rows(false),'title','id');
    }

    private static function definition(object $row): array
    {
        return json_decode($row->definition,true,32,JSON_THROW_ON_ERROR);
    }

    public static function generate(int $template,string $date,string $time,string $venueSnapshot,string $uniqueKey): int
    {
        TaskRights::demand(self::user(),'C02');
        $row=self::rows(false)[$template]??null;
        self::check($row!==null && $uniqueKey!=='');
        $def=self::definition($row);
        if ($venueSnapshot!=='') {
            TaskRights::demand(self::user(),'C14');
            $def['settings']['venue_snapshot']=$venueSnapshot;
        }
        return self::create($def,$date,$time,$uniqueKey,[],0,1);
    }

    private static function create(array $def,string $date,string $time,string $key,array $players,int $series,int $number,array $schedule=[]): int
    {
        $user=self::user();
        TaskRights::demand($user,'C02');
        $db=S::db();
        $token=hash('sha256',$key);
        $existing=(int)$db->setQuery('SELECT id FROM #__matemate_tournaments WHERE template_token='.$db->quote($token))->loadResult();
        if ($existing) {
            TaskRights::demand($user,'C01',['tournament'=>$existing]);
            return $existing;
        }
        $cfg=self::snapshot($def['settings'],true,true);
        if ($schedule) {
            TaskRights::demand($user,'C10');
            TaskRights::demand($user,'C15');
            $cfg=array_replace($cfg,$schedule);
        }
        if (!empty($cfg['venue_snapshot'])) TaskRights::demand($user,'C14');
        if (!empty($cfg['rule_profile']) || !empty($cfg['ranking_config']) || !empty($def['ranking'])) TaskRights::demand($user,'C11');
        if (($cfg['rating_mode']??'auto')!=='unrated') TaskRights::demand($user,'C12');
        if (isset($cfg['prize_config'])) TaskRights::demand($user,'C17');
        if (isset($cfg['officials'])) TaskRights::demand($user,'C13');
        if ($series) TaskRights::demand($user,'G04',['series'=>$series]);
        $name=$series?SeriesService::find($series)?->title:'';
        self::check($name!==null);
        $title=self::expand($def['pattern'],$date,$cfg['discipline'],$number,$name,self::club(),self::de());
        self::check($title!=='' && mb_strlen($title)<=190);
        if ($time!=='') $cfg['event_time']=$time;
        if (empty($cfg['event_time'])) unset($cfg['event_time']);
        if (!empty($def['ranking'])) {
            TaskRights::demand($user,'J06');
            $cfg['ranking_config']=json_encode(RankingTemplates::apply((object)$cfg,(string)$def['ranking']),JSON_THROW_ON_ERROR);
        }
        return S::newFromTemplate($cfg,$title,$date,(int)$user->id,$token,$players,$series);
    }

    public static function execute(string $task,object $post): int
    {
        $user=self::user();
        $db=S::db();
        $rank=$post->getCmd('kind')==='presets';
        $table=$rank?self::RANK:self::EVENTS;
        $id=$post->getInt('id',0);
        $source=$post->getInt('source',0);
        $remove=$task==='template_delete';
        $make=$task==='template_create';
        self::check(in_array($task,['template_save','template_delete','template_create'],true) && !($make && $rank));
        TaskRights::demand($user,$rank?($remove?'J09':($id?'J08':'J07')):($make?'C02':($remove?'C19':'C18')));
        $rows=self::rows($rank);
        $row=$rows[$id]??null;
        if ($id || $remove) self::check($row!==null && hash_equals(hash('sha256',$row->title.$row->definition),$post->getString('revision','')));
        if ($remove) {
            self::check($post->getString('confirm_name','')===$row->title);
            if ($rank) {
                foreach (self::rows(false) as $other) self::check((self::definition($other)['ranking']??0)!==$id);
            } else self::check(!ClubCalendar::usesTemplate($id));
            $db->setQuery("DELETE FROM $table WHERE id=$id")->execute();
            return 0;
        }
        $title=trim($post->getString('title',''));
        if (!$make) self::check($title!=='' && mb_strlen($title)<=120);
        $record=(object)['title'=>$title];
        if ($rank) {
            $formats=array_values((array)$post->get('formats',[],'array'));
            $profile=$post->getCmd('profile');
            self::check(in_array($profile,['club','berger-1'],true) && $formats && !array_diff($formats,array_keys(S::formats())));
            $active=$info=[];
            foreach ($post->get('order',[],'array') as $key=>$state) {
                if ($state==='active') $active[]=$key;
                elseif ($state==='info') $info[]=$key;
            }
            foreach ($formats as $format) {
                self::check($profile==='club' || $format==='single_rr');
                Ranking::validate((object)['format'=>$format,'rule_profile'=>$profile==='club'?null:'strict'],$active,$info);
            }
            $default=(bool)$post->getInt('standard');
            $definition=compact('formats','profile','active','info','default')+['description'=>$post->getString('description','')];
            foreach (self::rows(false) as $linked) {
                $ref=self::definition($linked);
                if ($id && ($ref['ranking']??0)===$id) self::check(in_array($ref['settings']['format'],$formats,true) && $profile===(empty($ref['settings']['rule_profile'])?'club':'berger-1'));
            }
            if (!$id) $record->created_by=$user->id;
        } else {
            $players=[];
            if ($source) {
                $scope=['tournament'=>$source];
                TaskRights::demand($user,'C01',$scope);
                TaskRights::demand($user,'C04',$scope);
                $event=S::tournament($source);
                self::check((bool)$event);
                if ($post->getInt('prizes')) TaskRights::demand($user,'C17',$scope);
                if ($post->getInt('officials')) TaskRights::demand($user,'C13',$scope);
                $settings=self::snapshot((array)$event,(bool)$post->getInt('prizes'),(bool)$post->getInt('officials'));
                if ($make && $post->getInt('players')) {
                    TaskRights::demand($user,'D02',$scope);
                    $players=array_column(S::tournamentPlayers($source,$event),'player_id');
                }
                $definition=['settings'=>$settings];
            } else $definition=$row?self::definition($row):['settings'=>[]];
            if (!$make && !$source && ($copy=$post->getInt('copy'))) {
                self::check(isset($rows[$copy]));
                $definition=self::definition($rows[$copy]);
            }
            $pattern=trim($post->getString('pattern',$definition['pattern']??$title));
            self::check($pattern!=='' && mb_strlen($pattern)<=190);
            $definition['pattern']=$pattern;
            if ($make) {
                self::check(($id || $source) && !$post->getInt('copy'));
                $nonce=$post->getString('nonce','');
                self::check((bool)preg_match('/^[a-f0-9]{32}$/D',$nonce));
                $schedule=[];
                if ($post->get('round_days',null,'raw')!==null && Rights::allows($user,'C10') && Rights::allows($user,'C15')) {
                    $schedule=['round_days'=>$post->get('round_days','','raw'),
                        'registration_minutes'=>$post->get('registration_minutes','30','raw'),
                        'time_control'=>$post->getString('time_control','')];
                }
                return self::create($definition,$post->getString('event_date',''),$post->getString('event_time',''),
                    'form:'.$user->id.':'.$nonce,$players,$post->getInt('series',0),max(1,$post->getInt('number')),$schedule);
            }
            if (!$source) {
                $cfg=&$definition['settings'];
                $format=$post->getCmd('format');
                self::check(isset(S::formats()[$format]));
                $discipline=S::isSingle((object)['format'=>$format])?$post->getCmd('discipline'):'tandem';
                self::check($discipline==='tandem'?!S::isSingle((object)['format'=>$format]):isset(SingleEngine::DISCIPLINES[$discipline]));
                if (($cfg['format']??'')!==$format) unset($cfg['ko_rules'],$cfg['rotation_config'],$cfg['ranking_config']);
                $cfg['format']=$format;
                $cfg['discipline']=$discipline;
                $cfg['rounds']=max(1,min(30,$post->getInt('rounds')));
                $cfg['rating_mode']=$post->getCmd('rating_mode');
                $cfg['registration_minutes']=EventDetails::registration($post->getString('event_time',''),$post->getInt('registration_minutes'));
                $cfg=array_replace($cfg,EventDetails::validate($post->getString('event_time',''),$post->getString('time_control','')));
                if ($post->getInt('venue')) {
                    TaskRights::demand($user,'I01');
                    $cfg['venue_snapshot']=Venues::resolve(['mode'=>'saved','id'=>$post->getInt('venue')]);
                }
                $definition['ranking']=$post->getInt('ranking',0);
                if ($definition['ranking']) {
                    TaskRights::demand($user,'J06');
                    RankingTemplates::apply((object)$cfg,(string)$definition['ranking']);
                }
            }
        }
        $record->definition=json_encode($definition,JSON_THROW_ON_ERROR);
        Archive::atomic($db,static function() use ($db,$rank,$definition,$rows,$table,$id,$record) {
            if ($rank && $definition['default']) foreach ($rows as $other) {
                $data=self::definition($other);
                if (empty($data['default']) || $data['profile']!==$definition['profile'] || !array_intersect($data['formats'],$definition['formats'])) continue;
                $data['default']=false;
                $previous=(object)['id'=>$other->id,'definition'=>json_encode($data,JSON_THROW_ON_ERROR)];
                $db->updateObject($table,$previous,'id');
            }
            if ($id) {
                $record->id=$id;
                $db->updateObject($table,$record,'id');
            } else $db->insertObject($table,$record);
        });
        return 0;
    }

    private static function start(string $task,string $kind,?object $row=null,int $source=0): string
    {
        $fields=['matemate_task'=>'template_'.$task,'return_view'=>$kind,'kind'=>$kind,'id'=>$row?->id??0,'source'=>$source,
            'nonce'=>bin2hex(random_bytes(16)),'revision'=>$row?hash('sha256',$row->title.$row->definition):''];
        $html='<form class="mm-editor" method="post"'.($task==='create'?' data-mm-pattern data-club="'.S::h(self::club()).'"':'').'>'.HTMLHelper::_('form.token');
        foreach ($fields as $key=>$value) $html.='<input type="hidden" name="'.$key.'" value="'.S::h((string)$value).'">';
        return $html;
    }

    private static function field(string $name,string $label,$value='',string $type='text'): string
    {
        return '<label>'.S::h($label).' <input class="form-control" type="'.$type.'" name="'.$name.'" value="'.S::h((string)$value).'" required></label>';
    }

    private static function choose(string $name,string $label,array $values,$selected=''): string
    {
        $html='<label>'.S::h($label).' <select class="form-select" name="'.$name.'">';
        foreach ($values as $key=>$text) $html.='<option value="'.S::h((string)$key).'"'.((string)$key===(string)$selected?' selected':'').'>'.S::h($text).'</option>';
        return $html.'</select></label>';
    }

    private static function flag(string $name,string $label,bool $checked=false): string
    {
        return '<label><input type="checkbox" name="'.$name.'" value="1"'.($checked?' checked':'').'> '.S::h($label).'</label>';
    }

    private static function finish(string $title,bool $delete=false): string
    {
        return '<button class="btn '.($delete?'btn-danger':'btn-primary').'">'.S::h($title).'</button></form>';
    }

    public static function review(array $cfg=[]): string
    {
        $labels=['rounds'=>Text::_('COM_MATEMATE_DAYS_ROUNDS'),'venue'=>Text::_('COM_MATEMATE_VENUE_TITLE')];
        foreach (explode(' ','REG START AUTO RATED UNRATED DRAFT PUBLISH CHANGE RETRY CLOCK') as $key) {
            $labels[$key]=Text::_('COM_MATEMATE_SETUP_'.$key);
        }
        if ($cfg) {
            $labels['discipline']=Text::_('COM_MATEMATE_EVENT_'.strtoupper($cfg['discipline']));
            $labels['place']=json_decode($cfg['venue_snapshot']??'',true)['name']??'–';
            $labels['rated']=($cfg['rating_mode']??'auto')!=='unrated';
        }
        return '<h3 class="h5">'.Text::_('COM_MATEMATE_SETUP_REVIEW').'</h3><div class="border rounded p-2 mb-3" aria-live="polite" data-review="'
            .S::h(json_encode($labels,JSON_THROW_ON_ERROR)).'"></div>';
    }

    public static function initialRanking(): string
    {
        $keys=[];
        $formats=[];
        foreach (array_keys(S::formats()) as $format) {
            $formats[$format]=Ranking::available((object)['format'=>$format]);
            $keys=array_merge($keys,$formats[$format]);
        }
        $formats['strict']=StrictRules::CRITERIA;
        $html='<fieldset data-order="'.S::h(json_encode($formats,JSON_THROW_ON_ERROR)).'"><legend class="h6">'.Text::_('COM_MATEMATE_RANK_ORDER').'</legend>'
            .'<label>'.Text::_('COM_MATEMATE_RANK_TEMPLATE').'<select class="form-select" name="ranking_template">'
            .'<option value="">'.Text::_('COM_MATEMATE_SETUP_DEFAULT').'</option>';
        if (Rights::allows(self::user(),'J06')) foreach (self::rows(true) as $row) {
            $cfg=self::definition($row);
            $html.='<option value="'.(int)$row->id.'" data-profile="'.S::h($cfg['profile']).'" data-formats="'.S::h(implode(' ',$cfg['formats'])).'">'.S::h($row->title).'</option>';
        }
        $html.='</select></label><label><input type="checkbox" data-custom-order> '.Text::_('COM_MATEMATE_SETUP_CUSTOM').'</label><fieldset hidden disabled>';
        foreach (array_unique($keys) as $key) {
            $title=Text::_('COM_MATEMATE_RANK_'.strtoupper($key));
            $html.='<div data-key="'.$key.'" class="border rounded p-2 mb-1"><label>'.$title.'<select class="form-select" name="ranking['.$key.']">';
            foreach (['active','info','off'] as $state) {
                if ($key==='direct' && $state==='info') continue;
                $html.='<option value="'.$state.'">'.Text::_('COM_MATEMATE_RANK_'.strtoupper($state)).'</option>';
            }
            $html.='</select></label>';
            foreach (['up'=>'↑','down'=>'↓'] as $dir=>$arrow) {
                $html.='<button class="btn btn-secondary btn-sm" aria-label="'.$title.' '.Text::_('COM_MATEMATE_RANK_'.strtoupper($dir)).'" type="button" data-order-move="'.$dir.'">'.$arrow.'</button>';
            }
            $html.='</div>';
        }
        return $html.'</fieldset></fieldset>';
    }

    public static function actions(?object $event,int $sid=0): string
    {
        $user=self::user();
        if (!Rights::allows($user,'C02')) return '';
        $l=self::label(...);
        $source=(int)($event->id??0);
        if ($source && !Rights::allows($user,'C04',['tournament'=>$source])) return '';
        $rows=$source?[$event]:self::rows(false);
        if (!$rows) return '';
        $html='<details class="mb-3"><summary>'.($source?$l('Duplizieren oder Vorlage speichern','Duplicate or save template'):$l('Aus Vorlage erstellen','Create from template')).'</summary>';
        $series='<label>'.$l('Serie','Series').'<select class="form-select" name="series"><option value="0">–</option>';
        if (Rights::allows($user,'G04')) foreach (SeriesService::all() as $s) if (!$s->archived) $series.='<option value="'.(int)$s->id.'"'.($sid===(int)$s->id?' selected':'').' data-title="'.S::h($s->title).'">'.S::h($s->title).'</option>';
        $optional='';
        if ($source) {
            if (Rights::allows($user,'C17')) $optional.=self::flag('prizes',$l('Preise übernehmen','Include prizes'));
            if (Rights::allows($user,'C13')) $optional.=self::flag('officials',$l('Offizielle übernehmen','Include officials'));
            if (Rights::allows($user,'C18')) $html.=self::start('save','templates',null,$source).self::field('title',$l('Vorlagenname','Template name'),$event->title)
                .self::field('pattern',$l('Namensmuster','Title pattern'),$event->title.' {Datum}').$optional.self::finish($l('Als Vorlage speichern','Save as template'));
            if (Rights::allows($user,'D02')) $optional.=self::flag('players',$l('Teilnehmer neu anmelden','Register participants again'));
        }
        $plan=Rights::allows($user,'C10') && Rights::allows($user,'C15');
        foreach ($rows as $row) {
            $def=$source?['settings'=>(array)$event,'pattern'=>$event->title.' {Datum}']:self::definition($row);
            $cfg=self::snapshot($def['settings'],false,false);
            $html.='<details><summary>'.S::h($row->title.' · '.(S::formats()[$cfg['format']]??'')).'</summary>'
                .str_replace(' data-mm-pattern',' data-mm-pattern data-discipline="'.S::h($cfg['discipline']).'"',self::start('create','tournaments',$source?null:$row,$source))
                .self::field('pattern',$l('Name mit Platzhaltern','Title with placeholders'),$def['pattern'])
                .'<div class="mm-fields">'.self::field('event_date',$l('Datum','Date'),date('Y-m-d'),'date')
                .self::field('event_time',Text::_('COM_MATEMATE_EVENT_TIME'),$cfg['event_time']??'00:00','time')
                 .($plan?self::field('registration_minutes',Text::_('COM_MATEMATE_EVENT_PERIOD'),$cfg['registration_minutes']??30,'number')
                 .'<label>'.Text::_('COM_MATEMATE_EVENT_CONTROL').'<input class="form-control" maxlength="160" name="time_control" value="'.S::h($cfg['time_control']??'').'"></label>':'<input type="hidden" name="registration_minutes" value="'.(int)($cfg['registration_minutes']??30).'"><input type="hidden" name="time_control" value="'.S::h($cfg['time_control']??'').'">')
                .'<input type="number" hidden disabled name="rounds" value="'.(int)($cfg['rounds']??5).'">'
                .self::field('number',$l('Nummer','Number'),1,'number').$series.'</select></label></div>'.$optional
                .'<output aria-live="polite"></output>'.($plan?PlayingDays::fields((object)$cfg):'').self::review($cfg).self::finish($l('Als Entwurf erstellen','Create draft')).'</details>';
        }
        return $html.'</details>';
    }

    public static function render(string $view,int $id): string
    {
        $ranking=$view==='presets';
        $user=self::user();
        $l=self::label(...);
        $can=static fn($j,$c)=>Rights::allows($user,$ranking?$j:$c);
        $rows=self::rows($ranking);
        $action=Factory::getApplication()->getInput()->getCmd('edit');
        $new=$ranking?$l('Neue Wertungsvorlage','New ranking template'):$l('Neue Turniervorlage','New tournament template');
        $base='index.php?option=com_matemate&amp;view='.$view;
        $html='<h2>'.Text::_($ranking?'COM_MATEMATE_PRESETS110':'COM_MATEMATE_TEMPLATES112').'</h2>';
        $formats=S::formats();
        if ($action) {
            $row=$rows[$id]??null;
            self::check($id===0 || $row!==null);
            $html.='<a href="'.$base.'">← '.$l('Zur Liste','Back to list').'</a>';
            if ($action==='delete') {
                self::check($row && $can('J09','C19'));
                return $html.self::start('delete',$view,$row).self::field('confirm_name',$l('Zum Löschen Namen eingeben','Type name to delete').' · '.$row->title)
                    .self::finish($l('Löschen','Delete'),true);
            }
            $copy=$action==='copy';
            self::check($row && !$copy?$can('J08','C18'):$can('J07','C18'));
            $def=$row?self::definition($row):[];
            $html.=self::start('save',$view,$copy?null:$row).self::field('title','Name',($row->title??'').($copy?$l(' Kopie',' Copy'):''));
            if ($ranking) {
                $html.='<label>'.$l('Beschreibung','Description').'<textarea class="form-control" name="description">'.S::h($def['description']??'').'</textarea></label>'
                    .self::choose('profile',$l('Regelmodus','Rules'),['club'=>$l('Verein','Club'),'berger-1'=>'Berger'],$def['profile']??'club')
                    .'<div class="mm-fields">';
                $all=[];
                foreach ($formats as $format=>$title) {
                    $keys=Ranking::available((object)['format'=>$format]);
                    if (!$keys) continue;
                    $all=array_merge($all,$keys);
                    $html.='<label><input type="checkbox" value="'.$format.'" name="formats[]"'.(in_array($format,$def['formats']??['single_swiss'],true)?' checked':'').'> '.S::h($title).'</label>';
                }
                $active=$def['active']??Ranking::STANDARD;
                $info=$def['info']??[];
                $html.='</div>'.self::flag('standard',$l('Standard für diese Formate','Default for these formats'),!$copy && !empty($def['default'])).'<ol>';
                foreach (array_unique([...$active,...$info,...$all]) as $key) {
                    $html.='<li>'.self::choose('order['.$key.']',Text::_('COM_MATEMATE_RANK_'.strtoupper($key)),['off'=>'–','active'=>$l('Wertung','Scoring'),'info'=>'Info'],in_array($key,$active,true)?'active':(in_array($key,$info,true)?'info':'off'))
                        .'<button type="button" class="btn btn-secondary" data-mm-move="up">↑ '.$l('Auf','Up').'</button><button type="button" class="btn btn-secondary" data-mm-move="down">↓ '.$l('Ab','Down').'</button></li>';
                }
                $html.='</ol>';
            } else {
                $cfg=$def['settings']??[];
                $html.=self::field('pattern',$l('Namensmuster','Name pattern'),$def['pattern']??'{Disziplin} {Datum}')
                    .'<p>{Monat} {Jahr} {Disziplin} {Datum} {Saison} {Serienname} {Nummer} {Verein}</p><div class="mm-fields">'
                    .self::choose('format',$l('Turnierart','Format'),$formats,$cfg['format']??'single_swiss')
                    .self::choose('discipline',$l('Einzeldisziplin','Individual discipline'),SingleEngine::DISCIPLINES,$cfg['discipline']??'classic')
                    .self::field('rounds',$l('Runden','Rounds'),$cfg['rounds']??5,'number')
                    .self::field('event_time',Text::_('COM_MATEMATE_EVENT_TIME'),$cfg['event_time']??'00:00','time')
                 .($plan?self::field('registration_minutes',Text::_('COM_MATEMATE_EVENT_PERIOD'),$cfg['registration_minutes']??30,'number')
                 .'<label>'.Text::_('COM_MATEMATE_EVENT_CONTROL').'<input class="form-control" maxlength="160" name="time_control" value="'.S::h($cfg['time_control']??'').'"></label>':'<input type="hidden" name="registration_minutes" value="'.(int)($cfg['registration_minutes']??30).'"><input type="hidden" name="time_control" value="'.S::h($cfg['time_control']??'').'">')
                .'<input type="number" hidden disabled name="rounds" value="'.(int)($cfg['rounds']??5).'">'
                    .self::field('registration_minutes',$l('Anmeldevorlauf (Min.)','Registration lead (min)'),$cfg['registration_minutes']??30,'number')
                    .self::field('time_control',$l('Bedenkzeit','Clock'),$cfg['time_control']??'10+3')
                    .self::choose('rating_mode',$l('Wertung','Rating'),['unrated'=>$l('Ungewertet','Unrated'),'auto'=>$l('Automatisch','Automatic')],($cfg['rating_mode']??'unrated')==='unrated'?'unrated':'auto');
                if (Rights::allows($user,'J06')) $html.=self::choose('ranking',Text::_('COM_MATEMATE_RANK_TEMPLATE'),[0=>'–']+array_column(self::rows(true),'title','id'),$def['ranking']??0);
                if (Rights::allows($user,'I01')) $html.=self::choose('venue',$l('Ort','Venue'),[0=>'–']+array_column(Venues::active(),'name','id'));
                if ($copy) $html.='<input type="hidden" name="copy" value="'.$id.'">';
                $html.='</div>';
            }
            return $html.self::finish($l('Speichern','Save'));
        }
        if ($can('J07','C18')) $html.='<a class="btn btn-primary mb-3" href="'.$base.'&amp;edit=new">'.$new.'</a>';
        if (!$rows) return $html.'<p>'.($ranking?$l('Noch keine Wertungsvorlagen vorhanden','No ranking templates yet'):$l('Noch keine Turniervorlagen vorhanden','No tournament templates yet')).'</p>';
        $html.='<div data-mm-list><label>'.$l('Suche','Search').' <input type="search" data-mm-search></label> <select aria-label="'.$l('Pro Seite','Per page').'" data-mm-size><option>10</option><option>25</option><option>50</option><option>100</option></select>'
            .'<table class="table"><thead><tr><th><button data-mm-sort="0">Name ↕</button></th><th><button data-mm-sort="1">'.$l('Turnierart','Format').' ↕</button></th><th>'.$l('Details','Details').'</th><th>'.$l('Aktionen','Actions').'</th></tr></thead><tbody>';
        foreach ($rows as $key=>$row) {
            $def=self::definition($row);
            $types=$def['formats']??[$def['settings']['format']];
            $detail=$ranking?count($def['active']).' · '.implode(' → ',array_map(static fn($k)=>Text::_('COM_MATEMATE_RANK_'.strtoupper($k)),$def['active'])):$def['pattern'];
            $html.='<tr><td>'.S::h($row->title).(!empty($def['default'])?' ★ Standard':'').'</td><td>'.S::h(implode(', ',array_intersect_key($formats,array_flip($types)))).'</td><td>'.S::h($detail).'</td><td>';
            foreach (['edit'=>[$can('J08','C18'),$l('Bearbeiten','Edit')],'copy'=>[$can('J07','C18'),$l('Duplizieren','Duplicate')],'delete'=>[$can('J09','C19'),$l('Löschen','Delete')]] as $op=>[$allowed,$label]) {
                if ($allowed) $html.='<a class="btn '.($op==='delete'?'btn-danger':'btn-secondary').'" href="'.$base.'&amp;id='.(int)$key.'&amp;edit='.$op.'">'.$label.'</a> ';
            }
            $html.='</td></tr>';
        }
        return $html.'</tbody></table><div data-mm-pages aria-live="polite"></div></div>';
    }
}
