<?php

namespace App\Models;

use App\Enums\OverdueAdvancePolicy;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Database\Factories\CompanyFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Williamug\Audited\Traits\Auditable;

/**
 * A customer construction company: the tenant every record belongs to.
 *
 * @property int $id
 * @property string $name
 * @property string|null $legal_name
 * @property string|null $tin
 * @property string|null $phone
 * @property string|null $email
 * @property string|null $address
 * @property string|null $logo_path
 * @property string $currency
 * @property string $timezone
 * @property string $date_format
 * @property bool $show_decimals
 * @property bool $negative_in_brackets
 * @property int $fiscal_year_start_month
 * @property int $accountability_days
 * @property int $accountability_reminder_days
 * @property OverdueAdvancePolicy $overdue_advance_policy
 * @property string $budget_alert_percent
 * @property bool $allow_self_approval
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name', 'legal_name', 'tin', 'phone', 'email', 'address', 'logo_path', 'currency', 'timezone',
    'date_format', 'show_decimals', 'negative_in_brackets', 'fiscal_year_start_month', 'accountability_days', 'accountability_reminder_days',
    'overdue_advance_policy', 'budget_alert_percent', 'is_active',
])]
class Company extends Model
{
    /** @use HasFactory<CompanyFactory> */
    use Auditable, HasFactory;

    protected string $auditModule = 'Company Settings';

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'fiscal_year_start_month' => 'integer',
            'accountability_days' => 'integer',
            'accountability_reminder_days' => 'integer',
            'overdue_advance_policy' => OverdueAdvancePolicy::class,
            'budget_alert_percent' => 'decimal:2',
            'allow_self_approval' => 'boolean',
            'show_decimals' => 'boolean',
            'negative_in_brackets' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * The default column values, so a fresh company reads its display
     * settings before it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'date_format' => 'd M Y',
        'show_decimals' => false,
        'negative_in_brackets' => true,
    ];

    /**
     * A date in the company's chosen format (design: CompanySettings).
     */
    public function formatDate(?CarbonInterface $date): ?string
    {
        return $date?->format($this->date_format);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<ApprovalRule, $this>
     */
    public function approvalRules(): HasMany
    {
        return $this->hasMany(ApprovalRule::class);
    }

    /**
     * @return HasMany<Role, $this>
     */
    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    /**
     * The financial year containing a date (today by default), from the
     * company's start month: July in Uganda, so 6 Dec 2026 falls in
     * FY 2026/27 (1 Jul 2026 – 30 Jun 2027).
     *
     * @return array{start: CarbonImmutable, end: CarbonImmutable, label: string}
     */
    public function fiscalYear(?CarbonInterface $date = null): array
    {
        $date = CarbonImmutable::parse($date ?? today());
        $startMonth = $this->fiscal_year_start_month ?: 1;
        $startYear = $date->month >= $startMonth ? $date->year : $date->year - 1;
        $start = CarbonImmutable::create($startYear, $startMonth, 1)->startOfDay();
        $end = $start->addYear()->subDay();

        return [
            'start' => $start,
            'end' => $end,
            'label' => $startMonth === 1 ? "FY {$startYear}" : sprintf('FY %d/%02d', $startYear, ($startYear + 1) % 100),
        ];
    }

    public function auditLabel(): string
    {
        return "Company {$this->name}";
    }
}
