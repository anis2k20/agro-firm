# Inertia Admin Migration — Progress State

> Single source of truth for the Blade → Inertia + Vue 3 (TS) admin migration in `backend/`.
> Branch: `refactor/admin-inertia`. Customer portal `frontend/` is out of scope.
> Rules: `AGENTS.md` S1–S14 (incl. S10b), `PLAN.md`, skill `security-audit`.

## Step 0 — Inventory (reconciled with `docs/INERTIA-MIGRATION.md`)

Verified on branch `refactor/admin-inertia` (baseline commit `dee1385` + pre-existing WIP listed below).

### Auth / layout / shared Blade pieces

| Blade view | Route (name) | Controller@method | Layout | Partials/components | Inline JS / Alpine / jQuery | Forms | Uploads | Pagination | Downloads/print/export |
|---|---|---|---|---|---|---|---|---|---|
| `auth/login.blade.php` | `GET /login` (`login`) | `AuthController@showLogin` | guest | `partials.errors` | guest layout loads `admin.js` (theme only) | `POST /login` (`login.store`) `@csrf` | none | none | none |
| `layouts/app.blade.php` | all `auth`+`active` pages | — | — | sidebar `@can`, logout/locale forms, flash banners, `@yield`, `@stack('scripts')` | `admin.js` (sidebar, theme, `data-confirm`, row templates, POS sync, `window.print`, charts) | `POST /logout`, 2× `POST /locale` | none | — | — |
| `layouts/guest.blade.php` | login | — | — | `@yield('content')` | `admin.js` | — | none | — | — |
| `partials/errors.blade.php` | — | — | — | used by ~25 views | — | — | — | — | — |
| `partials/pagination.blade.php` | — | — | — | prev/next links | — | — | — | — | — |
| `components/admin/select.blade.php` | — | — | — | `x-admin.select` | — | — | — | — | — |
| `components/admin/date-picker.blade.php` | — | — | — | `x-admin.date-picker` | — | — | — | — | — |
| `welcome.blade.php` | unused (`GET /` redirects) | — | standalone | — | stock Laravel CSS | — | — | — | — |

### Admin pages

| Blade view | Route (name) | Controller@method | Partials/components | Inline JS / Alpine / jQuery | Forms (`@csrf`) | Uploads | Pagination | Downloads/print/export |
|---|---|---|---|---|---|---|---|---|
| `admin/dashboard.blade.php` | `GET /dashboard` (`dashboard`) | `DashboardController@index` | layout | inline `#dashboard-chart-data` JSON; `chart.umd.min.js`; `admin.js` draws 4 canvases | none | none | none | none |
| `admin/users/index.blade.php` | `GET /users` (`users.index`) | `UserController@index` | `partials.pagination` | `admin.js` `data-confirm` | per-row `DELETE /users/{user}` | none | yes (15) | none |
| `admin/users/create.blade.php` | `GET /users/create` (`users.create`) | `UserController@create` | `admin.users._form`, `partials.errors` | none | `POST /users` | none | none | none |
| `admin/users/edit.blade.php` | `GET /users/{user}/edit` (`users.edit`) | `UserController@edit` | `admin.users._form` | none | `PUT /users/{user}` | none | none | none |
| `admin/users/_form.blade.php` | partial | — | fields name/email/password/role/locale/is_active | none | parent form | none | — | — |
| `admin/settings/edit.blade.php` | `GET /settings` (`settings.edit`) | `SettingsController@edit` | `partials.errors` | none | `PUT /settings` | none | none | none |
| `admin/activity-log/index.blade.php` | `GET /activity-log` (`activity-log.index`) | `ActivityLogController@index` | `partials.pagination` | none | none | none | yes (20) | none |
| `admin/master-data/index.blade.php` | `GET /{species,breeds,sheds,ponds,suppliers,items,products}` | `*Controller@index` via `MasterDataController` | `partials.pagination` | `admin.js` `data-confirm` | GET filter `q`; per-row `DELETE {resource}/{id}` | none | yes (15) | none |
| `admin/master-data/form.blade.php` | `GET .../create`, `GET .../{id}/edit` | `*Controller@create`/`@edit` | `_field`, `partials.errors` | none | `POST` create / `PUT|PATCH` update | none | none | none |
| `admin/master-data/_field.blade.php` | partial | — | text/number/select/checkbox/textarea/pairs | none | parent form | none | — | — |
| `admin/livestock/units/index.blade.php` | `GET /livestock-units` (`livestock-units.index`) | `LivestockUnitController@index` | `x-admin.select`×3, `partials.pagination` | none | GET filter (`sector`, `status`, `species_id`) | none | yes (15) | none |
| `admin/livestock/units/create.blade.php` | `GET /livestock-units/create` | `LivestockUnitController@create` | `_stocking_row`, `partials.errors` | `<template id="stocking-row-template">`; `admin.js` tracking-mode toggle, add/remove/re-index stockings | `POST /livestock-units` | none | none | none |
| `admin/livestock/units/_stocking_row.blade.php` | partial | — | species, quantity, avg weight, stocked_on | none | parent form | none | — | — |
| `admin/livestock/units/show.blade.php` | `GET /livestock-units/{livestockUnit}` | `LivestockUnitController@show` | `partials.errors`, selects, date-pickers, 6 tabs | `admin.js` `data-confirm` close/void | close, events store/void, feedings/treatments/productions void | none | none | links to filtered lists |
| `admin/stock/index.blade.php` | `GET /stock` (`stock.index`) | `StockController@index` | `partials.pagination` | none | none | none | yes (25) | none |
| `admin/purchases/index.blade.php` | `GET /purchases` | `PurchaseController@index` | `partials.pagination` | none | GET filter `q` | none | yes (15) | none |
| `admin/purchases/create.blade.php` | `GET /purchases/create` | `PurchaseController@create` | `_item_row`, `partials.errors` | `<template id="purchase-item-template">`; `admin.js` rows add/remove/re-index | `POST /purchases` | none | none | none |
| `admin/purchases/show.blade.php` | `GET /purchases/{purchase}` | `PurchaseController@show` | `partials.errors` | `admin.js` `data-confirm` void | `POST /purchases/{purchase}/void` | none | none | none |
| `admin/purchases/_item_row.blade.php` | partial | — | item_id, quantity, unit_price | none | parent form | none | — | — |
| `admin/feedings/index.blade.php` | `GET /feedings` | `FeedingController@index` | `partials.errors/pagination`, date-picker, select | `admin.js` `data-confirm` | GET filter; `POST /feedings`; per-row void | none | yes (20) | none |
| `admin/treatments/index.blade.php` | `GET /treatments` | `TreatmentController@index` | `partials.errors/pagination`, date-picker | `admin.js` `data-confirm` | GET filter; `POST /treatments`; per-row void | none | yes (20) | none |
| `admin/vaccine-schedules/index.blade.php` | `GET /vaccine-schedules` | `VaccineScheduleController@index` | `partials.errors/pagination`, date-picker | none | `POST /vaccine-schedules`; per-row status done/skipped | none | yes (25) | none |
| `admin/expenses/index.blade.php` | `GET /expenses` | `ExpenseController@index` | `partials.pagination` | `admin.js` `data-confirm` | per-row `POST /expenses/{expense}/void` | none | yes (20) | none |
| `admin/expenses/create.blade.php` | `GET /expenses/create` | `ExpenseController@create` | `partials.errors` | `admin.js` `data-shared-toggle` | `POST /expenses` | none | none | none |
| `admin/water-logs/index.blade.php` | `GET /water-logs` | `WaterLogController@index` | `partials.errors/pagination` | none | `POST /water-logs` | none | yes (20) | none |
| `admin/productions/index.blade.php` | `GET /productions` | `ProductionController@index` | `partials.errors/pagination` | `admin.js` `data-confirm` | GET filter (`date`, `date=all`, `livestock_unit_id`); `POST /productions`; per-row void | none | yes (20) | none |
| `admin/customers/index.blade.php` | `GET /customers` | `CustomerController@index` | `partials.pagination` | `admin.js` `data-confirm` | GET filter `q`; per-row `DELETE /customers/{customer}` | none | yes (15) | none |
| `admin/customers/form.blade.php` | `GET /customers/create`, `.../{customer}/edit` | `CustomerController@create`/`@edit` | `partials.errors` | none | `POST /customers` / `PUT|PATCH` | none | none | none |
| `admin/customers/show.blade.php` | `GET /customers/{customer}` | `CustomerController@show` | `partials.errors` | none | portal-account store/reset, collect-due, ledger-adjustments | none | none | none |
| `admin/sales/index.blade.php` | `GET /sales` | `SaleController@index` | `partials.pagination` | none | GET filter `q` | none | yes (15) | none |
| `admin/sales/create.blade.php` | `GET /sales/create` | `SaleController@create` | `_item_row`, `_payment_row`, `partials.errors` | inline `#sale-product-data` JSON; `<template>`×2; `admin.js` POS sync | `POST /sales` | none | none | none |
| `admin/sales/show.blade.php` | `GET /sales/{sale}` | `SaleController@show` | `partials.errors` | `admin.js` `data-confirm` cancel | `POST /sales/{sale}/cancel` | none | none | print links (A4/thermal), PDF links, return link |
| `admin/sales/return.blade.php` | `GET /sales/{sale}/returns/create` | `SaleReturnController@create` | `partials.errors` | none | `POST /sales/{sale}/returns` | none | none | none |
| `admin/sales/print.blade.php` | `GET /sales/{sale}/print` | `SaleController@print` | standalone print CSS | `admin.js` `[data-print]` → `window.print()` | none | none | none | **Print** button, PDF link, back |
| `admin/sales/_item_row.blade.php`, `_payment_row.blade.php` | partials | — | sale line/payment rows | none | parent form | none | — | — |
| `admin/vouchers/index.blade.php` | `GET /vouchers` | `VoucherController@index` | `partials.pagination` | none | GET filter `q`, `status` | none | yes (15) | none |
| `admin/vouchers/create.blade.php` | `GET /vouchers/create` | `VoucherController@create` | `partials.errors` | none | `POST /vouchers` | none | none | none |
| `admin/vouchers/show.blade.php` | `GET /vouchers/{voucher}` | `VoucherController@show` | `partials.errors` | `admin.js` `data-confirm` | `POST /vouchers/{voucher}/cancel` | none | none | none |
| `admin/reports/_filters.blade.php` | partial | — | date-picker×2, select×4 | none | GET filter | none | — | **Export link** `GET /reports/export/{type}` |
| `admin/reports/{units,sectors,farm,usage,fcr,mortality,dues,sales,stock}.blade.php` | `GET /reports/{type}` | `ReportController@{units,sectors,farm,usage,fcr,mortality,dues,sales,stock}` | `_filters` | none | GET filter | none | none | export link (XLSX download) |

### Binary / non-Inertia endpoints (remain plain responses)

| Route | Controller@method | Notes |
|---|---|---|
| `GET /reports/export/{type}` (`reports.export`) | `ReportController@export` | XLSX download (`Content-Disposition: attachment`, `no-store`, `nosniff`) |
| `GET /sales/{sale}/receipt.pdf` (`sales.receipt.pdf`) | `SaleController@receiptPdf` | PDF download (`attachment`, `private, no-store`, `nosniff`) |
| `GET /sales/{sale}/print` (`sales.print`) | `SaleController@print` | Standalone print Blade (stays Blade, not Inertia) |

**Summary:** 57 Blade files total: 50 under `admin/` (incl. 13 partials), `auth/login`, 2 layouts, 2 partials, 2 components, 1 unused `welcome`. 38 Inertia-renderable pages (after collapsing master-data and customer create/edit). 0 uploads in admin. 15 paginated lists. 2 inline JSON script blocks, 4 `<template>` row templates, 15 `data-confirm` sites, 1 `window.print()` site.

### Batch reconciliation (0–17)

Reconciled against actual codebase modules (no separate Orders/Payment Receipts admin pages, no `farm_unit_user` scoping, no Fortify/2FA columns/middleware, no admin uploads).

| Batch | Scope | Status |
|---|---|---|
| 0 | Foundation: Inertia config, root view, Vite Vue, `app.ts`, `share()` allowlist, `AdminLayout`/`GuestLayout`, `Auth/Login` + controller, shared components, foundation tests | IN PROGRESS (pre-existing WIP from earlier session; verify/finish/commit) |
| 1 | Dashboard (`Dashboard/Index`, charts, role-specific cards) | DONE |
| 2 | Users & Roles (`Users/{Index,Create,Edit}`, role options, last-super_admin guard preserved) | DONE |
| 3 | Settings (`Settings/Edit`, super_admin/owner only) | DONE |
| 4 | Audit/Activity Logs (`ActivityLog/Index`, read-only, redacted values) | DONE |
| 5 | Master data: Species, Breeds, Sheds, Ponds, Suppliers, Items, Products (index/create/edit; product image upload S8 if present in controller; cost never in props) | DONE |
| 6 | Livestock Units (`Index`, `Create`, `Show` tabs/events/close/void; cost gating) | DONE |
| 7 | Stock Overview (`Stock/Index`; average_cost stripped for restricted roles) | DONE |
| 8 | Purchases (`Index`, `Create`, `Show` void with reason; stock locking untouched) | DONE |
| 9 | Daily entry A: Feedings, Treatments, Vaccine Schedules (`Index`; quick-entry, void, status) | DONE |
| 10 | Daily entry B: Expenses (`Index`, `Create` shared allocation), Water Logs, Productions (`Index`) | PENDING |
| 11 | Customers (`Index`, `Create`, `Edit`, `Show`; portal account create/reset, collect due, ledger adjustment; credit_limit gating) | PENDING |
| 12 | Sales (`Index`, `Create` POS, `Show` cancel/print/PDF/return, `Return`; print stays Blade; state machine untouched) | PENDING |
| 13 | Vouchers (`Index`, `Create`, `Show` cancel) | PENDING |
| 14 | Reports (9 report pages + shared filters + export plain `<a>`; unit scoping/cache/cost gating preserved) | PENDING |
| 15 | N/A — no admin Orders / Payment Receipts module exists (portal API `/api/v1` is out of scope; admin payments are handled inside Sales/Customers) | N/A |
| 16 | N/A — no separate Farm Units/Cattle/Goats admin module or `farm_unit_user` scoping exists; covered by Master Data + Livestock Units (Batches 5–6) | N/A |
| 17 | Cleanup & final audit: delete unused admin Blade views/partials/assets (keep `app.blade.php`, error/mail views, print view), guard tests, security-audit report, full gates | PENDING |

## Open questions / notes

- **PHPStan/Larastan not installed.** `AGENTS.md` requires `./vendor/bin/phpstan analyse`, but `composer.json` has no phpstan/larastan and `vendor/bin/phpstan` is absent. Adding it is a new dev package requiring owner approval (not in PLAN approved list). Recording as blocked gate; running all other gates (`php artisan test`, `pint --test`, `composer audit`, `npm run lint/type-check/build`, `npm audit --omit=dev`).
- **2FA / step-up not present in codebase.** Batch 0 spec mentions converting 2FA challenge/enrollment, but no Fortify, no `two_factor_*` columns, no middleware exist and `laravel/fortify` is not in the approved package list. Login conversion covers existing email/password + throttle + session regeneration + generic errors only. Implementing 2FA would require owner approval of Fortify and is treated as out of scope unless approved.
- **Fonts/CSP.** `SecurityHeaders` still allows `fonts.bunny.net`; `vite.config.js` no longer fetches Bunny CDN. Self-host decision (fontsource package) needs owner approval; left unchanged to avoid new package.
- **Pre-existing uncommitted WIP** (from earlier session on this branch): `MasterDataController`, `PondController`, `ShedController`, `types/index.ts`, `Resources/Admin/{PondResource,ShedResource}`, `Pages/{Ponds,Sheds}/{Index,Edit}.vue`, `components/app/{MasterDataIndex,MasterDataEdit,MasterDataField,PageHeader,TextArea}.vue`, `tests/Feature/Inertia/MasterDataInertiaTest.php`, `tests/Feature/M2/MasterDataAuthorizationTest.php`. Will be folded into Batch 5 when completed; not discarded.

## Batch log

| Batch | Status | Files changed | Tests / gates | Commit |
|---|---|---|---|---|
| 0 | DONE | `backend/tests/Feature/Inertia/SharedPropsTest.php`, `docs/INERTIA-PROGRESS.md` (foundation code + Auth/Login already in commit `dee1385`) | `php artisan test tests/Feature/Inertia tests/Feature/M1/AuthenticationTest.php tests/Feature/M1/AuthorizationTest.php` PASS (25 tests); `pint --test` PASS; `npm run type-check` PASS; `npm run lint` PASS; `npm run build` PASS; `npm audit --omit=dev` 0 vulnerabilities; `composer audit` reports pre-existing framework advisories (documented open question) | see commit `refactor(admin-inertia): batch 0 foundation` |
| 1 | DONE | `backend/app/Http/Controllers/Admin/DashboardController.php`, `backend/resources/js/Pages/Dashboard/Index.vue`, `backend/resources/js/components/app/DashboardCharts.vue`, `backend/tests/Feature/M10/DashboardTest.php`, `backend/tests/Feature/M14/RoleVisibilityTest.php`, `docs/INERTIA-PROGRESS.md` | `php artisan test tests/Feature/M10/DashboardTest.php tests/Feature/M14/RoleVisibilityTest.php` PASS (7 tests); `pint --test` PASS; `npm run type-check`/`lint`/`build` PASS; money cards/charts/labels omitted for worker/cashier; no raw user model/email in props | commit `refactor(admin-inertia): batch 1 dashboard` |
| 2 | DONE | `backend/app/Http/Controllers/Admin/UserController.php`, `backend/resources/js/Pages/Users/{Index,Create,Edit,UserForm}.vue`, `backend/resources/js/components/app/DataTable.vue`, `backend/tests/Feature/Inertia/UsersInertiaTest.php`, `backend/tests/Feature/M1/AuthorizationTest.php`, `docs/INERTIA-PROGRESS.md` | `php artisan test tests/Feature/M1/AuthorizationTest.php tests/Feature/M1/UserSettingsActivityTest.php tests/Feature/Inertia/UsersInertiaTest.php` PASS (18 tests); `pint --test` PASS; `npm run type-check`/`lint` PASS; props whitelisted (no password/remember_token/2FA fields), self-delete URL omitted, role options server-provided | commit `refactor(admin-inertia): batch 2 users` |
| 3 | DONE | `backend/app/Http/Controllers/Admin/SettingsController.php`, `backend/resources/js/Pages/Settings/Edit.vue`, `backend/tests/Feature/Inertia/SettingsInertiaTest.php`, `backend/tests/Feature/M1/UserSettingsActivityTest.php`, `docs/INERTIA-PROGRESS.md` | `php artisan test tests/Feature/Inertia/SettingsInertiaTest.php tests/Feature/M1/UserSettingsActivityTest.php tests/Feature/M14/RoleVisibilityTest.php` PASS (17 tests, 2157 assertions); `pint --test` PASS; `npm run type-check`/`lint`/`build` PASS; `npm audit --omit=dev` 0 vulnerabilities; props whitelisted (6 setting values only, no raw model), owner/super_admin only | commit `refactor(admin-inertia): batch 3 settings` |
| 4 | DONE | `backend/app/Http/Controllers/Admin/ActivityLogController.php`, `backend/resources/js/Pages/ActivityLog/Index.vue`, `backend/tests/Feature/Inertia/ActivityLogInertiaTest.php`, `backend/tests/Feature/M1/UserSettingsActivityTest.php`, `docs/INERTIA-PROGRESS.md` | `php artisan test tests/Feature/Inertia/ActivityLogInertiaTest.php tests/Feature/M1/UserSettingsActivityTest.php tests/Feature/M1/AuthorizationTest.php tests/Feature/M14/RoleVisibilityTest.php` PASS (22 tests, 2229 assertions); `pint --test` PASS; `npm run type-check`/`lint`/`build` PASS; `npm audit --omit=dev` 0 vulnerabilities; props whitelisted (no properties/attribute_changes/user_agent/causer model), owner only, read-only | commit `refactor(admin-inertia): batch 4 activity log` |
| 5 | DONE | `backend/app/Http/Controllers/Admin/{MasterDataController,SpeciesController,BreedController,ShedController,PondController,SupplierController,ItemController,ProductController}.php`, `backend/app/Http/Resources/Admin/{SpeciesResource,BreedResource,ShedResource,PondResource,SupplierResource,ItemResource,ProductResource}.php`, `backend/resources/js/Pages/{Species,Breeds,Sheds,Ponds,Suppliers,Items,Products}/{Index,Create,Edit}.vue`, `backend/resources/js/components/app/{MasterDataIndex,MasterDataEdit,MasterDataField,PageHeader,TextArea}.vue`, `backend/resources/js/types/index.ts`, `backend/tests/Feature/Inertia/MasterDataInertiaTest.php`, `backend/tests/Feature/M2/MasterDataAuthorizationTest.php`, `docs/INERTIA-PROGRESS.md` | `php artisan test tests/Feature/Inertia/MasterDataInertiaTest.php tests/Feature/M2/MasterDataAuthorizationTest.php tests/Feature/M2/MasterDataCrudTest.php` PASS (59 tests, 1292 assertions); `pint --test` PASS; `npm run type-check`/`lint`/`build` PASS; `npm audit --omit=dev` 0 vulnerabilities; all 7 modules Index/Create/Edit Inertia with whitelisted resources/rows, nested `unit_options` errors supported, no cost/notes/created_by in index props; product has no image upload in controller; `PageHeader`/`TextArea` shared components now tracked | commit `refactor(admin-inertia): batch 5 master data` |
| 6 | DONE | `backend/app/Http/Controllers/Admin/LivestockUnitController.php`, `backend/resources/js/Pages/LivestockUnits/{Index,Create,Show}.vue`, `backend/resources/js/components/app/RowVoidForm.vue`, `backend/resources/js/types/index.ts`, `backend/tests/Feature/Inertia/LivestockUnitsInertiaTest.php`, `backend/tests/Feature/M3/{LivestockUnitAuthorizationTest,LivestockUnitCreationTest,UnitEventTest,UnitQuantityStatusTest}.php`, `backend/tests/Feature/M14/RoleVisibilityTest.php`, `backend/tests/Feature/M5/UsageAuthorizationTest.php`, `backend/tests/Feature/M6/ProductionAuthorizationTest.php`, `docs/INERTIA-PROGRESS.md` | `php artisan test tests/Feature/M3 tests/Feature/Inertia/LivestockUnitsInertiaTest.php tests/Feature/M14/RoleVisibilityTest.php tests/Feature/M5/UsageAuthorizationTest.php tests/Feature/M6/ProductionAuthorizationTest.php` PASS (57 tests, 2937 assertions); `pint --test` PASS; `npm run type-check`/`lint`/`build` PASS; `npm audit --omit=dev` 0 vulnerabilities; `composer audit` reports 28 pre-existing advisories (documented open question); Index/Create/Show Inertia with whitelisted props; show props role-gated (costs/labels/suppliers/sheds/ponds/void_url only for permitted roles, `can.see_costs` key), nested `stockings.N.*` errors shared; event/void/close flows redirect to show | commit `refactor(admin-inertia): batch 6 livestock units` |
| 7 | DONE | `backend/app/Http/Controllers/Admin/StockController.php`, `backend/resources/js/Pages/Stock/Index.vue`, `backend/tests/Feature/Inertia/StockInertiaTest.php`, `backend/tests/Feature/M4/{StockOverviewTest,PurchaseAuthorizationTest}.php`, `backend/tests/Feature/M14/RoleVisibilityTest.php`, `docs/INERTIA-PROGRESS.md` | `php artisan test tests/Feature/M4/StockOverviewTest.php tests/Feature/M4/PurchaseAuthorizationTest.php tests/Feature/Inertia/StockInertiaTest.php tests/Feature/M14/RoleVisibilityTest.php` PASS (19 tests, 2318 assertions); `pint --test` PASS; `npm run type-check`/`lint`/`build` PASS; `npm audit --omit=dev` 0 vulnerabilities; Stock/Index Inertia with whitelisted paginated rows, `average_cost` row key + label omitted for cashier/worker, no raw Item/snapshots in props | commit `refactor(admin-inertia): batch 7 stock overview` |
| 8 | DONE | `backend/app/Http/Controllers/Admin/PurchaseController.php`, `backend/resources/js/Pages/Purchases/{Index,Create,Show}.vue`, `backend/tests/Feature/Inertia/PurchasesInertiaTest.php`, `docs/INERTIA-PROGRESS.md` | `php artisan test tests/Feature/Inertia/PurchasesInertiaTest.php tests/Feature/M4` PASS (26 tests, 463 assertions); `pint --test` PASS; `npm run type-check`/`lint`/`build` PASS; Index/Create/Show Inertia with whitelisted props, search/filter preserved, nested `items.N.*` errors shared, void via `RowVoidForm` with reason, store/void flows redirect to show, cashier/worker 403, missing 404 | commit `refactor(admin-inertia): batch 8 purchases` |
| 9 | DONE | `backend/app/Http/Controllers/Admin/{FeedingController,TreatmentController,VaccineScheduleController}.php`, `backend/resources/js/Pages/{Feedings,Treatments,VaccineSchedules}/Index.vue`, `backend/tests/Feature/Inertia/DailyEntryInertiaTest.php`, `backend/tests/Feature/M5/UsageAuthorizationTest.php`, `backend/tests/Feature/M14/RoleVisibilityTest.php`, `docs/INERTIA-PROGRESS.md` | `php artisan test tests/Feature/M5 tests/Feature/M14/RoleVisibilityTest.php tests/Feature/Inertia/DailyEntryInertiaTest.php` PASS (38 tests, 2769 assertions); `pint --test` PASS; `npm run type-check`/`lint`/`build` PASS; `npm audit --omit=dev` 0 vulnerabilities; `composer audit` reports 28 pre-existing advisories (documented open question); Index pages Inertia with whitelisted rows/options/labels, cost fields + labels omitted for roles without `reports.profit`, `void_url` only when permitted and active, treatment withdrawal labels, vaccine pending `status_url` only for managers, quick-entry/void/status flows and validation errors shared | commit `refactor(admin-inertia): batch 9 daily entry a` |
