# HKW Platform

Greenfield modular monolith foundation using Laravel 13, Vue 3, TypeScript, Inertia, and Pinia. HKW-01 is in progress with the organization hierarchy and access policies in place.

## Quick start

Start Apache, PHP 8.5, and MySQL in Kettle Code. Set up `hkw.test` to serve this repository's `public/` directory and enable HTTPS. Keep your existing `.env`, or copy `.env.example` on a clean checkout and enter the credentials for your local MySQL database.

```sh
composer install
npm ci
npm run build
php artisan migrate --no-interaction
```

On a clean checkout, run `php artisan key:generate --no-interaction` after installing Composer dependencies and before opening the site. Open `https://hkw.test` once the database and assets are ready. See the [environment guide](docs/environments.md) for the full setup.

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

See [HKW-GREENFIELD-ROADMAP.md](docs/roadmap/HKW-GREENFIELD-ROADMAP.md) for the full backlog and current status. ADR 0001 records the initial stack decision.
