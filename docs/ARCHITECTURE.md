# Architecture

## Request path

```text
public/index.php
  FrontController            PHP errors to exceptions; last-resort 500
    bootstrap/app.php        environment, then WebApplication::create()
      Settings               config/*.php (50) < environment (100) < safety and paths (1000)
      FrameworkPreset        one Core application/container plus the HTTP provider and kernel
        LoggingServiceProvider, MvcServiceProvider, bootstrap/providers.php
    FrameworkApplication    explicit boot, running HTTP kernel, request and shutdown lifecycle
      HttpKernel             ErrorHandling > SecurityHeaders > ErrorHandling > NotFoundView > Router > controller
```

The skeleton has no kernel, router, container or renderer of its own. `App\Bootstrap\WebApplication` decides how
the libraries are configured and delegates Core + HTTP composition and lifecycle to `FrameworkPreset` and
`FrameworkApplication`.

## Decisions

- **Two error handlers.** `HttpServiceProvider` always puts its own outermost, so its responses would leave without the
  security headers. The second one, inside `SecurityHeadersMiddleware`, answers application failures; the outer one only
  acts if the header middleware itself fails.
- **Requests rejected before PSR-7.** `HttpKernel::handleGlobalsAndEmit()` answers them outside the middleware.
  `WebApplication::handleGlobals()` builds the request itself so that this answer has the headers too.
- **Configuration in the container.** `FrameworkPreset` registers the same `ConfigRepository`, `Container`, Core
  `Application` and PSR container instance that belong to this application. The Skeleton creates one container per
  `WebApplication`; it does not preload a parallel configuration entry.
- **Environment.** Core reads the process but not `.env`. `EnvironmentLoader` adds a strict reader and passes on only the
  names declared in `bootstrap/environment.php`, because under CGI the process also has request data. Nothing is
  written to `$_ENV` or `putenv()`.
- **Debug.** A configuration source with the highest priority turns it off unless the environment is exactly `local`.
- **`composer.lock` is distributed**, resolved for PHP 8.1, so that installation is reproducible. A CI job also tests the
  newest versions allowed.

## Integration with gouveatech/framework

The dependency goes one way: the Skeleton uses the Framework, never the opposite. The required package constraint is
`gouveatech/framework ^0.1.0`; Core and HTTP remain direct requirements because application code imports their public
types. Logging, MVC and Security also remain direct requirements because the generated application configures them.

`FrameworkPreset::create()` receives the app's configuration, a newly created container, environment, providers, route
configuration callback, middleware, debug flag, reporter and PSR-17 factory. It creates the Core and HTTP composition,
registers the exact application objects in that container and returns `FrameworkApplication`. The Skeleton calls
`boot()` explicitly. `httpKernel()` is used only while the Core app is running, and `shutdown()` closes that same app.

The integration contract is pinned to the independently audited Framework P2 commit
`38cca45ccf216cbbd1ac3bf5e209ae51305fff93`. `tools/framework-check.php --framework=PATH --framework-sha=40-hex-commit`
requires a clean checkout from the canonical Framework repository. It creates a disposable project and adds a temporary
path repository with version `0.1.0` only to that copy, so the stable public requirement resolves against the exact
candidate SHA. It does not replace Skeleton classes or add a path repository to this repository's Composer metadata.

Framework 0.1.0 is installed and locked from Packagist at source and dist reference
`213df5ffc1c59cc8cd22a1539f2e3f8b3325800d`, the commit behind tag `v0.1.0`. The exact-P2 path-based check above
proves the audited composition contract; it remains separate from the public-package consumer. The committed Skeleton
candidate archive at `79c7a9a018d867884c57ab529afcffe8773cf7ba` passed the clean consumer locally with Framework from
Packagist. GitHub Actions run `52171661184` passed 16/16 jobs on that SHA, including PHP 8.1–8.5 on Ubuntu and Windows,
Apache, Nginx/PHP-FPM, and the exact P2 contract consumer. After fast-forward integration, run `52172853598` passed
16/16 jobs on `main` at `2e43692`.
