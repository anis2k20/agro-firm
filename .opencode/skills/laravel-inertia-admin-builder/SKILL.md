---
name: laravel-inertia-admin-builder
description: Use when creating or changing admin modules in the Laravel app - migrations, models, factories, FormRequests, policies/permissions, Actions/Services, Inertia controllers and pages, routes, or Pest tests.
---

## Checklist for every admin module
1. Migration matches PLAN.md section 6 exactly (types, lengths, FKs, on-delete, indexes, VOID columns). Never edit a migration that already ran.
2. Model: explicit `$fillable`, casts (`decimal:2` / `decimal:3` / `decimal:4` kept as strings, enums, dates), relationships. Factory included.
3. FormRequest per create/update: exact rules from PLAN.md; foreign IDs via `Rule::exists`; Bangla messages come from `lang/bn`.
4. Permission: route middleware `can:` using names from PLAN section 3, plus a Policy for record-level checks.
5. Business logic in `app/Actions/*` or `app/Services/*`. Controller only: validate → call action → `Inertia::render` or redirect with flash.
6. Props sent to Inertia are built with Resources/DTOs. Roles without `reports.profit` never receive cost, profit or purchase price fields.
7. Pest tests: success, 422, 403 per role, 401, plus every R-rule and golden example the module touches.
8. Run `php artisan test` and `php artisan route:list`; show output.

## Never
Raw SQL in controllers, float math, `$guarded = []`, deleting posted rows, business logic in models/controllers/Vue.
