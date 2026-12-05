<?php

use App\Models\CostCategory;
use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('the category list is shown to someone who manages settings', function () {
    $admin = User::factory()->withAbilities(['settings.manage'])->create();
    CostCategory::factory()->create(['company_id' => $admin->company_id, 'code' => 'LAB', 'name' => 'Labour']);
    CostCategory::factory()->create(['code' => 'XYZ']);

    $this->actingAs($admin)
        ->get(route('cost-categories.index'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('company/CostCategories')
            ->has('categories', 1)
            ->where('categories.0.code', 'LAB'));
});

test('cost categories require settings.manage', function () {
    $user = User::factory()->withAbilities(['projects.view'])->create();

    $this->actingAs($user)->get(route('cost-categories.index'))->assertForbidden();
    $this->actingAs($user)->post(route('cost-categories.store'), ['code' => 'NEW', 'name' => 'New'])->assertForbidden();
});

test('a category is added with its code in capitals', function () {
    $admin = User::factory()->withAbilities(['settings.manage'])->create();

    $this->actingAs($admin)
        ->post(route('cost-categories.store'), ['code' => ' sec ', 'name' => 'Security'])
        ->assertSessionHasNoErrors();

    expect(CostCategory::query()->sole())
        ->code->toBe('SEC')
        ->company_id->toBe($admin->company_id)
        ->is_active->toBeTrue();
});

test('codes and names are unique within a company only', function () {
    $admin = User::factory()->withAbilities(['settings.manage'])->create();
    CostCategory::factory()->create(['company_id' => $admin->company_id, 'code' => 'LAB', 'name' => 'Labour']);
    CostCategory::factory()->create(['code' => 'FUL', 'name' => 'Fuel']);

    $this->actingAs($admin)
        ->post(route('cost-categories.store'), ['code' => 'LAB', 'name' => 'Labour'])
        ->assertSessionHasErrors(['code', 'name']);
    $this->actingAs($admin)
        ->post(route('cost-categories.store'), ['code' => 'FUL', 'name' => 'Fuel'])
        ->assertSessionHasNoErrors();
});

test('a category can be renamed and switched off', function () {
    $admin = User::factory()->withAbilities(['settings.manage'])->create();
    $category = CostCategory::factory()->create(['company_id' => $admin->company_id, 'code' => 'LAB', 'name' => 'Labour']);

    $this->actingAs($admin)
        ->put(route('cost-categories.update', $category), ['code' => 'LAB', 'name' => 'Casual labour', 'is_active' => '0'])
        ->assertSessionHasNoErrors();

    expect($category->refresh())->name->toBe('Casual labour')->is_active->toBeFalse();
});

test('a system category cannot be changed', function () {
    $admin = User::factory()->withAbilities(['settings.manage'])->create();
    $system = CostCategory::factory()->system()->create(['company_id' => $admin->company_id]);

    $this->actingAs($admin)
        ->put(route('cost-categories.update', $system), ['code' => 'WOA', 'name' => 'Renamed', 'is_active' => '0'])
        ->assertForbidden();

    expect($system->refresh())->name->toBe('Written-off advances')->is_active->toBeTrue();
    expect(fn () => $system->update(['is_active' => false]))->toThrow(LogicException::class);
});

test('categories are never deleted', function () {
    $category = CostCategory::factory()->create();

    expect(fn () => $category->delete())->toThrow(LogicException::class)
        ->and($category->fresh())->not->toBeNull();
});

test('only active, non-system categories can be chosen', function () {
    $company = User::factory()->create()->company_id;
    $active = CostCategory::factory()->create(['company_id' => $company]);
    CostCategory::factory()->inactive()->create(['company_id' => $company]);
    CostCategory::factory()->system()->create(['company_id' => $company]);

    expect(CostCategory::query()->selectable()->pluck('id')->all())->toBe([$active->id]);
});
