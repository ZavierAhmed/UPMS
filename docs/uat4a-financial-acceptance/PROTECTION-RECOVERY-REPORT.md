# Protection and recovery

Passed existing applicable 12-runner financial, rollback, negative and recovery chain. Direct PHP immutable-record probes were rejected for v1_documents, v1_lines, v1_party_journal, money_movements and labor_earnings. Different-key duplicate post rejected; same-key replay returned the same posting outcome. Mutable derived stock cache drift is detected by reconciliation and rolled back; it is not falsely described as trigger-protected immutable data. These are 7 recorded protection groups, plus 2 archive rejection groups.

Existing ChequeRecovery V2 encrypted capture/restore was used, with a fresh isolated restore destination and an ephemeral sodium recipient key. Wrong-recipient and tampered-ciphertext archives were rejected. Encrypted archive/key material is not committed.

| Recovery measure | Source | Restored | Result |
|---|---:|---:|---|
| Tables |47|47| identical names |
| Total rows |508|508| all47 per-table counts identical |
| Native guards |133|133| exact names/bodies identical |
| Financial table hashes |11|11| identical |
| Historical descriptions / balances | original | restored | full response identical |

All actual row counts and guard checks are in evidence/reconciliation-recovery.json. Restore uses existing guard plans and separate SELECT-only reader; source runtime privileges remain strict. Guard source and definitions were not modified. No recovery ran against production or owner data. Recovery proves consistent archived data, not physical funds authenticity or defense against an administrator fabricating mutually consistent records; existing reconciliation reports state that limitation.
