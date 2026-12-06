# PRODUCT REQUIREMENTS DOCUMENT (PRD)

# Construction Project Financial & Materials Control Platform

 

**Working Product Name:** SiteLedger
**Product Category:** Construction Operations & Financial Accountability SaaS
**Target Market:** Uganda
**Document Version:** 1.0
**Status:** Initial Product Specification

 

 

# 1. Product Overview

 

## 1.1 Product Concept

 

SiteLedger is a web-based construction project financial and materials control platform designed for medium-sized construction companies, contractors and property developers.

 

The platform helps construction companies monitor, control and account for money and materials used across multiple construction projects and sites.

 

Construction businesses frequently operate several projects simultaneously. Each project may have different site managers, supervisors, workers, suppliers, subcontractors and financial requirements.

 

Money is regularly transferred from the head office to construction sites to facilitate purchases, labour payments, transportation, equipment hire and other operational activities.

 

However, management often struggles to establish:

 

How much money has been allocated to each project.

How much money has actually been spent.

Who received the money.

What the money was used for.

Whether expenditure was authorized.

Whether employees have accounted for advances.

How much construction material was purchased, received, used or remains available.

Whether a project is operating within its approved budget.

How much it will ultimately cost to complete a project.

 

SiteLedger provides a centralized platform for managing these activities and maintaining financial accountability across all construction projects.

 

## 1.2 Product Vision

 

To become a reliable financial and operational control platform that gives construction business owners complete visibility into how their projects consume money and materials.

 

## 1.3 Core Value Proposition

 

**Know where every shilling goes and how every project performs.**

 

The platform should allow management to trace expenditure from the initial request and approval through payment, execution, evidence submission and accountability.

 

## 1.4 Primary Objectives

 

1. Improve financial accountability across construction projects.

2. Reduce unauthorized and unexplained expenditure.

3. Track project budgets against actual expenditure.

4. Manage employee advances and expense accountabilities.

5. Monitor construction materials from procurement to consumption.

6. Centralize supplier and subcontractor financial records.

7. Identify project cost overruns early.

8. Provide management with reliable financial reports.

9. Establish clear responsibility for every transaction.

 

 

# 2. Target Customers

 

## 2.1 Primary Customer Segment

 

Medium-sized construction companies in Uganda that:

 

Operate multiple construction projects.

Have employees or site managers responsible for project expenditure.

Frequently transfer money from head office to project sites.

Purchase materials from multiple suppliers.

Employ casual workers and subcontractors.

Need to monitor project budgets and actual costs.

Currently rely on spreadsheets, paper records, WhatsApp and manual reporting.

 

## 2.2 Secondary Customer Segment

 

Property development companies.

Civil engineering contractors.

Building and infrastructure contractors.

Construction project management firms.

Companies managing commercial and residential developments.

 

## 2.3 Ideal Customer Profile

 

The ideal initial customer operates approximately 3–15 active projects, has a head office and multiple site teams, and has enough financial activity that manual expenditure monitoring becomes difficult.

 

This is an initial targeting assumption, not a market-size estimate.

 

 

# 3. Core Product Modules

 

The application will be organized around the following modules.

 

1. Company and Organization Management

2. Project Management

3. Construction Site Management

4. Project Budget Management

5. Financial Requests and Approvals

6. Employee Advances and Accountability

7. Expense Management

8. Procurement Management

9. Supplier Management

10. Materials and Inventory Management

11. Labour and Subcontractor Management

12. Project Financial Monitoring

13. Reports and Analytics

14. Notifications and Activity Logs

15. System Administration

16. Accounting and Financial Statements

 

Each module must work together through clearly defined business workflows.

 

 

# 4. User Roles and Permissions

 

The application must implement role-based access control.

 

Users should only access information and perform actions permitted by their assigned roles and organizational scope.

 

## 4.1 Organization Owner / Director

 

The company owner or director has the highest business-level authority.

 

Responsibilities:

 

View all company projects.

View financial summaries across projects.

Approve high-value financial requests.

Review expenditure and accountability reports.

Monitor project profitability.

Review outstanding advances.

Review supplier balances.

Configure company-wide financial policies.

Manage senior management users.

 

The owner should have a consolidated view of the company's financial and operational performance.

 

## 4.2 Finance Manager / Accountant

 

Responsibilities:

 

Review financial requests.

Process approved payments.

Record money issued to employees.

Review expense accountabilities.

Manage supplier payments.

Monitor project expenditure.

Generate financial reports.

Reconcile financial records.

Maintain the chart of accounts and money accounts (bank, cash, mobile money).

Post manual journals for adjustments that no other record covers.

Close accounting periods and the financial year.

 

The finance manager should have visibility across projects but must not automatically have permission to approve their own financial transactions.

 

## 4.3 Project Manager

 

Responsibilities:

 

Manage assigned projects.

Monitor project budgets.

Review site expenditure.

Submit financial requests.

Approve requests within delegated limits.

Monitor procurement activities.

Review materials consumption.

Monitor project progress and expenditure.

 

Project managers should only access projects assigned to them unless granted additional permissions.

 

## 4.4 Site Manager / Site Supervisor

 

Responsibilities:

 

Submit site financial requests.

Request construction materials.

Receive delivered materials.

Record material usage.

Submit expense accountabilities.

Record labour activities.

Upload supporting evidence.

Monitor site-level expenditure.

 

A site manager should not be able to approve their own requests.

 

## 4.5 Procurement Officer

 

Responsibilities:

 

Receive approved purchase requests.

Request supplier quotations.

Prepare purchase orders.

Manage supplier information.

Record purchases.

Coordinate deliveries.

Record received materials.

Monitor outstanding supplier orders.

 

## 4.6 Storekeeper

 

Responsibilities:

 

Receive materials.

Record stock movements.

Issue materials to site activities.

Record stock adjustments.

Conduct stock counts.

Monitor available quantities.

 

## 4.7 Auditor / Read-only User

 

Responsibilities:

 

View permitted financial transactions.

Review approvals.

Inspect supporting documents.

View expenditure reports.

Review activity history.

 

This role must not modify financial records.

 

## 4.8 System Administrator

 

Responsible for application-level configuration, user management, organization management and technical administration.

 

System administrators should not automatically be treated as business transaction approvers.

 

 

# 5. Detailed Functional Requirements

 

# 5.1 Company and Organization Management

 

The system must support multiple independent construction companies.

 

Each company should have its own:

 

Users.

Projects.

Sites.

Budgets.

Suppliers.

Employees.

Financial transactions.

Materials.

Reports.

Configuration.

 

Requirements:

 

Company registration and setup.

Company profile management.

Financial configuration.

Currency configuration, defaulting to UGX.

Fiscal year configuration.

User invitations.

Role and permission assignment.

Company-specific approval limits.

 

Data belonging to one company must never be accessible to another company without an explicitly authorized platform-level operation.

 

# 5.2 Project Management

 

Projects are the central organizational unit of the platform.

 

Every project should maintain its own financial and operational records.

 

Required project information:

 

Project name.

Project reference number.

Client or project owner.

Project description.

Project location.

Contract value.

Approved project budget.

Start date.

Expected completion date.

Project manager.

Project status.

Project documents.

 

Project statuses:

 

Draft

Planning

Active

On Hold

Completed

Cancelled

 

Requirements:

 

Create and update projects.

Assign project managers.

Assign site managers.

Create multiple sites under a project.

Define project budgets.

Track project expenditure.

Track project commitments.

Monitor outstanding financial accountabilities.

View project activity history.

 

A project should have a dedicated overview dashboard.

 

# 5.3 Construction Site Management

 

A project may contain multiple construction sites or operational locations.

 

For example, a company may have a road construction project involving several work locations.

 

Each site should maintain:

 

Site name.

Site reference.

Physical location.

Assigned site manager.

Assigned project manager.

Operational status.

Site-specific budget allocation.

Site expenditure.

Site material records.

Site activities.

 

The system must allow management to compare expenditure and materials across sites belonging to the same project.

 

# 5.4 Project Budget Management

 

The system must allow companies to create structured budgets for individual projects.

 

Budgets should be organized into cost categories.

 

Suggested categories:

 

Cement and construction materials.

Steel and reinforcement.

Labour.

Transportation.

Equipment hire.

Subcontractors.

Fuel.

Site administration.

Professional services.

Miscellaneous expenses.

 

Requirements:

 

Create project budgets.

Define budget categories.

Allocate amounts to categories.

Allocate budgets to sites.

Record budget revisions.

Require authorization for budget changes.

Track actual expenditure against budgets.

Track outstanding commitments.

Show remaining available budget.

Generate budget variance reports.

 

The system must distinguish between:

 

1. Original budget.

2. Approved revised budget.

3. Actual expenditure.

4. Committed expenditure.

5. Remaining budget.

 

A budget must not be silently overwritten. Every revision must retain its history, author, reason and approval information.

 

# 5.5 Financial Requests and Approval Workflow

 

This is one of the most important modules.

 

Construction site personnel frequently need money to execute activities.

 

Instead of informal communication through phone calls and WhatsApp, the platform should provide a structured request and approval process.

 

## Financial Request Workflow

 

1. A site manager creates a financial request.

2. The request is associated with a project and site.

3. The requester specifies the purpose.

4. The requester enters the requested amount.

5. Supporting documents may be attached.

6. The request is submitted.

7. The appropriate approver reviews it.

8. The request is approved, rejected or returned for clarification.

9. Finance processes the approved request.

10. Payment information is recorded.

11. The request becomes available for accountability.

 

Financial request fields:

 

Request reference.

Project.

Site.

Requesting employee.

Request date.

Required date.

Expense category.

Description.

Requested amount.

Supporting documents.

Approval status.

Approver.

Approval comments.

Payment status.

Payment reference.

 

Request statuses:

 

Draft

Submitted

Under Review

Approved

Partially Approved

Rejected

Returned for Clarification

Paid

Cancelled

 

## Approval Configuration

 

The organization must be able to configure approval rules.

 

Examples:

 

Requests below UGX 500,000 may be approved by a project manager.

Requests between UGX 500,000 and UGX 5 million may require finance manager approval.

Requests above UGX 5 million may require director approval.

 

These values are examples only. Approval limits must be configurable per company.

 

The system must support sequential approval where required.

 

A user must not approve their own request unless an explicitly configured exceptional policy permits it.

 

# 5.6 Employee Advances and Accountability

 

This module manages money issued to employees for construction-related activities.

 

An advance is money given to an employee before the final expense is known.

 

Examples:

 

Money for purchasing materials.

Money for transportation.

Money for paying casual workers.

Money for equipment hire.

Money for site operations.

 

## Advance Workflow

 

1. An employee requests an advance or receives an approved financial allocation.

2. The request is reviewed and approved.

3. Finance records the amount disbursed.

4. The employee receives the funds.

5. The employee executes the assigned activity.

6. The employee submits an accountability report.

7. Expenses are reviewed.

8. Supporting evidence is verified.

9. The remaining balance is calculated.

10. The advance is closed after all outstanding amounts are resolved.

 

## Accountability Records

 

Each accountability entry should include:

 

Employee.

Project.

Site.

Original advance.

Expense date.

Expense category.

Description.

Amount spent.

Payment recipient or supplier, where applicable.

Receipt or supporting document.

Submitted date.

Reviewed by.

Review comments.

 

## Accountability Calculation

 

Example:

 

Employee receives UGX 1,000,000.

 

**Description**

**Amount**

Original advance

1,000,000

Cement purchase

400,000

Transportation

150,000

Labour payment

250,000

Total accounted

800,000

Unaccounted balance

200,000

 

 

The system should identify the outstanding UGX 200,000.

 

Possible outcomes:

 

Employee returns the unused money.

Employee submits additional valid expenses.

Management authorizes an outstanding balance.

The employee is required to settle the amount.

 

The system must distinguish between:

 

Amount issued.

Amount spent.

Amount accepted as accountable expenditure.

Amount returned.

Remaining amount due.

 

A submitted accountability is not automatically accepted. It must be reviewed.

 

The system must also support partial accountability because an employee may account for some expenses while retaining money for ongoing work.

 

# 5.7 Expense Management

 

The application must maintain a centralized expense register.

 

Expenses may originate from:

 

Employee advances.

Direct supplier payments.

Petty cash.

Project-level payments.

Other approved financial transactions.

 

Expense information:

 

Expense reference.

Project.

Site.

Expense category.

Description.

Amount.

Date.

Payment method.

Supplier or recipient.

Responsible employee.

Supporting documents.

Approval information.

Transaction source.

 

The system should prevent accidental duplicate expense recording.

 

An expense created through an employee accountability must not be counted again as a separate direct expense.

 

Every expense must be linked to its originating financial workflow.

 

# 5.8 Procurement Management

 

The procurement module manages the purchasing of construction materials and services.

 

The system should support the following workflow:

 

1. A site identifies a material or service requirement.

2. A purchase request is created.

3. The request is reviewed and approved.

4. Procurement obtains supplier quotations where necessary.

5. A supplier is selected.

6. A purchase order is generated.

7. Materials or services are delivered.

8. Delivery is verified.

9. The invoice is recorded.

10. Finance records payment or outstanding liability.

 

Procurement records should contain:

 

Purchase request reference.

Project and site.

Requested items.

Quantities.

Estimated costs.

Supplier quotations.

Selected supplier.

Purchase order.

Approved amount.

Delivery status.

Invoice details.

Payment status.

 

Purchase statuses:

 

Draft

Submitted

Approved

Ordered

Partially Delivered

Delivered

Cancelled

 

The system should support partial deliveries.

 

# 5.9 Supplier Management

 

The platform must maintain supplier records.

 

Supplier information:

 

Business name.

Contact person.

Telephone number.

Email address.

Physical address.

Tax identification information, where applicable.

Supplier category.

Bank or payment details, where authorized.

Associated projects.

Transaction history.

 

The supplier profile should provide:

 

Total purchases.

Total payments.

Outstanding balances.

Purchase history.

Payment history.

Outstanding invoices.

Supporting documents.

 

Supplier balances must be calculated from recorded purchases, credits, payments and adjustments.

 

# 5.10 Materials and Inventory Management

 

This module tracks construction materials from procurement through receipt, storage, transfer and consumption.

 

Materials should be managed at project and site level.

 

## Material Master Records

 

Each material should have:

 

Material name.

Material code.

Category.

Unit of measurement.

Description.

Default purchase price, where applicable.

 

Examples:

 

Cement: bags.

Steel: kilograms or lengths.

Sand: cubic metres or truckloads.

Aggregate: tonnes.

Timber: pieces or lengths.

Paint: litres.

 

## Stock Operations

 

The system must support:

 

Material receipts.

Material issues.

Site-to-site transfers.

Warehouse transfers.

Stock adjustments.

Damaged materials.

Returned materials.

Physical stock counts.

 

Every movement must have:

 

Material.

Quantity.

Source location.

Destination location, where applicable.

Project.

Transaction date.

Responsible user.

Reference document.

Reason or description.

 

## Material Accountability

 

The system should make it possible to determine:

 

How much material was purchased.

How much was received.

How much was issued.

How much was returned.

How much was damaged.

How much remains available.

 

Example:

 

A site receives 500 bags of cement.

 

200 bags issued to foundation works.

150 bags issued to wall construction.

20 bags recorded as damaged.

130 bags remain in stock.

 

The system should calculate the available quantity automatically.

 

Material issues should optionally be associated with a construction activity or work package.

 

The system should not assume that every material purchased must be consumed immediately.

 

# 5.11 Labour and Subcontractor Management

 

Construction companies need to monitor money spent on labour and subcontracted work.

 

The platform should provide:

 

## Casual Labour Management

 

Worker registration.

Worker contact information.

Project and site assignment.

Daily or task-based labour records.

Attendance or workday records.

Agreed payment rates.

Amount payable.

Payment history.

 

## Subcontractor Management

 

Subcontractor registration.

Contract or work agreement records.

Project assignment.

Agreed contract value.

Work package description.

Payment milestones.

Payments made.

Retention amounts, where applicable.

Outstanding balance.

 

The system should support tracking of subcontractor payments against agreed contract values.

 

This module is for financial and work accountability, not a complete human resource or payroll system.

 

# 5.12 Project Financial Monitoring

 

This module consolidates financial information across the other modules.

 

Each project must have a financial overview.

 

The project financial dashboard should display:

 

Original project budget.

Approved revised budget.

Total actual expenditure.

Committed expenditure.

Remaining available budget.

Outstanding employee advances.

Supplier balances.

Subcontractor balances.

Procurement commitments.

Material expenditure.

Labour expenditure.

Budget utilization percentage.

 

## Project Cost Calculation

 

The application must distinguish between cash movement and expenditure recognition.

 

For example, when UGX 5 million is issued to a site manager, that is initially an advance or funds issued, not automatically UGX 5 million of final project expenditure.

 

When the employee accounts for UGX 4 million in accepted expenses and returns UGX 1 million, the project expenditure is UGX 4 million.

 

The financial dashboard must avoid counting both the advance and the subsequent expenses as separate costs.

 

The application should also distinguish:

 

Actual costs.

Outstanding advances.

Supplier liabilities.

Approved but unpaid commitments.

Cash disbursements.

 

The project financial summary must be derived from the underlying transaction records, not manually entered totals.

 

# 5.13 Reports and Analytics

 

The application must provide management reports.

 

## Company-Level Reports

 

Company-wide project financial summary.

Project expenditure comparison.

Active project overview.

Outstanding employee accountabilities.

Supplier balances.

Outstanding purchase orders.

Project budget utilization.

Monthly expenditure trends.

 

## Project-Level Reports

 

Project budget versus actual expenditure.

Expenditure by category.

Site expenditure comparison.

Employee advances and accountabilities.

Supplier transaction statements.

Material movement reports.

Labour expenditure.

Subcontractor payment reports.

Project cost summary.

 

## Employee Reports

 

Advances received.

Total accountable expenditure.

Outstanding balances.

Returned funds.

Overdue accountabilities.

 

## Financial Statements and Accounting Reports

 

Trial balance.

Income statement (profit and loss), for the company and for each project.

Balance sheet.

General ledger, with every figure traceable to its source record.

Cash book for each money account.

Aged payables (what is owed to suppliers, by days overdue).

Aged receivables (what clients owe, by days overdue).

Withholding tax summary.

VAT summary.

These are specified in §5.16.

 

## Reporting Requirements

 

Reports should support:

 

Date filters.

Project filters.

Site filters.

Employee filters.

Category filters.

PDF export.

Excel export.

 

All reports must respect user permissions.

 

# 5.14 Notifications

 

The system should notify relevant users about important events.

 

Examples:

 

A financial request has been submitted.

A request has been approved.

A request has been rejected.

A payment has been recorded.

An accountability is overdue.

A purchase order has been approved.

Materials have been received.

A project is approaching its budget limit.

A supplier payment is overdue.

 

Initial notification channels:

 

In-app notifications.

Email.

 

SMS and WhatsApp integrations may be added as optional capabilities.

 

# 5.15 Audit Trail and Activity History

 

Financial accountability requires a reliable activity history.

 

The system must record significant user actions.

 

Examples:

 

Created a financial request.

Approved a request.

Rejected an accountability.

Recorded a payment.

Modified a purchase order.

Received materials.

Issued materials.

Adjusted stock.

Revised a project budget.

 

Audit records should contain:

 

User.

Action.

Affected record.

Date and time.

Previous values where relevant.

New values where relevant.

Reason or comments where required.

 

Approved and posted financial transactions must not be silently edited or deleted.

 

Corrections should use controlled reversal, adjustment or amendment workflows that preserve the original history.

 

 

# 5.16 Accounting and Financial Statements

 

The operational records in this document (payments, supplier invoices, advances, accountabilities, client certificates and receipts) must also keep a complete double-entry set of books, so that the company can produce its financial statements from SiteLedger without re-entering anything in a separate accounting package.

The accounting is a consequence of the operational records, not a second place to type them. Users record what happened (a payment, an invoice, an accepted expense) and the system writes the journal entry.

 

## Chart of Accounts

 

Each company must have a chart of accounts made up of five account types: assets, liabilities, equity, income and expenses.

A new company must start with a default chart suited to a Ugandan contractor, including:

Bank, cash and mobile money accounts.

Staff advances (money issued to employees and not yet accounted for).

Accounts payable (suppliers) and retention payable (subcontractors).

Accounts receivable (clients), retention receivable and client advances received.

Withholding tax payable and recoverable, VAT payable and recoverable, PAYE and NSSF payable.

Contract revenue.

Project cost accounts, linked to the company's cost categories.

Overheads (head office costs not charged to a project).

Retained earnings and owner's capital.

Finance users may add as many further accounts as the company needs, and rename or switch off accounts. An account that has entries cannot be deleted. Accounts that posting relies on cannot be switched off.

Accounts that a subledger maintains (accounts payable, accounts receivable, staff advances, retention, tax accounts) are control accounts. They can only be changed through their own records, never by a manual journal.

Each cost category must map to a project cost account, so that every project cost lands in the right account without the user choosing one. Adding a cost category creates its project cost account, unless Finance points it at an existing one.

 

## Money Accounts

 

The company must be able to register the places its money is kept: bank accounts, cash (for example petty cash at a site) and mobile money wallets.

Each money account is backed by one ledger account. Its balance is derived from the ledger, never typed in.

Every payment, receipt, return of unused cash and transfer must name the money account it went through.

The system must support transfers between money accounts, opening balances and bank charges.

Bank reconciliation (ticking entries against the bank statement until the balances agree) should be supported.

 

## Automatic Posting

 

Each of the following records must post a balanced journal entry when it takes effect:

| Record | Debit | Credit |
|---|---|---|
| Supplier invoice | Project cost account (from its cost category) | Accounts payable |
| Supplier credit note | Accounts payable | Project cost account |
| Payment to a supplier against invoices | Accounts payable (the gross amount) | Money account, and withholding tax payable for any tax withheld |
| Payment to a supplier with no invoice | Project cost account | Money account |
| Money issued to an employee (advance) | Staff advances | Money account |
| Accountability line accepted | Project cost account | Staff advances |
| Unused cash returned | Money account | Staff advances |
| Advance written off | Advance write-offs (expense) | Staff advances |
| Client certificate | Accounts receivable, retention receivable, client advances (recovery) | Contract revenue, VAT payable |
| Client receipt | Money account, withholding tax recoverable | Accounts receivable |
| Transfer between money accounts | Receiving account | Sending account |

Project cost and revenue lines must carry the project, the site (where known) and the cost category, so that project profit and loss comes straight from the ledger.

An approved request that has not been paid posts nothing. Approval is a commitment, not a transaction.

 

## Manual Journals

 

Finance users may record manual journals for things no operational record covers, such as depreciation, accruals, loan interest or corrections between accounts.

Preparing a journal and posting it must be separate permissions, so the same person need not do both.

A manual journal must not touch a control account.

 

## Periods and Year End

 

Each company has financial years divided into accounting periods (normally months).

A closed period accepts no new entries, reversals or corrections. Anything that belongs to it must be posted in an open period.

At year end, income and expense accounts are closed to retained earnings. The closed year's income statement must still report what it earned.

 

## Accounting Rules

 

Every journal entry must balance: total debits equal total credits.

A posted journal entry is never edited or deleted. A mistake is corrected by a reversing entry, which keeps both on record.

Every journal entry must link back to the record that created it.

Each control account must always equal its subledger: accounts payable equals what is owed on supplier invoices, staff advances equals what is outstanding on advances, accounts receivable equals what clients owe.

The project costs in the ledger must equal the project actual expenditure in the expense register and on the dashboards. The two must never disagree.

The system must provide a check that verifies these rules and reports any difference.

The books are kept on an accrual basis: a supplier invoice is a cost when it is received, and a client certificate is revenue when it is certified.

All amounts are in Uganda shillings. Multi-currency is outside the initial scope.

 

## Financial Statements

 

The trial balance must show opening, movement and closing balances for every account, and state whether total debits equal total credits.

The income statement must show revenue less costs for any period, for the whole company or one project, grouped by account group, with an optional comparison to the previous period.

The balance sheet must show assets, liabilities and equity at a date and must balance, including profit not yet closed to retained earnings.

The general ledger must show, for each account, the opening balance, every entry with a running balance, and the closing balance, and each entry must open the record behind it.

All financial statements must support date and project filters, Excel export and PDF export, and must respect user permissions.

 

 

# 6. Important Business Rules

 

The following rules are mandatory.

 

1. Every project-related financial transaction must belong to a company and project.

2. Site-specific transactions must reference the appropriate site.

3. Every financial request must have an identifiable requester.

4. Users must not approve their own requests by default.

5. An approval does not automatically mean that money has been paid.

6. Payment records must be separate from approval records.

7. Employee advances must not automatically count as final expenses.

8. Accountabilities must be reviewed before being accepted.

9. Unused advances must be recorded as returned or outstanding.

10. An expense must not be counted twice.

11. Material movements must always maintain stock history.

12. Stock balances must be derived from recorded movements.

13. Approved budgets must retain their revision history.

14. Every supplier payment must be associated with a supplier and relevant financial record.

15. Financial records must have traceable references.

16. Transactions must not cross company boundaries.

17. Users must only access authorized projects and sites.

18. Historical transactions must remain available after project completion.

19. Financial totals must be calculated consistently using decimal monetary precision.

20. All critical financial actions must be auditable.

21. Every financial transaction must post a balanced journal entry, and journal entries must never be edited or deleted.

22. Control accounts must always equal their subledgers.

23. Closed accounting periods must not accept new entries.

 

 

# 7. Main Application Workflows

 

## Workflow A: Project Financial Request

 

Site Manager → Create Request → Submit → Project Manager Review → Finance/Director Approval → Payment Processing → Disbursement Recorded.

 

## Workflow B: Employee Accountability

 

Advance Issued → Employee Executes Activity → Expenses Submitted → Supporting Documents Attached → Finance Review → Expenses Accepted → Unused Funds Returned or Balance Remains Outstanding → Advance Closed.

 

## Workflow C: Material Procurement

 

Material Requirement → Purchase Request → Approval → Supplier Selection → Purchase Order → Delivery → Goods Received → Stock Updated → Supplier Invoice Recorded → Payment Processed.

 

## Workflow D: Material Consumption

 

Material Available → Site Requests Materials → Issue Approved → Materials Issued → Site Usage Recorded → Stock Balance Updated.

 

## Workflow E: Project Financial Monitoring

 

Financial Requests + Payments + Accountabilities + Procurement + Supplier Liabilities + Material Costs → Project Financial Summary → Budget Variance Analysis → Management Review.

 

 

# 8. Main Dashboard Requirements

 

## 8.1 Company Dashboard

 

The company dashboard should provide a consolidated view of the business.

 

Key indicators:

 

Total active projects.

Total approved project budgets.

Total actual expenditure.

Total committed expenditure.

Outstanding employee advances.

Outstanding supplier balances.

Pending approvals.

Projects exceeding budget thresholds.

 

The dashboard should also include:

 

Recent financial activities.

Pending actions.

Project expenditure comparisons.

Monthly spending trends.

Projects requiring management attention.

 

## 8.2 Project Dashboard

 

Each project should have its own dashboard.

 

It should display:

 

Project details.

Budget summary.

Actual expenditure.

Committed costs.

Remaining budget.

Outstanding advances.

Supplier liabilities.

Material stock summary.

Recent transactions.

Pending requests.

Project expenditure by category.

 

## 8.3 Site Dashboard

 

The site dashboard should focus on operational activities.

 

It should display:

 

Site budget allocation.

Site expenditure.

Pending financial requests.

Advances issued.

Outstanding accountabilities.

Materials available.

Recent material movements.

Labour expenditure.

Recent site activities.

 

 

# 9. Non-Functional Requirements

 

## 9.1 Security

 

Secure authentication.

Role-based authorization.

Company-level data isolation.

Secure file uploads.

Protection against unauthorized financial modifications.

Audit logging.

Secure password handling.

Session management.

 

## 9.2 Performance

 

Dashboard queries should be optimized.

Large transaction histories should use pagination.

Reports should support large datasets.

Database indexes should be applied to frequently queried fields.

Heavy report generation should be handled efficiently.

 

## 9.3 Reliability

 

Financial operations must use database transactions where appropriate.

Duplicate financial submissions must be prevented.

Critical workflows must maintain data consistency.

Important records must not be lost during partial failures.

 

## 9.4 Usability

 

Responsive web interface.

Mobile-friendly site operations.

Clear financial summaries.

Simple transaction entry.

Consistent navigation.

Clear status indicators.

Minimal unnecessary data entry.

Accessible forms and validation messages.

 

## 9.5 Localization

 

Initial localization requirements:

 

Primary currency: UGX.

Configurable date format.

Uganda-compatible telephone number fields.

Uganda-oriented supplier and business information.

Support for common local payment references.

Timezone: Africa/Kampala.

 

 

# 10. Technical Direction

 

The implementation should follow the existing Laravel ecosystem and established development standards.

 

## Recommended Stack

 

Backend: Laravel 12 or the latest approved compatible Laravel version.

Frontend: Vue 3 with Inertia.js.

Styling: Tailwind CSS.

UI components: shadcn-vue where appropriate.

Database: MySQL or MariaDB.

Authentication: Laravel-compatible authentication solution.

Authorization: Role and permission-based access control.

File storage: Laravel filesystem abstraction.

Queue processing: Laravel queues where required.

 

The technology stack may be adjusted only when there is a documented technical justification.

 

## 10.1 Architectural Requirements

 

The application should be modular.

 

Recommended domain boundaries:

 

Organization

Projects

Sites

Budgets

Financial Requests

Advances

Expenses

Procurement

Suppliers

Inventory

Labour

Subcontractors

Reporting

Notifications

Audit

 

Business logic should not be concentrated inside controllers or frontend components.

 

Use dedicated services, actions or domain-oriented classes where appropriate.

 

Financial calculations must be handled on the backend.

 

Frontend values must never be trusted as authoritative financial calculations.

 

## 10.2 Database Design Principles

 

Use consistent naming conventions.

Use foreign keys where appropriate.

Include company ownership on tenant-owned records.

Use decimal types for financial amounts.

Maintain transaction references.

Use appropriate database indexes.

Preserve historical financial records.

Support soft deletion only where appropriate.

Avoid storing calculated totals as independent sources of truth.

Maintain stock movements instead of relying exclusively on manually updated quantities.

 

The database design must be documented before implementation.

 

 

# 11. MVP Scope

 

The first release must focus on solving the core financial accountability problem.

 

It should not attempt to implement every possible construction management feature.

 

## Phase 1: Core MVP

 

Mandatory modules:

 

1. Company management.

2. User management and permissions.

3. Project management.

4. Site management.

5. Project budgets.

6. Financial requests and approvals.

7. Payment recording.

8. Employee advances.

9. Expense accountability.

10. Supplier management.

11. Basic expense reports.

12. Project financial dashboard.

13. Audit trail.

14. General ledger with automatic posting, money accounts and accounting periods.

15. Financial statements: trial balance, income statement, balance sheet and general ledger.

 

**MVP success condition:**

 

A construction company must be able to create projects, allocate budgets, issue money to site personnel, receive accountabilities, record expenses and determine how much each project has actually spent.

 

## Phase 2: Procurement and Materials

 

Modules:

 

1. Purchase requests.

2. Purchase approvals.

3. Purchase orders.

4. Goods received.

5. Material inventory.

6. Material transfers.

7. Material issuance.

8. Stock adjustments.

9. Supplier payment tracking.

10. Material movement reports.

 

**Success condition:**

 

Management can trace materials from procurement and receipt to storage, issuance and consumption.

 

## Phase 3: Advanced Project Cost Control

 

Modules:

 

1. Labour management.

2. Subcontractor management.

3. Project cost forecasting.

4. Advanced budget variance analysis.

5. Multi-site cost comparison.

6. Advanced analytics.

7. Optional mobile/offline site workflows.

8. External integrations.

 

**Success condition:**

 

Management can assess the financial performance of individual projects and identify cost overruns before project completion.

 

 

# 12. Features Explicitly Outside Initial Scope

 

To prevent unnecessary complexity, the initial product must not attempt to become:

 

A complete accounting system for businesses outside construction. SiteLedger keeps a construction company's general ledger and produces its financial statements (§5.16), but it does not aim to cover every accounting need of every business: multi-currency, fixed asset registers, inventory valuation, consolidation and bank feeds are outside the initial scope.

A payroll system.

A full human resource management system.

A CAD or architectural design application.

A building information modelling platform.

A complete construction project scheduling system.

A tax filing application. SiteLedger reports VAT and withholding tax figures but does not file returns.

A banking application.

 

The product should focus on financial accountability, procurement and materials control.

 

 

# 13. Key Product Success Metrics

 

The platform should be evaluated using measurable business outcomes.

 

Suggested metrics:

 

1. Percentage of advances accounted for within the required period.

2. Number and value of overdue accountabilities.

3. Percentage of project expenditure supported by evidence.

4. Percentage of expenditure processed through approved workflows.

5. Budget variance per project.

6. Time taken to produce project expenditure reports.

7. Number of unexplained stock adjustments.

8. Percentage of material receipts and issues properly recorded.

9. Number of active projects managed per customer.

10. Monthly active organizational users.

 

The platform should aim to reduce the time management spends chasing financial information and increase the percentage of transactions that are properly accounted for.

 

 

# 14. Development Acceptance Criteria

 

The MVP should not be considered complete until the following scenarios work correctly.

 

### Scenario 1: Create a project

 

An authorized user creates a project.

The project is assigned a manager.

A budget is defined.

One or more sites are created.

Authorized users can access the project.

 

### Scenario 2: Request and issue money

 

A site manager submits a financial request.

An authorized manager approves it.

Finance records the disbursement.

The payment is linked to the original request.

The transaction appears in the appropriate project records.

 

### Scenario 3: Account for an advance

 

An employee receives UGX 1,000,000.

The employee submits expenses worth UGX 800,000.

Finance reviews and accepts the expenses.

The remaining UGX 200,000 is identified.

The employee records the return of UGX 200,000.

The advance is closed.

Project expenditure reflects UGX 800,000, not UGX 1,000,000 plus UGX 800,000.

 

### Scenario 4: Reject an accountability

 

An employee submits an expense.

Finance identifies inadequate evidence.

Finance rejects or returns the expense with a reason.

The employee can correct and resubmit it.

The original review history remains available.

 

### Scenario 5: Monitor project budgets

 

A project has an approved budget.

Expenses and relevant commitments are recorded.

Actual expenditure is calculated.

Remaining budget is displayed.

Budget variances are identifiable.

Historical budget revisions remain accessible.

 

### Scenario 6: Enforce permissions

 

A site manager cannot access unrelated projects.

A site manager cannot approve their own request.

A read-only user cannot modify transactions.

One company's users cannot access another company's records.

 

### Scenario 7: Audit financial changes

 

An approved financial record cannot be silently deleted.

Corrections preserve the original record.

The system identifies who performed each critical action.

Historical values and relevant reasons can be reviewed.

 

 

### Scenario 8: Keep the books

 

UGX 5,000,000 is paid from the company's bank account to a site manager as an advance.

The trial balance shows Staff advances up by 5,000,000 and Bank down by 5,000,000. No project cost is recorded.

The site manager accounts for 4,000,000 of accepted expenses and returns 1,000,000.

The project's income statement shows costs of 4,000,000, equal to the project's actual expenditure on its dashboard.

Staff advances for that employee return to zero.

A supplier invoice of 2,000,000 is recorded and later paid with 6% withholding tax.

Accounts payable for that supplier returns to zero, Bank falls by 1,880,000 and withholding tax payable rises by 120,000.

The trial balance balances and the balance sheet balances.

A user tries to record an entry dated in a closed period and is refused.

 

# 15. AI Development Agent Instructions

 

This section is mandatory for any AI coding agent working on the project.

 

## 15.1 Source of Truth

 

This PRD is the primary product reference.

 

The agent must understand the product before implementing features.

 

Do not independently reinterpret the product as a generic accounting system, ERP, inventory application or project management tool.

 

Where requirements are unclear, identify the ambiguity and request clarification rather than inventing business rules.

 

## 15.2 Development Approach

 

Development must proceed incrementally.

 

Follow this sequence:

 

1. Understand the requirements.

2. Analyze the proposed architecture.

3. Identify dependencies.

4. Design the database.

5. Define business rules.

6. Implement backend functionality.

7. Implement frontend interfaces.

8. Add validation and authorization.

9. Write automated tests.

10. Verify acceptance criteria.

11. Document completed functionality.

 

Do not implement all modules simultaneously.

 

Each module must have a defined scope and completion criteria.

 

## 15.3 Financial Integrity

 

Financial correctness is more important than interface complexity.

 

The agent must:

 

Never calculate authoritative financial totals only on the frontend.

Prevent duplicate expense recognition.

Distinguish advances from actual expenses.

Preserve transaction histories.

Implement approval and payment as separate states.

Maintain consistent stock movements.

Use database transactions for critical operations.

Test financial calculations with realistic scenarios.

 

Never use floating-point arithmetic for monetary calculations.

Post every financial transaction to the ledger through one posting service, inside the same database transaction as the record.

Verify that every journal entry balances and that control accounts equal their subledgers.

 

## 15.4 Authorization

 

Every backend operation must enforce authorization.

 

Hiding buttons in the frontend is not sufficient.

 

The agent must verify that users cannot access or modify unauthorized company, project, site or financial records through direct requests.

 

## 15.5 Code Quality

 

Follow established Laravel conventions.

Maintain separation of concerns.

Use reusable components.

Avoid unnecessary abstraction.

Avoid duplicated business logic.

Write meaningful automated tests.

Keep controllers focused.

Document complex business rules.

Follow existing project instructions and AGENTS.md files where present.

 

## 15.6 UI/UX Standards

 

The application should look and feel like professional construction business software.

 

Avoid generic AI-generated dashboard designs.

 

The interface must prioritize:

 

Financial clarity.

Clear transaction histories.

Easy data entry.

Strong filtering.

Readable tables.

Actionable dashboards.

Responsive site operations.

Consistent status and approval indicators.

 

Use realistic construction business terminology.

 

Do not overload users with unnecessary information.

 

## 15.7 Definition of Done

 

A feature is not complete merely because its interface has been created.

 

A feature is complete only when:

 

Database structures are implemented.

Backend business logic works.

Validation is implemented.

Authorization is enforced.

Frontend interactions work.

Relevant automated tests pass.

Audit requirements are satisfied.

Acceptance criteria are verified.

Documentation is updated.

 

## 15.8 Mandatory Agent Behaviour

 

Before beginning implementation, the AI agent must:

 

1. Read this PRD completely.

2. Inspect the existing project structure.

3. Read AGENTS.md and all relevant development instructions.

4. Identify existing architecture and conventions.

5. Identify missing requirements and ambiguities.

6. Propose an implementation roadmap.

7. Present the proposed database architecture.

8. Wait for approval before starting substantial implementation.

 

The AI agent must not begin by generating the entire application in one operation.

 

Work module by module, verify each module and obtain review before proceeding to the next.

 

 

# 16. Final Product Definition

 

SiteLedger is a construction project financial and materials accountability platform.

 

Its central responsibility is to provide construction company management with a reliable answer to five questions:

 

1. How much money was allocated to each project?

2. How much money has actually been spent?

3. Who received and accounted for the money?

4. What materials were purchased, received and consumed?

5. Is each project operating within its approved financial limits?

 

The application succeeds when management no longer has to depend on scattered WhatsApp messages, paper receipts, disconnected spreadsheets and verbal explanations to understand what is happening financially at construction sites.

 

**Product positioning:**

 

"Complete financial accountability for every construction project."

 

**End of Document**