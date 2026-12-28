# UAT-6 staging acceptance record

This records the initial UAT-6 acceptance baseline. The subsequent staging Bill/Quotation PDF correction and current release are documented in [BILL-QUOTATION-DESIGN.md](BILL-QUOTATION-DESIGN.md).

UAT-6 is deployed to [the staging workspace](https://app.unique-plastic.com/management) for owner acceptance. Production readiness is **not** declared. The branch is `feature/upms-uat6-client-feedback`; it includes the accepted identity repair commit `a7d19f6` and the feature implementation recorded in this branch's history.

## Staging identity and original login failure

The original HTTP 503 `PRODUCTION_IDENTITY_REJECTED` was reproduced using the deployed validator: schema, account, server ID, hostname and socket matched; the exact MariaDB version did not. The profile expected `10.11.19-MariaDB-cll-lve`, while hosting reported `10.11.20-MariaDB-cll-lve`. Staging approval had also expired on 24 December 2026 at 00:27:37 PKT. The Laravel log directory was empty and the PHP error log had no matching rejection; the exact condition was established by invoking the unchanged deployed validator.

The separately approved recovery used the existing owner-approval SHA-256 hash-pin procedure. This is not a digital-signature protocol, and the account-history HMAC key was not reused for authorization. The narrowly scoped .19-to-.20 transition retains the original receipt, historical target and evidence hashes, and still checks the exact active staging identity and expiry. No generic version acceptance was introduced.

Authorization expires **24 January 2027, 14:51:30 PKT / 09:51:30 UTC**. UAT-6 did not extend it again. The active private profile remains `upms-private/uat5b/stage5/runtime-identity20.json` on the existing host. Runtime remains `upms_r5@localhost`, database `upms_stage_5`. No production identity was used.

## Requirement checklist

| Brief | Implemented behavior and evidence |
|---|---|
| 1–2: architecture and branch | Existing React/PHP/MariaDB architecture, isolated worktree and requested branch; UAT-5B source and unrelated original worktree edits preserved. |
| 3: challans | Last posted number is a read, with no reservation. Custom numbers retained. Two complete labeled copies fit on one A4 sheet when short, separated by a cut line; zero discount and blank remarks suppressed. Date, side-by-side signature space, current branding. |
| 4: scrapping | Inventory-only draft/review/post flow, multiple items, available-stock checks, effective date, reason, remarks, searchable history with actor and UTC creation timestamp. Draft edits retain version and all lines. Historical negative stock is rejected atomically. Posted entries remain immutable and corrections use the existing restricted inventory workflow. |
| 5: ledgers | Item quantities/rates/gross amounts and allocated exact debit/credit/running balances for challans, purchases and returns. Integer proportional discount allocation preserves journal totals. Payments remain single entries. GST, NON_GST and historical UNCLASSIFIED are filtered separately. Screen/PDF/Excel use the item format. |
| 6: outstanding | Backend-calculated signed balance and receivable/payable/advance labels; party/class changes invalidate the old display and stale responses cannot overwrite the current party. Existing posting checks remain authoritative. |
| 7: vendor cheques | Issued and forwarded pending instruments, eligible whole-cheque selection, unique claims, clearance evidence/approval, immutable lifecycle events, linked settlements/reversals, idempotency and duplicate prevention. Confirmed-clearance accounting follows the owner's explicit answer. |
| 8: common PDFs | Current logo, light centered watermark, centralized contact information and website; graphite/orange/warm-white branding. Business-document status/navigation clutter removed where specified. Transaction dates are dates; filtered reports retain periods. |
| 9: expenses | Date then Description, conditional employee column, no payee/employee for ordinary expense groups, no reference column or repeated filter headings; exact category/overall totals. Individual expense details are aligned and simplified. |
| 10: purchase/payments | Individual Date, clean purchase/payment/account information, no artificial period, posted badge or money-movement navigation in payment PDFs. |
| 11: Bill | Manual recipient/address/descriptions/prices, selected item snapshot, quantity/rate/amount, optional separately described amounts including previous balance, exact total and remarks. No stock, journal, money or item-master effects. |
| 12: Quotation | Manual recipient/address/introduction, selected item snapshot, editable description/rate, rate-only PDF, notes/terms, no accounting/stock effects and no conversion. |
| 13: GST wording | Stored boolean changes only Including GST / Excluding GST. No tax calculation, rate adjustment or journal entry. Tested equal rates and totals. |
| 14: signature | Original pixels normalized with owner approval, preserving strokes/aspect ratio. Private, hash-pinned PNG; authenticated no-store delivery; only Bill/Quotation layouts use it. No signature is committed or statically published. |
| 15: history | Separate searchable/date-filtered immutable Bill/Quotation snapshots, UUID/reference, creator/time, snapshot hash and idempotent command receipt. Master edits do not change prior documents or reprints. |
| 16: money summary | Account/all-account date filters, opening/incoming/outgoing/closing, PDF/Excel. Transfers and transfer reversals appear per account but are excluded from combined external flows. Unknown openings stay unknown. |
| 17: backdating | Normal module roles can use permitted previous effective dates; creation timestamp/actor and original audit order remain separate. Every subsequent stock/money balance is checked. No historical rewrite or new correction privilege. Existing opening/approval restrictions remain. |
| 18–19: UI/security | Existing visual language and responsive controls; backend role/capability enforcement, transaction/idempotency protocol, scoped installer/definer/runtime accounts and all original guards retained. |
| 20: verification | Passing standard frontend, PHP unit/feature and Node suites; focused database acceptance, migration/down/reapply, backup/restore, rollback pause, HTTPS and visual review. Details below. |
| 21: staging | Verified encrypted pre-upgrade backup restored locally; additive scoped migration; private candidate readiness before routing; no hosted synthetic financial commands; website and original financial/guard comparisons passed. |
| 22: delivery | This record, manual checklist, rollback, file inventory, local sample PDFs/screenshots and evidence; completed branch pushed after verification. |

## Cheque accounting retained

Before clearance, new issued and forwarded cheques do not alter outstanding balances. A forwarded clearance settles the client's receivable and vendor's payable together, with no bank/cash movement. A company-issued clearance settles the vendor payable and records the actual bank movement. A return before clearance changes custody only; a return after clearance appends reversals of both linked forwarded settlements, or the issued vendor settlement and original bank movement. The original entries remain. A cleared cheque can be returned even if its vendor was subsequently deactivated, without reactivating that vendor. Only eligible received, uncleared and unassigned whole instruments can be forwarded.

## Database and deployment

Migration `uat6-v1` adds `uat6_migrations`, `uat6_documents`, `uat6_vendor_cheques`, and `uat6_vendor_cheque_events`. It adds 15 guards and scoped permission definitions/grants. All 47 original table definitions and 133 original guards remain; the final installation contains **51 tables and 148 guards**. Original permissions/grants are retained. No financial history or migration receipt is rewritten.

Plan SHA-256: `1c9dd4614b28971997f79243cdd2b991afcfa076e7578b58a388b0a483b7f907`.

Final package SHA-256: `3d4ca9b8d42cfa1e602422716a65f8fed5060f42e4bfc577b7d868d867119561`.

Final release overlay SHA-256: `b4c1733f0ac68f193b19b5a6035a501ba6e2f47611a048596b59fe9139e9f186`.

Active private release: `/home/tsn6az96j3v7/upms-releases/uat6/overlay-3d4ca9b8d42cfa1e`. The original release, identity overlay, profile and authorization evidence are preserved. The UAT-6 overlay independently pins all supplied bytes and the unchanged historical release/identity chain. A final presentation-only refresh used the same schema plan, appended a new private release/evidence file and performed zero database writes.

The package contains application PHP, configuration/routes, the dedicated UAT-6 backup operation, readiness verifier and compiled management assets. It contains no credentials, vendor dependencies, database dumps, signature image, original client screenshots or public-site build. The historical verified vendor tree is cloned privately. Public changes are confined to the staging dashboard's assets/index/backend routing. The main public website file hashes match the pre-upgrade snapshot; production was never targeted.

## Automated and hosted evidence

| Verification | Result |
|---|---|
| Frontend Vitest | 342 passed, 53 files |
| Frontend lint and management build | Passed; bundle-size advisory only |
| PHP unit | 154 tests, 1,718 assertions passed |
| PHP feature/security | 54 tests, 552 assertions passed |
| Legacy Node | 318 passed using official checksum-verified portable Node 22.23.4 |
| Core isolated UAT-6 | 15 checks passed |
| Vendor cheque lifecycle | 10 checks passed, including duplicate/replay, returns and inactive vendor |
| Role/backdate | 4 checks passed |
| Money summary | 4 checks passed |
| Migration | Additive install, empty down, exact baseline restored, reapply/15 guards passed |
| Recovery | Authenticated encryption, changed ciphertext/events and missing signature rejected; isolated exact 51-table/148-guard restore passed |
| Write pause | New UAT-6 commands rejected, history readable, CSRF retained, financial/archive hashes unchanged |
| Hosted HTTPS | CSRF 200; invalid CSRF/origin 403; secure HttpOnly SameSite=Strict cookies; login/session rotation/current 200; dashboard and new reads 200; anonymous data/signature 401; exact authenticated signature bytes 200; logout 204 then current 401 |
| Hosted preservation | All original financial rows and original guard definitions match; signed account history and exact identity ready; no hosted synthetic UAT-6 archives/vendor instruments/events |
| Hosted recovery | Actual pre-upgrade 47-table/133-guard and post-upgrade 51-table/148-guard encrypted snapshots restored into fresh local schemas with identical rows; private configuration archives authenticated |

The original Node-to-PHP contracts now explicitly assert the intentionally added actor/last-number/item-detail fields while still comparing every original financial amount, reference, status and record. An initial feature run lacked its required isolated fixture; it was provisioned separately, including the six reversible corruption cases, and the complete suite passed. Node 26 correctly failed the existing production-runtime guard; the tests passed with the required portable Node 22 without weakening the guard. Initial failed evidence is retained privately, not substituted for passing evidence.

HTTPS smoke permits non-GET requests only to session routes, so it cannot submit a financial command. Normal login/session/audit metadata changes are expected. Before/after financial comparisons exclude those authentication tables and separately allow only the migration's appended permission metadata. Financial/inventory rows, original migration receipt, and signed account history remain identical.

## PDFs and local acceptance pack

The private local pack is at `C:\Users\zasah\Documents\ChatGPT\UPMS\UPMS-UAT6-acceptance`. It contains sample PDFs, rendered pages, Excel files, supplied before-reference screenshots and evidence. These local materials include the owner's supplied signature and reference financial screenshots, so they are intentionally excluded from Git and static hosting.

Thirty representative exports cover the new Bill/Quotation/Challan layouts, short/overflow challans, client/vendor ledgers, expense groups and individual expenses, non-stock purchasing, payment reports/documents, stock/openings/scrap/movements, outstanding, money summary/statement, company register, weekly client statement, incoming cheque register/acknowledgment and employee Hafta. Continuation pages were rendered and reviewed for repeated headings, complete rows and page numbers. Samples are synthetic; supplied original screenshots are visual references, not a same-transaction financial comparison. Financial equality is established independently by database snapshots.

Short challans have two complete copies and a cut line on one A4 page. If the copy cannot fit at the readable minimum size, each complete copy starts separately and may span pages with repeated table headers. The 18-item overflow fixture produces two A4 pages, one full copy per page. Long registers/ledgers also paginate; they are not shrunk to illegible text. Bill/Quotation signatures are printed only in those two document types.

## Operations and rollback

Use `scripts/uat6-host-finish.mjs --action=verify` for scoped readiness/preservation checks with the retained package receipt. The dedicated extension-aware `upms.php/operations/backup-uat6.php` is CLI-only and requires the existing scoped backup/definer profiles and public encryption recipient on stdin. Old backup formats remain unchanged and fail closed on the extended schema; use the UAT-6 format for 51-table backups. Secrets and backup recipient material remain private; the off-host private key copy is Windows DPAPI CurrentUser-protected.

For an application rollback after migration, run the reviewed `--action=rollback-ui` procedure with the retained final package state. It pauses new UAT-6 writes, restores the original management index, and retains the compatible UAT-6 backend, all 148 guards and all saved history. This write-pause behavior was tested on an isolated fixture. Do not point the old 47-table-only backend at the 51-table database, disable UAT-6's schema checks, remove guards or rewrite receipts.

The down migration is intentionally allowed only for an unused/empty extension. Its install/down/reapply sequence was rehearsed on a separate isolated database. The hosted installer has no DROP grant; it was not broadened. Do not run a destructive down migration on hosting or delete posted history. A database restoration requires a separate fresh isolated target and verified encrypted backup; it is not an in-place history rewrite. Both pre-upgrade and post-upgrade backup/release material are retained.

## Limits and owner acceptance

- Staging authorization is finite and still ends at the expiry above. A future MariaDB identity change requires another exact approved transition.
- Existing unclassified journals stay UNCLASSIFIED; missing GST or opening history is not inferred. Unknown balances are displayed as unknown.
- Forwarding uses the whole eligible cheque. Partial allocations and quotation/bill/challan conversion are outside this milestone. Duplicate source claims remain reserved to preserve lifecycle history.
- Existing incoming-cheque custody pages and the vendor-cheque lifecycle are separate views; use Vendor Cheques for forwarded settlement/return history.
- Large reports use multiple pages. A printer's physical margins and the owner's preferred signature size still require manual acceptance.
- Owner manual UAT remains pending. See `MANUAL-UAT.md`; no production deployment or production-readiness approval has been made.

## Modified modules

Backend changes cover document/stock posting, exact item-ledger presentation/classification, historical stock/money validation, authoritative balance/summary reads, role-scoped commands, immutable standalone documents, vendor cheque lifecycle/receipts/reconciliation, additive schema/guard verification, exact release overlays and extension-aware backup/restore. Existing profile/identity-transition behavior remains strict.

Frontend changes cover common print/PDF layout, expense/payment/purchase documents, challan copies, item-ledger exports, authoritative outstanding balances, module navigation, stock scrapping, standalone document history, vendor cheques, money summary, and individual cheque/refund/return dates. `reportCompany.js` reuses centralized contact data without modifying public-site content. Regression fixtures, operational scripts and tests accompany the changes. `FILES.txt` lists exact changed paths.
