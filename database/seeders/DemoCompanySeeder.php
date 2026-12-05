<?php

namespace Database\Seeders;

use App\Models\Company;
use App\Models\Role;
use App\Models\User;
use App\Services\Onboarding\CompanyProvisioningService;
use Illuminate\Database\Seeder;

/**
 * Sample companies and their people.
 *
 * Nile Crest Builders is the main demo company (the name the design uses),
 * with one sign-in per system role plus extra site staff. Lakeside
 * Contractors is a second, small company, there to show that one company
 * never sees another's records.
 *
 * Every password is `password`.
 */
class DemoCompanySeeder extends Seeder
{
    public const MAIN_COMPANY = 'Nile Crest Builders';

    public const SECOND_COMPANY = 'Lakeside Contractors';

    /**
     * @var array<string, array<int, array{0: string, 1: string, 2: string}>>
     */
    private const PEOPLE = [
        self::MAIN_COMPANY => [
            ['Director', 'Grace Namuli', 'director@example.com'],
            ['Finance Manager', 'Peter Okello', 'finance@example.com'],
            ['Project Manager', 'Sarah Achieng', 'pm@example.com'],
            ['Project Manager', 'Daniel Wasswa', 'pm2@example.com'],
            ['Site Manager', 'Joseph Mugisha', 'site@example.com'],
            ['Site Manager', 'Agnes Akello', 'agnes@example.com'],
            ['Site Manager', 'Fred Kasozi', 'fred@example.com'],
            ['Auditor', 'Ruth Nakato', 'auditor@example.com'],
            ['Administrator', 'David Ssempijja', 'admin@example.com'],
        ],
        self::SECOND_COMPANY => [
            ['Director', 'Moses Kato', 'director@lakeside.example.com'],
            ['Project Manager', 'Esther Nabirye', 'pm@lakeside.example.com'],
        ],
    ];

    public function run(CompanyProvisioningService $companies): void
    {
        $this->seedCompany($companies, [
            'name' => self::MAIN_COMPANY,
            'legal_name' => 'Nile Crest Builders Limited',
            'tin' => '1000234567',
            'phone' => '+256414000000',
            'email' => 'info@nilecrest.example.com',
            'address' => 'Plot 12, Kira Road, Kampala',
        ]);

        $this->seedCompany($companies, [
            'name' => self::SECOND_COMPANY,
            'legal_name' => 'Lakeside Contractors Limited',
            'tin' => '1000765432',
            'phone' => '+256392000000',
            'email' => 'info@lakeside.example.com',
            'address' => 'Plot 3, Edward Avenue, Masaka',
        ]);
    }

    /**
     * @param  array<string, string>  $attributes
     */
    private function seedCompany(CompanyProvisioningService $companies, array $attributes): Company
    {
        $company = $companies->create($attributes);

        foreach (self::PEOPLE[$company->name] as [$roleName, $name, $email]) {
            User::factory()->create([
                'company_id' => $company->id,
                'role_id' => Role::query()->acrossAllCompanies()
                    ->where('company_id', $company->id)
                    ->where('name', $roleName)
                    ->value('id'),
                'name' => $name,
                'email' => $email,
                'job_title' => $roleName,
            ]);
        }

        return $company;
    }
}
