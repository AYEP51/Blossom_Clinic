# Blossom Clinic

Blossom Clinic is a Laravel-based clinic queue, appointment, symptom pre-check, QR check-in, payment, and consultation record web application based on the ITT626 project proposal.

## Main Flow

1. Patient registers or logs in.
2. Patient views the clinic dashboard and books an appointment.
3. Patient completes symptom pre-check and selects a doctor/date/time.
4. Patient pays the consultation fee.
5. Patient scans the physical clinic QR code at the counter.
6. The system assigns a digital queue number.
7. Doctor calls the next patient and updates the consultation record.
8. Patient views booking history and detailed consultation report.
9. Admin monitors accounts, appointments, queue, payments, and reports.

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

Open SQLyog and connect to Laragon MySQL with `root` and a blank password, then inspect the `blossom_clinic_laravel` database.

## Run In VSCode

```bash
composer install
php artisan config:clear
php artisan migrate --seed
php artisan serve --host=127.0.0.1 --port=8000
```

Then open:

```text
http://127.0.0.1:8000
```

## Demo Logins

All demo accounts use this password:

```text
password
```

| Role | Email |
| --- | --- |
| Patient | patient@blossom.test |
| Doctor | doctor@blossom.test |
| Admin | admin@blossom.test |

## Tests

```bash
php artisan test
```
