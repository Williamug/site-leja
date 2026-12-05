# SiteLedger — UI/UX design handoff for implementation

Read this file first, then `PRD.md`, then open the screens.

This bundle is the **visual and interaction reference** for SiteLedger. Implement it in the agreed stack: Laravel 12, Vue 3 + Inertia, Tailwind CSS and shadcn-vue. **Restyle shadcn-vue components to these tokens; do not use its default look.** Do not copy the HTML into the app verbatim. Rebuild each screen from Vue components that follow the tokens and rules below.

## What's in the bundle

| Path | What it is |
|---|---|
| `preview/index.html` | Open in a browser. Links to every screen as plain static HTML. |
| `preview/*.html` | Static renders of each screen (default state). |
| `screens/*.dc.html` | Original design source files, including interactive states (`<sc-if>` blocks) and the logic for them. |
| `tokens/tailwind.tokens.js` | Colours, type, radius and spacing to merge into `tailwind.config`. |
| `tokens/tokens.css` | The same tokens as CSS variables. |
| `PRD.md` | Product requirements (source of truth for behaviour). |

## Screens → suggested Inertia pages

| Screen file | Route / page | Main role shown | Notes |
|---|---|---|---|
| `Main` | `/dashboard` · `Dashboard/Company.vue` | Director | Company position, budget table by project, "For your action" worklist, monthly expenditure, today's activity |
| `ProjectDashboard` | `/projects/{project}` · `Projects/Show.vue` | Project Manager | Project header + tabs, budget strip, category table, **Cost vs cash**, sites, open requests, open advances |
| `Budget` | `/projects/{project}/budget` · `Budgets/Show.vue` | Project Manager | Original → revised → actual → committed → remaining; revision history (never overwritten); draft revision panel; site allocation |
| `Requests` | `/requests` · `Requests/Index.vue` | Finance Manager | Saved views (Waiting for me, Approved to pay, Returned & rejected, All, Drafts), filter bar, totals strip, ledger table |
| `RequestDetail` | `/requests/{request}` · `Requests/Show.vue` | Finance Manager | Details, breakdown, budget check, documents, history; approval chain; decision form → after approval, **Record payment** form |
| `AdvanceDetail` | `/advances/{advance}` · `Advances/Show.vue` | Finance Manager | Issued / Submitted / Accepted / Returned / Outstanding; expense lines with evidence + review; settle options; close |
| `MobileSiteHome` | `/site` (responsive) | Site Manager | Company money held, quick actions, my requests, site budget; bottom tab bar |
| `MobileNewRequest` | `/requests/create` (mobile layout) | Site Manager | Large amount field, category, camera upload, approver preview, sticky submit |
| `Foundations` | — | — | Design system reference. Read it before building any component. |

These screens are designed but are not in this bundle yet: Suppliers (profile + statement), Audit trail, Settings → Approval rules, Mobile → submit receipts/accountability, Company/User admin. Build them from the same parts and rules.

## Interactive states in the source files

- `RequestDetail`: state `d` = `null` (pending decision) → `approved` (shows the **Record payment** panel; payment is still Unpaid) or `returned`.
- `AdvanceDetail`: state `s` = `open` → `returned` (cash return recorded, outstanding = 0, "Close advance") → `closed`.
These states mirror PRD acceptance scenarios 2, 3 and 4. The real state machine lives on the backend.

## Non-negotiable UI rules (from Foundations)

1. **Figures are facts.** Show full UGX amounts with thousands separators. Right-align them and use `font-variant-numeric: tabular-nums`. Show negatives in brackets and red: `(40,500,000)`. Never abbreviate amounts in tables. Format amounts on the backend (or with one shared formatter); never compute authoritative totals in Vue.
2. **Approval ≠ payment.** Every request list and header shows **two** labels: approval status and payment status.
3. **Issued ≠ spent.** Advances always show Issued, Accepted, Returned and Outstanding. Project "Actual" counts accepted expense lines and supplier invoices, never the amount issued.
4. **Every record shows its reference**: PRJ-0012, FR-2026-0418, ADV-2026-0231, PAY-2026-1187, RCV-2026-0088, REV-0012-02, EXP-…, INV-…
5. **Colour is for status only.** Every colour comes with a text label (accessibility: never rely on colour alone).
6. Totals rows: bold, with a 1px ink rule above and a 3px double rule below.
7. Returning or rejecting anything (request, expense line, revision) needs a reason. Reasons stay visible in history.
8. A user never sees their own request in "Waiting for me" and is never offered Approve on it. The backend enforces this too.

## Status → label → colour

Marker = 8px square before the label. "Hollow" = an outline square (state not reached yet).

| Entity | Status enum | Label | Colour token |
|---|---|---|---|
| Request (approval) | draft | Draft | gray, hollow |
| | submitted | Submitted | blue |
| | under_review | Step n of m · {Role} (or "Your approval · step n of m" for the current approver, amber) | blue / amber |
| | returned | Returned for clarification | amber |
| | approved | Approved | green |
| | partially_approved | Part approved · {amount} of {requested} | green |
| | rejected | Rejected | red |
| | cancelled | Cancelled (strikethrough) | gray |
| Request (payment) | unpaid | Unpaid | gray, hollow |
| | partly_paid | Partly paid · x of y | ink |
| | paid | Paid · {PAY-ref} | ink |
| Advance | open | Open · due {date} | blue |
| | partly_accounted | Partly accounted | amber |
| | in_review | Accountability in review | blue |
| | balance_due | Balance to settle | amber |
| | overdue | Overdue {n} days | red (+ red row tint) |
| | closed | Closed | gray |
| Expense line | pending | Pending review | blue, hollow |
| | accepted | Accepted | green |
| | returned | Returned for correction | amber |
| | rejected | Rejected | red |
| Budget health | — | Within budget / Above 90% / Over budget | green / amber / red |

"Above 90%" uses the company's configurable alert threshold. Compare `(actual + committed) / revised budget` against it.

## Layout

- Desktop: a 48px ink header with the wordmark, company name, module menu (active item has a 3px `signal` underline), reference search and user. Below it: a white page header (breadcrumb, H1, actions, tabs), a white filter bar, then content on the `canvas` background with 24px padding, max width 1440px.
- Panels: white with a 1px `rule` border and 2px radius. Statement panels get a 3px ink top border.
- Below 768px: the menu collapses into a drawer, filters stack, tables scroll sideways inside their panel, and two-column layouts become one column.
- Site staff on mobile: bottom tab bar (Home, Requests, Advances, Site), touch targets at least 44px, one task per screen, camera capture for receipts.

## Components to build (Vue)

`AppHeader`, `PageHeader` (breadcrumb, title, actions, tabs), `FilterBar`, `StatementStrip` (label/figure cells), `Panel` (title, aside, slot), `LedgerTable` (right-aligned money columns, total row, sticky first column on scroll), `StatusLabel` (props: tone, hollow, text), `Money` (formats an amount and wraps negatives in brackets), `UsageBar` (actual + committed + alert line), `ReconciliationList` (dl rows with result line), `ApprovalChain`, `DecisionForm`, `PaymentForm`, `AmountInput` (UGX prefix, right-aligned), `DocumentList`, `HistoryTable`, `MobileTabBar`.

## Fonts

Archivo (400, 500, 600, 700) and Archivo Narrow (500, 600, 700) from Google Fonts, or self-hosted. Labels and table headers use Archivo Narrow, 12px, semibold, uppercase, +0.06em tracking.

## Sample data

All figures in the screens agree with each other. For example, Kira Heights is budget 4,200,000,000, actual 2,646,000,000, committed 412,500,000 and remaining 1,141,500,000. Use them as seeders and test fixtures; the advance example matches PRD Scenario 3.
