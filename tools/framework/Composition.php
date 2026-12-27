<?php

declare(strict_types=1);

namespace App\Bootstrap;

use Closure;
use GouveaTech\Core\Application\Application;
use GouveaTech\Core\Config\ConfigRepository;
use GouveaTech\Core\Container\Container;
use GouveaTech\Core\Environment\Environment;
use GouveaTech\Core\Provider\ServiceProvider;
use GouveaTech\Framework\FrameworkApplication;
use GouveaTech\Framework\FrameworkPreset;
use GouveaTech\Http\Kernel\HttpKernel;
use GouveaTech\Http\Routing\Router;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Server\MiddlewareInterface;
use Throwable;

/** Replaces app/Bootstrap/Composition.php in the disposable copy made by tools/framework-check.php. */
final class Composition
{
    private function __construct(private readonly FrameworkApplication $framework)
    {
    }

    /**
     * @param list<ServiceProvider> $providers
     * @param Closure(Router): void $routes
     * @param list<MiddlewareInterface> $middleware
     * @param Closure(Throwable): void $reporter
     */
    public static function create(
        ConfigRepository $configuration,
        Container $container,
        Environment $environment,
        array $providers,
        Closure $routes,
        array $middleware,
        bool $debug,
        Closure $reporter,
        Psr17Factory $factory,
    ): self {
        return new self(FrameworkPreset::create(
            configuration: $configuration,
            container: $container,
            environment: $environment,
            providers: $providers,
            configureRoutes: $routes,
            httpMiddleware: $middleware,
            debug: $debug,
            reporter: $reporter,
            psr17Factory: $factory,
        ));
    }

    public function core(): Application
    {
        return $this->framework->core();
    }

    public function boot(): void
    {
        $this->framework->boot();
    }

    public function httpKernel(): HttpKernel
    {
        return $this->framework->httpKernel();
    }

    public function shutdown(): void
    {
        $this->framework->shutdown();
    }
}
