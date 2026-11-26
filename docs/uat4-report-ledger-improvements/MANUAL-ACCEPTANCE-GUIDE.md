# Manual acceptance

The current read-only synthetic workspace is [available locally](http://127.0.0.1:5266/management/ledgers?party=1). It uses the real React report components, fixed synthetic API responses, no database connection and no production proxy. Every non-GET API request returns 405. Do not use this workspace to verify posting or reconciliation.

To restart from the repository root, run `node scripts/uat4-preview.mjs`. It requires local development dependencies, binds only 127.0.0.1:5266 and leaves production untouched. Stop its terminal process when finished.

1. Open `/management/documents/1` for challan 01. Check both items, net total 109,500.00, signature fields and remarks. Use Print; open the downloaded PDF and print from the PDF reader.
2. Open `/management/ledgers?party=1`. Check both item names on separate lines in one row. Debit/balance appears once. Receipt description stays unchanged. Export Excel: two financial rows, `01` retained as text, money numeric, dates formatted and descriptions wrapped.
3. Open `/management/reports?report=hafta`, `/management/employee-hafta`, `/management/expense-reports`, `/management/money-accounts?view=statement&account=71`, `/management/cheques` and `/management/company-transactions`. Generate each PDF and compare the included samples.
4. Check at desktop and mobile widths. The testing warning stays visible in the app and is absent from documents. Use `evidence/ledger-multipage.pdf` to inspect repeated table headings and wrapping.
5. Review all rows in `REPORT-VERIFICATION-MATRIX.md`, the PDF page renders and the clearly labeled reconstructed-before screenshots.

Before acceptance, start a separately verified guarded MariaDB synthetic workspace using the existing project provisioning workflow. Run the full PHP feature, financial reconciliation, database protection and recovery suites. Do not change guards or point them at production to obtain a pass. Verify posted GST/NON_GST pagination and exports, paid/unpaid/partial allocations, discounts, returns, refunds and all account/stock/employee balances before and after report reads. Compare every original transaction ID and running balance. Record those results and actual printer/Excel review, then reassess milestone status.
