<?php

use App\Models\AuditLog;
use App\Models\CostCategory;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\Site;
use App\Models\Supplier;
use App\Models\SupplierCreditNote;
use App\Models\SupplierInvoice;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

const INVOICE_RECORDER_ABILITIES = ['suppliers.view', 'suppliers.record-invoice', 'suppliers.record-credit', 'projects.view-all'];

/**
 * @return array<string, mixed>
 */
function invoiceFor(Project $project, CostCategory $category, array $overrides = []): array
{
    return [
        'project_id' => $project->id,
        'cost_category_id' => $category->id,
        'invoice_number' => 'INV-LS-2440',
        'description' => 'Y16 bars, 150 lengths',
        'invoice_date' => today()->subDays(2)->toDateString(),
        'due_date' => today()->addDays(58)->toDateString(),
        'amount' => '22800000',
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->finance = User::factory()->withAbilities(INVOICE_RECORDER_ABILITIES)->create();
    $this->supplier = Supplier::factory()->forCompanyOf($this->finance)->create();
    $this->project = Project::factory()->create(['company_id' => $this->finance->company_id]);
    $this->category = CostCategory::factory()->create(['company_id' => $this->finance->company_id]);
});

test('an invoice is recorded against a project and audited', function () {
    $this->actingAs($this->finance)
        ->from(route('suppliers.invoices.index', $this->supplier))
        ->post(route('suppliers.invoices.store', $this->supplier), invoiceFor($this->project, $this->category))
        ->assertRedirect(route('suppliers.invoices.index', $this->supplier));

    $invoice = SupplierInvoice::query()->sole();

    expect($invoice)
        ->supplier_id->toBe($this->supplier->id)
        ->company_id->toBe($this->finance->company_id)
        ->recorded_by->toBe($this->finance->id)
        ->amount->toBe('22800000.00')
        ->and(AuditLog::query()->where('subject_type', $invoice->getMorphClass())->where('subject_id', $invoice->id)->value('description'))
        ->toBe("Recorded invoice INV-LS-2440 from {$this->supplier->reference} {$this->supplier->name} for 22,800,000.");
});

test('invoice details are validated', function (Closure $overrides, string $field) {
    SupplierInvoice::factory()->forSupplier($this->supplier)->create(['invoice_number' => 'INV-TAKEN']);

    $this->actingAs($this->finance)
        ->post(route('suppliers.invoices.store', $this->supplier), invoiceFor($this->project, $this->category, $overrides($this)))
        ->assertSessionHasErrors($field);

    expect(SupplierInvoice::query()->count())->toBe(1);
})->with([
    'invoice number already recorded for this supplier' => [fn () => ['invoice_number' => 'INV-TAKEN'], 'invoice_number'],
    'due before it was invoiced' => [fn () => ['due_date' => today()->subDays(3)->toDateString()], 'due_date'],
    'dated in the future' => [fn () => ['invoice_date' => today()->addDay()->toDateString()], 'invoice_date'],
    'zero amount' => [fn () => ['amount' => '0'], 'amount'],
    'another company\'s project' => [fn () => ['project_id' => Project::factory()->create()->id], 'project_id'],
    'another company\'s category' => [fn () => ['cost_category_id' => CostCategory::factory()->create()->id], 'cost_category_id'],
    'a site of another project' => [fn ($test) => ['site_id' => Site::factory()->create(['company_id' => $test->finance->company_id])->id], 'site_id'],
]);

test('an invoice may only be charged to a project the recorder can see', function () {
    $scoped = User::factory()->withAbilities(['suppliers.view', 'suppliers.record-invoice'])->create(['company_id' => $this->finance->company_id]);

    $this->actingAs($scoped)
        ->post(route('suppliers.invoices.store', $this->supplier), invoiceFor($this->project, $this->category))
        ->assertSessionHasErrors('project_id');
});

test('recording an invoice needs suppliers.record-invoice and an active supplier', function () {
    $viewer = User::factory()->withAbilities(['suppliers.view'])->create(['company_id' => $this->finance->company_id]);
    $switchedOff = Supplier::factory()->forCompanyOf($this->finance)->inactive()->create();

    $this->actingAs($viewer)->post(route('suppliers.invoices.store', $this->supplier), invoiceFor($this->project, $this->category))->assertForbidden();
    $this->actingAs($this->finance)->post(route('suppliers.invoices.store', $switchedOff), invoiceFor($this->project, $this->category))->assertForbidden();

    expect(SupplierInvoice::query()->count())->toBe(0);
});

test('a credit note reduces what is owed, but never below zero', function () {
    $invoice = SupplierInvoice::factory()->forSupplier($this->supplier)->create(['amount' => '43440000']);
    $credit = ['supplier_invoice_id' => $invoice->id, 'credit_note_number' => 'CN-LS-118', 'reason' => '12 damaged lengths', 'credit_date' => today()->toDateString(), 'amount' => '1440000'];

    $this->actingAs($this->finance)
        ->post(route('suppliers.credit-notes.store', $this->supplier), $credit)
        ->assertSessionHasNoErrors();

    $this->actingAs($this->finance)
        ->post(route('suppliers.credit-notes.store', $this->supplier), [...$credit, 'credit_note_number' => 'CN-LS-119', 'amount' => '42000000.01'])
        ->assertSessionHasErrors(['amount' => "The credit can't be more than the 42,000,000 still owed on {$invoice->invoice_number}."]);

    expect(SupplierCreditNote::query()->sole())
        ->supplier_id->toBe($this->supplier->id)
        ->amount->toBe('1440000.00');
});

test('a credit note must be against one of this supplier\'s invoices', function () {
    $otherSupplier = Supplier::factory()->forCompanyOf($this->finance)->create();
    $theirInvoice = SupplierInvoice::factory()->forSupplier($otherSupplier)->create();

    $this->actingAs($this->finance)
        ->post(route('suppliers.credit-notes.store', $this->supplier), ['supplier_invoice_id' => $theirInvoice->id, 'credit_note_number' => 'CN-1', 'reason' => 'Wrong', 'credit_date' => today()->toDateString(), 'amount' => '1000'])
        ->assertSessionHasErrors('supplier_invoice_id');
});

test('recording a credit note needs suppliers.record-credit', function () {
    $recorder = User::factory()->withAbilities(['suppliers.view', 'suppliers.record-invoice'])->create(['company_id' => $this->finance->company_id]);
    $invoice = SupplierInvoice::factory()->forSupplier($this->supplier)->create();

    $this->actingAs($recorder)
        ->post(route('suppliers.credit-notes.store', $this->supplier), ['supplier_invoice_id' => $invoice->id, 'credit_note_number' => 'CN-1', 'reason' => 'Damaged', 'credit_date' => today()->toDateString(), 'amount' => '1000'])
        ->assertForbidden();
});

test('invoices and credit notes are never edited or deleted', function () {
    $invoice = SupplierInvoice::factory()->forSupplier($this->supplier)->create();
    $credit = SupplierCreditNote::factory()->against($invoice)->create();

    expect(fn () => $invoice->update(['amount' => '1']))->toThrow(LogicException::class)
        ->and(fn () => $invoice->delete())->toThrow(LogicException::class)
        ->and(fn () => $credit->update(['amount' => '1']))->toThrow(LogicException::class)
        ->and(fn () => $credit->delete())->toThrow(LogicException::class);
});

test('the profile shows the balance, overdue amount, statement and open invoices', function () {
    $this->travelTo('2026-12-06');
    $overdue = SupplierInvoice::factory()->forSupplier($this->supplier)->create(['invoice_number' => 'INV-LS-2402', 'invoice_date' => '2026-11-20', 'due_date' => '2026-11-20', 'amount' => '6290000']);
    $open = SupplierInvoice::factory()->forSupplier($this->supplier)->create(['invoice_number' => 'INV-LS-2431', 'invoice_date' => '2026-11-28', 'due_date' => '2027-01-27', 'amount' => '43440000']);
    SupplierCreditNote::factory()->against($open)->create(['credit_date' => '2026-12-02', 'amount' => '1440000']);
    $settled = SupplierInvoice::factory()->forSupplier($this->supplier)->create(['invoice_number' => 'INV-OLD', 'invoice_date' => '2026-06-15', 'due_date' => '2026-06-30', 'amount' => '500000']);
    SupplierCreditNote::factory()->against($settled)->create(['credit_date' => '2026-06-20', 'amount' => '500000']);

    $this->actingAs($this->finance)
        ->get(route('suppliers.show', $this->supplier))
        ->assertInertia(fn (Assert $page) => $page
            ->component('suppliers/Show')
            ->where('fiscalYear', 'FY 2026/27')
            ->where('figures.purchases.formatted', '49,730,000')
            ->where('figures.credited.formatted', '(1,440,000)')
            ->where('figures.balance.formatted', '48,290,000')
            ->where('figures.overdue.formatted', '6,290,000')
            ->where('statement.opening.formatted', '0')
            ->has('statement.rows', 3)
            ->where('statement.rows.2.balance.formatted', '48,290,000')
            ->where('statement.closing.formatted', '48,290,000')
            ->has('openInvoices.rows', 2)
            ->where('openInvoices.rows.0.invoice_number', 'INV-LS-2402')
            ->where('openInvoices.rows.0.days_late', 16)
            ->where('openInvoices.rows.1.owed.formatted', '42,000,000')
            ->where('openInvoiceCount', 2));
});

test('the list shows each supplier\'s figures, largest balance first, and filters by balance', function () {
    $this->travelTo('2026-12-06');
    $smaller = Supplier::factory()->forCompanyOf($this->finance)->create(['name' => 'Aardvark Hardware']);
    SupplierInvoice::factory()->forSupplier($smaller)->create(['amount' => '1000000', 'invoice_date' => '2026-12-01', 'due_date' => '2026-12-10']);
    SupplierInvoice::factory()->forSupplier($this->supplier)->overdue()->create(['amount' => '5000000']);
    Supplier::factory()->forCompanyOf($this->finance)->create(['name' => 'Nothing Owed Ltd']);

    $this->actingAs($this->finance)
        ->get(route('suppliers.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->has('suppliers.data', 3)
            ->where('suppliers.data.0.id', $this->supplier->id)
            ->where('suppliers.data.0.balance.formatted', '5,000,000')
            ->where('suppliers.data.0.has_overdue', true)
            ->where('suppliers.data.1.id', $smaller->id)
            ->where('figures.owed.formatted', '6,000,000')
            ->where('figures.owed_suppliers', 2)
            ->where('figures.overdue_invoices', 1)
            ->where('figures.due_soon.formatted', '1,000,000')
            ->where('total.suppliers', 2));

    $this->actingAs($this->finance)
        ->get(route('suppliers.index', ['balance' => 'overdue']))
        ->assertInertia(fn (Assert $page) => $page
            ->has('suppliers.data', 1)
            ->where('suppliers.data.0.id', $this->supplier->id));
});

test('another company\'s supplier invoices cannot be reached', function () {
    $theirs = Supplier::factory()->create();

    $this->actingAs($this->finance)->get(route('suppliers.invoices.index', $theirs))->assertNotFound();
    $this->actingAs($this->finance)->post(route('suppliers.invoices.store', $theirs), invoiceFor($this->project, $this->category))->assertNotFound();
});

test('the dialogs\' choices load only when asked for, limited to what the recorder may use', function () {
    $hidden = Project::factory()->create(['company_id' => $this->finance->company_id]);
    $scoped = User::factory()->withAbilities(['suppliers.view', 'suppliers.record-invoice', 'suppliers.record-credit'])->create(['company_id' => $this->finance->company_id]);
    ProjectAssignment::factory()->create(['project_id' => $this->project->id, 'user_id' => $scoped->id]);
    $invoice = SupplierInvoice::factory()->forSupplier($this->supplier)->create(['amount' => '43440000']);
    SupplierCreditNote::factory()->against($invoice)->create(['amount' => '1440000']);

    $this->actingAs($scoped)
        ->get(route('suppliers.show', $this->supplier))
        ->assertInertia(fn (Assert $page) => $page
            ->missing('invoiceForm')
            ->reloadOnly('invoiceForm', fn (Assert $reload) => $reload
                ->where('invoiceForm.projects', [['value' => $this->project->id, 'label' => $this->project->name]])
                ->where('invoiceForm.openInvoices.0.value', $invoice->id)
                ->where('invoiceForm.openInvoices.0.owed', '42000000')));

    expect($hidden->isVisibleTo($scoped))->toBeFalse();
});
