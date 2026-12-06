<?php

namespace App\Services\Reporting;

use App\Models\Supplier;
use App\Models\SupplierCreditNote;
use App\Models\SupplierInvoice;
use App\Support\Money;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * The one place supplier figures are worked out (PRD §5.9: "balances must be
 * calculated from recorded purchases, credits, payments and adjustments").
 * The supplier list, the profile and, later, the dashboards read from here.
 *
 * Owed on an invoice = amount − credit notes against it − payments against
 * it. Payments arrive with the Payments module; until then nothing is paid, and the
 * pages show "paid" as not tracked rather than as zero.
 */
class SupplierPosition
{
    /**
     * Invoices are due soon when their due date is within this many days.
     */
    public const DUE_SOON_DAYS = 14;

    /**
     * The list figures for each supplier.
     *
     * @param  array<int, int>  $supplierIds
     * @return array<int, array{purchases: Money, balance: Money, overdue: Money, projects: int, last_activity: array{date: CarbonImmutable, kind: string}|null}>
     */
    public function summaries(array $supplierIds, CarbonInterface $fiscalYearStart): array
    {
        if ($supplierIds === []) {
            return [];
        }

        $invoiced = SupplierInvoice::query()
            ->whereIn('supplier_id', $supplierIds)
            ->groupBy('supplier_id')
            ->selectRaw('supplier_id, SUM(amount) AS total, SUM(CASE WHEN invoice_date >= ? THEN amount ELSE 0 END) AS this_year', [$fiscalYearStart->toDateString()])
            ->selectRaw('COUNT(DISTINCT project_id) AS projects, MAX(invoice_date) AS last_date')
            ->get()
            ->keyBy('supplier_id');

        $credited = SupplierCreditNote::query()
            ->whereIn('supplier_id', $supplierIds)
            ->groupBy('supplier_id')
            ->selectRaw('supplier_id, SUM(amount) AS total, SUM(CASE WHEN credit_date >= ? THEN amount ELSE 0 END) AS this_year', [$fiscalYearStart->toDateString()])
            ->selectRaw('MAX(credit_date) AS last_date')
            ->get()
            ->keyBy('supplier_id');

        $overdue = $this->openInvoices(SupplierInvoice::query()->whereIn('supplier_id', $supplierIds)->whereDate('due_date', '<', today()))
            ->groupBy('supplier_id');

        $summaries = [];

        foreach ($supplierIds as $id) {
            $invoice = $invoiced->get($id);
            $credit = $credited->get($id);

            $summaries[$id] = [
                'purchases' => Money::of($invoice->this_year ?? '0')->minus($credit->this_year ?? '0'),
                'balance' => Money::of($invoice->total ?? '0')->minus($credit->total ?? '0'),
                'overdue' => Money::sum(($overdue->get($id) ?? collect())->pluck('owed')),
                'projects' => (int) ($invoice->projects ?? 0),
                'last_activity' => $this->lastActivity($invoice->last_date ?? null, $credit->last_date ?? null),
            ];
        }

        return $summaries;
    }

    /**
     * The company-wide strip: owed, overdue and due soon.
     *
     * @return array{owed: Money, owed_suppliers: int, overdue: Money, overdue_invoices: int, due_soon: Money}
     */
    public function companyTotals(): array
    {
        $open = $this->openInvoices(SupplierInvoice::query());
        $today = today();
        $soon = today()->addDays(self::DUE_SOON_DAYS);

        $overdue = $open->filter(fn (array $invoice) => $invoice['due_date']->lt($today));
        $dueSoon = $open->filter(fn (array $invoice) => $invoice['due_date']->betweenIncluded($today, $soon));

        return [
            'owed' => Money::sum($open->pluck('owed')),
            'owed_suppliers' => $open->pluck('supplier_id')->unique()->count(),
            'overdue' => Money::sum($overdue->pluck('owed')),
            'overdue_invoices' => $overdue->count(),
            'due_soon' => Money::sum($dueSoon->pluck('owed')),
        ];
    }

    /**
     * Ids of suppliers with something still owed, or with something overdue.
     *
     * @return array<int, int>
     */
    public function supplierIdsOwed(bool $overdueOnly = false): array
    {
        $query = SupplierInvoice::query();

        if ($overdueOnly) {
            $query->whereDate('due_date', '<', today());
        }

        return $this->openInvoices($query)->pluck('supplier_id')->unique()->values()->all();
    }

    /**
     * The profile strip: this year's purchases and credits, what is owed
     * and what of it is overdue.
     *
     * @return array{purchases: Money, credited: Money, balance: Money, overdue: Money, open_invoices: int}
     */
    public function figures(Supplier $supplier, CarbonInterface $fiscalYearStart): array
    {
        $summary = $this->summaries([$supplier->id], $fiscalYearStart)[$supplier->id];
        $credited = (string) (SupplierCreditNote::query()->whereBelongsTo($supplier)->whereDate('credit_date', '>=', $fiscalYearStart)->sum('amount') ?: '0');

        return [
            'purchases' => $summary['purchases']->plus($credited),
            'credited' => Money::of($credited),
            'balance' => $summary['balance'],
            'overdue' => $summary['overdue'],
            'open_invoices' => $this->openInvoices(SupplierInvoice::query()->whereBelongsTo($supplier))->count(),
        ];
    }

    /**
     * Invoices and credit notes in a period, in date order, with the balance
     * after each: opening balance + invoiced − paid or credited = closing.
     *
     * @return array{opening: Money, rows: array<int, array{date: CarbonImmutable, reference: string, details: string, project: string, invoiced: Money|null, credited: Money|null, balance: Money}>, invoiced: Money, credited: Money, closing: Money}
     */
    public function statement(Supplier $supplier, CarbonInterface $from, CarbonInterface $to): array
    {
        $opening = Money::of((string) (SupplierInvoice::query()->whereBelongsTo($supplier)->whereDate('invoice_date', '<', $from)->sum('amount') ?: '0'))
            ->minus((string) (SupplierCreditNote::query()->whereBelongsTo($supplier)->whereDate('credit_date', '<', $from)->sum('amount') ?: '0'));

        $invoices = SupplierInvoice::query()->whereBelongsTo($supplier)
            ->whereBetween('invoice_date', [$from->toDateString(), $to->toDateString()])
            ->with('project:id,name')
            ->get()
            ->map(fn (SupplierInvoice $invoice): array => [
                'order' => "{$invoice->invoice_date->toDateString()}-0-{$invoice->id}",
                'date' => CarbonImmutable::parse($invoice->invoice_date),
                'reference' => $invoice->invoice_number,
                'details' => $invoice->description,
                'project' => $invoice->project->name,
                'invoiced' => Money::of($invoice->amount),
                'credited' => null,
            ]);

        $credits = SupplierCreditNote::query()->whereBelongsTo($supplier)
            ->whereBetween('credit_date', [$from->toDateString(), $to->toDateString()])
            ->with('invoice:id,invoice_number,project_id', 'invoice.project:id,name')
            ->get()
            ->map(fn (SupplierCreditNote $credit): array => [
                'order' => "{$credit->credit_date->toDateString()}-1-{$credit->id}",
                'date' => CarbonImmutable::parse($credit->credit_date),
                'reference' => $credit->credit_note_number,
                'details' => "Credit note · {$credit->reason} ({$credit->invoice->invoice_number})",
                'project' => $credit->invoice->project->name,
                'invoiced' => null,
                'credited' => Money::of($credit->amount),
            ]);

        $balance = $opening;
        $rows = [];

        foreach ($invoices->concat($credits)->sortBy('order') as $entry) {
            $balance = $balance->plus($entry['invoiced'] ?? '0')->minus($entry['credited'] ?? '0');
            unset($entry['order']);
            $rows[] = [...$entry, 'balance' => $balance];
        }

        return [
            'opening' => $opening,
            'rows' => $rows,
            'invoiced' => Money::sum($invoices->pluck('invoiced')),
            'credited' => Money::sum($credits->pluck('credited')),
            'closing' => $balance,
        ];
    }

    /**
     * Invoices with something still owed, earliest due first.
     *
     * @param  Builder<SupplierInvoice>  $query
     * @return Collection<int, array{id: int, supplier_id: int, invoice_number: string, project_id: int, due_date: CarbonImmutable, amount: Money, owed: Money}>
     */
    public function openInvoices($query): Collection
    {
        $credits = DB::table('supplier_credit_notes')
            ->selectRaw('supplier_invoice_id, SUM(amount) AS credited')
            ->groupBy('supplier_invoice_id');

        return $query
            ->leftJoinSub($credits, 'credits', 'credits.supplier_invoice_id', '=', 'supplier_invoices.id')
            ->orderBy('supplier_invoices.due_date')
            ->orderBy('supplier_invoices.id')
            ->get(['supplier_invoices.id', 'supplier_invoices.supplier_id', 'supplier_invoices.invoice_number', 'supplier_invoices.project_id', 'supplier_invoices.due_date', 'supplier_invoices.amount', 'credits.credited'])
            ->map(fn (SupplierInvoice $invoice): array => [
                'id' => $invoice->id,
                'supplier_id' => $invoice->supplier_id,
                'invoice_number' => $invoice->invoice_number,
                'project_id' => $invoice->project_id,
                'due_date' => CarbonImmutable::parse($invoice->due_date),
                'amount' => Money::of($invoice->amount),
                'owed' => Money::of($invoice->amount)->minus((string) ($invoice->getAttribute('credited') ?? '0')),
            ])
            ->filter(fn (array $invoice) => $invoice['owed']->isPositive())
            ->values();
    }

    /**
     * What is still owed on one invoice.
     */
    public function owedOn(SupplierInvoice $invoice): Money
    {
        return Money::of($invoice->amount)->minus((string) ($invoice->creditNotes()->sum('amount') ?: '0'));
    }

    /**
     * @return array{date: CarbonImmutable, kind: string}|null
     */
    private function lastActivity(?string $invoiceDate, ?string $creditDate): ?array
    {
        if ($invoiceDate === null && $creditDate === null) {
            return null;
        }

        if ($creditDate !== null && ($invoiceDate === null || $creditDate > $invoiceDate)) {
            return ['date' => CarbonImmutable::parse($creditDate), 'kind' => 'credit note'];
        }

        return ['date' => CarbonImmutable::parse($invoiceDate), 'kind' => 'invoice'];
    }
}
