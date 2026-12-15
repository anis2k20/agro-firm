---
name: vue-design-system
description: Use when creating or changing ANY UI in the admin app or portal - pages, forms, inputs, selects, checkboxes, radios, date pickers, dialogs, tables, toasts, charts, or design tokens.
---

## Source of truth
Tokens in the app CSS, spec in PLAN.md section 10, components in `resources/js/components/ui` (shadcn-vue) and `components/app`. Portal mirrors the same tokens in `portal/src`.

## Rules for pages
1. No raw `<input>`, `<select>`, `<textarea>`, `<button>`, checkbox/radio markup: use shadcn-vue components and `MoneyInput`, `QuantityInput`, `UnitSelect`, `DateField`.
2. Every field has a label, hint (optional) and an error line from `form.errors` (admin) or the 422 `errors` object (portal).
3. Colors, radius, shadow, font only via tokens; no hex, no `[arbitrary]` values, no inline styles.
4. States: loading → skeleton/spinner, empty → EmptyState, error → alert with Retry, feedback → toast. One primary button per area; destructive actions use `ConfirmDialog` and the danger variant.
5. All text through i18n keys (bn + en). Numbers/dates formatted with `useFormat` (`Intl`, `dd/MM/yyyy`, ৳).
6. Mobile-first: daily-entry forms fit one screen, big touch targets, date defaults to today.

## Creating a component
Check inventory first and extend instead of duplicating; `<script setup lang="ts">`, typed props, `v-model` via `defineModel()`, keyboard support, visible focus, `aria-invalid`/`aria-describedby` for errors. Never install a UI/icon/chart library without the owner's approval. Run build, lint and type-check; show output.
