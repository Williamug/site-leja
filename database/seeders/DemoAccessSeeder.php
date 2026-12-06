<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Permission;
use App\Models\Project;
use App\Models\Role;
use App\Models\Scopes\CompanyContext;
use App\Models\User;
use App\Models\UserInvitation;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Users & roles as the design shows them (UsersRoles): a role the company
 * made itself, an invitation waiting to be accepted, and when people were
 * last active. Run after DemoProjectSeeder.
 */
class DemoAccessSeeder extends Seeder
{
    /**
     * Minutes ago each demo login was last active.
     *
     * @var array<string, int>
     */
    private const LAST_ACTIVE = [
        'director@example.com' => 5,
        'finance@example.com' => 95,
        'pm@example.com' => 30,
        'pm2@example.com' => 60 * 26,
        'site@example.com' => 140,
        'agnes@example.com' => 300,
        'fred@example.com' => 60 * 24 * 4,
        'auditor@example.com' => 400,
        'admin@example.com' => 2,
    ];

    public function run(): void
    {
        $company = Company::query()->where('name', DemoCompanySeeder::MAIN_COMPANY)->sole();

        CompanyContext::runFor($company->id, function () use ($company): void {
            $this->siteSupervisorRole();
            $this->pendingInvitation($company);
        });

        foreach (self::LAST_ACTIVE as $email => $minutes) {
            DB::table('users')->where('email', $email)->update(['last_active_at' => now()->subMinutes($minutes)]);
        }
    }

    private function siteSupervisorRole(): void
    {
        $role = Role::query()->create([
            'name' => 'Site Supervisor',
            'description' => 'Runs a site day to day under the Site Manager. Raises requests; approves nothing.',
        ]);

        $role->permissions()->sync(Permission::query()->whereIn('name', [
            'dashboard.view', 'projects.view', 'sites.view', 'budgets.view',
            'requests.view', 'requests.create', 'advances.view', 'expenses.view',
        ])->pluck('id'));
    }

    private function pendingInvitation(Company $company): void
    {
        $director = User::query()->inCompany($company->id)->where('email', 'director@example.com')->sole();
        $project = Project::query()->where('project_manager_id', '!=', null)->orderBy('id')->skip(1)->first();

        UserInvitation::query()->create([
            'name' => 'Esther Namata',
            'email' => 'esther@example.com',
            'role_id' => Role::query()->where('name', 'Project Manager')->value('id'),
            'assignments' => $project === null ? [] : [['project_id' => $project->id, 'site_id' => null]],
            // A token nobody holds: the demo invitation can be resent, not accepted.
            'token_hash' => hash('sha256', Str::random(48)),
            'expires_at' => now()->addDays(UserInvitation::DAYS_VALID - 2),
            'invited_by' => $director->id,
            'sent_at' => now()->subDays(2),
        ]);
    }
}
