---
name: security-audit
description: Perform a strict security and architectural audit on the Agro Farm Laravel + Vue 3 + MySQL codebase (Admin Inertia app at repo root, Customer Portal PWA in portal/) before committing or deploying a module.
---

# Security Audit Skill

When invoked, inspect all recently created or modified files in `app/`, `routes/`, `database/migrations/`, `resources/js/`, and `portal/src/` against the checklist below. Report exact file paths, line numbers, risk severity (`CRITICAL`, `HIGH`, `MEDIUM`, `LOW`), and apply fixes immediately for `CRITICAL`/`HIGH`.

## Severity Levels

- **CRITICAL** — security vulnerability that must block merge: auth bypass, IDOR, SQL injection, race condition, token exposure, forbidden data leakage.
- **HIGH** — must fix before merge: missing validation, missing authorization, data exposure, unsafe file handling, missing audit logging.
- **MEDIUM** — should fix: missing security headers, missing indexes, missing rate limiting.
- **LOW** — best practice / hygiene.

## 0. Scope

Files to inspect: `app/` (Models, `Http/Controllers`, `Http/Requests`, `Policies`, `Actions`, `Services`, `Support`, `Enums`), `routes/`, `database/migrations/`, `resources/js/` (admin frontend), `portal/src/` (portal frontend), config files, `.env.example`.

## 1. Laravel Backend Audit Checklist

- [ ] **Mass Assignment:** Search for `$request->all()`, `Model::unguard()`, or missing `$fillable` on Eloquent models.
  - Severity: HIGH
- [ ] **Missing Validation:** Verify every `POST`, `PUT`, `PATCH` controller method uses a dedicated `FormRequest` class with strict types, min/max bounds, and enum/exists rules.
  - Severity: HIGH
- [ ] **Missing Authorization / IDOR:** Verify every controller action calls `$this->authorize(...)` or middleware policy, and every Customer Portal query filters by the authenticated user (`->where('customer_id', $user->id)` or BelongsToUser scope). Never trust client-supplied `user_id` or `customer_id`.
  - Severity: CRITICAL
- [ ] **SQL Injection:** Search for `whereRaw`, `selectRaw`, `orderByRaw`, `havingRaw`, and `DB::statement`. Confirm all user inputs use parameter bindings and sort columns use strict allowlists.
  - Severity: CRITICAL
- [ ] **Transactions & Row Locking:** Confirm multi-step ledger entries and stock deductions run inside `DB::transaction()` and use `lockForUpdate()` on every row they read then write. Prevents negative stock and double-spend race conditions.
  - Severity: CRITICAL
- [ ] **File Upload Safety:** Check that uploaded files validate real MIME types (not just extension), enforce max size limit, generate random UUID filenames (`Str::uuid()`), and store on the private disk (`storage/app/private`) — never directly in `public/`.
  - Severity: HIGH
- [ ] **Data Exposure:** Confirm controllers return `JsonResource` classes (explicit whitelists) rather than raw Eloquent models. Portal responses must never include forbidden keys: `cost`, `unit_cost`, `total_cost`, `profit`, `livestock_unit_id`, `supplier`, `created_by`, or other customers' data.
  - Severity: HIGH
- [ ] **Audit Logging:** Confirm financial voiding, sale cancel/return, role changes, and stock adjustments write entries to the audit log with `actor_id`, `action`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `ip_address`, `user_agent`.
  - Severity: HIGH
- [ ] **Security Headers:** Confirm CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, and `Referrer-Policy` are configured.
  - Severity: MEDIUM

## 2. Vue 3 Frontend Audit Checklist

- [ ] **XSS Risks:** Search for `v-html`; verify `DOMPurify.sanitize()` is applied. Check dynamic `:href` bindings; reject `javascript:` or `data:` payloads.
  - Severity: HIGH
- [ ] **Token Storage:** Search for `localStorage` and `sessionStorage` to ensure no auth tokens or sensitive PII are stored client-side.
  - Severity: CRITICAL
- [ ] **File Uploads:** Confirm file uploads use `FormData` cleanly; do not trust client-side validation alone.
  - Severity: MEDIUM

## 3. Database & Configuration Audit Checklist

- [ ] **Money Precision:** Confirm all currency/amount columns use `DECIMAL(12,2)`; quantities use `DECIMAL(12,3)`; unit costs use `DECIMAL(12,4)`. Never `float`/`double`.
  - Severity: CRITICAL
- [ ] **Foreign Keys & Indexes:** Confirm foreign keys use `constrained()` and frequent filter columns have indexes; composite indexes on `(customer_id, status)` and `(farm_unit_type, transaction_date)` style columns.
  - Severity: MEDIUM
- [ ] **Append-only ledgers:** Rows in `unit_events`, `feedings`, `treatments`, `productions`, `expenses`, `purchases` must have `voided_at`, `void_reason`, `voided_by`. Never hand-edit or delete these rows; void or reverse instead.
  - Severity: CRITICAL
- [ ] **Zero Secrets:** No hardcoded API keys, DB credentials, or secrets in code or tests. `APP_DEBUG=false` in production configs.
  - Severity: HIGH
- [ ] **Tests:** Verify Pest feature tests exist for: (a) wrong role → 403, (b) cross-customer IDOR → 403/404, (c) validation failure → 422, (d) unauthenticated → 401, and (e) forbidden keys never appear in any portal response.

  - Severity: CRITICAL

## 4. Portal Security Checklist (rule R19)

- [ ] **Customer Account scoping:** `CustomerAccount` model exists; Sanctum token has ability `portal`; middleware `EnsurePortalCustomer` present on portal routes.
- [ ] **Query scoping:** Every portal query is scoped by customer; another customer's record returns 404.
- [ ] **Resource whitelists:** Portal API resources are explicit whitelists; forbidden keys (`cost`, `unit_cost`, `total_cost`, `profit`, `livestock_unit_id`, `supplier`, `created_by`) never appear.

## 5. How to Run This Audit

1. Search the codebase for each unchecked item (grep for the quoted code patterns).
2. For each violation, record: exact file path, line number, severity, and the fix.
3. Apply fixes immediately for `CRITICAL`/`HIGH`; report `MEDIUM`/`LOW` for tracking.
4. Re-run until all boxes are checked for the current milestone scope.

## Report Format

For each finding, output: `FILE:LINE - SEVERITY - description - fix`.
