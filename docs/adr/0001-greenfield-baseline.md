# ADR 0001: Greenfield baseline

- Status: accepted for HKW-00; tenancy and module behavior remain future decisions.
- Date: 2026-11-27

## Context

HKW starts from a clean repository. The roadmap proposes a modular Laravel monolith, Vue 3, TypeScript, Inertia, Pinia, PostgreSQL, Redis, Docker, and CI. Framework and runtime versions must be compatible and pinned by lockfiles. This decision does not implement tenant isolation, module activation, business schemas, Odoo integration, or production deployment.

## Decisions

- Laravel 13, PHP 8.5, Vue 3, TypeScript, Inertia 2, Vite, and Pinia form the initial stack. Composer and npm lockfiles freeze resolved dependencies.
- Kettle Code serves the local application from `public/` over HTTPS and provides MySQL. PostgreSQL 18 is the CI database and the expected staging database. SQLite in memory remains available for fast isolated tests.
- Local development uses file storage for cache and sessions and runs jobs synchronously. The CI workflow provisions Redis 8. The former Compose environment remains available as a reference.
- Keep one Laravel application and one deployable monolith. Future modules use the roadmap's `modules/<Module>` boundary; do not create service boundaries before justified.
- CI uses least-privilege read-only repository permission, locked dependencies, migrations, backend tests, style checks, and frontend production compilation.
- `.env` is local and ignored. Committed environment examples use conspicuously local-only values; production credentials must come from a secret manager.
- Staging is a deployment target, not a shared local secret or a claim of infrastructure provisioned by HKW-00. Its variables and procedure are documented separately.

## Tenancy and module guardrails

- A tenant is the SaaS customer boundary; legal companies and branches are separate records inside that context.
- Keep the platform core mandatory. Optional modules may be enabled at tenant and company level, while user permissions remain a separate concern.
- Separate global module installation from tenant/company activation. Deactivation must retain data; export and deletion are distinct, explicit operations.
- Validate module dependencies, version compatibility, and migrations before activation. Cross-module data exchange uses explicit contracts; do not share internal tables by convention.
- Keep a modular monolith. Consider service extraction only when a concrete operational or scaling need is documented.

These are architecture constraints for later epics only. HKW-00 creates no tenant schema, module registry, authorization policies, or activation logic.

## Consequences

- Clean checkouts reproduce dependency versions with `composer.lock` and `package-lock.json`.
- Verify migrations against MySQL locally and PostgreSQL in CI when database changes depend on engine behavior.
- This baseline is not a production security review. Authentication, authorization, tenant isolation, backup recovery, and production deployment are handled by later epics.

## Version evidence

Versions were selected from the installed official Laravel project scaffold and resolved stable package lockfiles on 2026-11-27: Laravel 13.44.1, Inertia Laravel 2.0.28, Vue 3.5.46, TypeScript 5.9.3, Vite 8.4.0, and Pinia 4.1.0. Vue documents first-class TypeScript and Vite tooling. Compose service health checks are used so application startup waits for ready dependencies.
