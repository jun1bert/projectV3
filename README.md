# Martinis & Manicures

Appointment, consent, staff-assignment, payment, package-session, gallery, and reporting system built with Laravel 12.

## Requirements

- PHP 8.2 or newer with the extensions required by Laravel and MySQL
- Composer 2
- Node.js 20 or newer and npm
- MySQL 8+ or MariaDB 10.6+
- A web server whose document root points to `public/`

## Production deployment

1. Copy `.env.production.example` to `.env` and set the real domain, database, mail, and SMS credentials.
2. Generate the application key once: `php artisan key:generate`.
3. Install optimized PHP dependencies: `composer install --no-dev --prefer-dist --optimize-autoloader`.
4. Install and build frontend assets: `npm ci && npm run build`.
5. Run database migrations: `php artisan migrate --force`.
6. Create the public storage link: `php artisan storage:link`.
7. Cache production configuration: `php artisan optimize`.
8. Give the web-server user write access to `storage/` and `bootstrap/cache/`.
9. Point the server document root to the project's `public/` directory and enable HTTPS.
10. Run a queue worker when `QUEUE_CONNECTION` is not `sync`.

Do not deploy the local `.env`, `vendor/`, `node_modules/`, test reports, or development caches. They are excluded by `.gitignore`.

## First production user and service catalog

Set strong one-time values in `.env`, then run only the seeders you need:

```bash
php artisan db:seed --class=AdminUserSeeder --force
php artisan db:seed --class=ServiceSeeder --force
```

Do not run `DemoSeeder` in production. Keep `SEED_DEMO_DATA=false`.

## Verification

Before every release:

```bash
composer validate --strict
php artisan test
npm ci
npm run build
php artisan config:cache
php artisan route:cache
php artisan view:cache
```

After verification, clear local caches with `php artisan optimize:clear` if the release artifact will be built elsewhere. On the production server, finish with `php artisan optimize`.

## Scheduled maintenance

Configure cron to run Laravel's scheduler every minute:

```cron
* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1
```

Back up the database and `storage/app/public/` regularly. Consent signatures and uploaded gallery images must be included in backups.
