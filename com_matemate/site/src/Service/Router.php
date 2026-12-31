<?php
namespace MateMate\Component\MateMate\Site\Service;

\defined('_JEXEC') or die;

use Joomla\CMS\Component\Router\RouterInterface;
use Joomla\CMS\Menu\AbstractMenu;

/** Select a matching native Joomla menu item; preserve detail identities in SEF routes. */
final class Router implements RouterInterface
{
    private const LISTS = ['clubteams','tournaments', 'archive', 'serieslist', 'seriesarchive', 'runningseries', 'players', 'ranking', 'manage', 'squads', 'calendar'];
    private const DETAILS = ['clubteam','tournament', 'player', 'manage', 'series'];

    public function __construct(private AbstractMenu $menu) {}

    private function matches(object $item, string $view, int $id): bool
    {
        return $item->type === 'component' && $item->component === 'com_matemate'
            && ($item->query['view'] ?? 'tournaments') === $view
            && (int) ($item->query['id'] ?? 0) === $id;
    }

    public function preprocess($query)
    {
        $view = (string) ($query['view'] ?? 'tournaments');
        $id = (int) ($query['id'] ?? 0);
        if ($view==='calendar' && isset($query['Itemid'])) {
            $menu=$this->menu->getItem((int)$query['Itemid']);
            if ($menu && $this->matches($menu,'calendar',0)) return $query;
        }
        $fallback = null;
        // SiteMenu filters the results by language and access level.
        $items = $this->menu->getItems('component', 'com_matemate');
        if (!isset($query['view']) && !isset($query['id']) && isset($query['Itemid'])) {
            foreach ($items as $item) if ((int) $query['Itemid'] === (int) $item->id && $item->type === 'component') return $query;
        }
        $preferred=(int)($query['Itemid']??(method_exists($this->menu,'getActive')?$this->menu->getActive()?->id:0));
        if ($preferred && $view!=='calendar') {
            foreach ($items as $item) {
                if ((int)$item->id===$preferred && $this->matches($item,$view,$id)) {
                    $query['Itemid']=$preferred;
                    return $query;
                }
            }
        }
        foreach ($items as $item) {
            // Only an explicitly selected calendar menu may impose its filters.
            if ($view !== 'calendar' && $this->matches($item, $view, $id)) {
                $query['Itemid'] = (int) $item->id;
                return $query;
            }
            if ($this->matches($item, 'tournaments', 0)) $fallback ??= (int) $item->id;
        }
        if ($fallback !== null) $query['Itemid'] = $fallback;
        else unset($query['Itemid']);
        return $query;
    }

    public function build(&$query)
    {
        $view = (string) ($query['view'] ?? 'tournaments');
        $id = (int) ($query['id'] ?? 0);
        $item = isset($query['Itemid']) ? $this->menu->getItem((int) $query['Itemid']) : null;
        if ($item && $this->matches($item, $view, $id)) {
            unset($query['view'], $query['id']);
            return [];
        }
        if (in_array($view, self::DETAILS, true) && $id > 0) {
            unset($query['view'], $query['id']);
            return [$view, (string) $id];
        }
        if (in_array($view, self::LISTS, true)) {
            unset($query['view'], $query['id']);
            return [$view];
        }
        return [];
    }

    public function parse(&$segments)
    {
        $view = (string) ($segments[0] ?? '');
        if (in_array($view, self::LISTS, true) && count($segments) === 1) {
            $segments = [];
            return ['view' => $view];
        }
        if (in_array($view, self::DETAILS, true) && count($segments) === 2
            && ctype_digit((string) $segments[1]) && (int) $segments[1] > 0) {
            $id = (int) $segments[1];
            $segments = [];
            return ['view' => $view, 'id' => $id];
        }
        return [];
    }
}
