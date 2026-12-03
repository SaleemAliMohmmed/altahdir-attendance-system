<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\PayrollStatus;
use App\Enums\SalaryType;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Deduction;
use App\Models\Employee;
use App\Models\Payroll;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminWebInterfaceTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;
    protected Shift $shift;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::where('email', 'admin@altahdir.com')->first();
        $this->shift = Shift::where('code', 'SHIFT_MORNING')->first();
    }

    /**
     * Test admin login page renders successfully.
     */
    public function test_admin_login_page_renders_successfully(): void
    {
        $response = $this->get(route('admin.login'));

        $response->assertStatus(200)
            ->assertSee('تسجيل الدخول')
            ->assertSee('دخول لوحة التحكم');
    }

    /**
     * Test admin can login with valid credentials and redirect to dashboard.
     */
    public function test_admin_can_login_with_valid_credentials(): void
    {
        $response = $this->post(route('admin.login.submit'), [
            'email' => 'admin@altahdir.com',
            'password' => 'Admin@123456',
        ]);

        $response->assertRedirect(route('admin.dashboard'));
        $this->assertAuthenticatedAs($this->admin);
    }

    /**
     * Test employee user cannot access admin portal.
     */
    public function test_employee_cannot_login_to_admin_portal(): void
    {
        $employeeUser = User::where('email', 'ahmed@altahdir.com')->first();

        $response = $this->post(route('admin.login.submit'), [
            'email' => 'ahmed@altahdir.com',
            'password' => 'Employee@123456',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    /**
     * Test admin can view dashboard with KPIs and live shifts.
     */
    public function test_admin_can_view_dashboard_with_kpis(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertStatus(200)
            ->assertSee('لوحة التحكم')
            ->assertSee('إجمالي الموظفين')
            ->assertSee('الحاضرون اليوم')
            ->assertSee('حالات التأخير اليوم')
            ->assertSee('التحكم الفوري في استقبال تحضير الورديات');
    }

    /**
     * Minimal single-period work schedule for employee registration.
     */
    private function schedule(): \App\Models\WorkSchedule
    {
        $schedule = \App\Models\WorkSchedule::create([
            'name' => 'الدوام الإداري', 'code' => 'SCHED_ADMIN', 'type' => 'single',
            'total_working_hours' => 8, 'is_active' => true,
        ]);
        \App\Models\ShiftPeriod::create([
            'work_schedule_id' => $schedule->id, 'name' => 'الفترة الصباحية', 'period_order' => 1,
            'start_time' => '08:00', 'end_time' => '16:00',
            'check_in_start_time' => '07:30', 'check_in_end_time' => '09:00',
            'check_out_start_time' => '15:45', 'check_out_end_time' => '17:00',
            'grace_period_minutes' => 15, 'working_hours' => 8,
            'is_attendance_open' => true, 'is_active' => true,
        ]);

        return $schedule;
    }

    /**
     * Test admin can view employees list and search.
     */
    public function test_admin_can_view_employees_list(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.employees.index'));

        $response->assertStatus(200)
            ->assertSee('إدارة الموظفين والربط بالأجهزة')
            ->assertSee('EMP-1001')
            ->assertSee('Ahmed Al-Mansoor');
    }

    /**
     * Test admin can register a new employee with user account.
     */
    public function test_admin_can_register_new_employee(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.employees.store'), [
            'name' => 'Khalid Al-Otaibi',
            'email' => 'khalid@altahdir.com',
            'password' => 'Secret@123',
            'employee_code' => 'EMP-7700',
            'national_id' => '1099887766',
            'phone' => '+966559988776',
            'job_title' => 'DevOps Engineer',
            'department' => 'Cloud Infrastructure',
            'work_schedule_id' => $this->schedule()->id,
            'salary_type' => SalaryType::MONTHLY->value,
            'base_salary' => 15000.00,
            'work_hours_per_day' => 8.0,
            'date_of_joining' => '2026-01-01',
        ]);

        $response->assertRedirect(route('admin.employees.index'));
        $this->assertDatabaseHas('users', [
            'email' => 'khalid@altahdir.com',
            'role' => UserRole::EMPLOYEE->value,
        ]);
        $this->assertDatabaseHas('employees', [
            'employee_code' => 'EMP-7700',
            'national_id' => '1099887766',
        ]);
    }

    /**
     * Test admin can unbind / reset an employee's mobile device.
     */
    public function test_admin_can_reset_and_unbind_employee_device(): void
    {
        $employee = Employee::where('employee_code', 'EMP-1001')->first();
        $employee->update([
            'device_id' => 'HARDWARE-DEVICE-UUID-12345',
            'device_name' => 'iPhone 15 Pro',
            'is_device_locked' => true,
        ]);

        $response = $this->actingAs($this->admin)
            ->post(route('admin.employees.reset-device', $employee));

        $response->assertRedirect();
        $employee->refresh();

        $this->assertNull($employee->device_id);
        $this->assertNull($employee->device_name);
        // The lock stays on by design: the next phone that signs in is bound automatically.
        $this->assertTrue($employee->is_device_locked);
    }

    /**
     * Test admin can view attendances logs and filters.
     */
    public function test_admin_can_view_attendance_logs_with_filters(): void
    {
        $response = $this->actingAs($this->admin)
            ->get(route('admin.attendances.index', [
                'date' => Carbon::today()->toDateString(),
            ]));

        $response->assertStatus(200)
            ->assertSee('سجلات الحضور والانصراف')
            ->assertSee('الحاضرون')
            ->assertSee('حالات التأخير')
            ->assertSee('الغائبون');
    }

    /**
     * Test admin can generate, approve, and mark payroll as paid.
     */
    public function test_admin_can_generate_and_manage_monthly_payrolls(): void
    {
        $periodStart = '2026-09-01';
        $periodEnd = '2026-09-30';

        // 1. Generate payroll for all employees
        $response = $this->actingAs($this->admin)->post(route('admin.payrolls.generate'), [
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
        ]);

        $response->assertRedirect(route('admin.payrolls.index', [
            'period_start' => $periodStart,
            'period_end' => $periodEnd,
        ]));

        $employee = Employee::where('employee_code', 'EMP-1001')->first();
        $payroll = Payroll::where('employee_id', $employee->id)
            ->where('payroll_period_start', $periodStart)
            ->first();

        $this->assertNotNull($payroll);
        $this->assertEquals(PayrollStatus::APPROVED, $payroll->status);

        // 2. Mark payroll as paid
        $payResponse = $this->actingAs($this->admin)
            ->post(route('admin.payrolls.mark-paid', $payroll), [
                'payment_method' => 'تحويل بنكي - مصرف الراجحي',
                'notes' => 'تم التحويل بموجب مسير شهر سبتمبر 2026',
            ]);

        $payResponse->assertRedirect();
        $payroll->refresh();

        $this->assertEquals(PayrollStatus::PAID, $payroll->status);
        $this->assertEquals('تحويل بنكي - مصرف الراجحي', $payroll->payment_method);
        $this->assertNotNull($payroll->paid_at);
    }

    /**
     * Test admin can logout.
     */
    public function test_admin_can_logout(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.logout'));

        $response->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }
}
