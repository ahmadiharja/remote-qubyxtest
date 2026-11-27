# Remote QA

This repository begins with the active staging release `policy-four-fixes-20261101` of `remote.qubyxtest.xyz`. The checked-in static assets reflect the files served from the staging webroot. Vite bundles are generated from source.

## Synchronization review

- [API entry point](routes/api.php) registers `POST /api/sync`.
- [Synchronize controller](app/Http/Controllers/Synchronize.php) handles workstation updates, history, and task data.
- [Native history timestamps](app/Services/Operations/NativeHistoryTimestamp.php) resolve UTC epochs and local-clock values from supported client builds.
- [Timestamp unit tests](tests/Unit/NativeHistoryTimestampTest.php) and [schedule timezone tests](tests/Feature/TaskScheduleTimezoneTest.php) cover those paths.

## Local setup

Use PHP 8.2 or later, Composer, Node.js, npm, and a dedicated local database.

1. Copy `.env.example` to `.env` and configure local database credentials.
2. Run `composer install` and `php artisan key:generate`.
3. Run `npm ci` and `npm run build`.

The [local SQL baseline](database/schema/local_baseline.sql) contains schema definitions. PHPUnit uses an in-memory SQLite database and an array mailer.
