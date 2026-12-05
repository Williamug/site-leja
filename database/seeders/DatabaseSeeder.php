<?php

namespace Database\Seeders;

use App\Models\Role;
use App\Models\User;
use App\Services\Onboarding\CompanyProvisioningService;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed a demo company with one user per system role.
     *
     * Every user's password is `password`.
     */
    public function run(CompanyProvisioningService $companies): void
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
    }
}
