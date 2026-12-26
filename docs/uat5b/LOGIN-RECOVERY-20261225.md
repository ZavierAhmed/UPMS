# UPMS UAT-5B staging login recovery — 25 December 2026

**Resolved.** Staging login and authenticated dashboard data access pass over HTTPS. Authorization is renewed for 30 days, expiring **24 January 2027 at 14:51:30 PKT (09:51:30 UTC)**.

## Root cause

The immediate HTTP 503 `PRODUCTION_IDENTITY_REJECTED` was an exact MariaDB version-pin mismatch: the private profile expected `10.11.19-MariaDB-cll-lve`, while the hosting server reported `10.11.20-MariaDB-cll-lve`. The deployed validator reproduced version=false, schema=true, account=true, serverId=true. Hostname and Unix-socket identity also matched staging. The hosting patch change is established by observed versions; its provider change date was not established.

Separately, staging authorization had expired at **24 December 2026, 00:27:37 PKT**. This would have blocked authorization after connection validation.

The Laravel log directory contained no log files. The dashboard PHP error log was inspected and contained no matching identity-rejection entry. The exact failed condition was obtained by calling the deployed validator with unchanged inputs.

## Changes made

1. Executed the approved private approval/SHA-256 pin renewal at **25 December 2026, 09:51:30 UTC**. Source staging approval/profile and stage-5 migration approval/profile were updated consistently. Private originals and receipt: `/home/tsn6az96j3v7/upms-private/uat5b/stage5/renewal-20261225`. This uses hash-pinned owner approvals, not a digital-signature protocol. The account HMAC key was not repurposed or changed.
2. Added a private, hash-pinned identity transition for only `upms_stage_5`, `upms_r5@localhost`, the exact existing server/ID/origin, and MariaDB **10.11.19 → 10.11.20**. It expires with staging authorization. The connection still passes exact current version/account/schema/server/socket checks. The transition additionally pins the unchanged historical receipt and evidence files, preserving their historical target hash. Each subsequent target lookup rechecks connection identity and expiry. Production schemas, other versions/identities, changed evidence, and expiry remain rejected.
3. Tested a separate private candidate release, then atomically changed only the staging backend binding. The original release, manifest, and routing backup remain available. An overlay manifest records the four changed/new PHP classes and candidate profile/transition hashes.

Active release: `/home/tsn6az96j3v7/upms-releases/uat5b/identity-20261225-11d78867f207`.

Active profile: `/home/tsn6az96j3v7/upms-private/uat5b/stage5/runtime-identity20.json`.

Transition: `/home/tsn6az96j3v7/upms-private/uat5b/stage5/identity-transition-20261225.json`.

Private deployment evidence and original routing: `/home/tsn6az96j3v7/upms-private/uat5b/identity-transition-20261225`.

## Verification

| Check | Result |
|---|---|
| Scoped PHP suite | 15 tests, 150 assertions passed |
| Negative transition tests | Reject production, wrong identity/version, altered/missing evidence, expiry, and connection changes |
| Table definitions | All 47 verified |
| Guard definitions/grants | All 133 verified; no guard changes |
| Historical account evidence | Retained signature and key pin valid; application readiness passes |
| Financial, money, and cheque reconciliation | Passed through the guarded candidate connection |
| Live authenticated financial/money reconciliation | Passed |
| Protected rows | Before/after snapshots match, excluding normal session/login-attempt/identity-audit changes |
| Migration receipt | Preserved; independently hash-pinned by transition |
| Public website | Before/after file hashes match |
| CSRF initialization | HTTP 200; Secure, HttpOnly, SameSite=Strict cookie |
| Invalid CSRF and cross-origin login | HTTP 403 |
| Existing admin login | HTTP 200; cookie and CSRF token rotate |
| Authenticated current session | HTTP 200 |
| Dashboard shell, state, overview | HTTP 200 |
| Anonymous dashboard data | HTTP 401 |
| Invalid-CSRF logout | HTTP 403; session remains usable |
| Valid logout, then current session | HTTP 204, then HTTP 401 |
| Browser observation | Login page loads without the connection error |

Authentication used the existing private staging credential in memory, without changing passwords. All non-GET HTTPS test requests were restricted to session login/logout routes. No financial commands were submitted. Dashboard access was verified through authenticated HTTPS API requests; browser observation checked the rendered login page. Evidence contains statuses and checks, not credentials, tokens, or financial row contents.

Final hosted integrity verification passed after authentication tests. Evidence: `identity-patch/final-integrity-results.json`, `staging-http-results.json`, and `identity-patch/junit.xml`. Initial failure evidence remains in `staging-diagnostic-results.json`.

## Preservation and operating notes

Production databases/releases/routing, public website content, SQL grants, passwords, signing keys, financial records, and signed historical audit records were not modified. Normal staging authentication created/touched/revoked sessions and recorded usual identity audit/login-attempt state. Repair scripts issued no database writes.

The original profile/release remain preserved. Restoring their routing would safely restore the old version rejection, not a working login. Do not rewrite historical receipts, disable guards, replay the empty-target migration, or widen version acceptance.

Future renewal must update the active candidate profile and transition expiry/hash together, with owner-approval provenance. A later MariaDB upgrade requires a separate verified transition. No scheduled renewal or production deployment was configured.

Maintenance source changes are limited to `StagingIdentityTransition.php`, integration points in `CleanInitialization.php`, `ProductionConnection.php`, and `ProductionProfile.php`, and the new security test. Unrelated repository edits are preserved. No commit or push was performed.
