# UAT-6 implementation and acceptance record

Branch: `feature/upms-uat6-client-feedback`. Isolated checkout; the original UAT-5B working tree is preserved. Baseline includes the accepted exact MariaDB patch transition and authorization through 24 January 2027, 14:51:30 PKT.

## Owner-confirmed cheque policy

New company cheques and forwarded client cheques remain pending until evidenced clearance. Issued cheques then debit the vendor payable and debit the selected bank account. Forwarded cheques credit the client receivable and debit the vendor payable together, with **no** artificial cash/bank movement. Pre-clearance returns affect custody only. Post-clearance returns append reversals of both linked party settlements; issued-cheque returns also reverse the original bank movement. Only eligible uncleared received cheques may be forwarded. Full instrument amounts, unique claims, permission checks, approval and audit history remain mandatory.

## Reviewed references

- `Downloads/BILL.pdf`: standalone manual-recipient bill with quantity/rate/amount and separate monetary entries. Its outdated watermark must not be reused.
- `Downloads/QUOTATION (2).pdf`: simple description/rate quotation, introductory text, terms, contact footer. Its outdated branding must not be reused.
- Screenshots dated 26 December 2026: challan, category expense report, individual expense, vendor payment and non-stock purchasing.
- Screenshot dated 25 December 2026 23:01:31: original client feedback notes.
- Signature JPEG `204f2eaf-2c59-47d1-b3a6-c8ff4d1b7c8b.jpg`: original retained privately. Owner approved pixel-only transparency normalization, preserving the original strokes without redrawing. The derivative is private, hash-pinned and authenticated; it is used only for Bills and Quotations.

## Work streams

1. Shared report header/watermark; individual-document date, conditional period, simplified expenses/payment/purchase PDFs; duplicate A4 challan with deterministic overflow.
2. Read-only last issued number, item-wise exact ledgers, authoritative payment balance, money-account summary, chronological historical-stock checks.
3. Inventory-only scrapping through the existing atomic document/journal protocol, with explicit source identity, history and insufficient-stock rejection.
4. Immutable, isolated bill/quotation snapshots and protected signature delivery. GST changes wording only. Versioned additive schema and restricted runtime permissions.
5. Confirmed-clearance issued/forwarded vendor cheque lifecycle, atomic settlements/reversals, ownership claims and reconciliation.
6. Regression suites, isolated MariaDB migration/rollback rehearsal, every affected PDF rendered and reviewed, financial/inventory comparisons, then backed-up isolated hosted staging release. Production and public website remain untouched.

## Delivery rules

No historical rows rewritten. No relaxed identity/version checks. No privileged web credentials. Additive migrations must refuse unrelated identities and nonempty down migrations. Preserve all original guards and verify new guards independently. Ordinary transactions retain module-level authorization regardless of effective date; corrections and closed/verified opening restrictions remain enforced. Do not push until regression and hosted checks pass. Do not declare production readiness before manual owner acceptance.

Progress and acceptance evidence will be recorded here and in the final report. This plan is not a completion claim.
