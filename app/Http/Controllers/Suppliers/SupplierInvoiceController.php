<?php

namespace App\Http\Controllers\Suppliers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Suppliers\RecordSupplierCreditNoteRequest;
use App\Http\Requests\Suppliers\RecordSupplierInvoiceRequest;
use App\Models\CostCategory;
use App\Models\Project;
use App\Models\Site;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Services\Reporting\SupplierPosition;
use App\Services\Suppliers\SupplierInvoiceService;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The supplier's Invoices tab, and recording invoices and credit notes
 * against them (D17).
 */
class SupplierInvoiceController extends Controller
{
    public function __construct(private SupplierInvoiceService $invoices, private SupplierPosition $position) {}

    /**
     * Every invoice from the supplier, newest first, with what is still owed.
     */
    public function index(Request $request, Supplier $supplier): Response
    {
        Gate::authorize('view', $supplier);

        $open = $this->position->openInvoices(SupplierInvoice::query()->whereBelongsTo($supplier))->keyBy('id');
        $today = CarbonImmutable::today();

        $invoices = SupplierInvoice::query()
            ->whereBelongsTo($supplier)
            ->with('project:id,name', 'costCategory:id,name')
            ->withSum('creditNotes', 'amount')
            ->orderByDesc('invoice_date')
            ->orderByDesc('id')
            ->get()
            ->map(fn (SupplierInvoice $invoice): array => [
                'id' => $invoice->id,
                'invoice_number' => $invoice->invoice_number,
                'invoice_date' => $invoice->invoice_date->format('d M Y'),
                'description' => $invoice->description,
                'project' => $invoice->project->name,
                'category' => $invoice->costCategory->name,
                'due' => $invoice->due_date->format('d M Y'),
                'amount' => Money::of($invoice->amount)->toDisplay(),
                'credited' => $invoice->getAttribute('credit_notes_sum_amount') === null ? null : Money::of((string) $invoice->getAttribute('credit_notes_sum_amount'))->toDisplay(),
                'owed' => isset($open[$invoice->id]) ? $open[$invoice->id]['owed']->toDisplay() : Money::zero()->toDisplay(),
                'state' => match (true) {
                    ! isset($open[$invoice->id]) => 'settled',
                    $invoice->due_date->lt($today) => 'overdue',
                    default => 'open',
                },
            ]);

        return Inertia::render('suppliers/Invoices', [
            ...$this->header($request, $supplier),
            'invoices' => $invoices,
        ]);
    }

    public function create(Request $request, Supplier $supplier): Response
    {
        Gate::authorize('recordInvoice', $supplier);

        $projects = Project::query()->visibleTo($request->user())->orderBy('name')->get(['id', 'name']);

        return Inertia::render('suppliers/RecordInvoice', [
            'supplier' => ['id' => $supplier->id, 'reference' => $supplier->reference, 'name' => $supplier->name, 'payment_terms' => $supplier->payment_terms],
            'projects' => $projects->map(fn (Project $project): array => ['value' => $project->id, 'label' => $project->name])->all(),
            'sites' => Site::query()->whereIn('project_id', $projects->modelKeys())->orderBy('reference')->get(['id', 'project_id', 'name', 'reference'])
                ->map(fn (Site $site): array => ['value' => $site->id, 'label' => "{$site->reference} · {$site->name}", 'project_id' => $site->project_id])->all(),
            'categories' => CostCategory::query()->selectable()->ordered()->get(['id', 'name'])
                ->map(fn (CostCategory $category): array => ['value' => $category->id, 'label' => $category->name])->all(),
            'today' => today()->toDateString(),
        ]);
    }

    public function store(RecordSupplierInvoiceRequest $request, Supplier $supplier): RedirectResponse
    {
        $invoice = $this->invoices->recordInvoice($supplier, $request->validated(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Invoice {$invoice->invoice_number} recorded."]);

        return to_route('suppliers.show', $supplier);
    }

    public function createCreditNote(Request $request, Supplier $supplier): Response
    {
        Gate::authorize('recordCredit', $supplier);

        $open = $this->position->openInvoices(SupplierInvoice::query()->whereBelongsTo($supplier));

        return Inertia::render('suppliers/RecordCreditNote', [
            'supplier' => ['id' => $supplier->id, 'reference' => $supplier->reference, 'name' => $supplier->name],
            'invoices' => $open->map(fn (array $invoice): array => [
                'value' => $invoice['id'],
                'label' => "{$invoice['invoice_number']} · {$invoice['owed']->format()} owed",
                'owed' => $invoice['owed']->toInput(),
            ])->all(),
            'selected' => $request->integer('invoice') ?: null,
            'today' => today()->toDateString(),
        ]);
    }

    public function storeCreditNote(RecordSupplierCreditNoteRequest $request, Supplier $supplier): RedirectResponse
    {
        $credit = $this->invoices->recordCreditNote($request->invoice(), $request->safe()->except('supplier_invoice_id'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "Credit note {$credit->credit_note_number} recorded."]);

        return to_route('suppliers.show', $supplier);
    }

    /**
     * What the profile header needs on every supplier tab.
     *
     * @return array<string, mixed>
     */
    private function header(Request $request, Supplier $supplier): array
    {
        $user = $request->user();

        return [
            'supplier' => [
                'id' => $supplier->id,
                'reference' => $supplier->reference,
                'name' => $supplier->name,
                'category' => $supplier->category,
                'address' => $supplier->address,
                'since' => $supplier->created_at?->format('M Y'),
                'is_active' => $supplier->is_active,
            ],
            'openInvoiceCount' => $this->position->openInvoices(SupplierInvoice::query()->whereBelongsTo($supplier))->count(),
            'can' => [
                'recordInvoice' => $user->can('recordInvoice', $supplier),
                'recordCredit' => $user->can('recordCredit', $supplier),
            ],
        ];
    }
}
