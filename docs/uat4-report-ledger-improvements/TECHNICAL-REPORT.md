# UAT-4 implementation report

Status: **Partially Complete — do not deploy as an accepted milestone.**

Branch: `feature/upms-uat4-report-ledger-improvements`.
Starting commit: `847b038835ebab3451622deb0e2673340a37e624`.
Origin was fetched before editing; the local and remote P4.3 business-readiness heads matched. The cumulative history after UAT-3A includes P4/P4.1/P4.2 release, hosting, initialization, backup, recovery and P4.3 business-readiness changes. Those later changes were retained instead of branching from an older UAT head. Existing modified UAT evidence, the administrator-handoff script and all pre-existing untracked sources/artifacts were preserved and excluded from this milestone commit. No main/master merge or production deployment was performed.

## Audit and original cause

The production management entry is the React SimpleV1 application with the PHP backend. A retained Node application also contains separately classified GST/NON_GST ledgers. Existing printable surfaces call `window.print()`. `PrintLayout.jsx`, `print-layout.css` and report-specific styles provide company identity, print visibility, layout and table rules. Browser print settings supply the unwanted date, page title, route and page numbers outside application control. CSS cannot reliably turn those browser decorations off. Previously generated acceptance PDFs used development Chrome automation; that was not an end-user PDF facility. No shared runtime PDF generator existed in either application dependency manifest.

Inventory: delivery challans, challan returns, stock/production/purchase/opening/correction documents, client receipts, vendor payments, refunds, party ledgers, current stock, stock movements, sales, purchases/production registers, returns, client/vendor payment registers, Client Weekly Statement, Employee Hafta statements/payments, grouped expense reports, money statements, company transactions, cheque registers and cheque acknowledgments. Generic document rendering covers financial/opening adjustments. The retained classified customer-ledger view was also reviewed.

Excel already uses `simpleV1Export.js`: a minimal XLSX ZIP writer with numeric money cells, inert text identifiers and frozen headings. It is reused, with column wrapping and numeric ISO-formatted date cells added. No external workbook service is required.

## PDF solution

All existing management print actions now call `reportPdf.js`; a posted-refund PDF action and classified-ledger PDF/Excel actions were added. The primary workflow downloads a real PDF, which can be opened and printed in a PDF reader. It does not invoke browser HTML printing.

The exporter clones only the report main content into an isolated offscreen document, activates the existing print styles and traverses visible report blocks. It excludes application navigation, controls and print-hidden content, rasterizes the approved SVG logo and draws searchable PDF text and AutoTable tables. Headings, contact information, remarks, signatures and financial summaries are retained. Table headings repeat, descriptions wrap, rows split when necessary and application page numbers are drawn separately. Challans use A4 portrait; other reports retain landscape layout, with the weekly statement's selected A3 option respected. Empty browser margins/decorations never enter the document-generation path.

Dependencies: MIT-licensed `jspdf` 4.2.1 and `jspdf-autotable` 5.0.9, bundled into static browser assets. No PHP extension, Node production process, paid service, root access or hosted headless browser is added. API usage follows the [AutoTable maintained documentation](https://github.com/simonbengtsson/jsPDF-AutoTable) and [jsPDF documentation](https://artskydj.github.io/jsPDF/docs/jsPDF.html).

Testing warnings remain visible in the application. Only report rendering/print CSS hides banner classes. Environment detection, configuration, permissions, database guards and production restrictions were not changed. Native Ctrl+P remains governed by browser settings; use the application Print/PDF action for clean output.

## Historical descriptions

PHP customer ledgers make one additional batch SELECT for the customer's posted challan line snapshots, ordered by document and original line number. `LedgerDescriptions` builds `Item name (display number)` from `v1_lines.snapshot.description` and the existing `ChallanNumbers::display()` helper. It never joins mutable item names. Numeric custom number `01` remains `01`. Repeated item names remain repeated, and multiple lines are joined with newlines within the original journal row.

If any historical line lacks a name, the entire original recorded journal description is retained and the display number appended. Empty, malformed or partial snapshots never cause the transaction to disappear or invite a current-master substitution. No historical record is rewritten.

The screen, shared PDF traversal and Excel export use the same `displayParticulars`. The Client Weekly Statement reuses the formatter and display-number helper, retaining its existing item-detail and discount/return arithmetic rather than changing its accounting structure.

The retained Node GST/NON_GST projection batches `sales_lines` for only the selected page and matches each line's immutable document version. Both classifications use the same formatter. The view and its new exports consume the projected description and display number. Existing bounded-history semantics are explicitly preserved: loading/filtering a page does not manufacture a complete running-balance statement.

Example: `Delivery Challan DC-2026-0056` becomes two lines, `1 LTR MG (01)` and `700 ML SHELL (01)`, with one debit of 109,500.00 and one balance of 109,500.00. The following receipt remains a separate unchanged transaction.

## Safety and verification

No schema, migration, posting, allocation, stock, balance, approval, audit, idempotency or protection-guard changes. Product code changes are restricted to reporting/projection and presentation. The read-only ledger fixture checks original IDs, order, counts, debit/credit, running balances, opening/closing balances, filtering and query batching.

- PHP unit suite: 121 tests, 1,483 assertions passed using the bundled PHP 8.3 runtime.
- React suite: 328 tests passed in 49 files.
- Node backend suite: 306 tests passed using Node 22.23.4.
- Production builds and ESLint passed; see evidence logs.
- Real Chrome synthetic report checks, generated PDFs, workbook checks and rendered-page review are recorded in the verification matrix.
- Dependency audit found three moderate development-tool advisories in the existing ESLint/minimatch chain; no PDF-package advisory was reported. Unrelated dependency upgrades were not applied.

## Outstanding acceptance gates

The existing guarded MariaDB test engine was not listening on port 3330. The initial full PHP run under system PHP 8.4 failed on absent sodium and database/profile prerequisites (174 tests, 45 errors, 12 failures); this is not a passing financial comparison. The correct bundled runtime passes all unit tests. Database-dependent feature, reconciliation, guard and recovery suites still require a verified isolated database workspace. No production connection was substituted.

The browser workspace uses read-only synthetic API fixtures and real application components. It verifies presentation and document generation, not actual posting, allocation, inventory or account reconciliation. GST/NON_GST UI unit cases and the historical formatter pass, but posted classified-ledger browser/export and pagination integration need database-backed acceptance. Fully/partially/unpaid, GST, discount, return, refund, allocation, money-account and employee balances must still be reconciled against real isolated posted fixtures before completion.

Before screenshots are explicitly named `before-reconstruction`: they reproduce the recorded generic description/absent total with synthetic data. They are not historical production captures. Current screen and print-layout screenshots and real PDFs are included.

PDF text uses built-in Helvetica for the current Latin report data. Non-Latin item/customer names require an embedded Unicode font and additional acceptance. Test multipage table layout and selected A3 on the owner's printer before release. Native PDF-reader printing and Excel desktop visual inspection remain owner acceptance steps.

The implementation is reviewable but the milestone must remain Partially Complete until every outstanding gate above passes. Final commit and remote verification are supplied in the chat handoff; run `git log -1` on the milestone branch to identify the artifact commit.

## UAT-4A follow-up

The initial UAT-4 Partially Complete result above is preserved. Database-backed follow-up, fixes and remaining legacy-fixture limitation are recorded in [UAT-4A technical report](../uat4a-financial-acceptance/TECHNICAL-REPORT.md). UAT-4A remains Partially Complete; no deployment is authorized.
