<?php

namespace App\Services\Audit;

use App\Models\AuditLog;
use App\Models\User;
use App\Support\UserAgentLabel;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Turns audit entries into what the screen and the CSV show (design:
 * AuditTrail): when, who and their role, the act, the record it is about by
 * reference, and the change in words. Times are shown in the company's time
 * zone.
 */
class AuditEntryPresenter
{
    /**
     * Acts the package names, in the trail's words. Acts recorded through
     * AuditTrail are named by the permission's verb ("record-invoice") and
     * read as written ("Record invoice").
     *
     * @var array<string, string>
     */
    private const ACTIONS = [
        'create' => 'Created',
        'update' => 'Changed',
        'delete' => 'Deleted',
        'restore' => 'Restored',
        'force_delete' => 'Deleted for good',
        'login' => 'Signed in',
        'logout' => 'Signed out',
        'failed_login' => 'Sign-in failed',
        'password_change' => 'Changed password',
        'export' => 'Exported',
        'view_report' => 'Viewed report',
    ];

    /**
     * Record labels, by subject class then id, for the entries being shown.
     *
     * @var array<string, array<int, string>>
     */
    private array $records = [];

    /**
     * Role names for entries written before roles were snapshotted.
     *
     * @var array<int, string|null>
     */
    private array $currentRoles = [];

    public function __construct(private string $timezone) {}

    public static function actionLabel(string $action): string
    {
        return self::ACTIONS[$action] ?? Str::ucfirst(str_replace(['-', '_'], ' ', $action));
    }

    /**
     * Load the records a page of entries is about, one query per type.
     *
     * @param  Collection<int, AuditLog>  $entries
     */
    public function preload(Collection $entries): self
    {
        $entries->filter(fn (AuditLog $entry) => $entry->subject_type !== null && class_exists($entry->subject_type))
            ->groupBy('subject_type')
            ->each(function (Collection $group, string $class): void {
                /** @var class-string<Model> $class */
                $this->records[$class] = $class::query()
                    ->whereKey($group->pluck('subject_id')->unique()->all())
                    ->get()
                    ->mapWithKeys(fn (Model $model): array => [$model->getKey() => $this->recordLabel($model)])
                    ->all();
            });

        $userIds = $entries->whereNull('user_level')->pluck('user_id')->filter()->unique();
        $this->currentRoles = $userIds->isEmpty() ? [] : User::query()->whereKey($userIds)->with('role:id,name')->get()
            ->mapWithKeys(fn (User $user): array => [$user->id => $user->role?->name])
            ->all();

        return $this;
    }

    /**
     * @return array{id: int, when: string, user: string, role: string|null, action: string, type: string, record: string|null, change: string}
     */
    public function row(AuditLog $entry): array
    {
        return [
            'id' => $entry->id,
            'when' => $entry->created_at->setTimezone($this->timezone)->format('d M H:i'),
            'user' => $entry->user_name ?? 'System',
            'role' => $this->role($entry),
            'action' => self::actionLabel($entry->action),
            'type' => $entry->module,
            'record' => $this->record($entry),
            'change' => $entry->description,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function detail(AuditLog $entry): array
    {
        $before = $entry->old_values ?? [];
        $after = $entry->new_values ?? [];
        $tags = $entry->tags ?? [];

        return [
            ...$this->row($entry),
            'when_full' => $entry->created_at->setTimezone($this->timezone)->format('d M Y, H:i:s T'),
            'from' => collect([
                $entry->platform === 'mobile' ? 'Mobile app' : 'Web',
                UserAgentLabel::for($entry->user_agent),
            ])->filter()->implode(' · '),
            'ip' => $entry->ip_address,
            'reason' => isset($tags['reason']) && is_string($tags['reason']) ? $tags['reason'] : null,
            'changes' => collect(array_unique([...array_keys($before), ...array_keys($after)]))
                ->map(fn (string $field): array => [
                    'field' => Str::ucfirst(str_replace('_', ' ', $field)),
                    'before' => array_key_exists($field, $before) ? $this->value($before[$field]) : '—',
                    'after' => array_key_exists($field, $after) ? $this->value($after[$field]) : '—',
                ])
                ->values()
                ->all(),
        ];
    }

    /**
     * One CSV line, in the column order of csvHeader().
     *
     * @return array<int, string>
     */
    public function csvRow(AuditLog $entry): array
    {
        return array_map(self::csvSafe(...), [
            $entry->created_at->setTimezone($this->timezone)->format('Y-m-d H:i:s'),
            $entry->user_name ?? 'System',
            $this->role($entry) ?? '',
            self::actionLabel($entry->action),
            $entry->module,
            $this->record($entry) ?? '',
            $entry->description,
            $entry->ip_address ?? '',
            UserAgentLabel::for($entry->user_agent) ?? '',
        ]);
    }

    /**
     * @return array<int, string>
     */
    public static function csvHeader(): array
    {
        return ['When', 'User', 'Role', 'Action', 'Record type', 'Record', 'Change', 'IP address', 'Device'];
    }

    /**
     * A cell a spreadsheet won't run as a formula.
     */
    public static function csvSafe(string $value): string
    {
        return preg_match('/^[=+\-@\t\r]/', $value) === 1 ? "'{$value}" : $value;
    }

    private function role(AuditLog $entry): ?string
    {
        return $entry->user_level ?? ($entry->user_id === null ? null : ($this->currentRoles[$entry->user_id] ?? null));
    }

    private function record(AuditLog $entry): ?string
    {
        if ($entry->subject_type === null) {
            return null;
        }

        return $this->records[$entry->subject_type][$entry->subject_id] ?? class_basename($entry->subject_type).' #'.$entry->subject_id;
    }

    private function recordLabel(Model $model): string
    {
        $reference = $model->getAttribute('reference');

        if (is_string($reference) && $reference !== '') {
            return $reference;
        }

        return method_exists($model, 'auditLabel') ? $model->auditLabel() : class_basename($model).' #'.$model->getKey();
    }

    private function value(mixed $value): string
    {
        return match (true) {
            $value === null || $value === '' => '—',
            is_bool($value) => $value ? 'Yes' : 'No',
            is_array($value) => array_is_list($value) && array_filter($value, 'is_scalar') === $value
                ? implode(', ', array_map('strval', $value))
                : (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            is_scalar($value) => (string) $value,
            default => (string) json_encode($value),
        };
    }
}
