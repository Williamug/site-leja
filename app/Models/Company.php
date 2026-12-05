<?php

namespace App\Models;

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
 * @property int $fiscal_year_start_month
 * @property int $accountability_days
 * @property string $budget_alert_percent
 * @property bool $allow_self_approval
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable([
    'name', 'legal_name', 'tin', 'phone', 'email', 'address', 'logo_path', 'currency', 'timezone',
    'date_format', 'fiscal_year_start_month', 'accountability_days', 'budget_alert_percent', 'is_active',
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
            'budget_alert_percent' => 'decimal:2',
            'allow_self_approval' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    /**
     * @return HasMany<Role, $this>
     */
    public function roles(): HasMany
    {
        return $this->hasMany(Role::class);
    }

    public function auditLabel(): string
    {
        return "Company {$this->name}";
    }
}
