# Deployment preparation only

Release remains **not authorized** and milestone Partially Complete. No migration is required; no schema, guard or production configuration changes are included. Follow the existing P4.3 packaging/release process and retain current management feature settings.

After outstanding fixture verification, owner acceptance and explicit deployment authorization:

1. Record approved commit; capture verified existing database backup, protection inventory, current deployed package/configuration and rollback release before switching. Perform read-only readiness/guard verification through established tools. Do not post synthetic production data.
2. Deploy matching PHP reporting files from UAT-4: upms.php/app/Upms/LedgerDescriptions.php, SimpleV1.php and HaftaReport.php. UAT-4A introduces only a CLI test support helper under tests, which must not be published as a public application endpoint. No Composer production dependency changed.
3. Build with locked dependencies using normal production build. Package the complete generated upms.client/dist/management tree (index and every hashed asset) through established tooling, including reportPdf, jsPDF/AutoTable and Excel chunks. Preserve the server-selected PHP management entry and all environment secrets/settings. Do not upload tmp, evidence, test runners or local preview servers.
4. For an independently authorized retained Node release, include server/src/simple-v1/service.js and UAT-4 server/src/sales/ledger-descriptions.js and ledgers.js with matching client assets. This does not enable Node GST in shared-hosted PHP production.
5. PHP shared hosting continues existing architecture: browser-side PDF/Excel, no external PDF provider, no new Node/headless browser service required. Existing advisory vendor-chunk size warning does not block the successful build.
6. Read-only smoke: authenticate with approved permissions; inspect existing single/multi-item challans and leading-zero references; compare ledger totals, stock, vendor/Hafta and existing classification views where supported; exercise actual PDF/Excel buttons. Verify diagnostics/testing banner/browser metadata absent from exports. Confirm authorization denials and native guard inventory unchanged. Physical printer check is owner-operated.

Use ROLLBACK-GUIDE.md on regression. Keep production credentials, config, protection files and all business data intact. No deployment, main merge or production release switch occurred during this milestone.
