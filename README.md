# Blossom Clinic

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

The local website now uses the Supabase PostgreSQL project through the Session pooler. Actual credentials live only in the ignored `.env` file; do not put them in GitHub. The former Laragon MySQL database `blossom_clinic_upgrade_test` is retained as a recovery source, and SQLyog can still inspect that old MySQL copy. Use the Supabase Table Editor or a PostgreSQL client to inspect the new database.

GitHub stores the Laravel source code, while Supabase stores clinic records. A public website still needs a PHP 8.3 host. See [the migration and deployment record](docs/supabase-deployment.md) for completed checks and remaining hosting steps.

## Run In VSCode

Open this project folder in VS Code and press **Ctrl+Shift+B**. The build task starts Laravel with Laragon PHP 8.3.36, or reuses an existing server on port 8000. Do not run the demo seeder or `migrate:fresh` on the Supabase database containing patient records.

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

## Homepage clinic film

The homepage uses `public/videos/blossom-clinic-cinematic.mp4` for its optional clinic film. Until that approved video asset is added, the page shows a preparation notice and hides the play controls. Generate or provide the Blossom Clinic film and save it at that path to enable playback.

## Tests

The feature tests seed and modify demo records. `phpunit.xml` points them to the separate local MySQL database `blossom_clinic_test`. Never run them against the Supabase clinic database:

```powershell
C:\laragon\bin\php\php-8.3.36\php.exe artisan test
```
