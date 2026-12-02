# Environments

## Local

1. Install Git, Docker Desktop with the Compose plugin, PHP 8.4 with PostgreSQL/Redis extensions, Composer 2, Node 24, and npm.
2. Copy `.env.example` to `.env`; the included values are local-only. Generate a key with `php artisan key:generate`.
3. Run `docker compose up --build` to start PostgreSQL, Redis, Laravel, and Vite. The first run installs PHP and Node dependencies from committed lockfiles.
4. In another terminal run `docker compose exec app php artisan migrate`.
5. Open `http://localhost:8000`. Stop services with `docker compose down`; named database/cache volumes remain. `docker compose down -v` removes local data.

Without Docker, install locked dependencies with `composer install` and `npm ci`, set `.env` to point to local PostgreSQL/Redis, then run `php artisan serve` and `npm run dev` in separate terminals.

## CI

GitHub Actions provisions disposable PostgreSQL and Redis services. It installs from lockfiles, applies migrations, runs PHPUnit, checks Pint formatting, and compiles Vue/TypeScript assets. No production or staging credentials are required.

## Staging

Staging is expected to use managed PostgreSQL and Redis, HTTPS, a protected environment, and a secret store. Deployment credentials and infrastructure are intentionally not provisioned in HKW-00. Before any deployment, create secrets out of band, set `APP_ENV=staging`, `APP_DEBUG=false`, configure database/cache/session/queue/object-storage settings, run reviewed migrations, verify health and smoke checks, and retain a previous deploy for rollback. Never use `.env.example` values in staging.
