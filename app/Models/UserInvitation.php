<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Database\Factories\UserInvitationFactory;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Williamug\Audited\Traits\Auditable;

/**
 * An emailed invitation to join the company (D19). Only the token's sha256
 * is stored; accepting creates the user with the role and projects chosen
 * here. UserService is the only writer.
 *
 * @property int $id
 * @property int $company_id
 * @property string $name
 * @property string $email
 * @property int $role_id
 * @property array<int, array{project_id: int, site_id: int|null}>|null $assignments
 * @property string $token_hash
 * @property Carbon $expires_at
 * @property int $invited_by
 * @property Carbon $sent_at
 * @property Carbon|null $accepted_at
 * @property int|null $user_id
 * @property Carbon|null $cancelled_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class UserInvitation extends Model
{
    /** @use HasFactory<UserInvitationFactory> */
    use Auditable, BelongsToCompany, HasFactory;

    /**
     * An invitation link works for this many days, and once.
     */
    public const DAYS_VALID = 7;

    protected string $auditModule = 'Users';

    /**
     * The token hash never reaches the audit log.
     *
     * @var array<int, string>
     */
    public array $auditExclude = ['token_hash'];

    protected $guarded = ['id'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'assignments' => 'array',
            'expires_at' => 'datetime',
            'sent_at' => 'datetime',
            'accepted_at' => 'datetime',
            'cancelled_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Role, $this>
     */
    public function role(): BelongsTo
    {
        return $this->belongsTo(Role::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function inviter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'invited_by');
    }

    /**
     * Neither accepted nor cancelled (it may still have expired).
     *
     * @param  Builder<UserInvitation>  $query
     */
    #[Scope]
    protected function pending(Builder $query): void
    {
        $query->whereNull('accepted_at')->whereNull('cancelled_at');
    }

    public function isPending(): bool
    {
        return $this->accepted_at === null && $this->cancelled_at === null;
    }

    public function hasExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function auditLabel(): string
    {
        return "Invitation for {$this->email}";
    }
}
