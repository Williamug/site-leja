<?php

use App\Http\Controllers\Access\AcceptInvitationController;
use App\Http\Controllers\Access\RoleController;
use App\Http\Controllers\Access\UserController;
use App\Http\Controllers\Access\UserInvitationController;
use App\Http\Controllers\Audit\AuditTrailController;
use App\Http\Controllers\Budgets\BudgetController;
use App\Http\Controllers\Budgets\BudgetRevisionController;
use App\Http\Controllers\DesignSystemController;
use App\Http\Controllers\Projects\ProjectAssignmentController;
use App\Http\Controllers\Projects\ProjectContractController;
use App\Http\Controllers\Projects\ProjectController;
use App\Http\Controllers\Projects\ProjectGuaranteeController;
use App\Http\Controllers\Projects\ProjectSiteController;
use App\Http\Controllers\Settings\ApprovalRuleController;
use App\Http\Controllers\Settings\CompanySettingsController;
use App\Http\Controllers\Settings\CostCategoryController;
use App\Http\Controllers\Settings\PaymentMethodController;
use App\Http\Controllers\Suppliers\SupplierController;
use App\Http\Controllers\Suppliers\SupplierInvoiceController;
use Illuminate\Support\Facades\Route;

// SiteLedger has no public landing page: guests are sent on to sign in.
Route::redirect('/', '/dashboard')->name('home');

// The link in an invitation email (D19). Open to guests: the token is the key.
Route::get('invitations/{token}', [AcceptInvitationController::class, 'show'])->name('invitations.show');
Route::post('invitations/{token}', [AcceptInvitationController::class, 'store'])->middleware('throttle:10,1')->name('invitations.accept');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->middleware('can:dashboard.view')->name('dashboard');

    Route::resource('projects', ProjectController::class)->except('destroy');

    Route::scopeBindings()->group(function () {
        Route::get('projects/{project}/sites', [ProjectSiteController::class, 'index'])->name('projects.sites.index');
        Route::get('projects/{project}/contract', ProjectContractController::class)->name('projects.contract');
        Route::post('projects/{project}/sites', [ProjectSiteController::class, 'store'])->name('projects.sites.store');
        Route::put('projects/{project}/sites/{site}', [ProjectSiteController::class, 'update'])->name('projects.sites.update');
        Route::post('projects/{project}/assignments', [ProjectAssignmentController::class, 'store'])->name('projects.assignments.store');
        Route::post('projects/{project}/guarantees', [ProjectGuaranteeController::class, 'store'])->name('projects.guarantees.store');
        Route::put('projects/{project}/guarantees/{guarantee}', [ProjectGuaranteeController::class, 'update'])->name('projects.guarantees.update');
        Route::delete('projects/{project}/assignments/{assignment}', [ProjectAssignmentController::class, 'destroy'])->name('projects.assignments.destroy');

        Route::get('projects/{project}/budget', [BudgetController::class, 'show'])->name('projects.budget');
        Route::post('projects/{project}/budget/revisions', [BudgetRevisionController::class, 'store'])->name('projects.budget.revisions.store');
        Route::get('projects/{project}/budget/revisions/{budgetRevision}/edit', [BudgetRevisionController::class, 'edit'])->name('projects.budget.revisions.edit');
        Route::put('projects/{project}/budget/revisions/{budgetRevision}', [BudgetRevisionController::class, 'update'])->name('projects.budget.revisions.update');
        Route::post('projects/{project}/budget/revisions/{budgetRevision}/submit', [BudgetRevisionController::class, 'submit'])->name('projects.budget.revisions.submit');
        Route::post('projects/{project}/budget/revisions/{budgetRevision}/approve', [BudgetRevisionController::class, 'approve'])->name('projects.budget.revisions.approve');
        Route::post('projects/{project}/budget/revisions/{budgetRevision}/reject', [BudgetRevisionController::class, 'reject'])->name('projects.budget.revisions.reject');
    });

    Route::resource('suppliers', SupplierController::class)->except('destroy');
    Route::get('suppliers/{supplier}/invoices', [SupplierInvoiceController::class, 'index'])->name('suppliers.invoices.index');
    Route::post('suppliers/{supplier}/invoices', [SupplierInvoiceController::class, 'store'])->name('suppliers.invoices.store');
    Route::post('suppliers/{supplier}/credit-notes', [SupplierInvoiceController::class, 'storeCreditNote'])->name('suppliers.credit-notes.store');

    Route::get('company/settings', [CompanySettingsController::class, 'edit'])->name('company-settings.edit');
    Route::put('company/settings', [CompanySettingsController::class, 'update'])->name('company-settings.update');
    Route::post('company/settings/logo', [CompanySettingsController::class, 'storeLogo'])->name('company-settings.logo.store');
    Route::delete('company/settings/logo', [CompanySettingsController::class, 'destroyLogo'])->name('company-settings.logo.destroy');
    Route::get('company/settings/logo', [CompanySettingsController::class, 'logo'])->name('company-settings.logo');
    Route::post('company/payment-methods', [PaymentMethodController::class, 'store'])->name('payment-methods.store');
    Route::put('company/payment-methods/{paymentMethod}', [PaymentMethodController::class, 'update'])->name('payment-methods.update');
    Route::get('company/approval-rules', [ApprovalRuleController::class, 'edit'])->name('approval-rules.edit');
    Route::put('company/approval-rules', [ApprovalRuleController::class, 'update'])->name('approval-rules.update');
    Route::get('company/cost-categories', [CostCategoryController::class, 'index'])->name('cost-categories.index');
    Route::post('company/cost-categories', [CostCategoryController::class, 'store'])->name('cost-categories.store');
    Route::put('company/cost-categories/{costCategory}', [CostCategoryController::class, 'update'])->name('cost-categories.update');

    // Audit (D19, design: AuditTrail). Read-only.
    Route::get('audit', [AuditTrailController::class, 'index'])->name('audit.index');
    Route::get('audit/export', [AuditTrailController::class, 'export'])->name('audit.export');

    // User management (D19): Users, and Roles & permissions.
    Route::get('users', [UserController::class, 'index'])->name('users.index');
    Route::put('users/{member}', [UserController::class, 'update'])->name('users.update');
    Route::post('users/{member}/deactivate', [UserController::class, 'deactivate'])->name('users.deactivate');
    Route::post('users/{member}/reactivate', [UserController::class, 'reactivate'])->name('users.reactivate');
    Route::post('users/invitations', [UserInvitationController::class, 'store'])->name('invitations.store');
    Route::post('users/invitations/{invitation}/resend', [UserInvitationController::class, 'resend'])->name('invitations.resend');
    Route::delete('users/invitations/{invitation}', [UserInvitationController::class, 'destroy'])->name('invitations.destroy');
    Route::get('users/roles', [RoleController::class, 'index'])->name('roles.index');
    Route::get('users/roles/create', [RoleController::class, 'create'])->name('roles.create');
    Route::post('users/roles', [RoleController::class, 'store'])->name('roles.store');
    Route::get('users/roles/{role}/edit', [RoleController::class, 'edit'])->name('roles.edit');
    Route::put('users/roles/{role}', [RoleController::class, 'update'])->name('roles.update');
    Route::delete('users/roles/{role}', [RoleController::class, 'destroy'])->name('roles.destroy');
});

if (app()->environment('local')) {
    Route::get('design', DesignSystemController::class)->middleware('auth')->name('design');
}

require __DIR__.'/settings.php';
