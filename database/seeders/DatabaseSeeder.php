<?php

namespace Database\Seeders;

use App\Enums\ProjectStatus;
use App\Models\Role;
use App\Models\Scopes\CompanyContext;
use App\Models\User;
use App\Services\Onboarding\CompanyProvisioningService;
use App\Services\Projects\ProjectService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed a demo company with one user per system role and one project
     * with two sites.
     *
     * Every user's password is `password`.
     */
    public function run(CompanyProvisioningService $companies, ProjectService $projects): void
    {
        $company = $companies->create([
            'name' => 'Kira Construction',
            'legal_name' => 'Kira Construction Limited',
            'phone' => '+256414000000',
            'email' => 'info@kira-construction.test',
            'address' => 'Plot 12, Kira Road, Kampala',
        ]);

        $users = [
            'Director' => ['Grace Namuli', 'director@example.com'],
            'Finance Manager' => ['Peter Okello', 'finance@example.com'],
            'Project Manager' => ['Sarah Achieng', 'pm@example.com'],
            'Site Manager' => ['Joseph Mugisha', 'site@example.com'],
            'Auditor' => ['Ruth Nakato', 'auditor@example.com'],
            'Administrator' => ['David Ssempijja', 'admin@example.com'],
        ];

        foreach ($users as $roleName => [$name, $email]) {
            User::factory()->create([
                'company_id' => $company->id,
                'role_id' => Role::query()->acrossAllCompanies()->where('company_id', $company->id)->where('name', $roleName)->value('id'),
                'name' => $name,
                'email' => $email,
                'job_title' => $roleName,
            ]);
        }

        $byEmail = fn (string $email): User => User::query()->where('email', $email)->firstOrFail();

        CompanyContext::runFor($company->id, function () use ($projects, $byEmail): void {
            $project = $projects->create([
                'name' => 'Kira Heights Apartments — Block B',
                'client_name' => 'Kira Housing Co-operative Society',
                'location' => 'Kira Municipality, Wakiso',
                'contract_value' => '5350000000',
                'start_date' => '2026-03-03',
                'expected_completion_date' => '2027-06-30',
                'project_manager_id' => $byEmail('pm@example.com')->id,
                'status' => ProjectStatus::Active,
            ], $byEmail('director@example.com'));

            $projects->addSite($project, [
                'name' => 'Main block',
                'location' => 'Plot 4, Kira',
                'site_manager_id' => $byEmail('site@example.com')->id,
            ]);

            $projects->addSite($project, ['name' => 'External works & parking', 'location' => 'Plot 4, Kira']);
        });
    }
}
