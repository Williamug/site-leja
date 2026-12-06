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
| 5 | User management: users, roles and permissions | Done |
| 6 | Company settings | Done |
| 7 | Audit trail | Done |
| 8 | Notifications and attachments | Next |
| 9 | Financial requests and approvals | Planned |
| 10 | Ledger foundations: chart of accounts, money accounts, periods, posting (D18) | Planned |
| 11 | Payments | Planned |
| 12 | Advances and accountability | Planned |
| 13 | Expense register and project figures | Planned |
| 14 | Dashboards: company, project, site | Planned |
| 15 | Reports and Excel export | Planned |
| 16 | Income, variations and progress (D16 B–D) | Planned |
| 17 | Financial statements and period close (D18) | Planned |

Phase 1 (the MVP, PRD §11) is complete after module 17. Modules 16 and 17 come from the agreed extensions (D16, D18).

Two rules shape the order:
- **Foundations before features (D19).** Users, roles and permissions, company settings, the audit trail, notifications and attachments come before the money modules. Every module after them is guarded, audited and able to notify from its first commit, instead of having those added afterwards.
- **The ledger before payments (D18).** Every payment, advance and invoice posts its journal entry from the first day, so there is never a backlog of past records to post later.

## Phase 1 modules

### 2. Budgets and revisions · done
Revisions as full snapshots, Project Manager proposes, anyone holding `budgets.approve` approves or rejects, site allocations within the budget (D5). Budget tab and budget figures on the project Overview.
**Done when:** PRD Scenario 5 holds for budgets (original, revised and history visible; nothing overwritten).

### 3. Suppliers · done
Supplier register and profile (designs: `Suppliers`, `SupplierProfile`). Details, category, TIN, contact, payment details visible only with `suppliers.view-bank-details`, switched off rather than deleted.
Supplier invoices and credit notes were brought forward from Phase 2 (D17): balances owed, overdue, due soon, the statement of account, open invoices and the Invoices tab are real. Payments against invoices arrive with Payments (module 11).
**Why now:** a request paid directly to a supplier (D2) needs a supplier to pick.
**Done when:** suppliers can be added, edited, searched and switched off; bank details are hidden without the ability; invoices and credit notes can be recorded but never edited; balances match the statement; another company's suppliers can't be reached.

### 4. Approval rules · done
Company amount bands and their ordered approval steps (design: `ApprovalRules`), seeded with the D4 defaults. Bands can't overlap or leave gaps. Also the accountability due days (D8) and the budget alert percentage.
**Why now:** a request copies its approval chain from these rules when it is submitted.
**Done when:** a Director can change the bands and steps, and invalid bands are refused.

### 5. User management: users, roles and permissions · done
The `UsersRoles` design, as its own module in the header with a sidebar for **Users** and **Roles & permissions** (D19). Invite people by email (phone invitations wait for an SMS provider, D19) and resend or cancel an invitation; give each a role and the projects and sites they work on; switch them off and back on, never delete them. Roles: the six system roles plus any the company makes, each edited through a permission matrix; the Director role always holds every ability, including ones added later; a role someone holds can't be deleted. The user menu shows each person's role.
Guards borrowed from leja-suite and rentium, held in services and tests:
- The company can't lose its last active Director. Nobody switches themselves off.
- Anyone who manages users may give any role except the Director's, which only a Director gives or manages. Nobody adds a permission to a role unless they hold it.
- Roles, projects and sites of another company can't be given.
- **Every route is guarded.** A test fails when a signed-in route has no catalogue ability and isn't a listed exemption, or names an ability the catalogue doesn't define.
- **The catalogue matches the code.** Every ability is checked somewhere, and every ability checked is in the catalogue.
- Sidebar links gate on the same ability as the page they open, so nobody is offered a page that refuses them.
- Denials are tested through the real HTTP stack, role by role.

**Why now:** every later module adds its abilities to the catalogue and its routes to the coverage test in the same change, so nothing ships unguarded, and a company can be run without a developer seeding users (D19).
**Done when:** PRD Scenario 6 holds in full, and the guard tests fail when a route or ability is missed.

### 6. Company settings · done
The `CompanySettings` design, with its sections in a sidebar (D20): **Company & financial set-up**, **Approval rules & policies**, **Cost categories**, and **Notification defaults** (shown disabled until module 8). Users and roles live in User management (D19).
- Company profile (trading and registered name, TIN, phone, email, address) and logo, kept on a private disk. PNG or JPEG only: SVG can carry script.
- How amounts show (two decimals or whole shillings; negatives in brackets or with a minus) and the date format apply to every page. Cents always show when an amount has them. Currency is fixed to UGX (D18). Fiscal year starts 1 January or 1 July. The time zone is stored; reminders follow it from module 8.
- Payment methods, each with the reference a payment by it asks for, added and changed in a dialog and switched off rather than deleted. Every company starts with the design's five.
- Reference numbers: each record's format and next number, read-only, because a number is never chosen or re-used by hand.
- Every change reaches the audit trail: the company and its payment methods field by field, the logo by name.

**Done when:** a new company can be set up from the screens alone.

### 7. Audit trail · done
Every model is audited from the day it is created (D19):
- `AuditableCoverageTest` fails when a model has neither the `Auditable` trait nor `#[AuditedElsewhere(reason)]`. The models without the trait carry their reason: append-only records whose services write their own entry (budget revisions with their lines and allocations, supplier invoices and credit notes, approval rules and steps), the `Permission` mirror of the catalogue, and the log itself.
- `stubs/model.stub` is published with `BelongsToCompany` and `Auditable`, so `make:model` starts scoped and audited.
- Each entry keeps the person's role at the time.

The `AuditTrail` screen (`/audit`, **Audit** in the header, `audit.view`): filters by date, user, action, record type, project and reference search, with Reset; an entry in full with its before and after values, reason, device and IP; CSV export of the filtered entries; read-only, and people who can only look are told so. Times follow the company's time zone. Sensitive fields (passwords, tokens, supplier bank details, invitation tokens) never reach the log, and entries are never pruned.

**Done when:** PRD Scenario 7 can be checked from the screen, and a new model without auditing fails the build.

### 8. Notifications and attachments · next
In-app and email notifications with each person's preferences over the company defaults (design: `Notifications`), and the scheduler that sends reminders. The attachments service (`DATABASE.md` §8): private disk, downloads checked against the parent record's policy, a warning when the same file is attached twice.
**Why now:** requests notify their approvers and carry quotations; accountability carries receipts.
**Done when:** an event reaches in-app and email as each person's preferences say, and an attachment opens only for people allowed to see its record.

### 9. Financial requests and approvals
Raise, submit, approve (or reduce), return, reject and cancel requests (designs: `Requests`, `RequestDetail`, `MobileNewRequest`). The chain is copied at submission; a requester who holds a step skips it; nobody approves their own request (D4, D12). "Waiting for me" list. Budget check from `ProjectPosition`.
**Done when:** PRD Scenario 2 holds up to approval, and Scenario 6's "cannot approve own request".

### 10. Ledger foundations (D18)
The double-entry ledger that every later money module posts to. The default chart of accounts in D18 (accounts common to construction companies; Finance adds more), with each cost category mapped to a project cost account. Chart of accounts and money account screens, designed from the existing design (D18). Money accounts (bank, cash, mobile money) with opening balances and transfers. Financial years and monthly periods. One `PostingService` writes balanced journal entries inside the caller's transaction, refuses closed periods and keeps control accounts for their subledgers. Supplier invoices and credit notes (module 3) start posting here; the ones already recorded are posted once by a command. A `ledger:check` command proves the books balance and that each control account equals its subledger.
**Why now:** payments (module 11) must name the money account they came from and post as they are recorded.
**Done when:** a supplier invoice and a credit note post the right entries; an unbalanced entry or one in a closed period is refused; accounts payable equals what `SupplierPosition` says is owed; another company's ledger can't be reached.

### 11. Payments
Record one payment per approved request, for the approved amount, from a money account (D10); correct by reversal only. A staff payee opens an advance; a supplier payee writes an expense register row (D2). Payments to a supplier can settle its invoices (D17), with withholding tax, filling the "Paid" figures on the supplier pages. Each payment posts its journal entry (D18).
**Done when:** Scenario 2 holds end to end, two simultaneous payments on one request can't both succeed, and each payment's entry is in the ledger.

### 12. Advances and accountability
Advance register and detail (designs: `AdvancesList`, `AdvanceDetail`, `MobileReceipts`). Expense lines submitted with receipts (attachments, module 8), reviewed line by line, returned lines resubmitted; cash returns to a money account; write-offs with Director approval (D6); due dates and overdue (D8); closing. Accepted lines, returns and write-offs post to the ledger.
**Done when:** PRD Scenarios 3 and 4 hold, and staff advances in the ledger equal what is outstanding on advances.

### 13. Expense register and project figures
The central register (design: `Expenses`) with its source for every row; no manual entry (D13). `ProjectPosition` gains actual and committed, so the Budget tab and Overview show real figures.
**Done when:** Scenario 3's "project expenditure reflects 800,000, not 1,800,000" holds, Scenario 5 holds in full, and each project's actual equals its project cost in the ledger.

### 14. Dashboards
Company dashboard (`Main`), the rest of the project dashboard (`ProjectDashboard`: cost vs cash, open requests, open advances) and the site dashboard (`SiteDashboard`, `MobileSiteHome`).
**Done when:** every figure on them comes from `ProjectPosition` and matches the Budget tab.

### 15. Reports and Excel export
The PRD §5.13 company, project and employee reports on screen, filtered, exported to Excel (D13). PDF export comes later.
**Done when:** the MVP success condition in PRD §11 is met.

### 16. Income, variations and progress (D16 B–D)
Client certificates and receipts, variations, and progress updates, as designed in `DATABASE.md` §3a–3c. Certificates and receipts post revenue, retention, client advance recovery, VAT and withholding tax to the ledger (D18).

### 17. Financial statements and period close (D18)
Trial balance, income statement (company and per project), balance sheet, general ledger, cash book per money account, aged payables and receivables, withholding tax and VAT summaries (PRD §5.16). Manual journals, prepared and posted under different permissions, never to a control account. Period close, and year-end close to retained earnings. Bank reconciliation.
Screens are designed from the existing design, with the statements following the `Reports` layout (D18).
**Done when:** PRD Scenario 8 holds, the trial balance and balance sheet balance on the demo data, and every statement figure opens the entries behind it.

## Later phases

- **Phase 2 — procurement and materials:** purchase requests and orders, goods received matched to supplier invoices, material inventory, transfers, issues, stock adjustments, movement reports.
- **Phase 3 — advanced cost control:** labour and subcontractors, cost forecasting, advanced variance analysis, multi-site comparison, offline site workflows, integrations.

## Open questions

None at the moment. New questions are added here as modules raise them.
