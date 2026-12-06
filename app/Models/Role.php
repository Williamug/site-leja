<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use App\Support\AccessCache;
use Database\Factories\RoleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Williamug\Audited\Traits\Auditable;

/**
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property string|null $description
 * @property bool $is_system
 * @property bool $grants_everything
 * @property bool $is_active
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['company_id', 'name', 'description', 'is_system', 'grants_everything', 'is_active'])]
class Role extends Model
{
    /** @use HasFactory<RoleFactory> */
    use Auditable, BelongsToCompany, HasFactory;

    protected string $auditModule = 'Roles';

    /**
     * Mirrors the column defaults, so a freshly created role is active before
     * it is reloaded.
     *
     * @var array<string, mixed>
     */
    protected $attributes = [
        'is_system' => false,
        'grants_everything' => false,
        'is_active' => true,
    ];

    /**
     * The package audits attach, detach and sync on these relations itself.
     *
     * @var array<int, string>
     */
    public array $auditRelationships = ['permissions'];

    /**
     * Saving or deleting a role invalidates the company's cached permissions.
     * Syncing its permissions fires no model event, so whoever syncs them
     * calls AccessCache::bump() as well.
     */
    protected static function booted(): void
    {
        $bump = fn (Role $role) => AccessCache::bump($role->company_id);

        static::saved($bump);
        static::deleted($bump);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_system' => 'boolean',
            'grants_everything' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * @return BelongsToMany<Permission, $this>
     */
    public function permissions(): BelongsToMany
    {
        return $this->belongsToMany(Permission::class);
    }

    /**
     * @return HasMany<User, $this>
     */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function auditLabel(): string
    {
        return "Role {$this->name}";
    }
}
