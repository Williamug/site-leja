<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\Project;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

/**
 * The audit trail's filters (design: AuditTrail): date, user, action, record
 * type, project and a reference search, shared by the screen and its CSV
 * export so both always show the same entries. Reads only: entries are
 * never changed (D14).
 */
class AuditTrailQuery
{
    /**
     * Subject classes whose table has a project_id, checked once per process.
     *
     * @var array<class-string<Model>, string>|null
     */
    private static ?array $projectScoped = null;

    /**
     * @param  array{from?: string|null, to?: string|null, user?: int|null, action?: string|null, module?: string|null, project?: int|null, search?: string|null}  $filters
     * @return Builder<AuditLog>
     */
    public function build(array $filters, string $timezone): Builder
    {
        return AuditLog::query()
            ->when($filters['from'] ?? null, fn (Builder $query, string $from) => $query->where('created_at', '>=', CarbonImmutable::parse($from, $timezone)->startOfDay()->setTimezone(config('app.timezone'))))
            ->when($filters['to'] ?? null, fn (Builder $query, string $to) => $query->where('created_at', '<=', CarbonImmutable::parse($to, $timezone)->endOfDay()->setTimezone(config('app.timezone'))))
            ->when($filters['user'] ?? null, fn (Builder $query, int $user) => $query->where('user_id', $user))
            ->when($filters['action'] ?? null, fn (Builder $query, string $action) => $query->where('action', $action))
            ->when($filters['module'] ?? null, fn (Builder $query, string $module) => $query->where('module', $module))
            ->when($filters['project'] ?? null, fn (Builder $query, int $project) => $this->forProject($query, $project))
            ->when($filters['search'] ?? null, fn (Builder $query, string $search) => $this->search($query, $search))
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }

    /**
     * Entries about the project itself, or about any record that belongs to
     * it (a site, a budget revision, a supplier invoice, an assignment).
     *
     * @param  Builder<AuditLog>  $query
     */
    private function forProject(Builder $query, int $projectId): void
    {
        $query->where(function (Builder $query) use ($projectId): void {
            $query->where(fn (Builder $q) => $q->where('subject_type', Project::class)->where('subject_id', $projectId));

            foreach (self::projectScopedSubjects() as $class => $table) {
                $query->orWhere(fn (Builder $q) => $q
                    ->where('subject_type', $class)
                    ->whereIn('subject_id', fn ($ids) => $ids->select('id')->from($table)->where('project_id', $projectId)));
            }
        });
    }

    /**
     * A reference or name: in the entry's description, or the reference of
     * the record it is about.
     *
     * @param  Builder<AuditLog>  $query
     */
    private function search(Builder $query, string $search): void
    {
        $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

        $query->where(function (Builder $query) use ($like): void {
            $query->where('description', 'like', $like);

            foreach (self::referencedSubjects() as $class => $table) {
                $query->orWhere(fn (Builder $q) => $q
                    ->where('subject_type', $class)
                    ->whereIn('subject_id', fn ($ids) => $ids->select('id')->from($table)->where('reference', 'like', $like)));
            }
        });
    }

    /**
     * @return array<class-string<Model>, string>
     */
    private static function projectScopedSubjects(): array
    {
        return self::$projectScoped ??= self::modelsWithColumn('project_id');
    }

    /**
     * @return array<class-string<Model>, string>
     */
    private static function referencedSubjects(): array
    {
        return self::modelsWithColumn('reference');
    }

    /**
     * @return array<class-string<Model>, string>
     */
    private static function modelsWithColumn(string $column): array
    {
        return collect(glob(app_path('Models/*.php')) ?: [])
            ->map(fn (string $path): string => 'App\\Models\\'.Str::before(basename($path), '.php'))
            ->filter(fn (string $class): bool => is_subclass_of($class, Model::class))
            ->mapWithKeys(fn (string $class): array => [$class => (new $class)->getTable()])
            ->filter(fn (string $table): bool => Schema::hasColumn($table, $column))
            ->all();
    }
}
