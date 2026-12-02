# HKW-00 acceptance evidence

Status: **accepted** as of 2026-12-02. HKW-00 acceptance criteria passed. HKW-01 is now the next eligible epic and has not been started.

## Implemented

- Initialized Git on branch `main`.
- Created Laravel 13 application scaffold with Vue 3, TypeScript, Inertia 2, Vite, and Pinia; no tenant or business features are wired.
- Added Docker Compose services for Laravel, Vite, PostgreSQL, and Redis, with dependency health checks and persistent local volumes.
- Added `.github/workflows/ci.yml` for PHP 8.5, PostgreSQL 18, Redis 8, Pint, Laravel tests, and the Node 24 production build. GitHub Actions run 1 passed for commit `042fc7a`: [view CI run](https://github.com/mayahkw/hkw/actions/runs/46980290288).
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
| CI workflow YAML syntax | Passed with Ruby Psych parser; GitHub Actions run 1 passed on commit `042fc7a` |
| Host-side curl to `127.0.0.1:8000` | Not verified from the Codex execution sandbox; container health checks and in-container HTTP requests passed |

The `Dockerfile` uses PHP 8.5 to match the project standard. The published `main` branch is synchronized at commit `042fc7a`.

## Acceptance result

**Passed.** The reproducible clone setup is documented, local Compose checks pass, GitHub Actions passed migrations/tests and frontend/Pint checks, and no live secret is tracked. The working tree was clean when acceptance was confirmed.

The remote is `origin`; the branch is synchronized. An initial SourceTree push was rejected for missing OAuth `workflow` scope; after authentication was corrected, the normal push succeeded and CI passed.

## Kettle Code domain check (2026-12-02)

- Kettle has an enabled `hkw.test` virtual host with `DocumentRoot` at this repository's `public/` directory and SSL enabled.
- A direct shell request could not resolve `hkw.test` in the command environment. The user's browser successfully loaded the site after the local configuration fix below, so browser access is verified.
- The current ignored local `.env` was copied from `.env.example` for the Docker Compose stack; it points to the Compose PostgreSQL and Redis services. This is not the prior Kettle/MySQL host configuration, so do not assume `hkw.test` is currently backed by the same settings.
- Historically, the browser reload initially reproduced `RedisException: getaddrinfo for redis failed`. Changing the local Kettle `.env` to file sessions/cache and a synchronous queue made the browser render the HKW welcome page. The current `.env` has since been replaced with the Compose template above.
- Current local runtime is Docker Compose, not the earlier Kettle/MySQL setup. The Kettle domain may need its own host-oriented `.env` before use; this does not affect the accepted Compose configuration.

The prior Kettle check is historical evidence only; the accepted runtime and CI baseline is Docker Compose with PostgreSQL and Redis.

## Rollback

Revert the HKW-00 repository commit to remove the scaffold. For a disposable local database, use `docker compose down -v` to remove named Postgres/Redis volumes. Do not remove persistent volumes in any shared or production environment as a code rollback.
