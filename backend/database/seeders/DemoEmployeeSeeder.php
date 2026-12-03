<?php

namespace Database\Seeders;

use App\Enums\EmployeeStatus;
use App\Enums\SalaryType;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

/**
 * Fictional demo employees for local development and the test suite.
 *
 * Never runs in production: DatabaseSeeder only calls it in the local and
 * testing environments, or when SEED_DEMO_DATA=true.
 * Every demo account uses the password "Employee@123456".
 */
class DemoEmployeeSeeder extends Seeder
{
    public function run(): void
    {
        $morning = Shift::where('code', 'SHIFT_MORNING')->first();
        $evening = Shift::where('code', 'SHIFT_EVENING')->first();

        $employees = [
            ['ahmed@altahdir.com', 'Ahmed Al-Mansoor', 'EMP-1001', 'مهندس برمجيات', 'تقنية المعلومات', SalaryType::MONTHLY, 15000.00, null, $morning],
            ['sara@altahdir.com', 'Sara Al-Otaibi', 'EMP-1002', 'أخصائية موارد بشرية', 'الموارد البشرية', SalaryType::MONTHLY, 9000.00, null, $morning],
            ['fahad@altahdir.com', 'Fahad Al-Qahtani', 'EMP-1003', 'دعم فني', 'تقنية المعلومات', SalaryType::HOURLY, 0, 45.00, $evening ?? $morning],
            ['noura@altahdir.com', 'Noura Al-Shehri', 'EMP-1004', 'مشرفة عمليات', 'العمليات', SalaryType::MONTHLY, 11000.00, null, $morning],
        ];

        // Each demo employee has a registered phone; Ahmed's is locked so the
        // device-binding flow can be tried out.
        $devices = [
            'EMP-1001' => 'DEV-AHMED-IOS-9901',
            'EMP-1002' => 'DEV-SARA-ANDROID-2201',
            'EMP-1003' => 'DEV-FAHAD-ANDROID-3301',
            'EMP-1004' => 'DEV-NOURA-IOS-4401',
        ];
        $locked = ['EMP-1001'];

        foreach ($employees as [$email, $name, $code, $title, $department, $type, $salary, $hourly, $shift]) {
            $user = User::firstOrCreate(
                ['email' => $email],
                [
                    'name' => $name,
                    'password' => Hash::make('Employee@123456'),
                    'role' => UserRole::EMPLOYEE,
                    'is_active' => true,
                ]
            );

            Employee::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'shift_id' => $shift?->id,
                    'employee_code' => $code,
                    'job_title' => $title,
                    'department' => $department,
                    'salary_type' => $type,
                    'base_salary' => $salary,
                    'hourly_rate' => $hourly,
                    'work_hours_per_day' => 8.00,
                    'date_of_joining' => now()->subYear()->toDateString(),
                    'status' => EmployeeStatus::ACTIVE,
                    'device_id' => $devices[$code],
                    'is_device_locked' => in_array($code, $locked, true),
                ]
            );
        }
    }
}
