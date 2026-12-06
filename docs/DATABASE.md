# SiteLedger — Phase 1 Database Design

Status: **Draft for review** · 05 Dec 2026
Inputs: PRD v1.0, `DECISIONS.md` (D0–D14), `SiteLedger-design/HANDOFF.md`, patterns borrowed from leja-suite.

PRD §10.2 requires the database to be documented before implementation. This covers the Phase 1 MVP only. Phase 2 (procurement, inventory) and Phase 3 (labour, subcontractors) tables are out of scope, but the design leaves room for them (§9).

---

## 1. Principles

1. **Every tenant table has `company_id`.** Its model uses the `BelongsToCompany` trait (a global scope plus stamping on create). A coverage test fails the build when a table has `company_id` and its model doesn't use the trait. *(Borrowed from leja: `BelongsToBusiness`, `BusinessContext`, `BusinessScopeCoverageTest`.)*
2. **Money is `DECIMAL(18,2)`** (D1). Arithmetic goes through `App\Support\Money`, a port of leja's BCMath value object. Values are stored with `Money::toDecimal(2)` and cast with `decimal:2`, so a PHP float never touches money.
3. **Documents state facts. Positions are derived.** A request stores its requested and approved amounts. A payment stores what was paid. No table stores "project actual" or "advance outstanding". Those are summed from records by one service (§7). *(Borrowed from leja: `LedgerService` as the single source of figures.)*
4. **Financial records are append-only once they take effect.** Payments, returns, write-offs, accepted expense lines and expense register rows are never updated or deleted. A correction is a reversing row that points at the original. Drafts can be edited. Submitted documents can only be cancelled, never deleted. *(Borrowed from leja: `PostingGuard::assertEditable/assertDeletable`.)*
5. **Approval and payment are separate tables and separate status columns** (PRD rules 5 and 6).
6. **Statuses are string columns backed by PHP enums,** not MySQL `ENUM`, so adding a state doesn't need a table rebuild.
7. **No soft deletes on financial tables.** Master data (users, suppliers, sites) is switched off with `is_active` instead, so history keeps its references.
8. **Every composite index leads with `company_id`.** The tenant scope adds `company_id = ?` to every query.

---

## 2. Tenancy and access

### `companies`
| column | type | notes |
|---|---|---|
| id | bigint PK | |
| name, legal_name | string | |
| tin | string(20) null | URA TIN |
| phone | string(20) null | stored as E.164 `+2567…` |
| email, address | null | |
| logo_path | string null | |
| currency | char(3) | default `UGX` |
| timezone | string | default `Africa/Kampala` |
| date_format | string(20) | default `d M Y`; also `d/m/Y` or `Y-m-d` |
| show_decimals | bool | default false: whole amounts show without `.00` (cents always show when present) |
| negative_in_brackets | bool | default true: `(40,500,000)` rather than `-40,500,000` |
| fiscal_year_start_month | tinyint | default 7 (Uganda's FY starts 1 July) |
| accountability_days | smallint | default 7 (D8) |
| budget_alert_percent | decimal(5,2) | default 90.00 (HANDOFF "Above 90%") |
| allow_self_approval | bool | default false; the PRD §5.5 exception policy. Not shown in the UI in the MVP |
| is_active | bool | |
| timestamps | | |

Companies are created by a platform administrator only (D7). Their own users edit everything else on Company & financial set-up (module 6). `MoneyDisplay`, bound per request by `ApplyCompanyPreferences`, makes `Money::format()` follow the two display columns; `Company::formatDate()` follows `date_format`. The logo lives on the private `local` disk under `companies/{id}/` and is served through a controller.

### `payment_methods` (module 6)
`id`, `company_id`, `name` (60, unique per company), `reference_label` (what a payment by it asks for: Transaction ID, Cheque number), `is_active`, `sort_order`, timestamps. Index (`company_id`, `is_active`, `sort_order`).
Every company starts with MTN Mobile Money, Airtel Money, Bank transfer (EFT / RTGS), Cheque and Cash (`PaymentMethodProvisioningService`). Switched off, never deleted: payments (module 11) will refer to them.

### `users` (alters the starter table)
Adds: `company_id` FK null (null only for platform admins; `restrictOnDelete`), `role_id` FK null, `phone`, `job_title`, `is_active` bool default true, `is_platform_admin` bool default false.
**As built (module 5):** also `last_active_at` (written straight to the table at most once a minute, so it stays out of the audit trail), and `role_id` restricts deletes: deleting a role someone holds would silently strip their access. A switched-off user is refused at sign-in and signed out on their next click (`EnsureUserIsActive`).
Each user belongs to exactly one company (D7), so this is a column, not leja's `business_user` pivot. `User` does not use `BelongsToCompany`, because the auth guard loads the user before a company is known and `CompanyContext` reads that user. Company user lists use `User::inCompany()`. If multi-company users arrive later, `company_id` and `role_id` move into a pivot and `CompanyContext` resolves from it, which is the leja shape.

### `permissions` · `roles` · `permission_role`
These follow leja exactly, with no `spatie/laravel-permission`:

- `permissions`: `name` unique (`requests.approve`), `module`, `verb`, `description`. Seeded from `PermissionCatalogue`.
- `roles`: `company_id`, `name` (unique per company), `description`, `is_system`, `grants_everything`, `is_active`. `grants_everything` marks the Director: `PermissionRegistry` gives it every catalogue ability, including ones added later, and `RoleService` refuses to edit it. Provisioning creates missing system roles and never reverts a company's edits to them (D19).
- `permission_role`: PK (`role_id`, `permission_id`).

At runtime, abilities are defined **from code** (`PermissionCatalogue::names()` → `Gate::define`). The database only records who holds what. That means no query when the app boots, migrations and tests work on an empty database, and a `RoutePermissionCoverageTest` catches routes guarded by an ability nobody declared. `PermissionRegistry` resolves user → role → permissions with one query, cached per company by `AccessCache`, which invalidates by bumping a version number. Deactivated users get no abilities. There is no `Gate::before` bypass at all: platform admins belong to no company, hold no business abilities (PRD §4.8), and tenant queries return nothing for them. Platform abilities will be separate gates.

### `user_invitations` (D19)
`id`, `company_id`, `name`, `email`, `role_id` (restrict), `assignments` (json: `[{project_id, site_id}]`), `token_hash` (sha256 of the emailed token, unique), `expires_at` (7 days), `invited_by`, `sent_at`, `accepted_at`, `user_id` (the account it created), `cancelled_at`, timestamps. Index (`company_id`, `email`).
Only the hash is stored. Resending replaces the token, so the old link stops working; accepting creates the user with the role and assignments, once. Cancelled, never deleted. `UserService` is the only writer. Anyone with `users.invite` may invite into any active role except the Director's (`grants_everything`), which only a Director gives or manages (D19).

**Catalogue (Phase 1).** The verbs are the business's own verbs, not CRUD:

| module | verbs |
|---|---|
| dashboard | view |
| projects | view, view-all, create, edit, assign |
| sites | view, create, edit |
| budgets | view, propose, approve |
| requests | view, create, approve, approve-finance, approve-director, cancel-any |
| payments | view, record, reverse |
| advances | view, review, receive-return, write-off, approve-write-off, extend-due, close |
| expenses | view, reverse |
| suppliers | view, create, edit, view-bank-details |
| reports | view, export |
| audit | view |
| users | view, invite, edit |
| roles | manage |
| settings | manage (company profile, approval rules) |

**Seeded system roles:** Director, Finance Manager, Project Manager, Site Manager, Auditor (every `view` verb plus `reports.export`, nothing else), Administrator (users, roles and settings only, with no approval or payment verbs, per PRD §4.8). Procurement Officer and Storekeeper are seeded in Phase 2, when their modules exist.

### `project_assignments`
| column | type | notes |
|---|---|---|
| id, company_id | | |
| project_id | FK | |
| site_id | FK null | null means the whole project |
| user_id | FK | |
| assigned_by | FK users | |
| timestamps | | unique (`project_id`, `site_id`, `user_id`); index (`company_id`, `user_id`) |

**Duplicate guard:** the unique index does not catch two whole-project rows for the same person, because the databases treat each NULL `site_id` as distinct. `ProjectService::assign()` checks for an existing row first, so assigning twice changes nothing.

**Project access rule:** a user who holds `projects.view-all` sees every project in the company. Everyone else sees only projects they are assigned to. A site-level assignment limits them to that site. This is a query scope (`Project::visibleTo($user)`) used by policies, not a global scope, so reports and services ask for it explicitly. Policies check **both** the ability and the scope, which covers PRD §15.4 and Scenario 6.

---

## 3. Projects, sites, categories

### `projects`
`id`, `company_id`, `reference` (`PRJ-0012`, unique per company), `name`, `client_name`, `description` text, `location`, `contract_value` decimal(18,2) null, `start_date`, `expected_completion_date`, `project_manager_id` FK users, `status` (draft, planning, active, on_hold, completed, cancelled), `created_by`, timestamps.
Index: (`company_id`, `status`).
The approved budget is **not** a column here. It comes from the latest approved revision (§4).

### `sites`
`id`, `company_id`, `project_id`, `reference` (`PRJ-0012-S02`, unique per company, numbered within the project), `code` (the short name used on site, e.g. `B1`; unique per project, shown as "B1 · Main block"), `name`, `location`, `site_manager_id` FK users null, `status` (active, on_hold, closed), timestamps.
There is no `is_active`: a closed site keeps its history and takes no new requests, so `status` already says it.
Index: (`company_id`, `project_id`).
A site's project manager comes from its project, so it isn't stored twice.

### `cost_categories`
`id`, `company_id`, `code` (e.g. `MAT`), `name`, `is_system` bool, `is_active`, `sort_order`, timestamps. Unique (`company_id`, `code`) and (`company_id`, `name`).
Managed under Company settings by holders of `settings.manage`. Categories are switched off, never deleted (the model refuses deletes).
Seeded per company with the PRD §5.4 list plus the system category **Written-off advances** (`WOA`, `is_system`), which can't be renamed, deactivated or chosen by users (D6). One shared list serves budgets, requests and expense lines, so every figure rolls up along the same axis.

---

### `projects`: contract terms (D16 A)
Added: `contract_number`, `consultant_name`, `contract_type` (lump_sum, measured, design_build, cost_plus), `contract_value_includes_vat` bool, `retention_percent` decimal(5,2), `defects_liability_months`, `advance_payment_amount` decimal(18,2), `advance_recovery_percent` decimal(5,2), `revised_completion_date`, `actual_completion_date`.
Derived, not stored: target completion (revised, otherwise expected) and the end of the defects liability period (handover plus the period).

### `project_guarantees` (D16 A)
`id`, `company_id`, `project_id`, `type` (performance_bond, advance_payment_guarantee, retention_bond, bid_security, other), `reference`, `issuer`, `amount` decimal(18,2), `issued_on`, `expires_on`, `released_on` null, timestamps.
Index (`company_id`, `expires_on`) for the expiry worklist. Never deleted: a returned guarantee gets `released_on`.

---

## 3a. Client certificates and receipts (D16 B) · *designed, not built*

### `client_certificates`
| column | type | notes |
|---|---|---|
| id, company_id, project_id | | |
| reference | string | `PRJ-0001-IPC03`, numbered within the project |
| kind | string | interim, final, retention_release |
| client_reference | string null | the certificate number the consultant issued |
| period_end | date | work measured up to this date |
| gross_to_date | decimal(18,2) | cumulative value of work certified, as stated on the certificate |
| gross_this_certificate | decimal(18,2) | as stated; checked against the previous certificate's `gross_to_date` |
| retention_deducted | decimal(18,2) | negative on a retention release |
| advance_recovered | decimal(18,2) | |
| other_deductions | decimal(18,2) | e.g. liquidated damages, with `other_deductions_note` |
| vat_amount | decimal(18,2) | as stated |
| net_certified | decimal(18,2) | gross − retention − advance − other + VAT; validated on entry |
| certified_on | date null | |
| status | string | draft, submitted, certified, cancelled |
| created_by, timestamps | | |

### `client_receipts`
`id`, `company_id`, `client_certificate_id`, `amount_received` decimal(18,2), `withholding_tax` decimal(18,2) (government clients deduct 6%), `received_on`, `reference`, `recorded_by`, `reversal_of_id` null, timestamps. Append-only: a mistake is corrected by a reversing row, like payments (§1, principle 4).

**Derived per project:** certified to date, received to date (net of reversals), owed by the client, retention held by the client, advance still to be recovered, and margin (certified against actual cost, §7).

**Permissions (new module `income`):** `view`, `record` (draft and submit certificates), `certify` (mark certified), `receive` (record receipts). Director gets all. Finance Manager gets view, certify and receive. Project Manager gets view and record. Auditor gets view.

## 3b. Variations (D16 C) · *designed, not built*

### `variations`
`id`, `company_id`, `project_id`, `reference` (`PRJ-0001-VO02`), `title`, `description`, `amount` decimal(18,2) (signed: an omission is negative), `time_extension_days` null, `instructed_by` (client or consultant), `instruction_reference`, `instructed_on`, `status` (draft, submitted, approved, rejected, cancelled), `approved_by` FK users null, `approved_at`, `client_approval_reference`, `created_by`, timestamps.

**Rules:**
- The current contract value is `projects.contract_value` plus the approved variations. It is derived, not stored.
- Approving a variation with a time extension proposes a new revised completion date, which the approver confirms.
- The budgets module offers "revise budget for this variation", so cost and income move together.

**Permissions (new module `variations`):** `view`, `propose`, `approve`. Director gets all. Project Manager gets view and propose. Finance Manager and Auditor get view.

## 3c. Progress (D16 D) · *designed, not built*

### `progress_updates`
`id`, `company_id`, `project_id`, `site_id` null (null means the whole project), `as_of` date, `percent_complete` decimal(5,2), `note` text, `reported_by`, timestamps. Unique (`project_id`, `site_id`, `as_of`). Updates are never edited: a correction is a later update.

**Shown together on the project page:**
- % complete (latest update)
- % of revised budget used (§7)
- % of contract time elapsed (start date to target completion)

"Spent 70%, built 50%" is the warning sign.

**Permission:** `progress.report`, given to Project Manager (whole project and any site) and Site Manager (their sites only). Viewing uses `projects.view`.

---

## 4. Budgets (D5)

### `budget_revisions`
| column | type | notes |
|---|---|---|
| id, company_id, project_id | | |
| reference | string | `REV-0012-00` is the original, then `-01`, `-02` and so on |
| revision_number | smallint | unique (`project_id`, `revision_number`) |
| status | string | draft, submitted, approved, rejected |
| reason | text | required from revision 1 onwards |
| total_amount | decimal(18,2) | sum of the lines, enforced on save; the document's own figure |
| proposed_by, submitted_at | | Project Manager |
| decided_by, decided_at, decision_comment | | Director; a comment is required on rejection |
| timestamps | | |

### `budget_revision_lines`
`id`, `budget_revision_id`, `cost_category_id`, `amount` decimal(18,2), `note` null. Unique (`budget_revision_id`, `cost_category_id`).

### `budget_revision_site_allocations`
`id`, `budget_revision_id`, `site_id`, `amount` decimal(18,2). Unique (`budget_revision_id`, `site_id`).

**Each revision is a full snapshot, not a delta.** Original budget = the first approved revision (normally revision 0; if revision 0 is rejected, the next approved one). Revised budget = the highest approved revision. History is the list of revisions, and nothing is ever overwritten. Site allocations belong to the revision, so changing them also carries an author, reason and approver, and the check "allocations ≤ total" (D5) runs against figures from the same revision. Only one revision per project can be in draft or submitted at a time.

**As built (`BudgetService`):**
- A new draft copies the lines and site allocations of the budget in force. Lines and allocations of zero are not stored.
- `revision_number` is the project's highest number + 1, taken under a lock on the project row, which also enforces the one-in-progress rule. A rejected revision keeps its number, so references stay gapless. The reference is built from it (`REV-0012-02`); it does not use `reference_sequences`.
- The reason is entered when the draft is submitted. It is optional for the original budget and required for every later revision.
- Nobody decides a revision they proposed (the same separation of duties as requests). Approving or rejecting re-reads the revision under a row lock, so it cannot be decided twice.
- `budget_revision_lines` and `budget_revision_site_allocations` carry no `company_id`; they are reached only through their revision. Neither is ever edited once the revision leaves draft.
- Until the expense register and the request and advance modules exist, `ProjectPosition` returns actual and committed as null ("not tracked yet", shown as "—"), not zero.

---

## 5. Requests and approvals (D2, D4)

### `approval_rules` · `approval_rule_steps`
- `approval_rules`: `company_id`, `min_amount` decimal(18,2), `max_amount` decimal(18,2) null (open-ended), timestamps. Unique (`company_id`, `min_amount`). Bands must not overlap or leave gaps. The settings service validates this.
- `approval_rule_steps`: `approval_rule_id` (cascade), `position`, `stage` (project_manager, finance_manager, director). Unique (`approval_rule_id`, `position`) and (`approval_rule_id`, `stage`).

Seeded with the D4 defaults for every new company (`CompanyProvisioningService`).

**As built (module 4):**
- No `is_active`: the tiers are saved as a whole set and replaced on each save. Requests copy their chain when submitted (D12), so replacing rules never touches a request in flight.
- People enter each tier's upper limit in whole shillings; the lower limit is the previous limit + 1 and the last tier has no limit, so gaps and overlaps can't be entered. `ApprovalRuleService::chainFor()` picks the first tier whose limit the amount does not exceed.
- Steps always run Project Manager → Finance Manager → Director; a tier uses any of them, in that order.
- Each change is audited in plain words ("Tier 2 limit changed from 3,000,000 to 5,000,000") with the tag `area: approval-rules`, which the page's change history reads back.
- `companies` gained `accountability_reminder_days` (default 2) and `overdue_advance_policy` (`warn` or `block`, default `warn`), shown on the same page with `accountability_days` and `budget_alert_percent`.

### `financial_requests`
| column | type | notes |
|---|---|---|
| id, company_id | | |
| reference | string | `FR-2026-0418`, unique per company |
| project_id, site_id (null) | FK | |
| requested_by | FK users | |
| payee_type | string | staff, supplier (D2) |
| payee_user_id | FK users null | staff advances; defaults to the requester |
| supplier_id | FK null | direct payments |
| payee_name | string null | one-off payee with no supplier record |
| cost_category_id | FK | cannot be the system `WOA` category |
| description | text | |
| requested_amount | decimal(18,2) | fixed once submitted |
| approved_amount | decimal(18,2) null | set by approval; never more than requested (D4) |
| required_date | date null | |
| approval_status | string | draft, submitted, under_review, returned, approved, partially_approved, rejected, cancelled |
| payment_status | string | unpaid, paid |
| current_round | smallint | +1 on each resubmission after a return |
| submitted_at, decided_at | | |
| cancelled_by, cancelled_at, cancel_reason | | |
| timestamps | | |

Indexes: (`company_id`, `approval_status`, `payment_status`), (`company_id`, `project_id`), (`company_id`, `requested_by`).

### `financial_request_lines` (optional breakdown)
`id`, `financial_request_id`, `description`, `quantity` decimal(12,3) null, `unit` null, `unit_price` decimal(18,2) null, `amount` decimal(18,2), `sort_order`. If there are lines, they must add up to `requested_amount`.

### `request_approval_steps`
| column | type | notes |
|---|---|---|
| id, financial_request_id | | |
| round, position | smallint | unique (`financial_request_id`, `round`, `position`) |
| stage | string | project_manager, finance_manager, director |
| status | string | waiting, pending, approved, reduced, returned, rejected, skipped |
| acted_by, acted_at | | |
| amount_before, amount_after | decimal(18,2) null | recorded when an approver reduces the amount |
| comment | text null | required for reduced, returned or rejected (D4) |
| skip_reason | string null | e.g. `requester_holds_stage` |

**At submission, the chain is copied from the matching rule into this table.** Editing the rules later doesn't change requests already in flight. If the requester holds a stage (they are the project's PM, or hold `approve-finance` or `approve-director`), that step is written as `skipped` (D4).
Who may act on a `pending` step:
- `project_manager` stage: the project's `project_manager_id` **and** holds `requests.approve`.
- `finance_manager` stage: holds `requests.approve-finance`.
- `director` stage: holds `requests.approve-director`.

In every case the actor is not `requested_by`. The "Waiting for me" list is built from this same rule. When a request is returned, the requester edits it and resubmits, which opens a new round. Earlier rounds stay as history (Scenario 4).

---

## 6. Money out, advances, accountability (D2, D3, D6, D8)

### `payments`
| column | type | notes |
|---|---|---|
| id, company_id | | |
| reference | string | `PAY-2026-1187` |
| financial_request_id | FK | |
| project_id, site_id | FK | copied from the request so reports don't need a join |
| amount | decimal(18,2) | must equal `approved_amount` in the MVP (D10) |
| paid_on | date | |
| method | string | cash, bank_transfer, mobile_money, cheque |
| method_reference | string null | bank or MoMo transaction ID |
| supplier_invoice_number | string null | direct payments (D2) |
| recorded_by | FK users | must not be the requester |
| reverses_payment_id | FK payments null | a reversal row has a negative amount |
| notes | text null | |
| created_at | | no `updated_at`, because the table is append-only |

Duplicate payments (PRD §9.3) are blocked in the payment service. It locks the request row (`lockForUpdate`) and refuses unless `payment_status = unpaid`, so a double-click waits and then fails cleanly. MySQL has no partial unique indexes, and a reversed payment has to be payable again, so a plain unique key on `financial_request_id` wouldn't work. `advances.payment_id` and the `expenses` source key are unique, which stops anything downstream from being created twice.
Effect: `payee_type = staff` opens an advance. `payee_type = supplier` writes an expense register row (§6.6).

### `advances`
| column | type | notes |
|---|---|---|
| id, company_id | | |
| reference | string | `ADV-2026-0231` |
| employee_id | FK users | |
| project_id, site_id | FK | |
| financial_request_id, payment_id | FK | `payment_id` unique |
| amount_issued | decimal(18,2) | copied from the payment, never changed |
| issued_on | date | |
| due_on | date | `issued_on + company.accountability_days`. Finance can change it (`advances.extend-due`), and the change is audited |
| status | string | open, in_review, balance_due, closed |
| closed_by, closed_at | | |
| timestamps | | |

Index: (`company_id`, `status`, `due_on`), (`company_id`, `employee_id`).
**Overdue** and **partly accounted** are worked out when shown, not stored. Overdue means `due_on < today` and the advance isn't closed. Partly accounted means some lines were accepted but not all of the money is covered. That keeps the stored status from going stale overnight.

### `advance_expense_lines` (accountability)
| column | type | notes |
|---|---|---|
| id, company_id, advance_id | | |
| expense_date | date | |
| cost_category_id | FK | not `WOA` |
| description | string | |
| amount | decimal(18,2) | |
| supplier_id | FK null / `payee_name` string null | |
| status | string | pending, accepted, returned, rejected |
| submitted_by, submitted_at | | |
| reviewed_by, reviewed_at, review_comment | | a comment is required for returned or rejected; the reviewer must not be the employee |
| supersedes_line_id | FK self null | the corrected copy of a returned line |
| timestamps | | |

Nothing on a line can be edited once it's submitted. A returned line stays as it was, and the employee submits a new line that points back at it (Scenario 4: the original review history remains). Accepting a line writes an expense register row in the same transaction.
**Guard:** accepted lines + returns + approved write-offs can never add up to more than `amount_issued` (D11).

### `advance_returns`
`id`, `company_id`, `reference` (`RCV-2026-0088`), `advance_id`, `amount`, `received_on`, `method`, `method_reference`, `received_by` FK users, `notes`, `created_at`. Append-only.

### `advance_write_offs`
`id`, `company_id`, `advance_id`, `amount`, `reason` text (required), `requested_by`, `status` (pending, approved, rejected), `decided_by` (holds `advances.approve-write-off`, and is not the employee or the requester), `decided_at`, `decision_comment`, timestamps.
Approval writes an expense register row under `WOA` (D6).

### `expenses`: the expense register
| column | type | notes |
|---|---|---|
| id, company_id | | |
| reference | string | `EXP-2026-…` |
| project_id, site_id, cost_category_id | FK | |
| amount | decimal(18,2) | signed; a reversal is negative |
| expense_date | date | |
| description | string | |
| supplier_id, payee_name | null | |
| responsible_user_id | FK users | |
| source_type, source_id | morph | `advance_expense_line`, `payment`, `advance_write_off` |
| entry_type | string | recognition, reversal |
| reverses_expense_id | FK self null | |
| recorded_by | FK users | |
| created_at | | append-only |

**Unique (`source_type`, `source_id`, `entry_type`).** The database itself refuses to record a source twice, which covers PRD rule 10 and Scenario 3. There's no form for typing in an expense by hand. Every row comes from a workflow (PRD §5.7: "linked to its originating workflow").
Indexes: (`company_id`, `project_id`, `expense_date`), (`company_id`, `project_id`, `cost_category_id`), (`company_id`, `supplier_id`).

---

## 7. How figures are derived (`ProjectPosition`)

One service, `App\Services\Reporting\ProjectPosition`, is the only place these figures are calculated. The dashboards, the budget page, the request "budget check" and the reports all read from it. *(This is leja's `LedgerService` principle: if a number changes, it changes in one place, and two screens can never disagree.)*

| figure | derivation |
|---|---|
| Original budget | revision 0 `total_amount` |
| Revised budget | latest approved revision `total_amount` (per category: its lines) |
| **Actual** | `SUM(expenses.amount)` for the project |
| Committed: approved, unpaid | `SUM(approved_amount)` of requests with status approved or partially approved and payment unpaid |
| Committed: with staff | for advances not closed: `amount_issued − accepted lines − returns − approved write-offs` |
| **Committed** | the two lines above added together (D3) |
| Remaining | revised − actual − committed |
| Health | `(actual + committed) ÷ revised`, compared with `company.budget_alert_percent` and 100% |
| Advance outstanding | issued − accepted − returned − written off |
| Advance submitted (pending) | `SUM` of pending lines |

Scenario 3 check: UGX 1,000,000 issued, 800,000 accepted, 200,000 returned. That gives actual 800,000 and with-staff 0. The payment itself never reaches `expenses`, because only accepted lines do, so nothing is counted twice.

Each figure is one grouped query per table. The service gives back strings at scale 2 and never rounds part-way through a calculation. Dashboards that show many projects use grouped `whereIn` queries, not one query per project. The same service will later add Phase 2 commitments (purchase orders not yet invoiced) without any report changing.

---

## 7a. Ledger (D18) · *designed, not built*

The double-entry books behind every money record (PRD §5.16). Built in module 10 (ledger foundations), read by the statements in module 17. Amounts are DECIMAL(18,2) in UGX.

### `accounts`
Seeded per company with the default chart in D18; Finance adds more.

`id`, `company_id`, `code` (e.g. `1110`, unique per company), `name`, `type` (asset, liability, equity, income, expense), `group` (current assets, project costs, overheads …), `parent_id` (nullable), `control` (nullable: `payables`, `receivables`, `staff_advances`, `retention_receivable`, `retention_payable`, `wht_payable`, `wht_recoverable`, `vat_payable`, `vat_recoverable`), `is_system` (seeded, can't be switched off), `is_active`, timestamps. Unique (`company_id`, `code`).
The normal balance comes from `type`, never stored. Only accounts without children take entries. An account with entries is switched off, never deleted. A control account takes entries only from its own records.

### `cost_categories.account_id`
New column: the project cost account each category posts to. Required once the ledger lands; seeded for the default categories.

### `money_accounts`
`id`, `company_id`, `account_id` (one ledger account each, unique), `kind` (bank, cash, mobile_money), `name`, `bank_name`, `account_number`, `site_id` (nullable: petty cash held at a site), `is_active`, timestamps.
The balance is the ledger balance of `account_id`, never stored. An opening balance posts Dr money account / Cr opening balance equity.

### `fiscal_years` and `accounting_periods`
`fiscal_years`: `id`, `company_id`, `starts_on`, `ends_on`, `closed_at`, `closed_by`, `closing_entry_id`.
`accounting_periods`: `id`, `company_id`, `fiscal_year_id`, `starts_on`, `ends_on`, `closed_at`, `closed_by`. Unique (`company_id`, `starts_on`).
Every entry date must fall in an open period. The first year is opened from `companies.fiscal_year_start_month`.

### `journal_entries`
`id`, `company_id`, `reference` (`JE-2026-0001`, from `ReferenceGenerator`), `entry_date`, `accounting_period_id`, `description`, `source_type`, `source_id` (the payment, invoice, accountability line … that posted it; null for a manual journal), `kind` (automatic, manual, reversal, opening, closing), `reverses_id` (nullable), `status` (draft and posted for manual journals; automatic entries are posted at once), `prepared_by`, `posted_by`, `posted_at`, `created_at`. Index (`company_id`, `entry_date`), (`source_type`, `source_id`).
Append-only once posted (the model refuses updates and deletes; corrections are reversals).

### `journal_lines`
`id`, `company_id`, `journal_entry_id`, `account_id`, `debit`, `credit` (one of them zero), `project_id`, `site_id`, `cost_category_id` (all nullable; required on project cost and revenue lines), `supplier_id`, `user_id` (the employee, on staff advance lines), `memo`. Index (`company_id`, `account_id`), (`company_id`, `project_id`, `account_id`).
Append-only.

### How it fits the rest
- `PostingService::post(source, lines)` is the only writer. It checks the lines balance, the period is open and the accounts are postable, then saves the entry in the caller's transaction and checks the saved lines balance again.
- Figures come from one reader, `LedgerPosition` (leja's `LedgerService`): balances, movements and lines per account, with the same filters for every statement, so the trial balance, income statement and balance sheet can't disagree.
- `ledger:check` compares each control account with its subledger (`SupplierPosition` for payables, advances outstanding for staff advances, certificates less receipts for receivables) and each project's cost accounts with `ProjectPosition` actual.

---

## 8. Cross-cutting tables

### `reference_sequences`
`company_id`, `key` (`FR-2026`, `PAY-2026`, `PRJ`), `last_number` int. PK (`company_id`, `key`).
`ReferenceGenerator::next()` locks the single counter row (`lockForUpdate`, inside the caller's transaction) and increments it. This changes leja's `DocumentNumberGenerator`, which scans the existing rows for the highest number. A counter row is cheaper, still works when no rows exist yet, and can't hand out the same number twice under concurrency. References are assigned when a record is **created**, drafts included. Drafts are cancelled, never deleted, so there are no gaps for an auditor to question.

### `attachments`
`id`, `company_id`, `attachable_type`, `attachable_id` (requests, request lines, payments, expense lines, returns, projects, suppliers), `kind` (receipt, invoice, quotation, photo, contract, other), `disk`, `path`, `original_name`, `mime_type`, `size_bytes`, `sha256`, `uploaded_by`, `created_at`.
Files live on a private disk and are served through a controller that checks the parent record's policy. If the same `sha256` is already attached anywhere in the company, the user is warned, because the same receipt photo used twice is a classic duplicate claim. An attachment can't be removed once its parent has taken effect.

### `suppliers`
`id`, `company_id`, `reference` (`SUP-0021`, unique per company), `name`, `category` (free text), `contact_person`, `phone` (E.164), `email`, `address`, `tin` (10 digits), `payment_terms`, `payment_details` (encrypted array: `bank_name`, `account_name`, `account_number`, `mobile_money_number`; visible only with `suppliers.view-bank-details`), `is_active`, `created_by`, timestamps. Unique (`company_id`, `name`); index (`company_id`, `is_active`, `name`).
`reference` and `payment_terms` come from the SupplierProfile design. Payment details are excluded from the field-by-field audit (`$auditExclude`); a change to them is recorded by name only, never with values, because auditors may not see them. People without `suppliers.view-bank-details` never receive them, and their edits leave them untouched. The profile shows them masked to the last four digits. Suppliers are never deleted (the model refuses).
In Phase 1 the supplier profile shows payments and accepted expenses from the register. **Supplier balances** (invoices − payments) need supplier invoices, which come in Phase 2 (D13).


### `supplier_invoices` (D17)
`id`, `company_id`, `supplier_id`, `project_id`, `site_id` (nullable), `cost_category_id`, `invoice_number` (the supplier's own), `description`, `invoice_date`, `due_date`, `amount` DECIMAL(18,2), `recorded_by`, `created_at`. Unique (`supplier_id`, `invoice_number`); indexes (`company_id`, `supplier_id`, `invoice_date`), (`company_id`, `project_id`), (`company_id`, `due_date`).
Append-only: the model refuses updates and deletes. What is still owed is derived (`SupplierPosition`), never stored.

### `supplier_credit_notes` (D17)
`id`, `company_id`, `supplier_id`, `supplier_invoice_id`, `credit_note_number`, `reason`, `credit_date`, `amount` DECIMAL(18,2), `recorded_by`, `created_at`. Unique (`supplier_id`, `credit_note_number`); index (`company_id`, `supplier_id`, `credit_date`).
Append-only. A credit note never exceeds what is still owed on its invoice (checked with the invoice row locked).

### `audit_logs` (williamug/audited)
The package's migration, plus `company_id` (null for platform-level and failed-login events) and an index on (`company_id`, `created_at`). Three things are borrowed from leja:
1. **`App\Models\AuditLog extends Williamug\Audited\Models\AuditLog`** with `BelongsToCompany`, and `extraColumns()` to stamp `company_id` where the trait can't (failed sign-ins).
2. **Immutable, enforced in the database** (D14). This goes further than leja, whose guard only binds code that goes through Eloquent:
   - **Model:** the `updating` and `deleting` hooks throw, so the app fails with a clear message.
   - **Database:** a migration creates `BEFORE UPDATE` and `BEFORE DELETE` triggers on `audit_logs` that reject the statement. In MySQL that's `SIGNAL SQLSTATE '45000'`. In SQLite, used by the test suite, it's `RAISE(ABORT, …)`. This also blocks raw `DB::table('audit_logs')->update()/delete()`, query builders, tinker and database clients.
   - **Production grant:** the application's database user gets `SELECT, INSERT` on `audit_logs` only, and no `TRIGGER`, `DROP` or `ALTER` privileges, so it can't remove the triggers. Migrations run under a separate deploy user. Withholding `DROP` also blocks `TRUNCATE`, which MySQL runs as DDL without firing triggers, so the grant is the only thing that stops it. This is recorded as a deployment requirement.
   - **No pruning:** `audit:prune` is never scheduled (point 3), and the triggers would reject it anyway.
   - **Tests:** a test asserts that Eloquent updates, Eloquent deletes, and raw query-builder updates and deletes all fail.
3. **`config/audit.php` → `'prune_after_months' => null`.** The package default (3 months) would delete financial history, which PRD rule 18 forbids.

Two layers record into it:
- **The `Auditable` trait** on master data, so field-level before/after is captured automatically: companies, users, roles, invitations, projects, sites, assignments, guarantees, suppliers, cost categories, payment methods. Approval rules and budget revisions are recorded by their services instead (`#[AuditedElsewhere]`).
- **`App\Support\AuditTrail::record($ability, $description, $subject, $before, $after)`** for workflow acts, named by the permission that allows them: `requests.approve`, `payments.record`, `advances.review`. An unknown ability throws an exception. This is leja's seam: "who may" and "who did" use the same vocabulary, and nothing in `app/Services` refers to the package directly.

**As built (module 7):**
- **Who, as they were.** `user_name` and `user_level` are snapshots: `user_level` is the person's role when they acted (`config('audit.user_level_field')` → `User::auditRole`), so the trail still reads "Peter Okello · Finance Manager" after his role changes.
- **Every model is accounted for.** A model uses `Auditable`, or carries `#[AuditedElsewhere(reason)]` naming what records its changes: the append-only records whose services write their own entries (budget revisions, supplier invoices and credit notes, approval rules), the `Permission` mirror of the catalogue, and `AuditLog` itself. `AuditableCoverageTest` fails for a model with neither. The published `stubs/model.stub` starts every new model with `Auditable` and `BelongsToCompany`.
- **Kept.** `prune_after_months` is null, so `audit:prune` deletes nothing, and the triggers above would refuse it anyway. That keeps every entry well past the five years D19 asks for.
- **The screen** (`/audit`, `audit.view`) filters by date, user, action, record type, project and reference, and exports the same entries as CSV with formula-looking cells escaped. The project filter matches entries about the project and about any record with that `project_id`; times show in the company's time zone.

### `notifications`
Laravel's standard `notifications` table, for in-app notifications. Email goes through queued notifications. The overdue-advance check is a scheduled command run per company (`CompanyContext::runFor`).

---

## 9. Room for later phases
- **Phase 2:** `purchase_requests`, `purchase_orders`, `supplier_invoices` (a new `expenses.source_type`, and uninvoiced POs feed "committed" in `ProjectPosition`), `materials`, `stock_movements` (balances are derived, as with money). `payments` gets a nullable `supplier_invoice_id`.
- **Phase 3:** `workers`, `labour_records`, `subcontracts`, `subcontract_payments`. Same rule: each is a source of register rows, never a second total.

## 10. Tests the design depends on
- `CompanyScopeCoverageTest`: every table with `company_id` has a model using `BelongsToCompany`.
- `RoutePermissionCoverageTest`: every `can:` ability exists in `PermissionCatalogue`.
- `MoneyTest`: the leja cases, at scale 2.
- PRD §14 Scenarios 1–7 as feature tests, using the HANDOFF sample data (Kira Heights) as fixtures.
- Concurrency: two simultaneous payments on one request, and two simultaneous reference allocations. These run on MySQL, not SQLite.
