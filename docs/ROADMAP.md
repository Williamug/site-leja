# SiteLedger — Roadmap

The order modules are built in, why, and when each counts as done. The PRD stays the source of truth for behaviour, `DECISIONS.md` for settled questions and `DATABASE.md` for tables. Screens follow `docs/SiteLedger-design/screens`.

Updated: 06 Dec 2026

## How a module is done

A module is done when it meets PRD §15.7: tables migrated, business rules in services, validation and authorization enforced on the backend, pages matching the design, feature tests passing (including permission and cross-company cases), audit entries written, sample data seeded, and `DATABASE.md` updated. Each module is one pull request into `develop`, reviewed before the next one starts (PRD §15.8).

## Status

| # | Module | Status |
|---|---|---|
| 0 | Foundations: tenancy, permissions, money, audit trail, references, design system, app shell | Done |
| 1 | Projects, sites, assignments, cost categories, contract terms and guarantees (D16 A) | Done |
| 2 | Budgets and revisions | Done |
| 3 | Suppliers, supplier invoices and credit notes | Done |
| 4 | Approval rules | Done |
| 5 | Financial requests and approvals | Next |
| 6 | Ledger foundations: chart of accounts, money accounts, periods, posting (D18) | Planned |
| 7 | Payments | Planned |
| 8 | Advances and accountability | Planned |
| 9 | Expense register and project figures | Planned |
| 10 | Dashboards: company, project, site | Planned |
| 11 | Users, roles and company settings | Planned |
| 12 | Audit trail screen and notifications | Planned |
| 13 | Reports and Excel export | Planned |
| 14 | Income, variations and progress (D16 B–D) | Planned |
| 15 | Financial statements and period close (D18) | Planned |

Phase 1 (the MVP, PRD §11) is complete after module 15. Modules 14 and 15 come from the agreed extensions (D16, D18).

The ledger (module 6) comes before payments on purpose: every payment, advance and invoice posts its journal entry from the first day, so there is never a backlog of past records to post later.

## Phase 1 modules

### 2. Budgets and revisions · done
Revisions as full snapshots, Project Manager proposes, Director approves or rejects, site allocations within the budget (D5). Budget tab and budget figures on the project Overview.
**Done when:** PRD Scenario 5 holds for budgets (original, revised and history visible; nothing overwritten).

### 3. Suppliers · done
Supplier register and profile (designs: `Suppliers`, `SupplierProfile`). Details, category, TIN, contact, payment details visible only with `suppliers.view-bank-details`, switched off rather than deleted.
Supplier invoices and credit notes were brought forward from Phase 2 (D17): balances owed, overdue, due soon, the statement of account, open invoices and the Invoices tab are real. Payments against invoices arrive with module 6.
**Why now:** a request paid directly to a supplier (D2) needs a supplier to pick.
**Done when:** suppliers can be added, edited, searched and switched off; bank details are hidden without the ability; invoices and credit notes can be recorded but never edited; balances match the statement; another company's suppliers can't be reached.

### 4. Approval rules · done
Company amount bands and their ordered approval steps (design: `ApprovalRules`), seeded with the D4 defaults. Bands can't overlap or leave gaps. Also the accountability due days (D8) and the budget alert percentage.
**Why now:** a request copies its approval chain from these rules when it is submitted.
**Done when:** a Director can change the bands and steps, and invalid bands are refused.

### 5. Financial requests and approvals · next
Raise, submit, approve (or reduce), return, reject and cancel requests (designs: `Requests`, `RequestDetail`, `MobileNewRequest`). The chain is copied at submission; a requester who holds a step skips it; nobody approves their own request (D4, D12). "Waiting for me" list. Budget check from `ProjectPosition`.
**Done when:** PRD Scenario 2 holds up to approval, and Scenario 6's "cannot approve own request".

### 6. Ledger foundations (D18)
The double-entry ledger that every later money module posts to. A default chart of accounts for a Ugandan contractor, with each cost category mapped to a project cost account. Money accounts (bank, cash, mobile money) with opening balances and transfers. Financial years and monthly periods. One `PostingService` writes balanced journal entries inside the caller's transaction, refuses closed periods and keeps control accounts for their subledgers. Supplier invoices and credit notes (module 3) start posting here; the ones already recorded are posted once by a command. A `ledger:check` command proves the books balance and that each control account equals its subledger.
**Why now:** payments (module 7) must name the money account they came from and post as they are recorded.
**Done when:** a supplier invoice and a credit note post the right entries; an unbalanced entry or one in a closed period is refused; accounts payable equals what `SupplierPosition` says is owed; another company's ledger can't be reached.

### 7. Payments
Record one payment per approved request, for the approved amount, from a money account (D10); correct by reversal only. A staff payee opens an advance; a supplier payee writes an expense register row (D2). Payments to a supplier can settle its invoices (D17), with withholding tax, filling the "Paid" figures on the supplier pages. Each payment posts its journal entry (D18).
**Done when:** Scenario 2 holds end to end, two simultaneous payments on one request can't both succeed, and each payment's entry is in the ledger.

### 8. Advances and accountability
Advance register and detail (designs: `AdvancesList`, `AdvanceDetail`, `MobileReceipts`). Expense lines submitted with receipts, reviewed line by line, returned lines resubmitted; cash returns to a money account; write-offs with Director approval (D6); due dates and overdue (D8); closing. Accepted lines, returns and write-offs post to the ledger.
**Done when:** PRD Scenarios 3 and 4 hold, and staff advances in the ledger equal what is outstanding on advances.

### 9. Expense register and project figures
The central register (design: `Expenses`) with its source for every row; no manual entry (D13). `ProjectPosition` gains actual and committed, so the Budget tab and Overview show real figures.
**Done when:** Scenario 3's "project expenditure reflects 800,000, not 1,800,000" holds, Scenario 5 holds in full, and each project's actual equals its project cost in the ledger.

### 10. Dashboards
Company dashboard (`Main`), the rest of the project dashboard (`ProjectDashboard`: cost vs cash, open requests, open advances) and the site dashboard (`SiteDashboard`, `MobileSiteHome`).
**Done when:** every figure on them comes from `ProjectPosition` and matches the Budget tab.

### 11. Users, roles and company settings
Invite and deactivate users, assign roles and project scope, permission matrix (`UsersRoles`); company profile, fiscal year, date format, categories, numbering (`CompanySettings`).
**Done when:** a company can be run without a developer seeding users, and Scenario 6 holds in full.

### 12. Audit trail screen and notifications
Filterable audit log with before and after values (`AuditTrail`); in-app and email notifications with preferences (`Notifications`); scheduled overdue-advance reminders.
**Done when:** PRD Scenario 7 can be checked from the screen, and the PRD §5.14 events notify the right people.

### 13. Reports and Excel export
The PRD §5.13 company, project and employee reports on screen, filtered, exported to Excel (D13). PDF export comes later.
**Done when:** the MVP success condition in PRD §11 is met.

### 14. Income, variations and progress (D16 B–D)
Client certificates and receipts, variations, and progress updates, as designed in `DATABASE.md` §3a–3c. Certificates and receipts post revenue, retention, client advance recovery, VAT and withholding tax to the ledger (D18).

### 15. Financial statements and period close (D18)
Trial balance, income statement (company and per project), balance sheet, general ledger, cash book per money account, aged payables and receivables, withholding tax and VAT summaries (PRD §5.16). Manual journals, prepared and posted under different permissions, never to a control account. Period close, and year-end close to retained earnings. Bank reconciliation.
**Needs first:** screens. The design bundle has none for accounting, so they are designed in the style of `Reports` before this module is built.
**Done when:** PRD Scenario 8 holds, the trial balance and balance sheet balance on the demo data, and every statement figure opens the entries behind it.

## Later phases

- **Phase 2 — procurement and materials:** purchase requests and orders, goods received matched to supplier invoices, material inventory, transfers, issues, stock adjustments, movement reports.
- **Phase 3 — advanced cost control:** labour and subcontractors, cost forecasting, advanced variance analysis, multi-site comparison, offline site workflows, integrations.

## Open questions

- **New Project form:** should it include the design's original budget by category and submit it as Rev 0, or stay as it is with the budget entered on the Budget tab?
- **Supplier invoices and the expense register (D17):** proposed in D18: an invoice is a project cost when it is recorded (accrual), so it writes its expense register row and ledger entry then, and paying it writes neither. Confirm before module 7.
- **Accounting screens (D18):** the design has none for the chart of accounts, money accounts, journals or the statements. They need designing before modules 6 and 15.
- **Default chart of accounts (D18):** confirm the account list and codes with the company's accountant before module 6 seeds it.
- **Budget approver:** fixed to the Director for now; `ApprovalRules` shows it as a setting (module 4).
