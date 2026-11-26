# Financial regression results

Status: partial verification; no database-backed financial acceptance is claimed.

The real PHP ledger projection is exercised against a SELECT-only query-recording fixture. It preserves five original transaction IDs and ordering. Opening, sale, receipt, refund and correction movements give debit 1,200.00, credit 300.00 and closing 900.00. Running balances remain 100.00, 1,100.00, 850.00, 950.00 and 900.00. Filtering to 09-Nov-2026 retains opening 100.00, two transactions and closing 850.00. The two-item challan remains one 1,000.00 debit; no amount is allocated to description lines. Input journal records remain byte-identical. Three reads cover party, journal and all snapshots.

Snapshot tests cover single/multiple lines, duplicate names, long historical names, custom numeric `01`, automatic numbering, malformed/missing/partial evidence and unchanged unrelated types. Node formatter tests cover the retained classified ledger. GST and NON_GST frontend tests each verify one financial row with both item names. Existing weekly statement tests exercise historical rates, discounts, returns and exact balances.

The synthetic browser ledger has two transaction rows: one 109,500.00 debit and one 1,000.00 receipt, closing 108,500.00. The PDF and XLSX preserve those displayed values and both item names in one cell. This is a presentation fixture, not a database reconciliation result. The 12-page stress report clones DOM rows only to test layout; its amounts are not a financial scenario.

| Required comparison | Result |
|---|---|
| Journal IDs/order/count and balances in real read projection | Passed synthetic unit fixture |
| Snapshot names, custom identity and fallback | Passed unit tests |
| PDF/XLSX transaction grouping and numeric values | Passed synthetic artifact checks |
| Paid/part-paid/unpaid posted challans and allocation relationships | Pending isolated database |
| GST/NON_GST tax amounts and classified pagination | Pending database integration |
| Document discounts and sales return/refund amounts across posting/reconciliation | Existing arithmetic unit coverage passes; full posted comparison pending |
| Inventory, cash/bank/money and employee Hafta balances | Pending database reconciliation |
| Database guards, backup/recovery and duplicate-posting protections | Product code unchanged; required execution pending |

No financial comparison that was actually executed failed. The missing database-backed comparisons prevent milestone completion. No production data was accessed or modified, and no schema or historical-data migration was introduced.

## UAT-4A follow-up

The initial UAT-4 Partially Complete result above is preserved. Database-backed follow-up, fixes and remaining legacy-fixture limitation are recorded in [UAT-4A technical report](../uat4a-financial-acceptance/TECHNICAL-REPORT.md). UAT-4A remains Partially Complete; no deployment is authorized.
