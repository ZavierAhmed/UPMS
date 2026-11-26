# Owner acceptance workspace

Real PHP production path: http://127.0.0.1:5270/management . Retained Node GST/NON_GST: http://127.0.0.1:5271/management . Both bind localhost and show a visible synthetic-testing warning. They support real local transaction creation/posting. No production data is used. Old UAT-4 mock workspace5266 is not acceptance evidence.

## Start safely

From repository root, use the existing guarded engine configuration in tmp/php-runtime/php2-engine.json. Before starting, inspect listeners/processes and run the existing php-7-5 engine guard against the expected datadir/3330. If already listening, verify it rather than launching another engine. If stopped, start retained mariadbd normally with its existing basedir/datadir, --no-defaults, --port=3330, --bind-address=127.0.0.1 and local log/pid paths. Do not initialize/delete/repair the datadir. Current version10.11.19; current source47tables/133guards.

Run `node scripts/uat4a-preview.mjs`. Separately run `npm exec --yes --package=node@22.23.4 -- node scripts/uat4a-classified-preview.mjs`. Node22 is required by the existing repository engine policy. PHP uses tmp/php-runtime/bin/php.exe8.3.36 with sodium/PDO. Current binding pointer: tmp/php-runtime/uat4a-current.json. Private owner login is in the bound directory's owner-login.json (username php-admin). Classified owner credentials are in tmp/php-runtime/uat4a-classified-owner.json (username uat4a-reviewer). Read locally in your editor; do not paste passwords into chat/logs or commit them. If private files are unavailable, use existing secure provisioning/setup; scripts fail instead of resetting databases. Do not rerun posting scripts against an existing accepted dataset.

## Manual checklist

1. Log into5270. Select UAT4A Synthetic Client. Items1/2 are current RENAMED CURRENT MASTER (historically1 LTR MG) and700 ML SHELL; variants3/4 are SAME NAME BOTTLE; item5 is long description. Use a new synthetic customer if repeating original scenario balances.
2. Create a single-item draft500×75 with a new unused custom reference, review and post. Then create multiple-item500×75 plus1000×72 with another unused custom reference. Existing01/02 remain protected and must not be reused.
3. Open customer ledger. Verify one financial row per challan, correct reference and historical item lines, exact debit37500/109500 and running balance. Existing accepted client closes120315 before manual new transactions.
4. Open each posted challan, click Print / Save as PDF, open downloaded PDF and print. Repeat customer ledger Print action, then Export Excel. Check logo/title, wrapped names, leading zero existing01/02, numeric money, single debit and absence of browser URL/date/title/testing banner.
5. Log into5271. Choose the synthetic customer present in both classifications. Explicitly select GST, then NON_GST; check separate positions and exports. These are retained Node workflows; PHP has no classified ledgers. Use existing sales draft/post workflow if manually adding classified transactions; preserve tax business rules.
6. Review vendor, weekly, Hafta and long statement. Record owner observations and physical printer results. Manual new postings change expected balances; do not compare later totals to frozen evidence without accounting for them.

Remaining prerequisite: supply or identify an authorized isolated historical legacy fixture lacking complete snapshots for scenario G. Do not edit protected posted data to create it. Owner acceptance and deployment approval remain separate decisions.


## Exact local engine command

Only after confirming3330 has no listener and the retained engine is stopped, run in PowerShell from repository root:

```powershell
$uat4Engine = Get-Content tmp/php-runtime/php2-engine.json -Raw | ConvertFrom-Json
$uat4Base = (Resolve-Path tmp/production-readiness/remote-mariadb/mariadb-10.11.19-winx64).Path
Start-Process -FilePath "$uat4Base/bin/mariadbd.exe" -WindowStyle Hidden -ArgumentList @('--no-defaults', "--basedir=$uat4Base", "--datadir=$($uat4Engine.data)", '--port=3330', '--bind-address=127.0.0.1', '--innodb-buffer-pool-size=64M')
node --input-type=module -e "import {verifyUatEngine} from './scripts/php-7-5-engine-guard.mjs'; await verifyUatEngine();"
```

Stop on a failed identification check. Do not initialize a replacement datadir over existing files.
