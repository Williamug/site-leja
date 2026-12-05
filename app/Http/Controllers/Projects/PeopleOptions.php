<?php

namespace App\Http\Controllers\Projects;

use App\Models\User;

/**
 * Active people in the company in scope, for manager and assignment pickers.
 */
class PeopleOptions
{
    /**
     * @return array<int, array{id: int, name: string, role: string|null}>
     */
    public static function all(): array
    {
        return User::query()
            ->inCompany()
            ->where('is_active', true)
            ->with('role:id,name')
            ->orderBy('name')
            ->get(['id', 'name', 'role_id'])
            ->map(fn (User $person): array => ['id' => $person->id, 'name' => $person->name, 'role' => $person->role?->name])
            ->all();
    }
}
