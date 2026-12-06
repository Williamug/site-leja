<?php

namespace App\Services\Access;

use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\Role;
use App\Models\Scopes\CompanyContext;
use App\Models\Site;
use App\Models\User;
use App\Models\UserInvitation;
use App\Notifications\UserInvited;
use App\Support\AccessCache;
use App\Support\AuditTrail;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Who works in the company and what they may reach (D19): invitations, role
 * and project changes, switching people off and on. Nobody is ever deleted;
 * what they recorded stays under their name.
 *
 * What it refuses, whoever asks:
 * - giving the Director role (one that grants everything), or changing or
 *   switching off someone who holds it, unless you hold it yourself. Any
 *   other role may be given by anyone who manages users, Administrators
 *   included (D19);
 * - changing your own role, or switching yourself off;
 * - leaving the company with no active user in a role that grants everything;
 * - projects or sites of another company (they don't resolve here).
 */
class UserService
{
    /**
     * Invite someone by email. The link is sent at once, not queued, so the
     * token never sits in the jobs table.
     *
     * @param  array<int, array{project_id: int, site_id: int|null}>  $assignments
     */
    public function invite(string $name, string $email, Role $role, array $assignments, User $actor): UserInvitation
    {
        $email = Str::lower(trim($email));
        $this->assertCanGive($actor, $role);

        if (User::query()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'Someone with this email already has an account.']);
        }

        if (UserInvitation::query()->pending()->where('email', $email)->exists()) {
            throw ValidationException::withMessages(['email' => 'This person already has an invitation waiting. Resend it instead.']);
        }

        $token = Str::random(48);

        $invitation = UserInvitation::query()->create([
            'name' => $name,
            'email' => $email,
            'role_id' => $role->id,
            'assignments' => $this->cleanAssignments($assignments),
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(UserInvitation::DAYS_VALID),
            'invited_by' => $actor->id,
            'sent_at' => now(),
        ]);

        $this->send($invitation, $token);

        return $invitation;
    }

    /**
     * Send a fresh link. The old one stops working.
     */
    public function resend(UserInvitation $invitation): void
    {
        $this->assertPending($invitation);
        $token = Str::random(48);

        $invitation->update([
            'token_hash' => hash('sha256', $token),
            'expires_at' => now()->addDays(UserInvitation::DAYS_VALID),
            'sent_at' => now(),
        ]);

        $this->send($invitation, $token);
    }

    public function cancel(UserInvitation $invitation): void
    {
        $this->assertPending($invitation);
        $invitation->update(['cancelled_at' => now()]);
    }

    /**
     * The invitation a link points at, if it can still be used.
     */
    public function findUsable(string $token): ?UserInvitation
    {
        $invitation = UserInvitation::query()->acrossAllCompanies()
            ->where('token_hash', hash('sha256', $token))
            ->first();

        return $invitation !== null && $invitation->isPending() && ! $invitation->hasExpired() ? $invitation : null;
    }

    /**
     * Accept: create the account with the invited role and projects. The link
     * reached the inbox, so the email counts as verified.
     */
    public function accept(UserInvitation $invitation, string $password): User
    {
        return CompanyContext::runFor($invitation->company_id, fn (): User => DB::transaction(function () use ($invitation, $password): User {
            $invitation = UserInvitation::query()->lockForUpdate()->findOrFail($invitation->id);

            if (! $invitation->isPending() || $invitation->hasExpired() || User::query()->where('email', $invitation->email)->exists()) {
                throw ValidationException::withMessages(['password' => 'This invitation can no longer be used. Ask for a new one.']);
            }

            $user = new User;
            $user->forceFill([
                'company_id' => $invitation->company_id,
                'role_id' => $invitation->role_id,
                'name' => $invitation->name,
                'email' => $invitation->email,
                'password' => Hash::make($password),
                'email_verified_at' => now(),
            ])->save();

            $this->syncAssignments($user, $invitation->assignments ?? [], $invitation->inviter);
            $invitation->update(['accepted_at' => now(), 'user_id' => $user->id]);

            return $user;
        }));
    }

    /**
     * Change someone's role, projects and contact details.
     *
     * @param  array<int, array{project_id: int, site_id: int|null}>|null  $assignments  null leaves them as they are
     */
    public function update(User $user, Role $role, ?array $assignments, ?string $phone, ?string $jobTitle, User $actor): User
    {
        if ($role->id !== $user->role_id) {
            if ($user->is($actor)) {
                throw ValidationException::withMessages(['role_id' => 'You can\'t change your own role. Ask another user who manages users.']);
            }

            $this->assertCanGive($actor, $role);
            $this->assertCanGive($actor, $user->role);

            if (! $role->grants_everything) {
                $this->assertNotLastWithEverything($user);
            }
        }

        $oldRole = $user->role;

        return DB::transaction(function () use ($user, $role, $oldRole, $assignments, $phone, $jobTitle, $actor): User {
            $user->forceFill(['role_id' => $role->id, 'phone' => $phone, 'job_title' => $jobTitle])->save();

            if ($oldRole?->id !== $role->id) {
                AuditTrail::record(
                    'users.edit',
                    "Moved {$user->name} from ".($oldRole->name ?? 'no role')." to {$role->name}.",
                    $user,
                    before: ['role' => $oldRole?->name],
                    after: ['role' => $role->name],
                );
            }

            if ($assignments !== null) {
                $this->syncAssignments($user, $assignments, $actor);
            }

            return $user;
        });
    }

    public function deactivate(User $user, User $actor): void
    {
        if ($user->is($actor)) {
            throw ValidationException::withMessages(['user' => 'You can\'t switch yourself off. Ask another user who manages users.']);
        }

        $this->assertCanGive($actor, $user->role);
        $this->assertNotLastWithEverything($user);

        $user->forceFill(['is_active' => false])->save();
        AuditTrail::record('users.edit', "Switched off {$user->name}.", $user, before: ['is_active' => true], after: ['is_active' => false]);
    }

    public function reactivate(User $user, User $actor): void
    {
        $this->assertCanGive($actor, $user->role);
        $user->forceFill(['is_active' => true])->save();
        AuditTrail::record('users.edit', "Switched {$user->name} back on.", $user, before: ['is_active' => false], after: ['is_active' => true]);
    }

    /**
     * Only a Director gives the Director role or manages a Director: a role
     * that grants everything would otherwise let whoever manages users take
     * the company over. Every other role is anyone's to give who manages
     * users (D19).
     */
    private function assertCanGive(User $actor, ?Role $role): void
    {
        if ($role === null || ! $role->grants_everything || $actor->role?->grants_everything) {
            return;
        }

        throw ValidationException::withMessages([
            'role_id' => "Only someone who is a {$role->name} can give the {$role->name} role or manage people who hold it.",
        ]);
    }

    private function assertNotLastWithEverything(User $user): void
    {
        if (! $user->is_active || ! $user->role?->grants_everything) {
            return;
        }

        $others = User::query()->inCompany($user->company_id)
            ->whereKeyNot($user->id)
            ->where('is_active', true)
            ->whereIn('role_id', Role::query()->where('grants_everything', true)->select('id'))
            ->exists();

        if (! $others) {
            throw ValidationException::withMessages([
                'user' => "{$user->name} is the last active {$user->role->name}. Give the role to someone else first, so the company can always be run.",
            ]);
        }
    }

    private function assertPending(UserInvitation $invitation): void
    {
        if (! $invitation->isPending()) {
            throw ValidationException::withMessages(['invitation' => 'This invitation has already been accepted or cancelled.']);
        }
    }

    /**
     * Keep only projects and sites of the company in scope, with each site
     * inside its project.
     *
     * @param  array<int, array{project_id: int, site_id: int|null}>  $assignments
     * @return array<int, array{project_id: int, site_id: int|null}>
     */
    private function cleanAssignments(array $assignments): array
    {
        $projects = Project::query()->whereKey(array_column($assignments, 'project_id'))->pluck('id')->all();
        $sites = Site::query()->whereKey(array_filter(array_column($assignments, 'site_id')))->pluck('project_id', 'id')->all();

        return collect($assignments)
            ->filter(fn (array $row) => in_array((int) $row['project_id'], $projects, true))
            ->filter(fn (array $row) => ($row['site_id'] ?? null) === null || ($sites[(int) $row['site_id']] ?? null) === (int) $row['project_id'])
            ->map(fn (array $row) => ['project_id' => (int) $row['project_id'], 'site_id' => isset($row['site_id']) ? (int) $row['site_id'] : null])
            ->unique(fn (array $row) => $row['project_id'].'-'.($row['site_id'] ?? 'all'))
            ->values()
            ->all();
    }

    /**
     * Make the person's project and site assignments exactly these.
     *
     * @param  array<int, array{project_id: int, site_id: int|null}>  $assignments
     */
    private function syncAssignments(User $user, array $assignments, User $assignedBy): void
    {
        $wanted = collect($this->cleanAssignments($assignments));
        $key = fn (int $projectId, ?int $siteId) => $projectId.'-'.($siteId ?? 'all');
        $wantedKeys = $wanted->map(fn (array $row) => $key($row['project_id'], $row['site_id']))->all();

        $existing = ProjectAssignment::query()->where('user_id', $user->id)->get();

        $existing->reject(fn (ProjectAssignment $row) => in_array($key($row->project_id, $row->site_id), $wantedKeys, true))
            ->each(fn (ProjectAssignment $row) => $row->delete());

        $have = $existing->map(fn (ProjectAssignment $row) => $key($row->project_id, $row->site_id))->all();

        $wanted->reject(fn (array $row) => in_array($key($row['project_id'], $row['site_id']), $have, true))
            ->each(function (array $row) use ($user, $assignedBy): void {
                $assignment = new ProjectAssignment;
                $assignment->forceFill([
                    'project_id' => $row['project_id'],
                    'site_id' => $row['site_id'],
                    'user_id' => $user->id,
                    'assigned_by' => $assignedBy->id,
                ])->save();
            });

        AccessCache::bump($user->company_id);
    }

    private function send(UserInvitation $invitation, string $token): void
    {
        Notification::sendNow(Notification::route('mail', $invitation->email), new UserInvited($invitation, $token));
    }
}
