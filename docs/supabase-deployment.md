# Blossom Clinic: GitHub, PHP hosting, and Supabase

This is a deployment plan for the current Laravel 11 project. Do not point a production site at Supabase until a full PostgreSQL staging migration and data import test are complete. Known MySQL-only migration statements now have PostgreSQL branches, but those branches have not been run against PostgreSQL. The local Laragon PHP 8.3 `pdo_pgsql` extension is enabled; the previous `php.ini` was backed up beside it.

## Current migration checkpoint (2026-11-11)

- The user confirmed `blossom_clinic_upgrade_test` is the source database used by the current website. Do not import `blossom_clinic_laravel` as the primary source.
- A private recovery dump exists at `storage/app/private/migration-backups/blossom_clinic_upgrade_test-2026-11-11.sql`. The file is ignored by Git and must stay out of GitHub because it contains clinic records. A separate dump of `blossom_clinic_laravel` was kept for comparison.
- The GitHub repository `AYEP51/Blossom_Clinic` was reached directly and its remote `main` matched the local commit `7c01714` before this checkpoint update. GitHub contains the code; it does not contain the MySQL patient records or the private database backup.
- The screenshots show a new Supabase project in Sydney (`ap-southeast-2`); its security choices show Data API and automatic exposure enabled. Disable the Data API before importing any patient records. If Singapore is preferred for the Malaysian clinic, create that project before import because the existing project's region cannot be changed in place.
- Supabase and GitHub account connections have not been confirmed in this Codex session. No data has been uploaded to Supabase, and the local Laravel `.env` still uses MySQL.

## What runs where

| Component | During local development | After deployment |
| --- | --- | --- |
| Laravel PHP website | VS Code + Laragon/PHP 8.3 on this computer | A PHP 8.3 web host or VPS with HTTPS |
| Patient and clinic database | Laragon MySQL, browsed with SQLyog | Supabase PostgreSQL, browsed with Supabase Table/SQL Editor or pgAdmin/DBeaver |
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

1. Make an encrypted backup of the actual Laragon MySQL clinic database and verify its name before exporting. Keep the backup outside GitHub.
   The current local `.env` selects `blossom_clinic_upgrade_test`, and the user confirmed it is the source to move. SQLyog's **Database → Backup/Export → Backup Database As SQL Dump** creates a MySQL backup, not a PostgreSQL-ready import file. Keep it as your recovery copy.
2. Review and test the PostgreSQL branches in the Laravel migrations on a fresh staging database. Known MySQL statements for status enums, duplicate-row deletion, doctor nullability, staff roles, and QR rollback have been made conditional. The search helper also chooses a PostgreSQL-compatible text cast. Passing the existing MySQL test suite does not prove that PostgreSQL migration or runtime queries work.
3. Enable PHP `pdo_pgsql` on the future PHP host. It is already enabled locally in Laragon PHP 8.3. Test a new, empty **staging** Supabase project first by applying the migrations.
4. Transfer existing records using a tested MySQL-to-PostgreSQL tool such as `pgloader`, or export/import small tables after matching schemas. Verify counts, user-to-patient links, QR IDs/tokens, appointments, queue records, payments and medical records. Reset PostgreSQL sequences after importing explicit IDs. Do not import live patient data into an unsecured test project.
5. Point a staging copy of Laravel to the staging database and run every role and booking/payment/QR test. Switch the production site only after these checks pass.
   You can do this before buying a domain: keep Laravel on `127.0.0.1:8000` while its private server-side connection reaches the Supabase test database over the internet. A stopped local PHP server still means the local website is offline.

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
