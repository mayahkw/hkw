# Environments

## Local development with Kettle Code

1. In Kettle, start Apache, PHP 8.5 with the MySQL extension, and MySQL. Point the `hkw.test` site directly to the repository's `public/` directory and turn on HTTPS.
2. Keep your existing `.env`. On a clean checkout, copy `.env.example` to `.env`, create or select the local `hkw` database, and enter the MySQL user and password for that database. The template uses `127.0.0.1:3306`, the usual local address. Update it if your Kettle setup differs.
3. Install locked dependencies with `composer install` and `npm ci` using PHP 8.5 and Node 24. Generate a Laravel key with `php artisan key:generate --no-interaction` only if `APP_KEY` is empty.
4. After changing an existing `.env`, run `php artisan config:clear --no-interaction`. Run `php artisan migrate --no-interaction` to apply pending migrations to the local MySQL database.
5. Run `npm run build` and open `https://hkw.test`. Rebuild after changing frontend files. Apache serves the built assets directly.

For local development, Laravel stores sessions and cache in files and runs queued jobs in the same request. Kettle and MySQL are sufficient to serve the app. If switching from the former Docker setup, stop only the HKW containers with `docker compose stop` to retain their volumes. MySQL uses its own database independently of the old Docker database.

## CI

GitHub Actions runs the same checks in two jobs, one with disposable MySQL 8.4 and one with disposable PostgreSQL 18. Each job provisions Redis, installs from lockfiles, applies migrations, runs PHPUnit, checks Pint formatting, and compiles Vue/TypeScript assets. CI uses its own local container credentials.

## Staging

Staging is expected to use managed PostgreSQL and Redis, HTTPS, a protected environment, and a secret store. Deployment credentials and infrastructure are intentionally not provisioned in HKW-00. Before any deployment, create secrets out of band, set `APP_ENV=staging`, `APP_DEBUG=false`, configure database/cache/session/queue/object-storage settings, run reviewed migrations, verify health and smoke checks, and retain a previous deploy for rollback. Never use `.env.example` values in staging.
