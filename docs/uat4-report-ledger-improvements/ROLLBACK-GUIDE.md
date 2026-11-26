# Rollback guide

No production changes have been made by UAT-4. There is no database migration or data rollback to perform.

If a separately authorized release later needs rollback, use the established P4.3 release recovery procedure and restore the prior approved management static package and the matching PHP reporting files together. Restore the previous Node ledger projection only if that separate application was also released. Preserve configuration, credentials, guard definitions, posted documents, allocations and audit data.

A code rollback must never restore an older database backup over new financial transactions. Report descriptions are derived at read time, so returning to previous reporting code is sufficient. After rollback, verify existing document access, ledger balances, guards and the prior export workflow. Native browser printing will again depend on browser header/footer settings where the older code used it.

For local review, switch back to the previous branch only after accounting for existing uncommitted work. Do not reset, clean, or discard the user's pre-existing files. To undo this milestone on a shared branch, prefer a reviewed revert of its commit over rewriting history.

## UAT-4A follow-up

The initial UAT-4 Partially Complete result above is preserved. Database-backed follow-up, fixes and remaining legacy-fixture limitation are recorded in [UAT-4A technical report](../uat4a-financial-acceptance/TECHNICAL-REPORT.md). UAT-4A remains Partially Complete; no deployment is authorized.
