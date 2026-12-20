# Master Prompt: সব admin module Blade → Inertia (resume-safe)

ব্যবহার: `git switch -c refactor/admin-inertia` → OpenCode **Build mode** → নিচের prompt পেস্ট করুন।
থেমে গেলে বা context ভরে গেলে **একই prompt আবার পেস্ট করুন**; মডেল `docs/INERTIA-PROGRESS.md` পড়ে যেখানে থেমেছিল সেখান থেকে চালাবে।
অগ্রগতি দেখুন: `cat docs/INERTIA-PROGRESS.md` ও `git log --oneline`.

```
Read @AGENTS.md and @PLAN.md. Use skill security-audit as a checklist.

GOAL
Convert the ENTIRE admin panel from Blade pages to Laravel + Inertia + Vue 3 (TypeScript, <script setup>) inside backend/, so navigating between admin pages never reloads the browser. The customer portal in frontend/ is out of scope. AGENTS.md rules S1-S14 and S10b apply and must never be weakened (no disabling CSRF/middleware/policies, no weakening tests, no raw models in props).

PERMISSIONS FOR THIS TASK (these override the usual "ask first" rules, only for what is listed)
- Install exactly: `composer require inertiajs/inertia-laravel`; in backend/: `npm install @inertiajs/vue3 vue @vitejs/plugin-vue` (plus typescript vue-tsc only if missing). No other packages.
- Run: php artisan test, ./vendor/bin/pint --test, ./vendor/bin/phpstan analyse, composer audit, and in backend/: npm run build, npm run lint, npm run type-check, npm audit --omit=dev.
- Git: after each completed batch run `git add -A && git commit -m "refactor(admin-inertia): <batch>"` on the CURRENT branch. Never push, switch branch, reset, rebase, force, or delete branches.
- Delete files only in the final Cleanup batch, and only admin Blade views listed as unused.

STATE FILE (single source of truth): docs/INERTIA-PROGRESS.md
- If missing, create it with the inventory and the batch checklist below. At the start of EVERY run, read it and continue from the first unfinished batch. Never redo finished batches.
- After each batch update: status, files changed, test/gate results, commit hash, open questions.

STEP 0 - INVENTORY (only if the state file has no inventory; no code in this step)
List every admin Blade view with: route, controller@method, layout/partials used, inline JS/Alpine/jQuery, forms, uploads, pagination, downloads/prints/exports. Reconcile with the batch list: add existing pages missing from it, mark batches without Blade pages as N/A. Then continue straight to Batch 0.

BATCHES (strict order, one at a time, continue automatically to the next one)
0 Foundation | 1 Farm Units | 2 Ponds (CRUD) | 3 Pond Logs (stocking, feed, water quality, mortality, harvest) | 4 Cattle registry | 5 Cattle Logs (feed, vaccination, milk, weight, sales batch) | 6 Goats (registry + logs) | 7 Products | 8 Stock Movements | 9 Ledger | 10 Orders | 11 Payment Receipts | 12 Reports | 13 Users & Roles | 14 Audit Logs | 15 Dashboard | 16 Settings | 17 Cleanup & final audit

BATCH 0 - FOUNDATION
- Install/configure Inertia: HandleInertiaRequests registered in the web group (bootstrap/app.php), root view resources/views/app.blade.php (@vite resources/js/app.ts, @inertiaHead, @inertia; no inline scripts; compatible with our security headers/CSP), Vite Vue plugin, resources/js/app.ts with createInertiaApp (pages via import.meta.glob, progress bar), version() tied to the Vite manifest.
- share() exposes ONLY: auth.user {id,name,role}, permission names, flash (success/error), locale, app name.
- One persistent AdminLayout.vue (sidebar with <Link>, header, flash banner, slot) used by all pages via defineOptions({ layout }). Sidebar items by permission names (UI only).
- Convert admin login and 2FA challenge/enrollment pages with useForm. Keep throttling, session regeneration, staff-only check, generic error messages exactly as before.
- Shared components (reuse existing project components/tokens if present): FormField, TextInput, Select, Checkbox, DataTable, Pagination (<Link> + preserveState), ConfirmDialog, FlashBanner.
- Tests: login renders component 'Auth/Login'; guest redirected from /admin; wrong role gets 403. Run composer audit and npm audit too.

PER-MODULE RECIPE (batches 1-16; do NOT change business logic)
For every page of the module:
- Controller: keep FormRequest validation, $this->authorize(), unit scoping (visibleTo), Actions/Services, audit logging and middleware unchanged. Replace view(...) with Inertia::render('{Module}/{Page}', [...]). Props are Resources or explicit whitelisted arrays, never raw models, never cost/internal notes/created_by/secrets for roles that must not see them. Mutations: redirect()->route(...)->with('success'|'error', ...).
- Vue page in resources/js/Pages/{Module}/: <script setup lang="ts"> with typed props; useForm for create/edit (show form.errors.{field} under each field, disable submit while processing); <Link> for ALL internal navigation; search/filter/sort with router.get(url, params, { preserveState: true, replace: true }) and a 300ms debounce (sort columns stay allowlisted by server validation); paginate()->withQueryString(); ConfirmDialog for delete/void; loading and empty states; `can` flags only as UI hints.
- Downloads, exports, PDFs, receipt files, print views: plain <a href>, never <Link>. File uploads via useForm (multipart; PUT/PATCH with files via POST + _method); keep all server-side MIME/size/UUID/private-disk rules.
- Do not leave a route serving a Blade admin view; keep the old Blade files until Cleanup and list them as unused in the state file.
- Tests: convert existing feature tests to assertInertia (component name + props). Add per module: expected props present; forbidden keys missing (cost, internal_notes, created_by, paths, secrets); 403 wrong role; 404 cross-unit/IDOR where it applies; 422 errors in the errors prop; 401 for guests.

MODULE-SPECIFIC RULES (keep these server-side rules exactly as they are)
- Farm Units/Ponds/Cattle/Goats and their logs: staff see only assigned units; other unit = 404; date filters validated.
- Products: image upload re-encoded + random UUID name; publish-to-portal toggle; cost never in props for non-privileged roles.
- Stock Movements: lockForUpdate/transactions untouched; Adjustment needs reason + step-up re-auth; no negative stock.
- Ledger: posted entries are never edited or deleted; Void = reversal entry with reason + step-up; attachments are private downloads via <a>.
- Orders: status changes only through the existing service/state machine; per-role buttons are UI hints only.
- Payment Receipts: private files through the authorized controller, never expose storage paths; verification only for accountant/super_admin.
- Reports: export via <a>; farm_manager unit reports only; cache keys include role/unit scope; money cards only for permitted roles.
- Users & Roles: never expose password/2FA secrets/recovery codes; keep the last-super_admin guard, step-up for role/user/2FA changes, audit log entries.
- Audit Logs: read-only, super_admin only, values stay redacted.
- Dashboard: role-specific props only. Settings: super_admin only.

BATCH LOOP (for each batch)
1. Write the file list into the state file. 2. Implement. 3. Tests. 4. Gates: php artisan test, pint --test, phpstan analyse, and in backend/: npm run build, npm run lint, npm run type-check. 5. Quick self-check against AGENTS.md: authorize present, props whitelisted, CSRF untouched, downloads are <a>, no localStorage/v-html. 6. If a gate fails, fix it (max 2 attempts per gate). 7. Commit. 8. Update the state file. 9. Next batch.

STOP CONDITIONS (stop, write the reason under OPEN QUESTIONS in the state file, end your reply with a short summary, and wait for me)
- The same gate still fails after 2 attempts (do not weaken tests or checks).
- Ambiguity about money, stock, permissions, auth or 2FA behavior; any change that would weaken an S-rule; a package outside the allowed list is needed.
- Your context is nearly full: finish at a clean commit, update the state file, and tell me to re-run this same prompt.

BATCH 17 - CLEANUP & FINAL AUDIT
Delete the unused admin Blade views/partials/routes/controller methods (keep only resources/views/app.blade.php and error/mail views; show the list; grep that no controller returns view( for admin). Add guard tests: every /admin route has auth + 2FA + role middleware; shared props contain only allowed keys; no Ziggy/route dump. Check CSRF middleware active on admin writes, cookie flags in production config, CSP works with Vite production assets. Run skill security-audit in REPORT mode (file:line + severity) and do not fix findings without me. Run the full gate plus composer audit and npm audit.

FINAL REPORT
Table of batches (status, tests added, commit), unresolved questions, security-audit findings, and a manual-check list for me (no full-page reload via Network X-Inertia, Back/Forward, filters in URL, uploads/downloads, two roles' props JSON).
```
