---
name: portal-api-and-pwa
description: Use when creating or changing the customer portal - `/api/v1` routes, customer authentication, API Resources, or the `portal/` Vue PWA.
---

## API (Laravel)
1. Routes in `routes/api.php` under `v1`; auth via Sanctum token with ability `portal` on `CustomerAccount`; middleware `EnsurePortalCustomer`; throttle per PLAN section 8.
2. Every query is scoped to the authenticated customer; another customer's record returns 404.
3. Responses via `ApiResponse` + a dedicated Resource in `app/Http/Resources/Portal/` that lists allowed fields explicitly. Never `toArray()` a model.
4. Product stock output obeys `products.portal_visibility` (quantity / availability / hidden).
5. Required tests per endpoint: 401 without token, admin-user token rejected, other customer's record 404, and a "forbidden keys" assertion (`cost`, `unit_cost`, `total_cost`, `profit`, `livestock_unit_id`, `supplier`, `created_by`) on the JSON.

## PWA (`portal/`)
1. Vue 3 + TypeScript `<script setup>`, Tailwind, axios in `src/services/*.ts` via `api.ts` (Bearer interceptor, 401 → clear token → `/login`). Base URL only from `VITE_API_BASE_URL`.
2. Mobile-first, thumb-friendly; Bangla default + English via i18n keys; loading, empty, error (with Retry) on every list.
3. PWA via `vite-plugin-pwa` (manifest, icons, standalone display). No offline data caching of private info beyond the app shell.
4. Money arrives as strings: format with `Intl`. Run `npm run build` and `npm run lint`; show output.
