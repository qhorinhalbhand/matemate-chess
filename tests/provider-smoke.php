<?php
/**
 * Smoke-test the actual Joomla DI provider contract without booting Joomla.
 * It records the namespace passed to both Joomla service-provider factories.
 */
namespace Joomla\DI {
    interface ServiceProviderInterface { public function register(Container $container): void; }
    class Container {
        public array $providers = [];
        public array $services = [];
        public function registerServiceProvider($provider): void { $this->providers[] = $provider; }
        public function set(string $key, $service): void { $this->services[$key] = $service; }
        public function get(string $key) { return isset($this->services[$key]) ? ($this->services[$key])($this) : new \stdClass(); }
    }
}
namespace Joomla\CMS\Application { interface CMSApplicationInterface {} }
namespace Joomla\CMS\Menu { class AbstractMenu {} }
namespace Joomla\CMS\Component\Router {
    interface RouterInterface {public function preprocess($query);public function build(&$query);public function parse(&$segments);}
    interface RouterServiceInterface {public function createRouter(\Joomla\CMS\Application\CMSApplicationInterface $application, \Joomla\CMS\Menu\AbstractMenu $menu): RouterInterface;}
}
namespace Joomla\CMS\Dispatcher { interface ComponentDispatcherFactoryInterface {} }
namespace Joomla\CMS\Extension {
    interface ComponentInterface {}
    class MVCComponent implements ComponentInterface {
        public function __construct($dispatcherFactory) {}
        public function setMVCFactory($factory): void {}
    }
}
namespace Joomla\CMS\Extension\Service\Provider {
    class MVCFactory { public string $namespace; public function __construct(string $namespace) { $this->namespace = $namespace; } }
    class ComponentDispatcherFactory { public string $namespace; public function __construct(string $namespace) { $this->namespace = $namespace; } }
}
namespace Joomla\CMS\MVC\Factory { interface MVCFactoryInterface {} }
namespace Joomla\Database { interface DatabaseInterface {} }
namespace {
    define('_JEXEC', true);
    $provider = require __DIR__ . '/../com_matemate/admin/services/provider.php';
    $container = new \Joomla\DI\Container();
    $provider->register($container);
    $actual = array_map(static fn($factory) => $factory->namespace, $container->providers);
    $expected = ['\\MateMate\\Component\\MateMate', '\\MateMate\\Component\\MateMate'];
    if ($actual !== $expected) {
        fwrite(STDERR, 'Expected both Joomla factories to receive the base component namespace; got: ' . json_encode($actual) . PHP_EOL);
        exit(1);
    }
    echo "PASS: Joomla component factories receive the base component namespace.\n";
    require __DIR__.'/../com_matemate/admin/src/Extension/MateMateComponent.php';
    require __DIR__.'/../com_matemate/site/src/Service/Router.php';
    $component=$container->get(\Joomla\CMS\Extension\ComponentInterface::class);
    if (!$component instanceof \Joomla\CMS\Component\Router\RouterServiceInterface || !($component->createRouter(new class implements \Joomla\CMS\Application\CMSApplicationInterface {},new \Joomla\CMS\Menu\AbstractMenu()) instanceof \MateMate\Component\MateMate\Site\Service\Router)) {
        echo "FAIL: Joomla component does not supply the site router.\n";exit(1);
    }
    echo "PASS: Joomla component supplies the registered site router.\n";
}
