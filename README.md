# GouveaTech Skeleton

Starting point for PHP applications built with the GouveaTech PHP libraries: a public front controller,
configuration, routes, views, logging, security headers and tests, already working together.

> **Status: integration P1 candidate.** Skeleton P2 is approved; this branch adopts the audited Framework P2 contract
> and requires the public `gouveatech/framework:^0.1.0` package. Framework 0.1.0 resolves from Packagist. The clean
> consumer passed locally and candidate CI passed 16/16 jobs. The independent P2 audit and Skeleton release remain pending.

## Requirements

- PHP 8.1 to 8.5
- Composer 2
- Windows or Linux

No database, Node.js, other PHP framework or paid service is needed.

## Installation

While Skeleton is not on Packagist, Composer has to be told where the repository is. This candidate also needs the
Framework 0.1.0 package from Packagist before `composer install` can resolve its stable dependency:

```bash
composer create-project gouveatech/skeleton my-app dev-main \
    --repository='{"type":"vcs","url":"https://github.com/gouveatech/skeleton"}'
```

In PowerShell or cmd, where quoting JSON is awkward, clone instead:

```bash
git clone https://github.com/gouveatech/skeleton my-app
cd my-app
composer install
composer run-script post-create-project-cmd
```

Either way, `.env` is created from `.env.example` and the versions in `composer.lock` are installed. The clone also
brings files that only matter to this repository (`.github/`, `docs/`, `tools/`); delete them, with `.git/`.

## First project

```bash
cd my-app
composer serve
```

Open <http://localhost:8000>. Then set your own `name` and `description` in `composer.json` and `APP_NAME` in `.env`.

To add a page:

1. Create `app/Http/Controllers/AboutController.php`:

    ```php
    <?php

    declare(strict_types=1);

    namespace App\Http\Controllers;

    use GouveaTech\Mvc\Controller\ControllerResponder;
    use Psr\Http\Message\ResponseInterface;
    use Psr\Http\Message\ServerRequestInterface;

    final class AboutController
    {
        public function __construct(private readonly ControllerResponder $responder)
        {
        }

        /** @param array<string, string> $parameters */
        public function show(ServerRequestInterface $request, array $parameters): ResponseInterface
        {
            return $this->responder->view('pages.about', ['company' => 'Example & Sons']);
        }
    }
    ```

2. Register it in `app/Providers/AppServiceProvider.php`: `$container->bind(AboutController::class);`
3. Add the route in `routes/web.php`:
   `$router->get('/about', new ControllerAction(AboutController::class, 'show'))->name('about');`
4. Create `resources/views/pages/about.php`. Everything that is not your own markup goes through `$context->text()`:

    ```php
    <?php

    declare(strict_types=1);

    /** @var \GouveaTech\Mvc\View\RenderContext $context */
    $company = $context->get('company');
    $company = is_string($company) ? $company : '';
    $context->section('title', 'About');
    ?>
    <h1><?= $context->text($company) ?></h1>
    ```

## Structure

| Path | Purpose |
|---|---|
| `public/` | Document root: `index.php` and static files. Nothing else is public. |
| `bootstrap/app.php` | Builds the application, for the front controller and for the tests |
| `bootstrap/environment.php` | Environment variables the application accepts, and the configuration key each one overrides |
| `bootstrap/providers.php` | Service providers of your application and of other GouveaTech libraries |
| `config/` | Configuration with safe defaults. Each file is a section: `config/app.php` holds `app.*` |
| `routes/web.php` | Routes |
| `app/Http/` | Controllers and PSR-15 middleware |
| `app/Services/` | Application rules, in plain PHP, without framework classes |
| `app/Providers/` | Registration of controllers and services in the container |
| `app/Bootstrap/` | How the GouveaTech libraries are put together. You rarely need to change it |
| `resources/views/` | Layout, pages and error pages |
| `database/migrations/` | Read by `gouveatech/persistence` and written by `gouveatech/generators`, both optional |
| `storage/logs/` | Logs. The only directory the web server user must be able to write to |
| `tests/` | `Unit` for classes on their own, `Feature` for the whole application |

## Configuration

Values come from `config/*.php`; the variables below override them. Process variables win over `.env`.

| Variable | Default without it | Meaning |
|---|---|---|
| `APP_NAME` | `GouveaTech Application` | Name shown on the page |
| `APP_ENV` | `production` | `local`, `production` or another name, such as `staging` |
| `APP_DEBUG` | `false` | Shows exception messages. Only has effect with `APP_ENV=local` |
| `LOG_CHANNEL` | `file` | `file` (`storage/logs`, one JSON file per day) or `stderr` |
| `LOG_LEVEL` | `info` | PSR-3 level, in lower case |
| `LOG_RETENTION_DAYS` | `14` | Days a log file is kept |
| `SECURITY_HSTS_MAX_AGE` | `0` | Seconds for `Strict-Transport-Security`; `0` does not send it |

To add a variable, declare it in `bootstrap/environment.php`, give its key a default in `config/` and add it to
`.env.example`. A name in `.env` that is not declared, or a value of the wrong type, stops the application: the visitor
gets a plain 500 and the PHP error log says which name is wrong, without its value.

`.env` accepts `NAME=value` and `NAME="value with spaces"`. There is no interpolation, `export` or inline comment.
It is ignored by Git and must stay that way.

Classes receive configuration by asking for `GouveaTech\Core\Config\ConfigRepository` in the constructor.

## Routes included

- `GET /`: HTML page.
- `GET /health`: `{"status":"ok"}`, or 503 with `{"status":"unavailable"}`. It never says which check failed.
  Add checks, such as a database query, in `AppServiceProvider`.

## Tests

```bash
composer test      # PHPUnit
composer analyse   # PHPStan, maximum level
composer lint      # PHP syntax
composer check     # everything, plus composer.json and known vulnerabilities
```

Extend `Tests\ApplicationTestCase` to send requests to the real application, without a web server:

```php
$this->client(['APP_NAME' => 'Example'])->get('/')->assertOk()->assertSee('Example');
```

## Security

- Only `public/` may be the document root. The `.htaccess` at the project root denies everything on Apache if someone
  points it at the wrong directory, but nginx ignores that file.
- Without configuration the application is in production mode, with debug off. Visitors never see a stack trace, not
  even in debug.
- Every response made by the application has `Content-Security-Policy`, `X-Content-Type-Options`, `Referrer-Policy`
  and `Permissions-Policy`. Inline scripts and styles are blocked; keep them in files under `public/`.
- The skeleton has no forms, sessions or login. Before adding them, add CSRF protection and session handling with
  `gouveatech/security` and `gouveatech/session`.

Vulnerabilities in the skeleton itself: [security policy](https://github.com/gouveatech/skeleton/security/policy).

## Production

```bash
composer install --no-dev --classmap-authoritative
```

1. Set `APP_ENV=production` in the server environment, or in a `.env` that the web server does not serve. The `.env`
   created by the installation says `local`: do not copy it as it is.
2. Point the document root at `public/`.
3. Give the web server user write access to `storage/logs/` only, or use `LOG_CHANNEL=stderr`.
4. With HTTPS working, set `SECURITY_HSTS_MAX_AGE`, starting with a small value.

Apache needs `mod_rewrite` and `AllowOverride All` for the project directory. For nginx with PHP-FPM, put the `map` in
the `http` context. It normalizes Nginx's empty no-body length to `0`; the HTTP SAPI adapter rejects an empty
`CONTENT_LENGTH` value.

```nginx
map $content_length $skeleton_content_length {
    ""      0;
    default $content_length;
}

server {
    root /srv/my-app/public;
    index index.php;

    location ~ /\.(?!well-known/) { deny all; }
    location / { try_files $uri $uri/ /index.php$is_args$args; }
    location = /index.php {
        fastcgi_param QUERY_STRING $query_string;
        fastcgi_param REQUEST_METHOD $request_method;
        fastcgi_param CONTENT_TYPE $content_type if_not_empty;
        fastcgi_param CONTENT_LENGTH $skeleton_content_length;
        fastcgi_param SCRIPT_NAME $fastcgi_script_name;
        fastcgi_param REQUEST_URI $request_uri;
        fastcgi_param DOCUMENT_URI $document_uri;
        fastcgi_param DOCUMENT_ROOT $document_root;
        fastcgi_param SERVER_PROTOCOL $server_protocol;
        fastcgi_param REQUEST_SCHEME $scheme;
        fastcgi_param HTTPS $https if_not_empty;
        fastcgi_param GATEWAY_INTERFACE CGI/1.1;
        fastcgi_param SERVER_SOFTWARE nginx/$nginx_version;
        fastcgi_param REMOTE_ADDR $remote_addr;
        fastcgi_param REMOTE_PORT $remote_port;
        fastcgi_param SERVER_ADDR $server_addr;
        fastcgi_param SERVER_PORT $server_port;
        fastcgi_param SERVER_NAME $server_name;
        fastcgi_param REDIRECT_STATUS 200;
        fastcgi_param SCRIPT_FILENAME $document_root$fastcgi_script_name;
        fastcgi_pass unix:/run/php/php-fpm.sock;
    }
    location ~ \.php$ { return 404; }
}
```

## Limitations

- This branch uses the final audited `FrameworkPreset` and `FrameworkApplication` contract from Framework P2. Framework
  0.1.0 is resolved from Packagist in `composer.lock`; the clean consumer and candidate CI passed. The independent P2
  audit and Skeleton release remain pending.
- This integration candidate has not completed its independent P2 audit or Skeleton release.
- The application must be at the root of its host. Addresses such as `example.com/my-app/` are not supported.
- `composer.lock` is resolved for PHP 8.1 so that it installs on every supported version. If your project only runs on a
  newer PHP, change `config.platform.php` in `composer.json` and run `composer update`.
- The nginx FastCGI example is exercised with PHP-FPM in CI; Apache's document-root and rewrite rules are also tested in CI.

## License

MIT. See [LICENSE](LICENSE).
