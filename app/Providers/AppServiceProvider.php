<?php

declare(strict_types=1);

namespace App\Providers;

use App\Http\Controllers\HealthController;
use App\Http\Controllers\HomeController;
use App\Services\HealthCheck;
use GouveaTech\Core\Application\Application;
use GouveaTech\Core\Config\ConfigRepository;
use GouveaTech\Core\Container\Container;
use GouveaTech\Core\Container\Lifetime;
use GouveaTech\Core\Provider\ServiceProvider;

/** Registers the controllers and services of this application. */
final class AppServiceProvider implements ServiceProvider
{
    public function id(): string
    {
        return 'app';
    }

    /** @return list<string> */
    public function dependencies(): array
    {
        return ['gouveatech.http', 'gouveatech.mvc'];
    }

    public function register(Container $container, ConfigRepository $configuration): void
    {
        $container->bind(HomeController::class);
        $container->bind(HealthController::class);

        $checks = [];
        if ($configuration->string('logging.channel') === 'file') {
            $logs = $configuration->string('paths.storage') . '/logs';
            $checks[] = static fn (): bool => is_writable($logs);
        }
        $container->factory(HealthCheck::class, static fn (): HealthCheck => new HealthCheck($checks), Lifetime::SINGLETON);
    }

    public function boot(Application $application): void
    {
    }

    public function shutdown(Application $application): void
    {
    }
}
