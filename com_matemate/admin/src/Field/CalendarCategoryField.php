<?php
namespace MateMate\Component\MateMate\Administrator\Field;
\defined('_JEXEC') or die;

use Joomla\CMS\Form\Field\ListField;
use Joomla\CMS\HTML\HTMLHelper;
use MateMate\Component\MateMate\Administrator\Shared\ClubCalendar;

final class CalendarCategoryField extends ListField
{
    protected $type='CalendarCategory';

    public function setup(\SimpleXMLElement $element, $value, $group = null)
    {
        if (!parent::setup($element,$value,$group)) return false;
        if ((int)$element['legacy'] && !array_filter((array)$value)) $this->hidden=true;
        return true;
    }

    protected function getInput()
    {
        return $this->hidden?'':parent::getInput();
    }

    protected function getOptions()
    {
        $items=[];
        if ($this->fieldname==='mm_season') $items[]=HTMLHelper::_('select.option','',\Joomla\CMS\Language\Text::_('COM_MATEMATE_PUBLIC_TEAM_CURRENT'));
        if ($this->fieldname==='mm_team') $items[]=HTMLHelper::_('select.option','',\Joomla\CMS\Language\Text::_('JSELECT'));
        $values=ClubCalendar::filterOptions((bool)(int)$this->element['sections'],(string)$this->element['dimension']);
        // Never silently drop a saved filter when a category is disabled or no longer accessible.
        foreach (array_filter((array)$this->value) as $value) $values[$value]??='#'.$value;
        if ((int)$this->element['legacy']) $values=array_intersect_key($values,array_flip((array)$this->value));
        foreach ($values as $key=>$name)
            $items[]=HTMLHelper::_('select.option',$key,$name);
        return $items;
    }
}
