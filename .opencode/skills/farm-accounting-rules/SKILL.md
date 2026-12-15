---
name: farm-accounting-rules
description: Use for ANY code touching money, stock, lots, unit quantity, discounts, payments, customer ledger, vouchers, returns, cancellations, costs, profit, or reports. Read PLAN.md section 4 (R1-R22) and section 5 (golden examples) first.
---

## Procedure
1. Re-read the exact rules involved (R-numbers) and the matching golden example(s). State which ones you are implementing before coding.
2. Put logic in `app/Services/Accounting/*` or an Action. Use `MoneyMath` (bcmath wrapper, half-up rounding at 2 dp) for every calculation. Quantities 3 dp, unit costs 4 dp.
3. Open `DB::transaction()` once at the Action level. Inside: `lockForUpdate()` on item / lots / voucher / customer / number sequence rows BEFORE reading balances.
4. Write append-only rows only. Corrections are reversal rows or `voided_at`. Cached columns allowed only as listed in R2.
5. Write the Pest test FIRST from the golden example with exact expected numbers; add a failure test (everything rolls back) and a concurrency-style test where relevant.
6. Run `php artisan test`; show output.

## Hard rules
- No float, no `round()` on money, no `(float)` casts, no editing posted rows, no negative stock, no balance columns edited by hand.
- A sale/return/cancel must leave these equal: sum of allocations = sum of line net totals; sum of lines = sale total; ledger balance = SUM(debit−credit); lot remaining = in − allocations.
- If a rule is unclear or two rules seem to conflict, stop and ask the owner. Never invent accounting behavior.
