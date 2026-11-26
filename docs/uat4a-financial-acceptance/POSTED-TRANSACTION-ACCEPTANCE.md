# Posted transaction acceptance

All records were created through existing PHP HTTP command workflows or authorized Node integration fixtures. No direct fabricated posted records, disabled guards or overwritten datasets.

| Scenario | Status | Evidence / actual result |
|---|---|---|
| A single item | Passed |500×75=37500;01;1 LTR MG (01);one journal row;stock-500 |
| B multiple items | Passed |500×75+1000×72=109500;02;both lines in one financial row;each stock deduction exact |
| C document discount | Passed |750+1440=2190;discount100;net2090;no item-level financial allocation |
| D GST/NON_GST | Passed in existing retained Node model |38-test posted classified suite;GST/NON_GST PDFs/XLSX;one customer has both;PHP classification N/A |
| E payments | Passed in supported models |PHP receipts10000 then27500;retained Node48-test receipt/allocation suite covers unpaid/partial/full/reversals;PHP document allocation N/A |
| F rename | Passed |Supported version-aware master PATCH succeeded;master now RENAMED CURRENT MASTER;ledger still1 LTR MG (01). historical-rename.json supersedes initial stale-version409 |
| G incomplete legacy snapshots | **Blocked** |No authorized database-backed historical fixture available;normal posting requires complete snapshots. Unit formatter fallback passes, but posted acceptance is not claimed. Do not weaken guards to manufacture it |
| H duplicate names | Passed |Two SAME NAME BOTTLE variants10×1+20×2=50;two descriptive lines,one debit;stock990/980 |
| I returns/corrections | Passed |20×75 return credit1500;receipt fullrefund10000;running balances/stock reconcile;original posted sources protected |

PHP supports unclassified party journals, while retained Node supports GST/NON_GST and document allocations. This milestone verifies both existing implementations without introducing tax or allocation features into PHP. Owner must review that architectural distinction before any deployment decision.

See posted-php.json, historical-rename.json, long-posted.json, classified-integration.log and receipts-integration.log. Dataset expanded with25 real long-description challans; rows were not cloned in the browser.
