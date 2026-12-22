<?php
namespace MateMate\Module\MateMateCalendar\Site\Dispatcher;
\defined('_JEXEC') or die;

use Joomla\CMS\Dispatcher\AbstractModuleDispatcher;
use Joomla\CMS\Component\ComponentHelper;
use MateMate\Component\MateMate\Administrator\Shared\ClubCalendar;

final class Dispatcher extends AbstractModuleDispatcher
{
    protected function getLayoutData()
    {
        if (!ComponentHelper::isEnabled('com_matemate') || !class_exists(ClubCalendar::class)) return false;
        $data=parent::getLayoutData();
        $app=$this->app;
        $app->getLanguage()->load('com_matemate',JPATH_SITE);
        $app->getDispatcher()->addListener('onPageCacheIsExcluded',static fn($event)=>$event->addResult(true));
        $app->setHeader('Cache-Control','private, no-store',true);
        $data['calendar']=ClubCalendar::site($data['params']);
        return $data;
    }
}
