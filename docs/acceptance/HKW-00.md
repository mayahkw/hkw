# HKW-00 acceptance evidence

Status: **in progress** as of 2026-12-02. The implementation checks below were last run on 2026-11-27. Do not start HKW-01 until the pending acceptance items pass.

## Implemented

- Initialized Git on branch `main`.
- Created Laravel 13 application scaffold with Vue 3, TypeScript, Inertia 2, Vite, and Pinia; no tenant or business features are wired.
- Added Docker Compose services for Laravel, Vite, PostgreSQL, and Redis, with dependency health checks and persistent local volumes.
- Added CI jobs for PostgreSQL migrations/tests, Pint, and Vue/TypeScript production build.
- Added local/CI/staging setup guidance, staging variable template, synthetic development-only seeder, ADR 0001, and technical standards.
- Committed dependency locks for Composer and npm. `.env`, `vendor`, `node_modules`, and build output are ignored by Git.

## Local validation

| Check | Result |
|---|---|
| `php artisan test` | Passed: 4 tests, 18 assertions |
| `vendor/bin/pint --test` | Passed |
| `npm ci --ignore-scripts --no-audit --no-fund` | Passed |
| `npm run build` | Passed; Vite production manifest emitted |
| `DB_CONNECTION=sqlite DB_DATABASE=:memory: php artisan migrate --force` | Passed; all 3 framework migrations applied |
| Ruby YAML parse of `compose.yaml` and `.github/workflows/ci.yml` | Passed |
| `git check-ignore .env vendor node_modules public/build` | All paths ignored |
| Clean clone of commit `3459aab`, Composer/npm install, app key generation, tests, Pint, build, SQLite migrations | Passed; clone ended clean |
| Tracked credential review | Passed; no generated `.env` or live credentials tracked; checked-in values are blank or local/test-only examples |

## Pending acceptance

- Start the full Compose stack and verify PostgreSQL, Redis, Laravel, Vite, and their health checks.
- Run the configured CI workflow against PostgreSQL and Redis.

Docker Desktop, `psql`, `redis-server`, and Homebrew are not installed in the current host environment. The repository has no configured remote, so there is no CI runner available from this workspace. The local Laravel tests and migration check used in-memory SQLite; they do not substitute for PostgreSQL/Redis Compose and CI verification.

## Kettle Code domain check (2026-12-02)

- Kettle has an enabled `hkw.test` virtual host with `DocumentRoot` at this repository's `public/` directory and SSL enabled.
- A direct shell request could not resolve `hkw.test` in the command environment. The user's browser successfully loaded the site after the local configuration fix below, so browser access is verified.
- The untracked local `.env` now points `APP_URL` to `https://hkw.test`, uses MySQL on `127.0.0.1:3306`, and uses file sessions/cache with a synchronous queue. `REDIS_HOST` is set to `127.0.0.1` for any future local Redis service; Redis is not required by these selected drivers.
- The browser reload initially reproduced `RedisException: getaddrinfo for redis failed`. After changing local `.env` to `SESSION_DRIVER=file`, `CACHE_STORE=file`, and `QUEUE_CONNECTION=sync`, then clearing Laravel's config cache, the browser rendered the HKW welcome page. `php artisan config:show` confirmed the selected app URL/cache/session/queue settings; `php artisan test` passed (4 tests, 18 assertions).
- Next local step: verify `/up` and `/api/v1/health` through `https://hkw.test`, then decide whether to keep the original Docker/PostgreSQL/Redis acceptance or explicitly revise it for the Kettle-based local workflow.

This local Kettle route would verify the virtual host, but it does not satisfy the existing HKW-00 Compose/PostgreSQL/Redis CI acceptance. Keep the epic in progress unless the roadmap's acceptance is explicitly revised.

## Rollback

Revert the HKW-00 repository commit to remove the scaffold. For a disposable local database, use `docker compose down -v` to remove named Postgres/Redis volumes. Do not remove persistent volumes in any shared or production environment as a code rollback.
