<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\EmployeeStatus;
use App\Enums\SalaryType;
use App\Models\Attendance;
use App\Models\Deduction;
use App\Models\Employee;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Support\Collection;

class TimesheetCalculationService
{
    /**
     * Generate complete day-by-day detailed audit and financial breakdown for a specific employee.
     *
     * @param Employee $employee
     * @param Carbon|string $startDate
     * @param Carbon|string $endDate
     * @return array{
     *     employee: Employee,
     *     period_start: string,
     *     period_end: string,
     *     daily_records: Collection,
     *     metrics: array,
     *     financials: array
     * }
     */
    public function getEmployeeMonthlyTimesheet(
        Employee $employee,
        Carbon|string $startDate,
        Carbon|string $endDate
    ): array {
        $start = Carbon::parse($startDate)->startOfDay();
        $end = Carbon::parse($endDate)->endOfDay();
        $today = Carbon::today();

        // Load relationships if not loaded
        $employee->loadMissing(['user', 'workSchedule.activePeriods', 'shift']);

        // Fetch all attendance logs for this employee in the given range
        $attendances = Attendance::with(['shiftPeriod', 'deductions'])
            ->where('employee_id', $employee->id)
            ->withinPeriod($start->toDateString(), $end->toDateString())
            ->get()
            ->groupBy(fn ($att) => Carbon::parse($att->date)->toDateString());

        // Fetch all approved deductions for this employee in this range
        $periodDeductions = Deduction::where('employee_id', $employee->id)
            ->whereBetween('deduction_date', [$start->toDateString(), $end->toDateString()])
            ->get()
            ->groupBy(fn ($d) => Carbon::parse($d->deduction_date)->toDateString());

        $dailyRecords = collect();

        // Initialize counters
        $totalScheduledHours = 0.00;
        $totalWorkedHours = 0.00;
        $totalShortageHours = 0.00;
        $totalOvertimeHours = 0.00;

        $scheduledWorkDays = 0;
        $attendedDays = 0;
        $absentDays = 0;
        $lateDays = 0;
        $earlyLeaveDays = 0;
        $totalLateMinutes = 0;
        $totalEarlyLeaveMinutes = 0;
        $totalDeductionsAmount = 0.00;

        // Determine standard daily working hours from schedule or employee setting
        $schedule = $employee->workSchedule;
        $legacyShift = $employee->shift;
        $standardDailyHours = 8.00;

        if ($schedule && $schedule->total_working_hours > 0) {
            $standardDailyHours = (float) $schedule->total_working_hours;
        } elseif ($legacyShift && $legacyShift->working_hours > 0) {
            $standardDailyHours = (float) $legacyShift->working_hours;
        } elseif ($employee->work_hours_per_day > 0) {
            $standardDailyHours = (float) $employee->work_hours_per_day;
        }

        // Iterate through each calendar day in the period
        $period = CarbonPeriod::create($start, $end);

        foreach ($period as $date) {
            $dateString = $date->toDateString();
            $dayName = $date->translatedFormat('l'); // Arabic day name e.g. السبت
            $isFriday = $date->isFriday(); // Standard weekend in KSA
            $isPastOrToday = $date->lte($today);
            $isToday = $date->isToday();

            // Daily attendances on this date
            $dayAttendances = $attendances->get($dateString, collect());
            $dayDeductions = $periodDeductions->get($dateString, collect());
            $dayDeductionsSum = (float) $dayDeductions->sum('amount');

            // Also check deductions tied directly to attendances
            foreach ($dayAttendances as $att) {
                $attDeductions = (float) $att->deductions->sum('amount');
                if ($attDeductions > 0 && ! $dayDeductions->contains('attendance_id', $att->id)) {
                    $dayDeductionsSum += $attDeductions;
                }
            }

            $totalDeductionsAmount += $dayDeductionsSum;

            // Initialize daily item
            $dailyItem = [
                'date' => $dateString,
                'day_name' => $dayName,
                'is_weekend' => $isFriday,
                'is_today' => $isToday,
                'is_future' => $date->gt($today),
                'scheduled_hours' => 0.00,
                'actual_worked_hours' => 0.00,
                'shortage_hours' => 0.00,
                'overtime_hours' => 0.00,
                'check_in' => null,
                'check_out' => null,
                'status_key' => 'weekend',
                'status_label' => 'عطلة أسبوعية',
                'status_badge' => 'slate',
                'late_minutes' => 0,
                'early_leave_minutes' => 0,
                'deductions_amount' => $dayDeductionsSum,
                'events' => [],
                'reasons' => [],
                'attendances_detail' => [],
            ];

            if ($isFriday) {
                // Weekend
                $dailyItem['status_key'] = 'weekend';
                $dailyItem['status_label'] = 'عطلة أسبوعية';
                $dailyItem['status_badge'] = 'slate';

                // If they actually worked on weekend (Overtime)
                if ($dayAttendances->isNotEmpty()) {
                    $worked = (float) $dayAttendances->sum('total_working_hours');
                    $dailyItem['actual_worked_hours'] = $worked;
                    $dailyItem['overtime_hours'] = $worked;
                    $dailyItem['status_key'] = 'overtime_weekend';
                    $dailyItem['status_label'] = 'عمل في عطلة أسبوعية (إضافي)';
                    $dailyItem['status_badge'] = 'emerald';
                    $totalWorkedHours += $worked;
                    $totalOvertimeHours += $worked;
                }
            } else {
                // Scheduled Work Day
                $dailyItem['scheduled_hours'] = $standardDailyHours;
                $totalScheduledHours += $standardDailyHours;
                $scheduledWorkDays++;

                if ($dayAttendances->isNotEmpty()) {
                    // Employee Attended
                    $attendedDays++;
                    $dayWorkedHours = (float) $dayAttendances->sum('total_working_hours');
                    $dayLateMinutes = (int) $dayAttendances->sum('late_minutes');
                    $dayEarlyLeaveMinutes = (int) $dayAttendances->sum('early_leave_minutes');

                    // Check-in and check-out formatted
                    $firstCheckIn = $dayAttendances->sortBy('check_in_at')->first()?->check_in_at;
                    $lastCheckOut = $dayAttendances->sortByDesc('check_out_at')->first()?->check_out_at;

                    $dailyItem['check_in'] = $firstCheckIn ? Carbon::parse($firstCheckIn)->format('H:i:s') : null;
                    $dailyItem['check_out'] = $lastCheckOut ? Carbon::parse($lastCheckOut)->format('H:i:s') : null;
                    $dailyItem['actual_worked_hours'] = $dayWorkedHours;
                    $dailyItem['late_minutes'] = $dayLateMinutes;
                    $dailyItem['early_leave_minutes'] = $dayEarlyLeaveMinutes;

                    $totalWorkedHours += $dayWorkedHours;

                    if ($dayLateMinutes > 0) {
                        $lateDays++;
                        $totalLateMinutes += $dayLateMinutes;
                        $dailyItem['reasons'][] = "تأخير عن الدوام {$dayLateMinutes} دقيقة";
                    }

                    if ($dayEarlyLeaveMinutes > 0) {
                        $earlyLeaveDays++;
                        $totalEarlyLeaveMinutes += $dayEarlyLeaveMinutes;
                        $dailyItem['reasons'][] = "خروج مبكر بمقدار {$dayEarlyLeaveMinutes} دقيقة";
                    }

                    // Calculate Shortage vs Overtime
                    if ($dayWorkedHours < $standardDailyHours) {
                        $shortage = round($standardDailyHours - $dayWorkedHours, 2);
                        $dailyItem['shortage_hours'] = $shortage;
                        $totalShortageHours += $shortage;
                        $dailyItem['reasons'][] = "عجز بالساعات (-{$shortage} س)";
                        $dailyItem['status_key'] = 'shortage';
                        $dailyItem['status_label'] = 'حضور ناقص الساعات';
                        $dailyItem['status_badge'] = 'amber';
                    } elseif ($dayWorkedHours > $standardDailyHours) {
                        $overtime = round($dayWorkedHours - $standardDailyHours, 2);
                        $dailyItem['overtime_hours'] = $overtime;
                        $totalOvertimeHours += $overtime;
                        $dailyItem['status_key'] = 'overtime';
                        $dailyItem['status_label'] = 'مكتمل + إضافي (+'.$overtime.' س)';
                        $dailyItem['status_badge'] = 'emerald';
                    } else {
                        $dailyItem['status_key'] = 'present';
                        $dailyItem['status_label'] = 'حاضر ومكتمل (8 س)';
                        $dailyItem['status_badge'] = 'emerald';
                    }

                    // Multi-periods breakdown
                    foreach ($dayAttendances as $att) {
                        $dailyItem['attendances_detail'][] = [
                            'id' => $att->id,
                            'period_name' => $att->shiftPeriod?->name ?? ($att->shift?->name ?? 'فترة أساسية'),
                            'check_in' => $att->check_in_at ? Carbon::parse($att->check_in_at)->format('H:i') : '-',
                            'check_out' => $att->check_out_at ? Carbon::parse($att->check_out_at)->format('H:i') : 'مفتوح (لم يسجل)',
                            'working_hours' => (float) $att->total_working_hours,
                            'status' => $att->status?->label() ?? $att->status?->value,
                            'late_minutes' => $att->late_minutes,
                            'early_leave_minutes' => $att->early_leave_minutes,
                            'admin_override' => (bool) $att->admin_override,
                            'admin_notes' => $att->admin_notes,
                        ];

                        if ($att->admin_override) {
                            $dailyItem['events'][] = 'تم التعديل بواسطة المشرف: ' . ($att->admin_notes ?: 'تعديل يدوي');
                        }
                    }
                } else {
                    // Employee did not attend
                    if ($isPastOrToday) {
                        // Absent
                        $absentDays++;
                        $shortage = $standardDailyHours;
                        $dailyItem['shortage_hours'] = $shortage;
                        $totalShortageHours += $shortage;
                        $dailyItem['status_key'] = 'absent';
                        $dailyItem['status_label'] = 'غياب كامل غير مبرر';
                        $dailyItem['status_badge'] = 'rose';
                        $dailyItem['reasons'][] = "غياب يوم عمل كامل (-{$standardDailyHours} س)";
                    } else {
                        // Future Day
                        $dailyItem['status_key'] = 'upcoming';
                        $dailyItem['status_label'] = 'يوم قادم';
                        $dailyItem['status_badge'] = 'slate';
                    }
                }
            }

            $dailyRecords->push($dailyItem);
        }

        // Financial & Salary Computations
        $baseSalary = (float) $employee->base_salary;
        $salaryType = $employee->salary_type ?? SalaryType::MONTHLY;
        $hourlyRate = (float) ($employee->hourly_rate ?: ($totalScheduledHours > 0 ? round($baseSalary / $totalScheduledHours, 2) : 0));

        if ($salaryType === SalaryType::HOURLY) {
            $earnedSalary = round($totalWorkedHours * $hourlyRate, 2);
            $grossSalary = $earnedSalary;
        } else {
            $grossSalary = $baseSalary;
        }

        $totalBonusesAmount = 0.00;
        $netSalary = max(0.00, round($grossSalary - $totalDeductionsAmount + $totalBonusesAmount, 2));

        $compliancePercentage = $totalScheduledHours > 0
            ? min(100.0, round(($totalWorkedHours / $totalScheduledHours) * 100, 1))
            : 100.0;

        $metrics = [
            'total_calendar_days' => $period->count(),
            'scheduled_work_days' => $scheduledWorkDays,
            'attended_days' => $attendedDays,
            'absent_days' => $absentDays,
            'late_days' => $lateDays,
            'early_leave_days' => $earlyLeaveDays,
            'total_late_minutes' => $totalLateMinutes,
            'total_early_leave_minutes' => $totalEarlyLeaveMinutes,
            'total_scheduled_hours' => round($totalScheduledHours, 2),
            'total_worked_hours' => round($totalWorkedHours, 2),
            'total_shortage_hours' => round($totalShortageHours, 2),
            'total_overtime_hours' => round($totalOvertimeHours, 2),
            'compliance_percentage' => $compliancePercentage,
        ];

        $financials = [
            'salary_type' => $salaryType instanceof SalaryType ? $salaryType->label() : ($salaryType === 'hourly' ? 'بالساعة' : 'شهري ثابت'),
            'salary_type_raw' => $salaryType instanceof SalaryType ? $salaryType->value : $salaryType,
            'base_salary' => $baseSalary,
            'hourly_rate' => $hourlyRate,
            'gross_salary' => $grossSalary,
            'total_deductions' => $totalDeductionsAmount,
            'total_bonuses' => $totalBonusesAmount,
            'net_salary' => $netSalary,
        ];

        return [
            'employee' => $employee,
            'period_start' => $start->toDateString(),
            'period_end' => $end->toDateString(),
            'daily_records' => $dailyRecords,
            'metrics' => $metrics,
            'financials' => $financials,
        ];
    }

    /**
     * Generate Company-Wide Monthly Final Summary for all employees or filtered criteria.
     *
     * @param array $filters
     * @return array{
     *     period_start: string,
     *     period_end: string,
     *     employees_summary: Collection,
     *     company_totals: array
     * }
     */
    public function getCompanyMonthlySummary(array $filters = []): array
    {
        $now = Carbon::now();
        $dateFrom = $filters['date_from'] ?? $now->copy()->startOfMonth()->toDateString();
        $dateTo = $filters['date_to'] ?? $now->copy()->endOfMonth()->toDateString();

        $query = Employee::with(['user', 'workSchedule', 'shift'])
            ->where('status', EmployeeStatus::ACTIVE);

        if (! empty($filters['department'])) {
            $query->where('department', $filters['department']);
        }

        if (! empty($filters['work_schedule_id'])) {
            $query->where('work_schedule_id', $filters['work_schedule_id']);
        }

        if (! empty($filters['search'])) {
            $search = $filters['search'];
            $query->where(function ($q) use ($search) {
                $q->where('employee_code', 'like', "%{$search}%")
                  ->orWhere('job_title', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%");
                  });
            });
        }

        $employees = $query->get()->sortBy('user.name');
        $summaryList = collect();

        $companyTotals = [
            'total_employees' => $employees->count(),
            'total_scheduled_hours' => 0.00,
            'total_worked_hours' => 0.00,
            'total_shortage_hours' => 0.00,
            'total_overtime_hours' => 0.00,
            'total_absent_days' => 0,
            'total_late_minutes' => 0,
            'total_base_salaries' => 0.00,
            'total_deductions' => 0.00,
            'total_net_salaries' => 0.00,
        ];

        foreach ($employees as $employee) {
            $timesheet = $this->getEmployeeMonthlyTimesheet($employee, $dateFrom, $dateTo);
            $metrics = $timesheet['metrics'];
            $financials = $timesheet['financials'];

            $summaryList->push([
                'employee' => $employee,
                'metrics' => $metrics,
                'financials' => $financials,
            ]);

            $companyTotals['total_scheduled_hours'] += $metrics['total_scheduled_hours'];
            $companyTotals['total_worked_hours'] += $metrics['total_worked_hours'];
            $companyTotals['total_shortage_hours'] += $metrics['total_shortage_hours'];
            $companyTotals['total_overtime_hours'] += $metrics['total_overtime_hours'];
            $companyTotals['total_absent_days'] += $metrics['absent_days'];
            $companyTotals['total_late_minutes'] += $metrics['total_late_minutes'];
            $companyTotals['total_base_salaries'] += $financials['base_salary'];
            $companyTotals['total_deductions'] += $financials['total_deductions'];
            $companyTotals['total_net_salaries'] += $financials['net_salary'];
        }

        $companyTotals['overall_compliance'] = $companyTotals['total_scheduled_hours'] > 0
            ? min(100.0, round(($companyTotals['total_worked_hours'] / $companyTotals['total_scheduled_hours']) * 100, 1))
            : 100.0;

        return [
            'period_start' => $dateFrom,
            'period_end' => $dateTo,
            'employees_summary' => $summaryList,
            'company_totals' => $companyTotals,
        ];
    }
}
