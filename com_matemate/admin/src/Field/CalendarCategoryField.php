<?php
namespace MateMate\Component\MateMate\Administrator\Field;
\defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use MateMate\Component\MateMate\Administrator\Shared\ClubCalendar;

final class CalendarCategoryField extends ListField
{
    protected $type='CalendarCategory';

    protected function getOptions()
    {
        $items=[];
        foreach (ClubCalendar::filterOptions((bool)(int)$this->element['sections'],(string)$this->element['dimension']) as $key=>$name)
            $items[]=HTMLHelper::_('select.option',$key,$name);
        return $items;
    }
}
