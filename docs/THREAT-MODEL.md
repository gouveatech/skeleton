# Threat model

Assets: source code, configuration and secrets in `.env`, logs, and what error messages reveal.

| Threat | Control | Evidence |
|---|---|---|
| Source, `.env` or logs served as files | Only `public/` is the document root; `.htaccess` denies the rest; hidden files denied | `tools/apache-check.sh`, `tools/nginx-check.sh`, `tools/consumer-check.php`, `SecurityTest` |
| Failure details shown to visitors | Production by default; debug only in `local`; no trace in any mode; `display_errors=0`; last-resort 500 | `ErrorHandlingTest`, `FrontControllerTest` |
| Secrets in error messages or logs | HTTP errors are generic; bootstrap failures log the exception class, plus the message only when it is made of names (never values); deprecation messages are omitted; application Logging redacts known sensitive keys | `EnvironmentLoaderTest`, `ConfigurationTest`, `FrontControllerTest`, `FrontControllerLogTest` |
| Request data posing as environment | Only declared names are read | `EnvironmentLoaderTest` |
| Script injection in pages | `$context->text()`, and a policy without inline code | `RoutesTest`, `SecurityTest` |
| Framing, MIME sniffing | Security headers on every response, including errors | `SecurityTest`, `FrontControllerTest` |
| Health endpoint used for reconnaissance | One word, no names or reasons | `RoutesTest` |

## Left to the application

- CSRF, sessions, authentication, authorization and rate limiting: there is nothing here that needs them yet.
- HTTPS, HSTS activation, trusted hosts and proxies.
- Files under `config/`, `bootstrap/` and `routes/`, and templates, are trusted code.
- The application Logging package may record exception details after its redaction pass; protect logs and do not add secrets to exception messages.
- PHP writes details of native fatal errors to its own `error_log`; protect that file because userland cannot redact a fatal emitted by the engine.
- On PHP 8.1, the built-in development server may close a request that exhausts memory without sending HTTP headers (some builds answer the generic 500), even with `display_errors=0` and the front controller's emergency reserve. Across the tested locked and latest dependency environments, the server may remain available or exit after the request; when it remains available, a follow-up health request must succeed. This is covered on Ubuntu and Windows; production PHP-FPM/Apache OOM behavior is not asserted by this check.
