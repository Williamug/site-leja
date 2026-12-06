# SiteLedger

SiteLedger is a construction finance system for Ugandan contractors. It tracks each project's budget, money requests and approvals, payments, staff advances and their accountability, suppliers, and the spending that results. It is multi-company: each company sees only its own data.

The guiding rule is that **every figure is derived from records**. Balances, budget positions and supplier amounts are worked out from what was recorded, never typed in, and nothing financial is ever overwritten. Corrections are made with new records such as revisions, credit notes and reversals, and everything is logged in an audit trail.

## Contents

- [Demo logins](#demo-logins)
- [Getting started](#getting-started)
- [What's built](#whats-built)
- [Tech stack](#tech-stack)
- [How the code is organised](#how-the-code-is-organised)
- [Development](#development)
- [Documentation](#documentation)
- [Contributing](#contributing)

## Demo logins

Run `php artisan migrate:fresh --seed` to load the demo data. **Every password is `password`.**

### Nile Crest Builders (main demo company)

| Role            | Name            | Email                  | What they can do                                                                                           |
| --------------- | --------------- | ---------------------- | ---------------------------------------------------------------------------------------------------------- |
| Director        | Grace Namuli    | `director@example.com` | Sees everything and gives final approval, including budgets                                                |
| Finance Manager | Peter Okello    | `finance@example.com`  | Reviews requests, records payments, sees supplier bank details, records supplier invoices and credit notes |
| Project Manager | Sarah Achieng   | `pm@example.com`       | Manages assigned projects and proposes budgets                                                             |
| Project Manager | Daniel Wasswa   | `pm2@example.com`      | As above, with different projects                                                                          |
| Site Manager    | Joseph Mugisha  | `site@example.com`     | Raises requests and accounts for advances on assigned sites                                                |
| Site Manager    | Agnes Akello    | `agnes@example.com`    | As above, with different sites                                                                             |
| Site Manager    | Fred Kasozi     | `fred@example.com`     | As above, with different sites                                                                             |
| Auditor         | Ruth Nakato     | `auditor@example.com`  | Read-only access to every record                                                                           |
| Administrator   | David Ssempijja | `admin@example.com`    | Manages users, roles and settings; cannot approve or pay                                                   |

### Lakeside Contractors (second company)

A small second company that shows tenant isolation: none of Nile Crest's data is visible to it.

| Role            | Name           | Email                           |
| --------------- | -------------- | ------------------------------- |
| Director        | Moses Kato     | `director@lakeside.example.com` |
| Project Manager | Esther Nabirye | `pm@lakeside.example.com`       |

### What the demo data contains

- **Projects:** 7 for Nile Crest, one in each status (active, planning, on hold, completed, cancelled, draft), with sites, assignments, contract terms and guarantees. Lakeside has 1. The main example is _Kira Heights Apartments — Block B_.
- **Budgets:** original and revised budgets with history, including a draft, a submitted revision waiting for a decision, and a rejected one. Kira Heights went from 4.0bn (Rev 0) to 4.2bn (Rev 1) and has Rev 2 in draft.
- **Company settings:** the five default payment methods, and the profile from the seeder.
- **Users & roles:** the six system roles plus _Site Supervisor_, a role the company made itself, and an invitation waiting for _Esther Namata_ (Project Manager). Invitations are emailed; locally they go to the mail log.
- **Suppliers:** 15 for Nile Crest and 2 for Lakeside, with contacts, TINs, terms and bank or mobile money details. Open invoices and credit notes make up 527,300,000 owed across 14 suppliers, of which 28,990,000 is overdue. _Lubega Steel & Hardware Ltd_ matches the design's supplier profile.

Supplier invoice dates are set relative to the day you seed, so the overdue and due-soon figures look the same whenever you reseed.

## Getting started

### Requirements

- PHP 8.4 with the usual Laravel extensions
- Composer
- Node.js and npm
- MySQL 8. SQLite works for a quick try, but the project is built and tested against MySQL.

### Setup

```bash
git clone git@github.com:Williamug/site-leja.git
cd site-leja
composer setup        # install, copy .env, generate key, migrate, build assets
```

Then point `.env` at a MySQL database:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=siteledger
DB_USERNAME=root
DB_PASSWORD=
```

Load the demo data and start the app:

```bash
php artisan migrate:fresh --seed
composer run dev      # starts the local dev processes (app server, Vite)
```

Open <http://localhost:8000> (or your Herd or Valet URL) and sign in with one of the [demo logins](#demo-logins).

`migrate:fresh` drops every table. Use it only on a local database.

## What's built

The build order and the scope of each module are in [`docs/ROADMAP.md`](docs/ROADMAP.md).

| #     | Module                                                                                             | Status  |
| ----- | -------------------------------------------------------------------------------------------------- | ------- |
| 0     | Foundations: tenancy, permissions, money, audit trail, reference numbers, design system, app shell | Done    |
| 1     | Projects, sites, assignments, cost categories, contract terms and guarantees                       | Done    |
| 2     | Budgets and revisions, with approval and site allocations                                          | Done    |
| 3     | Suppliers, supplier invoices, credit notes and balances                                            | Done    |
| 4     | Approval rules: amount tiers, approval steps and advance policies                                  | Done    |
| 5     | User management: users, roles and permissions                                                      | Done    |
| 6     | Company settings                                                                                   | Done    |
| 7     | Audit trail                                                                                        | Done    |
| 8     | Notifications and attachments                                                                      | Next    |
| 9     | Financial requests and approvals                                                                   | Planned |
| 10    | Ledger foundations: chart of accounts, money accounts, periods, automatic posting                  | Planned |
| 11–15 | Payments, advances, expense register, dashboards, reports                                          | Planned |
| 16    | Income, variations and progress                                                                    | Planned |
| 17    | Financial statements: trial balance, income statement, balance sheet, general ledger; period close | Planned |

Parts of the design that depend on modules not built yet are shown in place, disabled or empty, with a note saying what will appear there (decision D15).

## Tech stack

| Layer                | Technology                                                |
| -------------------- | --------------------------------------------------------- |
| Backend              | Laravel 13, PHP 8.4                                       |
| Frontend             | Vue 3, Inertia v3, TypeScript                             |
| Styling              | Tailwind CSS v4, shadcn-vue components                    |
| Routes in TypeScript | Laravel Wayfinder (`@/actions`, `@/routes`)               |
| Authentication       | Laravel Fortify                                           |
| Database             | MySQL; money stored as `DECIMAL(18,2)`                    |
| Audit trail          | `williamug/audited` plus an explicit `AuditTrail` service |
| Tests                | Pest                                                      |
| Quality              | Pint, Larastan (PHPStan), vue-tsc, Prettier               |

## How the code is organised

| Concern               | Where it lives                                                                                                                                                                                                                                                                                                                      |
| --------------------- | ----------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------------- |
| **Tenancy**           | Every company-owned table has `company_id`. Models use the `BelongsToCompany` trait, which adds a global scope and fills in `company_id`. `CompanyScopeCoverageTest` fails if a table is missed.                                                                                                                                    |
| **Permissions**       | Declared in code in `app/Support/PermissionCatalogue.php` as `module.verb`, for example `suppliers.view-bank-details`. System roles are built from that list, and policies combine an ability with project or site visibility.                                                                                                      |
| **Money**             | `App\Support\Money` uses BCMath and never floats. The backend formats every amount; Vue displays the formatted value and never calculates.                                                                                                                                                                                          |
| **Figures**           | Derived in one place per area: `app/Services/Reporting/ProjectPosition.php` for budget positions, `SupplierPosition.php` for supplier balances, statements and overdue amounts.                                                                                                                                                     |
| **Business rules**    | `app/Services/` (for example `BudgetService` and `SupplierInvoiceService`). Workflow steps run in transactions with row locks.                                                                                                                                                                                                      |
| **Reference numbers** | `ReferenceGenerator` issues numbers such as `PRJ-0001` and `SUP-0021` inside the same transaction as the record, so numbers are never skipped.                                                                                                                                                                                      |
| **Audit trail**       | `AuditTrail::record()` plus the `Auditable` trait. Audit logs are append-only, and sensitive fields such as supplier bank details are never written to them. Every model is audited or carries `#[AuditedElsewhere(reason)]` (`AuditableCoverageTest`), and `make:model` starts audited. The trail is read at **Audit** (`/audit`). |
| **Pages**             | `resources/js/pages/`, built from shared components in `resources/js/components/` (`PageHeader`, `Panel`, `LedgerTable`, `StatementStrip`, `Money`, `SearchableSelect` and others). A module with more than one section uses `ModuleShell`, which puts its sections in a sidebar (D20).                                             |

## Development

```bash
composer run dev                 # local dev processes (app server, Vite)
composer test                    # Pint check, Larastan and the full test suite
php artisan test --compact       # tests only
php artisan test --compact tests/Feature/Suppliers   # one folder
vendor/bin/pint --dirty          # format changed PHP files
npm run types:check              # vue-tsc
npm run build                    # production assets
php artisan wayfinder:generate   # regenerate TypeScript routes after route changes
```

If a page change doesn't show up, or you see "Unable to locate file in Vite manifest", run `npm run build` or keep `composer run dev` running.

## Documentation

| Document                                                                                       | What it covers                                                                                                                |
| ---------------------------------------------------------------------------------------------- | ----------------------------------------------------------------------------------------------------------------------------- |
| [`docs/PRODUCT REQUIREMENTS DOCUMENT (PRD).md`](<docs/PRODUCT REQUIREMENTS DOCUMENT (PRD).md>) | What the system must do, its roles, and the acceptance scenarios                                                              |
| [`docs/DECISIONS.md`](docs/DECISIONS.md)                                                       | Settled questions (D1–D19), such as approval chains, site allocations and supplier invoices                                   |
| [`docs/DATABASE.md`](docs/DATABASE.md)                                                         | Tables, columns and rules, as designed and as built                                                                           |
| [`docs/ROADMAP.md`](docs/ROADMAP.md)                                                           | Build order, module status and open questions                                                                                 |
| [`docs/SiteLedger-design/`](docs/SiteLedger-design/)                                           | The UI design: every screen (`screens/`), static previews (`preview/`) and handoff notes (`HANDOFF.md`). Pages must match it. |
| [`CLAUDE.md`](CLAUDE.md)                                                                       | Working rules for AI coding agents                                                                                            |

## Contributing

- Work module by module, one pull request per module, reviewed before the next one starts (PRD §15.8).
- Branch from an up-to-date `develop` (`feature/<name>`) and open every pull request against `develop`. Don't stack pull requests on other feature branches.
- A module is done when its tables are migrated, rules live in services, validation and authorization are enforced on the backend, pages match the design, feature tests pass (including permission and cross-company cases), audit entries are written, demo data is seeded and `docs/DATABASE.md` is updated.
- Run `composer test`, `npm run types:check` and `npm run build` before pushing.
