<?php

namespace Tests\Feature;

use App\Enums\AttendanceStatus;
use App\Enums\UserRole;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminReportsAndChartsTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        $this->admin = User::firstOrCreate(
            ['email' => 'admin@altahdir.com'],
            [
                'name' => 'Admin Test',
                'password' => bcrypt('Admin@123456'),
                'role' => UserRole::ADMIN,
                'is_active' => true,
            ]
        );
    }

    public function test_dashboard_displays_charts_and_stats(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('منحنى الحضور والانضباط');
        $response->assertSee('توزيع الحضور اليومي');
        $response->assertSee('weeklyTrendChart');
        $response->assertSee('todayDonutChart');
    }

    public function test_admin_can_view_reports_page(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.reports.index'));

        $response->assertStatus(200);
        $response->assertSee('منظومة التقارير وسجلات الحضور');
        $response->assertSee('تحميل Excel (CSV)');
        $response->assertSee('نسبة الالتزام');
    }

    public function test_admin_can_filter_reports_by_employee(): void
    {
        $employee = Employee::first();

        $response = $this->actingAs($this->admin)->get(route('admin.reports.index', [
            'employee_id' => $employee->id,
            'preset' => 'this_month',
        ]));

        $response->assertStatus(200);
        $response->assertSee($employee->employee_code);
    }

    public function test_admin_can_filter_reports_by_department(): void
    {
        $employee = Employee::first();

        $response = $this->actingAs($this->admin)->get(route('admin.reports.index', [
            'department' => $employee->department,
        ]));

        $response->assertStatus(200);
        $response->assertSee($employee->department);
    }

    public function test_admin_can_export_report_to_excel_csv(): void
    {
        $response = $this->actingAs($this->admin)->get(route('admin.reports.export', [
            'preset' => 'this_month',
        ]));

        $response->assertStatus(200);
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('Attendance_Report_', $response->headers->get('Content-Disposition'));
    }

    public function test_employee_code_is_auto_generated_sequentially(): void
    {
        $code = Employee::generateNextCode();
        $this->assertMatchesRegularExpression('/^EMP-\d{4,}$/', $code);

        // Test create employee without passing code -> auto generates
        $schedule = \App\Models\WorkSchedule::create(['name' => 'جدول اختبار', 'code' => 'SCHED_T', 'type' => 'single', 'total_working_hours' => 8, 'is_active' => true]);
        \App\Models\ShiftPeriod::create([
            'work_schedule_id' => $schedule->id, 'name' => 'الفترة الصباحية', 'period_order' => 1,
            'start_time' => '08:00', 'end_time' => '16:00', 'check_in_start_time' => '07:30', 'check_in_end_time' => '09:00',
            'check_out_start_time' => '15:45', 'check_out_end_time' => '17:00', 'grace_period_minutes' => 15,
            'working_hours' => 8, 'is_attendance_open' => true, 'is_active' => true,
        ]);
        $uniqueEmail = 'auto_emp_' . uniqid() . '@example.com';
        $uniqueNatId = '10' . rand(10000000, 99999999);

        $response = $this->actingAs($this->admin)->post(route('admin.employees.store'), [
            'name' => 'موظف تجريبي توليد آلي',
            'email' => $uniqueEmail,
            'password' => 'Employee@123456',
            'employee_code' => '', // Left blank to test auto-generation
            'national_id' => $uniqueNatId,
            'phone' => '+966500000000',
            'job_title' => 'مطور أنظمة',
            'department' => 'تقنية المعلومات',
            'work_schedule_id' => $schedule->id,
            'salary_type' => 'monthly',
            'base_salary' => 10000,
            'date_of_joining' => Carbon::today()->toDateString(),
        ]);

        $response->assertRedirect(route('admin.employees.index'));
        $this->assertDatabaseHas('employees', [
            'national_id' => $uniqueNatId,
            'employee_code' => $code,
        ]);
    }
}
