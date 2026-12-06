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
| 2 | Budgets and revisions | In review |
| 3 | Suppliers | Built, awaiting review |
| 4 | Approval rules | Next |
| 5 | Financial requests and approvals | Planned |
| 6 | Payments | Planned |
| 7 | Advances and accountability | Planned |
| 8 | Expense register and project figures | Planned |
| 9 | Dashboards: company, project, site | Planned |
| 10 | Users, roles and company settings | Planned |
| 11 | Audit trail screen and notifications | Planned |
| 12 | Reports and Excel export | Planned |
| 13 | Income, variations and progress (D16 B–D) | Planned |

Phase 1 (the MVP, PRD §11) is complete after module 12. Module 13 is the agreed extension (D16).

## Phase 1 modules

### 2. Budgets and revisions · in review
Revisions as full snapshots, Project Manager proposes, Director approves or rejects, site allocations within the budget (D5). Budget tab and budget figures on the project Overview.
**Done when:** PRD Scenario 5 holds for budgets (original, revised and history visible; nothing overwritten).

### 3. Suppliers · built, awaiting review
Supplier register and profile (designs: `Suppliers`, `SupplierProfile`). Details, category, TIN, contact, payment details visible only with `suppliers.view-bank-details`, switched off rather than deleted.
Supplier invoices and credit notes were brought forward from Phase 2 (D17): balances owed, overdue, due soon, the statement of account, open invoices and the Invoices tab are real. Payments against invoices arrive with module 6.
**Why now:** a request paid directly to a supplier (D2) needs a supplier to pick.
**Done when:** suppliers can be added, edited, searched and switched off; bank details are hidden without the ability; invoices and credit notes can be recorded but never edited; balances match the statement; another company's suppliers can't be reached.

### 4. Approval rules · next
Company amount bands and their ordered approval steps (design: `ApprovalRules`), seeded with the D4 defaults. Bands can't overlap or leave gaps. Also the accountability due days (D8) and the budget alert percentage.
**Why now:** a request copies its approval chain from these rules when it is submitted.
**Done when:** a Director can change the bands and steps, and invalid bands are refused.

### 5. Financial requests and approvals
Raise, submit, approve (or reduce), return, reject and cancel requests (designs: `Requests`, `RequestDetail`, `MobileNewRequest`). The chain is copied at submission; a requester who holds a step skips it; nobody approves their own request (D4, D12). "Waiting for me" list. Budget check from `ProjectPosition`.
**Done when:** PRD Scenario 2 holds up to approval, and Scenario 6's "cannot approve own request".

### 6. Payments
Record one payment per approved request, for the approved amount (D10); correct by reversal only. A staff payee opens an advance; a supplier payee writes an expense register row (D2). Payments to a supplier can settle its invoices (D17), filling the "Paid" figures on the supplier pages; decide here how invoice costs reach the expense register without being counted twice.
**Done when:** Scenario 2 holds end to end, and two simultaneous payments on one request can't both succeed.

### 7. Advances and accountability
Advance register and detail (designs: `AdvancesList`, `AdvanceDetail`, `MobileReceipts`). Expense lines submitted with receipts, reviewed line by line, returned lines resubmitted; cash returns; write-offs with Director approval (D6); due dates and overdue (D8); closing.
**Done when:** PRD Scenarios 3 and 4 hold.

### 8. Expense register and project figures
The central register (design: `Expenses`) with its source for every row; no manual entry (D13). `ProjectPosition` gains actual and committed, so the Budget tab and Overview show real figures.
**Done when:** Scenario 3's "project expenditure reflects 800,000, not 1,800,000" holds, and Scenario 5 holds in full.

### 9. Dashboards
Company dashboard (`Main`), the rest of the project dashboard (`ProjectDashboard`: cost vs cash, open requests, open advances) and the site dashboard (`SiteDashboard`, `MobileSiteHome`).
**Done when:** every figure on them comes from `ProjectPosition` and matches the Budget tab.

### 10. Users, roles and company settings
Invite and deactivate users, assign roles and project scope, permission matrix (`UsersRoles`); company profile, fiscal year, date format, categories, numbering (`CompanySettings`).
**Done when:** a company can be run without a developer seeding users, and Scenario 6 holds in full.

### 11. Audit trail screen and notifications
Filterable audit log with before and after values (`AuditTrail`); in-app and email notifications with preferences (`Notifications`); scheduled overdue-advance reminders.
**Done when:** PRD Scenario 7 can be checked from the screen, and the PRD §5.14 events notify the right people.

### 12. Reports and Excel export
The PRD §5.13 company, project and employee reports on screen, filtered, exported to Excel (D13). PDF export comes later.
**Done when:** the MVP success condition in PRD §11 is met.

### 13. Income, variations and progress (D16 B–D)
Client certificates and receipts, variations, and progress updates, as designed in `DATABASE.md` §3a–3c.

## Later phases

- **Phase 2 — procurement and materials:** purchase requests and orders, goods received matched to supplier invoices, material inventory, transfers, issues, stock adjustments, movement reports.
- **Phase 3 — advanced cost control:** labour and subcontractors, cost forecasting, advanced variance analysis, multi-site comparison, offline site workflows, integrations.

## Open questions

- **New Project form:** should it include the design's original budget by category and submit it as Rev 0, or stay as it is with the budget entered on the Budget tab?
- **Supplier invoices and the expense register (D17):** when an invoice is recorded, is it a project cost straight away (accrual), or only when paid? Decide with module 6.
- **Budget approver:** fixed to the Director for now; `ApprovalRules` shows it as a setting (module 4).
