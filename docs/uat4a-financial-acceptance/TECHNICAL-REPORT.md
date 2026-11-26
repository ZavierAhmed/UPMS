# UAT-4A technical report

Status: **Partially Complete**. Verified 26 November 2026 on isolated synthetic databases. The database availability, direct PHP testing, financial reconciliation, recovery and posted classified acceptance blockers are resolved. Scenario G still lacks an authorized database-backed historical fixture with incomplete snapshots. Unit fallback coverage is not represented as posted historical acceptance. Owner acceptance is pending; no production authorization is implied.

Branch: `feature/upms-uat4a-financial-acceptance`. Starting commit: `433ac8335a9407f988df3c08585bbe47d4b94421`. Origin was fetched and the expected UAT-4 tip verified before branching; no subsequent commits were selected. Independent financial baseline: `847b038835ebab3451622deb0e2673340a37e624`. Original workspace and six pre-existing modified files were preserved. Main was not changed. No production connection, deployment, configuration switch or merge occurred.

## Results

| Gate | Actual result |
|---|---|
| Guarded MariaDB | Operational, 10.11.19, localhost:3330 |
| PHP production path | 175 tests / 1955 assertions passed; 39 HTTP contracts and 6 corruption contracts passed |
| Backend | 306 passed; zero failed/skipped |
| Frontend | 328 passed in 49 files |
| Classified integration | 38 tests passed |
| Receipt/allocation integration | 48 tests passed |
| Existing financial/protection/recovery runners | All 12 passed (see financial/results.json) |
| Baseline comparisons | 56 PHP + 13 classified comparison groups passed, exact arithmetic |
| Recovery | 47 tables, 508 rows, 133 guards; source/restored identical |
| Actual exports | 15 PDFs / 31 final pages; 3 XLSX passed |
| Production build / lint | Passed |
| Historical rename | Supported rename passed, original snapshot retained |
| Legacy incomplete snapshots | Blocked: no authorized posted legacy fixture |
| Owner workspace | PHP 5270; retained classified Node 5271, real local posting enabled |

Confirmed fixes: Node SimpleV1 read projection lacked PHP's new display fields; classified customer ledger lost visible outstanding amounts; classified PDF included administrator diagnostics. The fixes batch immutable line snapshots without multiplying journal rows, restore a separate numeric Outstanding column/export, and hide screen diagnostics/headings from generated print output. Browser integration fixtures now select the retained Node entry rather than forcing the PHP entry. No schema, migration, guard definition, posting arithmetic or production configuration changed.

Initial failed attempts remain part of the record: PHP initially had 3 parity failures; classified browser entry failed; receipt browser found missing outstanding information. These were corrected before final passing reruns. Early harness errors involved stale master version, inappropriate assumption that a derived stock cache was immutable, UTF-8 restore connection, and restored read permissions. Failed disposable schemas were preserved. Current authoritative evidence uses the schemas in DATABASE-ENVIRONMENT-REPORT.md. An initial 409 rename in posted-php.json was superseded by the successful version-aware historical-rename.json. Early classified PDFs included diagnostics; final regenerated PDFs exclude them, reducing 43 pages to 31.

See the nine companion reports for scope, limitations and reproducible commands. Evidence contains synthetic business records only; credentials, session cookies, encrypted recovery archives and private environment files remain under ignored tmp/php-runtime paths. Automated success does not prove physical cash, physical inventory, printer operation or owner acceptance.


## Reproduction

Use private guarded local provisioning prerequisites, PHP8.3.36 and Node22 as above. `node scripts/uat4a-regressions.mjs` reruns direct PHP contracts/unit suite and restores the previous .env.testing in finally. Add `--financial` for the12 existing isolated financial runners. `scripts/uat4a-posted.mjs` provisions a fresh synthetic acceptance database; then rename/long/verify scripts extend and reconcile that new binding. Preserve accepted bindings before any reprovisioning. `scripts/uat4a-classified.mjs` provisions a fresh absent approved classified schema; `--receipts` runs the receipt suite. These commands create new databases and update local acceptance pointers; do not use them casually while reviewing the frozen evidence.

Baseline PHP source for verification is extracted read-only with `git show 847b038835ebab3451622deb0e2673340a37e624:upms.php/app/Upms/SimpleV1.php` into tmp/php-runtime/uat4a-baseline/SimpleV1.php, preserving UTF-8. `scripts/uat4a-classified-compare.mjs` extracts its baseline projection automatically and cleans its temporary module. Browser scripts require the two running local previews and installed Chrome. Artifact validation takes a local PDF.js module path; render with `& ./scripts/uat4a-render-pdfs.ps1` in PowerShell7 and Poppler installed. Excel verification is `python scripts/uat4a-check-excel.py`.
