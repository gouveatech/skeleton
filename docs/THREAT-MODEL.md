# Threat model

Assets: source code, configuration and secrets in `.env`, logs, and what error messages reveal.

| Threat | Control | Evidence |
|---|---|---|
| Source, `.env` or logs served as files | Only `public/` is the document root; `.htaccess` denies the rest; hidden files denied | `tools/apache-check.sh`, `tools/consumer-check.php`, `SecurityTest` |
| Failure details shown to visitors | Production by default; debug only in `local`; no trace in any mode; `display_errors=0`; last-resort 500 | `ErrorHandlingTest`, `FrontControllerTest` |
| Secrets in error messages or logs | Boot messages carry names, not values; Logging redacts known sensitive keys | `EnvironmentLoaderTest`, `ConfigurationTest` |
| Request data posing as environment | Only declared names are read | `EnvironmentLoaderTest` |
| Script injection in pages | `$context->text()`, and a policy without inline code | `RoutesTest`, `SecurityTest` |
| Framing, MIME sniffing | Security headers on every response, including errors | `SecurityTest`, `FrontControllerTest` |
| Health endpoint used for reconnaissance | One word, no names or reasons | `RoutesTest` |

## Left to the application

- CSRF, sessions, authentication, authorization and rate limiting: there is nothing here that needs them yet.
- HTTPS, HSTS activation, trusted hosts and proxies.
- Files under `config/`, `bootstrap/` and `routes/`, and templates, are trusted code.
- Exception messages reach the log. Do not put secrets in them.
- PHP writes the details of fatal errors to its own `error_log`; protect that file as well.
