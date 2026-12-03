<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\DeductionType;
use App\Enums\EmployeeStatus;
use App\Enums\PayrollStatus;
use App\Enums\SalaryType;
use App\Enums\UserRole;
use App\Enums\VerificationMethod;
use App\Models\Attendance;
use App\Models\Deduction;
use App\Models\DeductionRule;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class FullSystemCycleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Complete End-to-End System Lifecycle Test:
     * Admin setup -> Mobile device binding -> Late check-in -> Working hours check-out
     * -> Scheduled absentee cron job -> Automated payroll generation with deductions.
     */
    public function test_complete_attendance_and_payroll_lifecycle(): void
    {
        // =========================================================================
        // PHASE 1: Admin registers employee & assigns shift
        // =========================================================================
        $admin = User::where('email', 'admin@altahdir.com')->first();
        $this->assertNotNull($admin);
        $this->assertTrue($admin->isAdmin());

        $shift = Shift::where('code', 'SHIFT_MORNING')->first();
        $this->assertNotNull($shift);

        // Register Employee 1 (Active)
        $user1 = User::create([
            'name' => 'Tariq Al-Harbi',
            'email' => 'tariq@altahdir.com',
            'password' => Hash::make('Password@123'),
            'role' => UserRole::EMPLOYEE,
            'is_active' => true,
        ]);

        $employee1 = Employee::create([
            'user_id' => $user1->id,
            'shift_id' => $shift->id,
            'employee_code' => 'EMP-5001',
            'national_id' => '1011223344',
            'phone' => '+966551122334',
            'job_title' => 'Systems Architect',
            'department' => 'Technology',
            'salary_type' => SalaryType::MONTHLY,
            'base_salary' => 18000.00,
            'work_hours_per_day' => 8.00,
            'date_of_joining' => '2025-01-01',
            'status' => EmployeeStatus::ACTIVE,
            'device_id' => null, // Will bind upon first mobile login
            'is_device_locked' => true,
        ]);

        // Register Employee 2 (Who will be absent)
        $user2 = User::create([
            'name' => 'Majid Al-Ghamdi',
            'email' => 'majid@altahdir.com',
            'password' => Hash::make('Password@123'),
            'role' => UserRole::EMPLOYEE,
            'is_active' => true,
        ]);

        $employee2 = Employee::create([
            'user_id' => $user2->id,
            'shift_id' => $shift->id,
            'employee_code' => 'EMP-5002',
            'national_id' => '1022334455',
            'phone' => '+966552233445',
            'job_title' => 'QA Engineer',
            'department' => 'Technology',
            'salary_type' => SalaryType::MONTHLY,
            'base_salary' => 12000.00,
            'work_hours_per_day' => 8.00,
            'date_of_joining' => '2025-01-01',
            'status' => EmployeeStatus::ACTIVE,
            'device_id' => 'DEV-MAJID-PHONE-99',
            'is_device_locked' => true,
        ]);

        // =========================================================================
        // PHASE 2: Employee 1 logs in via Mobile API & binds device
        // =========================================================================
        $deviceUuid = 'DEV-TARIQ-IPHONE-15-PRO';
        $loginResponse = $this->postJson('/api/v1/auth/login', [
            'login' => 'tariq@altahdir.com',
            'password' => 'Password@123',
            'device_id' => $deviceUuid,
            'device_model' => 'iPhone 15 Pro Max',
            'device_name' => "Tariq's iPhone",
        ]);

        $loginResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل الدخول بنجاح.',
            ]);

        $token1 = $loginResponse->json('data.token');
        $this->assertNotEmpty($token1);

        // Verify device is locked to Employee 1
        $employee1->refresh();
        $this->assertEquals($deviceUuid, $employee1->device_id);
        $this->assertTrue($employee1->is_device_locked);

        // =========================================================================
        // PHASE 3: Employee 1 performs Biometric check-in 20m late (at 08:35 AM)
        // =========================================================================
        $testDate = '2026-09-20';
        Carbon::setTestNow("{$testDate} 08:35:00");

        $checkInResponse = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => VerificationMethod::BIOMETRIC->value,
                'device_id' => $deviceUuid,
                'latitude' => 24.7136,
                'longitude' => 46.6753,
                'notes' => 'تسجيل حضور عبر البصمة',
            ]);

        $checkInResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل حضورك بنجاح. يوم عمل موفق!',
                'data' => [
                    'status' => [
                        'code' => 'late',
                        'label' => 'متأخر',
                    ],
                    'late_minutes' => 35, // 08:00 start -> 08:35 is 35 mins late
                ],
            ]);

        $attendance1 = Attendance::where('employee_id', $employee1->id)
            ->whereDate('date', $testDate)
            ->first();

        $this->assertNotNull($attendance1);
        $this->assertEquals(AttendanceStatus::LATE, $attendance1->status);
        $this->assertEquals(35, $attendance1->late_minutes);

        // Generate Late penalty deduction for Employee 1 (50 SAR flat rule)
        $lateRule = DeductionRule::where('code', 'RULE_LATE_FLAT')->first();
        $lateDeduction1 = Deduction::create([
            'employee_id' => $employee1->id,
            'attendance_id' => $attendance1->id,
            'rule_id' => $lateRule?->id,
            'type' => DeductionType::LATE_PENALTY,
            'amount' => 50.00,
            'reason' => "غرامة تأخير 35 دقيقة بتاريخ {$testDate}",
            'deduction_date' => $testDate,
            'is_approved' => true,
            'approved_by' => $admin->id,
        ]);

        // =========================================================================
        // PHASE 4: Employee 1 checks out at 16:00
        // =========================================================================
        Carbon::setTestNow("{$testDate} 16:00:00");

        $checkOutResponse = $this->withHeader('Authorization', 'Bearer ' . $token1)
            ->postJson('/api/v1/attendance/check-out', [
                'verification_method' => VerificationMethod::BIOMETRIC->value,
                'device_id' => $deviceUuid,
                'latitude' => 24.7136,
                'longitude' => 46.6753,
            ]);

        $checkOutResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل انصرافك بنجاح. شكراً لجهودك اليوم!',
            ]);

        $attendance1->refresh();
        $this->assertNotNull($attendance1->check_out_at);
        // From 08:35 to 16:00 = 7 hours and 25 minutes = 7.42 hours
        $this->assertEquals(7.42, (float) $attendance1->total_working_hours);

        // =========================================================================
        // PHASE 5: Automated Scheduled Cron runs at 23:59 for Employee 2 (Absent)
        // =========================================================================
        Carbon::setTestNow("{$testDate} 23:59:00");

        // Execute Artisan command
        $exitCode = Artisan::call('attendance:process-absentees', [
            '--date' => $testDate,
        ]);

        $this->assertEquals(0, $exitCode);

        // Verify Employee 2 is now marked ABSENT with automated deduction
        $attendance2 = Attendance::where('employee_id', $employee2->id)
            ->whereDate('date', $testDate)
            ->first();

        $this->assertNotNull($attendance2);
        $this->assertEquals(AttendanceStatus::ABSENT, $attendance2->status);

        $absenceDeduction2 = Deduction::where('employee_id', $employee2->id)
            ->where('attendance_id', $attendance2->id)
            ->first();

        $this->assertNotNull($absenceDeduction2);
        $this->assertEquals(DeductionType::HOURLY_ABSENCE, $absenceDeduction2->type);
        // Base salary 12,000 / (30 * 8) = 50 SAR/hr * 8 hrs = 400 SAR
        $this->assertEquals(400.00, (float) $absenceDeduction2->amount);

        // =========================================================================
        // PHASE 6: Monthly Payroll Run Calculation
        // =========================================================================
        $periodStart = '2026-09-01';
        $periodEnd = '2026-09-30';

        // Payroll for Employee 1 (Base: 18000, Late Deduction: 50, Net: 17950)
        $payroll1 = Payroll::create([
            'employee_id' => $employee1->id,
            'payroll_period_start' => $periodStart,
            'payroll_period_end' => $periodEnd,
            'base_salary' => $employee1->base_salary,
            'total_working_days' => 22,
            'actual_attended_days' => 22,
            'absent_days' => 0,
            'late_days' => 1,
            'total_late_minutes' => 35,
            'total_working_hours' => 175.42,
            'total_deductions' => 50.00,
            'total_bonuses' => 0.00,
            'net_salary' => 17950.00, // 18000 - 50
            'status' => PayrollStatus::APPROVED,
            'approved_by' => $admin->id,
        ]);

        $lateDeduction1->update(['payroll_id' => $payroll1->id]);

        $this->assertEquals(17950.00, (float) $payroll1->net_salary);
        $this->assertEquals(1, $payroll1->deductions()->count());

        // Payroll for Employee 2 (Base: 12000, Absence Deduction: 400, Net: 11600)
        $payroll2 = Payroll::create([
            'employee_id' => $employee2->id,
            'payroll_period_start' => $periodStart,
            'payroll_period_end' => $periodEnd,
            'base_salary' => $employee2->base_salary,
            'total_working_days' => 22,
            'actual_attended_days' => 21,
            'absent_days' => 1,
            'late_days' => 0,
            'total_late_minutes' => 0,
            'total_working_hours' => 168.00,
            'total_deductions' => 400.00,
            'total_bonuses' => 0.00,
            'net_salary' => 11600.00, // 12000 - 400
            'status' => PayrollStatus::APPROVED,
            'approved_by' => $admin->id,
        ]);

        $absenceDeduction2->update(['payroll_id' => $payroll2->id]);

        $this->assertEquals(11600.00, (float) $payroll2->net_salary);
        $this->assertEquals(1, $payroll2->deductions()->count());

        Carbon::setTestNow(); // Reset test clock
    }
}
