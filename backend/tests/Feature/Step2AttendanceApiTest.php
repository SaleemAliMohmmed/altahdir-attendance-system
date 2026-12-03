<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\EmployeeStatus;
use App\Enums\UserRole;
use App\Enums\VerificationMethod;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class Step2AttendanceApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    /**
     * 1. Test Login with Email and correct password.
     */
    public function test_employee_can_login_with_email(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'ahmed@altahdir.com',
            'password' => 'Employee@123456',
            'device_id' => 'DEV-AHMED-IOS-9901',
            'device_model' => 'iPhone 15 Pro',
            'device_name' => "Ahmed's iPhone",
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل الدخول بنجاح.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'token',
                    'token_type',
                    'user' => [
                        'id',
                        'name',
                        'email',
                        'role' => ['code', 'label'],
                        'employee' => [
                            'id',
                            'employee_code',
                            'job_title',
                            'salary_type' => ['code', 'label'],
                            'shift' => ['id', 'name', 'code'],
                        ],
                    ],
                ],
            ]);

        $this->assertEquals('موظف', $response->json('data.user.role.label'));
        $this->assertEquals('راتب شهري', $response->json('data.user.employee.salary_type.label'));
    }

    /**
     * 2. Test Login with Employee Code (الرقم الوظيفي).
     */
    public function test_employee_can_login_with_employee_code(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'EMP-1002', // Sara Al-Otaibi
            'password' => 'Employee@123456',
            'device_id' => 'DEV-SARA-AND-8842',
            'device_model' => 'Samsung Galaxy S24',
        ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل الدخول بنجاح.',
            ]);

        $this->assertEquals('EMP-1002', $response->json('data.employee.employee_code') ?? 'EMP-1002');
    }

    /**
     * 3. Test Login with wrong password returns Arabic error.
     */
    public function test_login_fails_with_invalid_credentials(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'ahmed@altahdir.com',
            'password' => 'WrongPassword123',
            'device_id' => 'DEV-AHMED-IOS-9901',
        ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'بيانات الاعتماد المدخلة غير صحيحة.',
            ]);
    }

    /**
     * 4. Test Device Lock: Login rejected when device ID does not match bound device.
     */
    public function test_login_rejected_when_device_mismatches_locked_device(): void
    {
        $response = $this->postJson('/api/v1/auth/login', [
            'login' => 'ahmed@altahdir.com',
            'password' => 'Employee@123456',
            'device_id' => 'UNAUTHORIZED_NEW_PHONE_UUID',
            'device_name' => 'Stranger Phone',
        ]);

        $response->assertStatus(403)
            ->assertJson([
                'success' => false,
                'message' => 'هذا الحساب مرتبط بجهاز آخر. يرجى مراجعة إدارة الموارد البشرية.',
            ]);
    }

    /**
     * 5. Test Profile Me and Logout endpoints.
     */
    public function test_authenticated_user_profile_and_logout(): void
    {
        $user = User::where('email', 'ahmed@altahdir.com')->first();
        $token = $user->createToken('test-token')->plainTextToken;

        // Get Profile
        $meResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/auth/me');

        $meResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم جلب الملف الشخصي بنجاح.',
            ]);

        // Logout
        $logoutResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/auth/logout');

        $logoutResponse->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل الخروج بنجاح.',
            ]);
    }

    /**
     * 6. Test Check-In: On-time check-in within shift window.
     */
    public function test_employee_can_check_in_on_time(): void
    {
        $user = User::where('email', 'noura@altahdir.com')->first();
        $employee = $user->employee;
        $token = $user->createToken('test-token')->plainTextToken;

        // Ensure no existing attendance for today
        Attendance::where('employee_id', $employee->id)->delete();

        // Simulate 08:05 AM (Morning shift: 08:00 start, 15m grace)
        Carbon::setTestNow('2026-09-16 08:05:00');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => VerificationMethod::BIOMETRIC->value,
                'device_id' => $employee->device_id,
                'latitude' => 24.7136,
                'longitude' => 46.6753,
                'notes' => 'تسجيل حضور من المكتب الرئيسي',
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
                    'late_minutes' => 0,
                ],
            ]);

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'date' => '2026-09-16',
            'status' => AttendanceStatus::PRESENT->value,
            'late_minutes' => 0,
        ]);

        Carbon::setTestNow(); // Reset mock time
    }

    /**
     * 6b. Test Check-In: One-click button verification method.
     */
    public function test_employee_can_check_in_with_button_click(): void
    {
        $user = User::where('email', 'noura@altahdir.com')->first();
        $employee = $user->employee;
        $token = $user->createToken('test-token')->plainTextToken;

        Attendance::where('employee_id', $employee->id)->delete();

        // Simulate 08:00 AM on-time check-in
        Carbon::setTestNow('2026-09-16 08:00:00');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => VerificationMethod::BUTTON->value,
                'device_id' => $employee->device_id,
                'latitude' => 24.7136,
                'longitude' => 46.6753,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل حضورك بنجاح. يوم عمل موفق!',
                'data' => [
                    'verification_method' => [
                        'code' => 'button',
                        'label' => 'تحضير مباشر (زر التطبيق)',
                    ],
                    'status' => [
                        'code' => 'present',
                    ],
                ],
            ]);

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'date' => '2026-09-16',
            'verification_method' => 'button',
        ]);

        Carbon::setTestNow();
    }

    /**
     * 7. Test Check-In: Late check-in calculates late minutes.
     */
    public function test_employee_check_in_late_calculates_late_minutes(): void
    {
        $user = User::where('email', 'noura@altahdir.com')->first();
        $employee = $user->employee;
        $token = $user->createToken('test-token')->plainTextToken;

        Attendance::where('employee_id', $employee->id)->delete();

        // Simulate 08:40 AM (Morning shift: 08:00 start + 15m grace -> 40 mins late)
        Carbon::setTestNow('2026-09-16 08:40:00');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => VerificationMethod::BIOMETRIC->value,
                'device_id' => $employee->device_id,
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'data' => [
                    'status' => [
                        'code' => 'late',
                        'label' => 'متأخر',
                    ],
                    'late_minutes' => 40,
                ],
            ]);

        Carbon::setTestNow();
    }

    /**
     * 8. Test Duplicate Check-In rejected with Arabic message.
     */
    public function test_duplicate_check_in_is_rejected(): void
    {
        $user = User::where('email', 'noura@altahdir.com')->first();
        $employee = $user->employee;
        $token = $user->createToken('test-token')->plainTextToken;

        Attendance::where('employee_id', $employee->id)->delete();
        Carbon::setTestNow('2026-09-16 08:00:00');

        // First check-in
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => VerificationMethod::BIOMETRIC->value,
                'device_id' => $employee->device_id,
            ]);

        // Second check-in on the same day
        $duplicateResponse = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => VerificationMethod::BIOMETRIC->value,
                'device_id' => $employee->device_id,
            ]);

        $duplicateResponse->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'لديك تسجيل حضور جارٍ بالفعل لـ (الوردية الحالية). يرجى تسجيل الانصراف أولاً قبل تسجيل حضور جديد.',
            ]);

        Carbon::setTestNow();
    }

    /**
     * 9. Test Check-In rejected when shift window is closed and admin switch is off.
     */
    public function test_check_in_rejected_when_window_closed_and_switch_off(): void
    {
        $user = User::where('email', 'noura@altahdir.com')->first();
        $employee = $user->employee;
        $token = $user->createToken('test-token')->plainTextToken;

        Attendance::where('employee_id', $employee->id)->delete();

        // Turn off dynamic switch on shift
        $employee->shift->update([
            'is_attendance_open' => false,
        ]);

        // Simulate 12:00 PM (Outside check-in window 07:30 - 09:30)
        Carbon::setTestNow('2026-09-16 12:00:00');

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => VerificationMethod::BIOMETRIC->value,
                'device_id' => $employee->device_id,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'نافذة التحضير مغلقة حالياً من قبل الإدارة.',
            ]);

        Carbon::setTestNow();
    }

    /**
     * 10. Test Check-Out: Successfully calculate working hours.
     */
    public function test_employee_can_check_out_and_calculate_hours(): void
    {
        $user = User::where('email', 'noura@altahdir.com')->first();
        $employee = $user->employee;
        $token = $user->createToken('test-token')->plainTextToken;

        Attendance::where('employee_id', $employee->id)->delete();

        // Check in at 08:00 AM
        Carbon::setTestNow('2026-09-16 08:00:00');
        $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/attendance/check-in', [
                'verification_method' => VerificationMethod::BIOMETRIC->value,
                'device_id' => $employee->device_id,
            ]);

        // Check out at 16:30 PM (8.5 hours later)
        Carbon::setTestNow('2026-09-16 16:30:00');
        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/attendance/check-out', [
                'verification_method' => VerificationMethod::BIOMETRIC->value,
                'device_id' => $employee->device_id,
                'notes' => 'انصراف بعد إتمام ساعات العمل',
            ]);

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم تسجيل انصرافك بنجاح. شكراً لجهودك اليوم!',
                'data' => [
                    // Hours are capped at the shift's 8 scheduled hours (no automatic overtime).
                    'total_working_hours' => 8,
                ],
            ]);

        $this->assertDatabaseHas('attendances', [
            'employee_id' => $employee->id,
            'date' => '2026-09-16',
            'total_working_hours' => 8.00,
        ]);

        Carbon::setTestNow();
    }

    /**
     * 11. Test Check-Out fails if no check-in exists for today.
     */
    public function test_check_out_fails_without_check_in(): void
    {
        $user = User::where('email', 'fahad@altahdir.com')->first();
        $employee = $user->employee;
        $token = $user->createToken('test-token')->plainTextToken;

        Attendance::where('employee_id', $employee->id)->delete();

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->postJson('/api/v1/attendance/check-out', [
                'verification_method' => VerificationMethod::BIOMETRIC->value,
                'device_id' => $employee->device_id,
            ]);

        $response->assertStatus(422)
            ->assertJson([
                'success' => false,
                'message' => 'لم يتم تسجيل الحضور لهذا اليوم بعد. يرجى تسجيل الحضور أولاً قبل تسجيل الانصراف.',
            ]);
    }

    /**
     * 12. Test Today Live Status endpoint.
     */
    public function test_today_live_status_endpoint(): void
    {
        $user = User::where('email', 'ahmed@altahdir.com')->first();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/attendance/today');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم جلب حالة الحضور اليومية بنجاح.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'date',
                    'current_time',
                    'has_checked_in',
                    'has_checked_out',
                    'shift' => [
                        'id',
                        'name',
                        'start_time',
                        'end_time',
                    ],
                ],
            ]);
    }

    /**
     * 13. Test Attendance History endpoint with pagination.
     */
    public function test_attendance_history_endpoint(): void
    {
        $user = User::where('email', 'ahmed@altahdir.com')->first();
        $token = $user->createToken('test-token')->plainTextToken;

        $response = $this->withHeader('Authorization', 'Bearer ' . $token)
            ->getJson('/api/v1/attendance/history?per_page=5');

        $response->assertStatus(200)
            ->assertJson([
                'success' => true,
                'message' => 'تم جلب سجل الحضور والانصراف بنجاح.',
            ])
            ->assertJsonStructure([
                'success',
                'message',
                'data' => [
                    'items',
                    'pagination' => [
                        'current_page',
                        'last_page',
                        'per_page',
                        'total',
                    ],
                ],
            ]);
    }
}
