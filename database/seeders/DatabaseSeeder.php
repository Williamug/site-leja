<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the sample data: two companies with their people, then their
     * projects. Every password is `password`; sign-ins are listed in
     * DemoCompanySeeder.
     */
    public function run(): void
    {
        $this->call([
            DemoCompanySeeder::class,
            DemoApprovalRuleSeeder::class,
            DemoProjectSeeder::class,
            DemoAccessSeeder::class,
            DemoSupplierSeeder::class,
        ]);
    }
}
