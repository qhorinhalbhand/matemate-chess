<?php
namespace MateMate\Component\MateMate\Administrator\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Component\Router\RouterInterface;
use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Menu\AbstractMenu;
use MateMate\Component\MateMate\Site\Service\Router;

final class MateMateComponent extends MVCComponent implements RouterServiceInterface
{
    public function createRouter(CMSApplicationInterface $application, AbstractMenu $menu): RouterInterface
    {
        return new Router($menu);
    }
}
