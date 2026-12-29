<?php
namespace MateMate\Component\MateMate\Administrator\Shared;

\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Language\Text;

require_once __DIR__.'/CalendarPalette.php';

/** Only explicit choices are stored. Series defaults are resolved at display time. */
final class TournamentCalendar
{
    private static function categories(): array
    {
        require_once __DIR__.'/ClubCalendar.php';
        return ClubCalendar::categoryLabels();
    }

    public static function input(object $post): array
    {
        $fields=[];
        $show=$post->get('show_calendar',null,'raw');
        $color=$post->get('calendar_color',null,'raw');
        $ids=$post->get('calendar_categories',null,'raw');
        $invalid=static fn()=>throw new \DomainException(Text::_('COM_MATEMATE_CC_INVALID'));
        if ($show!==null) {
            if (!in_array($show,[0,1,'0','1'],true)) $invalid();
            $fields['show_calendar']=(int)$show;
        }
        if ($color===null && $ids===null) return $fields;
        $color??='';
        if (!is_string($color) || ($color!=='' && !preg_match('/^#[0-9a-f]{6}$/iD',$color)) || !is_array($ids??[])) $invalid();
        $allowed=$ids?self::categories():[];
        $selected=[];
        foreach ($ids??[] as $id) {
            if ((!is_string($id) && !is_int($id)) || !isset($allowed[$id])) $invalid();
            $selected[$id]=(int)$id;
        }
        $fields['calendar_config']=json_encode(['color'=>strtolower($color),'categories'=>array_values($selected)],JSON_THROW_ON_ERROR);
        return $fields;
    }

    public static function fields(?object $row,bool $series=false): string
    {
        $app=Factory::getApplication();
        CalendarPalette::assets($app->getDocument()->getWebAssetManager());
        $de=str_starts_with($app->getLanguage()->getTag(),'de');
        $config=json_decode($row->calendar_config??'{}',true)?:[];
        $show=(bool)($row->show_calendar??1);
        $html='<div class="mb-3">';
        if (!$series) {
            $html.='<label class="d-block">'.Text::_('COM_MATEMATE_SHOW_CALENDAR')
                .'<select class="form-select" name="show_calendar"><option value="1"'.($show?' selected':'').'>'.Text::_('JYES').'</option>'
                .'<option value="0"'.($show?'':' selected').'>'.Text::_('JNO').'</option></select></label>';
        }
        $html.='<details class="mt-2"><summary>'.Text::_('COM_MATEMATE_CALENDAR_STYLE').'</summary>'
            .'<p class="form-text">'.Text::_($series?'COM_MATEMATE_CALENDAR_DEFAULTS':'COM_MATEMATE_CALENDAR_INHERIT').'</p>'
            .CalendarPalette::render('calendar_color',Text::_('COM_MATEMATE_CC_EVENT_COLOR'),$config['color']??'',$de)
            .'<fieldset><legend class="h6">'.Text::_('COM_MATEMATE_CC_CATEGORIES').'</legend><div class="mm-fields">';
        foreach (self::categories() as $id=>$label) {
            $html.='<label><input type="checkbox" name="calendar_categories[]" value="'.(int)$id.'"'
                .(in_array($id,$config['categories']??[],true)?' checked':'').'> '.MateMateService::h($label).'</label>';
        }
        return $html.'</div></fieldset></details></div>';
    }
}
