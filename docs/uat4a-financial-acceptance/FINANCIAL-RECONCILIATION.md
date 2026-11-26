# Independent financial reconciliation

**Passed for exercised datasets.** Original baseline 847b038835ebab3451622deb0e2673340a37e624 read code runs in separate processes against the same immutable posted data; the baseline workspace is untouched. A separately restored database verifies recovery equivalence. Only newly added displayParticulars (PHP) and description/display_number (classified Node) are excluded from original response equality. No financial field or ID is excluded. SHA-256 hashes prove baseline/current reads leave business tables unchanged.

`evidence/reconciliation-recovery.json` records all **56** PHP comparison groups, including every running balance, total debit/credit, closing/count, full baseline ledger response and 11 restored financial table hashes. `evidence/classified-comparisons.json` records **13** classified groups: full original/current responses, independent SQL journal sums/counts, effective receipts less reversals, allocations less reversals, credit notes/net position, NON_GST zero GST, and unchanged hashes of all 80 business/financial tables in both schemas. Monetary arithmetic uses integer cents/BigInt or exact database DECIMAL; no float tolerance.

| Measure | Verification |
|---|---|
| Transaction count, debit, credit, opening, closing, every running balance | Original/current PHP response equality plus independent journal arithmetic |
| GST / NON_GST balances, tax | Original/current classified equality and independent SQL by classification |
| Challan totals / discount | Posted A=37500, B=109500; C subtotal2190 minus100 =2090; immutable document snapshots/hashes |
| Receipts / allocations | PHP37500 receipt total and10000 refund; retained classified partial/full allocations and reversals through48-test suite |
| Returns / corrections | PHP1500 return and10000 financial refund; unchanged original descriptions; classified credit/correction suite |
| Vendor | Signed balance -2200.00, payable2200.00 |
| Stock | 9309 / 8980 / 990 / 980; long item75; total20334 |
| Cash / bank | Cash1025800.00; bank1000000.00; journal reconciliation matched |
| Hafta | Earned2000.00 minus paid1200.00 =800.00; original coverage semantics retained |
| Main customer | 10 financial rows; debits159315.00, credits39000.00, closing120315.00 |
| Long customer | 26 rows, closing125.00; 25 real posted challans |

Existing 12 financial runners all exit0; detailed individual oracle and negative/recovery results are under evidence/financial. Comparison groups combine related measures; 69 is not a claim of 69 independent monetary scalars. Missing-snapshot legacy data is not among these exercised records.
