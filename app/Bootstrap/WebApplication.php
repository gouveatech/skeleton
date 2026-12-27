<?php

declare(strict_types=1);

namespace App\Bootstrap;

use App\Http\Middleware\SecurityHeadersMiddleware;
use Closure;
use GouveaTech\Core\Application\Application;
use GouveaTech\Core\Config\ConfigRepository;
use GouveaTech\Core\Container\Container;
use GouveaTech\Core\Environment\Environment;
use GouveaTech\Core\Provider\ServiceProvider;
use GouveaTech\Http\Emitter\SapiResponseEmitter;
use GouveaTech\Http\Exception\HttpException;
use GouveaTech\Http\Factory\ResponseFactory;
use GouveaTech\Http\Factory\SapiRequestFactory;
use GouveaTech\Http\Middleware\ErrorHandlingMiddleware;
use GouveaTech\Http\Provider\HttpServiceProvider;
use GouveaTech\Http\Routing\Router;
use GouveaTech\Logging\Core\LoggingServiceProvider;
use GouveaTech\Logging\LogManager;
use GouveaTech\Mvc\Provider\MvcServiceProvider;
use GouveaTech\Mvc\View\MvcConfiguration;
use GouveaTech\Security\Http\SecurityHeaders;
use Nyholm\Psr7\Factory\Psr17Factory;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Throwable;

/**
 * Composes the published GouveaTech libraries into one web application.
 *
 * This is the only class that knows how the libraries fit together: the single place to change when
 * gouveatech/framework offers that composition. It has no kernel of its own; Core and HTTP provide them.
 */
final class WebApplication implements RequestHandlerInterface
{
    private function __construct(
        private readonly Application $application,
        private readonly HttpServiceProvider $http,
        private readonly ErrorHandlingMiddleware $errors,
        private readonly SecurityHeadersMiddleware $headers,
    ) {
    }

    public static function create(string $root, Environment $environment): self
    {
        $configuration = Settings::load($root, $environment);
        Settings::requireString($configuration, 'app.name');
        $debug = $configuration->boolean('app.debug') === true;
        $logs = LogFactory::create($configuration);
        $reporter = self::reporter($logs);

        $factory = new Psr17Factory();
        $headers = new SecurityHeadersMiddleware(self::securityHeaders($configuration));
        // The HTTP provider keeps its own error handler outermost. This one runs inside the header middleware,
        // so error responses carry the security headers too.
        $errors = new ErrorHandlingMiddleware(new ResponseFactory($factory, $factory), $debug, $reporter);
        $http = new HttpServiceProvider(
            configureRoutes: self::routes($root),
            middleware: [$headers, $errors],
            debug: $debug,
            reporter: $reporter,
            psr17Factory: $factory,
        );

        $application = new Application($configuration, environment: $environment);
        // Core does not register the configuration; without this, autowiring would inject an empty one.
        $application->container()->instance(ConfigRepository::class, $configuration);
        $application->registerProvider(new LoggingServiceProvider($logs));
        $application->registerProvider($http);
        $application->registerProvider(new MvcServiceProvider(new MvcConfiguration(
            [$root . '/resources/views'],
            defaultLayout: 'layouts.app',
            notFoundView: 'errors.404',
        )));
        foreach (self::providers($root) as $provider) {
            $application->registerProvider($provider);
        }
        $application->boot();

        return new self($application, $http, $errors, $headers);
    }

    public function handle(ServerRequestInterface $request): ResponseInterface
    {
        return $this->http->kernel()->handle($request);
    }

    /** Answers the current web server request. */
    public function handleGlobals(): void
    {
        $requests = $this->container()->get(SapiRequestFactory::class);
        $emitter = $this->container()->get(SapiResponseEmitter::class);
        if (!$requests instanceof SapiRequestFactory || !$emitter instanceof SapiResponseEmitter) {
            throw new BootstrapException('The HTTP services are not registered.');
        }

        try {
            $request = $requests->fromGlobals();
        } catch (Throwable $failure) {
            // A request too malformed to become a PSR-7 message never reaches the middleware.
            $method = $_SERVER['REQUEST_METHOD'] ?? null;
            $emitter->emit(
                $this->headers->apply($this->errors->responseFor($failure)),
                is_string($method) ? $method : 'GET',
            );

            return;
        }
        $this->http->kernel()->handleAndEmit($request, $emitter);
    }

    public function configuration(): ConfigRepository
    {
        return $this->application->configuration();
    }

    public function container(): Container
    {
        return $this->application->container();
    }

    public function shutdown(): void
    {
        $this->application->shutdown();
    }

    /** @return Closure(Throwable): void */
    private static function reporter(LogManager $logs): Closure
    {
        return static function (Throwable $failure) use ($logs): void {
            if ($failure instanceof HttpException && $failure->statusCode < 500) {
                $logs->info('Request rejected.', ['status' => $failure->statusCode]);

                return;
            }
            $logs->error('Unhandled exception.', ['exception' => $failure]);
        };
    }

    private static function securityHeaders(ConfigRepository $configuration): SecurityHeaders
    {
        $headers = SecurityHeaders::strictSameOrigin()->withContentSecurityPolicy(
            Settings::requireString($configuration, 'security.content_security_policy'),
        );
        $maxAge = Settings::requireInteger($configuration, 'security.hsts_max_age', 0, 63072000);

        return $maxAge === 0 ? $headers : $headers->withStrictTransportSecurity($maxAge);
    }

    /** @return Closure(Router): void */
    private static function routes(string $root): Closure
    {
        $routes = require $root . '/routes/web.php';
        if (!$routes instanceof Closure) {
            throw new BootstrapException('routes/web.php must return a closure that receives the router.');
        }

        return static function (Router $router) use ($routes): void {
            $routes($router);
        };
    }

    /** @return list<ServiceProvider> */
    private static function providers(string $root): array
    {
        $declared = require $root . '/bootstrap/providers.php';
        if (!is_array($declared)) {
            throw new BootstrapException('bootstrap/providers.php must return a list of service providers.');
        }
        $providers = [];
        foreach ($declared as $provider) {
            if (!$provider instanceof ServiceProvider) {
                throw new BootstrapException('bootstrap/providers.php must contain only service providers.');
            }
            $providers[] = $provider;
        }

        return $providers;
    }
}
