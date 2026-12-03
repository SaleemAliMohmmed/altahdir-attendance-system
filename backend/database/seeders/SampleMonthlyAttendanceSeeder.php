<?php

namespace Database\Seeders;

use App\Enums\AttendanceStatus;
use App\Enums\DeductionType;
use App\Enums\EmployeeStatus;
use App\Enums\SalaryType;
use App\Enums\UserRole;
use App\Enums\VerificationMethod;
use App\Models\Attendance;
use App\Models\Deduction;
use App\Models\Employee;
use App\Models\ShiftPeriod;
use App\Models\User;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class SampleMonthlyAttendanceSeeder extends Seeder
{
    /**
     * Seed 1 Work Schedule, 1 Employee, and 1 full month (September 2026) of realistic attendance logs.
     */
    public function run(): void
    {
        DB::transaction(function () {
            // 1. Create or Update Work Schedule (الوردية الصباحية المعتمدة)
            $schedule = WorkSchedule::firstOrCreate(
                ['code' => 'WS-MORNING-8H'],
                [
                    'name' => 'الوردية الصباحية المعتمدة (8 ساعات)',
                    'type' => 'single',
                    'total_working_hours' => 8.00,
                    'is_active' => true,
                ]
            );

            // 2. Create or Update Shift Period for this Schedule (08:00 to 16:00)
            $period = ShiftPeriod::firstOrCreate(
                [
                    'work_schedule_id' => $schedule->id,
                    'name' => 'فترة الدوام الصباحي',
                ],
                [
                    'period_order' => 1,
                    'start_time' => '08:00:00',
                    'end_time' => '16:00:00',
                    'check_in_start_time' => '07:30:00',
                    'check_in_end_time' => '09:30:00',
                    'check_out_start_time' => '15:30:00',
                    'check_out_end_time' => '17:00:00',
                    'grace_period_minutes' => 15,
                    'working_hours' => 8.00,
                    'is_attendance_open' => true,
                    'is_active' => true,
                ]
            );

            // 3. Create or Update Employee User Account
            $user = User::firstOrCreate(
                ['email' => 'demo.employee@example.com'],
                [
                    'name' => 'خالد عبدالله العمري',
                    'password' => Hash::make('password123'),
                    'role' => UserRole::EMPLOYEE,
                    'is_active' => true,
                ]
            );

            // 4. Create or Update Employee Profile
            $employee = Employee::firstOrCreate(
                ['user_id' => $user->id],
                [
                    'work_schedule_id' => $schedule->id,
                    'shift_id' => null,
                    'employee_code' => 'EMP-1001',
                    'national_id' => '1000000001',
                    'nationality' => 'سعودي',
                    'phone' => '0500000001',
                    'job_title' => 'مهندس برمجيات ونظم',
                    'department' => 'تقنية المعلومات',
                    'salary_type' => SalaryType::MONTHLY,
                    'base_salary' => 6000.00,
                    'hourly_rate' => 37.50,
                    'work_hours_per_day' => 8.00,
                    'date_of_joining' => '2026-09-01',
                    'status' => EmployeeStatus::ACTIVE,
                    'device_id' => null,
                    'is_device_locked' => false,
                ]
            );

            // Clean previous attendance & deduction logs for this employee in Sep 2026 to allow clean re-runs
            Attendance::where('employee_id', $employee->id)
                ->whereBetween('date', ['2026-09-01', '2026-09-30'])
                ->delete();

            Deduction::where('employee_id', $employee->id)
                ->whereBetween('deduction_date', ['2026-09-01', '2026-09-30'])
                ->delete();

            // 5. Day-by-Day Scenario for September 2026 (1 to 25 Sept 2026)
            $monthlyEvents = [
                // Day 1 (Tuesday) - Regular On-time
                '2026-09-01' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور منتظم في الموعد المحدد',
                ],
                // Day 2 (Wednesday) - Regular On-time early arrival
                '2026-09-02' => [
                    'type' => 'present',
                    'in' => '07:55:00',
                    'out' => '16:05:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'التزام كامل بمواعيد العمل',
                ],
                // Day 3 (Thursday) - Morning Late (35 mins)
                '2026-09-03' => [
                    'type' => 'late',
                    'in' => '08:35:00',
                    'out' => '16:00:00',
                    'hours' => 7.42,
                    'late' => 35,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'تأخير صباحي بسبب ازدحام السير',
                    'deduction' => [
                        'type' => DeductionType::LATE_PENALTY,
                        'amount' => 21.88, // 35 min penalty
                        'reason' => 'خصم تأخير صباحي (35 دقيقة)',
                    ],
                ],
                // Day 4 (Friday) - Weekend
                '2026-09-04' => ['type' => 'weekend'],

                // Day 5 (Saturday) - Regular On-time
                '2026-09-05' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور في الموعد',
                ],
                // Day 6 (Sunday) - Within 15 min grace period (08:10)
                '2026-09-06' => [
                    'type' => 'present',
                    'in' => '08:10:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور ضمن فترة السماح القانونية',
                ],
                // Day 7 (Monday) - Early Leave (Left at 14:00 - 2 hours shortage)
                '2026-09-07' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '14:00:00',
                    'hours' => 6.00,
                    'late' => 0,
                    'early_leave' => 120,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'انصراف مبكر بإذن إداري لمراجعة دائرة حكومية',
                ],
                // Day 8 (Tuesday) - Unexcused Absence
                '2026-09-08' => [
                    'type' => 'absent',
                    'in' => null,
                    'out' => null,
                    'hours' => 0.00,
                    'late' => 0,
                    'method' => null,
                    'notes' => 'غياب آلي مسجل عبر النظام',
                    'deduction' => [
                        'type' => DeductionType::HOURLY_ABSENCE,
                        'amount' => 300.00, // 8 hours * 37.5 SAR
                        'reason' => 'خصم غياب يوم كامل غير مبرر (8 ساعات)',
                    ],
                ],
                // Day 9 (Wednesday) - Regular On-time
                '2026-09-09' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور في الموعد',
                ],
                // Day 10 (Thursday) - Admin Manual Attendance (External field mission)
                '2026-09-10' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::MANUAL,
                    'admin_override' => true,
                    'admin_notes' => '[تحضير يدوي بواسطة: الإدارة العامة] - السبب: مهمة عمل وتكليف ميداني خارجي',
                    'notes' => 'مهمة عمل ميدانية',
                ],
                // Day 11 (Friday) - Weekend
                '2026-09-11' => ['type' => 'weekend'],

                // Day 12 (Saturday) - Regular On-time
                '2026-09-12' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور في الموعد',
                ],
                // Day 13 (Sunday) - Morning Late (45 mins)
                '2026-09-13' => [
                    'type' => 'late',
                    'in' => '08:45:00',
                    'out' => '16:00:00',
                    'hours' => 7.25,
                    'late' => 45,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'تأخير صباحي 45 دقيقة',
                    'deduction' => [
                        'type' => DeductionType::LATE_PENALTY,
                        'amount' => 28.13, // 45 mins * 37.5 SAR/hr
                        'reason' => 'خصم تأخير صباحي (45 دقيقة)',
                    ],
                ],
                // Day 14 (Monday) - Regular On-time
                '2026-09-14' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور في الموعد',
                ],
                // Day 15 (Tuesday) - Regular On-time
                '2026-09-15' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور في الموعد',
                ],
                // Day 16 (Wednesday) - Half Day (4 hours)
                '2026-09-16' => [
                    'type' => 'half_day',
                    'in' => '08:00:00',
                    'out' => '12:00:00',
                    'hours' => 4.00,
                    'late' => 0,
                    'early_leave' => 240,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'نصف يوم عمل معتمد لظرف طارئ',
                ],
                // Day 17 (Thursday) - Regular On-time
                '2026-09-17' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور في الموعد',
                ],
                // Day 18 (Friday) - Weekend
                '2026-09-18' => ['type' => 'weekend'],

                // Day 19 (Saturday) - Regular On-time
                '2026-09-19' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور في الموعد',
                ],
                // Day 20 (Sunday) - Regular On-time
                '2026-09-20' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور في الموعد',
                ],
                // Day 21 (Monday) - Regular On-time
                '2026-09-21' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور في الموعد',
                ],
                // Day 22 (Tuesday) - Approved Leave
                '2026-09-22' => [
                    'type' => 'on_leave',
                    'in' => null,
                    'out' => null,
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::MANUAL,
                    'admin_override' => true,
                    'admin_notes' => '[إجازة رسمية معتمدة] - إجازة اعتيادية مسجلة ومعتمدة من الإدارة',
                    'notes' => 'إجازة اعتيادية معتمدة',
                ],
                // Day 23 (Wednesday) - Regular On-time
                '2026-09-23' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور في الموعد',
                ],
                // Day 24 (Thursday) - Regular On-time
                '2026-09-24' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => '16:00:00',
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور في الموعد',
                ],
                // Day 25 (Friday / Today) - Real-time Check-in
                '2026-09-25' => [
                    'type' => 'present',
                    'in' => '08:00:00',
                    'out' => null, // In progress
                    'hours' => 8.00,
                    'late' => 0,
                    'method' => VerificationMethod::BIOMETRIC,
                    'notes' => 'حضور اليوم - جارٍ العمل',
                ],
            ];

            foreach ($monthlyEvents as $dateStr => $event) {
                if ($event['type'] === 'weekend') {
                    continue; // No attendance record on weekend
                }

                $statusEnum = match ($event['type']) {
                    'present' => AttendanceStatus::PRESENT,
                    'late' => AttendanceStatus::LATE,
                    'absent' => AttendanceStatus::ABSENT,
                    'half_day' => AttendanceStatus::HALF_DAY,
                    'on_leave' => AttendanceStatus::ON_LEAVE,
                    default => AttendanceStatus::PRESENT,
                };

                $checkInAt = ! empty($event['in']) ? Carbon::parse("{$dateStr} {$event['in']}") : null;
                $checkOutAt = ! empty($event['out']) ? Carbon::parse("{$dateStr} {$event['out']}") : null;

                $attendance = Attendance::create([
                    'employee_id' => $employee->id,
                    'work_schedule_id' => $schedule->id,
                    'shift_period_id' => $period->id,
                    'shift_id' => null,
                    'date' => $dateStr,
                    'check_in_at' => $checkInAt,
                    'check_out_at' => $checkOutAt,
                    'status' => $statusEnum,
                    'verification_method' => $event['method'] ?? VerificationMethod::BIOMETRIC,
                    'late_minutes' => $event['late'] ?? 0,
                    'early_leave_minutes' => $event['early_leave'] ?? 0,
                    'total_working_hours' => $event['hours'] ?? 0.00,
                    'notes' => $event['notes'] ?? null,
                    'admin_override' => $event['admin_override'] ?? false,
                    'admin_notes' => $event['admin_notes'] ?? null,
                ]);

                // Create linked deduction if specified
                if (! empty($event['deduction'])) {
                    Deduction::create([
                        'employee_id' => $employee->id,
                        'payroll_id' => null,
                        'attendance_id' => $attendance->id,
                        'rule_id' => null,
                        'type' => $event['deduction']['type'],
                        'amount' => $event['deduction']['amount'],
                        'reason' => $event['deduction']['reason'],
                        'deduction_date' => $dateStr,
                        'is_approved' => true,
                        'approved_by' => User::where('role', UserRole::ADMIN)->value('id') ?? 1,
                    ]);
                }
            }
        });
    }
}
