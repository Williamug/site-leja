<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('shares the user\'s company, role and abilities with every page', function () {
    $user = User::factory()->withSystemRole('Site Manager')->create();

    $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertInertia(fn (Assert $page) => $page
            ->where('auth.company.id', $user->company_id)
            ->where('auth.role', 'Site Manager')
            ->where('auth.permissions', fn ($permissions) => collect($permissions)->contains('requests.create')
                && ! collect($permissions)->contains('requests.approve'))
        );
});
