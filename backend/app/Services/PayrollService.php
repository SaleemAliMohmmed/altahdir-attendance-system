<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\EmployeeStatus;
use App\Enums\PayrollStatus;
use App\Enums\SalaryType;
use App\Models\Attendance;
use App\Models\Deduction;
use App\Models\Employee;
use App\Models\Payroll;
use Carbon\Carbon;
use Carbon\CarbonPeriod;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class PayrollService
{
    /**
     * Generate or recalculate payrolls for all active employees for a given period.
     *
     * @param string $periodStart Y-m-d
     * @param string $periodEnd Y-m-d
     * @param int|null $approvedBy
     * @return Collection<int, Payroll>
     */
    public function generateMonthlyPayroll(string $periodStart, string $periodEnd, ?int $approvedBy = null): Collection
    {
        $employees = Employee::where('status', EmployeeStatus::ACTIVE)
            ->with(['user', 'shift'])
            ->get();

        $payrolls = new Collection();

        DB::transaction(function () use ($employees, $periodStart, $periodEnd, $approvedBy, &$payrolls) {
            foreach ($employees as $employee) {
                $payroll = $this->calculateEmployeePayroll($employee, $periodStart, $periodEnd, $approvedBy);
                $payrolls->push($payroll);
            }
        });

        return $payrolls;
    }

    /**
     * Calculate and persist a single employee's payroll for a given period.
     */
    public function calculateEmployeePayroll(
        Employee $employee,
        string $periodStart,
        string $periodEnd,
        ?int $approvedBy = null
    ): Payroll {
        // Fetch attendances in period
        $attendances = Attendance::where('employee_id', $employee->id)
            ->withinPeriod($periodStart, $periodEnd)
            ->get();

        $actualAttendedDays = $attendances->whereIn('status', [
            AttendanceStatus::PRESENT,
            AttendanceStatus::LATE,
            AttendanceStatus::HALF_DAY,
        ])->count();

        $absentDays = $attendances->where('status', AttendanceStatus::ABSENT)->count();
        $lateDays = $attendances->where('status', AttendanceStatus::LATE)->count();
        $totalLateMinutes = (int) $attendances->sum('late_minutes');
        $totalWorkingHours = (float) $attendances->sum('total_working_hours');

        // Estimate standard business days in the period (excluding Fridays and Saturdays)
        $start = Carbon::parse($periodStart);
        $end = Carbon::parse($periodEnd);
        $totalWorkingDays = 0;
        foreach (CarbonPeriod::create($start, $end) as $date) {
            if (! $date->isFriday() && ! $date->isSaturday()) {
                $totalWorkingDays++;
            }
        }
        if ($totalWorkingDays === 0) {
            $totalWorkingDays = $start->daysInMonth;
        }

        // Fetch approved deductions within period
        $deductions = Deduction::where('employee_id', $employee->id)
            ->whereBetween('deduction_date', [$periodStart, $periodEnd])
            ->where('is_approved', true)
            ->get();

        $totalDeductions = (float) $deductions->sum('amount');
        $totalBonuses = 0.00;

        // Base salary depending on salary type
        if ($employee->salary_type === SalaryType::HOURLY) {
            $hourlyRate = (float) ($employee->hourly_rate ?: $employee->base_salary);
            $baseSalary = round($totalWorkingHours * $hourlyRate, 2);
        } else {
            $baseSalary = (float) $employee->base_salary;
        }

        $netSalary = max(0.00, round($baseSalary - $totalDeductions + $totalBonuses, 2));

        $payroll = Payroll::updateOrCreate(
            [
                'employee_id' => $employee->id,
                'payroll_period_start' => $periodStart,
                'payroll_period_end' => $periodEnd,
            ],
            [
                'base_salary' => $baseSalary,
                'total_working_days' => $totalWorkingDays,
                'actual_attended_days' => $actualAttendedDays,
                'absent_days' => $absentDays,
                'late_days' => $lateDays,
                'total_late_minutes' => $totalLateMinutes,
                'total_working_hours' => $totalWorkingHours,
                'total_deductions' => $totalDeductions,
                'total_bonuses' => $totalBonuses,
                'net_salary' => $netSalary,
                'status' => $approvedBy ? PayrollStatus::APPROVED : PayrollStatus::DRAFT,
                'approved_by' => $approvedBy,
            ]
        );

        // Link approved deductions to this payroll
        Deduction::where('employee_id', $employee->id)
            ->whereBetween('deduction_date', [$periodStart, $periodEnd])
            ->where('is_approved', true)
            ->update(['payroll_id' => $payroll->id]);

        return $payroll;
    }

    /**
     * Approve a draft payroll record.
     */
    public function approvePayroll(Payroll $payroll, int $adminId): Payroll
    {
        $payroll->update([
            'status' => PayrollStatus::APPROVED,
            'approved_by' => $adminId,
        ]);

        return $payroll;
    }

    /**
     * Mark an approved payroll as paid.
     */
    public function markAsPaid(Payroll $payroll, string $paymentMethod = 'bank_transfer', ?string $notes = null): Payroll
    {
        $payroll->update([
            'status' => PayrollStatus::PAID,
            'payment_method' => $paymentMethod,
            'paid_at' => Carbon::now(),
            'notes' => $notes ?? $payroll->notes,
        ]);

        return $payroll;
    }
}
