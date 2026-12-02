# UAT-4C.1

- Compact non-stock purchase layout, searchable existing items and explicit custom descriptions.
- Inventory selections copy descriptions only; document payloads remain non-stock purchases.
- Targeted frontend checks: 13 tests; frontend lint; production build.
- Local browser checks: selection, custom entry, add/remove, draft save/reopen, partial payment, totals, ordinary stock form and widths 390/760/1024/1440.
- Example: subtotal 350.00, discount 10.00, total 340.00, payment 25.00, outstanding 315.00 PKR.
- Synthetic drafts only; no posting, migration, backend or database protection changes.
- Screenshots: `before-desktop.png`, `after-desktop.png`, `before-mobile.png`, `after-mobile.png`.
- Local workspace: http://127.0.0.1:5273/management
