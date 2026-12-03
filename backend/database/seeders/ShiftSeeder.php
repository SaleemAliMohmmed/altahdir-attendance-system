<?php

namespace Database\Seeders;

use App\Models\Shift;
use Illuminate\Database\Seeder;

class ShiftSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        Shift::updateOrCreate(
            ['code' => 'SHIFT_MORNING'],
            [
                'name' => 'الوردية الصباحية (الدوام الإداري)',
                'start_time' => '08:00:00',
                'end_time' => '16:00:00',
                'check_in_start_time' => '07:30:00',
                'check_in_end_time' => '09:00:00',
                'check_out_start_time' => '15:45:00',
                'check_out_end_time' => '17:00:00',
                'grace_period_minutes' => 15,
                'is_attendance_open' => true,
                'working_hours' => 8.00,
                'is_active' => true,
            ]
        );

        Shift::updateOrCreate(
            ['code' => 'SHIFT_EVENING'],
            [
                'name' => 'الوردية المسائية (العمليات والمبيعات)',
                'start_time' => '15:00:00',
                'end_time' => '21:30:00',
                'check_in_start_time' => '14:30:00',
                'check_in_end_time' => '16:00:00',
                'check_out_start_time' => '21:15:00',
                'check_out_end_time' => '22:30:00',
                'grace_period_minutes' => 15,
                'is_attendance_open' => true,
                'working_hours' => 6.50,
                'is_active' => true,
            ]
        );

        Shift::updateOrCreate(
            ['code' => 'SHIFT_NIGHT'],
            [
                'name' => 'وردية الدعم الفني والمناوبات الليلية',
                'start_time' => '00:00:00',
                'end_time' => '08:00:00',
                'check_in_start_time' => '23:30:00',
                'check_in_end_time' => '01:30:00',
                'check_out_start_time' => '07:30:00',
                'check_out_end_time' => '09:30:00',
                'grace_period_minutes' => 15,
                'is_attendance_open' => true,
                'working_hours' => 8.00,
                'is_active' => true,
            ]
        );
    }
}
