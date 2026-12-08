# AGENTS.md

Blossom Clinic is a Laravel clinic queue / appointment / payment app with a Python + ESP32 IoT bridge. Start with `docs/PANDUAN-LENGKAP-BLOSSOM-CLINIC.md` (most complete, in Malay), `docs/TESTING-WORKFLOW.md`, `documentation/deployment-readiness.txt`, and `iot/README.md`.

## Stack and layout

- Runtime is PHP 8.3 and Laravel **12.75** (`composer.lock`), but the scaffolding is Laravel 10-style: middleware and aliases live in `app/Http/Kernel.php` (including `clinic.scanner`), and `bootstrap/app.php` is not the Laravel 11/12 config file. Add middleware in the Kernel, not `bootstrap/app.php`. `docs/PANDUAN...` still says Laravel 11; trust `composer.lock`.
- `routes/web.php` — role pages; `routes/api.php` — hardware endpoints guarded by the scanner token; `routes/console.php` — the every-minute no-show scheduler.
- `app/Http/Controllers` — role controllers; `app/Services` — payments, mail, no-show expiry, gateway; `app/Support` — queue, QR, clinic hours, validation helpers. Views are split by role under `resources/views/{patient,staff,doctor,admin}/`; shared layout is in `layouts/` and `partials/`.
- Data is PostgreSQL on Supabase Singapore. `.env` is local/ignored and `DB_CONNECTION=pgsql`.

## Commands

Use the bundled PHP; plain `php` is not reliably on PATH:

```powershell
.\.runtime\php-8.3.36\php.exe artisan test
.\.runtime\php-8.3.36\php.exe artisan test --filter=BlossomClinicFlowTest
.\.runtime\php-8.3.36\php.exe artisan test tests/Feature/HomepageTest.php
```

- Features are in `tests/Feature`; unit tests in `tests/Unit`. `vendor/bin/pint` exists, but there is **no CI, lint, or typecheck pipeline** — tests plus the build are the verification.
- Frontend: `npm run dev`, `npm run build`. `public/build` is gitignored; a fresh clone needs `npm install && npm run build` before pages using `@vite` render.
- `npm run test:navigation` runs a Node `vm` harness against `public/js/blossom-ui.js` (no browser needed).
- Start the whole local stack (Laravel on :8000, IoT API on :8001, camera bridge, scheduler) with **Ctrl+Shift+B** / `.vscode/start-blossom.ps1`. Do not start `php artisan serve` separately.
- Create staff logins with `.\.runtime\php-8.3.36\php.exe artisan clinic:provision-staff <email>` so the password is prompted, not written to shell history.
- Pre-release check: `.\.runtime\php-8.3.36\php.exe artisan clinic:deployment-check`.

## Data safety (read before destructive commands)

- This checkout's `.env` points at the **production** Supabase database. Never run `migrate:fresh`, `db:wipe`, `db:seed`, demo seeders, or `clinic:import-mysql` against it. Inspect migrations read-only with `migrate:status`.
- `phpunit.xml` forces SQLite `:memory:`, and `tests/TestCase.php` uses `RefreshDatabase`. Feature tests call `db:seed`, so demo users/records exist only in the test database.
- The demo seeder throws unless the app is `testing` or `BLOSSOM_ALLOW_DEMO_SEEDING=true`.
- The documented safe workflow is a second checkout at `C:\Users\HP\Documents\Blossom-Clinic-Testing` (branch `testing`, separate Supabase test database, port 8001). Never copy `.env` or device `secrets.h` between the two.
- Only `public/` may be the web document root. Never expose `.env*`, `.runtime/`, `storage/app`, `vendor/`, `iot/`, `output/`, or test databases.

## Testing quirks

- `BlossomClinicFlowTest` freezes time to an open weekday and disables throttling; use that pattern for booking tests so they do not depend on today's day. Rate limits have a dedicated `BrowserRateLimitTest`.
- Because tests use SQLite, PostgreSQL-specific SQL is not exercised; keep critical behavior portable or verify it against the test Supabase project.
- Tests read `bootstrap/cache/testing-only-*.php`, so they do not share the local caches.

## Frontend quirk

Most shared styling and behavior is plain `public/css/*` and `public/js/*` loaded with `asset()` — edits are live with no build. Vite only bundles `resources/css/app.css`, `resources/js/app.js`, `blossom-experience.js`, and `blossom-home.js` (see `vite.config.mjs`). Rebuild only when touching those Vite entrypoints or deploying.

## Domain rules that are easy to break

- Staff are confined by `StaffOnlyArea` to `staff.*` routes (plus logout/account challenge). Put new staff pages under the `staff.` route prefix or they redirect/403.
- Payment checkout is a labelled simulation locally; real money requires Billplz credentials, and only a signed callback may mark a payment paid. Never trust browser return parameters.
- Booking QR must be scanned before the slot starts; `clinic:expire-missed-check-ins` runs every minute via `routes/console.php`. Hosted deployments need cron calling `schedule:run` every minute.
- Prototype height readings are scaled estimates (`height_source=prototype_scaled`), not clinical measurements. Weight/BMI stay null until HX711 hardware is installed and calibrated.
- Google OAuth and Gmail callback URIs must match `APP_URL` exactly; run `php artisan config:clear` after editing `.env`.

## Release

`composer install --no-dev --optimize-autoloader`, `npm ci`, `npm run build`, then `config:cache`, `view:cache`, and `clinic:deployment-check`. `clinic:deployment-check` requires production mode, HTTPS `APP_URL`, a built manifest, no `public/hot`, and an explicit `BLOSSOM_DEPLOYMENT_MODE` (`fyp` allows simulated checkout; `clinical` requires live gateway credentials).

## Agent skills

### Issue tracker

Issues and specs live as markdown files under `.scratch/<feature>/` in this repo. See `docs/agents/issue-tracker.md`.

### Triage labels

The five default triage roles, each label string equal to its name. See `docs/agents/triage-labels.md`.

### Domain docs

Single-context: one `GLOSSARY.md` and `docs/adr/` at the repo root. See `docs/agents/domain.md`.
