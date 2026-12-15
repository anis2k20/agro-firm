# AGENTS.md — Agro Firm Management System (AFMS)

## Stack (do NOT add packages without asking; approved list is in PLAN.md section 2)
- Admin: Laravel 13 + PHP 8.5 + MySQL 9.7, Vue starter kit (Inertia, Vue 3 `<script setup lang="ts">`, Tailwind 4, shadcn-vue). Tests: Pest.
- Portal: `portal/` — Vue 3 + TypeScript + Tailwind PWA, axios, calls `/api/v1`.
- First run of every session: read the existing code conventions (`docs/CONVENTIONS.md`) before writing anything.

## Commands
- Backend (repo root): `php artisan test`, `php artisan migrate:fresh --seed`, `php artisan route:list`
- Admin frontend (repo root): `npm run build`, `npm run lint`, plus the type-check script in package.json
- Portal (in `portal/`): `npm run build`, `npm run lint`

## Workflow Rules
- `PLAN.md` is large. Read sections 0, 1, 4 and only the sections listed for the current milestone. Implement ONLY the milestone named by the user.
- Before coding, list every file you will create or edit. Follow schema, rules (R1–R22) and golden examples (G1–G6) EXACTLY. Never rename columns or invent fields.
- Ambiguity or missing info in PLAN.md → STOP and ask. Never guess money or stock behavior.
- Done = every milestone checkbox true AND the commands pass; show the output.
- Do NOT run `git commit/push`, `composer require`, `npm install`, delete files, or edit outside the milestone scope. No refactoring of working code. No TODOs or placeholder code.
- Run the `security-audit` skill before submitting any milestone for review. Every milestone PR must pass security audit: no unchecked CRITICAL/HIGH findings.

## Money & Accounting (highest risk — see skill `farm-accounting-rules`)
- Money/quantities only through `app/Services/Accounting/*` and `app/Actions/*`. Never in controllers, models, Vue, or reports controllers.
- `bcmath` only; no float. Posted stock/ledger/payment/voucher rows are never updated or deleted: reverse or void.
- Multi-step writes in `DB::transaction()` with `lockForUpdate()`. Every rule needs a Pest test using the golden examples.

## Backend Rules
- Controllers thin: FormRequest → Action/Service → Inertia response (admin) or `ApiResponse` + Resource (portal API).
- Authorization: permission middleware/Policy on every route (PLAN section 3). Cost/profit data is never put in props for roles without `reports.profit`.
- Portal API: Resources are whitelists; customer scoping on every query; other customer's record = 404.
- Every endpoint/page gets Feature tests: success, validation 422, forbidden (403), unauthenticated, and not-found/ownership where relevant.
- Never edit an already-run migration; add a new one. Enums are PHP backed enums with translated labels.

## Frontend Rules (admin and portal)
- `<script setup lang="ts">`, strict types, no `any`. No Options API.
- Admin: Inertia `useForm`; server errors under fields (`form.errors`); disable submit while `processing`. No axios in admin pages.
- Portal: HTTP only in `src/services/*.ts` through `api.ts`; token only in the auth store.
- All UI text through i18n keys (bn + en). Money from the API is a string: format with `Intl`, never float math.
- Every list/detail handles loading, empty, error. Destructive actions use ConfirmDialog.

## UI Consistency (see skill `vue-design-system`)
- Use shadcn-vue + `components/app/*` only. No raw `<input>/<select>/<button>` in pages, no hex or arbitrary values. Check existing components before creating one.

## Security Audit (see skill `security-audit`)
Run before submitting any milestone:

- **Authorization & IDOR:** Every controller action calls `$this->authorize(...)` or middleware policy. Every portal query scopes by `auth()->id()` / `customer_id`. Never trust client-supplied `user_id` or `customer_id`. (CRITICAL)
- **Mass Assignment:** Never `$request->all()` or `Model::unguard()`. Every model defines explicit `$fillable`. (HIGH)
- **Validation:** Every write endpoint uses a dedicated `FormRequest` with strict types, min/max bounds, and enum/exists rules. (HIGH)
- **SQL Injection:** Never interpolate variables into `whereRaw`, `selectRaw`, `orderByRaw`, `havingRaw`, or `DB::statement`. Sort columns/directions pass an explicit allowlist. (CRITICAL)
- **Transactions & Row Locking:** Multi-step ledger/stock writes run inside `DB::transaction()` with `lockForUpdate()` on every row read then written. (CRITICAL)
- **File Uploads:** Validate real MIME types (not extension), enforce max size, random UUID filenames (`Str::uuid()`), store on private disk (`storage/app/private`), never directly in `public/`. (HIGH)
- **Data Exposure:** Controllers return `JsonResource` whitelists, never raw models. Portal responses never include `cost`, `unit_cost`, `total_cost`, `profit`, `livestock_unit_id`, `supplier`, `created_by`, or other customers' data. (HIGH)
- **Audit Logging:** Financial voiding, sale cancel/return, role changes, and stock adjustments write to audit logs (`actor_id`, `action`, `auditable_type`, `auditable_id`, `old_values`, `new_values`, `ip_address`, `user_agent`). (HIGH)
- **Security Headers:** CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`. (MEDIUM)
- **Frontend:** No `v-html` without `DOMPurify.sanitize()`. No `localStorage`/`sessionStorage` for auth tokens or PII. Dynamic `:href` rejects `javascript:`/`data:`. (CRITICAL/HIGH)
- **Database:** Money `DECIMAL(12,2)`, qty `DECIMAL(12,3)`, unit cost `DECIMAL(12,4)` — never float. Append-only rows voided, never deleted. (CRITICAL/HIGH)
- **Zero Secrets:** No hardcoded keys/secrets; `APP_DEBUG=false` in production. (HIGH)
- **Tests:** Pest tests for 403 (wrong role), IDOR (403/404), 422 (validation), 401 (unauthenticated), forbidden-keys in portal responses. (CRITICAL)
- **Mobile-First & Responsive UI (Vue 3 + Tailwind CSS):**
  - Design mobile-first (`375px`–`430px` phones) first, then scale up to tablet (`md:`) and desktop (`lg:`/`xl:`).
  - Never rely on horizontal page overflow or cramped multi-column tables on mobile. Use responsive card views or clean horizontally scrollable table wrappers (`overflow-x-auto`) with clear row labels on small screens.
  - Ensure interactive controls (buttons, inputs, checkboxes, dropdowns, bottom nav items) have comfortable touch targets (minimum `44x44px` tap area) and readable font sizes (`16px`+ on inputs to avoid unwanted mobile browser zoom).
  - Provide a collapsible mobile drawer/bottom navigation for Customer Portal and a slide-over sidebar drawer for Admin Panel on small screens.
  - Keep forms single-column on mobile, with full-width primary actions and sticky/accessible submit controls where helpful.
