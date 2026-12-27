# Notes for coding agents

- Read [ARCHITECTURE.md](../ARCHITECTURE.md) first. Do not add a kernel, container, router or renderer here.
- Library APIs: check `vendor/gouveatech/*/src`. The application uses `gouveatech/framework` through
  `FrameworkPreset` and `FrameworkApplication`; do not add another Core + HTTP composition wrapper.
- `app/`, `bootstrap/`, `config/`, `public/`, `resources/`, `routes/`, `scripts/`, `storage/` and `tests/` go to every new
  project. `.github/`, `docs/` and `tools/` do not (`.gitattributes`).
- A new environment variable changes four places: `bootstrap/environment.php`, `config/`, `.env.example` and the README table.
- `app/Services` must not mention `GouveaTech\`; a test enforces it.
- Error messages about configuration carry names, never values.
- A new release: edit the version, tag and SHA pinned in `.github/workflows/release.yml` and `published.yml`.
- Before a commit: `composer check`, then `vendor/bin/phpstan analyse -c tools/phpstan.neon`. After it:
  `php tools/consumer-check.php`, which tests what is committed.
