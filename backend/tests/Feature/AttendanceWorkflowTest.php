<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EmployeeStatus;
use App\Enums\SalaryType;
use App\Enums\UserRole;
use App\Enums\VerificationMethod;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\ShiftPeriod;
use App\Models\User;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AttendanceWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;
    protected Employee $employee;
    protected WorkSchedule $workSchedule;
    protected ShiftPeriod $period1;
    protected string $token;

    protected function setUp(): void
    {
        parent::setUp();

        // 1. Create User & Employee
        $this->user = User::create([
            'name' => 'محمد أحمد',
            'email' => 'mohamed@altahdir.com',
            'password' => Hash::make('Employee@123456'),
            'role' => UserRole::EMPLOYEE,
            'is_active' => true,
        ]);

        // 2. Create Work Schedule with Shift Period (08:00 - 16:00)
        $this->workSchedule = WorkSchedule::create([
            'name' => 'الدوام الصباحي العام',
            'code' => 'SCH-MORNING-01',
            'type' => 'fixed',
            'total_working_hours' => 8.0,
            'is_active' => true,
        ]);

        $this->period1 = ShiftPeriod::create([
            'work_schedule_id' => $this->workSchedule->id,
            'name' => 'الفترة الصباحية',
            'period_order' => 1,
            'start_time' => '08:00:00',
            'end_time' => '16:00:00',
            'check_in_start_time' => '07:30:00',
            'check_in_end_time' => '09:00:00',
            'check_out_start_time' => '15:30:00',
            'check_out_end_time' => '17:00:00',
            'grace_period_minutes' => 15,
            'working_hours' => 8.0,
            'is_attendance_open' => true,
            'is_active' => true,
        ]);

        $this->employee = Employee::create([
            'user_id' => $this->user->id,
            'employee_code' => 'EMP-TEST-001',
            'job_title' => 'مهندس نظم',
            'department' => 'تقنية المعلومات',
            'salary_type' => SalaryType::MONTHLY,
            'base_salary' => 10000,
            'status' => EmployeeStatus::ACTIVE,
            'date_of_joining' => '2026-01-01',
            'device_id' => 'DEV-TEST-PHONE-UUID',
            'device_model' => 'Pixel 8 Pro',
            'work_schedule_id' => $this->workSchedule->id,
        ]);

        $this->token = $this->user->createToken('test-token')->plainTextToken;
    }

    /**
     * Test 1: Employee can check in successfully and check_out_at remains NULL.
     */
    public function test_employee_check_in_creates_record_without_checkout(): void
    {
        Carbon::setTestNow('2026-09-24 08:10:00'); // Thursday

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
                'latitude' => 24.7136,
                'longitude' => 46.6753,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل حضورك بنجاح. يوم عمل موفق!',
                'data' => [
                    'status' => [
                        'code' => 'present',
                        'label' => 'حاضر',
                    ],
                    'check_out_at' => null,
                ],
            ]);

        $attendance = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('date', '2026-09-24')
            ->first();

        $this->assertNotNull($attendance);
        $this->assertNotNull($attendance->check_in_at);
        $this->assertNull($attendance->check_out_at);
        $this->assertEquals(AttendanceStatus::PRESENT, $attendance->status);
    }

    /**
     * Test 2: Duplicate Check-In attempt when already checked in is rejected with warning.
     */
    public function test_duplicate_check_in_is_rejected_with_warning(): void
    {
        Carbon::setTestNow('2026-09-24 08:10:00');

        // Initial check-in
        $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ])->assertStatus(200);

        // Duplicate check-in attempt
        $secondResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ]);

        $secondResponse->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertStringContainsString('لديك تسجيل حضور جارٍ بالفعل', $secondResponse->json('message'));
    }

    /**
     * Test 3: Check-Out without Check-In is rejected with clear message.
     */
    public function test_check_out_without_check_in_is_rejected(): void
    {
        Carbon::setTestNow('2026-09-24 16:05:00');

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-out', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertStringContainsString('لم يتم تسجيل الحضور لهذا اليوم بعد', $response->json('message'));
    }

    /**
     * Test 4: Check-Out after Check-In succeeds and records total hours.
     */
    public function test_employee_can_check_out_successfully_after_work(): void
    {
        // 1. Check in at 08:00
        Carbon::setTestNow('2026-09-24 08:00:00');
        $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ])->assertStatus(200);

        // 2. Check out at 16:00 (8 hours later)
        Carbon::setTestNow('2026-09-24 16:00:00');
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-out', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل انصرافك بنجاح. شكراً لجهودك اليوم!',
                'data' => [
                    'total_working_hours' => 8.0,
                ],
            ]);

        $attendance = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('date', '2026-09-24')
            ->first();

        $this->assertNotNull($attendance->check_out_at);
        $this->assertEquals(8.0, (float) $attendance->total_working_hours);
    }

    /**
     * Test 5: Duplicate Check-Out is rejected with already checked out alert.
     */
    public function test_duplicate_check_out_is_rejected(): void
    {
        // 1. Check in
        Carbon::setTestNow('2026-09-24 08:00:00');
        $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ])->assertStatus(200);

        // 2. First Check out
        Carbon::setTestNow('2026-09-24 16:00:00');
        $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-out', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ])->assertStatus(200);

        // 3. Second Check out attempt
        $secondCheckoutResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-out', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ]);

        $secondCheckoutResponse->assertStatus(422)
            ->assertJson([
                'success' => false,
            ]);

        $this->assertStringContainsString('تم تسجيل الانصراف مسبقاً', $secondCheckoutResponse->json('message'));
    }

    /**
     * Test 6: Today status endpoint provides rich status information.
     */
    public function test_today_status_endpoint_returns_rich_status(): void
    {
        Carbon::setTestNow('2026-09-24 08:15:00');

        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->getJson('/api/v1/attendance/today');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'date' => '2026-09-24',
                    'is_friday' => false,
                    'has_checked_in' => false,
                    'has_checked_out' => false,
                    'is_currently_working' => false,
                    'can_check_in' => true,
                    'can_check_out' => false,
                ],
            ]);
    }

    /**
     * Test 7: Multi-period shift attendance: Period 1 completed, then Period 2 check-in.
     */
    public function test_multi_period_shift_attendance_flow(): void
    {
        // Add Period 2 (Evening: 16:00 - 20:00)
        $period2 = ShiftPeriod::create([
            'work_schedule_id' => $this->workSchedule->id,
            'name' => 'الفترة المسائية',
            'period_order' => 2,
            'start_time' => '16:00:00',
            'end_time' => '20:00:00',
            'check_in_start_time' => '15:30:00',
            'check_in_end_time' => '17:00:00',
            'check_out_start_time' => '19:30:00',
            'check_out_end_time' => '21:00:00',
            'grace_period_minutes' => 15,
            'working_hours' => 4.0,
            'is_attendance_open' => true,
            'is_active' => true,
        ]);

        // 1. Period 1 Check-in at 08:00
        Carbon::setTestNow('2026-09-24 08:00:00');
        $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ])->assertStatus(200);

        // 2. Period 1 Check-out at 12:00
        Carbon::setTestNow('2026-09-24 12:00:00');
        $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-out', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ])->assertStatus(200);

        // 3. Period 2 Check-in at 16:00
        Carbon::setTestNow('2026-09-24 16:00:00');
        $p2CheckInResponse = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ]);

        $p2CheckInResponse->assertStatus(200);

        // Verify that 2 distinct attendance records exist for today
        $attendances = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('date', '2026-09-24')
            ->get();

        $this->assertCount(2, $attendances);
        $this->assertEquals($this->period1->id, $attendances[0]->shift_period_id);
        $this->assertNotNull($attendances[0]->check_out_at);
        $this->assertEquals($period2->id, $attendances[1]->shift_period_id);
        $this->assertNull($attendances[1]->check_out_at);
    }

    /**
     * Test 8: Early check-in (07:30) and late check-out (16:30) for 08:00-16:00 shift
     * must be clamped to EXACTLY 8.00 working hours (preventing extra 60 mins).
     */
    public function test_early_check_in_and_late_check_out_are_clamped_to_exact_shift_hours(): void
    {
        // Check-in early at 07:30 (Shift starts at 08:00)
        Carbon::setTestNow('2026-09-24 07:30:00');
        $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ])->assertStatus(200);

        // Check-out late at 16:30 (Shift ends at 16:00)
        Carbon::setTestNow('2026-09-24 16:30:00');
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-out', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'total_working_hours' => 8.0,
                    'early_leave_minutes' => 0,
                    'late_minutes' => 0,
                ],
            ]);

        $attendance = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('date', '2026-09-24')
            ->first();

        // Must be capped at 8.00 hours, NOT 9.00 hours
        $this->assertEquals(8.00, (float) $attendance->total_working_hours);
    }

    /**
     * Test 9: Late check-in (08:30) with late check-out (16:30) cannot self-compensate.
     * Must calculate 7.50 hours and record 30 minutes late.
     */
    public function test_late_check_in_with_late_check_out_cannot_self_compensate(): void
    {
        // Check-in late at 08:30 (Shift starts at 08:00, 15m grace -> 30 mins late)
        Carbon::setTestNow('2026-09-24 08:30:00');
        $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ])->assertStatus(200);

        // Check-out late at 16:30 (Shift ends at 16:00)
        Carbon::setTestNow('2026-09-24 16:30:00');
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-out', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'total_working_hours' => 7.5,
                    'late_minutes' => 30,
                    'early_leave_minutes' => 0,
                ],
            ]);

        $attendance = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('date', '2026-09-24')
            ->first();

        $this->assertEquals(7.50, (float) $attendance->total_working_hours);
        $this->assertEquals(30, (int) $attendance->late_minutes);
    }

    /**
     * Test 10: Early check-in (07:30) with early leave (15:30).
     * Must calculate 7.50 hours and record 30 minutes early leave.
     */
    public function test_early_check_in_with_early_leave(): void
    {
        // Check-in early at 07:30 (Shift starts at 08:00)
        Carbon::setTestNow('2026-09-24 07:30:00');
        $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ])->assertStatus(200);

        // Check-out early at 15:30 (Shift ends at 16:00 -> 30 mins early leave)
        Carbon::setTestNow('2026-09-24 15:30:00');
        $response = $this->withHeader('Authorization', 'Bearer ' . $this->token)
            ->postJson('/api/v1/attendance/check-out', [
                'verification_method' => 'button',
                'device_id' => 'DEV-TEST-PHONE-UUID',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'total_working_hours' => 7.5,
                    'early_leave_minutes' => 30,
                    'late_minutes' => 0,
                ],
            ]);

        $attendance = Attendance::where('employee_id', $this->employee->id)
            ->whereDate('date', '2026-09-24')
            ->first();

        $this->assertEquals(7.50, (float) $attendance->total_working_hours);
        $this->assertEquals(30, (int) $attendance->early_leave_minutes);
    }
}
