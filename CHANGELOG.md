# Changelog

All notable changes to `gouveatech/skeleton` are documented in this file.

## Unreleased

P1 candidate, waiting for the independent P2 audit. No release and no Packagist package yet.

### Added

- Project structure for `composer create-project`, on the published Core, HTTP, MVC, Security and Logging libraries.
- Front controller with a safe answer for boot failures and PHP fatal errors.
- Strict `.env` reader, declared variables, and debug restricted to `APP_ENV=local`.
- `GET /` and `GET /health`, 404 page, security headers on every response, including errors and rejected requests.
- Apache rules that publish only `public/`.
- Tests, PHPStan at the maximum level, and CI on PHP 8.1 to 8.5 for Ubuntu and Windows.
- `tools/consumer-check.php`, `tools/apache-check.sh` and `tools/framework-check.php`.
