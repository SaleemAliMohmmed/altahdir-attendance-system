<?php

namespace Database\Seeders;

use App\Enums\DeductionType;
use App\Models\DeductionRule;
use Illuminate\Database\Seeder;

class DeductionRuleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DeductionRule::updateOrCreate(
            ['code' => 'RULE_ABSENCE_HOURLY'],
            [
                'name' => 'Hourly Absence Deduction',
                'type' => DeductionType::HOURLY_ABSENCE,
                'rate_type' => 'hourly_multiplier',
                'rate_value' => 1.00,
                'description' => 'Deducts 1 hour of effective wage per absent hour.',
                'is_active' => true,
            ]
        );

        DeductionRule::updateOrCreate(
            ['code' => 'RULE_LATE_FLAT'],
            [
                'name' => 'Late Arrival Flat Penalty',
                'type' => DeductionType::LATE_PENALTY,
                'rate_type' => 'flat',
                'rate_value' => 50.00,
                'description' => 'Flat 50 SAR deduction for late check-in past the grace period.',
                'is_active' => true,
            ]
        );

        DeductionRule::updateOrCreate(
            ['code' => 'RULE_HALF_DAY'],
            [
                'name' => 'Half Day Absence Penalty',
                'type' => DeductionType::FLAT_RATE,
                'rate_type' => 'percentage',
                'rate_value' => 50.00,
                'description' => 'Deducts 50% of daily wage for half-day unattended.',
                'is_active' => true,
            ]
        );
    }
}
