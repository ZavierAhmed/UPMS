# Bill and Quotation final design refinements

Continues from `301e417` on `feature/upms-uat6-client-feedback`. Deployed to staging only at https://app.unique-plastic.com/management for owner approval.

## Design

The dedicated business-document renderer now uses a charcoal/orange hierarchy, a warm-white recipient card with a clearly emphasized name, lighter table borders and alternating rows, and restrained orange rules. The Bill has a separate prominent total panel rather than a spreadsheet-style total row. Previous balances retain their original descriptions and amounts.

The light watermark, portrait A4, original signature proportions, final-page bottom signature and centered contact footer are retained. Continuation pages use more of the page for items; a transparent closing-space reservation on the final table page keeps the total, NOTE, closing text and signature apart without reserving signature space on every page. Headers repeat and item rows remain complete. Extremely long notes can continue onto further pages.

## Optional columns and GST

Size and Minimum Quantity are optional document-only fields on both Bills and Quotations. They do not affect quantity, unit price, amount, total, inventory or accounting. New values are stored only in new document snapshots; old snapshots are unchanged.

Each optional column is independently shown only when at least one item has a value. Null, missing values and whitespace-only text are empty; numeric zero and the string `0` are valid. Visible column widths are recalculated to fill the full table width. The same column definitions drive the saved-document screen and the PDF. Required description/quantity/pricing columns remain visible, including zero prices and amounts.

The standalone Including GST / Excluding GST labels are no longer rendered in either PDF. Both types print only the bold NOTE sentence using INCLUSIVE or EXCLUSIVE as appropriate. Original saved GST flags/labels and all entered prices/totals remain intact. Form controls and stored metadata still explain the selected setting; it remains text only.

Recipient-based PDF filenames are preserved, with the existing filename sanitization. Browser duplicate-download suffixes are normal when a file with that name already exists locally.

## Verification

- 349 frontend tests passed. The seven renderer tests were rerun after the final pagination adjustment and passed.
- 156 PHP unit tests / 1,729 assertions and 54 PHP feature/security tests / 552 assertions passed.
- Lint and the management build passed; the pre-existing bundle-size advisory remains.
- Eight isolated document-only fixtures cover empty, partially populated, fully populated and 42-item long documents for both types. Partial examples include Minimum Quantity `0`; full examples include both optional columns. All protected financial/inventory/item-master table hashes and all seven pre-existing standalone snapshots remained unchanged.
- Ten actual UI PDF exports were rendered and visually inspected across 17 pages, including two historical reprints. All six short variants are one page. The 42-item Bill is five pages and the Quotation is four pages. Every final item, repeated heading, final total, GST sentence and final-page signature is retained without overlap.
- Extracted PDF text confirms no standalone GST labels, correct optional-column presence/absence, retained totals (219.26 on each short Bill, 4226.51 on the long Bill), one NOTE and one final-page Authorized By block. Legacy reprints retain Bill total 136.76 and Quotation rate 7.50, with absent optional columns hidden.
- The current staging encrypted backup was authenticated, copied off-host and restored into a fresh local schema: 51 tables / 148 guards, identical rows, financial reconciliation passed and signed history not rewritten.
- The staged refresh made zero database writes, used the same migration plan and retained every current base/extension-table snapshot. No hosted sample or financial commands were submitted. HTTPS session/CSRF/origin/signature/history checks and public-site hashes passed.

## Deployment and scope

Active release: `/home/tsn6az96j3v7/upms-releases/uat6/overlay-573f403ba73c2387`.

Package SHA-256: `573f403ba73c238714b39fad24cefd2625528699a976099951abd6bb6ad230ab`.

Overlay SHA-256: `3a122fc47926eb2e2a2b806a4ae24788488770cde6687cdaff72712754b991c5`.

No schema migration, production deployment, public-site change or authorization renewal occurred. Staging identity protections and expiry remain unchanged: 24 January 2027, 14:51:30 PKT. The generic PDF/report templates, operational posting code, inventory and accounting code were not edited.

Application changes are confined to the dedicated business PDF renderer, standalone document form/view, and optional standalone snapshot fields. Tests and isolated fixture generation accompany the change. No private signature, credentials, backup or signature-bearing sample is committed or statically published.

Private review pack: `C:\Users\zasah\Documents\ChatGPT\UPMS\UPMS-UAT6-final-refinements`. It includes empty/partial/full samples for each type, long samples, historical reprints, all rendered pages, before/after comparisons and verification evidence.

## Approval and rollback

### Bill closing text follow-up

Added the requested thank-you and contact sentences to Bill PDFs, retaining the exact word `QUOTATION` supplied by the owner. The closing sits beside the bottom signature on the final page. Short (1 page) and long (5 pages) downloaded reprints were rendered and visually checked: no overlap, unchanged totals and pagination. All 7 renderer tests, ESLint and the management build passed. Review samples are in `UPMS-UAT6-bill-closing` outside Git.

Staging package SHA-256: `183900c7c1a6617e4d2e0abeba8bb243681356380ddd74d755b77121c7daf1e8`. This presentation-only follow-up does not change document snapshots, calculations or posting logic.

The subsequent owner refinement changes only the Bill closing to `THIS BILL`, centers both sentences across the page, and reduces the Bill signature width from 43 mm to 28 mm while preserving its proportions. The quotation wording, signature and layout remain unchanged. Downloaded 1-page and 5-page Bill reprints were visually checked for alignment, legibility and separation from the signature/footer; pagination and totals remain unchanged. All 7 renderer tests, ESLint and the management build passed. Samples are in `UPMS-UAT6-bill-centered` outside Git. Package SHA-256: `d1f9a9cae603c5f6f2560fa64a6784a4dc5fc24a94e55060b7ffb1e0b0e85112`.

Please review the sample matrix at actual print size, especially the Bill total panel, optional zero values, GST NOTE, signature and footer. Owner visual approval is pending; production readiness is not declared.

The previous compatible UAT-6 release, index/routing and private evidence remain retained for rollback. Restoring its presentation does not delete new optional fields or rewrite snapshots. Retain the compatible 51-table backend and all guards; do not point the old 47-table-only backend at the extended database or run a destructive down migration.
