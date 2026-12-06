# Blossom Clinic

## Release preparation

Read [the current deployment checklist](documentation/deployment-readiness.txt) before publishing. The first release uses fictional FYP records and test payments. Production deployment is not certified until the hosting domain, HTTPS camera access, backups and on-device acceptance checks are completed.

### Code ownership

| Location | Responsibility |
| --- | --- |
| `routes/` | Web, scanner API and scheduled entry points |
| `app/Http/Controllers/` | Requests and role-specific pages |
| `app/Services/` and `app/Support/` | Shared clinic workflows, payments and validation |
| `resources/views/layouts/` and `resources/views/partials/` | Shared portal structure and reusable components |
| `resources/views/{patient,staff,doctor,admin}/` | Role-specific screens |
| `public/css/` and `public/js/` | Shared portal styles and browser interactions |
| `resources/js/` | Frontend entry points built with Vite |
| `iot/clinic-session/` | Reception USB bridge, reconnect and offline delivery |
| `iot/platformio/` | Firmware for the camera and sensor boards |
| `iot/{camera,height,weight,bmi}/` | Hardware-specific integration guides |
| `tests/` | Isolated application regression tests |
| `docs/` | Operating and architecture guides |
| `documentation/` | Release evidence, design notes and FYP report artifacts |

The web server must expose **only `public/`**. Do not upload `.env*`, `.runtime/`, `node_modules/`, `.git/`, `output/`, `tmp/`, report screenshots, test databases or reception firmware as public assets. Supply server secrets privately; install locked PHP dependencies and build frontend assets on the release environment. Keep reception IoT files on the reception computer.

For the current code map, role flows, Supabase, Google API, IoT wiring, startup, tests, and safe editing steps, read [Panduan Lengkap Blossom Clinic](docs/PANDUAN-LENGKAP-BLOSSOM-CLINIC.md).

Blossom Clinic is a Laravel-based clinic queue, appointment, symptom pre-check, FPX-style payment, automatic queue activation, and consultation record web application based on the ITT626 project proposal.

## Main Flow

1. Patient registers or logs in, completes symptom pre-check, and books an available slot without paying upfront.
2. The patient receives a unique booking QR pass.
3. Clinic staff scan the QR pass and record available height/weight measurements; check-in assigns the next queue number.
4. The patient follows the live queue and consultation progress.
5. The doctor completes the consultation and creates the invoice.
6. The patient pays after consultation; payment completes the visit.
7. Admin monitors accounts, appointments, queue, payments, expenses, and reports.

## Database

The local website uses the Supabase PostgreSQL project through the Session pooler. Actual credentials live only in the ignored `.env` file; do not put them in GitHub. The former Laragon MySQL database `blossom_clinic_upgrade_test` is retained as a recovery source, and SQLyog can still inspect that old MySQL copy. Normal website use and automated tests no longer connect to MySQL. Use the Supabase Table Editor or a PostgreSQL client to inspect the live database.

GitHub stores the Laravel source code, while Supabase stores clinic records. A public website still needs a PHP 8.3 host. See [the migration and deployment record](docs/supabase-deployment.md) for completed checks and remaining hosting steps.

For the optional Supabase Free project heartbeat while the website is local, follow [the cron-job.org setup guide](docs/cron-job-org-heartbeat.md). The heartbeat does not host the website or guarantee that a Free project will never pause.

## Run In VSCode

Open this project folder in VS Code and press **Ctrl+Shift+B**. The build task starts Laravel with the standalone PHP 8.3 copy in `.runtime/php-8.3.36`, or reuses an existing server on port 8000. Laragon and SQLyog do not need to be opened. The local PHP process still has to run while you view the site on this computer. Do not run the demo seeder or `migrate:fresh` on the Supabase database containing patient records.

The `.runtime` directory is intentionally not in GitHub. A fresh clone needs PHP 8.3 with `pdo_pgsql`, `pdo_sqlite`, `sqlite3`, `mbstring`, and `openssl` plus `composer install` before the build task works. Copy a compatible PHP runtime into `.runtime/php-8.3.36`, set its `php.ini` extension directory and certificate path for that computer, and keep the database password in a local `.env` file. The tracked `.vscode` files preserve the launch shortcut for other computers.

Then open:

```text
http://127.0.0.1:8000
```

## Google Sign-in

Create a Google OAuth client of type **Web application** in your Google Cloud project. Add this local authorized JavaScript origin and redirect URI (the URI must match exactly):

```text
http://127.0.0.1:8000
http://127.0.0.1:8000/auth/google/callback
```

Put the client ID and client secret in the local `.env` file, then clear Laravel's cached configuration:

```env
GOOGLE_CLIENT_ID=your-web-client-id
GOOGLE_CLIENT_SECRET=your-web-client-secret
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
```

Never commit `.env` or place the client secret in browser code. New Google users complete the patient profile once; their verified Gmail and Google account ID are then stored in Supabase PostgreSQL. Existing users with the same verified Gmail can use Google sign-in. A clinic administrator or doctor account still needs its corresponding staff profile.

For a deployed site, use its HTTPS domain for both the authorized origin and exact callback URI, and update `APP_URL` and `GOOGLE_REDIRECT_URI` to match.

## Financial dashboard

The admin dashboard compares paid collections, expenses entered in the ledger, and net profit. Select **Daily · 30 days** or **Monthly · 12 months**, then select a chart point to reveal that period's breakdown. Net profit is paid collections minus recorded clinic expenses; add the clinic's operating costs in **Expense Ledger** for a complete view. The `clinic_expenses` migration adds a new table and leaves existing appointment and patient data in place.

The public home page reads the clinic name, phone, address, hours, and map coordinates from the `BLOSSOM_CLINIC_*` settings in `.env`. Replace the sample profile values with the clinic's confirmed public details before publishing.

## Tests

The feature tests seed and modify demo records. `phpunit.xml` runs them in temporary SQLite memory; it does not touch Supabase or the old MySQL database:

```powershell
.\.runtime\php-8.3.36\php.exe artisan test
```
