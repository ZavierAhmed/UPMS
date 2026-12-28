# Bill and Quotation PDF design correction

This records the first correction. The subsequent design, dynamic-column and GST NOTE refinements are documented in [FINAL-DESIGN-REFINEMENTS.md](FINAL-DESIGN-REFINEMENTS.md).

Deployed to staging only at https://app.unique-plastic.com/management. This is a follow-up to the initial UAT-6 release; owner visual acceptance remains pending. No new screenshot attachment was available in this message, so the detailed written specification and previously supplied Bill/Quotation references were used.

## Changes

- Dedicated A4 portrait business-document renderer; generic report templates are unchanged.
- Top-left logo; centered, bold, underlined UNIQUE PLASTIC INDUSTRY heading; centered BILL/QUOTATION title; upper-right DD-MM-YYYY date; bold recipient/address.
- Full-width bordered tables with readable 11-point body text, black/white centered headings and generous row height. Bill totals are bold and previous-balance entries retain their stored amounts.
- Current light watermark and centered company contact/website footer. Signature keeps its original aspect ratio in a reserved bottom area on the final page, with bold Authorized By below it.
- Quotation uses the requested default introductory paragraph, S. NO./DESCRIPTION/SIZE/MIN QTY/UNIT PRICE columns, underlined NOTE, inclusive/exclusive GST sentence, saved GST label, and centered closing text.
- Optional Size and Minimum Quantity inputs are validated document text and saved in new quotation JSON snapshots. No schema migration or master-data inference is needed. Old snapshots are not changed, and missing values print as blank cells.
- Downloads use sanitized recipient names plus Bill/Quotation, e.g. `Ahmed Autos Quotation.pdf`. Browser duplicate-download suffixes may still be added when an identically named local file already exists.
- Table headings repeat on continuation pages. NOTE/GST and closing blocks are kept together; reserved bottom space prevents overlap with signatures and footer.

## Regression and visual evidence

346 frontend tests passed, including four dedicated PDF renderer tests. All 155 PHP unit tests / 1,724 assertions and 54 PHP feature/security tests / 552 assertions passed. Lint and the management build passed; the existing bundle-size advisory remains.

Four new document-only samples were created in an isolated local database. Exact hashes of items, stock, operational documents/lines/journals, money batches/movements and all three pre-existing standalone snapshots remained unchanged. New quotation metadata and original entered prices/previous balances were read back from saved snapshots. GST still changes wording only; PDF rendering uses stored rates and totals and performs no financial calculation.

Six PDFs were exported through the actual UI and rendered: short Bill and Quotation, 42-item Bill and Quotation, and historical Bill/Quotation reprints. The short and historical samples are one page; each long sample is five pages. All pages were inspected, including the final item, repeated headers, closing text and bottom signature. The legacy Bill retains rate 12.25, line amount 36.75, previous balance 100.01 and total 136.76 with Including GST. The historical Quotation retains 7.50 and blank Size/Min Qty. PDF extraction independently confirmed portrait A4 and exactly one Authorized By block on the final page.

Private local review pack: `C:\Users\zasah\Documents\ChatGPT\UPMS\UPMS-UAT6-PDF-corrections`. It contains before/after screenshots, all six PDFs, all rendered pages and verification evidence. Signature-bearing samples remain outside Git and static hosting.

## Staging preservation

The current encrypted 51-table/148-guard staging backup was verified off-host and restored into a fresh local-only schema with identical rows and authenticated private configuration. The refresh compares all 47 base tables and all four extension tables against that current backup, allowing only normal authentication metadata changes. It preserves any owner-created documents rather than expecting an empty archive. The previous deployment state and historical baselines remain retained privately.

The active correction is `/home/tsn6az96j3v7/upms-releases/uat6/overlay-ec07f964d5dfac8d`.

Package SHA-256: `ec07f964d5dfac8dcb3cc5a3a645d2cf657a2f944dc40512a3f438a10cc725a3`.

Release overlay SHA-256: `914216c1280bec92baa55674cc095914ddda6d9ce3dd68da57e741ee8d3220f4`.

No database writes were performed by the refresh, no migration was run, all original financial/document rows and 148 guards are retained, and public-site file hashes are unchanged. No hosted sample documents or financial commands were submitted. HTTPS checks passed for login/session rotation, CSRF/origin rejection, dashboard/history reads, protected signature delivery and logout. Runtime identity/profile and authorization expiry remain unchanged: 24 January 2027, 14:51:30 PKT.

The only application changes are `StandaloneDocuments.jsx`, new `businessDocumentPdf.js`, and optional quotation input/snapshot fields in `StandaloneDocuments.php`. Existing posting/GST calculations and unrelated print/report components were not edited. Supporting tests, isolated sample generation and the deployment verifier were updated. The CLI refresh handles Windows line endings and compares base/extension table sets separately, retaining strict history, identity and guard checks.

Rollback can restore the preceding compatible UAT-6 release/index/routing and its retained private evidence without dropping tables or altering snapshots. Stored Size/Minimum Quantity fields remain in history even with an older presentation. Do not restore the old 47-table-only backend or disable any guards.
