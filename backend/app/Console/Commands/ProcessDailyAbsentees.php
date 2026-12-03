<?php

namespace App\Console\Commands;

use App\Enums\AttendanceStatus;
use App\Enums\DeductionType;
use App\Models\Attendance;
use App\Models\Deduction;
use App\Models\DeductionRule;
use App\Models\Employee;
use Carbon\Carbon;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class ProcessDailyAbsentees extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'attendance:process-absentees {--date= : التاريخ المستهدف لمعالجة الغياب (صيغة YYYY-MM-DD)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'معالجة الغياب الآلي للموظفين الذين لم يسجلوا حضوراً اليوم وتوليد قيود الخصم المرتبطة';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $targetDate = $this->option('date') ?: Carbon::today()->toDateString();
        $this->info("بدء معالجة الغياب الآلي لتاريخ: {$targetDate}...");

        // 1. Find active absence deduction rule
        $absenceRule = DeductionRule::active()
            ->where('code', 'RULE_ABSENCE_HOURLY')
            ->first() ?? DeductionRule::active()
            ->byType(DeductionType::HOURLY_ABSENCE)
            ->first();

        // 2. Fetch all active employees with their shifts
        $activeEmployees = Employee::active()->with('shift')->get();
        $absentCount = 0;

        DB::transaction(function () use ($activeEmployees, $targetDate, $absenceRule, &$absentCount) {
            foreach ($activeEmployees as $employee) {
                // Check if an attendance record already exists for target date
                $hasRecord = Attendance::where('employee_id', $employee->id)
                    ->whereDate('date', $targetDate)
                    ->exists();

                if ($hasRecord) {
                    continue;
                }

                // If no record exists, create ABSENT attendance record
                $attendance = Attendance::create([
                    'employee_id' => $employee->id,
                    'work_schedule_id' => $employee->work_schedule_id,
                    'shift_id' => $employee->shift_id,
                    'date' => $targetDate,
                    'check_in_at' => null,
                    'check_out_at' => null,
                    'status' => AttendanceStatus::ABSENT,
                    'verification_method' => null,
                    'late_minutes' => 0,
                    'early_leave_minutes' => 0,
                    'total_working_hours' => 0.00,
                    'notes' => 'غياب آلي مسجل عبر النظام المجدول',
                    'admin_override' => false,
                ]);

                // Calculate absence deduction amount based on daily working hours
                $dailyHours = (float) ($employee->work_hours_per_day ?: 8.0);
                $deductionAmount = $absenceRule
                    ? $absenceRule->calculateAmount($employee, $dailyHours)
                    : round($employee->effective_hourly_rate * $dailyHours, 2);

                // Create automated deduction record linked to this absence
                Deduction::create([
                    'employee_id' => $employee->id,
                    'attendance_id' => $attendance->id,
                    'rule_id' => $absenceRule?->id,
                    'type' => DeductionType::HOURLY_ABSENCE,
                    'amount' => $deductionAmount,
                    'reason' => "خصم غياب يوم كامل غير مبرر بتاريخ {$targetDate}",
                    'deduction_date' => $targetDate,
                    'is_approved' => true,
                    'approved_by' => null, // Generated automatically by system cron
                ]);

                $absentCount++;
            }
        });

        $message = "تم ترصيد الغياب الآلي لعدد {$absentCount} موظفاً بنجاح بتاريخ {$targetDate}.";
        $this->info($message);
        Log::info($message);

        return Command::SUCCESS;
    }
}
