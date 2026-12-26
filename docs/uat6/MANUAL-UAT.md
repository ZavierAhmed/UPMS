# Owner UAT-6 acceptance

Staging: https://app.unique-plastic.com/management. Confirm the UAT-6 staging banner before entering any test. Production acceptance is not implied by automated results. Use explicitly agreed staging test records; posted history is immutable and any reversal must use its authorized workflow.

- [ ] Sign in, open dashboard, sign out, and confirm ordinary staff see only permitted modules.
- [ ] Open a new challan twice; last issued number and the next custom-number behavior remain unchanged until posting.
- [ ] Print a normal challan: two identical labeled copies on A4, cutting line, readable lines, zero discount hidden, no blank remarks, usable signature space.
- [ ] Print a long challan and check every item in both copies and each continuation page.
- [ ] Create/review/edit a scrap draft; verify all item lines, date, reason and remarks are retained. Confirm excessive quantity and historically invalid stock are rejected.
- [ ] Compare a discounted multi-item client ledger and vendor purchase ledger with their source documents; check final balance, payments, returns, PDF and Excel. Repeat GST/non-GST/legacy filters.
- [ ] Change payment party and ledger class; verify authoritative receivable/payable/advance labels refresh correctly.
- [ ] Review an issued and a forwarded cheque before clearance; confirm no outstanding settlement occurs while pending.
- [ ] With approved staging evidence, clear each cheque and inspect linked party/bank effects. Forwarded cheques must create no bank/cash movement.
- [ ] Return a pending cheque and a cleared cheque; confirm the corresponding reversals occur once, the original history remains, and duplicate use/return is rejected.
- [ ] Compare category/date/employee expense PDF layouts; ordinary expenses must not print employee/payee details and totals must reconcile.
- [ ] Review an individual expense, non-stock purchase, client/vendor payment, cheque acknowledgment and return/refund document for Date and clean spacing.
- [ ] Create a manual-recipient Bill with edited description/rate and a separate previous-balance entry. Confirm exact total and no stock/ledger/money/item-master change.
- [ ] Create a rate-only Quotation with introduction/notes; verify no operational/accounting change.
- [ ] Toggle GST on each standalone type; confirm only Including GST / Excluding GST wording changes.
- [ ] Search/filter/reprint Bill/Quotation history after an item master update; original snapshots and the authorized signature remain unchanged.
- [ ] Verify signature access is denied when signed out and the image appears only on Bills/Quotations.
- [ ] Compare filtered Money Summary against individual account statements and check transfers do not inflate overall incoming/outgoing.
- [ ] Using normal permitted module roles, review backdated entry behavior, separate actor/creation time, and historical-negative rejection. Confirm correction permissions were not broadened.
- [ ] Review supplied before-reference screenshots and all sample PDF pages at actual print size, including watermark/contact/website and physical printer margins.
- [ ] Confirm staging authorization expiry is 24 January 2027, 14:51:30 PKT.
- [ ] Record owner/accountant acceptance, remaining findings and approved next step. Production deployment requires a separate explicit decision.
