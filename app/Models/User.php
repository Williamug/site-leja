<?php

namespace App\Models;

use App\Models\Scopes\CompanyContext;
use App\Support\AccessCache;
use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Williamug\Audited\Traits\Auditable;

/**
 * Users carry `company_id` but deliberately do not use BelongsToCompany: the
 * auth guard resolves the signed-in user before any company is known, and
 * CompanyContext itself reads that user. Queries for a company's people use
 * the inCompany() scope instead.
 *
 * @property int $id
 * @property int|null $company_id
 * @property int|null $role_id
 * @property string $name
 * @property string $email
 * @property string|null $phone
 * @property string|null $job_title
 * @property bool $is_active
 * @property bool $is_platform_admin
 * @property Carbon|null $last_active_at
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password', 'phone', 'job_title'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use Auditable, HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    protected string $auditModule = 'Users';

    /**
     * Mirrors the column defaults, so a freshly created user is active before
     * it is reloaded (PermissionRegistry reads is_active).
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_active' => true,
        'is_platform_admin' => false,
    ];

    /**
     * A change of company, role or active status changes what this user may
     * do, so the company's cached permissions are invalidated.
     */
    protected static function booted(): void
    {
        static::saved(function (User $user): void {
            if (! $user->wasChanged(['company_id', 'role_id', 'is_active'])) {
                return;
            }

            foreach (array_filter([$user->company_id, $user->getOriginal('company_id')]) as $companyId) {
                AccessCache::bump((int) $companyId);
            }
        });
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_active' => 'boolean',
            'is_platform_admin' => 'boolean',
            'last_active_at' => 'datetime',
        ];
    }

    /**
     * The role a person held when they acted, snapshotted on each audit entry
     * (config audit.user_level_field).
     *
     * @return Attribute<string|null, never>
     */
    protected function auditRole(): Attribute
    {
        return Attribute::get(fn (): ?string => $this->role?->name);
    }

    /**
     * How the audit trail names a user: by name, not "User #12".
     */
    public function auditLabel(): string
    {
        return $this->name;
    }

    /**
     * @return BelongsTo<Company, $this>
     */
    public function company(): BelongsTo
    {
        return $this->belongsTo(Company::class);
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * Users of the company in scope (or of the given company).
     *
     * @param  Builder<User>  $query
     */
    #[Scope]
    protected function inCompany(Builder $query, ?int $companyId = null): void
    {
        $query->where($query->qualifyColumn('company_id'), $companyId ?? CompanyContext::id());
    }
}
