<?php

namespace App\Http\Controllers\Audit;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Project;
use App\Services\Audit\AuditEntryPresenter;
use App\Services\Audit\AuditTrailQuery;
use App\Support\PermissionCatalogue;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;
use RuntimeException;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Audit (design: AuditTrail): every significant action, who did it and what
 * changed, filtered and exported. Read-only: there is no route that changes
 * an entry, and the table refuses it anyway (D14).
 */
class AuditTrailController extends Controller
{
    public function __construct(private AuditTrailQuery $query) {}

    public function index(Request $request): Response
    {
        Gate::authorize('audit.view');

        $filters = $this->filters($request);
        $timezone = $request->user()->company->timezone;
        $presenter = new AuditEntryPresenter($timezone);

        $page = $this->query->build($filters, $timezone)->paginate(50)->withQueryString();
        $presenter->preload(collect($page->items()));

        $selected = $request->integer('entry') ?: null;
        $entry = $selected === null ? null : AuditLog::query()->findOrFail($selected);

        if ($entry !== null) {
            $presenter->preload(collect([$entry]));
        }

        $held = collect(PermissionCatalogue::names())->filter(fn (string $ability) => $request->user()->can($ability));

        return Inertia::render('audit/Index', [
            'entries' => [
                ...$page->toArray(),
                'data' => collect($page->items())->map(fn (AuditLog $log): array => $presenter->row($log))->all(),
            ],
            'entry' => $entry === null ? null : $presenter->detail($entry),
            'filters' => [
                'from' => $filters['from'] ?? null,
                'to' => $filters['to'] ?? null,
                'user' => $filters['user'] ?? null,
                'action' => $filters['action'] ?? null,
                'module' => $filters['module'] ?? null,
                'project' => $filters['project'] ?? null,
                'search' => $filters['search'] ?? null,
            ],
            'options' => fn (): array => $this->options(),
            // Someone who can only look and export (an Auditor) is told so, as the design does.
            'readOnly' => $held->every(fn (string $ability) => preg_match('/\.(view|view-[a-z-]+|export)$/', $ability) === 1),
        ]);
    }

    /**
     * The filtered entries as CSV, every page, newest first.
     */
    public function export(Request $request): StreamedResponse
    {
        Gate::authorize('audit.view');

        $filters = $this->filters($request);
        $timezone = $request->user()->company->timezone;
        $query = $this->query->build($filters, $timezone);

        return response()->streamDownload(function () use ($query, $timezone): void {
            $out = fopen('php://output', 'w');

            if ($out === false) {
                throw new RuntimeException('Could not open the output stream for the audit export.');
            }

            fputcsv($out, AuditEntryPresenter::csvHeader(), escape: '');

            $query->chunk(500, function ($entries) use ($out, $timezone): void {
                $presenter = (new AuditEntryPresenter($timezone))->preload($entries);

                foreach ($entries as $entry) {
                    fputcsv($out, $presenter->csvRow($entry), escape: '');
                }
            });

            fclose($out);
        }, 'audit-trail-'.now()->setTimezone($timezone)->format('Y-m-d-His').'.csv', ['Content-Type' => 'text/csv']);
    }

    /**
     * @return array{from?: string|null, to?: string|null, user?: int|null, action?: string|null, module?: string|null, project?: int|null, search?: string|null}
     */
    private function filters(Request $request): array
    {
        /** @var array{from?: string|null, to?: string|null, user?: int|null, action?: string|null, module?: string|null, project?: int|null, search?: string|null} $filters */
        $filters = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'user' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:50'],
            'module' => ['nullable', 'string', 'max:80'],
            'project' => ['nullable', 'integer'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        return $filters;
    }

    /**
     * The choices each filter offers: only what this company's trail holds.
     *
     * @return array<string, array<int, array{value: int|string, label: string}>>
     */
    private function options(): array
    {
        return [
            'users' => AuditLog::query()->whereNotNull('user_id')->select('user_id', 'user_name')->distinct()->orderBy('user_name')->get()
                ->unique('user_id')
                ->map(fn (AuditLog $log): array => ['value' => (int) $log->user_id, 'label' => $log->user_name ?? "User {$log->user_id}"])
                ->values()->all(),
            'actions' => AuditLog::query()->select('action')->distinct()->pluck('action')
                ->map(fn (string $action): array => ['value' => $action, 'label' => AuditEntryPresenter::actionLabel($action)])
                ->sortBy('label')->values()->all(),
            'modules' => AuditLog::query()->select('module')->distinct()->orderBy('module')->pluck('module')
                ->map(fn (string $module): array => ['value' => $module, 'label' => Str::of($module)->toString()])
                ->values()->all(),
            'projects' => Project::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Project $project): array => ['value' => $project->id, 'label' => $project->name])
                ->values()->all(),
        ];
    }
}
