# Technical standards

These standards apply to the initial repository and are extended through reviewed ADRs.

## Repository and changes

- Keep the Laravel app as a modular monolith. Core platform primitives belong in `app/Core`; optional business capabilities belong under `modules/<Module>` with a manifest, source, migrations, resources, and tests.
- Keep shared contracts in `contracts/`, desktop code in `apps/mia-desktop/`, and agent code in `services/mia-agent/`. Create only the baseline directories until their epics begin.
- Use small pull requests with linked roadmap story, acceptance evidence, migration/rollback notes, and risk notes. No secrets, customer data, or generated build output in Git.
- Use UTF-8, LF, final newline, two spaces in YAML/JSON/TS/Vue/Markdown and four spaces in PHP. PHP formatting is Laravel Pint.

## PHP and Laravel

- PHP 8.4; Laravel 13. Follow PSR-12 and Laravel conventions; namespaces map through Composer PSR-4.
- Validate at request boundaries; use Form Requests, policies, transactions, and typed service interfaces as complexity warrants. Keep controllers thin.
- Migrations must be forward-safe and have a documented rollback or recovery procedure. Never edit an already released migration to change deployed behavior.
- Automated tests use PHPUnit. CI runs migrations and tests on PostgreSQL, Pint in check mode, and frontend build/type checks.

## Frontend

- Vue 3 Composition API with `<script setup lang="ts">`, TypeScript strict mode, Inertia, Vite, and Pinia for shared client state.
- Prefer typed props and page data; run `vue-tsc` in the production build. Keep API contracts explicit and avoid duplicating server authority in client state.
- Use semantic HTML, keyboard operation, visible focus, and labels for interactive controls.

## Data and security

- PostgreSQL is authoritative application storage; Redis is ephemeral coordination/cache/queue/session storage unless a later ADR says otherwise.
- Configuration and credentials come from environment or a secret manager, never source code. Local example credentials are not reusable outside development.
- Default to least privilege; validate access server-side. Tenant isolation must cover HTTP, jobs, files, search, cache, and integrations when HKW-01 begins.
- Log operational events without secrets or unnecessary personal data. Use UTC for stored timestamps and explicit display time zones.

## Dependencies and delivery

- Commit Composer and npm lockfiles. Upgrade dependencies deliberately, review release notes/security advisories, and update both manifests and locks together.
- Pin container major versions and use health checks for required services. Production images and deployment policy require a separate infrastructure ADR.
- CI is the merge gate: install from lockfiles, migrate, run tests and static/style checks, and compile the frontend.
