<?php
namespace MateMate\Component\MateMate\Administrator\Field;
\defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Form\Field\CheckboxesField;
use Joomla\CMS\Language\Text;

final class NavigationField extends CheckboxesField
{
    protected $type='Navigation';

    protected function getInput()
    {
        Factory::getApplication()->getDocument()->getWebAssetManager()->registerAndUseScript(
            'com_matemate.navigation','com_matemate/navigation.js',['version'=>'auto'],['defer'=>true]);
        return '<div data-mm-navigation><button type="button" class="btn btn-secondary" data-select="1">'
            .Text::_('COM_MATEMATE_N_ALL').'</button> <button type="button" class="btn btn-secondary" data-select="0">'
            .Text::_('COM_MATEMATE_N_NONE').'</button><input type="hidden" name="'
            .htmlspecialchars($this->name,ENT_QUOTES,'UTF-8').'" value="">'.parent::getInput().'</div>';
    }
}
