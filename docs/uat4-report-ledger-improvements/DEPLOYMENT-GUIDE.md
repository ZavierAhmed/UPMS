# Deployment guide — preparation only

**No deployment is authorized by this handoff. Keep this milestone Partially Complete until its remaining database and owner-acceptance gates pass.**

After acceptance and separate owner deployment authorization:

1. Record the approved branch commit. Use the existing P4.3 release/package and backup/rollback procedures. Do not publish local synthetic preview scripts, fixtures or evidence as a production API.
2. Install frontend dependencies from the committed lockfile and run the normal production build. Publish the management static assets through the established package workflow, including all hashed chunks. PDF libraries execute in the browser; no Node or headless browser server is required for the PHP backend.
3. Include PHP `LedgerDescriptions.php`, `SimpleV1.php` and `HaftaReport.php` from the same reviewed commit. Preserve all production configuration, credentials, permissions and database protection files. No Composer production dependency or database migration is required.
4. If the separately retained Node management application is deployed in another approved environment, include its read-only sales ledger projection/formatter and matching client assets together. This does not activate that application or GST policies in the PHP production deployment.
5. Perform authorized read-only smoke checks: challan, customer/vendor ledger, weekly statement, Hafta, expense, money, cheque and register PDF/Excel exports. Verify the approved logo, identity, custom numbers, totals and absence of browser metadata. Do not post synthetic transactions into production.

Known packaging warning: the management vendor chunk exceeds Vite's advisory size threshold. The build succeeds; no mandatory runtime infrastructure was added. Use the existing release checks rather than treating a successful build as deployment permission.

## UAT-4A follow-up

The initial UAT-4 Partially Complete result above is preserved. Database-backed follow-up, fixes and remaining legacy-fixture limitation are recorded in [UAT-4A technical report](../uat4a-financial-acceptance/TECHNICAL-REPORT.md). UAT-4A remains Partially Complete; no deployment is authorized.
