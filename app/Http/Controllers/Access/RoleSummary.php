<?php

namespace App\Http\Controllers\Access;

use App\Models\Role;
use App\Support\PermissionCatalogue;
use Illuminate\Support\Collection;

/**
 * "What each role can do" (design: UsersRoles): plain-words capabilities,
 * each worked out from the abilities the role actually holds, so the table
 * can never disagree with what the server enforces.
 */
class RoleSummary
{
    /**
     * @param  Collection<int, Role>  $roles  with permissions loaded
     * @return array<int, array{label: string, cells: array<int, string>}>
     */
    public static function rows(Collection $roles): array
    {
        $abilities = $roles->mapWithKeys(fn (Role $role) => [$role->id => self::abilitiesOf($role)]);

        $rows = [
            'See projects' => fn (array $a) => match (true) {
                in_array('projects.view-all', $a, true) => 'All',
                in_array('projects.view', $a, true) => 'Assigned',
                default => '—',
            },
            'Submit financial requests' => fn (array $a) => self::tick($a, ['requests.create']),
            'Approve requests (per rule tier)' => fn (array $a) => match (true) {
                (bool) array_intersect(['requests.approve-director', 'requests.approve-finance'], $a) => '✓',
                in_array('requests.approve', $a, true) => 'Assigned',
                default => '—',
            },
            'Record payments & returns' => fn (array $a) => self::tick($a, ['payments.record', 'advances.receive-return']),
            'Review expense lines' => fn (array $a) => self::tick($a, ['advances.review']),
            'Propose budgets & revisions' => fn (array $a) => self::tick($a, ['budgets.propose']),
            'Approve budgets' => fn (array $a) => self::tick($a, ['budgets.approve']),
            'Manage suppliers' => fn (array $a) => self::tick($a, ['suppliers.create', 'suppliers.edit']),
            'Reports & audit trail' => fn (array $a) => match (true) {
                in_array('reports.view', $a, true) && in_array('audit.view', $a, true) => '✓',
                in_array('audit.view', $a, true) => 'Audit only',
                in_array('reports.view', $a, true) => 'Reports only',
                default => '—',
            },
            'Company policies & approval rules' => fn (array $a) => self::tick($a, ['settings.manage']),
            'Users, roles & company set-up' => fn (array $a) => self::tick($a, ['users.edit', 'roles.manage']),
        ];

        return collect($rows)->map(fn (callable $cell, string $label): array => [
            'label' => $label,
            'cells' => $abilities->map(fn (array $held) => $cell($held))->all(),
        ])->values()->all();
    }

    /**
     * @return array<int, string>
     */
    public static function abilitiesOf(Role $role): array
    {
        return $role->grants_everything ? PermissionCatalogue::names() : $role->permissions->pluck('name')->all();
    }

    /**
     * @param  array<int, string>  $held
     * @param  array<int, string>  $any
     */
    private static function tick(array $held, array $any): string
    {
        return array_intersect($any, $held) !== [] ? '✓' : '—';
    }
}
