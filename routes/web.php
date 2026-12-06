<?php

use App\Http\Controllers\Budgets\BudgetController;
use App\Http\Controllers\Budgets\BudgetRevisionController;
use App\Http\Controllers\DesignSystemController;
use App\Http\Controllers\Projects\ProjectAssignmentController;
use App\Http\Controllers\Projects\ProjectContractController;
use App\Http\Controllers\Projects\ProjectController;
use App\Http\Controllers\Projects\ProjectGuaranteeController;
use App\Http\Controllers\Projects\ProjectSiteController;
use App\Http\Controllers\Settings\ApprovalRuleController;
use App\Http\Controllers\Settings\CostCategoryController;
use App\Http\Controllers\Suppliers\SupplierController;
use App\Http\Controllers\Suppliers\SupplierInvoiceController;
use Illuminate\Support\Facades\Route;

// SiteLedger has no public landing page: guests are sent on to sign in.
Route::redirect('/', '/dashboard')->name('home');

Route::middleware(['auth', 'verified'])->group(function () {
    Route::inertia('dashboard', 'Dashboard')->name('dashboard');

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
    Route::get('suppliers/{supplier}/invoices/create', [SupplierInvoiceController::class, 'create'])->name('suppliers.invoices.create');
    Route::post('suppliers/{supplier}/invoices', [SupplierInvoiceController::class, 'store'])->name('suppliers.invoices.store');
    Route::get('suppliers/{supplier}/credit-notes/create', [SupplierInvoiceController::class, 'createCreditNote'])->name('suppliers.credit-notes.create');
    Route::post('suppliers/{supplier}/credit-notes', [SupplierInvoiceController::class, 'storeCreditNote'])->name('suppliers.credit-notes.store');

    Route::get('company/approval-rules', [ApprovalRuleController::class, 'edit'])->name('approval-rules.edit');
    Route::put('company/approval-rules', [ApprovalRuleController::class, 'update'])->name('approval-rules.update');
    Route::get('company/cost-categories', [CostCategoryController::class, 'index'])->name('cost-categories.index');
    Route::post('company/cost-categories', [CostCategoryController::class, 'store'])->name('cost-categories.store');
    Route::put('company/cost-categories/{costCategory}', [CostCategoryController::class, 'update'])->name('cost-categories.update');
});

if (app()->environment('local')) {
    Route::get('design', DesignSystemController::class)->middleware('auth')->name('design');
}

require __DIR__.'/settings.php';
