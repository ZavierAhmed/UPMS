# Actual posted report verification

Actual application Print / Save as PDF and Export Excel buttons downloaded these files from authenticated local DB-backed workspaces. Puppeteer captures download events; it does not call an isolated PDF helper or replace report rows. Screenshots show the testing banner on screen; generated files omit it. PDF.js checks all pages for content, logo image operators, identity/page counters and unwanted browser URL/title/banner. Poppler renders and contact sheets were visually reviewed; final classified exports were regenerated after excluding diagnostics.

| Actual PDF | Pages | Result |
|---|---:|---|
| challan-discount.pdf | 1 | Passed |
| challan-multiple.pdf | 1 | Passed |
| challan-single.pdf | 1 | Passed |
| company-transactions.pdf | 5 | Passed |
| customer-ledger.pdf | 1 | Passed |
| employee-hafta.pdf | 1 | Passed |
| gst-ledger.pdf | 2 | Passed |
| movements.pdf | 5 | Passed |
| non_gst-ledger.pdf | 2 | Passed |
| posted-multipage.pdf | 3 | Passed |
| refund.pdf | 1 | Passed |
| return.pdf | 1 | Passed |
| stock.pdf | 1 | Passed |
| vendor-ledger.pdf | 1 | Passed |
| weekly.pdf | 5 | Passed |

15 final PDFs /31 pages. The actual long ledger has26 rows across3 pages; repeated headings, wrapped descriptions and unique financial rows remain readable. Company transactions, movements and weekly reports cover real multipage data. The weekly report preserves unverified range-opening warnings rather than inventing a balance. Current-stock/movement master names may show the renamed master; historical customer ledger/challan snapshots remain original.

Three actual XLSX files (PHP customer, GST, NON_GST) pass stdlib ZIP/XML checks for numeric monetary cells, date formats and wrapText. PHP customer export has10 rows, one multiline02 transaction, debit109500 once, leading-zero references intact, debit159315 /credit39000 /closing120315. Outstanding is numeric in classified exports. GST9 and NON_GST14 documents were separately traversed with cursor limit1; no duplicated IDs or classification crossover. Exports contain currently loaded bounded history, as the application states.

Browser mobile check at390px passed without horizontal page overflow. Physical printer operation and owner sign-off remain manual. Evidence: browser/results.json, classified-results.json, pdf-checks.json, excel-checks.json, PDFs/XLSX/screenshots and renders. The automatic content checker alone did not detect administrator diagnostics; visual QA did, and those final PDFs were corrected.
