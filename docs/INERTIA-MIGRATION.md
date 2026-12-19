# Inertia Admin Migration Plan (Blade → Laravel + Inertia + Vue 3 TS)

> Status: **proposal only — no code changed, no package installed.**
> Scope: the admin panel served from `backend/` only. `frontend/` (customer portal) is out of scope.
> Governing rules: `AGENTS.md` S1–S14 (including S10b), `PLAN.md` §4/§5/§7/§10/§11 and the `security-audit` skill.

---

## 0. Current-state facts (verified in repo)

| Item | Value |
|---|---|
| PHP | 8.5.11 |
| Laravel | 13.46.0 (`laravel/framework: ^13.17`) |
| Node / npm | v24.14.1 / 11.11.0 |
| Backend JS | `vite ^8.0.0`, `laravel-vite-plugin ^3.1`, `tailwindcss ^4.0.0`, `@tailwindcss/vite ^4.0.0`; `resources/js/app.js` is empty (`//`); **no Vue, no TypeScript, no Inertia, no ESLint, no vue-i18n, no chart.js npm** |
| Backend admin rendering | Blade views under `resources/views/admin/**` + `resources/views/layouts/app.blade.php`, served as full-page HTML |
| Static admin assets | `public/css/admin.css` (434 lines), `public/js/admin.js` (sidebar, theme, row templates, sale POS sync, `window.print`, Chart.js init), `public/js/chart.umd.min.js` (vendored) |
| Admin i18n | Laravel PHP lang files `lang/{en,bn}/admin.php` (1140 lines each); all Blade text uses `__('admin.*')` |
| Auth | `web` session guard, custom `AuthController` (login/logout), `active` middleware; **no Fortify, no TOTP 2FA, no `two_factor_*` columns, no step-up/re-auth middleware** |
| Authorization | Spatie permission (`permission:module.action` route middleware + Policies + `@can` in Blade) |
| Routes | 142 named/defined route entries in `routes/web.php` (137 routes total incl. API) |
| Tests | PHPUnit 12 (`phpunit.xml`, 56 `*Test.php` classes); Pest is **not** installed |
| Lockfiles | `composer.lock` present; **no `package-lock.json` in `backend/`** |
| CSP (`SecurityHeaders`) | `script-src 'self'`; `style-src 'self' 'unsafe-inline'`; `font-src 'self' data: https://fonts.bunny.net`; `connect-src 'self'` |
| Fonts | `vite.config.js` uses Bunny Fonts CDN plugin; CSP allows `fonts.bunny.net` (conflicts with S10 "no third-party CDN fonts — self-host") |
| Uploads in admin | **None** (`grep type="file"` = 0 hits in views) |
| Missing per S6 | Fortify 2FA, step-up re-auth, password reset views, email verification flow |

### Migration-shape consequences
1. Because Inertia serialises page props into the HTML `data-page` attribute, **every prop passed by a controller is client-visible**, even if the Vue page never renders it. Raw Eloquent models passed today (`customer`, `sale`, `unit`, `purchase`, `voucher`, `activities`, …) would expose every column unless replaced by explicit whitelisted arrays/Resources (S9/S10b). Only `User` and `CustomerAccount` currently define `$hidden`.
2. Because there is no SSR, existing tests that assert rendered Blade HTML (`assertSee`, `viewData`) will fail when pages become Inertia components and must be rewritten per batch to `assertInertia` / prop assertions.
3. Because backend has no Vue/TS/ESLint toolchain, those must be added before any page is converted.
4. `welcome.blade.php` is unreachable (`GET /` redirects to login/dashboard) and can be deleted only after owner confirmation.
5. `print.blade.php` is a standalone, un-laid-out print document loaded directly by the browser; it should stay a Blade/HTML print view, not an Inertia page (fast print, no JS bundle, works with the existing `sales.print` permission).

---

## 1. Inventory of every admin Blade view

Legend: **Layout** = `app` (`layouts/app.blade.php`) / `guest` (`layouts/guest.blade.php`) / `standalone` (own HTML). **Forms** lists state-changing forms (`@csrf` + spoofed method where relevant); GET filter forms are noted as "GET filter". **Pagination** = uses `partials/pagination` (page size). **Flash** = layout renders `session('status')`, `session('error')`, `$errors->any()` summary.

### 1a. Auth, layout, shared Blade pieces

| # | Blade view | Route (name) | Controller@method | Layout | Partials / components used | Inline JS / Alpine / jQuery | Forms (`@csrf`) | Uploads | Pagination | Flash | Downloads / print / export |
|---|---|---|---|---|---|---|---|---|---|---|---|
| 1 | `auth/login.blade.php` | `GET /login` (`login`) | `AuthController@showLogin` | guest | `partials.errors` | `public/js/admin.js` loaded by guest layout (theme only) | `POST /login` (`login.store`) `@csrf` | none | none | inline `session('status')` | none |
| 2 | `layouts/app.blade.php` | all `auth`+`active` pages | — | — | sidebar `@can`, logout form, locale forms, flash banners, `@yield('content')`, `@stack('scripts')` | `admin.js` (sidebar toggle/scroll, theme toggle `localStorage`, `data-confirm` confirm(), row templates, POS sync, print, charts) | `POST /logout` (`logout`) `@csrf`; 2× `POST /locale` (`locale.update`) `@csrf` | none | — | `status`, `error`, `$errors->any()` | — |
| 3 | `layouts/guest.blade.php` | login | — | — | `@yield('content')` | `admin.js` | — | none | — | — | — |
| 4 | `partials/errors.blade.php` | — | — | — | used by ~25 views | — | — | — | — | — | — |
| 5 | `partials/pagination.blade.php` | — | — | — | prev/next links from `$paginator` | — | — | — | — | — | — |
| 6 | `components/admin/select.blade.php` | — | — | — | `x-admin.select` (livestock index, reports filters) | — | — | — | — | — | — |
| 7 | `components/admin/date-picker.blade.php` | — | — | — | `x-admin.date-picker` (filters, daily-entry forms) | — | — | — | — | — | — |
| 8 | `welcome.blade.php` | **unused** (`GET /` redirects) | — | standalone | — | stock Laravel CSS inline | — | — | — | — | — |

### 1b. Admin pages

| # | Blade view | Route (name) | Controller@method | Layout | Partials / components used | Inline JS / Alpine / jQuery | Forms (`@csrf`) | Uploads | Pagination | Flash | Downloads / print / export |
|---|---|---|---|---|---|---|---|---|---|---|---|
| 9 | `admin/dashboard.blade.php` | `GET /dashboard` (`dashboard`) | `DashboardController@index` | app | layout | Inline `<script type="application/json" id="dashboard-chart-data">@json($charts)</script>`; `@push('scripts')` loads `public/js/chart.umd.min.js`; `admin.js` draws 4 canvases (`data-chart`: `monthly_income_expense`, `profit_by_sector`, `expense_categories`, `production_trend`) via Chart.js; module links filtered by `@can` | none | none | none | layout flash | none |
| 10 | `admin/users/index.blade.php` | `GET /users` (`users.index`) | `UserController@index` | app | `partials.pagination` | `admin.js` `data-confirm` on delete | per-row `POST /users/{user}` + `@method('DELETE')` (`users.destroy`) | none | yes (15) | layout | none |
| 11 | `admin/users/create.blade.php` | `GET /users/create` (`users.create`) | `UserController@create` | app | `admin.users._form`, `partials.errors` | none | `POST /users` (`users.store`) via partial | none | none | layout | none |
| 12 | `admin/users/edit.blade.php` | `GET /users/{user}/edit` (`users.edit`) | `UserController@edit` | app | `admin.users._form` | none | `PUT /users/{user}` (`users.update`, `@method('PUT')`) | none | none | layout | none |
| 13 | `admin/users/_form.blade.php` | partial (11, 12) | — | — | fields: name, email, password, role, locale, is_active | none | part of parent form | none | — | — | — |
| 14 | `admin/settings/edit.blade.php` | `GET /settings` (`settings.edit`) | `SettingsController@edit` | app | `partials.errors` | none | `PUT /settings` (`settings.update`) | none | none | layout | none |
| 15 | `admin/activity-log/index.blade.php` | `GET /activity-log` (`activity-log.index`) | `ActivityLogController@index` | app | `partials.pagination` | none | none | none | yes (20) | layout | none |
| 16 | `admin/master-data/index.blade.php` | `GET /{species,breeds,sheds,ponds,suppliers,items,products}` (`*.index`) | `SpeciesController@index`, `BreedController@index`, `ShedController@index`, `PondController@index`, `SupplierController@index`, `ItemController@index`, `ProductController@index` (all extend `MasterDataController`) | app | `partials.pagination` | `admin.js` `data-confirm` | GET filter (`q`); per-row `DELETE {resource}/{id}` (`*.destroy`) | none | yes (15) | layout | none |
| 17 | `admin/master-data/form.blade.php` | `GET .../create`, `GET .../{id}/edit` (`*.create`, `*.edit`) | same controllers `@create` / `@edit` | app | `admin.master-data._field`, `partials.errors` | none | `POST` create / `PUT|PATCH` update | none | none | layout | none |
| 18 | `admin/master-data/_field.blade.php` | partial (17) | — | — | renders text/number/select/checkbox/textarea from `$field` array | none | part of parent form | none | — | — | — |
| 19 | `admin/livestock/units/index.blade.php` | `GET /livestock-units` (`livestock-units.index`) | `LivestockUnitController@index` | app | `x-admin.select` ×3, `partials.pagination` | none | GET filter (`sector`, `status`, `species_id`) | none | yes (15) | layout | none |
| 20 | `admin/livestock/units/create.blade.php` | `GET /livestock-units/create` (`livestock-units.create`) | `LivestockUnitController@create` | app | `_stocking_row`, `partials.errors` | `<template id="stocking-row-template">`; `admin.js` shows/hides stockings on `data-tracking-mode=pond_cycle`, add/remove rows, re-index `stockings[i][…]` | `POST /livestock-units` (`livestock-units.store`) | none | none | layout | none |
| 21 | `admin/livestock/units/_stocking_row.blade.php` | partial (20) | — | — | stocking row (species, quantity, avg weight, stocked_on) | none | part of parent form | none | — | — | — |
| 22 | `admin/livestock/units/show.blade.php` | `GET /livestock-units/{livestockUnit}` (`livestock-units.show`) | `LivestockUnitController@show` | app | `partials.errors`, `x-admin.select`, `x-admin.date-picker`, tabs (Overview, Events, Feedings, Treatments, Productions, Costs) | `admin.js` `data-confirm` on close/void | `POST /{unit}/close` (`units.close`), `POST /{unit}/events` (`events.store`), `POST /{unit}/events/{event}/void` (`events.void`), `POST /feedings/{feeding}/void` (`feedings.void`), `POST /treatments/{treatment}/void` (`treatments.void`), `POST /productions/{production}/void` (`productions.void`) | none | none (tab lists unpaginated) | layout | links to filtered daily-entry lists |
| 23 | `admin/stock/index.blade.php` | `GET /stock` (`stock.index`) | `StockController@index` | app | `partials.pagination` | none | none | none | yes (25) | layout | none |
| 24 | `admin/purchases/index.blade.php` | `GET /purchases` (`purchases.index`) | `PurchaseController@index` | app | `partials.pagination` | none | GET filter (`q`) | none | yes (15) | layout | none |
| 25 | `admin/purchases/create.blade.php` | `GET /purchases/create` (`purchases.create`) | `PurchaseController@create` | app | `_item_row`, `partials.errors` | `<template id="purchase-item-template">`; `admin.js` add/remove rows, re-index `items[i][…]` | `POST /purchases` (`purchases.store`) | none | none | layout | none |
| 26 | `admin/purchases/show.blade.php` | `GET /purchases/{purchase}` (`purchases.show`) | `PurchaseController@show` | app | `partials.errors` | `admin.js` `data-confirm` on void | `POST /purchases/{purchase}/void` (`purchases.void`, `void_reason`) | none | none | layout | none |
| 27 | `admin/purchases/_item_row.blade.php` | partial (25) | — | — | item_id, quantity, unit_price | none | part of parent form | none | — | — | — |
| 28 | `admin/feedings/index.blade.php` | `GET /feedings` (`feedings.index`) | `FeedingController@index` | app | `partials.errors`, `partials.pagination`, `x-admin.date-picker`, `x-admin.select` | `admin.js` `data-confirm` | GET filter; `POST /feedings` (`feedings.store`); per-row `POST /feedings/{feeding}/void` | none | yes (20) | layout | none |
| 29 | `admin/treatments/index.blade.php` | `GET /treatments` (`treatments.index`) | `TreatmentController@index` | app | `partials.errors`, `partials.pagination`, `x-admin.date-picker` | `admin.js` `data-confirm` | GET filter; `POST /treatments` (`treatments.store`); per-row `POST /treatments/{treatment}/void` | none | yes (20) | layout | none |
| 30 | `admin/vaccine-schedules/index.blade.php` | `GET /vaccine-schedules` (`vaccine-schedules.index`) | `VaccineScheduleController@index` | app | `partials.errors`, `partials.pagination`, `x-admin.date-picker` | none | `POST /vaccine-schedules` (`vaccine-schedules.store`); per-row `POST /{vaccineSchedule}/status` (`vaccine-schedules.status`, done/skipped) | none | yes (25) | layout | none |
| 31 | `admin/expenses/index.blade.php` | `GET /expenses` (`expenses.index`) | `ExpenseController@index` | app | `partials.pagination` | `admin.js` `data-confirm` | per-row `POST /expenses/{expense}/void` (`expenses.void`) | none | yes (20) | layout | none |
| 32 | `admin/expenses/create.blade.php` | `GET /expenses/create` (`expenses.create`) | `ExpenseController@create` | app | `partials.errors` | `admin.js` `data-shared-toggle` toggles sector allocation inputs vs direct unit selector | `POST /expenses` (`expenses.store`) | none | none | layout | none |
| 33 | `admin/water-logs/index.blade.php` | `GET /water-logs` (`water-logs.index`) | `WaterLogController@index` | app | `partials.errors`, `partials.pagination` | none | `POST /water-logs` (`water-logs.store`) | none | yes (20) | layout | none |
| 34 | `admin/productions/index.blade.php` | `GET /productions` (`productions.index`) | `ProductionController@index` | app | `partials.errors`, `partials.pagination` | `admin.js` `data-confirm` | GET filter (`date`, `date=all`, `livestock_unit_id`); `POST /productions` (`productions.store`); per-row `POST /productions/{production}/void` | none | yes (20) | layout | none |
| 35 | `admin/customers/index.blade.php` | `GET /customers` (`customers.index`) | `CustomerController@index` | app | `partials.pagination` | `admin.js` `data-confirm` | GET filter (`q`); per-row `DELETE /customers/{customer}` | none | yes (15) | layout | none |
| 36 | `admin/customers/form.blade.php` | `GET /customers/create`, `GET /customers/{customer}/edit` | `CustomerController@create` / `@edit` | app | `partials.errors` | none | `POST /customers` (`customers.store`) / `PUT|PATCH /customers/{customer}` (`customers.update`) | none | none | layout | none |
| 37 | `admin/customers/show.blade.php` | `GET /customers/{customer}` (`customers.show`) | `CustomerController@show` | app | `partials.errors` | none | `POST /customers/{customer}/portal-account` (`portal-account.store`), `POST .../reset` (`portal-account.reset`), `POST .../collect-due` (`collect-due`), `POST .../ledger-adjustments` (`ledger-adjustments.store`) | none | none (sales limit 100, ledger 200, vouchers all, unpaginated) | layout | none |
| 38 | `admin/sales/index.blade.php` | `GET /sales` (`sales.index`) | `SaleController@index` | app | `partials.pagination` | none | GET filter (`q`) | none | yes (15) | layout | none |
| 39 | `admin/sales/create.blade.php` | `GET /sales/create` (`sales.create`) | `SaleController@create` | app | `_item_row`, `_payment_row`, `partials.errors` | `<script type="application/json" id="sale-product-data">@json($productData)</script>`; `<template id="sale-item-template">`, `<template id="sale-payment-template">`; `admin.js` POS sync: product→units dropdown, direct-unit toggle, price autofill, voucher-code field show/hide, row add/remove/re-index | `POST /sales` (`sales.store`) | none | none | layout | none |
| 40 | `admin/sales/show.blade.php` | `GET /sales/{sale}` (`sales.show`) | `SaleController@show` | app | `partials.errors` | `admin.js` `data-confirm` on cancel | `POST /sales/{sale}/cancel` (`sales.cancel`, `cancel_reason`) | none | none | layout | **print links** `GET /sales/{sale}/print?format=a4|thermal` (`target=_blank rel=noopener`); **PDF links** `GET /sales/{sale}/receipt.pdf?format=a4|thermal`; return link `sales.returns.create` |
| 41 | `admin/sales/return.blade.php` | `GET /sales/{sale}/returns/create` (`sales.returns.create`) | `SaleReturnController@create` | app | `partials.errors` | none | `POST /sales/{sale}/returns` (`sales.returns.store`; returned_on, refund_method, reason, per-item `base_qty`, `restock`) | none | none | layout | none |
| 42 | `admin/sales/print.blade.php` | `GET /sales/{sale}/print` (`sales.print`) | `SaleController@print` | **standalone** (no layout, print CSS) | print-only markup `.print-document .print-a4/.print-thermal` | `admin.js` `[data-print]` → `window.print()` | none (buttons + links only) | none | none | none | **Print** button; link to `receipt.pdf`; back to sale show |
| 43 | `admin/sales/_item_row.blade.php` | partial (39) | — | — | product, unit, qty, price, line discount, direct unit/weight | none | part of parent form | none | — | — | — |
| 44 | `admin/sales/_payment_row.blade.php` | partial (39) | — | — | method, amount, paid_on, reference, voucher_code | none | part of parent form | none | — | — | — |
| 45 | `admin/vouchers/index.blade.php` | `GET /vouchers` (`vouchers.index`) | `VoucherController@index` | app | `partials.pagination` | none | GET filter (`q`, `status`) | none | yes (15) | layout | none |
| 46 | `admin/vouchers/create.blade.php` | `GET /vouchers/create` (`vouchers.create`) | `VoucherController@create` | app | `partials.errors` | none | `POST /vouchers` (`vouchers.store`) | none | none | layout | none |
| 47 | `admin/vouchers/show.blade.php` | `GET /vouchers/{voucher}` (`vouchers.show`) | `VoucherController@show` | app | `partials.errors` | `admin.js` `data-confirm` | `POST /vouchers/{voucher}/cancel` (`vouchers.cancel`) | none | none | layout | none |
| 48 | `admin/reports/_filters.blade.php` | partial (49–57) | — | — | `x-admin.date-picker` ×2, `x-admin.select` ×4 | none | GET filter form per report | none | — | — | **Export link** `<a href="/reports/export/{type}?…">` (XLSX download) |
| 49 | `admin/reports/units.blade.php` | `GET /reports/units` (`reports.units`) | `ReportController@units` | app | `_filters` | none | GET filter | none | no | layout | export link |
| 50 | `admin/reports/sectors.blade.php` | `GET /reports/sectors` (`reports.sectors`) | `ReportController@sectors` | app | `_filters` | none | GET filter | none | no | layout | export link |
| 51 | `admin/reports/farm.blade.php` | `GET /reports/farm` (`reports.farm`) | `ReportController@farm` | app | `_filters` | none | GET filter | none | no | layout | export link |
| 52 | `admin/reports/usage.blade.php` | `GET /reports/usage` (`reports.usage`) | `ReportController@usage` | app | `_filters` | none | GET filter | none | no | layout | export link |
| 53 | `admin/reports/fcr.blade.php` | `GET /reports/fcr` (`reports.fcr`) | `ReportController@fcr` | app | `_filters` | none | GET filter | none | no | layout | export link |
| 54 | `admin/reports/mortality.blade.php` | `GET /reports/mortality` (`reports.mortality`) | `ReportController@mortality` | app | `_filters` | none | GET filter | none | no | layout | export link |
| 55 | `admin/reports/dues.blade.php` | `GET /reports/dues` (`reports.dues`) | `ReportController@dues` | app | `_filters` | none | GET filter | none | no | layout | export link |
| 56 | `admin/reports/sales.blade.php` | `GET /reports/sales` (`reports.sales`) | `ReportController@sales` | app | `_filters` | none | GET filter | none | no | layout | export link |
| 57 | `admin/reports/stock.blade.php` | `GET /reports/stock` (`reports.stock`) | `ReportController@stock` | app | `_filters` | none | GET filter | none | no | layout | export link |
| 58 | (route only) | `GET /reports/export/{type}` (`reports.export`) | `ReportController@export` | — | — | — | GET (plain `<a>` download) | none | — | — | **XLSX download** (`Content-Disposition: attachment`, `no-store`, `nosniff`) |
| 59 | (route only) | `GET /sales/{sale}/receipt.pdf` (`sales.receipt.pdf`) | `SaleController@receiptPdf` | — | — | — | GET (plain `<a>` download) | none | — | — | **PDF download** (`Content-Disposition: attachment`, `private, no-store`, `nosniff`) |

**Summary counts:** 57 Blade files under `resources/views/` (4 layouts/partials/components + 1 guest layout + 1 login + 1 unused welcome + 50 admin views/partials); 38 Inertia-renderable pages (after collapsing master-data create/edit and customer create/edit), 1 standalone print view, 2 binary download endpoints (PDF, XLSX); 0 uploads; 15 paginated lists; 2 JSON-data inline scripts (`dashboard`, `sales/create`); 4 `<template>` row templates; 15 `data-confirm` sites; 1 `window.print()` site.

---

## 2. Target Inertia page map, layout, and shared components

### 2.1 Page names (`backend/resources/js/Pages/...`)

All admin pages are `<script setup lang="ts">` + `<template>` + scoped/utility styles, strict TS.

| Blade view | Inertia page component | Layout |
|---|---|---|
| `auth/login.blade.php` | `Auth/Login.vue` | `GuestLayout` |
| `admin/dashboard.blade.php` | `Dashboard/Index.vue` | `AdminLayout` |
| `users/index`, `create`, `edit` | `Users/Index.vue`, `Users/Create.vue`, `Users/Edit.vue` | `AdminLayout` |
| `settings/edit` | `Settings/Edit.vue` | `AdminLayout` |
| `activity-log/index` | `ActivityLog/Index.vue` | `AdminLayout` |
| `master-data/index` for species/breeds/sheds/ponds/suppliers/items/products | `Species/Index.vue`, `Breeds/Index.vue`, `Sheds/Index.vue`, `Ponds/Index.vue`, `Suppliers/Index.vue`, `Items/Index.vue`, `Products/Index.vue` | `AdminLayout` |
| `master-data/form` (create/edit) | `Species/Create.vue` + `Species/Edit.vue` (same pattern for the other 6 modules) | `AdminLayout` |
| `livestock/units/*` | `LivestockUnits/Index.vue`, `LivestockUnits/Create.vue`, `LivestockUnits/Show.vue` | `AdminLayout` |
| `stock/index` | `Stock/Index.vue` | `AdminLayout` |
| `purchases/*` | `Purchases/Index.vue`, `Purchases/Create.vue`, `Purchases/Show.vue` | `AdminLayout` |
| `feedings/index` | `Feedings/Index.vue` | `AdminLayout` |
| `treatments/index` | `Treatments/Index.vue` | `AdminLayout` |
| `vaccine-schedules/index` | `VaccineSchedules/Index.vue` | `AdminLayout` |
| `expenses/index`, `create` | `Expenses/Index.vue`, `Expenses/Create.vue` | `AdminLayout` |
| `water-logs/index` | `WaterLogs/Index.vue` | `AdminLayout` |
| `productions/index` | `Productions/Index.vue` | `AdminLayout` |
| `customers/index`, `form`, `show` | `Customers/Index.vue`, `Customers/Create.vue`, `Customers/Edit.vue`, `Customers/Show.vue` | `AdminLayout` |
| `sales/index`, `create`, `show`, `return` | `Sales/Index.vue`, `Sales/Create.vue`, `Sales/Show.vue`, `Sales/Return.vue` | `AdminLayout` |
| `sales/print` | **stays Blade**: `resources/views/print/sales/receipt.blade.php` (standalone, outside Inertia) | none |
| `vouchers/index`, `create`, `show` | `Vouchers/Index.vue`, `Vouchers/Create.vue`, `Vouchers/Show.vue` | `AdminLayout` |
| `reports/units` … `stock` (9) | `Reports/Units.vue`, `Reports/Sectors.vue`, `Reports/Farm.vue`, `Reports/Usage.vue`, `Reports/Fcr.vue`, `Reports/Mortality.vue`, `Reports/Dues.vue`, `Reports/Sales.vue`, `Reports/Stock.vue` | `AdminLayout` |
| — (downloads) | Not Inertia. `reports.export` and `sales.receipt.pdf` remain plain `<a href>` links to download endpoints. | — |

If the owner prefers the minimal-diff option, the 7 master-data modules can share `MasterData/Index.vue` + `Form.vue` driven by a `resource` string prop. Default recommendation above is per-module folders (matches `AGENTS.md` §4 and `PLAN.md` §7).

### 2.2 Layouts

- `resources/js/layouts/AdminLayout.vue` — **persistent**, single instance, mounted once by the root `App.vue` / `app.ts` `layout` resolver for all authenticated pages. Contains:
  - `<AppSidebar>` (nav groups driven by shared `auth.permissions` names — **names only**, same groups as today; active state via Inertia `usePage().url`; mobile toggle + backdrop; scroll position may stay in `sessionStorage` as a UI preference only).
  - `<AppTopbar>` (`LocaleSwitch` → `router.post('/locale')`, `ThemeToggle` — UI prefs only in `localStorage`, no auth/PII).
  - `<FlashBanner>` (shared `flash.success` / `flash.error` + validation summary; ARIA `role="status"/"alert"`).
  - `<main class="page-content"><slot /></main>`; logout via `useForm`/`router.post('/logout')`.
  - No data fetching in layout; all data via shared props/Resource props.
- `resources/js/layouts/GuestLayout.vue` — minimal centered card for `Auth/Login.vue`; same theme tokens.
- Optional `resources/js/layouts/PrintLayout` is **not** needed (print stays Blade).

### 2.3 Shared components (`resources/js/components/...`)

**Form primitives** (wrapping shadcn-vue where available):
- `InputField.vue` (label, `form.errors` slot, `aria-invalid`), `TextareaField.vue`, `SelectField.vue` (native or shadcn Select; options `Record<string,string>`), `CheckboxField.vue`, `RadioGroupField.vue`, `DateField.vue` (replaces `<x-admin.date-picker>`), `FormError.vue` (replaces `partials/errors`), `FormActions.vue` (cancel `<Link>` + submit disabled while `form.processing`), `FieldsetSection.vue`.
- Domain inputs (PLAN §10): `MoneyInput.vue`, `QuantityInput.vue`, `UnitSelect.vue`, `WithdrawalFields.vue`, `ExpenseAllocationFields.vue`, `MasterDataField.vue` (maps the field type array from `MasterDataController::formFields()`), `DynamicRows.vue` (add/remove/re-index lines; replaces `<template>` + `admin.js` row logic).

**Data & navigation:**
- `DataTable.vue` — props: `columns`, `rows`, `loading`, `empty`/`error` slots; responsive `data-label` for mobile; never renders raw HTML; every row link is `<Link>`.
- `Pagination.vue` — Inertia `<Link>` prev/next + `page / lastPage`, preserves query string.
- `FilterBar.vue` — GET filter form using `router.get` (preserves other params), Reset `<Link>`, optional `v-model` for plain inputs.
- `PageHeader.vue`, `EmptyState.vue`, `LoadingState.vue`, `ErrorState.vue`, `StatusBadge.vue`, `StatCard.vue`, `ConfirmDialog.vue` (replaces `window.confirm`/`data-confirm`; used by all delete/void/cancel/close forms), `FlashBanner.vue`, `LocaleSwitch.vue`, `ThemeToggle.vue` (already exists in `components/app`).
- `ReportFilters.vue` (shared by 9 reports), `DashboardCharts.vue` + chart wrappers using `vue-chartjs` + `chart.js` (replaces inline `@json($charts)`, `chart.umd.min.js`, and `initDashboardCharts()`), `ReceiptView` not needed (print stays Blade).
- `SafeHtml.vue` only if a legitimate HTML need arises (DOMPurify; `v-html` otherwise forbidden by ESLint).
- `Pagination`, `DataTable`, etc. live in `components/app/`; shadcn-vue primitives in `components/ui/` (owner-managed).

**Prop contract rules for every page:**
- Controller → Inertia props must be **whitelisted arrays or Resource classes** (`app/Http/Resources/Admin/*`), never raw Eloquent models. Paginators must use `->through(fn ($m) => new AdminXResource($m))`.
- Permission/capability flags (`canCreate`, `canSeeCosts`, `canPrint`, …) remain UX hints; server still enforces middleware + Policies.
- `HandleInertiaRequests::share()` returns only: `auth.user {id, name, role}` (no email/model), `auth.permissions` (string names, flat array), `flash {success?, error?}`, `locale`, `appName` (farm name from settings, treated as app name). Nothing else.
- Blade `__('admin.*')` strings are passed as props (or a per-page `lang` prop) or migrated to `lang/{bn,en}.json`; decision required (§8).

---

## 3. Migration batches

Each batch ends with: targeted tests rewritten, `php artisan test`, `npm run type-check && npm run lint && npm run build` (once tooling exists), plus `security-audit` report for the batch's files. Old Blade views are deleted **in the same batch** as their replacement, after tests pass.

### Batch 0 — Toolchain & Inertia scaffolding (no pages yet)
Create:
- `backend/package.json` edits (see §4), `backend/package-lock.json` (generated by owner install), `backend/tsconfig.json`, `backend/eslint.config.js`, `backend/resources/js/app.ts`, `backend/resources/js/ssr.ts`? (no SSR — skip), `backend/resources/types/inertia.d.ts` (shared page props types), `backend/resources/js/types/*.ts`.
- `backend/resources/views/app.blade.php` (Inertia root: `<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">`, `@vite(['resources/css/app.css','resources/js/app.ts'])`, `<div id="app" data-page="{{ json_encode($page) }}"></div>` — use `@inertia` directive from inertia-laravel; keep `lang` attribute so locale tests still pass).
- `backend/app/Http/Middleware/HandleInertiaRequests.php` (share allowlist above).
- `backend/config/inertia.php` (published/trimmed if needed), `backend/vite.config.js` edit (add `vue()` plugin, input `resources/js/app.ts`, keep/settle font configuration).
- `backend/resources/css/app.css` edit (`@source '../js/**/*.vue'`, theme tokens from `theme.css`).
- `backend/resources/js/layouts/AdminLayout.vue`, `GuestLayout.vue` (shell only, empty slot), `backend/resources/js/components/app/*` (primitives listed in §2.3, built incrementally).
- `backend/resources/js/lang/en.json`, `bn.json` (if vue-i18n chosen).
Edit:
- `backend/bootstrap/app.php` (register `HandleInertiaRequests` in `web` group; keep CSRF, security headers, aliases unchanged).
- `backend/routes/web.php` (only if root `/` needs to render login; currently redirects — fine).
Tests:
- `tests/Feature/Inertia/SharedPropsTest.php`, `tests/Feature/Security/CsrfInertiaTest.php`.

### Batch 1 — Auth, login, layouts, Locale (first user-visible batch)
Note: **2FA/Fortify is not present in the codebase.** Batch 1a covers existing login only. If the owner wants S6 2FA implemented within this migration, add Batch 1b (see below) as a prerequisite to "done" per AGENTS.md.
Create:
- `resources/js/Pages/Auth/Login.vue`, `resources/js/components/app/{FlashBanner,LocaleSwitch,ThemeToggle}.vue`, sidebar/topbar components.
Edit:
- `app/Http/Controllers/Admin/AuthController.php` (`showLogin` → `Inertia::render('Auth/Login', [...])`; keep session regenerate, throttle, generic errors unchanged).
- `app/Http/Controllers/Admin/LocaleController.php` (unchanged behaviour; returns redirect back → Inertia 303).
- `resources/views/app.blade.php` (final login shell), `bootstrap/app.php` only if needed.
Delete:
- `resources/views/auth/login.blade.php`, `resources/views/layouts/guest.blade.php`.
Tests:
- Rewrite `M1/AuthenticationTest::test_login_page_renders_form` to `assertInertia` (`component: Auth/Login`, props) and keep throttle/generic-error tests; `M1/AuthorizationTest` login/logout status tests unchanged; `UserSettingsActivityTest` locale `<html lang>` assertions still valid via root template.

### Batch 1b — 2FA + step-up (only if owner confirms in scope)
Create:
- Fortify install (composer), migration adding `two_factor_secret`, `two_factor_recovery_codes`, `two_factor_confirmed_at` to `users` (encrypted casts), `config/fortify.php` (TOTP only, no registration, no passkeys unless desired).
- `app/Http/Middleware/EnsureTwoFactorVerified.php` (alias `2fa`), `app/Http/Middleware/RequireRecentAuth.php` (alias `step-up`, 15 min), Fortify Inertia responses in `bootstrap/app.php` / `FortifyServiceProvider`.
- `resources/js/Pages/Auth/TwoFactorChallenge.vue`, `Auth/TwoFactorSetup.vue`, `Auth/ConfirmPassword.vue`.
Edit:
- `routes/web.php`: add `2fa` to all admin routes except 2FA setup/challenge; add `step-up` to void/reversal, stock adjustment, role/user changes, exports, period close, 2FA reset, portal account reset.
- `HandleInertiaRequests::share()` (must NOT include 2FA secrets; only user id/name/role).
Delete: nothing.
Tests: new `tests/Feature/Security/TwoFactorTest.php`, `StepUpTest.php`, audit log assertions.

### Batch 2 — Dashboard + Users + Settings + Activity log
Create:
- `resources/js/Pages/Dashboard/Index.vue`, `Users/{Index,Create,Edit}.vue`, `Users/UserForm.vue`, `Settings/Edit.vue`, `ActivityLog/Index.vue`, `components/app/DashboardCharts.vue`, `components/app/ConfirmDialog.vue`, `Pagination.vue`, `DataTable.vue`.
- `app/Http/Resources/Admin/{DashboardSummaryResource,UserResource,ActivityLogResource}.php` (whitelists; exclude `password`, `remember_token`, `two_factor_*`, `email` where not needed).
Edit:
- `DashboardController@index`, `UserController@{index,create,edit}`, `SettingsController@edit`, `ActivityLogController@index` → `Inertia::render(...)` + Resources/arrays.
- `UserController` form pages pass `roleOptions`/`localeOptions` only (no raw `User` model).
Delete:
- `resources/views/admin/{dashboard,users/*,settings/edit,activity-log/index}.blade.php`.
Tests:
- Rewrite `M10/DashboardTest`, `M1/AuthorizationTest`, `M1/UserSettingsActivityTest`, `M1/AuthenticationTest`, and dashboard parts of `M14/RoleVisibilityTest` to `assertInertia`.
- New `tests/Feature/Inertia/DashboardTest.php` (chart props shape, money cards absent for worker/cashier).

### Batch 3 — Master data (Species, Breeds, Sheds, Ponds, Suppliers, Items, Products)
Create:
- `Pages/{Species,Breeds,Sheds,Ponds,Suppliers,Items,Products}/{Index,Create,Edit}.vue`, `components/app/MasterDataForm.vue`.
- `app/Http/Resources/Admin/MasterDataResource.php` or per-model Resources (`SpeciesResource`, `BreedResource`, …) mapping the `indexColumns()`/`formFields()` keys.
Edit:
- `app/Http/Controllers/Admin/MasterDataController.php` (`index`, `create`, `edit` → Inertia; keep `store/update/destroy` redirects + validation + delete-blocked errors).
Delete:
- `resources/views/admin/master-data/{index,form,_field}.blade.php`.
Tests:
- Rewrite `M2/MasterDataAuthorizationTest`, parts of `M2/MasterDataCrudTest` that assert HTML; keep `M2/MasterDataValidationTest` unchanged.

### Batch 4 — Livestock units
Create:
- `Pages/LivestockUnits/{Index,Create,Show}.vue`, `components/app/{StockingRow,UnitEventForm,UnitTabs}.vue`, `app/Http/Resources/Admin/{LivestockUnitResource,UnitEventResource,UnitFeedingResource,UnitTreatmentResource,UnitProductionResource}.php` (cost fields gated by `canSeeCosts`).
Edit:
- `LivestockUnitController@{index,create,show}` → Inertia; keep `@show`'s `canSeeCosts` conditional stripping of unit cost summary, supplier options, cost columns. `store`, `storeEvent`, `voidEvent`, `close` unchanged.
Delete:
- `resources/views/admin/livestock/units/{index,create,show,_stocking_row}.blade.php`.
Tests:
- Rewrite `M3/LivestockUnitAuthorizationTest`, `M3/LivestockUnitCreationTest`, `M5/UsageAuthorizationTest` (`id="feedings"` etc. → prop assertions), `M14/RoleVisibilityTest` unit section.

### Batch 5 — Stock + Purchases
Create:
- `Pages/Stock/Index.vue`, `Pages/Purchases/{Index,Create,Show}.vue`, `components/app/PurchaseItemRow.vue`, Resources `StockSnapshotResource`, `PurchaseResource`, `PurchaseItemResource`.
Edit:
- `StockController@index`, `PurchaseController@{index,create,show}` → Inertia; stock snapshots keep unsetting `average_cost` when `!$canSeeCosts`.
Delete:
- `resources/views/admin/{stock/index,purchases/*}.blade.php`.
Tests:
- Rewrite `M4/StockOverviewTest`, `M4/PurchaseAuthorizationTest`; `M4/PurchaseTest`, `M4/PurchaseVoidTest`, `M4/StockConcurrencyTest` unchanged.

### Batch 6 — Daily entry (Feedings, Treatments, Vaccine schedules, Expenses, Water logs, Productions)
Create:
- `Pages/Feedings/Index.vue`, `Treatments/Index.vue`, `VaccineSchedules/Index.vue`, `Expenses/{Index,Create}.vue`, `WaterLogs/Index.vue`, `Productions/Index.vue`; components `WithdrawalFields.vue`, `ExpenseAllocationFields.vue`; Resources with cost fields stripped for roles without `reports.profit`.
Edit:
- `FeedingController@index`, `TreatmentController@index`, `VaccineScheduleController@index`, `ExpenseController@{index,create}`, `WaterLogController@index`, `ProductionController@index` → Inertia (store/void/status unchanged).
Delete:
- corresponding Blade views under `resources/views/admin/`.
Tests:
- Rewrite `M5/UsageAuthorizationTest`, `M6/ProductionAuthorizationTest`, `M6/ProductionTest` HTML assertions; keep `M5/ExpenseTest`, `FeedingTest`, `TreatmentTest`, `WaterLogTest`, `VaccineScheduleReminderTest` unchanged.

### Batch 7 — Customers
Create:
- `Pages/Customers/{Index,Create,Edit,Show}.vue`, `components/app/{CustomerForm,PortalAccountPanel,DueCollectionForm,LedgerAdjustmentForm}.vue`, Resources `CustomerResource`, `CustomerSaleSummaryResource`, `CustomerLedgerResource`, `VoucherSummaryResource`, `PortalAccountResource` (never expose password hash / internal fields).
Edit:
- `CustomerController@{index,create,show,edit}` → Inertia, preserving `credit_limit` visibility gating (`canSeeCreditLimit`) and `can*` flags; `collectDue`, `adjustLedger`, `store/update/destroy` unchanged; `CustomerPortalAccountController` returns redirect with flash unchanged.
Delete:
- `resources/views/admin/customers/{index,form,show}.blade.php`.
Tests:
- Rewrite `M7/CustomerTest` HTML assertions, `M8/CustomerLedgerTest` HTML assertions, `M11/PortalAccountAdminTest`, `M8/M8AuthorizationTest`; keep ledger/accounting behaviour assertions unchanged.

### Batch 8 — Sales + Returns + print/PDF links
Create:
- `Pages/Sales/{Index,Create,Show,Return}.vue`, components `SaleItemRow.vue`, `PaymentRow.vue`, `SaleTotals.vue`, `WithdrawalConfirm.vue`, `ReturnItemRow.vue`, Resources `SaleResource`, `SaleItemResource`, `SalePaymentResource`, `SaleReturnResource`, `SaleShowProps` whitelist (exclude cost fields; include snapshotted `unit_price` only).
- Move print view: `resources/views/print/sales/receipt.blade.php` (from `admin/sales/print.blade.php`; same markup/CSS, keep `data-print` inline handler or a tiny print-only script; no Vue).
Edit:
- `SaleController@{index,create,show,print}` → `Inertia::render` for index/create/show; `print` continues rendering the standalone Blade; `receiptPdf` and `ReportController@export` unchanged. Print/PDF/export links in Vue pages must be plain `<a href>` (not `<Link>`).
- `SaleReturnController@create` → Inertia; `store` unchanged.
Delete:
- `resources/views/admin/sales/{index,create,show,return,_item_row,_payment_row}.blade.php`; old `resources/views/admin/sales/print.blade.php` after moving.
Tests:
- Rewrite `M7/SaleTest` (`assertSee('print-a4')` etc. → assertInertia + assert plain anchor URLs), `M7/SaleAuthorizationTest`, `M8/ReturnTest`, `M8/VoucherGoldenExampleTest`, `M8/M8AuthorizationTest`, `M10/ReceiptPdfTest` (PDF headers unchanged), `M14/RoleVisibilityTest` sales section.
- New `tests/Feature/Security/DownloadAuthorizationTest.php`.

### Batch 9 — Vouchers
Create:
- `Pages/Vouchers/{Index,Create,Show}.vue`, Resources `VoucherResource`, `VoucherRedemptionResource`.
Edit:
- `VoucherController@{index,create,show}` → Inertia; keep `store`, `cancel` redirects.
Delete:
- `resources/views/admin/vouchers/{index,create,show}.blade.php`.
Tests:
- Rewrite voucher HTML assertions in `M8/ReturnTest`, `M8/VoucherGoldenExampleTest`, `M8/M8AuthorizationTest`; keep `M8/VoucherConcurrencyTest` unchanged.

### Batch 10 — Reports (9 pages) + export link
Create:
- `Pages/Reports/{Units,Sectors,Farm,Usage,Fcr,Mortality,Dues,Sales,Stock}.vue`, `components/app/ReportFilters.vue`, `resources/js/composables/useReportFilters.ts`.
- Report row arrays are already arrays from services; wrap in `app/Http/Resources/Admin/Report*Resource.php` or explicit whitelisted arrays (no raw models).
Edit:
- `ReportController@{units,sectors,farm,usage,fcr,mortality,dues,sales,stock}` → Inertia; `export` stays a binary response; filter options unchanged; cost gating (`reports.profit`) unchanged.
Delete:
- `resources/views/admin/reports/*.blade.php`.
Tests:
- Rewrite `M9/ReportPagesTest`, `M9/ReportAuthorizationTest`, `M9/ReportGoldenFixtureTest` HTML assertions, `M10/ReportExportTest` (export response unchanged). Keep golden fixtures (`tests/Feature/Accounting/*`) untouched.

### Batch 11 — Cleanup, CSP, hardening, final audit
Edit:
- `vite.config.js` (self-host font decision), `app/Http/Middleware/SecurityHeaders.php` (remove `fonts.bunny.net` only if fonts self-hosted; keep `script-src 'self'`), `resources/css/app.css`, delete legacy assets.
Delete (after owner confirmation):
- `public/js/admin.js`, `public/js/chart.umd.min.js`, `public/css/admin.css` (unless print view still needs print CSS — move minimal print CSS into a dedicated `print.css` or keep a `<style>` in the print Blade), `resources/views/welcome.blade.php` (unused), `layouts/app.blade.php`, `layouts/guest.blade.php`, `partials/errors.blade.php`, `partials/pagination.blade.php`, `components/admin/*.blade.php`.
Tests:
- Full `php artisan test`, `./vendor/bin/pint --test`, `./vendor/bin/phpstan analyse`, `composer audit`, backend `npm run lint && npm run type-check && npm run build && npm audit --omit=dev`.
- Run `security-audit` skill; fix CRITICAL/HIGH.

---

## 4. Packages and versions (proposed — **nothing installed**)

Installed baseline: PHP **8.5.11**, Laravel **13.46.0** (`laravel/framework ^13.17`), Node **24.14.1**, npm **11.11.0**, Vite **^8.0.0**, `laravel-vite-plugin ^3.1`, Tailwind **^4.0.0**.

### 4.1 Composer (require)
| Package | Proposed constraint (latest verified) | Requires | Compatibility vs installed |
|---|---|---|---|
| `inertiajs/inertia-laravel` | `^3.8` (v3.8.0) | `php ^8.2`, `laravel/framework ^11.35\|^12.0\|^13.0`, `symfony/console ^7.0\|^8.0`, `ext-json` | **OK** with PHP 8.5.11 and Laravel 13.46.0 |
| `laravel/fortify` | `^1.45` (v1.45.0) — **only if 2FA is in scope** | `php ^8.2`, `illuminate/* ^12.0\|^13.0`, `bacon/bacon-qr-code ^3.0`, `pragmarx/google2fa ^9.0`, `laravel/passkeys ^0.3.0` | **OK** with Laravel 13.46; adds 3–4 transitive packages (needs owner approval as not in PLAN §2 list) |

- No new dev composer packages are required for the migration (`pestphp/pest` remains uninstalled; tests use PHPUnit). `phpstan`/`larastan` are referenced in `AGENTS.md` commands but **not currently installed** in `composer.json` — separate gap to raise with the owner, not part of this proposal.

### 4.2 npm (backend/ package.json)
| Package | Proposed constraint (latest verified) | Why / peer notes |
|---|---|---|
| `@inertiajs/vue3` | `^3.12.0` | Inertia 3 client; peer `vue ^3.0.0`; optional peers `@laravel/echo-vue`, `axios` not required |
| `vue` | `^3.5.48` | Matches `frontend/` (`^3.5.47`) and PLAN Vue 3.5.x |
| `vue-i18n` | `^11.5.2` | PLAN §2 approved (if UI strings move to `lang/{bn,en}.json`; otherwise optional) |
| `chart.js` | `^4.6.3` | PLAN §2 approved; replaces vendored `public/js/chart.umd.min.js` |
| `vue-chartjs` | `^5.3.7` | PLAN §2 approved |
| `@fontsource/noto-sans-bengali` | `^5.3.1` | PLAN §2 approved pending owner check of exact name; self-hosts font (removes Bunny CDN dependency) |
| `@vitejs/plugin-vue` (dev) | `^6.1.2` | Peer `vite ^5\|^6\|^7\|^8`, `vue ^3.2.25+` → OK with Vite 8 |
| `typescript` (dev) | `~6.0.3` | PLAN TS 6.0.x; `frontend/` uses `~6.0.0`; npm latest is 7.1.2 but **not** compatible with `typescript-eslint` (`>=4.8.4 <6.1.0`) |
| `vue-tsc` (dev) | `^3.4.3` | type-check script (matches `frontend/` `^3.4.1`) |
| `@vue/tsconfig` (dev) | `^0.9.1` | strict TS base (matches `frontend/`) |
| `eslint` (dev) | `^10.17.0` | AGENTS.md requires `npm run lint`; `vue/no-v-html = error` |
| `eslint-plugin-vue` (dev) | `^10.13.0` | peer `eslint ^8.57 \| ^9 \| ^10` |
| `typescript-eslint` (dev) | `^8.76.0` | peer `eslint ^8.57 \| ^9 \| ^10`, `typescript >=4.8.4 <6.1.0` → OK with ~6.0.3 |
| `@vue/eslint-config-typescript` (dev) | `^14.9.0` | peer `eslint ^9.10 \| ^10`, `eslint-plugin-vue ^9.28 \| ^10` |
| `prettier` (dev) | `^3.10.3` | formatting (matches `frontend/`) |
| `@types/node` / `@tsconfig/node26` / `npm-run-all2` (dev) | `^26.x` / `^26.0.2` / `^9.1.0` | parity with `frontend/` scripts (optional) |
| shadcn-vue runtime stack: `reka-ui ^2.12.0`, `tailwind-variants ^4.1.0`, `class-variance-authority ^0.7.1`, `clsx ^2.1.1`, `tailwind-merge ^3.7.3`, `lucide-vue-next ^1.0.0` | see left | **Only if owner runs shadcn-vue CLI** (PLAN §10 says owner adds UI components via CLI; model must not install UI libraries) |

**Compatibility summary:** Inertia Laravel 3.8 + `@inertiajs/vue3` 3.12 are both Inertia 3.x; Vue 3.5.48 + `@vitejs/plugin-vue` 6.1.2 + Vite 8; TS ~6.0.3 + vue-tsc 3.4.3 + typescript-eslint 8.76 + ESLint 10; Tailwind 4 source scanning must add `@source '../js/**/*.vue'`.

**Toolchain gaps to note:** backend has no `package-lock.json` (needed for `npm audit`/S13); `AGENTS.md` lists `npm run lint`, `npm run type-check`, `npm run build` and PHPStan, none of which exist today in `backend/package.json`/`composer.json` — scripts and PHPStan must be added (with owner approval for the non-PLAN packages).

---

## 5. Security risks specific to this migration, and tests

| # | Risk | Why it matters here | Mitigation | Test |
|---|---|---|---|---|
| R1 | **Prop leakage via raw Eloquent models** | Inertia serialises every prop into `data-page`; controllers currently pass raw `Customer`, `Sale`, `LivestockUnit`, `Purchase`, `Voucher`, `Activity` (with `causer` user), etc. Only `User`/`CustomerAccount` have `$hidden`. Worker/Cashier could receive cost, profit, `created_by`, internal notes, supplier data, portal password hashes in page source. | Replace every page prop with explicit `app/Http/Resources/Admin/*` whitelists or typed arrays; strip cost fields server-side based on permission *before* rendering (as `StockController` and `LivestockUnitController` already do); paginator `->through(Resource)`. | Per-page `assertInertia(fn ($p) => $p->component(...)->missing('...'))`; rewrite `M14/RoleVisibilityTest` to inspect props, not rendered HTML; new raw-body forbidden-key scan (`cost`, `unit_cost`, `total_cost`, `average_cost`, `profit`, `margin`, `created_by`, `password`, `two_factor_secret`, `remember_token`, `portalAccount.password`) for Worker/Cashier across every GET route. |
| R2 | **`HandleInertiaRequests::share()` over-sharing** | Easy to dump the whole `User`, settings table, permission objects, or flash stack into every response (S9/S10b allowlist: `auth.user {id,name,role}`, permission names, flash, locale, app name). Sidebar currently calls `Setting::value('farm_name')` inside Blade. | Share exact allowlist; `auth.permissions` = flat string names (`getAllPermissions()->pluck('name')`); `appName` from setting; never share models/emails/counts/settings maps. | `SharedPropsTest`: exact key set of `auth.user` (`id,name,role`), `missing('auth.user.email')`, `missing('settings')`, permission values are strings not objects; run on multiple routes and assert identical shape. |
| R3 | **Authorization accidentally moved to the UI** | Inertia `<Link>`/`v-if` hides buttons; risk of dropping Policy checks or route middleware, or trusting `can*` props. | Keep every `permission:`/`role:` middleware and `$this->authorize()` in controllers; `can*` props remain UX-only; Controller must still call authorize for every action. | Existing per-module authorization tests (`M1`–`M11`, `M8AuthorizationTest`) must pass unchanged; new `AdminRouteMiddlewareTest`: every admin route (except explicit public allowlist: `login`, `login.store`) has `auth` + `active`; every module route has expected permission/role middleware; assert no admin route lacks `auth`. |
| R4 | **CSRF** | Inertia relies on `XSRF-TOKEN` cookie + `X-XSRF-TOKEN` header via `router`/`useForm`. Risk: someone disables CSRF for Inertia routes or converts POST to GET. | Keep `web` group + `VerifyCsrfToken` (do not add `except`); keep logout/locale/void/cancel/close as POST/PUT/DELETE; never use raw `fetch` without CSRF header. | `CsrfInertiaTest`: POST/PUT/DELETE admin routes without token return 419 (both normal and `X-Inertia: true` requests); assert `bootstrap/app.php` has no CSRF exceptions; assert locale/logout remain POST. |
| R5 | **2FA / step-up flows** | S6/S10b mandate staff TOTP 2FA before any other route and 15-min step-up for void/reversal, stock adjustment, role/user changes, exports, period close, 2FA reset. **None of this exists today** (no Fortify, no columns, no middleware). Client-side navigation must surface server-enforced 2FA/step-up redirects/403s without caching privileged screens. | Batch 1b (if approved): `2fa` middleware on admin group, `step-up` middleware on sensitive routes, encrypted 2FA columns, shared props exclude secrets. Inertia client must handle 409/403/redirect from server on every request (no reliance on SPA state). | `TwoFactorTest` (unconfirmed staff redirected to setup; challenge required; recovery codes; generic errors), `StepUpTest` (sensitive routes require recent confirmation; expires after 15 min; Inertia XHR gets 403/redirect, not page data). Until implemented, migration must not claim S6 compliance. |
| R6 | **Downloads / print / exports intercepted by Inertia** | `sales.print` (HTML), `sales.receipt.pdf` (PDF), `reports.export/{type}` (XLSX) must stay plain `<a href>` downloads in the new Vue pages, not `<Link>`/`router.get`, and must keep middleware/authorization. `receiptPdf`/`export` already set `Content-Disposition`, `nosniff`, `private, no-store`. | Keep print as standalone Blade outside Inertia; use plain `<a href>` (and `target="_blank" rel="noopener"` for print); do not remove `permission:sales.print` / `reports.*` middleware or `$this->authorize('print', $sale)` / `ensureCan`. | `DownloadAuthorizationTest`: Worker/Cashier get 403 for print/PDF/export; authorized response headers exact (`Content-Type`, `Content-Disposition` attachment, `X-Content-Type-Options: nosniff`, `Cache-Control: private, no-store`); export/PDF bytes identical to current fixtures (existing `M10` tests). |
| R7 | **Uploads** | Admin has none today. Inertia forms (`useForm`) support multipart, so future uploads must not bypass S8. | No upload fields added in this migration; if added later: server-side real MIME (`finfo`), size cap, UUID filename, private disk, re-encode images. | Static guard: `AdminRouteMiddlewareTest` asserts no admin route accepts file inputs (until explicitly added with its own upload security test). |
| R8 | **XSS / CSP** | Vue `v-html` would reintroduce injection; Inertia JSON props are safe text, but `@json` script blocks disappear. Dev Vite server (`localhost:5173`) is blocked by `script-src 'self'`/`connect-src 'self'` only in local env. | ESLint `vue/no-v-html: error`; no `innerHTML`; only `SafeHtml` with DOMPurify if needed; keep strict CSP in production (`script-src 'self'` works with `@vite` manifest build); adjust dev-only CSP/HMR setup without weakening production; self-host fonts. | Build + grep guard in tests (no `v-html` in `resources/js`), CSP header test on login/dashboard response, ESLint/type-check/build commands. |
| R9 | **Session/locale/active-user middleware on Inertia XHR** | Partial reloads send `X-Inertia` requests; `SetLocale`, `EnsureUserIsActive`, `SecurityHeaders` must run on every request. | Keep middleware in global/web group; do not return early for Inertia requests. | `EnsureUserIsActiveTest` extended for `X-Inertia: true` requests (deactivated user gets redirected/logged out mid-session); locale switch test with `X-Inertia`. |
| R10 | **Error handling & information disclosure** | Inertia expects 303 redirects for non-GET and JSON validation errors; existing `bootstrap/app.php` only customises JSON for `api/*`. Stack traces/SQL/paths must not leak. | Keep default Laravel Inertia-compatible validation redirects (`errors` bag → props on next page); do not enable debug; 403/404 rendered via Inertia error pages; keep `APP_DEBUG=false`. | `ValidationErrorInertiaTest` (422 becomes redirect back with `errors` props for Inertia requests); `404`/`403` tests; no trace strings in response body. |
| R11 | **Flash messages duplication/leak** | Flash is shared globally; must not carry sensitive values. | `flash` only `{success?, error?}` from existing session keys; error summary generic. | `FlashMessageTest`: follow redirect after store → `flash.success` prop present; absent on fresh GET. |
| R12 | **localStorage/sessionStorage** | S10 allows UI preferences only (theme, locale); sidebar scroll is borderline. Inertia uses `history.state`/sessionStorage internally for scroll — acceptable, no PII. | Keep theme/toggle and sidebar scroll as UI-only keys; never store auth/user/permissions/cart/financial data. | ESLint/grep test on `resources/js` for `localStorage`/`sessionStorage` keys allowlist; manual review. |
| R13 | **Dependency & lockfile hygiene** | New packages widen supply chain; backend lacks `package-lock.json`; `composer audit`/`npm audit` required (S13). | Commit `package-lock.json` and `composer.lock`; pin versions; run audits. | `composer audit`, `npm audit --omit=dev` in batch gates. |
| R14 | **Sidebar permission source** | Sidebar currently uses Blade `@can`; migrating to client filtering by shared permission names could drift from route middleware. | Sidebar visibility is UX only; server middleware remains authoritative; shared permissions are names only; route-access tests per role remain. | Extend `M1/AuthorizationTest` per-role route matrix and new sidebar prop test (names present/absent per role). |

---

## 6. Tests

### 6.1 Must keep passing (unchanged)
All 56 existing test classes, specifically the behavioural suites that do not assert rendered Blade HTML:
- `tests/Unit/**` (MoneyMath, WeightedAverageCost, DiscountDistributor, ApiResponse).
- Accounting/golden/concurrency: `M7/SaleGoldenExamplesTest`, `M7/SaleConcurrencyTest`, `M8/CancelSaleTest`, `M8/VoucherConcurrencyTest`, `M4/StockConcurrencyTest`, `M9/ReportGoldenFixtureTest`, `M13/SchedulerAndBackupTest`, `M14/DemoMonthSeederTest`, `M11/PortalApi*Test`.
- Validation/actions: `M2/MasterDataValidationTest`, `M4/PurchaseTest`, `M4/PurchaseVoidTest`, `M5/ExpenseTest`, `M5/FeedingTest`, `M5/TreatmentTest`, `M5/WaterLogTest`, `M5/VaccineScheduleReminderTest`, `M6/ProductionTest` (form/action assertions, not HTML), `M7/CustomerTest` (action assertions), `M8/ReturnTest`/`CustomerLedgerTest`/`VoucherGoldenExampleTest` (accounting assertions), `M10/ReceiptPdfTest` (PDF bytes/headers), `M10/ReportExportTest` (XLSX contents), `M3/UnitQuantityStatusTest`, `M3/UnitEventTest`, `M8/CustomerLedgerTest`.
- Authorization status codes: all `403`/`401`/redirect assertions in `M1`–`M11` authorization tests remain valid **as long as middleware/Policy stay in place**.

### 6.2 Existing tests that must be rewritten in the same batch (HTML-coupled)
These assert Blade markup/classes/ids or read `viewData()`; rewrite to `assertInertia` / prop assertions preserving the original intent (24 files):
- `M1/AuthenticationTest` (login `assertSee`), `M1/AuthorizationTest` (3/3), `M1/UserSettingsActivityTest` (5 HTML locale assertions; keep `<html lang>`),
- `M2/MasterDataAuthorizationTest` (2/1),
- `M3/LivestockUnitAuthorizationTest` (4/2), `M3/LivestockUnitCreationTest` (4/3),
- `M4/StockOverviewTest` (11/2), `M4/PurchaseAuthorizationTest` (3/1),
- `M5/UsageAuthorizationTest` (21/15; `id="feedings"` etc.),
- `M6/ProductionTest` (2), `M6/ProductionAuthorizationTest` (4/2; `id="productions"`),
- `M7/SaleTest` (6; `print-a4`/`print-thermal`), `M7/SaleAuthorizationTest` (0/2),
- `M8/ReturnTest` (6), `M8/VoucherGoldenExampleTest` (4), `M8/M8AuthorizationTest` (2/2), `M8/CustomerLedgerTest` (12),
- `M9/ReportAuthorizationTest` (17/7), `M9/ReportGoldenFixtureTest` (5), `M9/ReportPagesTest` (25/11),
- `M10/DashboardTest` (7/8), `M10/ReportExportTest` (2/1),
- `M11/PortalAccountAdminTest` (3),
- `M14/RoleVisibilityTest` (29 `assertSee` / 13 `assertDontSee` / **37 `viewData()`** — the main prop-leak test; must become `assertInertia` prop assertions, and its "cost/profit" checks must inspect **all** props, not rendered HTML).

### 6.3 New tests to add
1. `tests/Feature/Inertia/PageRenderTest.php` — for every admin GET page: authenticated Owner gets `assertInertia` with expected component name, expected prop keys, and no unexpected keys (whitelist).
2. `tests/Feature/Inertia/PropLeakTest.php` — per role (Owner/Manager/Cashier/Worker), per page: forbidden keys absent from props (`cost`, `unit_cost`, `total_cost`, `average_cost`, `profit`, `margin`, `created_by`, `password`, `remember_token`, `two_factor_secret`, portal password hashes, other customers' data) and absent from raw response body; paginator items are Resources/arrays not raw models.
3. `tests/Feature/Inertia/SharedPropsTest.php` — exact `share()` allowlist (`auth.user` keys `id,name,role`; permission names strings; `flash` shape; `locale`; `appName`); `missing('auth.user.email')`, `missing('settings')`.
4. `tests/Feature/Security/AdminRouteMiddlewareTest.php` — route-middleware coverage (S2): every admin route has `auth` + `active` + expected `permission:`/`role:`; public allowlist explicit; no route renders Blade admin views; all non-GET admin routes are CSRF-protected.
5. `tests/Feature/Security/CsrfInertiaTest.php` — 419 without token on state-changing routes (normal + `X-Inertia`), locale/logout remain POST.
6. `tests/Feature/Security/DownloadAuthorizationTest.php` — print/PDF/export 403 for unauthorized roles, correct headers, plain download semantics, no Inertia JSON for downloads.
7. `tests/Feature/Security/InertiaValidationTest.php` — 422 validation errors delivered as Inertia redirect/errors props; 403/404/419 behave for `X-Inertia` requests; no stack traces/SQL in responses.
8. `tests/Feature/Inertia/FlashAndPaginationTest.php` — flash prop after redirect; page 2 query preserved; filter query preserved.
9. `tests/Feature/Security/TwoFactorAndStepUpTest.php` + `EnsureUserIsActiveInertiaTest.php` (only if Batch 1b approved) — TOTP enrollment/challenge, deactivated user mid-session, step-up expiry on sensitive routes.
10. `tests/Feature/Inertia/FrontendGuardTest.php` (static) — no `v-html`, no `eval`/`new Function`, no auth/PII in `localStorage`/`sessionStorage`, dynamic URLs use allowlist helper; ESLint `vue/no-v-html: error` enforces at lint time.
11. `tests/Feature/Inertia/NoUploadRoutesTest.php` (guard) — no admin route accepts uploads unless paired with S8 tests.

---

## 7. Explicit non-goals / out of scope for this plan
- `frontend/` (customer portal) — untouched.
- Portal API routes (`/api/v1/*`), Resources, Sanctum, PWA.
- Business logic, accounting rules R1–R22, migrations (except 2FA migration if Batch 1b is approved), authorization/data rules.
- No new PDF/export generation logic; only the HTTP response handling and links are preserved.

---

## 8. Ambiguities requiring owner decision before coding

1. **2FA/Fortify scope.** `AGENTS.md` S6/S10b and PLAN §0 require Fortify TOTP 2FA for staff, forced enrollment, and 15-minute step-up re-auth — but the codebase has **no Fortify, no 2FA columns, no step-up middleware**, and `laravel/fortify` is not in the PLAN-approved package list. Is Batch 1b (add Fortify + 2FA/step-up + migration) part of this migration, or should the migration ship Inertia login/layout first and treat 2FA as a separate milestone/batch (accepting that S6 is not yet met)?
2. **Fortify package approval.** If 2FA is in scope: approve `laravel/fortify ^1.45` (+ transitive `bacon/bacon-qr-code`, `pragmarx/google2fa`, `laravel/passkeys`)?
3. **shadcn-vue stack.** PLAN §10 says owner adds shadcn-vue components via CLI and the model never installs UI libraries. Will the owner run the shadcn-vue CLI (pulling `reka-ui`, `tailwind-variants`, `class-variance-authority`, `clsx`, `tailwind-merge`, `lucide-vue-next`), or should I build the shared components with existing Tailwind tokens only?
4. **Lint/type-check tooling approval.** `AGENTS.md` commands require `npm run lint`, `npm run type-check`, `npm run build` in `backend/`, but none exist. Approve dev packages `eslint`, `eslint-plugin-vue`, `typescript-eslint`, `@vue/eslint-config-typescript`, `prettier`, `@vue/tsconfig`, `vue-tsc`, `typescript ~6.0.3`, `@vitejs/plugin-vue` (and `@types/node`/`@tsconfig/node26`/`npm-run-all2`)? Also approve `vue-i18n ^11.5.2` (PLAN-approved) — should admin UI strings stay server-side `__('admin.*')` passed as props, or move to `resources/js/lang/{bn,en}.json`?
5. **Master-data page granularity.** Per-module pages (`Pages/Species/Index.vue` … `Pages/Products/Edit.vue`) vs one shared `Pages/MasterData/{Index,Form}.vue` driven by a resource prop. Default proposal: per-module folders.
6. **Print view.** Confirm `sales.print` stays a standalone Blade view (moved to `resources/views/print/sales/receipt.blade.php`) rather than an Inertia page.
7. **Fonts/CSP.** PLAN §2 mentions `@fontsource` Noto Sans Bengali pending exact package name; current app loads Bunny CDN and CSP allows `fonts.bunny.net`, which conflicts with S10 "no third-party CDN fonts — self-host". Approve `@fontsource/noto-sans-bengali ^5.3.1` and removal of Bunny/CDN allowance? Note `M0ConfigurationTest` asserts the string `Noto Sans Bengali` in `vite.config.js` and `app.css`.
8. **File deletions.** Batches delete old Blade views/partials and at the end `public/js/admin.js`, `public/js/chart.umd.min.js`, `public/css/admin.css`, `welcome.blade.php`. Confirm deletion (AGENTS.md forbids deleting files without asking).
9. **`farm_name` in `share()`.** S10b allows `app name`; the layout currently shows `Setting::value('farm_name')`. Confirm passing it as shared `appName` is acceptable.
10. **PHPStan/Larastan.** `AGENTS.md` requires `./vendor/bin/phpstan analyse` but it is not installed. Separate task, or add it (with approval) to Batch 0?
11. **Backend `package-lock.json`.** Not present. Generate and commit it as part of Batch 0 (needed for `npm audit` and S13 reproducibility)?
