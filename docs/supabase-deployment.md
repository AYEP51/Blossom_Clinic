# Blossom Clinic: GitHub, PHP hosting, and Supabase

This is the migration record and remaining deployment plan for the Laravel 11 project. The local website uses Supabase PostgreSQL through PHP 8.3. Public hosting, file storage, production Google OAuth redirects, and clinic hardware access still need separate deployment work.

## Local development checkpoint (2026-11-17)

- The active `.env` points Laravel to Supabase PostgreSQL. A read-only Laravel `migrate:status` reached the Supabase project and found the migrations applied. The connected Supabase project reports 12 users, 25 appointments, 23 QR passes, and 21 payments.
- VS Code `Ctrl+Shift+B` now starts a separate PHP 8.3 copy under the ignored `.runtime/php-8.3.36` directory. It does not require the Laragon application or SQLyog. The PHP path is quoted so the project folder's space does not break startup. The local home and login pages returned HTTP 200.
- Automated tests use SQLite in memory and no longer require local MySQL. All 26 tests passed with 311 assertions. The former MySQL database and private dump remain untouched for recovery.
- The runtime and `.env` are intentionally excluded from GitHub. The VS Code launch files are included; on another computer, provide PHP 8.3 and a local `.env` before starting the site.

## Current migration checkpoint (2026-11-11)

- The user confirmed `blossom_clinic_upgrade_test` as the MySQL source. Its private recovery dump is `storage/app/private/migration-backups/blossom_clinic_upgrade_test-2026-11-11.sql`; it contains clinic records, is **not encrypted**, and is ignored by Git. A separate dump of `blossom_clinic_laravel` remains for comparison.
- The GitHub remote `AYEP51/Blossom_Clinic` works and previously received this guide at commit `54b4cba`. Database records and credentials stay out of GitHub.
- Supabase project `tcnmpuevnoszaiybkkmk` is in Sydney (`ap-southeast-2`). The user confirmed **Enable Data API** was turned off before import. The Laravel security migration also enabled RLS on all 16 clinic data tables and revoked `anon`/`authenticated` table grants. A subsequent check found only the technical `migrations` table still had API-role grants.
- The Session pooler host is `aws-1-ap-southeast-2.pooler.supabase.com:5432`, database `postgres`, username `postgres.tcnmpuevnoszaiybkkmk`. Credentials are only in ignored local `.env` and `.env.supabase` files; the original MySQL `.env` is backed up under `storage/app/private/migration-backups/.env.mysql-2026-11-11`.
- All 26 application migrations ran on PostgreSQL. The one-time `clinic:import-mysql` command copied all 16 clinic data tables in a transaction, verified row counts, and reset identity sequences. The source and target match for 12 users, 25 appointments, 23 QR passes, 21 payments, and 7 medical records; QR token values, user password hashes, and QR-to-appointment IDs also match.
- The local `.env` now selects Supabase. A temporary Laravel server with that database returned HTTP 200 for `/` and `/login`, and HTTP 302 for a protected dashboard. The VS Code `Ctrl+Shift+B` startup script uses PHP 8.3.36 and also served those routes successfully. The newer local checkpoint above supersedes the original MySQL test setup.

## What runs where

| Component | During local development | After deployment |
| --- | --- | --- |
| Laravel PHP website | VS Code + standalone PHP 8.3 copy on this computer | A PHP 8.3 web host or VPS with HTTPS |
| Patient and clinic database | Supabase PostgreSQL; old Laragon MySQL kept as a private recovery source | Supabase PostgreSQL, browsed with Supabase Table/SQL Editor or pgAdmin/DBeaver |
| Source code | Local project directory | Private GitHub repository as backup and deployment source; checked out on the PHP host |
| Uploaded avatars/private files | Local `public/uploads` and `storage/app` | Persistent server disk or a separately implemented object-storage integration |
| ESP32-CAM + USB sensor | Clinic PC bridge and devices | Still at the clinic PC; bridge sends data to the hosted Laravel API over HTTPS |

Supabase provides PostgreSQL, Auth, Storage, APIs and Edge Functions. It does **not** run this Laravel PHP application by itself. The website still needs a PHP web host. GitHub stores code versions; visitors' requests run against the copy deployed on that host, not the file open in VS Code on your computer.

## 1. Keep the code safe in GitHub

This project already has an `origin` GitHub remote. Before pushing, inspect `git status` and ensure the repository is private. Review every changed/untracked file. `.env`, `.env.production`, camera and sensor `secrets.h`, and `public/storage` are ignored; never commit passwords, Google keys, scanner tokens, patient records or database exports. Commit the application code and migrations, then push to the existing remote. Clone the repository onto another computer to restore code. GitHub will not automatically restore the MySQL/Supabase database, uploaded avatars, or the clinic's private Gmail OAuth token; back those up separately.

## 2. Create Supabase

1. Sign up at the [Supabase dashboard](https://supabase.com/dashboard) and create a new organization/project. Select a region near the clinic and save the database password in a password manager.
2. In the project, open **Connect**. For a persistent PHP host with IPv6, use the direct connection. For an IPv4-only host, choose **Session pooler**. Copy host, port, database name and username exactly as shown there; the pooled username differs from the direct username.
3. Use **Table Editor** or **SQL Editor** to inspect data. SQLyog is for MySQL and cannot manage Supabase PostgreSQL. You may use pgAdmin or DBeaver if you prefer a desktop database tool.
4. Before importing any patient information, open **Data API** in the Supabase dashboard and turn **Enable Data API** off. Blossom Clinic connects from Laravel directly to PostgreSQL; its browser does not need Supabase's generated REST API. Keep database connection credentials only on the PHP server. Supabase's `public` schema is otherwise exposed to the Data API by default, so this is a required privacy check for the current schema.

## 3. Prepare PostgreSQL and migrate data

1. Completed: the user selected `blossom_clinic_upgrade_test`; a private MySQL SQL dump was made and kept out of GitHub. The dump is a recovery copy, not a PostgreSQL import file. Store it on encrypted storage before using real patient records.
2. Completed: PostgreSQL migration branches were tested on the empty Supabase project. The payment-status check constraint now accepts `cancelled`.
3. Completed: `pdo_pgsql` is enabled in local PHP 8.3. The user turned the Supabase Data API off, and a Laravel migration adds RLS plus revokes public API-role table grants.
4. Completed: `php artisan clinic:import-mysql --env=supabase --execute --data-api-off` imported the confirmed MySQL data, preserving IDs and checking counts. The command refuses to overwrite a populated target; do not run it again on this project.
5. Completed for local development: `.env` uses Supabase, while `phpunit.xml` keeps automated tests in isolated SQLite memory. The local website still needs the PHP server running to be accessible at `127.0.0.1:8000`.

## 4. Deploy Laravel on a PHP host

1. Choose a host that runs **PHP 8.3**, Composer, the required PHP extensions including `pdo_pgsql`, HTTPS, and a persistent writable filesystem. Set the website document root to Laravel's `public` directory. Laragon is only the local development stack; it is not required on the production host.
2. Clone the private GitHub repository on the host. Create production environment variables on the host, **not** in GitHub. Use the host's secret manager or protected `.env` file.
3. Example variable names (get the real values from Supabase **Connect**):

   ```dotenv
   APP_ENV=production
   APP_DEBUG=false
   APP_URL=https://your-clinic-domain.example
   APP_TIMEZONE=Asia/Kuala_Lumpur
   DB_CONNECTION=pgsql
   DB_HOST=host-from-supabase-connect
   DB_PORT=5432
   DB_DATABASE=postgres
   DB_USERNAME=username-from-supabase-connect
   DB_PASSWORD=your-private-database-password
   DB_SSLMODE=require
   ```

4. After PostgreSQL migrations are made compatible and tested, install/build/release with `composer install --no-dev --optimize-autoloader`, `npm ci`, `npm run build`, `php artisan migrate --force`, `php artisan config:cache`, and `php artisan view:cache`. Keep `storage` and `bootstrap/cache` writable. Use a stable `APP_KEY`; changing it makes existing encrypted files and sessions unreadable.
5. Move uploads to persistent storage. This app currently writes some avatars directly under `public/uploads/profiles` and encrypted documents/Gmail sender credentials under `storage/app`. A fresh GitHub deployment does not contain them. Until the upload code is moved to object storage, use persistent server storage and back it up. Supabase Storage is an option, but it needs a separate code change and access rules before production use.
6. Add the production Google OAuth redirect URLs in Google Cloud Console. Reconnect the clinic Gmail sender using the production admin account so verification and password-reset codes can be delivered. Test actual delivery to a Gmail account.

## 5. Connect the clinic hardware to the hosted site

The reception PC still runs `iot/clinic-session/bridge.py`. Set its private `CLINIC_API_BASE` to `https://your-clinic-domain.example/api/clinic` and keep the scanner token private. The sensor ESP32 uses USB serial. The ESP32-CAM uses USB for power/programming and clinic Wi-Fi for video. Both firmware projects must be flashed once and configured. The bridge detects the sensor serial port and reconnects the camera stream; simply plugging in an unflashed board is insufficient.

The staff camera preview currently listens on `127.0.0.1` of the reception PC. A public HTTPS-hosted dashboard may need a secure local proxy or another approved preview channel before browsers can display that local stream reliably. Check this in staging; do not expose the raw camera stream publicly.

## 6. Final checks before opening to patients

Verify Google sign-in and Gmail code signup, staff/admin/doctor/patient access, unique QR check-in, FCFS queue, object prototype versus real height mode, payment after consultation, and real-time search. Back up PostgreSQL and uploads. Keep scanner and Google credentials out of GitHub. Replace test credentials and test patient data before production.
