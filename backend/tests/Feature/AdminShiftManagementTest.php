<?php

namespace Tests\Feature;

use App\Enums\EmployeeStatus;
use App\Enums\SalaryType;
use App\Enums\UserRole;
use App\Models\Employee;
use App\Models\ShiftPeriod;
use App\Models\User;
use App\Models\WorkSchedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * The admin "shifts" screens manage work schedules, each made of one or more
 * shift periods (single, split or flexible schedules).
 */
class AdminShiftManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::create([
            'name' => 'Admin Test',
            'email' => 'admin-shifts@example.com',
            'password' => bcrypt('Admin@123456'),
            'role' => UserRole::ADMIN,
            'is_active' => true,
        ]);
    }

    private function period(array $overrides = []): array
    {
        return array_merge([
            'name' => 'الفترة الصباحية',
            'start_time' => '08:00',
            'end_time' => '16:00',
            'check_in_start_time' => '07:30',
            'check_in_end_time' => '09:00',
            'check_out_start_time' => '15:45',
            'check_out_end_time' => '17:00',
            'grace_period_minutes' => 15,
            'working_hours' => 8,
        ], $overrides);
    }

    private function makeSchedule(string $code = 'SCHED_TEST'): WorkSchedule
    {
        $schedule = WorkSchedule::create([
            'name' => 'جدول اختبار',
            'code' => $code,
            'type' => 'single',
            'total_working_hours' => 8,
            'is_active' => true,
        ]);

        ShiftPeriod::create(array_merge($this->period(), [
            'work_schedule_id' => $schedule->id,
            'period_order' => 1,
            'is_attendance_open' => true,
            'is_active' => true,
        ]));

        return $schedule;
    }

    public function test_admin_can_view_schedules_index(): void
    {
        $this->actingAs($this->admin)->get(route('admin.shifts.index'))
            ->assertOk()
            ->assertSee('إدارة جداول الدوام والورديات');
    }

    public function test_admin_can_view_create_schedule_page(): void
    {
        $this->actingAs($this->admin)->get(route('admin.shifts.create'))
            ->assertOk()
            ->assertSee('إنشاء جدول دوام وفترات العمل');
    }

    public function test_admin_can_create_split_schedule_with_two_periods(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.shifts.store'), [
            'name' => 'دوام مقسم',
            'code' => 'split day',
            'type' => 'split',
            'periods' => [
                $this->period(['name' => 'الفترة الأولى', 'end_time' => '12:00', 'check_out_start_time' => '11:45', 'check_out_end_time' => '12:30', 'working_hours' => 4]),
                $this->period(['name' => 'الفترة الثانية', 'start_time' => '16:00', 'end_time' => '20:00', 'check_in_start_time' => '15:30', 'check_in_end_time' => '17:00', 'check_out_start_time' => '19:45', 'check_out_end_time' => '21:00', 'working_hours' => 4]),
            ],
        ]);

        $response->assertRedirect(route('admin.shifts.index'));

        $schedule = WorkSchedule::where('code', 'SPLIT_DAY')->firstOrFail();
        $this->assertSame('split', $schedule->type);
        $this->assertSame(2, $schedule->periods()->count());
        $this->assertEquals(8.0, (float) $schedule->total_working_hours);
    }

    public function test_schedule_requires_at_least_one_period(): void
    {
        $this->actingAs($this->admin)->post(route('admin.shifts.store'), [
            'name' => 'بدون فترات',
            'type' => 'single',
            'periods' => [],
        ])->assertSessionHasErrors('periods');
    }

    public function test_admin_can_view_edit_schedule_page(): void
    {
        $schedule = $this->makeSchedule();

        $this->actingAs($this->admin)->get(route('admin.shifts.edit', $schedule))
            ->assertOk()
            ->assertSee('تعديل جدول الدوام والفترات');
    }

    public function test_admin_can_update_schedule(): void
    {
        $schedule = $this->makeSchedule();

        $this->actingAs($this->admin)->put(route('admin.shifts.update', $schedule), [
            'name' => 'جدول معدل',
            'code' => 'SCHED_TEST',
            'type' => 'single',
            'periods' => [$this->period(['id' => $schedule->periods()->first()->id, 'grace_period_minutes' => 25])],
        ])->assertRedirect();

        $this->assertSame('جدول معدل', $schedule->fresh()->name);
        $this->assertSame(25, (int) $schedule->periods()->first()->grace_period_minutes);
    }

    public function test_admin_can_toggle_attendance_window_for_all_periods(): void
    {
        $schedule = $this->makeSchedule();

        $this->actingAs($this->admin)->post(route('admin.shifts.toggle', $schedule))->assertRedirect();
        $this->assertFalse((bool) $schedule->periods()->first()->is_attendance_open);

        $this->actingAs($this->admin)->post(route('admin.shifts.toggle', $schedule))->assertRedirect();
        $this->assertTrue((bool) $schedule->periods()->first()->is_attendance_open);
    }

    public function test_cannot_delete_schedule_with_assigned_employees(): void
    {
        $schedule = $this->makeSchedule();
        $user = User::create([
            'name' => 'Employee', 'email' => 'emp-shift@example.com', 'password' => bcrypt('x'),
            'role' => UserRole::EMPLOYEE, 'is_active' => true,
        ]);
        Employee::create([
            'user_id' => $user->id, 'work_schedule_id' => $schedule->id, 'employee_code' => 'EMP-9001', 'job_title' => 'Tester', 'date_of_joining' => now()->toDateString(),
            'salary_type' => SalaryType::MONTHLY, 'base_salary' => 5000, 'work_hours_per_day' => 8,
            'status' => EmployeeStatus::ACTIVE,
        ]);

        $this->actingAs($this->admin)->delete(route('admin.shifts.destroy', $schedule))
            ->assertSessionHasErrors('shift_delete');

        $this->assertModelExists($schedule);
    }

    public function test_can_delete_unused_schedule(): void
    {
        $schedule = $this->makeSchedule();

        $this->actingAs($this->admin)->delete(route('admin.shifts.destroy', $schedule))
            ->assertRedirect(route('admin.shifts.index'));

        $this->assertModelMissing($schedule);
    }
}
