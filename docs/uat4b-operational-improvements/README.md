# UAT-4B operational improvements

**Partially Complete — 2 December 2026.** Branch `feature/upms-uat4b-operational-improvements`, starting at UAT-4A `d9376ae2cef2767155a6f629b4a9c74987ed36d4`. Origin was fetched; this was the latest applicable UAT-4/UAT-4A implementation. Existing user changes are preserved. No main merge or production deployment.

- **Implemented:** historical quantity and selling rate extend the existing PHP/Node ledger formatter. Custom references and immutable names remain; multi-item descriptions stay within one financial transaction. Customer UI/PDF/Excel and Client Weekly Statement consume the same descriptions. Retained GST/NON_GST projections read posted quantities/rates, with no journal changes.
- **Implemented:** `Purchasing (Without Stock)` under Stock In. Free-text multi-item rows, vendor search/add-vendor navigation, invoice reference, date, exact line totals, existing discount calculation, partial/full/zero payment, verified account selection, remarks and draft/finalize flow. Existing PURCHASE documents hold immutable non-stock payload lines; inventory-backed lines are empty. Vendor payable and selected money movement post in the same transaction. History/details/print distinguish these purchases; register payment totals use actual payment rather than full invoice value. Unsupported inventory correction/return and purchase financial corrections remain blocked.
- **Blocked, not implemented:** `+ Add Money Account`. PHP's active model intentionally makes money_accounts inserts provisioning-only: MoneyGuards blocks runtime INSERT/UPDATE/DELETE, runtime grants exclude account creation, and MoneySchema readiness hashes the provisioned account set. The retained ERP business_money_accounts master has a creation form but is a different table/model and cannot populate PHP receipts/payments. Routing this button there, using a privileged web connection or weakening/removing guards would violate this milestone's protections. No unusable creation button or misleading successful creation was shipped. A compatible account-provisioning extension, including readiness/privilege/audit policy and local migration verification, remains necessary; account creation acceptance is pending. Existing opening verification remains unchanged.

PHP has no GST/NON_GST vendor classification; non-stock purchases use its existing unclassified vendor accounting. No tax policy or new account type was invented. Retained classified customer ledgers are separately verified. Non-stock quantities follow existing positive whole-quantity rules.

## Focused verification

| Check | Result |
|---|---|
| PHP affected tests |45 passed,173 assertions |
| Node affected tests |26 passed,0 failed/skipped; Node22.23.4 |
| React affected tests |27 passed across6 files |
| Lint / production build |Passed; existing advisory chunk-size warning |
| Real PHP non-stock purchases |20000 credit,8000 partial,20000 full payment: additional payable20000/12000/0; cash movement0/-8000/-20000 |
| Inventory and Hafta |No item masters required for non-stock tests; no lines, stock journals, quantities or earnings created |
| Financial negatives |Overpayment rejected; insufficient funds/unverified account roll back all effects; duplicate posts/replay checked; unsupported stock correction and return rejected |
| Existing stock purchase |Passed, stock opening2000 plus purchase2; subsequent delivery deductions exact |
| Discount/register |20000 minus100 =19900; independent exact SQL totals purchases80150 and payments28000 match register |
| Historical ledger |Single37500, multi109500;3 rows including opening; closing147000; rename/reprice preserves original name, quantity and rate |
| Classified customer projection |GST9 /NON_GST14 posted records, correct details, no duplicates, journal unchanged |
| Actual UI/export |Free-text form saved/posted;3 PDF button downloads across4 rendered pages;1 XLSX with wrapped quantity/rate and one numeric debit |

Guarded MariaDB10.11.19 on127.0.0.1:3330; fresh synthetic schema `upms_test_php_money_1796207224400`,47tables/133unchanged guards. Existing databases were not overwritten. No full recovery rehearsal or exhaustive prior PDF suite was repeated. Sanitized results and targeted documents are under evidence. Initial harness used an unsupported GET item-detail URL; corrected to directory lookup and finished the same dataset. Browser testing found and corrected decimal HTML pattern validation. Early sandbox socket/PHP runtime access errors were rerun with required local access; final counts above are passing runs.

## Local review and release

Current workspace: http://127.0.0.1:5272/management . From repository root, run `node scripts/uat4b-preview.mjs` after verifying the retained guarded engine is running (use the existing UAT-4A engine startup instructions if stopped). Private binding: tmp/php-runtime/uat4b-current.json. Read owner-login.json in its bound directory locally; username php-admin. No passwords are committed. Review UAT4B Ledger Client, UAT4B Non-stock Vendor and posted01/02. In Stock In → New Stock In choose Purchasing (Without Stock); use a new invoice reference, review free-text totals, save and finalize. Repeat on a new synthetic vendor if expecting original example balances. Money accounts still require existing secure provisioning and explicit opening verification.

No database migration, schema change, grant change or guard change is included. A future approved release must deploy the changed PHP reporting/document/reconciliation files and new NonStockPurchase.php together with the complete rebuilt management assets. Retained Node deployments need matching formatter/service/reconciliation/register files. Never publish test runners/private bindings. Once non-stock documents exist, an older backend will not understand their accounting: keep the new read/reconciliation adapter on rollback, disable further non-stock creation, and revert presentation changes only until a compatible rollback is reviewed. Never delete posted documents or overwrite later transactions with an old backup. Production authorization remains separate.

## UAT-4C follow-up

The historical UAT-4B partial result above is preserved. [UAT-4C](../uat4c-money-account-creation/README.md) resolves controlled account creation in the active PHP model with focused guarded acceptance. No production deployment is authorized.
