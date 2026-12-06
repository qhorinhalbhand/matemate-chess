<?php
namespace Tandem\Component\Tandem\Administrator\Extension;

\defined('_JEXEC') or die;

use Joomla\CMS\Application\CMSApplicationInterface;
use Joomla\CMS\Component\Router\RouterInterface;
use Joomla\CMS\Component\Router\RouterServiceInterface;
use Joomla\CMS\Extension\MVCComponent;
use Joomla\CMS\Menu\AbstractMenu;
use Tandem\Component\Tandem\Site\Service\Router;

final class TandemComponent extends MVCComponent implements RouterServiceInterface
{
    public function createRouter(CMSApplicationInterface $application, AbstractMenu $menu): RouterInterface
    {
        return new Router($menu);
    }
}
