# PLAN.md — Agro Firm Management System (AFMS)

> AI-facing spec. Read sections 0, 1, 4 and ONLY the sections named in the current milestone (section 12). If anything is ambiguous, STOP and ask.

## 0. Assumptions (follow as written; owner edits here if wrong)
1. Admin app = ONE Laravel project using the official Vue starter kit (Inertia + Vue 3 + TypeScript + shadcn-vue). Customer portal = separate Vue 3 + TS + Tailwind PWA in `portal/`, talking to `/api/v1` of the same Laravel app.
2. Roles: Owner, Manager, Cashier, Worker (কর্মী). Portal customers log in with phone + password (Owner/Manager creates the account). SMS OTP is v2.
3. UI default English (`en`), Bengala option. Currency ৳. Timezone `Asia/Dhaka`. No offline mode in v1.
4. Shared expenses are split to SECTORS by owner-set percent; inside a sector the share is spread over that sector's active units proportional to active days in the expense month (rule R6). {{confirm}}
5. Vouchers are bound to one customer, expire (default 90 days, setting), partial use allowed, refunds-by-return may be issued as a voucher.
6. Sales are never deleted: cancel or return only. Stock/ledger rows are append-only (void/reverse, never edit or delete).
7. PDF/print: A4 + 80mm thermal receipts via print-optimized pages in v1; PDF download is added in M10 after a Bangla-rendering spike (Bangla conjuncts often break in some PHP PDF libraries; a headless-Chromium based generator renders Bangla correctly but needs Chromium on the VPS). {{decision at M10}}
8. Supplier payments/ledger, SMS, portal ordering, native app = out of scope (v2).
9. Versions per owner's draft (verified by owner 8 Dec 2026): Laravel 13.x, PHP 8.5, Vue 3.5.x, TypeScript 6.0.x, Tailwind 4.3.x, MySQL 9.7 LTS. At M0 print the installed versions and report any difference. Do NOT write code from memory of older versions: read the generated starter-kit code first and follow its conventions.

## 1. Goal & Scope
**Goal:** one place for the farm's purchases, rearing, costs, production and sales, showing profit/loss per batch, animal and pond-cycle, per sector and for the whole farm.
**MVP modules:** auth/roles, master data, livestock units & events, stock & purchases, feeding/treatment/vaccine/expenses, production, sales & payments, dues/vouchers/returns, reports & dashboard, customer portal (API + PWA), reminders & backups.
**Out of scope (v2):** SMS reminders, offline admin, portal orders, native app, supplier ledger, multi-farm, SMS OTP.

## 2. Setup Facts
- Repo root = Laravel app. `portal/` = separate Vite app with its own `package.json`.
- Local: admin `http://localhost:8000`, portal `http://localhost:5174`, API `http://localhost:8000/api/v1`. Prod: `app.{{domain}}`, `portal.{{domain}}`.
- `.env`: `APP_TIMEZONE=Asia/Dhaka`, `APP_LOCALE=bn`, `APP_FALLBACK_LOCALE=en`, `PORTAL_URL=http://localhost:5174` (CORS allowed origin for `/api/*`). `portal/.env`: `VITE_API_BASE_URL`.
- Approved extra packages (nothing else without asking): `spatie/laravel-permission` (roles), `spatie/laravel-activitylog`, `spatie/laravel-backup`, `maatwebsite/excel`, `laravel/sanctum` (portal tokens), `pestphp/pest`; JS: `vue-i18n`, `vue-chartjs` + `chart.js`, `@fontsource` Noto Sans Bengali (exact package name checked by owner), `vite-plugin-pwa` (portal only). PDF generator decided in M10.
- Admin pages use Inertia (no axios in pages). Portal uses axios via `portal/src/services/api.ts`.

## 3. Roles & Permissions (spatie/laravel-permission; permission names `module.action`)
| Area | Owner | Manager | Cashier | Worker |
|---|---|---|---|---|
| Users, roles, settings, activity log | ✔ | ✖ | ✖ | ✖ |
| Master data (species, breeds, sheds, ponds, suppliers, items, products) | ✔ | ✔ | view | view |
| Livestock units; events: purchase/birth/transfer | ✔ | ✔ | view | view |
| Events: death, weight | ✔ | ✔ | ✖ | ✔ |
| Stock & purchases | ✔ | ✔ | view stock | view stock |
| Feeding, treatment, vaccine, production, water logs | ✔ | ✔ | ✖ | ✔ |
| Expenses | ✔ | ✔ | ✖ | ✖ |
| Customers (create/edit) | ✔ | ✔ | ✔ | ✖ |
| Create sale, print, collect payment/due | ✔ | ✔ | ✔ | ✖ |
| Cancel sale, returns, void rows | ✔ | ✔ | ✖ | ✖ |
| Issue voucher / redeem voucher | ✔ / ✔ | ✔ / ✔ | ✖ / ✔ | ✖ |
| Withdrawal-warning override | ✔ | ✔ | ✖ | ✖ |
| Ledger manual adjustment, credit limit | ✔ | ✖ | ✖ | ✖ |
| Operational reports (stock, feeding, mortality, production) | ✔ | ✔ | ✖ | ✖ |
| Financial reports (cost, profit/loss, FCR, dashboard money cards) | ✔ | ✔ | ✖ | ✖ |
Workers/Cashiers must never receive cost or profit data in Inertia props (not even hidden).

## 4. Domain & Accounting Rules (numbered; every rule needs a Pest test)
- **R1 Money/quantity:** money `DECIMAL(12,2)`; quantity & weight `DECIMAL(12,3)`; unit costs/average costs `DECIMAL(12,4)` (4 dp needed for weighted average). `bcmath` only, never float. Line amounts rounded half-up to 2 dp; totals = sum of rounded lines.
- **R2 Append-only ledgers:** item stock, product stock (lots), customer ledger, voucher redemptions, payments are append-only. Corrections = reversing row or void (R22). No hand-editable balance columns. Allowed cached columns (written ONLY by the owning service inside a transaction, each covered by a consistency test): `product_lots.quantity_remaining`, `item_stock_movements.running_qty/running_avg_cost`, `customer_ledger.balance_after`.
- **R3 Transactions:** anything touching stock, ledger, payments, vouchers or sales runs in one `DB::transaction()` with `lockForUpdate()` on every row it reads then writes (item, lots, voucher, customer, number sequence). Failure = nothing persists.
- **R4 Weighted average cost:** on purchase `new_avg = (old_qty*old_avg + qty*unit_price) / (old_qty + qty)` (4 dp). Consumption cost = qty × current avg, snapshotted in `feedings`/`treatments` (`unit_cost`, `total_cost`). Stock may not go negative (422 naming item and shortage). A purchase can be voided only if no later movement of that item exists.
- **R5 Unit quantity & status:** `current_quantity` = SUM of `unit_events` inflow (purchase, birth) − outflow (death, sale, cull). Never below 0. Status: `running` → `partially_sold` on first sale outflow → `sold_out` when quantity 0 after sales → `closed` (manual, Owner/Manager; allowed only when quantity 0 or with confirm).
- **R6 Cost attribution:** each cost belongs to a unit: purchase price + transport (`unit_events` purchase), feedings, treatments, direct expenses (`expenses.livestock_unit_id`). Shared expense (`is_shared=1`): allocations by sector (`species.category`) with percents summing ≤ 100; remainder shown as "unallocated" line and included in farm total. Sector amount is spread over that sector's units active in the expense month proportional to active days (computed in report service, not stored).
- **R7 Profit:** `unit_profit = revenue (allocations) − (purchase + transport + feeding + treatment + direct expenses + allocated shared)`. For `running`/`partially_sold` units show "invested so far" and "revenue so far", never "loss". Profit/loss shown for `sold_out`/`closed`. Dead animals' costs stay on the unit.
- **R8 Production lots:** `productions` of kind egg/milk/fish_harvest create a `product_lot` (qty in base unit, source unit, produced_on).
- **R9 Sale allocation:** lot products (egg, milk, fish) consume lots FIFO (oldest `produced_on`, then id) across units; each slice creates a `sale_item_allocations` row. Insufficient stock = 422. Direct products (live bird/duck, goat, cow) reference one `livestock_unit_id`; qty ≤ unit current_quantity; creates a `sale` unit_event; one allocation row.
- **R10 Revenue split:** allocation revenue = line `net_total × slice_qty / base_qty`; rounding remainder on the last slice.
- **R11 Discounts:** line discount (amount or percent) first, then invoice discount (amount or percent of post-line subtotal) spread over lines proportionally; rounding remainder to last line; `net_total` of lines sums exactly to `sales.total`. Discount > amount = 422.
- **R12 Numbers:** `INV-YYYYMM-0001`, `RET-YYYYMM-0001` via `number_sequences` with `lockForUpdate`. Voucher code = 8 chars A–Z/2–9 (no O/0/I/1), unique.
- **R13 Payment & credit:** multiple payment methods per sale (cash, bkash, nagad, bank, voucher); paid ≤ total; `due = total − paid`. Walk-in (no customer) must have due 0. Credit: `customer_due_after_sale ≤ credit_limit` (default 0 = no credit) else 422.
- **R14 Customer ledger:** sale → debit total; payment/due collection → credit; return adjusted to due → credit; cancellation → credit; manual adjustment (Owner) either side. Due = SUM(debit − credit). Due collection auto-allocates to oldest unpaid invoices (one payment row per invoice).
- **R15 Voucher:** issuing is a liability (no income/expense, no ledger entry). Redeem inside the sale transaction: lock voucher; must be active, unexpired, same customer, amount ≤ balance and ≤ sale due; creates `payments(method=voucher)` + `voucher_redemptions`. Balance = amount − SUM(non-reversed redemptions). Cancelled sale reverses its redemptions (balance restored). Voucher cancellable only if never redeemed.
- **R16 Cancel & return:** Cancel (whole invoice, reason required, Manager+): status `cancelled`, reversal rows for stock/lots/unit quantity/ledger, payments `reversed_at`, allocations reversed. Return (partial): items + qty + refund method (`cash`, `adjust_due`, `voucher`) + `restock` flag; negative allocation rows reduce unit revenue proportionally; `voucher` refund creates a voucher.
- **R17 Withdrawal:** treatment sets `withdrawal_until` and `withdrawal_applies_to` (subset of milk/egg/meat). Product kind → type: egg→egg, milk→milk, bird/goat/cow/fish→meat. Selling from a unit with active withdrawal for that type (`withdrawal_until ≥ sold_on`) needs `confirm_withdrawal=true` + permission `withdrawal.override`; otherwise 422 listing the lines. Override is logged.
- **R18 Reminders:** daily scheduler creates in-app alerts: vaccine due in next N days (setting, default 3) or overdue; item stock ≤ `reorder_level`. Shown on dashboard.
- **R19 Portal security:** `CustomerAccount` model, Sanctum token with ability `portal`, middleware `EnsurePortalCustomer`; every query scoped by customer; other customer's record = 404; API Resources are explicit whitelists. Tests assert forbidden keys never appear in any portal response: `cost`, `unit_cost`, `total_cost`, `profit`, `livestock_unit_id`, `supplier`, `created_by`, other customers' data.
- **R20 Locale/time:** store ASCII digits and ISO dates; display via `Intl` (`bn-BD`/`en`), date `dd/MM/yyyy`; business dates are `date` columns in Asia/Dhaka.
- **R21 Activity log:** create/update/void/cancel/override on money & stock models logs who, what, old/new.
- **R22 Void, don't delete:** `unit_events`, `feedings`, `treatments`, `productions`, `expenses`, `purchases` have `voided_at`, `void_reason`, `voided_by`. Void (Manager+) reverses its stock movement; re-enter to correct. Sales/payments follow R16.

## 5. Security Controls (NON-NEGOTIABLE — every milestone must satisfy; see skill `security-audit`)

These controls are additional to rules R1–R22. The full audit checklist lives in the `security-audit` skill file (`outputs/security-audit.md`).

1. **No mass assignment:** never `$request->all()`, `Model::unguard()`, or missing explicit `$fillable` on models. Every write endpoint uses a dedicated `FormRequest` with strict types, min/max bounds, enum/exists rules.
2. **Authorization & IDOR:** every endpoint authorizes via Policy/Gate; every portal query scopes by the authenticated user. Client-supplied `user_id`/`customer_id` are never trusted; another customer's record = 404.
3. **SQL injection:** use Eloquent ORM or parameter bindings only. Never interpolate variables into `whereRaw`, `selectRaw`, `orderByRaw`, `havingRaw`, or `DB::statement`; sort columns/directions pass an explicit allowlist.
4. **Transactions & locking:** anything touching stock, ledger, payments, vouchers or sales runs in one `DB::transaction()` with `lockForUpdate()` on every row it reads then writes (R3).
5. **File uploads:** validate real MIME type (not extension), max size limit, random UUID filenames (`Str::uuid()`), store on private disk (`storage/app/private`); never directly in `public/`. Uploaded receipts are private to the owning customer.
6. **Data exposure / whitelists:** controllers return `JsonResource` (explicit whitelists), never raw models. Portal responses never include forbidden keys: `cost`, `unit_cost`, `total_cost`, `profit`, `livestock_unit_id`, `supplier`, `created_by`, or other customers' data.
7. **Audit logging:** create/update/void/cancel/override on money & stock models log who/what/old/new (actor_id, action, auditable_type, auditable_id, old_values, new_values, ip_address, user_agent).
8. **Money precision:** money `decimal(12,2)`, quantity `decimal(12,3)`, unit cost `decimal(12,4)`. Never float/double.
9. **Append-only ledgers:** `unit_events`, `feedings`, `treatments`, `productions`, `expenses`, `purchases` have `voided_at`, `void_reason`, `voided_by`. Never hand-edit or delete these rows; void or reverse instead.
10. **Frontend:** no `v-html` without `DOMPurify.sanitize()`; no `localStorage`/`sessionStorage` for auth tokens or PII; dynamic `:href`/`src` reject `javascript:`/`data:`.
11. **Security headers:** CSP, `X-Frame-Options: DENY`, `X-Content-Type-Options: nosniff`, `Referrer-Policy`.
12. **Zero secrets:** no hardcoded keys/secrets in code or tests; `APP_DEBUG=false` in production configs.

Every milestone must pass the `security-audit` skill before it is marked done.

## 5. Golden Examples (use as test fixtures)
- **G1 weighted average:** buy 100 kg @ ৳50 → avg 50.0000. Buy 100 kg @ ৳60 → avg 55.0000, stock 200. Feed 50 kg → cost ৳2,750.00, stock 150, avg stays 55.0000. Feeding 151 kg → 422.
- **G2 FIFO allocation:** lot A (unit A, 2026-12-01) 120 eggs; lot B (unit B, 2026-12-02) 120 eggs. Sale 150 eggs @ ৳12 = 1,800; invoice discount ৳100 → net 1,700. Allocations: A 120 → ৳1,360.00; B 30 → ৳340.00. Lot A remaining 0, lot B remaining 90.
- **G3 voucher:** voucher ৳500. Sale ৳800: redeem 500 + cash 300 → voucher balance 0. Another sale ৳300: redeem 300 → balance 200. Cancel that sale → balance 500 again.
- **G4 credit limit:** limit ৳5,000, current due ৳4,000; new sale ৳1,500 paid ৳200 → due after 5,300 > 5,000 → 422. Paid ৳700 → due after 4,800 → OK.
- **G5 discount rounding:** lines ৳333.33 and ৳666.67, invoice discount 10% (৳100.00) → line nets 300.00 and 600.00; sum 900.00 = total.
- **G6 withdrawal:** treatment on unit U with `withdrawal_until=2026-12-12`, applies to `egg`. Selling U's eggs on 2026-12-10 without confirm → 422; with confirm + permission → OK and logged; on 2026-12-13 → OK without confirm.

## 6. Database Schema
Conventions: bigIncrements `id`; FKs indexed; `timestamps` on all; `created_by` → users (nullOnDelete) on all transactional tables. **VOID** = also has `voided_at` (nullable), `void_reason` (string 200, nullable), `voided_by` (nullable FK users). Money `decimal(12,2)`, qty `decimal(12,3)`, unit cost `decimal(12,4)`. Delete behavior: master/reference data `restrictOnDelete`; child rows of a parent record `cascadeOnDelete` only where the parent is never deleted in practice (otherwise restrict). Users/roles/permissions/activity_log/personal_access_tokens/jobs come from the starter kit and packages.

### Users & settings
- `users`: name(150), email(180, unique), password, locale enum(bn,en) default bn, is_active bool default true. Roles via spatie tables.
- `settings`: key(80, unique), value(text). Keys: `farm_name`, `address`, `phone`, `receipt_footer`, `voucher_default_days`(90), `vaccine_reminder_days`(3).
- `number_sequences`: key(40, unique), last_value unsigned bigint.

### Master data
- `species`: name_bn(100), name_en(100), category enum(fish,cattle,goat,poultry,waterfowl), tracking_mode enum(batch,individual,pond_cycle).
- `breeds`: species_id→species(restrict), name_bn, name_en.
- `sheds`: name(100), species_category enum nullable, capacity unsigned int nullable, notes.
- `ponds`: name(100), area_decimal decimal(10,2) nullable (শতক), depth_ft decimal(5,2) nullable, is_active bool, notes.
- `suppliers`: name(150), phone(30) nullable, address nullable, notes.
- `items` (feed/medicine/vaccine): type enum(feed,medicine,vaccine,other), name_bn, name_en, unit(20) (kg|bag|ml|dose|piece), reorder_level qty default 0, default_withdrawal_days smallint default 0, is_active.
- `products` (sellable): name_bn, name_en, kind enum(egg,milk,bird,duck,fish,goat,cow,other), stock_mode enum(lot,direct), base_unit enum(piece,kg,liter,head), unit_options json nullable (e.g. `[{"unit":"hali","factor":4},{"unit":"dozen","factor":12}]`), default_price(12,2), portal_visibility enum(quantity,availability,hidden) default availability, is_active.

### Livestock
- `livestock_units`: code(30, unique, e.g. `BAT-2026-001`/tag no.), tracking_mode enum(batch,individual,pond_cycle), species_id→species (nullable for mixed pond cycles), breed_id nullable, shed_id nullable, pond_id nullable, tag_no(40, unique nullable), sex enum(male,female) nullable, dob date nullable, dam_id→livestock_units nullable, started_on date, closed_on date nullable, status enum(running,partially_sold,sold_out,closed) default running, notes. Index (status), (species_id, status).
- `unit_stockings` (pond cycles): livestock_unit_id→units(cascade), species_id, quantity unsigned int, avg_weight_g decimal(8,2) nullable, stocked_on date. 
- `unit_events` **VOID**: livestock_unit_id→units(restrict), type enum(purchase,birth,death,sale,cull,weight,transfer,adjustment), occurred_on date, quantity(12,3) nullable (always positive; sign from type, R5), amount(12,2) default 0 (purchase total), transport_cost(12,2) default 0, supplier_id nullable, weight_kg(12,3) nullable, from_shed_id/to_shed_id/from_pond_id/to_pond_id nullable, cause(150) nullable, sale_item_id nullable, notes. Index (livestock_unit_id, occurred_on).

### Stock & purchases
- `purchases` **VOID**: purchase_no(30, unique), supplier_id, purchased_on date, total(12,2), paid_amount(12,2) default 0, notes.
- `purchase_items`: purchase_id→purchases(cascade), item_id→items(restrict), quantity(12,3), unit_price(12,4), line_total(12,2).
- `item_stock_movements`: item_id, type enum(purchase,feeding,treatment,adjustment,wastage,reversal), quantity(12,3) signed, unit_cost(12,4), running_qty(12,3), running_avg_cost(12,4), moved_on date, reference_type, reference_id (morph). Index (item_id, id).

### Usage & costs
- `feedings` **VOID**: livestock_unit_id, item_id, fed_on date, quantity(12,3), unit_cost(12,4), total_cost(12,2), notes.
- `treatments` **VOID**: livestock_unit_id, item_id, kind enum(treatment,vaccination,deworming), given_on date, dose_text(100), quantity(12,3), unit_cost(12,4), total_cost(12,2), withdrawal_until date nullable, withdrawal_applies_to json nullable (subset of milk/egg/meat), next_due_on date nullable, notes.
- `vaccine_schedules`: livestock_unit_id, item_id nullable, title(150), due_on date, status enum(pending,done,skipped) default pending, treatment_id nullable.
- `expenses` **VOID**: category enum(labor,electricity,water,repair,pond_prep,transport,other), expense_date date, amount(12,2), description, livestock_unit_id nullable (direct), is_shared bool default false.
- `expense_allocations`: expense_id→expenses(cascade), sector enum(fish,cattle,goat,poultry,waterfowl), percent decimal(5,2), amount(12,2).
- `water_logs`: pond_id, livestock_unit_id nullable, logged_on date, ph decimal(4,2) nullable, temperature_c decimal(4,1) nullable, dissolved_oxygen decimal(4,2) nullable, notes.

### Production & lots
- `productions` **VOID**: livestock_unit_id, product_id→products, produced_on date, quantity(12,3) (base unit), notes.
- `product_lots`: product_id, livestock_unit_id, production_id nullable, produced_on date, quantity_in(12,3), quantity_remaining(12,3). Index (product_id, produced_on, id).

### Sales, payments, returns
- `customers`: name(150), phone(30, unique nullable), address nullable, credit_limit(12,2) default 0, notes, is_active.
- `sales`: invoice_no(30, unique), customer_id nullable→customers(restrict), sold_on date, subtotal(12,2), discount_type enum(none,amount,percent) default none, discount_value(12,2) default 0, discount_total(12,2) default 0 (line + invoice), total(12,2), paid_total(12,2), due_amount(12,2), status enum(completed,cancelled) default completed, cancelled_at nullable, cancel_reason nullable, withdrawal_overridden bool default false, notes. Index (customer_id, sold_on), (sold_on).
- `sale_items`: sale_id(cascade), product_id(restrict), entered_unit(20), entered_qty(12,3), base_qty(12,3), weight_kg(12,3) nullable, unit_price(12,2) per base unit, line_discount_type enum(none,amount,percent), line_discount_value(12,2), line_total(12,2) (after line discount), net_total(12,2) (after invoice-discount share), livestock_unit_id nullable (direct products).
- `sale_item_allocations`: sale_item_id(cascade), livestock_unit_id(restrict), product_lot_id nullable, quantity(12,3) (negative for returns), revenue(12,2) (negative for returns).
- `payments`: sale_id nullable, customer_id nullable, type enum(sale_payment,due_collection), method enum(cash,bkash,nagad,bank,voucher), amount(12,2), paid_on date, reference(60) nullable, reversed_at nullable.
- `sale_returns`: return_no(30, unique), sale_id, returned_on date, reason, refund_method enum(cash,adjust_due,voucher), total(12,2).
- `sale_return_items`: sale_return_id(cascade), sale_item_id, base_qty(12,3), amount(12,2), restock bool.

### Ledger & vouchers
- `customer_ledger`: customer_id, entry_type enum(sale,payment,return_adjustment,cancellation,adjustment), entry_date date, debit(12,2) default 0, credit(12,2) default 0, balance_after(12,2), reference_type, reference_id, note. Index (customer_id, id).
- `vouchers`: code(12, unique), customer_id→customers(restrict), amount(12,2), issued_on date, expires_on date, source enum(manual,return), sale_return_id nullable, status enum(active,cancelled) default active, notes.
- `voucher_redemptions`: voucher_id, sale_id, payment_id, amount(12,2), reversed_at nullable.

### Portal
- `customer_accounts`: customer_id→customers(cascade, unique), phone(30, unique), password, is_active bool, last_login_at nullable. Uses `HasApiTokens`.

## 7. Admin Screens (Inertia pages; routes in `routes/web.php`, permission middleware per section 3)
| Module | Pages |
|---|---|
| Auth/Layout | Login, Dashboard, sidebar by permission, language switch (bn/en) |
| Users & Settings | Users list/form (role), Settings, Activity log |
| Master data | Species, Breeds, Sheds, Ponds, Suppliers, Items, Products (CRUD) |
| Livestock | Units index (filters: sector, status, species), Create (batch / individual / pond cycle), Show (tabs: Overview, Events, Feedings, Treatments, Productions, Costs & Profit) |
| Stock | Purchases (list/create/show), Stock overview (qty, avg cost, low-stock) |
| Daily entry | Feeding quick-entry, Treatment/Vaccine entry + schedule list, Production entry, Water log, Expenses (+ allocation form) |
| Sales | Sales list, New sale (POS style: customer, lines, discount, payments, voucher), Sale show (print A4/thermal), Cancel, Return |
| Customers | List, Form, Show (invoices, ledger, vouchers, due collection), Portal account create/reset |
| Vouchers | List, Issue, Show |
| Reports | Unit profit/loss, Sector summary, Farm totals, Feed & medicine usage, FCR, Mortality, Sales, Dues, Stock; date filter; export (M10) |

## 8. Customer Portal API (`/api/v1`, Sanctum token ability `portal`, throttle 60/min, login 5/min)
Response contract: `{success, message, data}`; paginated adds `meta{current_page,last_page,per_page,total}`; 422 `{success:false,message,errors}`; 401/404/429 `{success:false,message}`.
| Method | Path | Returns |
|---|---|---|
| POST | /login | `{customer:{name,phone}, token}` (phone + password) |
| POST | /logout | — |
| GET | /me | `{name, phone, total_due, voucher_balance}` |
| GET | /purchases | paginated `{id, invoice_no, sold_on, total, paid_total, due_amount, status}` |
| GET | /purchases/{id} | + `items[{product_name, quantity, unit, unit_price, net_total}]`, `payments[{method, amount, paid_on}]` |
| GET | /purchases/{id}/receipt | receipt PDF/printable (after M10) |
| GET | /payments | paginated own payments |
| GET | /vouchers | `{code, amount, balance, expires_on, status}` |
| GET | /stock | active products with `portal_visibility != hidden`: `{product_name, unit, price, available}` where `available` = number (quantity), boolean (availability), absent (hidden) |

## 9. Reports & Dashboard
- **Unit report:** revenue, purchase, transport, feed, treatment, direct, allocated shared, total cost, profit (rule R7), cost per head/kg, status.
- **Sector report:** fish (per pond/cycle), cattle, goat, poultry, waterfowl: per-unit rows + sector total. **Farm report:** all sectors + unallocated shared costs + totals (revenue, cost, investment, profit/loss), plus cash-basis view (collections vs spending).
- **FCR:** `total_feed_kg ÷ weight_gain_kg`, where gain = (sold/harvested weight + latest estimated biomass) − initial biomass; estimated biomass = alive qty × latest sampled avg weight. Show "—" when weight data is missing.
- **Mortality rate:** deaths ÷ (initial + purchased + born) × 100.
- **Dashboard cards:** today's sales, today's collection, total due, today's expense, egg & milk production today, deaths (7 days), low stock, upcoming/overdue vaccines. Money cards hidden from roles without `reports.profit`.
- **Charts (Chart.js):** monthly income vs expense, profit by sector, expense category share, production trend.
- Filters: date range, sector, unit, product. Report math lives in `app/Services/Reports/*`, never in controllers or Vue.

## 10. UI/UX & Design System
- Track B: shadcn-vue (from the starter kit) is the component base. Reuse its Button, Input, Select, Checkbox, RadioGroup, Switch, Calendar/DatePicker, Dialog, Sheet, Table, Tabs, Tooltip, Sonner/toast. Owner adds more components via CLI; the model never installs UI libraries.
- Domain components (`resources/js/components/app/`): `MoneyInput`, `QuantityInput`, `UnitSelect`, `DateField`, `StatusBadge`, `StatCard`, `DataTable` wrapper (loading/empty/error), `ConfirmDialog`, `PageHeader`, `ReceiptView`.
- Tokens: primary = green (agro), neutral = slate; danger red, warning amber, success green; font Noto Sans Bengali + system fallback; radius `lg`. Defined once in the app CSS; no hex or arbitrary values in pages.
- Bangla-first: all text via `vue-i18n` keys (`resources/js/lang/{bn,en}.json`) and Laravel `lang/{bn,en}` (validation, enum labels). No hardcoded UI strings.
- Mobile-first for daily entry (feeding, death, production): big inputs, one-screen forms, date defaults to today.
- Every page handles loading, empty, error; every form shows server errors under fields (`form.errors`) and disables submit while processing.

## 11. File Map
**Backend (repo root)**
- `app/Models`, `app/Enums`, `app/Policies`, `app/Http/Controllers/{Admin,Api/V1}`, `app/Http/Requests/*`, `app/Http/Resources/Portal/*` (whitelists)
- `app/Actions/*` (single use cases: `CreateSale`, `CancelSale`, `RecordReturn`, `IssueVoucher`, `RedeemVoucher`, `RecordPurchase`, `RecordFeeding`, ...), `app/Services/Accounting/{MoneyMath,WeightedAverageCost,ItemStockService,LotService,CustomerLedgerService,DiscountDistributor,NumberGenerator}.php`, `app/Services/Reports/*`
- `app/Support/ApiResponse.php` (portal API only), `bootstrap/app.php` (JSON errors for `api/*`), `database/{migrations,factories,seeders}` (seeder: species/breeds for Bangladesh, products, demo data), `tests/{Feature,Unit}` (Pest; golden examples in `tests/Feature/Accounting/*`)
**Admin frontend (`resources/js`)**: `pages/*` per module, `components/ui` (shadcn-vue), `components/app`, `layouts`, `composables/useFormat.ts`, `lang/*`
**Portal (`portal/src`)**: `services/{api,authService,purchaseService,stockService}.ts`, `stores/auth.ts`, `router`, `views/*` (Login, Home, Purchases, PurchaseDetail, Vouchers, Stock), `components/*`, PWA manifest + service worker config.

## 12. Milestones (1 session = 1 milestone; owner commits after each)
Each milestone: read sections 0, 1, 4 + the listed sections; list files before coding; finish only when every checkbox is true and the commands succeed (show output). Backend commands: `php artisan test` (Pest). Frontend: `npm run build`, `npm run lint`, and the type-check script in `package.json`. Portal: same inside `portal/`.

### M0 — Verify scaffold & conventions (read: 2, 10)
- [ ] Print `php -v`, `php artisan --version`, `node -v`, DB version; report any difference from section 0 item 9
- [ ] Read the starter-kit code (layout, pages, form pattern, shadcn-vue location) and write a 15-line `docs/CONVENTIONS.md` of what you found; do not change it
- [ ] Set timezone, locales (bn/en files), CORS for `/api/*` from `PORTAL_URL`, Pest running, `ApiResponse` + JSON error handling for `api/*`
- [ ] Noto Sans Bengali font loaded; `php artisan test` and `npm run build` pass
- [ ] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M1 — Roles, users, settings, layout (read: 3, 7, 10)
- [x] spatie permission + activity log installed (owner runs composer); roles & permissions seeded per section 3; seeded demo users (one per role, password `password`)
- [x] Users CRUD (Owner), Settings page, Activity log page, sidebar filtered by permission, language switch persisted on `users.locale`
- [x] Tests: each role can/cannot reach each module route; deactivated user cannot log in
- [x] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M2 — Master data (read: 6 Master data, 7)
- [x] Migrations, models, factories, FormRequests, policies, CRUD pages for species, breeds, sheds, ponds, suppliers, items, products
- [x] Seeder: species/breeds common in Bangladesh (e.g. rui, katla, tilapia, pangas; sonali, broiler, layer; khaki campbell; black bengal goat; cattle), products (egg, milk, live bird, fish, goat, cow)
- [x] Tests: validation, permissions, delete blocked when referenced
- [x] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M3 — Livestock units & events (read: 4 R5 R22, 6 Livestock, 7)
- [x] Create unit as batch / individual / pond cycle (with `unit_stockings`); `UnitQuantityService`; events purchase/birth/death/weight/transfer/cull; void event
- [x] Unit show page with Overview + Events; quantity & status computed per R5; "months/age" computed from dates
- [x] Tests: quantity never < 0, status transitions, birth creates child unit with `dam_id`, worker can add death/weight only
- [x] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M4 — Items, purchases, stock (read: 4 R1 R2 R3 R4 R22, G1, 6 Stock)
- [x] `WeightedAverageCost` + `ItemStockService`; purchase create/show/void; stock overview with avg cost and low-stock flag
- [x] Tests: G1 exactly; negative stock 422; void purchase blocked after later movement; concurrency test (two parallel consumes)
- [x] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M5 — Feeding, treatment, vaccines, expenses, water (read: 4 R4 R6 R17 R18, G6, 6 Usage)
- [x] Feeding quick-entry (mobile-first), treatment/vaccination entry with withdrawal fields, vaccine schedule + reminder command, expenses with sector allocation form (sum ≤ 100%), water logs
- [x] Unit show tabs: Feedings, Treatments, Costs
- [x] Tests: cost snapshots, allocation validation, reminder command output, void reverses stock
- [x] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M6 — Production & lots (read: 4 R8 R22, 6 Production, 7)
- [ ] Production entry (egg/milk/fish harvest) creating `product_lots`; today's production list; unit Productions tab
- [ ] Tests: lot created with correct qty; void production blocked if lot partly consumed
- [ ] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M7 — Customers & sales (read: 4 R9–R13 R17 R20, G2 G4 G5 G6, 6 Sales, 7)
- [ ] Customers CRUD; `NumberGenerator`; `DiscountDistributor`; `CreateSale` action (FIFO lots, direct units, discounts, multi-method payments, credit check, withdrawal check) in one transaction
- [ ] New-sale POS page, sale show with A4 and 80mm thermal print views (`/sales/{sale}/print?format=a4|thermal`), unit conversion (piece/hali/dozen)
- [ ] Tests: G2, G4, G5, G6; walk-in must be fully paid; parallel sales cannot oversell lots
- [ ] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M8 — Ledger, dues, vouchers, cancel, return (read: 4 R14–R16, G3, 6 Ledger & vouchers)
- [ ] `CustomerLedgerService`, due collection auto-allocation, voucher issue/redeem/cancel, `CancelSale`, `RecordReturn` (cash / adjust_due / voucher)
- [ ] Customer show page: invoices, ledger, vouchers, collect due
- [ ] Tests: G3, same voucher used twice in parallel → only one succeeds, cancel restores stock/lots/ledger/voucher, return reduces allocations, ledger balance = SUM
- [ ] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M9 — Reports services (read: 4 R6 R7, 9)
- [ ] `app/Services/Reports/*`: unit, sector, farm, feed/medicine usage, FCR, mortality, dues, sales, stock; report pages with filters
- [ ] Tests: hand-computed fixture where unit profit and shared-cost spread are asserted to the paisa; running units show investment not loss; `reports.profit` hides money for other roles
- [ ] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M10 — Dashboard, charts, export, PDF (read: 9, 10)
- [ ] Dashboard cards + Chart.js charts; Excel export for reports; PDF spike: render a Bangla receipt with conjunct characters (e.g. "ক্ষ", "শ্রমিক"), compare 2 options, report to owner, then implement the chosen one
- [ ] Tests: export totals equal on-screen totals
- [ ] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M11 — Customer accounts & portal API (read: 4 R19, 8)
- [ ] `customer_accounts`, Owner/Manager create/reset from customer page, Sanctum abilities, `EnsurePortalCustomer`, Resources (whitelists), all endpoints in section 8, throttles
- [ ] Tests: 401 without token, admin token rejected, other customer's invoice 404, forbidden-keys test on every endpoint, visibility modes for `/stock`, hidden product absent
- [ ] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M12 — Portal PWA (read: 8, 10)
- [ ] `portal/` Vue 3 + TS + Tailwind: login, home (due + voucher balance), purchases list/detail, vouchers, stock; mobile-first, Bangla/English, loading/empty/error, 401 → login, PWA manifest + installable
- [ ] `npm run build` and lint pass; manual check on a phone-size viewport
- [ ] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M13 — Scheduler, queue, backups (read: 4 R18, 2)
- [ ] Scheduler entries (reminders daily, backup daily), queue config, `spatie/laravel-backup` config (DB + uploads), restore instructions in README
- [ ] Test: scheduled commands registered; backup command runs locally
- [ ] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding

### M14 — Final QA & deploy (read: 2)
- [ ] Full suite green; seed realistic month of data and run the whole flow by hand (buy → feed → produce → sell → collect due → voucher → return → report)
- [ ] Two roles side by side: Worker/Cashier see no cost/profit anywhere (pages, props, exports)
- [ ] README (setup, env, roles, backup/restore), VPS deploy steps (PHP 8.5, MySQL, Nginx, queue worker, cron, SSL), data-entry rehearsal with the real staff
- [ ] **Security gate:** run `security-audit` skill; all CRITICAL/HIGH findings must be fixed before proceeding
