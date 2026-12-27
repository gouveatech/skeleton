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

The skeleton has no kernel, router, container or renderer of its own. `App\Bootstrap\WebApplication` composes the
libraries and is the only class that knows how they fit together.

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

Today `gouveatech/framework` has no `composer.json` and no code, so nothing here refers to it or assumes its API. When it
has a real contract:

1. `php tools/framework-check.php --framework=PATH` installs a disposable copy of the skeleton in which
   `gouveatech/framework` replaces the five direct GouveaTech libraries, and runs lint, tests and PHPStan. The checkout is only read.
   This proves that the framework brings compatible libraries.
2. If the framework offers its own composition, `WebApplication::create()` is what changes. `handle()`,
   `handleGlobals()`, `configuration()`, `container()` and `shutdown()` are what the rest of the project uses.
