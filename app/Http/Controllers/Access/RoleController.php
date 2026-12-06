<?php

namespace App\Http\Controllers\Access;

use App\Http\Controllers\Controller;
use App\Http\Requests\Access\SaveRoleRequest;
use App\Models\Role;
use App\Services\Access\PermissionRegistry;
use App\Services\Access\RoleService;
use App\Support\PermissionCatalogue;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;
use Inertia\Response;

/**
 * User management › Roles & permissions (D19): the company's roles, what
 * each can do, and the role editor, where a role's permissions are ticked by
 * module. The editor is a page rather than a dialog, because it has one box
 * per permission.
 */
class RoleController extends Controller
{
    public function __construct(private RoleService $roles, private PermissionRegistry $registry) {}

    public function index(Request $request): Response
    {
        Gate::authorize('users.view');

        $roles = Role::query()->with('permissions:id,name')->withCount('users')
            ->orderByDesc('grants_everything')->orderByDesc('is_system')->orderBy('name')->get();
        $total = count(PermissionCatalogue::names());

        return Inertia::render('access/Roles', [
            'roles' => $roles->map(fn (Role $role): array => [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'grants_everything' => $role->grants_everything,
                'is_active' => $role->is_active,
                'users' => $role->users_count,
                'permissions' => count(RoleSummary::abilitiesOf($role)),
            ])->values(),
            'totalPermissions' => $total,
            'matrix' => RoleSummary::rows($roles),
            'can' => ['manage' => $request->user()->can('roles.manage')],
        ]);
    }

    public function create(Request $request): Response
    {
        Gate::authorize('roles.manage');

        return $this->form($request, null);
    }

    public function store(SaveRoleRequest $request): RedirectResponse
    {
        $role = $this->roles->create($request->validated('name'), $request->validated('description'), $request->validated('abilities'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$role->name} created."]);

        return to_route('roles.index');
    }

    public function edit(Request $request, Role $role): Response
    {
        Gate::authorize('roles.manage');

        return $this->form($request, $role);
    }

    public function update(SaveRoleRequest $request, Role $role): RedirectResponse
    {
        $this->roles->update($role, $request->validated('name'), $request->validated('description'), $request->validated('abilities'), $request->user());

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$role->name} saved. It applies from each person's next click."]);

        return to_route('roles.index');
    }

    public function destroy(Role $role): RedirectResponse
    {
        Gate::authorize('roles.manage');
        $this->roles->delete($role);

        Inertia::flash('toast', ['type' => 'success', 'message' => "{$role->name} deleted."]);

        return to_route('roles.index');
    }

    private function form(Request $request, ?Role $role): Response
    {
        $held = $this->registry->permissionsFor($request->user());
        $granted = $role === null ? [] : RoleSummary::abilitiesOf($role->load('permissions:id,name'));

        return Inertia::render('access/RoleForm', [
            'role' => $role === null ? null : [
                'id' => $role->id,
                'name' => $role->name,
                'description' => $role->description,
                'is_system' => $role->is_system,
                'grants_everything' => $role->grants_everything,
                'users' => $role->users()->count(),
            ],
            'granted' => $granted,
            'modules' => collect(PermissionCatalogue::modules())->map(fn (array $module, string $key): array => [
                'key' => $key,
                'label' => $module['label'],
                'description' => $module['description'],
                'pending' => PermissionCatalogue::pendingModule($key),
                'abilities' => collect($module['verbs'])->map(fn (string $description, string $verb): array => [
                    'name' => "{$key}.{$verb}",
                    'description' => $description,
                    'held' => in_array("{$key}.{$verb}", $held, true),
                ])->values(),
            ])->values(),
        ]);
    }
}
