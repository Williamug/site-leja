<?php

namespace App\Http\Controllers\Suppliers;

use App\Http\Controllers\Controller;
use App\Http\Requests\Suppliers\SupplierRequest;
use App\Models\Project;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Services\Reporting\SupplierPosition;
use App\Services\Suppliers\SupplierService;
use App\Support\Money;
use App\Support\UgandaPhone;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The supplier register and profile (designs: Suppliers, SupplierProfile).
 *
 * Purchases, balances, overdue amounts and the statement come from recorded
 * supplier invoices and credit notes (D17), worked out by SupplierPosition.
 * Payments arrive with the Payments module: until then "paid" shows as "—".
 */
class SupplierController extends Controller
{
    public function __construct(
        private SupplierService $suppliers,
        private SupplierPosition $position,
        private SupplierInvoiceFormOptions $invoiceFormOptions,
    ) {}

    /**
     * The register, sorted by balance owed (largest first) as in the design.
     * Suppliers per company run to hundreds, not thousands, so the figures
     * are worked out for the filtered set and paginated afterwards.
     */
    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Supplier::class);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:100'],
            'project' => ['nullable', 'integer'],
            'balance' => ['nullable', Rule::in(['owed', 'overdue'])],
            'status' => ['nullable', Rule::in(['active', 'inactive', 'all'])],
        ]);
        $status = $filters['status'] ?? 'active';
        $fiscalYear = $request->user()->company->fiscalYear();

        $suppliers = Supplier::query()
            ->when($status !== 'all', fn (Builder $query) => $query->where('is_active', $status === 'active'))
            ->when($filters['category'] ?? null, fn (Builder $query, string $category) => $query->where('category', $category))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $query->search($search))
            ->when($filters['project'] ?? null, fn (Builder $query, int $project) => $query->whereHas('invoices', fn (Builder $invoices) => $invoices->where('project_id', $project)))
            ->when($filters['balance'] ?? null, fn (Builder $query, string $balance) => $query->whereKey($this->position->supplierIdsOwed($balance === 'overdue')))
            ->orderBy('name')
            ->orderBy('id')
            ->get();

        $summaries = $this->position->summaries($suppliers->modelKeys(), $fiscalYear['start']);

        $rows = $suppliers
            ->sortByDesc(fn (Supplier $supplier) => (float) $summaries[$supplier->id]['balance']->toDecimal())
            ->values()
            ->map(fn (Supplier $supplier): array => [
                'id' => $supplier->id,
                'reference' => $supplier->reference,
                'name' => $supplier->name,
                'tin' => $supplier->tin,
                'category' => $supplier->category,
                'contact_person' => $supplier->contact_person,
                'phone' => $supplier->formattedPhone(),
                'is_active' => $supplier->is_active,
                'projects' => $summaries[$supplier->id]['projects'],
                'purchases' => $summaries[$supplier->id]['purchases']->toDisplay(),
                'paid' => null,
                'balance' => $summaries[$supplier->id]['balance']->toDisplay(),
                'overdue' => $summaries[$supplier->id]['overdue']->toDisplay(),
                'has_overdue' => $summaries[$supplier->id]['overdue']->isPositive(),
                'last_activity' => $this->activityLabel($summaries[$supplier->id]['last_activity']),
            ]);

        $page = LengthAwarePaginator::resolveCurrentPage();
        $paginator = (new LengthAwarePaginator($rows->forPage($page, 25)->values(), $rows->count(), 25, $page, [
            'path' => $request->url(),
        ]))->withQueryString();

        $totals = $this->position->companyTotals();
        $owedFiltered = Money::sum(array_map(fn (array $summary) => $summary['balance'], $summaries));

        return Inertia::render('suppliers/Index', [
            'suppliers' => $paginator,
            'total' => [
                'suppliers' => collect($summaries)->filter(fn (array $summary) => $summary['balance']->isPositive())->count(),
                'balance' => $owedFiltered->toDisplay(),
                'overdue' => Money::sum(array_map(fn (array $summary) => $summary['overdue'], $summaries))->toDisplay(),
            ],
            'figures' => [
                'owed' => $totals['owed']->toDisplay(),
                'owed_suppliers' => $totals['owed_suppliers'],
                'overdue' => $totals['overdue']->toDisplay(),
                'overdue_invoices' => $totals['overdue_invoices'],
                'due_soon' => $totals['due_soon']->toDisplay(),
            ],
            'fiscalYear' => $fiscalYear['label'],
            'filters' => [
                'search' => $filters['search'] ?? null,
                'category' => $filters['category'] ?? null,
                'project' => $filters['project'] ?? null,
                'balance' => $filters['balance'] ?? null,
                'status' => $status,
            ],
            'categories' => $this->categoryOptions(),
            'projects' => Project::query()->visibleTo($request->user())->orderBy('name')->get(['id', 'name'])
                ->map(fn (Project $project): array => ['value' => $project->id, 'label' => $project->name])->all(),
            'can' => ['create' => $request->user()->can('create', Supplier::class)],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('create', Supplier::class);

        return Inertia::render('suppliers/Create', [
            'categories' => $this->categoryNames(),
            'canEnterPaymentDetails' => $request->user()->can('viewBankDetails', Supplier::class),
        ]);
    }

    public function store(SupplierRequest $request): RedirectResponse
    {
        $supplier = $this->suppliers->create($request->supplierAttributes(), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$supplier->reference} {$supplier->name} added."]);

        return to_route('suppliers.show', $supplier);
    }

    /**
     * The supplier profile: its figures, statement of account and open
     * invoices, and its details.
     */
    public function show(Request $request, Supplier $supplier): Response
    {
        Gate::authorize('view', $supplier);

        $user = $request->user();
        $canViewBankDetails = $user->can('viewBankDetails', Supplier::class);
        $fiscalYear = $user->company->fiscalYear();
        $figures = $this->position->figures($supplier, $fiscalYear['start']);

        $from = $fiscalYear['start'];
        $to = CarbonImmutable::today();
        $statement = $this->position->statement($supplier, $from, $to);

        $open = $this->position->openInvoices(SupplierInvoice::query()->whereBelongsTo($supplier)->with('project:id,name'));
        $projectNames = Project::query()->whereKey($open->pluck('project_id'))->pluck('name', 'id');
        $today = CarbonImmutable::today();

        return Inertia::render('suppliers/Show', [
            'supplier' => [
                'id' => $supplier->id,
                'reference' => $supplier->reference,
                'name' => $supplier->name,
                'category' => $supplier->category,
                'address' => $supplier->address,
                'since' => $supplier->created_at?->format('M Y'),
                'contact_person' => $supplier->contact_person,
                'phone' => $supplier->formattedPhone(),
                'email' => $supplier->email,
                'tin' => $supplier->tin,
                'payment_terms' => $supplier->payment_terms,
                'is_active' => $supplier->is_active,
                'payment_details' => $canViewBankDetails ? $supplier->maskedPaymentDetails() : null,
                'projects' => Project::query()->whereIn('id', $supplier->invoices()->select('project_id'))->orderBy('name')->pluck('name')->all(),
            ],
            'fiscalYear' => $fiscalYear['label'],
            'figures' => [
                'purchases' => $figures['purchases']->toDisplay(),
                'credited' => Money::zero()->minus($figures['credited'])->toDisplay(),
                'balance' => $figures['balance']->toDisplay(),
                'overdue' => $figures['overdue']->toDisplay(),
            ],
            'openInvoiceCount' => $figures['open_invoices'],
            'statement' => [
                'period' => $user->company->formatDate($from).' – '.$user->company->formatDate($to),
                'closingLabel' => 'Closing balance · '.$user->company->formatDate($to),
                'opening' => $statement['opening']->toDisplay(),
                'rows' => array_map(fn (array $row): array => [
                    'date' => $row['date']->format('d M'),
                    'reference' => $row['reference'],
                    'details' => $row['details'],
                    'project' => $row['project'],
                    'invoiced' => $row['invoiced']?->toDisplay(),
                    'credited' => $row['credited']?->toDisplay(),
                    'balance' => $row['balance']->toDisplay(),
                ], $statement['rows']),
                'invoiced' => $statement['invoiced']->toDisplay(),
                'credited' => $statement['credited']->toDisplay(),
                'closing' => $statement['closing']->toDisplay(),
            ],
            'openInvoices' => [
                'rows' => $open->map(fn (array $invoice): array => [
                    'id' => $invoice['id'],
                    'invoice_number' => $invoice['invoice_number'],
                    'project' => $projectNames[$invoice['project_id']] ?? null,
                    'due' => $invoice['due_date']->format('d M'),
                    'days_late' => $invoice['due_date']->lt($today) ? (int) $invoice['due_date']->diffInDays($today) : null,
                    'owed' => $invoice['owed']->toDisplay(),
                ])->all(),
                'total' => Money::sum($open->pluck('owed'))->toDisplay(),
            ],
            'invoiceForm' => Inertia::optional(fn () => $this->invoiceFormOptions->for($supplier, $user)),
            'can' => [
                'edit' => $user->can('update', $supplier),
                'viewBankDetails' => $canViewBankDetails,
                'recordInvoice' => $user->can('recordInvoice', $supplier),
                'recordCredit' => $user->can('recordCredit', $supplier) && $open->isNotEmpty(),
            ],
        ]);
    }

    public function edit(Request $request, Supplier $supplier): Response
    {
        Gate::authorize('update', $supplier);

        $canEnterPaymentDetails = $request->user()->can('viewBankDetails', Supplier::class);

        return Inertia::render('suppliers/Edit', [
            'supplier' => [
                'id' => $supplier->id,
                'reference' => $supplier->reference,
                'name' => $supplier->name,
                'category' => $supplier->category,
                'contact_person' => $supplier->contact_person,
                'phone' => $supplier->formattedPhone(),
                'email' => $supplier->email,
                'address' => $supplier->address,
                'tin' => $supplier->tin,
                'payment_terms' => $supplier->payment_terms,
                'is_active' => $supplier->is_active,
                'payment_details' => $canEnterPaymentDetails ? $this->paymentDetailsForForm($supplier) : null,
            ],
            'categories' => $this->categoryNames(),
            'canEnterPaymentDetails' => $canEnterPaymentDetails,
        ]);
    }

    public function update(SupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $this->suppliers->update($supplier, $request->supplierAttributes());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$supplier->reference} {$supplier->name} updated."]);

        return to_route('suppliers.show', $supplier);
    }

    /**
     * @return array{bank_name: string, account_name: string, account_number: string, mobile_money_number: string}
     */
    private function paymentDetailsForForm(Supplier $supplier): array
    {
        $details = $supplier->payment_details ?? [];

        return [
            'bank_name' => $details['bank_name'] ?? '',
            'account_name' => $details['account_name'] ?? '',
            'account_number' => $details['account_number'] ?? '',
            'mobile_money_number' => isset($details['mobile_money_number']) ? (string) UgandaPhone::format($details['mobile_money_number']) : '',
        ];
    }

    /**
     * "04 Dec · invoice", as the design's Last activity column.
     *
     * @param  array{date: CarbonImmutable, kind: string}|null  $activity
     */
    private function activityLabel(?array $activity): ?string
    {
        return $activity === null ? null : "{$activity['date']->format('d M')} · {$activity['kind']}";
    }

    /**
     * The categories the company's suppliers already use, for the filter.
     *
     * @return array<int, array{value: string, label: string}>
     */
    private function categoryOptions(): array
    {
        return array_map(fn (string $name): array => ['value' => $name, 'label' => $name], $this->categoryNames());
    }

    /**
     * @return array<int, string>
     */
    private function categoryNames(): array
    {
        return Supplier::query()->whereNotNull('category')->distinct()->orderBy('category')->pluck('category')->all();
    }
}
