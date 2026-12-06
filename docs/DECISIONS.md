# SiteLedger — Product & Technical Decisions

Decisions that settle open questions in the PRD. The PRD remains the source of truth for everything not covered here.

Decided: 05 Dec 2026

## D0. Technology stack

Laravel 12 (PHP) + Vue 3 + Inertia + Tailwind CSS + shadcn-vue + MySQL/MariaDB, as specified in PRD §10 and `SiteLedger-design/HANDOFF.md`.

An earlier scaffold used Laravel for Rust. It was dropped because SiteLedger is a commercial product: a mature framework with an established package ecosystem (permissions, PDF/Excel export, notifications, file storage) matters more than raw performance here.

## D1. Money storage

All monetary amounts are stored as `DECIMAL(18,2)`. This comfortably covers multi-billion UGX budgets.

- Never use PHP `float` for money. Use Laravel's `decimal:2` cast (which returns strings), with bcmath or `brick/money` for arithmetic.
- Totals are calculated on the backend from transaction records, never in Vue.

## D2. Financial request payee type

Every financial request states who receives the money:

| Payee type | What happens when it is paid | When it becomes project cost |
|---|---|---|
| **Staff (advance)** | An advance is opened against the employee | Only when expense lines are accepted in accountability review |
| **Supplier / payee (direct)** | Payment is recorded to the supplier or payee with an invoice or receipt | When the payment is recorded |

## D3. Committed expenditure

Once a request is approved, its approved amount counts against the budget until it becomes accepted cost or the cash is returned.

| State | Counts as |
|---|---|
| Approved, not yet paid | Committed |
| Paid as an advance, not yet accounted for | Committed (reported separately as "with staff") |
| Expense lines accepted / direct payment recorded | Actual |
| Unused cash returned | Released (no longer counted) |

The budget health check uses `(actual + committed) ÷ revised budget`. In Phase 2, purchase orders that are not yet invoiced are also counted as committed.

## D4. Approval rules

Each company configures amount bands that build a sequential approval chain. Defaults:

| Requested amount (UGX) | Approval chain |
|---|---|
| Below 500,000 | Project Manager |
| 500,000 – 5,000,000 | Project Manager → Finance Manager |
| Above 5,000,000 | Project Manager → Finance Manager → Director |

- If the requester holds a role in the chain, that step is skipped and the request goes to the next approver. Nobody approves their own request.
- An approver may **reduce** the amount, with a mandatory reason. The result is "Partially approved". An approver may never increase the amount.
- Returning or rejecting a request requires a reason.

## D5. Budget revisions and site allocations

- The Project Manager proposes a budget revision. **Anyone whose role holds `budgets.approve`** and who can see the project approves or rejects it, never the person who proposed it (decided 06 Dec 2026). Out of the box only the Director role holds it; a company gives it to other roles in Users & roles. The budget page names who can approve the revision in progress, and Approval rules lists the roles that hold it.
- The New Project form has no budget. The original budget (Rev 0) is proposed on the project's Budget tab like any revision (decided 06 Dec 2026).
- Every revision keeps its author, reason, approver and date. Budgets are never overwritten.
- Site allocations are optional.
- The sum of site allocations cannot exceed the project's revised budget. Any unallocated remainder stays at project level.

## D6. Written-off advance balances

When management authorises an unaccounted advance balance instead of recovering it:

- The written-off amount **is** project cost.
- It is recorded under a dedicated "Written-off advances" category, never merged into another category.
- It requires Director approval and a reason.

## D7. Tenancy and onboarding

- For the MVP, a platform administrator creates each customer company. There is no self-service signup.
- Each user belongs to exactly one company.
- Self-service signup and users who belong to several companies are deferred.

## D8. Accountability deadline

- An advance must be accounted for within **7 days** of being issued by default.
- Each company can change this default.
- Finance can set a different due date on any individual advance.
- Overdue advances trigger notifications and appear as "Overdue n days".

## D0a. Laravel version

The project runs Laravel 13 (installed by the starter kit). PRD §10 allows "the latest approved compatible version"; Laravel 13 is approved.

## D9. Roles, permissions and project access

- No permissions package. Permissions follow the leja-suite pattern: abilities declared in code (`PermissionCatalogue`), held via `roles` / `permission_role`, resolved by `PermissionRegistry` and cached by `AccessCache`.
- Each user holds one role in their company.
- Users holding `projects.view-all` see every project; everyone else sees only the projects (or sites) they are assigned to.
- There are no per-user money limits. The company's amount bands (D4) are the only limits.

## D10. Payments

One payment per request, for the full approved amount. Partial payments (`partly_paid`) are deferred. A recorded payment can only be corrected by a reversal.

## D11. Advance over-spend

Accepted expenses can never exceed the amount issued. Money an employee spent beyond the advance is claimed through a new financial request.

## D12. Approval chain actors

- The Project Manager step is taken by the project's assigned Project Manager.
- The Finance Manager and Director steps are taken by any company user holding that approval permission.
- The chain is copied onto the request at submission, so later rule changes do not affect requests already in flight.

## D13. Phase 1 scope boundaries

- Expenses are only created by workflows (accepted accountability lines, direct payments, approved write-offs). There is no manual expense entry.
- Supplier balances (invoices − payments) arrive with supplier invoices in Phase 2. Phase 1 supplier profiles show payments and expenses. *Superseded in part by D17: supplier invoices and credit notes were brought forward.*
- Basic reports are on screen with Excel export via `maatwebsite/excel` (v4, approved dependency). PDF export comes later.

## D14. Audit trail

The audit trail uses `williamug/audited`, tenant-stamped with `company_id`, and never pruned (`prune_after_months = null`).

Audit log entries can never be edited or deleted, by anyone or any path:

- The `AuditLog` model throws on update and delete.
- Database triggers reject every `UPDATE` and `DELETE` on `audit_logs`, including raw SQL and database clients.
- In production the application's database user holds only `SELECT, INSERT` on `audit_logs`. Migrations run under a separate deploy user.

## D15. Interface foundations

- **Light and dark themes.** Users choose Light, Dark or System under Your account → Appearance. The design bundle defines light only, so the dark palette is derived from it in `resources/css/app.css` (`.dark` block): same token roles, ink becomes the light text colour, status colours lifted to keep text contrast at least 4.5:1, header kept as the darkest band, signal yellow unchanged. Components use tokens only, never raw colours, so they work in both themes.
- **App shell:** the HANDOFF layout, a 48px ink header with module menu, then a white page header, filter bar and content. Every page is a centred column: 1440px for tables and dashboards, 768px for forms and settings. This replaces the starter kit's sidebar.
- **Pages follow `docs/SiteLedger-design/screens/*.dc.html`.** Where a designed panel, action or tab depends on a module not built yet, it is shown in its place, disabled or with an empty state that says what will appear. Additions beyond the design (D16) go on their own tabs, not into designed pages.
- **Project pages:** Overview follows `ProjectDashboard`. Sites (sites and assigned people) and Contract (D16 terms and guarantees) are tabs.
- **Dropdowns are searchable:** every picker is `SearchableSelect` (a button with a search box at the top of its list), never a native select.
- **Tokens:** defined in `resources/css/app.css` with Tailwind v4 `@theme` (from `docs/SiteLedger-design/tokens`). shadcn-vue's variables point at the same palette, and Tailwind's default spacing scale is kept.
- **Amounts are formatted on the server** by `App\Support\Money::format()` and sent as `{amount, formatted, negative}`. The `Money` component displays them; Vue never calculates with them.
- **Design reference:** `/design` renders the components with the HANDOFF sample data. It is registered in the local environment only.
- There is no public landing page. `/` goes to the dashboard (guests are asked to sign in).

## D16. Contract, income, variations and progress (scope extension)

**Decision (05 Dec 2026):** the project manager's view needs more than cost control. Four areas are added to Phase 1, beyond the PRD:

| | Area | Status |
|---|---|---|
| A | **Contract terms and guarantees** on the project: contract number, type, consultant, VAT basis, retention %, defects liability period, client advance and its recovery %, revised and actual completion dates; bank guarantees and bonds with expiry warnings | Built |
| B | **Client certificates and receipts:** what the client has certified, deducted (retention, advance recovery, other) and paid, including withholding tax | Designed (`DATABASE.md` §3a), awaiting build |
| C | **Variations:** approved variations change the contract value and may extend time, with history | Designed (§3b), awaiting build |
| D | **Progress:** a dated % complete per project or site, compared with budget used and time elapsed | Designed (§3c), awaiting build |

**Boundaries kept with PRD §12:**
- B records certificates and money received. It does not raise invoices, compute VAT returns or post to a ledger.
- D is a single % complete with a note. It is not a schedule: no tasks, dependencies or Gantt charts.

**Rules:**
- **Guarantees are never deleted.** A returned or expired guarantee gets a release date. Guarantees still held and expiring within 30 days are flagged (`ProjectGuarantee::needingAttention()`). Notifications and the dashboard worklist will use the same scope.
- **The end of the defects liability period is derived** from the handover date plus the period. It is not stored.
- **The contract value is the original contract sum.** Once variations exist (C), the current value is the original plus approved variations, worked out like budget positions. The original stays editable until the first variation is approved, then locks.

## D17. Supplier invoices and credit notes brought forward

Decided 06 Dec 2026: supplier invoices and credit notes are built with the Suppliers module rather than in Phase 2, so the supplier list and profile show real balances, overdue amounts, statements and open invoices (designs: `Suppliers`, `SupplierProfile`). Purchase orders and goods received stay in Phase 2.

**Rules:**
- **Balances are derived, never typed:** owed on an invoice = amount − credit notes against it − payments against it. `SupplierPosition` is the one place this is worked out.
- **Append-only.** Invoices and credit notes are never edited or deleted. A wrong invoice is corrected with a credit note against it, up to what is still owed (checked under a row lock).
- An invoice is charged to a project the recorder can see, optionally a site of it, and a cost category. Invoice and credit note numbers are the supplier's own, unique per supplier.
- Overdue = still owed after the due date. Due soon = due within the next 14 days.
- New abilities: `suppliers.record-invoice` and `suppliers.record-credit` (Director and Finance Manager). A switched-off supplier takes no new invoices, but its invoices can still be credited.
- **Not yet:** payments against invoices arrive with the Payments module (module 11), so "Paid" shows "—" and seeded invoices are the unpaid ones. Recording an invoice does not write an expense register row; how invoices, payments and the expense register fit together (so a cost is not counted twice) is settled by D18 (accrual).

## D18. Accounting ledger and financial statements (scope extension)

**Decision (06 Dec 2026):** SiteLedger keeps the company's double-entry books and produces its financial statements, so a contractor does not re-enter everything in a separate accounting package. This goes beyond the PRD's original §12 boundary ("not a complete accounting system"), which is narrowed rather than removed (PRD §5.16, §12). The approach follows leja-suite's ledger (`ACCOUNTING_GUIDE.md` there), cut down to what a contractor needs.

**The ledger follows the records; nobody types journal entries for them.** Payments, supplier invoices and credit notes, advances, accepted accountability lines, cash returns, write-offs, client certificates and receipts, and transfers each post their own journal entry through one `PostingService`, inside the same database transaction as the record. Manual journals exist only for what no record covers (depreciation, accruals, loan interest, corrections between accounts).

**Accrual basis, which settles D17's open question.** A supplier invoice is a project cost when it is recorded: it posts Dr project cost / Cr accounts payable and writes its expense register row then. Paying it posts Dr accounts payable / Cr bank and writes no expense row, so the cost is counted once. A payment to a supplier with no invoice behind it is the cost itself (Dr project cost / Cr bank) and writes the expense row at payment, as D2 already says. *Confirmed 06 Dec 2026.*

**Advances are not costs (PRD §5.12), and the ledger says so.** Money issued: Dr staff advances / Cr bank. Accepted line: Dr project cost / Cr staff advances. Cash returned: Dr bank / Cr staff advances. Write-off: Dr advance write-offs / Cr staff advances. Scenario 3's "800,000, not 1,800,000" holds in the ledger as it does in the expense register.

**Withholding tax reduces the supplier balance by the gross.** On a 500,000 invoice with 6% withheld, the supplier is paid 470,000 and accounts payable falls by 500,000; the 30,000 sits in withholding tax payable until it is remitted.

**Project dimensions on journal lines.** Cost and revenue lines carry `project_id`, `site_id` and `cost_category_id`, so a project's profit and loss is read straight from the ledger. Each cost category maps to one project cost account.

**Rules nobody can override, not even a Director:**
1. Every entry balances (checked on the saved lines, in the transaction).
2. Nothing is posted into a closed period, reversals included.
3. A posted entry is never edited or deleted; it is reversed, and both stay on record.
4. Control accounts (accounts payable and receivable, staff advances, retention, tax) are moved only by their own records, never by a manual journal.
5. Each control account equals its subledger, and each project's ledger cost equals its actual in `ProjectPosition`. A `ledger:check` command and tests verify both.
6. Every entry links back to the record that created it, by that record's reference.

**Where it sits in the build:** ledger foundations (module 10) come before Payments (module 11), so every money record posts from its first day and nothing has to be posted afterwards. Supplier invoices and credit notes already recorded are posted once by a command when the ledger lands. The statements, manual journals, period close and reconciliation come last (module 17), after income (module 16), so the income statement has revenue to show.

**Boundaries:** Uganda shillings only; no payroll, tax filing, bank feeds, fixed asset register, inventory valuation or consolidation. VAT and withholding tax figures are reported, not filed.

**Default chart of accounts (confirmed 06 Dec 2026).** Every company starts with the accounts common to construction companies below, and Finance can add as many more as it needs, rename any account and switch off the ones it doesn't use. Codes are four digits: the first digit is the type, the second the group. System accounts (marked ●) are what posting relies on: they can be renamed but not switched off. Control accounts (marked ◆) are moved only by their own records.

| Code | Account | | Code | Account |
|---|---|---|---|---|
| **1 Assets** | | | **4 Income** | |
| 1110 | Bank ● | | 4110 | Contract revenue ● |
| 1120 | Petty cash ● | | 4120 | Other income |
| 1130 | Mobile money ● | | 4130 | Interest income |
| 1210 | Accounts receivable: clients ●◆ | | **5 Project costs** | |
| 1220 | Retention receivable ●◆ | | 5110 | Cement & construction materials ● |
| 1230 | Staff advances ●◆ | | 5120 | Steel & reinforcement ● |
| 1240 | Supplier prepayments | | 5130 | Labour ● |
| 1250 | Withholding tax recoverable ●◆ | | 5140 | Transportation ● |
| 1260 | VAT recoverable ●◆ | | 5150 | Equipment hire ● |
| 1510 | Plant and machinery | | 5160 | Subcontractors ● |
| 1520 | Motor vehicles | | 5170 | Fuel ● |
| 1530 | Office equipment | | 5180 | Site administration ● |
| 1590 | Accumulated depreciation | | 5190 | Professional services ● |
| **2 Liabilities** | | | 5199 | Miscellaneous ● |
| 2110 | Accounts payable: suppliers ●◆ | | **6 Overheads** | |
| 2120 | Retention payable: subcontractors ●◆ | | 6110 | Head office salaries |
| 2130 | Client advances received ●◆ | | 6120 | Office rent |
| 2140 | Accrued expenses | | 6130 | Utilities and communication |
| 2210 | VAT payable ●◆ | | 6140 | Bank charges ● |
| 2220 | Withholding tax payable ●◆ | | 6150 | Advance write-offs ● |
| 2230 | PAYE payable | | 6160 | Depreciation |
| 2240 | NSSF payable | | 6170 | Insurance, bonds and guarantee fees |
| 2310 | Loans | | 6180 | Audit and legal fees |
| **3 Equity** | | | 6190 | Interest on loans |
| 3110 | Owner's capital | | | |
| 3120 | Retained earnings ● | | | |
| 3130 | Opening balance equity ● | | | |

The project cost accounts (51xx) match the default cost categories one for one. When a company adds a cost category, a new 51xx account is created for it, or Finance points the category at an existing cost account. Overheads (6xxx) are head office costs and carry no project.

**Screens (decided 06 Dec 2026).** The design bundle has no accounting screens, so they are designed from the existing design: the same shell, `PageHeader` with tabs, `FilterBar` with Reset, `StatementStrip`, `LedgerTable` with totals, `Panel`, `Money`, `StatusLabel` and dialogs for short forms. The statements follow the `Reports` screen's layout (filters, a printable report body, Excel and PDF export). Accounting gets its own sidebar entry, visible to Finance, the Director and the Auditor.

## D19. Foundations before features

**Decision (06 Dec 2026):** users, roles and permissions, company settings, the audit trail, and notifications and attachments are built before the money modules (roadmap modules 5–8), not after them as first planned. Every module from financial requests onwards is then guarded, audited and able to notify from its first commit, instead of having those added and checked afterwards.

**Access (after leja-suite `ACCESS_CONTROL.md` and rentium `ARCHITECTURE.md` §4.4):**
- Abilities stay declared in code (`PermissionCatalogue`); roles belong to the company and are edited on the Users & roles screen. The Director role always holds every ability, so an ability added in a later release is the Director's at once and nobody else's until the company gives it out.
- Deny by default. Every signed-in route names a catalogue ability or is a listed exemption, and the catalogue lists only abilities something checks. Tests hold both directions, so a new page or a stray ability fails the build.
- What the system refuses, whoever asks: losing the last active Director, switching yourself off or changing your own role, adding an ability to a role you don't hold yourself, and handing out another company's roles, projects or sites. People are switched off, never deleted.
- **Who gives which role (decided 06 Dec 2026).** Anyone who manages users, Administrators included, may give any role except the Director's. Only a Director gives the Director role or edits or switches off a Director, since a role that grants everything would let whoever manages users take the company over.
- The screen offers only what the person may do. Hiding is honesty, not security: every action is still authorised on the server.
- **Roles are editable (decided 06 Dec 2026).** The Users & roles screen keeps the design's summary of what each role can do, and adds a role editor: tick abilities per role, and add the company's own roles (such as Site Supervisor or Finance · Accountant). System roles keep their names and can't be deleted; a role someone holds can't be deleted.
- **User management is its own module (decided 06 Dec 2026).** Instead of the design's "Users & roles" settings tab, User management has its own header entry and a sidebar with two sections: **Users** (people, their roles and projects, invitations) and **Roles & permissions** (every role with its people and permission count, the "What each role can do" table, and the role editor where permissions are ticked by module). Seeing it needs `users.view`; changing roles needs `roles.manage`. Changes to a role's permissions are audited by permission name, with before and after lists.
- **Invitations are by email only for now (decided 06 Dec 2026).** An invited person gets an emailed link, chooses a password and signs in with email and password. The design's "email or Ugandan mobile number" invitation and phone sign-in wait for an SMS provider; until then a phone number is a contact detail only.

**Audit (williamug/audited):**
- Every model uses `Auditable`, or carries a documented reason it doesn't. The usual reason is an append-only record that writes its own `AuditTrail` entry. A coverage test enforces this, as `CompanyScopeCoverageTest` does for tenancy.
- The model stub includes `BelongsToCompany` and `Auditable`, so a generated model starts scoped and audited.
- The log is append-only (D14), never holds sensitive values, and keeps entries for at least five years.

## D20. A sidebar for every module with more than one section

**Decision (06 Dec 2026):** a module with more than one section shows those sections in a **sidebar** to the left of the page content, not as tabs in the page header. The header keeps the module's name, its intro line and its actions. User management (Users; Roles & permissions) and Company settings (Company & financial set-up; Approval rules & policies; Cost categories; Notification defaults) are the first two; every module added from now on follows the same rule.

- **Sidebar for sections, tabs for one record.** The sidebar lists the parts of a module, the places you go. Tabs stay for the views of one record: a project's Overview, Budget, Sites and Contract; a supplier's Profile and Invoices. A list with status tabs (`ProjectsList`) keeps them too.
- **One component.** Pages use `ModuleShell` (`resources/js/components/ModuleShell.vue`) with the module's sections from a function in `resources/js/lib/` (`companySettingsSections()`, `userManagementSections()`). A section has a title, an optional one-line hint saying what it holds, and its link.
- **Look.** 224px wide (`md:w-56`), sticky at the top. The current section has a 2px ink rule on its left and the surface background; the others are `ink-2` and take the hover tint. Below 768px the sidebar becomes a row of links above the content, with the rule underneath.
- **Sections that wait for a module** are shown disabled, saying when they arrive (D15), like Notification defaults.
- **Only the sections someone may open are offered**, gated on the same ability as the page.

This changes the design bundle, whose `CompanySettings`, `ApprovalRules` and `UsersRoles` screens show the sections as header tabs. `HANDOFF.md` carries the rule as an addendum.
