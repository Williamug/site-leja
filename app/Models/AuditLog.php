<?php

namespace App\Models;

use App\Models\Attributes\AuditedElsewhere;
use App\Models\Concerns\BelongsToCompany;
use App\Models\Scopes\CompanyContext;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Request;
use Illuminate\Support\Facades\Schema;
use RuntimeException;
use Williamug\Audited\Models\AuditLog as BaseAuditLog;

/**
 * The audit trail: who did what, when, and from where.
 *
 * Recording is williamug/audited. This subclass adds the two things the
 * package leaves to the application:
 *
 * 1. It is a tenant record: `company_id` is stamped on every entry and reads
 *    are confined to the company in scope.
 * 2. It is append-only. Updates and deletes throw here, and database triggers
 *    reject them for every other path too (D14).
 *
 * @property int $id
 * @property int|null $company_id
 * @property int|null $user_id
 * @property string|null $user_name
 * @property string|null $user_level
 * @property string $platform
 * @property string $action
 * @property string $module
 * @property string|null $ip_address
 * @property string|null $user_agent
 * @property string|null $subject_type
 * @property int|null $subject_id
 * @property string $description
 * @property array<string, mixed>|null $old_values
 * @property array<string, mixed>|null $new_values
 * @property array<string, mixed>|null $tags
 * @property Carbon $created_at
 */
#[AuditedElsewhere('It is the audit trail.')]
class AuditLog extends BaseAuditLog
{
    use BelongsToCompany;

    /**
     * Whether each subject table carries company_id, checked once per process.
     *
     * @var array<string, bool>
     */
    private static array $tablesWithCompany = [];

    protected static function booted(): void
    {
        static::creating(function (self $log): void {
            $log->company_id ??= self::companyOfSubject($log);
        });

        static::updating(function (self $log): void {
            throw new RuntimeException("Audit log entries are immutable. Entry {$log->getKey()} cannot be changed.");
        });

        static::deleting(function (self $log): void {
            throw new RuntimeException("Audit log entries are immutable. Entry {$log->getKey()} cannot be deleted.");
        });
    }

    /**
     * Columns the package merges into every entry it writes.
     *
     * Resolved at log time, so a queued write still carries the company of the
     * request that caused it. A failed sign-in has no user and no context, so
     * the company is resolved from the email that was typed; otherwise the
     * entry would be visible to nobody.
     *
     * @return array<string, mixed>
     */
    public static function extraColumns(): array
    {
        return ['company_id' => CompanyContext::id() ?? self::companyOfAttemptedLogin()];
    }

    /**
     * The company a subject belongs to, for entries written with no company in
     * scope (a platform administrator provisioning a company, a console
     * command). Without it those entries would be visible to no company.
     *
     * @return int<1, max>|null
     */
    private static function companyOfSubject(self $log): ?int
    {
        $subjectClass = $log->subject_type;

        if ($subjectClass === null || $log->subject_id === null || ! is_a($subjectClass, Model::class, true)) {
            return null;
        }

        if (is_a($subjectClass, Company::class, true)) {
            return self::validCompanyId($log->subject_id);
        }

        $table = (new $subjectClass)->getTable();

        if (! (self::$tablesWithCompany[$table] ??= Schema::hasColumn($table, 'company_id'))) {
            return null;
        }

        return self::validCompanyId(
            $subjectClass::query()->withoutGlobalScopes()->whereKey($log->subject_id)->value('company_id')
        );
    }

    /**
     * @return int<1, max>|null
     */
    private static function companyOfAttemptedLogin(): ?int
    {
        $field = config('audit.login_credential_field', 'email');
        $credential = Request::input($field);

        if (! is_string($credential) || $credential === '') {
            return null;
        }

        return self::validCompanyId(User::query()->where($field, $credential)->value('company_id'));
    }

    /**
     * A company key read from the database, or null if there is none.
     *
     * @return int<1, max>|null
     */
    private static function validCompanyId(mixed $value): ?int
    {
        $companyId = filter_var($value, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        return $companyId === false ? null : $companyId;
    }
}
