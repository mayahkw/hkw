# HKW-00 acceptance evidence

Status: **in progress** as of 2026-12-02. The implementation checks below were last run on 2026-11-27. Do not start HKW-01 until the pending acceptance items pass.

## Implemented

- Initialized Git on branch `main`.
- Created Laravel 13 application scaffold with Vue 3, TypeScript, Inertia 2, Vite, and Pinia; no tenant or business features are wired.
- Added Docker Compose services for Laravel, Vite, PostgreSQL, and Redis, with dependency health checks and persistent local volumes.
- Added `.github/workflows/ci.yml` for PHP 8.5, PostgreSQL 18, Redis 8, Pint, Laravel tests, and the Node 24 production build. Its remote GitHub Actions run is pending; adding a workflow file alone does not satisfy that verification.
- Added local/CI/staging setup guidance, staging variable template, synthetic development-only seeder, ADR 0001, and technical standards.
- Dependency locks for Composer and npm are tracked. `.env`, `vendor`, `node_modules`, and build output are ignored by Git.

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

## Docker Compose validation (2026-12-02)

| Check | Result |
|---|---|
| Docker Engine | Passed; Docker Desktop server 29.10.1 available |
| Runtime image | Passed; container PHP 8.5.13 |
| Compose services | Passed; Laravel healthy, PostgreSQL healthy, Redis healthy, Vite running |
| PostgreSQL migrations | Passed; all 3 framework migrations applied |
| Redis connectivity | Passed; `redis-cli ping` returned `PONG` |
| Laravel endpoints | Passed inside the app container; `/up` rendered the healthy page and `/api/v1/health` returned `{"status":"ok"}` |
| `docker compose exec app php artisan test` | Passed: 4 tests, 18 assertions |
| `docker compose exec app vendor/bin/pint --test` | Passed: 28 files |
| `docker compose exec vite npm run build` | Passed; 773 modules transformed and Vite production assets emitted |
| CI workflow YAML syntax | Passed with Ruby Psych parser; remote GitHub Actions execution is still pending |
| Host-side curl to `127.0.0.1:8000` | Not verified from the Codex execution sandbox; container health checks and in-container HTTP requests passed |

The `Dockerfile` base image was corrected from PHP 8.4 to PHP 8.5 to match the project standard. This change is currently uncommitted after commit `387f464` (`Inicio`).

## Pending acceptance

- Push the local changes once the GitHub remote is reachable, then verify the workflow run against PostgreSQL and Redis.

The remote `origin` is configured and SourceTree reached it, but GitHub rejected the push because its OAuth credential lacks the `workflow` scope. No update was published, so remote CI could not run. Local Compose checks pass; they do not substitute for the pending remote CI run.

## Kettle Code domain check (2026-12-02)

- Kettle has an enabled `hkw.test` virtual host with `DocumentRoot` at this repository's `public/` directory and SSL enabled.
- A direct shell request could not resolve `hkw.test` in the command environment. The user's browser successfully loaded the site after the local configuration fix below, so browser access is verified.
- The current ignored local `.env` was copied from `.env.example` for the Docker Compose stack; it points to the Compose PostgreSQL and Redis services. This is not the prior Kettle/MySQL host configuration, so do not assume `hkw.test` is currently backed by the same settings.
- Historically, the browser reload initially reproduced `RedisException: getaddrinfo for redis failed`. Changing the local Kettle `.env` to file sessions/cache and a synchronous queue made the browser render the HKW welcome page. The current `.env` has since been replaced with the Compose template above.
- Next local step: verify `/up` and `/api/v1/health` through `https://hkw.test`, then decide whether to keep the original Docker/PostgreSQL/Redis acceptance or explicitly revise it for the Kettle-based local workflow.

This local Kettle route would verify the virtual host, but it does not satisfy the existing HKW-00 Compose/PostgreSQL/Redis CI acceptance. Keep the epic in progress unless the roadmap's acceptance is explicitly revised.

## Rollback

Revert the HKW-00 repository commit to remove the scaffold. For a disposable local database, use `docker compose down -v` to remove named Postgres/Redis volumes. Do not remove persistent volumes in any shared or production environment as a code rollback.
