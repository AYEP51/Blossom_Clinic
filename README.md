# Blossom Clinic

A Laravel web application for clinic appointment booking, queue management, consultation records, and billing.

## Tech Stack

- **Backend:** PHP 8.3, Laravel 12
- **Database:** PostgreSQL
- **Frontend:** Blade, Vite, CSS/JavaScript
- **Testing:** PHPUnit

## Basic Setup

1. Install PHP and JavaScript dependencies:
   ```bash
   composer install
   npm ci
   npm run build
   ```
2. Configure environment variables:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```
   Fill in your own database, mail, and OAuth credentials in `.env` (never commit `.env` or any real credentials).
3. Run migrations on your own database:
   ```bash
   php artisan migrate
   ```
4. Start the local development server:
   ```bash
   php artisan serve
   ```
5. Run automated tests (uses isolated SQLite `:memory:`):
   ```bash
   php artisan test
   ```

## Security Notes

- Always set `public/` as the web server document root.
- Never commit `.env*`, API keys, certificates, database backups, logs, or user uploads.
