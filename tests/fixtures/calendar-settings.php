<?php
use MateMate\Component\MateMate\Administrator\Shared\{MateMateService as S,SeriesService,TournamentCalendar,TemplateDesk};
use Joomla\CMS\TestInput;
require_once __DIR__.'/../../com_matemate/admin/src/Shared/TemplateDesk.php';

check('Tournament, series and copied draft calendar settings',static function () {
    S::db()->setQuery("INSERT INTO #__matemate_categories VALUES (7,'A & B','audience','{}'),(8,'Hidden','kind','{\"disabled\":1}')")->execute();
    $form=TournamentCalendar::fields(null);
    if (!str_contains($form,'name="show_calendar"><option value="1" selected') || !str_contains($form,'A &amp; B') || str_contains($form,'Hidden')) return false;
    foreach ([['show_calendar'=>2],['calendar_color'=>'red'],['calendar_categories'=>[8]],['calendar_categories'=>['7x']]] as $bad) {
        try { TournamentCalendar::input(new TestInput($bad)); return false; } catch (DomainException) {}
    }
    $fields=TournamentCalendar::input(new TestInput(['show_calendar'=>'0','calendar_color'=>'#Aa22FF','calendar_categories'=>['7','7']]));
    $json='{"color":"#aa22ff","categories":[7]}';
    $sid=SeriesService::save(0,'Calendar defaults',3,0,1,'10',true,null,null,$fields['calendar_config']);
    if (SeriesService::find($sid)->calendar_config!==$json) return false;
    $id=S::createTournament($fields+['title'=>'Calendar settings','format'=>'single_swiss','published'=>1,'event_time'=>'18:00'],1);
    $event=S::tournament($id);
    if (!$event->published || $event->show_calendar || $event->calendar_config!==$json) return false;
    $copy=S::newFromTemplate(TemplateDesk::snapshot((array)$event,false,false),'Copy','2027-01-03',1,hash('sha256','calendar-test'),[],0);
    $draft=S::tournament($copy);
    if ($draft->published || $draft->show_calendar || $draft->calendar_config!==$json) return false;
    $reset=TournamentCalendar::input(new TestInput(['show_calendar'=>'1','calendar_color'=>'']));
    S::setEventDetails($id,'2027-01-04','18:00','',calendar:$reset);
    $event=S::tournament($id);
    return $event->published && $event->show_calendar && json_decode($event->calendar_config,true)===['color'=>'','categories'=>[]];
});
