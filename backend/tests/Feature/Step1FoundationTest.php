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
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Step1FoundationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * Test admin user seeded and Sanctum token issuance.
     */
    public function test_admin_user_and_sanctum_token_generation(): void
    {
        $admin = User::where('email', 'admin@altahdir.com')->first();

        $this->assertNotNull($admin);
        $this->assertEquals(UserRole::ADMIN, $admin->role);
        $this->assertTrue($admin->isAdmin());
        $this->assertFalse($admin->isEmployee());

        // Test Sanctum token generation
        $token = $admin->createToken('admin-test-token')->plainTextToken;
        $this->assertNotEmpty($token);
    }

    /**
     * Test employee models, relationships, and effective hourly rate calculation.
     */
    public function test_employee_relationships_and_salary_calculations(): void
    {
        $employeeUser = User::where('email', 'ahmed@altahdir.com')->first();
        $this->assertNotNull($employeeUser);
        $this->assertTrue($employeeUser->isEmployee());

        $employee = $employeeUser->employee;
        $this->assertNotNull($employee);
        $this->assertEquals('EMP-1001', $employee->employee_code);
        $this->assertEquals(SalaryType::MONTHLY, $employee->salary_type);
        $this->assertEquals(15000.00, $employee->base_salary);

        // Effective hourly rate: 15000 / (30 * 8) = 62.50
        $this->assertEquals(62.50, $employee->effective_hourly_rate);

        // Test shift relationship
        $this->assertInstanceOf(Shift::class, $employee->shift);
        $this->assertEquals('SHIFT_MORNING', $employee->shift->code);

        // Test device lock matching
        $this->assertTrue($employee->matchesDevice('DEV-AHMED-IOS-9901'));
        $this->assertFalse($employee->matchesDevice('RANDOM_UNAUTHORIZED_DEVICE'));
    }

    /**
     * Test shift window validation and late minutes calculation.
     */
    public function test_shift_timings_and_grace_period_calculation(): void
    {
        $shift = Shift::where('code', 'SHIFT_MORNING')->first();
        $this->assertNotNull($shift);

        // On time check-in (08:10 on 08:00 start with 15 mins grace period)
        $onTime = Carbon::parse('2026-09-15 08:10:00');
        $this->assertEquals(0, $shift->calculateLateMinutes($onTime));

        // Late check-in (08:35 on 08:00 start -> 35 mins late)
        $lateTime = Carbon::parse('2026-09-15 08:35:00');
        $this->assertEquals(35, $shift->calculateLateMinutes($lateTime));

        // Check in window check (07:30 to 09:30)
        $validWindow = Carbon::parse('2026-09-15 08:00:00');
        $this->assertTrue($shift->isCheckInWindowOpen($validWindow));

        $outsideWindow = Carbon::parse('2026-09-15 11:00:00');
        $this->assertFalse($shift->isCheckInWindowOpen($outsideWindow));
    }

    /**
     * Test attendance daily unique constraint per employee and query scopes.
     */
    public function test_attendance_unique_constraint_and_scopes(): void
    {
        $employee = Employee::where('employee_code', 'EMP-1001')->first();
        $shift = Shift::where('code', 'SHIFT_MORNING')->first();

        $testDate = '2026-09-10';

        // Uniqueness is per employee + date + shift period (split schedules allow
        // several periods a day), so both records use the same period.
        $schedule = \App\Models\WorkSchedule::create(['name' => 'جدول اختبار', 'code' => 'SCHED_T', 'type' => 'single', 'total_working_hours' => 8, 'is_active' => true]);
        $period = \App\Models\ShiftPeriod::create([
            'work_schedule_id' => $schedule->id, 'name' => 'الفترة الصباحية', 'period_order' => 1,
            'start_time' => '08:00', 'end_time' => '16:00', 'check_in_start_time' => '07:30', 'check_in_end_time' => '09:00',
            'check_out_start_time' => '15:45', 'check_out_end_time' => '17:00', 'grace_period_minutes' => 15,
            'working_hours' => 8, 'is_attendance_open' => true, 'is_active' => true,
        ]);

        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'shift_period_id' => $period->id,
            'date' => $testDate,
            'check_in_at' => Carbon::parse("$testDate 08:00:00"),
            'check_out_at' => Carbon::parse("$testDate 16:00:00"),
            'status' => AttendanceStatus::PRESENT,
            'verification_method' => VerificationMethod::BIOMETRIC,
            'check_in_device_id' => $employee->device_id,
            'total_working_hours' => 8.00,
        ]);

        // Query scopes
        $this->assertEquals(1, Attendance::forDate($testDate)->count());
        $this->assertEquals(1, Attendance::withinPeriod($testDate, $testDate)->count());

        // Duplicate attendance for same employee on same date MUST fail unique constraint
        $this->expectException(QueryException::class);

        Attendance::create([
            'employee_id' => $employee->id,
            'shift_id' => $shift->id,
            'shift_period_id' => $period->id,
            'date' => $testDate,
            'check_in_at' => Carbon::parse("$testDate 08:05:00"),
            'status' => AttendanceStatus::PRESENT,
        ]);
    }

    /**
     * Test deduction calculations and payroll linkage.
     */
    public function test_deduction_and_payroll_engine_flow(): void
    {
        $employee = Employee::where('employee_code', 'EMP-1001')->first();
        $admin = User::where('email', 'admin@altahdir.com')->first();
        $lateRule = DeductionRule::where('code', 'RULE_LATE_FLAT')->first();

        // Calculate late penalty
        $penaltyAmount = $lateRule->calculateAmount($employee, 1.0);
        $this->assertEquals(50.00, $penaltyAmount);

        // Create an unattached deduction
        $deduction = Deduction::create([
            'employee_id' => $employee->id,
            'rule_id' => $lateRule->id,
            'type' => DeductionType::LATE_PENALTY,
            'amount' => $penaltyAmount,
            'reason' => 'Test late arrival deduction',
            'deduction_date' => '2026-09-12',
            'is_approved' => true,
            'approved_by' => $admin->id,
        ]);

        $this->assertTrue(Deduction::unprocessed()->where('id', $deduction->id)->exists());

        // Process Payroll for September 2026
        $payroll = Payroll::create([
            'employee_id' => $employee->id,
            'payroll_period_start' => '2026-09-01',
            'payroll_period_end' => '2026-09-30',
            'base_salary' => $employee->base_salary,
            'total_working_days' => 22,
            'actual_attended_days' => 21,
            'absent_days' => 0,
            'late_days' => 1,
            'total_late_minutes' => 35,
            'total_working_hours' => 168.00,
            'total_deductions' => 50.00,
            'total_bonuses' => 0.00,
            'net_salary' => 14950.00,
            'status' => PayrollStatus::APPROVED,
            'approved_by' => $admin->id,
        ]);

        // Attach deduction to payroll
        $deduction->update(['payroll_id' => $payroll->id]);

        $this->assertFalse(Deduction::unprocessed()->where('id', $deduction->id)->exists());
        $this->assertEquals(1, $payroll->deductions()->count());
        $this->assertEquals(PayrollStatus::APPROVED, $payroll->status);
    }
}
