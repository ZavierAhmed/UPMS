# UAT-4D GoDaddy staging — 3 December 2026

Status: Complete with the requested secure compatibility fallback.

- Branch: `feature/upms-uat4d-godaddy-staging`.
- Deployed application source: `bfd7520bd4a5a336839be5b6988c62cf8caf15ea` (includes UAT-4 through UAT-4C.1 and the hosted report/CSP correction).
- Staging: https://app.unique-plastic.com/management
- Release: `/home/tsn6az96j3v7/upms-releases/uat4d/management-bfd7520bd4a5-7b1779dcfece`.
- Existing database: `upms_stage_43`; MariaDB `10.11.19-MariaDB-cll-lve`; PHP `8.3.37`.
- Existing staging runtime/installer: `upms_r43@localhost` / `upms_i43@localhost`; production configuration names the separate `upms_v2` schema. No production connection was made.
- Migration: none. All 47 tables, 133 guards, accounts and existing financial records retained.
- Money-account creation: disabled and hidden. The existing installer lacks CREATE ROUTINE, account administration and grant authority needed for the locked-definer/procedure mechanism. Existing account reads, reconciliation and operations remain available; no insecure substitute or privilege changes.
- Private backup: `/home/tsn6az96j3v7/upms-private/uat4d/backup-20261202191839`. Encrypted database capture/decryption passed; release/configuration/attachments, integrity evidence and grants/definitions preserved; readable files and SHA-256 checksums verified.
- Original staging authorization had expired. Owner explicitly renewed it for 21 days; expiry is **24 December 2026, 00:27 PKT**. The existing hosted staging authorization adapter and recovery evidence were retained, without changing production recovery requirements.
- Hosted checks: login/dashboard/assets, existing challan PDF, customer ledger PDF/Excel, names/references/quantities/rates/totals/logo, compact non-stock item/custom entry/add/remove/vendor positioning, mobile overflow, existing money accounts and native fresh-process readiness.
- Both generated PDFs were rendered and visually inspected. Testing banners, screen controls and browser URL metadata are absent; exported totals match existing records.
- Financial comparison: existing financial rows, customer/vendor and money balances, inventory, posted counts, guard definitions and runtime grants unchanged. No test drafts were saved, transactions posted or accounts created.
- Production routing and public website were not deployed or replaced; public website file hashes match. Only staging backend binding and the report blob-style CSP allowance changed.
- Known nonblocking console messages: CSP blocks provider-injected GoDaddy telemetry and a bundled html2canvas helper stylesheet. No application exceptions or failed application assets/APIs; generated reports and form layouts were verified. Script CSP was not relaxed.
- Build, focused frontend lint and deployment-script syntax checks passed. No full local acceptance/recovery suite was repeated.

## Rollback

The original staging release and its web entry files are retained. To request guarded staging-only rollback, stream `deployment/uat4d/staging.php` over the existing SSH connection with remote command:

```sh
UAT4D_ACTION=rollback UAT4D_RELEASE_HELPER=/home/tsn6az96j3v7/upms-private/uat4d/release.php /opt/alt/php83/usr/bin/php
```

Rollback verifies the stored backups, current binding, and unchanged financial/draft rows before restoring the original staging web entry files. It does not restore a database backup. If records have changed, it refuses: preserve the current compatible backend and fix forward. Do not restore an older database over newer transactions. Production is excluded.
