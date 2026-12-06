<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the appearance settings page renders', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('appearance.edit'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('settings/Appearance'));
});

test('a saved dark preference is applied before the page loads', function () {
    $this->actingAs(User::factory()->withAbilities(['dashboard.view'])->create())
        ->withUnencryptedCookie('appearance', 'dark')
        ->get(route('dashboard'))
        ->assertSee('class="dark"', escape: false);
});

test('pages render light when no preference is saved', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('dashboard'))
        ->assertDontSee('class="dark"', escape: false);
});
