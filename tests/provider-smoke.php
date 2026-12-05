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
    }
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
    $provider = require __DIR__ . '/../com_tandem/admin/services/provider.php';
    $container = new \Joomla\DI\Container();
    $provider->register($container);
    $actual = array_map(static fn($factory) => $factory->namespace, $container->providers);
    $expected = ['\\Tandem\\Component\\Tandem', '\\Tandem\\Component\\Tandem'];
    if ($actual !== $expected) {
        fwrite(STDERR, 'Expected both Joomla factories to receive the base component namespace; got: ' . json_encode($actual) . PHP_EOL);
        exit(1);
    }
    echo "PASS: Joomla component factories receive the base component namespace.\n";
}
