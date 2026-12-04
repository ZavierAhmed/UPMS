# GoDaddy support request — restricted money-account creation

Please confirm whether provider-controlled maintenance can provision this **on staging first**. No request is made to grant administrator privileges to the web runtime. No production change should occur until a separate target-specific plan is approved.

Observed: MariaDB 10.11.19; staging `upms_stage_43`, runtime `upms_r43@localhost`, installer `upms_i43@localhost`, guard owner `upms_g43@localhost`. The installer has SELECT/INSERT/UPDATE/CREATE/REFERENCES only. The guard account has SELECT/TRIGGER. No creation procedure exists. Production `upms_v2` and its separate identities were inspected read-only and have the same installer limitation.

Please run/review the existing private `MoneyAccountCreation::install()` implementation using a provider-controlled identity able to perform these exact operations:

1. Create a separate random-password **ACCOUNT LOCK** definer (proposed staging name `upms_mc5s@localhost`). Do not reuse a production or runtime account.
2. Grant it **CREATE TEMPORARY TABLES on `upms_stage_43` only**; SELECT on `users`, `user_roles`, `sessions`, `identity_guard`, `v1_control`, `money_accounts`, `v1_audit`; and INSERT on **only** `money_accounts` and `v1_audit`. No UPDATE/DELETE or broad schema DML.
3. Create `upms_stage_43.upms_create_money_account` with that definer and **SQL SECURITY DEFINER**, using the existing reviewed `resources/money-account-create.sql` body with the pinned staging runtime. This needs CREATE ROUTINE and authority to use the separate definer.
4. Grant EXECUTE on **this procedure only** to its locked definer and `upms_r43@localhost`. Do not grant schema-wide EXECUTE, GRANT OPTION, administrative privileges, or temporary-table privileges to the runtime.
5. Replace only `upms32_money_accounts_insert` with the existing `MoneyAccountCreation::guard('upms_r43')` definition, retaining the original guard definer. Preserve the other 132 guards and all existing records/account identities.
6. Permit the private installer to inspect SHOW CREATE USER, lock status, exact SHOW GRANTS FOR the definer, SHOW CREATE PROCEDURE and trigger definitions so it can produce the required target-bound proof. These inspection/maintenance privileges must not be added to the web runtime.

A staging maintenance gate and verified backup must precede any DDL. Partial failure must keep account creation disabled and reject application access if integrity is inconsistent. Verify all existing guards/grants and reconciliation, then generate a fresh staging-specific private proof and SHA-256 pin outside the public web root. Enable the four existing `UPMS_MONEY_ACCOUNT_CREATION_*` settings only after that proof passes. Reuse neither local nor staging evidence for production.

The [documented cPanel UAPI privilege setter](https://api.docs.cpanel.net/specifications/cpanel.openapi/user-management/mysql-set_privileges_on_database) takes a database/user and database-wide privilege list. It can express privileges such as CREATE ROUTINE, but has no table/procedure scope or account-lock parameter. That interface alone therefore does not express the required isolation. Adding database-wide privileges would not be an acceptable replacement.

A trigger-only exemption based on runtime-writable audit rows/session variables would not preserve direct-insertion restrictions. A privileged CLI worker would need a separately reviewed authorization, narrow-privilege and recovery protocol; no such alternative was deployed or represented as verified. If provider-controlled restricted provisioning is unsupported, keep creation disabled and use database hosting that supports these object-specific permissions.

After successful staging provisioning, run isolated synthetic creation/duplicate/idempotency/unauthorized/direct-IUD/atomic-audit tests; verify zero initial movement, explicit opening and applicable workflows, restart readiness, unchanged original accounts and all protections. Only then prepare a distinct production definer, migration, proof, configuration, compatible release and rollback for owner review and separate approval. Do not copy staging testing transactions or authorization into production.
