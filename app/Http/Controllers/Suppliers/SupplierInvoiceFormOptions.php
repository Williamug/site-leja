<?php

namespace App\Http\Controllers\Suppliers;

use App\Models\CostCategory;
use App\Models\Project;
use App\Models\Site;
use App\Models\Supplier;
use App\Models\SupplierInvoice;
use App\Models\User;
use App\Services\Reporting\SupplierPosition;

/**
 * What the Record invoice and Record credit note dialogs need. Pages send
 * it as an optional prop (`invoiceForm`), loaded only when a dialog opens.
 */
class SupplierInvoiceFormOptions
{
    public function __construct(private SupplierPosition $position) {}

    /**
     * @return array{projects: array<int, array{value: int, label: string}>, sites: array<int, array{value: int, label: string, project_id: int}>, categories: array<int, array{value: int, label: string}>, openInvoices: array<int, array{value: int, label: string, owed: string}>, paymentTerms: string|null, today: string}
     */
    public function for(Supplier $supplier, User $user): array
    {
        $projects = Project::query()->visibleTo($user)->orderBy('name')->get(['id', 'name']);

        return [
            'projects' => $projects->map(fn (Project $project): array => ['value' => $project->id, 'label' => $project->name])->values()->all(),
            'sites' => Site::query()->whereIn('project_id', $projects->modelKeys())->orderBy('reference')->get(['id', 'project_id', 'name', 'reference'])
                ->map(fn (Site $site): array => ['value' => $site->id, 'label' => "{$site->reference} · {$site->name}", 'project_id' => $site->project_id])->values()->all(),
            'categories' => CostCategory::query()->selectable()->ordered()->get(['id', 'name'])
                ->map(fn (CostCategory $category): array => ['value' => $category->id, 'label' => $category->name])->values()->all(),
            'openInvoices' => $this->position->openInvoices(SupplierInvoice::query()->whereBelongsTo($supplier))
                ->map(fn (array $invoice): array => [
                    'value' => $invoice['id'],
                    'label' => "{$invoice['invoice_number']} · {$invoice['owed']->format()} owed",
                    'owed' => $invoice['owed']->toInput(),
                ])->values()->all(),
            'paymentTerms' => $supplier->payment_terms,
            'today' => today()->toDateString(),
        ];
    }
}
