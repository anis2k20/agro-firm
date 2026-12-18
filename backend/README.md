<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## AFMS setup

### Local development

Requirements:

- PHP 8.5 with BCMath
- Composer
- Node.js 20+ and npm
- MySQL 9.7 LTS (or SQLite for isolated tests)
- Nginx or Laravel's local development server

From the repository root:

```bash
cd backend
cp .env.example .env
composer install
npm install
php artisan key:generate
php artisan migrate:fresh --seed
npm run build
php artisan serve
```

Admin: `http://localhost:8000`

Portal:

```bash
cd portal
cp .env.example .env
npm install
npm run build
npm run dev -- --host 0.0.0.0 --port 5174
```

Portal: `http://localhost:5174`; API: `http://localhost:8000/api/v1`.

Configure the shared Laravel `.env` with `APP_URL`, `APP_TIMEZONE=Asia/Dhaka`,
`APP_LOCALE=bn`, `APP_FALLBACK_LOCALE=en`, MySQL credentials, and
`PORTAL_URL=http://localhost:5174`. Set the portal `VITE_API_BASE_URL` to
`http://localhost:8000/api/v1`. Never commit `.env` or production secrets.

### Demo users and data

The default seeder creates demo admin roles and users with password `password`.
The password is for local QA only:

| Role | Email |
|---|---|
| Owner | `owner@example.com` |
| Manager | `manager@example.com` |
| Cashier | `cashier@example.com` |
| Worker | `worker@example.com` |

For a realistic month and end-to-end rehearsal, run only outside production:

```bash
cd backend
php artisan db:seed --class=DatabaseSeeder
php artisan db:seed --class=DemoMonthSeeder
```

The demo seeder is idempotent and exercises purchases, feedings, production,
sales, due collection, voucher redemption, and a partial return through the
production actions.

### VPS deployment

1. Provision Ubuntu/Debian with PHP 8.5-FPM, BCMath, required PHP extensions,
   Composer, MySQL 9.7, Node/npm, Nginx, Certbot, cron, and a queue supervisor.
2. Create a non-root deploy user and a private application directory under
   `/var/www/agro-firm`; set `storage/` and `bootstrap/cache/` ownership to the
   PHP-FPM/Nginx group.
3. Deploy the repository, copy a production `.env`, set
   `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL=https://app.example.com`,
   and configure `PORTAL_URL=https://portal.example.com`.
4. Install dependencies and build assets:
   ```bash
   composer install --no-dev --optimize-autoloader
   npm ci
   npm run build
   php artisan migrate --force
   php artisan storage:link
   php artisan config:cache
   php artisan route:cache
   php artisan view:cache
   ```
5. Configure Nginx for Laravel on `app.example.com` and the portal static build
   on `portal.example.com`. Add HTTPS redirect, CSP, `X-Frame-Options: DENY`,
   `X-Content-Type-Options: nosniff`, and `Referrer-Policy` headers.
6. Configure Certbot/ACME and verify HTTP-to-HTTPS redirect plus certificate renewal.
7. Run `php artisan queue:work --tries=3 --timeout=90` under Supervisor or
   systemd. Restart workers after deployments.
8. Register `php artisan schedule:run` in cron every minute in the Asia/Dhaka timezone.
9. Configure private backup storage and `BACKUP_ARCHIVE_PASSWORD`; restrict
   `.env`, private storage, logs, and database credentials to the application
   user.

### Data-entry rehearsal

Before launch, use the real staff to rehearse this sequence:

1. Buy feed and veterinary items.
2. Feed a unit and record a treatment/vaccine.
3. Record production.
4. Create a customer sale and collect a due payment.
5. Issue and redeem a voucher.
6. Record a partial restock return.
7. Review unit, sector, and farm reports.
8. Verify Owner/Manager can see cost and profit, while Worker/Cashier cannot
   see cost/profit pages or exports.

Record the staff's corrections, permissions, and unresolved workflows before
production data entry begins.

## AFMS operations: scheduler, queue, backups & restore

### Scheduler (cron)

Register Laravel's scheduler once on the server (Asia/Dhaka timezone):

```bash
* * * * * cd /path/to/agro/backend && php artisan schedule:run >> /dev/null 2>&1
```

Scheduled entries in `routes/console.php`:

- `reminders:run` daily at 06:00 — vaccine due/overdue and low-stock in-app alerts (R18).
- `backup:run` daily at 02:00 — database dump + `storage/app/private` and `storage/app/public` uploads.
- `backup:clean` daily at 02:30 — removes old backups using `config/backup.php` retention.

Check the schedule with `php artisan schedule:list`.

### Queue

The queue uses Laravel's `database` driver (`QUEUE_CONNECTION=database`; tables `jobs`, `job_batches`, `failed_jobs`). Run a worker:

```bash
php artisan queue:work --tries=3 --timeout=90
```

Keep it running with Supervisor or systemd (restart after deployments with `php artisan queue:restart`). Failed jobs can be inspected with `php artisan queue:failed`.

### Backups

`spatie/laravel-backup` is configured in `config/backup.php`:

- **Database:** the connection in `DB_CONNECTION` (MySQL) is dumped with `mysqldump` (must be installed on the server).
- **Uploads:** `storage/app/private` and `storage/app/public` (temporary receipt files and backup-temp are excluded).
- **Destination:** the `local` disk → `storage/app/private/{APP_NAME}/` (default folder `Laravel/` when `APP_NAME=Laravel`).
- **Retention:** 7 days all, 16 daily, 8 weekly, 4 monthly, 2 yearly (max 5 GB).
- **Encryption:** set `BACKUP_ARCHIVE_PASSWORD` in `.env` to encrypt backup archives (recommended in production; keep the password somewhere safe — it is required for restore).
- **Failure alerts:** set `BACKUP_NOTIFICATION_EMAIL` in `.env`. Success notifications are disabled.

Useful commands:

```bash
php artisan backup:run
php artisan backup:list
php artisan backup:monitor
php artisan backup:clean
```

### Restore instructions

1. Stop the app and queue worker so no writes happen during restore.
2. Locate the latest backup in `storage/app/private/{APP_NAME}/` (or download it from off-site storage).
3. Extract the archive into a temporary directory:
   - Unencrypted: `unzip YYYY-MM-DD-HH-II-SS.zip -d /tmp/afms-restore`
   - Encrypted: `7z x -p"$BACKUP_ARCHIVE_PASSWORD" YYYY-MM-DD-HH-II-SS.zip -o/tmp/afms-restore`
4. Restore the database from `/tmp/afms-restore/db-dumps/mysql-<database>.sql`:
   ```bash
   mysql -u <user> -p <database> < /tmp/afms-restore/db-dumps/mysql-<database>.sql
   ```
5. Restore uploads by copying the extracted `storage/app/private` and `storage/app/public` directories back into the app's `storage/app/` (preserve `storage/app/private/.gitignore` if needed). Fix ownership, e.g. `chown -R www-data:www-data storage`.
6. Clear cached config/state and restart workers:
   ```bash
   php artisan config:clear
   php artisan cache:clear
   php artisan queue:restart
   ```
7. Verify login, customers/sales, vouchers, and a receipt download. Take a fresh backup after verification.

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).
