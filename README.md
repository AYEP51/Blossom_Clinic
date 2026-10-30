# Blossom Clinic

Blossom Clinic is a Laravel-based clinic queue, appointment, symptom pre-check, FPX-style payment, automatic queue activation, and consultation record web application based on the ITT626 project proposal.

## Main Flow

1. Patient registers or logs in.
2. Patient views the clinic dashboard and books an appointment.
3. Patient completes symptom pre-check and selects a doctor/date/time.
4. Patient pays the consultation fee.
5. The system automatically assigns a digital queue number after successful payment.
6. Patient monitors the live queue status.
7. Doctor calls the next patient and updates the consultation record.
8. Patient views booking history and detailed consultation report.
9. Admin monitors accounts, appointments, queue, payments, expenses, and reports.

## Laragon / SQLyog Database

The app uses this database by default:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=blossom_clinic_laravel
DB_USERNAME=root
DB_PASSWORD=
```

Open SQLyog and connect to Laragon MySQL with `root` and a blank password, then inspect the `blossom_clinic_laravel` database. Google sign-ins and patient profiles are saved in `users` and `patients`; the linked Google subject is kept in `users.google_id`. Clinic expenses are saved in the additive `clinic_expenses` table.

## Run In VSCode

```powershell
composer install
php artisan config:clear
php artisan migrate
php artisan serve --host=127.0.0.1 --port=8000
```

Run `php artisan db:seed` only when you want the sample Blossom accounts and records. The seeder updates those named demo accounts, so skip it when using your own clinic data.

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

Never commit `.env` or place the client secret in browser code. New Google users complete the patient profile once; their verified Gmail and Google account ID are then stored in MySQL. Existing users with the same verified Gmail can use Google sign-in. A clinic administrator or doctor account still needs its corresponding staff profile.

For a deployed site, use its HTTPS domain for both the authorized origin and exact callback URI, and update `APP_URL` and `GOOGLE_REDIRECT_URI` to match.

## Financial dashboard

The admin dashboard compares paid collections, expenses entered in the ledger, and net profit. Select **Daily · 30 days** or **Monthly · 12 months**, then select a chart point to reveal that period's breakdown. Net profit is paid collections minus recorded clinic expenses; add the clinic's operating costs in **Expense Ledger** for a complete view. The `clinic_expenses` migration adds a new table and leaves existing appointment and patient data in place.

The public home page reads the clinic name, phone, address, hours, and map coordinates from the `BLOSSOM_CLINIC_*` settings in `.env`. Replace the sample profile values with the clinic's confirmed public details before publishing.

## Homepage clinic film

The homepage uses `public/videos/blossom-clinic-cinematic.mp4` for its optional clinic film. Until that approved video asset is added, the page shows a preparation notice and hides the play controls. Generate or provide the Blossom Clinic film and save it at that path to enable playback.

## Demo Logins

All demo accounts use this password:

```text
password
```

| Role | Email |
| --- | --- |
| Patient | patient.blossom@gmail.com |
| Doctor | doctor.blossom@gmail.com |
| Admin | admin.blossom@gmail.com |

## Tests

The feature tests seed and modify demo records. Run them against a separate, empty MySQL database created in SQLyog (for example, `blossom_clinic_test`), never against the clinic database:

```powershell
$env:DB_DATABASE = "blossom_clinic_test"
php artisan migrate:fresh --seed
php artisan test
Remove-Item Env:DB_DATABASE
```
