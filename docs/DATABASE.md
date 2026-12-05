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
| date_format | string(20) | default `d M Y` |
| fiscal_year_start_month | tinyint | default 7 (Uganda's FY starts 1 July) |
| accountability_days | smallint | default 7 (D8) |
| budget_alert_percent | decimal(5,2) | default 90.00 (HANDOFF "Above 90%") |
| allow_self_approval | bool | default false; the PRD §5.5 exception policy. Not shown in the UI in the MVP |
| is_active | bool | |
| timestamps | | |

Companies are created by a platform administrator only (D7).

### `users` (alters the starter table)
Adds: `company_id` FK null (null only for platform admins; `restrictOnDelete`), `role_id` FK null, `phone`, `job_title`, `is_active` bool default true, `is_platform_admin` bool default false.
Each user belongs to exactly one company (D7), so this is a column, not leja's `business_user` pivot. `User` does not use `BelongsToCompany`, because the auth guard loads the user before a company is known and `CompanyContext` reads that user. Company user lists use `User::inCompany()`. If multi-company users arrive later, `company_id` and `role_id` move into a pivot and `CompanyContext` resolves from it, which is the leja shape.

### `permissions` · `roles` · `permission_role`
These follow leja exactly, with no `spatie/laravel-permission`:

- `permissions`: `name` unique (`requests.approve`), `module`, `verb`, `description`. Seeded from `PermissionCatalogue`.
- `roles`: `company_id`, `name` (unique per company), `description`, `is_system`, `is_active`.
- `permission_role`: PK (`role_id`, `permission_id`).

At runtime, abilities are defined **from code** (`PermissionCatalogue::names()` → `Gate::define`). The database only records who holds what. That means no query when the app boots, migrations and tests work on an empty database, and a `RoutePermissionCoverageTest` catches routes guarded by an ability nobody declared. `PermissionRegistry` resolves user → role → permissions with one query, cached per company by `AccessCache`, which invalidates by bumping a version number. Deactivated users get no abilities. There is no `Gate::before` bypass at all: platform admins belong to no company, hold no business abilities (PRD §4.8), and tenant queries return nothing for them. Platform abilities will be separate gates.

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
`id`, `company_id`, `project_id`, `reference` (`PRJ-0012-S02`, unique per company, numbered within the project), `name`, `location`, `site_manager_id` FK users null, `status` (active, on_hold, closed), timestamps.
There is no `is_active`: a closed site keeps its history and takes no new requests, so `status` already says it.
Index: (`company_id`, `project_id`).
A site's project manager comes from its project, so it isn't stored twice.

### `cost_categories`
`id`, `company_id`, `code` (e.g. `MAT`), `name`, `is_system` bool, `is_active`, `sort_order`, timestamps. Unique (`company_id`, `code`) and (`company_id`, `name`).
Managed under Company settings by holders of `settings.manage`. Categories are switched off, never deleted (the model refuses deletes).
Seeded per company with the PRD §5.4 list plus the system category **Written-off advances** (`WOA`, `is_system`), which can't be renamed, deactivated or chosen by users (D6). One shared list serves budgets, requests and expense lines, so every figure rolls up along the same axis.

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

**Each revision is a full snapshot, not a delta.** Original budget = revision 0. Revised budget = the highest approved revision. History is the list of revisions, and nothing is ever overwritten. Site allocations belong to the revision, so changing them also carries an author, reason and approver, and the check "allocations ≤ total" (D5) runs against figures from the same revision. Only one revision per project can be in draft or submitted at a time.

---

## 5. Requests and approvals (D2, D4)

### `approval_rules` · `approval_rule_steps`
- `approval_rules`: `company_id`, `min_amount` decimal(18,2), `max_amount` decimal(18,2) null (open-ended), `is_active`. Bands must not overlap or leave gaps. The settings service validates this.
- `approval_rule_steps`: `approval_rule_id`, `position`, `stage` (project_manager, finance_manager, director).

Seeded with the D4 defaults.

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

## 8. Cross-cutting tables

### `reference_sequences`
`company_id`, `key` (`FR-2026`, `PAY-2026`, `PRJ`, `REV-0012`), `last_number` int. PK (`company_id`, `key`).
`ReferenceGenerator::next()` locks the single counter row (`lockForUpdate`, inside the caller's transaction) and increments it. This changes leja's `DocumentNumberGenerator`, which scans the existing rows for the highest number. A counter row is cheaper, still works when no rows exist yet, and can't hand out the same number twice under concurrency. References are assigned when a record is **created**, drafts included. Drafts are cancelled, never deleted, so there are no gaps for an auditor to question.

### `attachments`
`id`, `company_id`, `attachable_type`, `attachable_id` (requests, request lines, payments, expense lines, returns, projects, suppliers), `kind` (receipt, invoice, quotation, photo, contract, other), `disk`, `path`, `original_name`, `mime_type`, `size_bytes`, `sha256`, `uploaded_by`, `created_at`.
Files live on a private disk and are served through a controller that checks the parent record's policy. If the same `sha256` is already attached anywhere in the company, the user is warned, because the same receipt photo used twice is a classic duplicate claim. An attachment can't be removed once its parent has taken effect.

### `suppliers`
`id`, `company_id`, `name`, `contact_person`, `phone`, `email`, `address`, `tin`, `category`, `payment_details` (encrypted cast, visible only with `suppliers.view-bank-details`), `is_active`, `created_by`, timestamps. Unique (`company_id`, `name`).
In Phase 1 the supplier profile shows payments and accepted expenses from the register. **Supplier balances** (invoices − payments) need supplier invoices, which come in Phase 2 (D13).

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
- **The `Auditable` trait** on master data, so field-level before/after is captured automatically: companies, users, roles, projects, sites, suppliers, cost categories, approval rules, budget revisions (drafts).
- **`App\Support\AuditTrail::record($ability, $description, $subject, $before, $after)`** for workflow acts, named by the permission that allows them: `requests.approve`, `payments.record`, `advances.review`. An unknown ability throws an exception. This is leja's seam: "who may" and "who did" use the same vocabulary, and nothing in `app/Services` refers to the package directly.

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
