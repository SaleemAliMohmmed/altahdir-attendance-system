<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the admin account plus the default shifts and deduction rules.
     *
     * Fictional demo employees are added only in local/testing environments
     * or when SEED_DEMO_DATA=true, so production databases stay clean.
     */
    public function run(): void
    {
        $this->call([
            UserAndEmployeeSeeder::class,
            ShiftSeeder::class,
            DeductionRuleSeeder::class,
        ]);

        if (app()->environment(['local', 'testing']) || filter_var(env('SEED_DEMO_DATA', false), FILTER_VALIDATE_BOOLEAN)) {
            $this->call(DemoEmployeeSeeder::class);
        }
    }
}
