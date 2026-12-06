<?php

use App\Models\BudgetRevision;
use App\Models\CostCategory;
use App\Models\PaymentMethod;
use App\Models\Project;
use App\Models\ProjectAssignment;
use App\Models\ProjectGuarantee;
use App\Models\Role;
use App\Models\Site;
use App\Models\Supplier;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;

require_once __DIR__.'/helpers.php';

/**
 * Signed-in routes that every user may reach, and why. Everything else must
 * refuse a user whose role grants nothing (D19: deny by default). An
 * exemption naming a route that no longer exists fails too, so the list
 * can't rot.
 */
const OPEN_TO_EVERY_SIGNED_IN_USER = [
    'logout' => 'Signing out.',
    'verification.notice' => 'Verifying their own email.',
    'verification.verify' => 'Verifying their own email.',
    'verification.send' => 'Verifying their own email.',
    'profile.edit' => 'Their own account.',
    'profile.update' => 'Their own account.',
    'user-password.update' => 'Their own account.',
    'appearance.edit' => 'Their own account.',
    'security.edit' => 'Their own account.',
    'password.confirm' => 'Confirming their own password.',
    'password.confirm.store' => 'Confirming their own password.',
    'password.confirmation' => 'Confirming their own password.',
    'passkey.confirm' => 'Their own passkeys.',
    'passkey.confirm-options' => 'Their own passkeys.',
    'passkey.store' => 'Their own passkeys.',
    'passkey.registration-options' => 'Their own passkeys.',
    'passkey.destroy' => 'Their own passkeys.',
    'two-factor.enable' => 'Their own two-factor sign-in.',
    'two-factor.disable' => 'Their own two-factor sign-in.',
    'two-factor.confirm' => 'Their own two-factor sign-in.',
    'two-factor.qr-code' => 'Their own two-factor sign-in.',
    'two-factor.secret-key' => 'Their own two-factor sign-in.',
    'two-factor.recovery-codes' => 'Their own two-factor sign-in.',
    'two-factor.regenerate-recovery-codes' => 'Their own two-factor sign-in.',
    'design' => 'The design-system preview, registered only in local development.',
];

/**
 * @return array<int, Route>
 */
function signedInRoutes(): array
{
    return collect(Router::getRoutes()->getRoutes())
        ->filter(fn (Route $route) => collect($route->gatherMiddleware())->contains(fn ($middleware) => $middleware === 'auth' || str_starts_with((string) $middleware, 'auth:')))
        ->reject(fn (Route $route) => $route->getName() === null) // the /settings redirect
        ->values()
        ->all();
}

test('every signed-in route refuses a user whose role grants nothing', function () {
    $company = companyWithRoles();
    $nobody = User::factory()->create([
        'company_id' => $company->id,
        'role_id' => Role::factory()->create(['company_id' => $company->id])->id,
    ]);
    $director = memberOf($company, 'Director');

    $project = Project::factory()->create(['company_id' => $company->id, 'created_by' => $director->id]);
    $site = Site::factory()->create(['project_id' => $project->id]);
    $parameters = [
        'project' => $project->id,
        'site' => $site->id,
        'assignment' => ProjectAssignment::factory()->create(['project_id' => $project->id, 'user_id' => $director->id, 'assigned_by' => $director->id])->id,
        'guarantee' => ProjectGuarantee::factory()->create(['project_id' => $project->id])->id,
        'budgetRevision' => BudgetRevision::factory()->create(['project_id' => $project->id, 'proposed_by' => $director->id])->id,
        'supplier' => Supplier::factory()->create(['company_id' => $company->id])->id,
        'costCategory' => CostCategory::factory()->create(['company_id' => $company->id])->id,
        'invitation' => UserInvitation::factory()->create(['company_id' => $company->id, 'role_id' => roleNamed($company, 'Site Manager')->id, 'invited_by' => $director->id])->id,
        'role' => roleNamed($company, 'Site Manager')->id,
        'member' => memberOf($company, 'Site Manager')->id,
        'paymentMethod' => PaymentMethod::factory()->create(['company_id' => $company->id])->id,
    ];

    $open = [];

    foreach (signedInRoutes() as $route) {
        if (array_key_exists($route->getName(), OPEN_TO_EVERY_SIGNED_IN_USER)) {
            continue;
        }

        $missing = array_diff($route->parameterNames(), array_keys($parameters));
        expect($missing)->toBe([], "Add a fixture for {$route->getName()}'s parameters.");

        $url = route($route->getName(), array_intersect_key($parameters, array_flip($route->parameterNames())));
        $method = collect($route->methods())->reject(fn (string $verb) => $verb === 'HEAD')->first();
        $status = $this->actingAs($nobody)->call($method, $url)->getStatusCode();

        if ($status !== 403) {
            $open[] = "{$method} {$route->getName()} answered {$status}";
        }
    }

    expect($open)->toBe([]);
});

test('every exemption names a route that exists', function () {
    $names = collect(signedInRoutes())->map(fn (Route $route) => $route->getName())->all();
    $stale = array_diff(array_keys(OPEN_TO_EVERY_SIGNED_IN_USER), $names, app()->environment('local') ? [] : ['design']);

    expect(array_values($stale))->toBe([]);
});
