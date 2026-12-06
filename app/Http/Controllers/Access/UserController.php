<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use App\Http\Requests\Access\UpdateUserRequest;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\Role;
use App\Models\Site;
use App\Models\User;
use App\Models\UserInvitation;
use App\Services\Access\PermissionRegistry;
use App\Services\Access\UserService;
use App\Support\UgandaPhone;
use Carbon\CarbonInterface;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Settings › Users & roles (design: UsersRoles): who works in the company,
 * their role and the projects they reach, pending invitations, and what each
 * role can do.
 */
class UserController extends Controller
{
    public function __construct(private UserService $users, private PermissionRegistry $registry) {}

    public function index(Request $request): Response
    {
        Gate::authorize('users.view');

        $actor = $request->user();
        $roles = Role::query()->with('permissions:id,name')->withCount('users')->orderByDesc('grants_everything')->orderByDesc('is_system')->orderBy('name')->get();
        $abilitiesByRole = $roles->mapWithKeys(fn (Role $role) => [$role->id => RoleSummary::abilitiesOf($role)]);

        $people = User::query()->inCompany()->with('role:id,name')->orderByDesc('is_active')->orderBy('name')->get();
        $assignments = ProjectAssignment::query()->whereIn('user_id', $people->modelKeys())
            ->with(['project:id,name', 'site:id,name'])
            ->get()
            ->groupBy('user_id');

        $invitations = UserInvitation::query()->pending()->with('role:id,name')->latest('sent_at')->get();
        $projects = Project::query()->orderBy('name')->get(['id', 'name']);
        $sites = Site::query()->orderBy('name')->get(['id', 'project_id', 'name']);
        $projectNames = $projects->pluck('name', 'id');
        $siteNames = $sites->pluck('name', 'id');

        $held = $this->registry->permissionsFor($actor);
        $givable = $roles->filter(fn (Role $role) => $role->is_active && array_diff($abilitiesByRole[$role->id], $held) === []);

        return Inertia::render('company/Users', [
            'people' => $people->map(fn (User $user): array => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'role_id' => $user->role_id,
                'role' => $user->role->name ?? 'No role',
                'access' => $this->accessLabel($abilitiesByRole[$user->role_id] ?? [], $assignments->get($user->id)),
                'assignments' => ($assignments->get($user->id) ?? collect())->map(fn (ProjectAssignment $row): array => ['project_id' => $row->project_id, 'site_id' => $row->site_id])->values(),
                'phone' => UgandaPhone::format($user->phone),
                'job_title' => $user->job_title,
                'is_active' => $user->is_active,
                'last_active' => $this->lastActive($user->last_active_at),
                'is_self' => $user->is($actor),
            ])->values(),
            'invitations' => $invitations->map(fn (UserInvitation $invitation): array => [
                'id' => $invitation->id,
                'name' => $invitation->name,
                'email' => $invitation->email,
                'role' => $invitation->role->name,
                'access' => $this->invitedAccessLabel($abilitiesByRole[$invitation->role_id] ?? [], $invitation->assignments ?? [], $projectNames, $siteNames),
                'sent_on' => $invitation->sent_at->format('d M'),
                'expired' => $invitation->hasExpired(),
            ])->values(),
            'summary' => [
                'active' => $people->where('is_active', true)->count(),
                'invited' => $invitations->count(),
            ],
            'roles' => $roles->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'grants_everything' => $role->grants_everything,
                'is_active' => $role->is_active,
                'users' => $role->users_count,
                'sees_all_projects' => in_array('projects.view-all', $abilitiesByRole[$role->id], true),
            ])->values(),
            'matrix' => RoleSummary::rows($roles),
            'roleOptions' => $givable->map(fn (Role $role): array => ['value' => $role->id, 'label' => $role->name])->values(),
            'projects' => $projects->map(fn (Project $project): array => [
                'id' => $project->id,
                'name' => $project->name,
                'sites' => $sites->where('project_id', $project->id)->map(fn (Site $site): array => ['id' => $site->id, 'name' => $site->name])->values(),
            ])->values(),
            'can' => [
                'invite' => $actor->can('users.invite'),
                'edit' => $actor->can('users.edit'),
                'manageRoles' => $actor->can('roles.manage'),
            ],
        ]);
    }

    public function update(UpdateUserRequest $request, User $member): RedirectResponse
    {
        $role = Role::query()->findOrFail($request->integer('role_id'));
        $assignments = in_array('projects.view-all', RoleSummary::abilitiesOf($role->load('permissions')), true)
            ? null
            : ($request->validated('assignments') ?? []);

        $this->users->update($member, $role, $assignments, UgandaPhone::normalise($request->validated('phone')), $request->validated('job_title'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$member->name} updated."]);

        return back();
    }

    public function deactivate(Request $request, User $member): RedirectResponse
    {
        Gate::authorize('users.edit');
        $this->users->deactivate($member, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$member->name} switched off. Everything they recorded stays under their name."]);

        return back();
    }

    public function reactivate(Request $request, User $member): RedirectResponse
    {
        Gate::authorize('users.edit');
        $this->users->reactivate($member, $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$member->name} can sign in again."]);

        return back();
    }

    /**
     * @param  array<int, string>  $abilities
     * @param  \Illuminate\Support\Collection<int, ProjectAssignment>|null  $assignments
     */
    private function accessLabel(array $abilities, $assignments): string
    {
        if (in_array('projects.view-all', $abilities, true)) {
            return 'All projects';
        }

        if (! in_array('projects.view', $abilities, true)) {
            return 'No business data';
        }

        if ($assignments === null || $assignments->isEmpty()) {
            return 'Nothing assigned yet';
        }

        return $assignments
            ->map(fn (ProjectAssignment $row) => $row->site === null ? $row->project->name : "{$row->project->name} · {$row->site->name}")
            ->join(', ');
    }

    /**
     * @param  array<int, string>  $abilities
     * @param  array<int, array{project_id: int, site_id: int|null}>  $assignments
     * @param  \Illuminate\Support\Collection<int, string>  $projectNames
     * @param  \Illuminate\Support\Collection<int, string>  $siteNames
     */
    private function invitedAccessLabel(array $abilities, array $assignments, $projectNames, $siteNames): string
    {
        if (in_array('projects.view-all', $abilities, true)) {
            return 'All projects';
        }

        if (! in_array('projects.view', $abilities, true)) {
            return 'No business data';
        }

        if ($assignments === []) {
            return 'Nothing assigned yet';
        }

        return collect($assignments)
            ->map(fn (array $row) => ($projectNames[$row['project_id']] ?? '?').($row['site_id'] === null ? '' : ' · '.($siteNames[$row['site_id']] ?? '?')))
            ->join(', ');
    }

    private function lastActive(?CarbonInterface $at): string
    {
        return match (true) {
            $at === null => 'Never',
            $at->isToday() => 'Today '.$at->format('H:i'),
            $at->isYesterday() => 'Yesterday',
            default => $at->format('d M'),
        };
    }
}
