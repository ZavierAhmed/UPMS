# Database environment

The unavailable engine was a stopped standalone portable MariaDB instance with no registered running MySQL/MariaDB service. No process listened on 3306, 3328 or the expected 3330. Existing binaries, datadir and guarded credentials were present. No port conflict or current corruption was established. The reason the earlier process exited is unknown; an old locked/unwritable ibdata log was not treated as proof of current corruption.

Started the retained `mariadb-10.11.19-winx64/bin/mariadbd.exe` normally with --no-defaults, its original basedir/datadir, --port=3330, --bind-address=127.0.0.1 and a 64M buffer pool. Existing engine guard verified version, endpoint and exact datadir. No InnoDB files were removed, repair mode used, old schemas overwritten or unrelated processes terminated. PHP 8.3.36 with PDO MySQL and sodium connected successfully.

| Isolated database | Tables | Native triggers |
|---|---:|---:|
| upms_test_php_money_1795697486599 | 47 | 133 |
| upms_test_php_money_179569868282612_restore | 47 | 133 |
| upms_test_p27c_classification_20261023_03 | 111 | 0 |
| upms_test_p27c_receipts_20261023_02 | 111 | 0 |

Counts are measured from information_schema and fresh existing provisioning plans. PHP source/restored guard names and bodies match exactly. Retained Node protection uses restricted table-specific grants rather than the PHP trigger architecture; zero native triggers there is not equivalent to disabling PHP guards. Migration and guard source files have no UAT-4A diff. UAT-4 never established a live count, so its unavailable-engine result cannot serve as a numeric baseline.

Runtime users have existing constrained grants; administrative credentials are used only by isolated provisioning/recovery tools. Restore reads use a separate SELECT-only user. An early test-added SELECT privilege was revoked from the source runtime; strict readiness now passes. No credentials are printed or committed.

Earlier disposable schemas remain preserved, including the first PHP attempt whose derived stock cache was deliberately drifted. It is excluded from acceptance. Native immutable journals were not changed. New negative probes always roll back. Engine logs/private bindings remain local under tmp/uat4a and tmp/php-runtime.
