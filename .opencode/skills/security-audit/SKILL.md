---
name: security-audit
description: Perform a strict security and architectural audit on the Agro Farm Laravel + Vue + MySQL codebase before committing or deploying a module.
---

# Agro Farm Security & Architecture Audit Skill

When invoked, inspect all recently created or modified files in `app/`, `routes/`, `database/migrations/`, and `resources/js/` against the checklist below. Report exact file paths, line numbers, risk severity (`CRITICAL`, `HIGH`, `MEDIUM`), and apply fixes immediately.

## 1. Laravel Backend Audit Checklist
- [ ] **Mass Assignment:** Search for `$request->all()` or missing `$fillable` on Eloquent models.
- [ ] **Missing Validation:** Verify every `POST`, `PUT`, `PATCH` controller method uses a dedicated `FormRequest` class.
- [ ] **Missing Authorization / IDOR:** Verify every controller action calls `$this->authorize(...)` or middleware policy, and every Customer Portal query filters by `auth()->id()`.
- [ ] **SQL Injection:** Search for `whereRaw`, `selectRaw`, `orderByRaw`, `havingRaw`, and `DB::statement`. Confirm all user inputs use parameter bindings and sort columns use strict allowlists.
- [ ] **Financial & Stock Race Conditions:** Confirm multi-step ledger entries and stock deductions run inside `DB::transaction()` and use `lockForUpdate()` on `products.stock_qty` updates.
- [ ] **File Upload Safety:** Check that uploaded receipts/images validate real MIME types, enforce max size, generate random UUID names, and store on the `private` disk (never directly executable in `public/`).
- [ ] **Data Exposure:** Confirm controllers return `JsonResource` classes rather than raw models (so `password`, `two_factor_secret`, or internal notes never leak).
- [ ] **Audit Logging:** Confirm financial voiding, role changes, and stock adjustments write entries to `audit_logs`.

## 2. Vue 3 Frontend Audit Checklist
- [ ] **XSS Risks:** Search for `v-html` and verify `DOMPurify.sanitize()` is applied. Check dynamic `:href` bindings for URL sanitization.
- [ ] **Token Storage:** Search for `localStorage` and `sessionStorage` to ensure no auth tokens or sensitive PII are stored client-side.
- [ ] **File Uploads:** Confirm file uploads use `FormData` cleanly without trusting client-side validation alone.

## 3. Database & Configuration Audit Checklist
- [ ] **Money Precision:** Confirm all currency/amount columns in migrations use `decimal(15, 2)` and never `float`/`double`.
- [ ] **Foreign Keys & Indexes:** Confirm foreign keys use `constrained()` and frequent filter columns have indexes.
- [ ] **Tests:** Verify Pest feature tests exist for `403 Forbidden` (wrong role) and IDOR (`Customer A` accessing `Customer B`'s order/receipt).