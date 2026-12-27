# Changelog

All notable changes to `gouveatech/skeleton` are documented in this file.

## Unreleased

Not released. Integrated with the public `gouveatech/framework` 0.1.0 package.
No Skeleton release or Packagist package has been published.

### Added

- Project structure for `composer create-project`, on the published Core, HTTP, MVC, Security and Logging libraries.
- Front controller with a safe answer for boot failures and PHP fatal errors.
- Strict `.env` reader, declared variables, and debug restricted to `APP_ENV=local`.
- `GET /` and `GET /health`, 404 page, security headers on every response, including errors and rejected requests.
- Apache rules that publish only `public/`.
- Tests, PHPStan at the maximum level, and CI on PHP 8.1 to 8.5 for Ubuntu and Windows.
- `tools/consumer-check.php`, `tools/apache-check.sh` and `tools/nginx-check.sh`.
- Bootstrap integration through `FrameworkPreset`, with one framework application and container per web app.
- Regression tests for the shared application configuration, state isolation, lifecycle and provider boot failures.
- The PHP error log names the wrong variable, configuration key or `.env` line of a boot failure, never its value.
- The last-resort 500 answers carry the security headers.
- `handleGlobals()` after shutdown is refused with the same exception as `handle()`.
