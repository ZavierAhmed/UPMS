# Bill GST 18% refinement

For newly created Bills, checking Including GST adds a `GST (18%)` column containing the entered unit rate multiplied by 1.18. The resulting unit rate is rounded half-up to two decimal places before multiplication by quantity. Line amounts and the Bill total use this saved inclusive rate. The original rate remains visible and retained.

For example, 12.25 becomes 14.46; quantity 3 gives 43.38. A previous balance of 100.01 produces a total of 143.39. Previous balances and other additional monetary entries are added as entered, without another GST increase. Unchecked Bills use their original entered rates and omit the GST column. Zero rates remain valid.

New Bill snapshots use version 2 and store each calculated `gstRate`, line amount and total. The server computes these values using arbitrary-precision integer cents and rejects client-supplied calculated fields. No archive rewrite or schema migration is needed. Historical version 1 Bills retain their original rates, amounts, totals and column layout, including those saved with the earlier text-only GST setting. Reprints use saved values rather than recalculating them.

Quotation snapshots remain version 1, with GST as wording only. Their PDF wording, prices, columns and layout are unchanged. Inventory, party balances, money movements and operational posting logic are outside this change.

## Validation

- 353 frontend regression tests passed; the final table-width adjustment also passed all 11 focused PDF/form tests, ESLint and the management build.
- 158 PHP unit tests passed (1,742 assertions), including rounding, zero, overflow and input tampering checks.
- 54 PHP feature/security tests passed (552 assertions) using the explicit isolated test database binding.
- The dedicated isolated integration created six synthetic samples, verified idempotent saves and CSRF rejection, and rejected a supplied calculated rate. All 15 pre-existing document snapshots and eight protected inventory/financial/master table hashes were unchanged. Reconciliation matched.
- Downloaded checked, unchecked, full-column and long Bills, both quotation variants, and an older Bill were rendered. Text/amount checks passed. Visual inspection confirmed readable headings, correct table widths, no content/signature/footer overlap, and retained 1-page short and 5-page long Bill pagination.

Review artifacts are outside Git in `C:\Users\zasah\Documents\ChatGPT\UPMS\UPMS-UAT6-bill-gst`. Signature-bearing samples and private staging backups are not included in the release or committed to Git. Deployment uses the existing staging-only package/refresh/verification process with a current authenticated encrypted backup, unchanged guard plan, and no database writes during refresh.

Keep a version-2-capable renderer when reprinting newly created GST Bills. Rolling back the presentation must preserve their immutable snapshots and stored amounts. No production change or authorization renewal is part of this refinement.
