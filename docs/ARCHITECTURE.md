# Architecture

## Request path

```text
public/index.php
  FrontController            PHP errors to exceptions; last-resort 500
    bootstrap/app.php        environment, then WebApplication::create()
      Settings               config/*.php (50) < environment (100) < safety and paths (1000)
      Core Application       container, providers, lifecycle
        LoggingServiceProvider, HttpServiceProvider, MvcServiceProvider, bootstrap/providers.php
    HttpKernel               ErrorHandling > SecurityHeaders > ErrorHandling > NotFoundView > Router > controller
```

The skeleton has no kernel, router, container or renderer of its own. `App\Bootstrap\WebApplication` decides how
the libraries are configured, and `App\Bootstrap\Composition` joins Core and HTTP.

## Decisions

- **Two error handlers.** `HttpServiceProvider` always puts its own outermost, so its responses would leave without the
  security headers. The second one, inside `SecurityHeadersMiddleware`, answers application failures; the outer one only
  acts if the header middleware itself fails.
- **Requests rejected before PSR-7.** `HttpKernel::handleGlobalsAndEmit()` answers them outside the middleware.
  `WebApplication::handleGlobals()` builds the request itself so that this answer has the headers too.
- **Configuration in the container.** Core does not register `ConfigRepository`, and autowiring would silently create
  an empty one. `WebApplication` registers the real instance.
- **Environment.** Core reads the process but not `.env`. `EnvironmentLoader` adds a strict reader and passes on only the
  names declared in `bootstrap/environment.php`, because under CGI the process also has request data. Nothing is
  written to `$_ENV` or `putenv()`.
- **Debug.** A configuration source with the highest priority turns it off unless the environment is exactly `local`.
- **`composer.lock` is distributed**, resolved for PHP 8.1, so that installation is reproducible. A CI job also tests the
  newest versions allowed.

## Integration with gouveatech/framework

The dependency goes one way: the skeleton uses the framework, never the opposite.

`gouveatech/framework` provides `FrameworkPreset`, which joins Core and HTTP and accepts the configuration, container,
providers, routes and middleware of the application. Logging, MVC and Security stay direct dependencies of the skeleton,
because the framework leaves them optional.

It is still a P1 candidate without a version to install, so the skeleton does the same small job in
`App\Bootstrap\Composition`, whose methods match `FrameworkApplication`. `tools/framework-check.php --framework=PATH` copies
and requires `--framework-sha=40-hex-commit`. It replaces that class with one that calls `FrameworkPreset`, then runs
lint, tests and PHPStan on a clean
canonical checkout pinned to the requested SHA. CI checks the public Framework P1 commit
`4ca8657f6bb9ecad5a6985f5b1bbc3b25969f973`.

When the framework has a release: add it to `composer.json`, call `FrameworkPreset::create()` from
`WebApplication::create()` and delete `Composition` and `tools/framework/`.
