# gouveatech/skeleton v0.1.0

First release of the starting point for PHP applications built with the GouveaTech PHP libraries.

```bash
composer create-project gouveatech/skeleton my-app 0.1.0
```

- PHP 8.1 to 8.5, on Linux and Windows.
- Built on `gouveatech/framework` 0.1.0, with Core, HTTP, MVC, Security and Logging.
- Public front controller, configuration with a strict `.env`, routes, views, logging, security headers and tests.
- `GET /` and `GET /health`; production mode and no debug unless configured otherwise.
- `composer.lock` distributed, so that an installation is reproducible.

Limitations: the application must be at the root of its host; there are no forms, sessions or login.

License: MIT.
