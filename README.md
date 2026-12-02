# HKW Platform

Greenfield modular monolith foundation using Laravel 13, Vue 3, TypeScript, Inertia, and Pinia. Work is limited to roadmap epic HKW-00; no tenant, business, integration, analytics, or AI feature is implemented.

## Quick start

See [Local, CI, and staging environments](docs/environments.md). For Docker Desktop:

```sh
cp .env.example .env
php artisan key:generate
docker compose up --build
```

In a second terminal, apply migrations:

```sh
docker compose exec app php artisan migrate
```

Open `http://localhost:8000`. The starter stack provides PostgreSQL, Redis, Laravel, and Vite. Never reuse the example credentials outside a disposable local environment.

## Quality checks

```sh
composer install
npm ci
php artisan test
vendor/bin/pint --test
npm run build
```

GitHub Actions runs PostgreSQL migrations, backend tests, Pint, and the production frontend build. Unit/feature tests default to in-memory SQLite for speed; CI also requires the migrations to pass against PostgreSQL.

## Repository map

- `app/Core/` — reserved for cross-cutting core primitives.
- `modules/<Module>/` — reserved module boundary described in the roadmap.
- `resources/js/` — Vue 3 / TypeScript client.
- `contracts/` — future versioned shared contracts.
- `apps/mia-desktop/` and `services/mia-agent/` — reserved for later MIA epics.
- `docs/adr/` — accepted architecture decisions.
- `docs/TECHNICAL-STANDARDS.md` — coding and delivery standards.
- `docs/environments.md` — local setup, CI, and staging expectations.

## Roadmap

See [HKW-GREENFIELD-ROADMAP.md](docs/roadmap/HKW-GREENFIELD-ROADMAP.md) for the full backlog and current status. ADR 0001 records the initial stack decision. HKW-00 does not authorize starting later epics.
