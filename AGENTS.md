# AGENTS.md — Agro Farm Management & Customer Portal (Laravel API + Vue 3 SPA + MySQL)

Paths: repo `agro/` = `backend/` (Laravel + Inertia admin panel), `frontend/` (customer portal SPA), `.opencode/skills/`, `PLAN.md`, `AGENTS.md`. Laravel-relative paths (`app/`, `routes/`, `database/`, `tests/`, `config/`) live under `backend/`; admin Vue code lives in `backend/resources/js/`; portal Vue code in `frontend/src/`. `backend/resources/views/` contains ONLY the Inertia root view `app.blade.php` (plus error/mail views); no Blade admin pages.

## 1. System Overview & Stack
- **Domain:** farm management with separate and consolidated accounting for **Pond Fisheries**, **Cattle**, **Goats**; inventory/feed/medicine stock; **Customer Portal** (catalog, orders, payment receipts, invoices).
- **Backend:** Laravel modular monolith `Controller -> FormRequest -> Action/Service -> Policy -> Model`, MySQL 8.0.16+, Redis (queue, cache, rate limits). Auth: `web` session guard + Fortify (2FA, password reset) for the admin panel; Sanctum SPA session cookies for the customer portal API. Tests: Pest + Larastan.
- **Admin panel:** Laravel + **Inertia** + Vue 3 `<script setup lang="ts">` (strict) + Tailwind inside `backend/`. Pages in `backend/resources/js/Pages/**`, layouts in `Layouts/`, shared components in `Components/`. Navigation is client-side (`<Link>`/`router`), so there are NO full page reloads between admin pages.
- **Customer portal:** separate Vue 3 SPA in `frontend/` (Pinia, Tailwind, Axios) using the JSON API.
- **Separation:** Admin = Inertia pages under `/admin/*` (`routes/web.php`); Customer portal = JSON API `/api/v1/portal/*` (`routes/api.php`). Separate route groups, middleware stacks, props/Resources and login flows. There is no `/api/v1/admin/*`. Public (no auth) routes are an explicit allowlist in `PLAN.md`.
- **Deployment model:** single origin (portal SPA served at `/`; Laravel serves `/admin`, `/api`, `/sanctum`, `/build`) so no CORS and `SameSite=Lax` cookies. Details: PLAN security section.

## 2. Working Rules
- Read `PLAN.md` sections 0, 1 and only the sections for the current phase/module (named by the user). Implement only what is asked.
- Before coding, list files to create/edit and any ambiguity. Ambiguity about money, stock, permissions or auth = STOP and ask.
- No new packages without asking (approved list: PLAN section 0). Never edit an already-run migration; add a new one.
- Never weaken a security control, test, or middleware to make something pass. If a security rule blocks the task, stop and explain.
- A task is done only when its tests pass AND its security gate (PLAN section 10) is satisfied. Show command output.
- Commands: backend `cd backend && php artisan test && ./vendor/bin/pint --test && ./vendor/bin/phpstan analyse && composer audit`; admin Vue `cd backend && npm run lint && npm run type-check && npm run build && npm audit --omit=dev`; portal `cd frontend && npm run lint && npm run type-check && npm run build && npm audit --omit=dev`.
- Do not run `git commit/push`, `composer require`, `npm install`, `migrate:fresh` on non-local DBs, or delete files without asking.
- Before finishing a phase, run skill `security-audit` (report mode) and fix CRITICAL/HIGH findings.

## 3. Security Rules — NEVER VIOLATE (IDs are referenced by tests and the audit skill)
**S1 Trust boundary.** Never trust the client: roles, user/customer IDs, prices, totals, stock, status, file type, file name, redirect URLs all come from the server. Frontend guards are UX only; the backend decides.

**S2 Authorization / IDOR.**
- Every admin web route has `auth` + 2FA-verified + `role:` middleware; every portal API route has `auth:sanctum` + `customer`; both AND a Policy/`$this->authorize()` on the record. Only the explicit public allowlist is unauthenticated.
- Portal queries are scoped by the authenticated customer in the query itself (global scope or `$request->user()->orders()`), never by a client-supplied `customer_id`. Cross-customer access returns **404** (not 403).
- Staff are limited to their assigned farm units (`farm_unit_user`) except `super_admin`/`accountant`. Nested IDs (e.g. `order_id` on a receipt) are validated as belonging to the caller.
- Portal URLs use non-guessable public IDs (ULID/random `order_no`), never auto-increment IDs.

**S3 Validation & mass assignment.** Dedicated `FormRequest` for every POST/PUT/PATCH/DELETE with types, min/max, enums, scoped `exists`. No `$request->all()`, no `unguard()`, no `$guarded = []`. `role`, `is_active`, `two_factor_*`, `password`, `*_by`, `status`, `verified_*` are never `$fillable`; set only inside dedicated Actions. Register endpoint hard-codes role `customer`.

**S4 Money, ledger & stock integrity.**
- Money `DECIMAL(15,2)` (unit cost may use `DECIMAL(15,4)`), never float/double; calculate with `bcmath` via one `Money` helper. Amounts positive; direction comes from `entry_type`.
- Posted `ledger_entries`, `stock_movements`, `payment_receipts`, `audit_logs` are append-only: no update of financial fields, no delete, no `softDeletes()`. Corrections = reversal/void rows with reason, linked to the original.
- Multi-table money/stock writes run in one `DB::transaction()` with `lockForUpdate()` on every row read-then-written (product, order, voucher sequence). Stock can never go negative (service check + DB `CHECK`).
- Order totals and prices are recomputed on the server from DB prices; `unit_price` is snapshotted. Quantity bounds are enforced.
- POSTs that create orders, receipts or ledger entries require an `Idempotency-Key` (unique per user) to stop double submission/replay.
- Closed accounting periods reject new/backdated entries.

**S5 Injection family.** Eloquent or bound Query Builder only. No variables inside `whereRaw/selectRaw/orderByRaw/havingRaw/DB::statement`; sort columns/directions via allowlist. No `exec/shell_exec/unserialize` on input, no user-supplied URLs fetched server-side (SSRF), no `{!! !!}` with user data, no file paths from the client (look files up by ID). CSV/Excel exports neutralize cells starting with `= + - @`.

**S6 Authentication & sessions.**
- Session cookies for admin (web guard) and portal (Sanctum SPA stateful): `HttpOnly`, `Secure`, `SameSite=Lax`, CSRF cookie flow, session regenerated on login, invalidated on logout/password change/deactivation. No tokens in `localStorage/sessionStorage`.
- Separate logins: admin login page `/admin/login` (staff only) and `/api/v1/portal/auth/login` (customers only); identical generic error messages (no account/role enumeration).
- Passwords: min 12, mixed case, number, `uncompromised`; hashed cast; `is_active` checked on every request.
- All staff roles require TOTP 2FA (enrollment forced before any other route); 2FA secret/recovery codes encrypted/hashed. Sensitive actions require recent re-auth (step-up, 15 min): void/reversal, stock adjustment, role/user changes, exports, period close, 2FA reset.
- Customers must verify email before ordering. Never allow the last active `super_admin` to be demoted/deactivated.

**S7 Rate limiting & abuse.** Throttle login, 2FA, password reset, registration, order creation, uploads, exports, public catalog (limits: PLAN section 7). Limit open unpaid orders per customer and expire unpaid reservations (stock-hoarding defense).

**S8 File uploads.** Validate size and REAL MIME (server-side `finfo`), allow only `jpg/jpeg/png/webp` for customer uploads (receipts) and re-encode images (strips EXIF/polyglots); PDFs only when generated by the system. Random UUID file names, `private` disk, no execution in upload dirs. Serve through an authorized controller with server-side content type, `nosniff`, `Cache-Control: private, no-store`. Never return storage paths in API responses.

**S9 Data exposure.** Every API response is a `JsonResource` and every Inertia prop is a Resource or an explicit whitelisted array (never a raw model/collection). Portal Resources never include cost, margins, internal notes, other users' data, `created_by`, farm batch internals, storage paths. `$hidden` for secrets. Errors never leak stack traces, SQL or paths.

**S10 Frontend hardening.** No `v-html`/`innerHTML`/`eval`/`new Function` (ESLint `vue/no-v-html` = error; the only exception is the `SafeHtml` component using DOMPurify). Dynamic `href/src` pass through a URL allowlist (`http/https/mailto/relative`). `target="_blank"` has `rel="noopener noreferrer"`. Post-login `redirect` accepts only same-origin relative paths. `pinia-plugin-persistedstate` may persist only UI preferences (theme, locale); never user, role, permissions, PII, cart-with-prices, or financial data. Axios: `withCredentials`, CSRF header, timeout; refetch CSRF on 419; on 401 clear state and go to login. No secrets in `VITE_*`. No third-party CDN scripts/fonts (self-host). Production build without public source maps.

**S10b Inertia admin panel.**
- Inertia props are sent to the browser as JSON: treat them exactly like an API response (S9). Authorization still happens in the controller/Policy, never in the Vue page. Hiding a button is not security.
- `HandleInertiaRequests::share()` exposes only: `auth.user {id, name, role}`, permission names, `flash`, `locale`, app name. Nothing else, no cost/secrets.
- Keep CSRF middleware on (Inertia uses the XSRF cookie). Never disable it for admin routes. Redirect after non-GET with `redirect()->route(...)` (Inertia turns it into 303).
- Downloads/exports/receipt files and print views use a plain `<a href>` (not `<Link>`). File uploads via `useForm` (multipart); PUT/PATCH with files use `_method` spoofing via POST.
- Do not install Ziggy (it exposes all route names/URLs to every user). Use plain URLs or Wayfinder-style generated helpers restricted to admin routes.
- Prop leakage tests are mandatory (`assertInertia(... ->missing('...'))` for forbidden keys).

**S11 Headers, CORS, CSRF.** Security headers per PLAN section 6 (CSP, frame-ancestors, nosniff, Referrer-Policy, HSTS, Permissions-Policy). CORS closed by default (single-origin); if ever enabled: exact origins, never `*` with credentials. CSRF protection is never excluded for state-changing routes. `no-store` on authenticated API responses.

**S12 Audit & logging.** Append to `audit_logs`: staff create/update/delete/void/role changes, stock adjustments, payment verification, exports, receipt downloads, auth events (login success/failure, 2FA failure, password/2FA change). Redact passwords, tokens, 2FA secrets, card/trx data from logs and from `old_values/new_values`. Audit rows are never updated or deleted. Logs carry a `request_id`; no PII in logs.

**S13 Secrets, config, dependencies.** No secrets in code/tests/frontend bundle; `.env` never committed. `APP_DEBUG=false`, `APP_ENV=production` in production; trusted proxies/hosts configured. Least-privilege DB user (no DROP/ALTER at runtime; no UPDATE/DELETE on `audit_logs`). Lockfiles committed; `composer audit` and `npm audit` clean (or documented exceptions).

**S14 Business-logic abuse.** Orders follow the state machine in PLAN section 4 only (no skipped states). Receipt `transaction_ref` is unique per payment method; duplicate file hashes are flagged. Payment amounts are verified by an authorized staff member before any ledger income is posted; the verifier cannot be the customer or the order creator.

## 4. Coding Standards
- **Backend:** controllers < 40 lines: FormRequest -> `$this->authorize()` -> Action/Service (`app/Actions/{Domain}`, `app/Services/{Domain}`) -> Resource. Cross-cutting services: `Money`, `AuditLogger`, `StockService`, `LedgerService`, `OrderService`, `SecureFileStorage`. Enums for role, statuses, entry types.
- **Admin (Inertia):** one folder per module under `Pages/` (e.g. `Pages/Ponds/{Index,Create,Edit,Show}.vue`), persistent `AdminLayout`, shared typed composables, `useForm` for every form, `<Link>` for every internal navigation. **Portal:** feature modules in `frontend/src` (`components/`, `composables/`, `services/`, `stores/`, `types/`); shared typed composables; uploads via `FormData`; every list handles loading/empty/error; every form shows server `422` errors per field and disables submit while sending.
- **Database:** every FK `constrained()` with `restrictOnDelete` (`cascadeOnDelete` only for pure child line-items); indexes per PLAN; `CHECK` constraints for non-negative stock/amounts.

## 5. Required Tests (Pest, `backend/tests/Feature/Security/` for security ones)
Every route: (a) happy path, (b) 422, (c) 401 unauthenticated, (d) 403 wrong role, (e) 404 cross-customer/cross-unit access, (f) rate limit where listed. Admin pages are tested with `assertInertia` (component name, expected props, forbidden keys missing). Plus the guard tests in PLAN section 11 (route-middleware coverage, fillable audit, migration money-type scan, resource leak scan, concurrency, upload attacks).

## 6. Zero Secrets
Never hardcode keys, credentials or tokens in code or tests; use `.env.example` with placeholders. Tests use factories and fake disks.