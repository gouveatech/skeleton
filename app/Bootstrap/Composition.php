<?php

declare(strict_types=1);

namespace App\Bootstrap;

use Closure;
use GouveaTech\Core\Application\Application;
use GouveaTech\Core\Config\ConfigRepository;
use GouveaTech\Core\Container\Container;
use GouveaTech\Core\Environment\Environment;
use GouveaTech\Core\Provider\ServiceProvider;
use GouveaTech\Http\Kernel\HttpKernel;
use GouveaTech\Http\Provider\HttpServiceProvider;
use GouveaTech\Http\Routing\Router;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Server\MiddlewareInterface;
use Throwable;

/**
 * Joins the Core application and the HTTP provider.
 *
 * This is the integration point with gouveatech/framework: once that package has a release, its preset does this
 * work and this class goes away. Until then, keep it this small.
 */
final class Composition
{
    private function __construct(private readonly Application $core, private readonly HttpServiceProvider $http)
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
        $core = new Application($configuration, $container, $environment);
        $http = new HttpServiceProvider($routes, $middleware, $debug, $reporter, $factory);
        $core->registerProvider($http);
        foreach ($providers as $provider) {
            $core->registerProvider($provider);
        }

        return new self($core, $http);
    }

    public function core(): Application
    {
        return $this->core;
    }

    public function boot(): void
    {
        $this->core->boot();
    }

    public function httpKernel(): HttpKernel
    {
        return $this->http->kernel();
    }

    public function shutdown(): void
    {
        $this->core->shutdown();
    }
}
