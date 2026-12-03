<?php

namespace App\Services;

use App\Enums\AttendanceStatus;
use App\Enums\VerificationMethod;
use App\Exceptions\AttendanceException;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\ShiftPeriod;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Hash;

class AttendanceService
{
    /**
     * Process employee Check-in for single or multi-period schedules.
     *
     * @throws AttendanceException
     */
    public function checkIn(Employee $employee, array $data, ?CarbonInterface $currentTime = null): Attendance
    {
        $now = $currentTime ? Carbon::parse($currentTime) : Carbon::now();
        $today = $now->toDateString();

        // 0. Check for Friday Holiday
        if ($now->isFriday()) {
            throw new AttendanceException('اليوم الجمعة إجازة رسمية أسبوعية، ولا يمكن تسجيل الحضور أو الانصراف.', 422);
        }

        // 1. Resolve Work Schedule & Periods
        $schedule = $employee->workSchedule;
        $legacyShift = $employee->shift;

        if (! $schedule && ! $legacyShift) {
            throw new AttendanceException('لم يتم تعيين جدول دوام أو وردية عمل نشطة لهذا الموظف. يرجى مراجعة إدارة الموارد البشرية.', 422);
        }

        if ($schedule && ! $schedule->is_active) {
            throw new AttendanceException('جدول الدوام المعين للموظف غير مفعّل حالياً.', 422);
        }

        // 2. Determine target Shift Period
        $targetPeriod = null;
        $periods = $schedule ? $schedule->activePeriods : collect();

        // Get existing attendances for today
        $todayAttendances = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->get();

        // Check if there is already an open check-in without check-out
        $activeCheckIn = $todayAttendances->whereNull('check_out_at')->first();
        if ($activeCheckIn) {
            $periodName = $activeCheckIn->shiftPeriod?->name ?? 'الوردية الحالية';
            throw new AttendanceException("لديك تسجيل حضور جارٍ بالفعل لـ ({$periodName}). يرجى تسجيل الانصراف أولاً قبل تسجيل حضور جديد.", 422);
        }

        if ($periods->isNotEmpty()) {
            // Find periods not yet attended today
            $attendedPeriodIds = $todayAttendances->pluck('shift_period_id')->filter()->all();
            $availablePeriods = $periods->reject(fn ($p) => in_array($p->id, $attendedPeriodIds));

            if ($availablePeriods->isEmpty()) {
                throw new AttendanceException('تم تسجيل الحضور والانصراف لكافة فترات دوام اليوم مسبقاً بنجاح.', 422);
            }

            // Find period currently in check-in window
            foreach ($availablePeriods as $p) {
                if ($p->isCheckInWindowOpen($now)) {
                    $targetPeriod = $p;
                    break;
                }
            }

            // If none directly in window, check first available period
            if (! $targetPeriod) {
                $nextPeriod = $availablePeriods->first();
                if (! $nextPeriod->is_attendance_open) {
                    throw new AttendanceException("نافذة الحضور لـ ({$nextPeriod->name}) مغلقة يدوياً من الإدارة.", 422);
                }

                $message = "نافذة تسجيل الحضور لـ ({$nextPeriod->name}) غير متاحة حالياً. تبدأ من الساعة " . substr($nextPeriod->check_in_start_time, 0, 5) . ' حتى ' . substr($nextPeriod->check_in_end_time, 0, 5);
                throw new AttendanceException($message, 422);
            }
        } elseif ($legacyShift) {
            if ($todayAttendances->isNotEmpty()) {
                $lastAtt = $todayAttendances->last();
                if ($lastAtt && $lastAtt->check_out_at) {
                    throw new AttendanceException('تم تسجيل الحضور والانصراف لهذه الوردية مسبقاً لهذا اليوم.', 422);
                }
                throw new AttendanceException(__('messages.attendance.already_checked_in'), 422);
            }
            if (! $legacyShift->is_attendance_open) {
                throw new AttendanceException(__('messages.attendance.manual_closed_by_admin'), 422);
            }
            if (! $legacyShift->isCheckInWindowOpen($now)) {
                $message = __('messages.attendance.window_closed', [
                    'start' => substr($legacyShift->check_in_start_time, 0, 5),
                    'end' => substr($legacyShift->check_in_end_time, 0, 5),
                ]);
                throw new AttendanceException($message, 422);
            }
        }

        // 3. Verify Device Binding
        $deviceId = $data['device_id'] ?? null;
        if (! $employee->matchesDevice($deviceId)) {
            throw new AttendanceException(__('messages.attendance.device_mismatch'), 403);
        }

        // 4. Verify PIN code if verification method is PIN
        $verificationMethod = $data['verification_method'] instanceof VerificationMethod
            ? $data['verification_method']
            : VerificationMethod::tryFrom($data['verification_method'] ?? '');

        if ($verificationMethod === VerificationMethod::PIN) {
            $inputPin = (string) ($data['pin_code'] ?? '');
            if (empty($employee->pin_code) || ! Hash::check($inputPin, $employee->pin_code)) {
                throw new AttendanceException(__('messages.attendance.invalid_pin'), 422);
            }
        }

        // 5. Evaluate Punctuality & Late Minutes
        $lateMinutes = 0;
        if ($targetPeriod) {
            $lateMinutes = $targetPeriod->calculateLateMinutes($now);
        } elseif ($legacyShift) {
            $lateMinutes = $legacyShift->calculateLateMinutes($now);
        }
        $status = $lateMinutes > 0 ? AttendanceStatus::LATE : AttendanceStatus::PRESENT;

        // 6. Extract Location metadata
        $location = null;
        if (isset($data['latitude']) && isset($data['longitude'])) {
            $location = [
                'latitude' => (float) $data['latitude'],
                'longitude' => (float) $data['longitude'],
            ];
        }

        // 7. Create Attendance Record
        return Attendance::create([
            'employee_id' => $employee->id,
            'work_schedule_id' => $schedule?->id,
            'shift_period_id' => $targetPeriod?->id,
            'shift_id' => $legacyShift?->id,
            'date' => $today,
            'check_in_at' => $now,
            'check_out_at' => null,
            'status' => $status,
            'verification_method' => $verificationMethod,
            'check_in_device_id' => $deviceId,
            'check_in_ip' => request()->ip(),
            'check_in_location' => $location,
            'late_minutes' => $lateMinutes,
            'early_leave_minutes' => 0,
            'total_working_hours' => 0.00,
            'notes' => $data['notes'] ?? null,
            'admin_override' => false,
        ]);
    }

    /**
     * Process employee Check-out for the current open period.
     *
     * @throws AttendanceException
     */
    public function checkOut(Employee $employee, array $data, ?CarbonInterface $currentTime = null): Attendance
    {
        $now = $currentTime ? Carbon::parse($currentTime) : Carbon::now();
        $today = $now->toDateString();

        // 0. Check for Friday Holiday
        if ($now->isFriday()) {
            throw new AttendanceException('اليوم الجمعة إجازة رسمية أسبوعية، ولا يمكن تسجيل الحضور أو الانصراف.', 422);
        }

        // 1. Locate today's open check-in record
        $attendance = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->whereNull('check_out_at')
            ->latest('check_in_at')
            ->first();

        if (! $attendance) {
            // Check if there was any completed attendance today
            $hasCompleted = Attendance::where('employee_id', $employee->id)
                ->whereDate('date', $today)
                ->whereNotNull('check_out_at')
                ->exists();

            if ($hasCompleted) {
                throw new AttendanceException('تم تسجيل الانصراف مسبقاً لهذه الوردية.', 422);
            }

            throw new AttendanceException('لم يتم تسجيل الحضور لهذا اليوم بعد. يرجى تسجيل الحضور أولاً قبل تسجيل الانصراف.', 422);
        }

        // Cooldown safety: prevent accidental tap check-out within 60 seconds of check-in
        $checkInAt = Carbon::parse($attendance->check_in_at);
        $secondsSinceCheckIn = $checkInAt->diffInSeconds($now);
        if ($secondsSinceCheckIn < 60) {
            throw new AttendanceException('تم تسجيل حضورك قبل قليل. يرجى الانتظار دقيقة واحدة على الأقل قبل تسجيل الانصراف.', 422);
        }

        // 2. Verify Device Binding
        $deviceId = $data['device_id'] ?? null;
        if (! $employee->matchesDevice($deviceId)) {
            throw new AttendanceException(__('messages.attendance.device_mismatch'), 403);
        }

        // 3. Calculate Total Working Hours Clamped to Shift Boundaries
        $period = $attendance->shiftPeriod;
        $shift = $attendance->shift ?: $employee->shift;
        $shiftOrPeriod = $period ?: $shift;

        $totalWorkingHours = 0.00;
        $earlyLeaveMinutes = 0;

        if ($shiftOrPeriod) {
            $scheduledStart = Carbon::parse($today . ' ' . $shiftOrPeriod->start_time);
            $scheduledEnd = Carbon::parse($today . ' ' . $shiftOrPeriod->end_time);

            if ($scheduledEnd->lessThan($scheduledStart)) {
                $scheduledEnd->addDay();
            }

            // Effective Check-in clamped to shift start (early arrival not counted as regular hours)
            $effectiveCheckIn = $checkInAt->greaterThan($scheduledStart) ? $checkInAt : $scheduledStart;
            // Effective Check-out clamped to shift end (late stay not counted as regular hours)
            $effectiveCheckOut = $now->lessThan($scheduledEnd) ? $now : $scheduledEnd;

            if ($effectiveCheckOut->greaterThan($effectiveCheckIn)) {
                $regularMinutes = $effectiveCheckIn->diffInMinutes($effectiveCheckOut);
                $maxHours = (float) $shiftOrPeriod->working_hours;
                $calculatedHours = round($regularMinutes / 60, 2);
                $totalWorkingHours = $maxHours > 0 ? min($maxHours, $calculatedHours) : $calculatedHours;
            }

            if ($now->lessThan($scheduledEnd)) {
                $earlyLeaveMinutes = $now->diffInMinutes($scheduledEnd);
            }
        } else {
            $totalMinutes = $checkInAt->diffInMinutes($now);
            $totalWorkingHours = round($totalMinutes / 60, 2);
        }

        // 4. Extract Location metadata
        $location = null;
        if (isset($data['latitude']) && isset($data['longitude'])) {
            $location = [
                'latitude' => (float) $data['latitude'],
                'longitude' => (float) $data['longitude'],
            ];
        }

        // 5. Update Attendance Record
        $attendance->update([
            'check_out_at' => $now,
            'check_out_device_id' => $deviceId,
            'check_out_ip' => request()->ip(),
            'check_out_location' => $location,
            'total_working_hours' => $totalWorkingHours,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'notes' => isset($data['notes']) ? ($attendance->notes ? $attendance->notes . ' | ' . $data['notes'] : $data['notes']) : $attendance->notes,
        ]);

        return $attendance->fresh();
    }

    /**
     * Retrieve today's live attendance status for single or multi-period schedules.
     */
    public function getTodayStatus(Employee $employee, ?CarbonInterface $currentTime = null): array
    {
        $now = $currentTime ? Carbon::parse($currentTime) : Carbon::now();
        $today = $now->toDateString();

        $schedule = $employee->workSchedule;
        $legacyShift = $employee->shift;

        $todayAttendances = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', $today)
            ->with(['shiftPeriod', 'shift'])
            ->get();

        $periodsList = [];
        $totalHoursToday = 0.0;
        $activeAttendance = $todayAttendances->whereNull('check_out_at')->first();
        $latestAttendance = $todayAttendances->sortByDesc('check_in_at')->first();

        $currentActivePeriod = null;

        if ($schedule && $schedule->periods->isNotEmpty()) {
            foreach ($schedule->periods as $p) {
                $att = $todayAttendances->firstWhere('shift_period_id', $p->id);
                $isCheckInOpen = $p->isCheckInWindowOpen($now);
                $isCheckOutOpen = $p->isCheckOutWindowOpen($now);

                $periodStatus = 'upcoming';
                $isCheckedIn = false;
                $isCheckedOut = false;

                if ($att && $att->check_out_at) {
                    $periodStatus = 'completed';
                    $isCheckedIn = true;
                    $isCheckedOut = true;
                    $totalHoursToday += (float) $att->total_working_hours;
                } elseif ($att && ! $att->check_out_at) {
                    $periodStatus = 'in_progress';
                    $isCheckedIn = true;
                    $isCheckedOut = false;

                    $schedStart = Carbon::parse($today . ' ' . $p->start_time);
                    $schedEnd = Carbon::parse($today . ' ' . $p->end_time);
                    $effIn = Carbon::parse($att->check_in_at)->greaterThan($schedStart) ? Carbon::parse($att->check_in_at) : $schedStart;
                    $effOut = $now->lessThan($schedEnd) ? $now : $schedEnd;
                    $inMins = $effOut->greaterThan($effIn) ? $effIn->diffInMinutes($effOut) : 0;
                    $totalHoursToday += min((float) $p->working_hours, round($inMins / 60, 2));
                } elseif ($isCheckInOpen) {
                    $periodStatus = 'open_for_check_in';
                }

                $periodArray = [
                    'id' => $p->id,
                    'name' => $p->name,
                    'period_order' => $p->period_order,
                    'start_time' => substr($p->start_time, 0, 5),
                    'end_time' => substr($p->end_time, 0, 5),
                    'check_in_start_time' => substr($p->check_in_start_time, 0, 5),
                    'check_in_end_time' => substr($p->check_in_end_time, 0, 5),
                    'check_out_start_time' => substr($p->check_out_start_time, 0, 5),
                    'check_out_end_time' => substr($p->check_out_end_time, 0, 5),
                    'grace_period_minutes' => $p->grace_period_minutes,
                    'working_hours' => (float) $p->working_hours,
                    'is_attendance_open' => (bool) $p->is_attendance_open,
                    'is_check_in_open' => $isCheckInOpen,
                    'is_check_out_open' => $isCheckOutOpen,
                    'status' => $periodStatus,
                    'is_checked_in' => $isCheckedIn,
                    'is_checked_out' => $isCheckedOut,
                    'check_in_at' => $att?->check_in_at ? Carbon::parse($att->check_in_at)->format('Y-m-d H:i:s') : null,
                    'check_out_at' => $att?->check_out_at ? Carbon::parse($att->check_out_at)->format('Y-m-d H:i:s') : null,
                    'check_in_time' => $att?->check_in_at ? Carbon::parse($att->check_in_at)->format('H:i:s') : null,
                    'check_out_time' => $att?->check_out_at ? Carbon::parse($att->check_out_at)->format('H:i:s') : null,
                    'late_minutes' => (int) ($att?->late_minutes ?? 0),
                    'status_code' => $att?->status?->value,
                    'status_label' => $att?->status?->label(),
                    'attendance' => $att,
                ];

                $periodsList[] = $periodArray;

                if ($periodStatus === 'in_progress' || ($currentActivePeriod === null && $periodStatus === 'open_for_check_in')) {
                    $currentActivePeriod = $periodArray;
                }
            }

            if (! $currentActivePeriod && ! empty($periodsList)) {
                $currentActivePeriod = $periodsList[0];
            }
        } elseif ($legacyShift) {
            $att = $todayAttendances->first();
            $isCheckInOpen = $legacyShift->isCheckInWindowOpen($now);
            $isCheckOutOpen = $legacyShift->isCheckOutWindowOpen($now);

            $periodStatus = 'upcoming';
            $isCheckedIn = false;
            $isCheckedOut = false;

            if ($att && $att->check_out_at) {
                $periodStatus = 'completed';
                $isCheckedIn = true;
                $isCheckedOut = true;
                $totalHoursToday += (float) $att->total_working_hours;
            } elseif ($att && ! $att->check_out_at) {
                $periodStatus = 'in_progress';
                $isCheckedIn = true;
                $isCheckedOut = false;

                $schedStart = Carbon::parse($today . ' ' . $legacyShift->start_time);
                $schedEnd = Carbon::parse($today . ' ' . $legacyShift->end_time);
                $effIn = Carbon::parse($att->check_in_at)->greaterThan($schedStart) ? Carbon::parse($att->check_in_at) : $schedStart;
                $effOut = $now->lessThan($schedEnd) ? $now : $schedEnd;
                $inMins = $effOut->greaterThan($effIn) ? $effIn->diffInMinutes($effOut) : 0;
                $totalHoursToday += min((float) $legacyShift->working_hours, round($inMins / 60, 2));
            } elseif ($isCheckInOpen) {
                $periodStatus = 'open_for_check_in';
            }

            $currentActivePeriod = [
                'id' => $legacyShift->id,
                'name' => $legacyShift->name,
                'period_order' => 1,
                'start_time' => substr($legacyShift->start_time, 0, 5),
                'end_time' => substr($legacyShift->end_time, 0, 5),
                'check_in_start_time' => substr($legacyShift->check_in_start_time, 0, 5),
                'check_in_end_time' => substr($legacyShift->check_in_end_time, 0, 5),
                'check_out_start_time' => substr($legacyShift->check_out_start_time, 0, 5),
                'check_out_end_time' => substr($legacyShift->check_out_end_time, 0, 5),
                'grace_period_minutes' => $legacyShift->grace_period_minutes,
                'working_hours' => (float) $legacyShift->working_hours,
                'is_attendance_open' => (bool) $legacyShift->is_attendance_open,
                'is_check_in_open' => $isCheckInOpen,
                'is_check_out_open' => $isCheckOutOpen,
                'status' => $periodStatus,
                'is_checked_in' => $isCheckedIn,
                'is_checked_out' => $isCheckedOut,
                'check_in_at' => $att?->check_in_at ? Carbon::parse($att->check_in_at)->format('Y-m-d H:i:s') : null,
                'check_out_at' => $att?->check_out_at ? Carbon::parse($att->check_out_at)->format('Y-m-d H:i:s') : null,
                'check_in_time' => $att?->check_in_at ? Carbon::parse($att->check_in_at)->format('H:i:s') : null,
                'check_out_time' => $att?->check_out_at ? Carbon::parse($att->check_out_at)->format('H:i:s') : null,
                'late_minutes' => (int) ($att?->late_minutes ?? 0),
                'status_code' => $att?->status?->value,
                'status_label' => $att?->status?->label(),
                'attendance' => $att,
            ];

            $periodsList[] = $currentActivePeriod;
        }

        // Overall status flags
        $hasCheckedInAny = $todayAttendances->isNotEmpty();
        $isCurrentlyWorking = $activeAttendance !== null;
        $isAllCompleted = ! empty($periodsList) && collect($periodsList)->every(fn ($p) => $p['is_checked_out']);

        // Current target attendance record to display on summary
        $primaryAtt = $activeAttendance ?: $latestAttendance;

        $unifiedShift = null;
        if ($currentActivePeriod) {
            $unifiedShift = [
                'id' => $currentActivePeriod['id'],
                'name' => $currentActivePeriod['name'],
                'start_time' => $currentActivePeriod['start_time'],
                'end_time' => $currentActivePeriod['end_time'],
                'check_in_start_time' => $currentActivePeriod['check_in_start_time'],
                'check_in_end_time' => $currentActivePeriod['check_in_end_time'],
                'check_out_start_time' => $currentActivePeriod['check_out_start_time'],
                'check_out_end_time' => $currentActivePeriod['check_out_end_time'],
                'grace_period_minutes' => $currentActivePeriod['grace_period_minutes'],
                'working_hours' => $currentActivePeriod['working_hours'],
                'is_attendance_open' => $currentActivePeriod['is_attendance_open'],
                'is_check_in_window_open' => $currentActivePeriod['is_check_in_open'],
                'is_check_out_window_open' => $currentActivePeriod['is_check_out_open'],
            ];
        } elseif ($legacyShift) {
            $unifiedShift = [
                'id' => $legacyShift->id,
                'name' => $legacyShift->name,
                'start_time' => substr($legacyShift->start_time, 0, 5),
                'end_time' => substr($legacyShift->end_time, 0, 5),
                'check_in_start_time' => substr($legacyShift->check_in_start_time, 0, 5),
                'check_in_end_time' => substr($legacyShift->check_in_end_time, 0, 5),
                'check_out_start_time' => substr($legacyShift->check_out_start_time, 0, 5),
                'check_out_end_time' => substr($legacyShift->check_out_end_time, 0, 5),
                'grace_period_minutes' => $legacyShift->grace_period_minutes,
                'working_hours' => (float) $legacyShift->working_hours,
                'is_attendance_open' => (bool) $legacyShift->is_attendance_open,
                'is_check_in_window_open' => $legacyShift->isCheckInWindowOpen($now),
                'is_check_out_window_open' => $legacyShift->isCheckOutWindowOpen($now),
            ];
        }

        return [
            'date' => $today,
            'current_time' => $now->format('H:i:s'),
            'is_friday' => $now->isFriday(),
            'is_weekend' => $now->isFriday(),
            'schedule' => $schedule ? [
                'id' => $schedule->id,
                'name' => $schedule->name,
                'type' => $schedule->type,
                'total_working_hours' => (float) $schedule->total_working_hours,
                'periods_count' => count($periodsList),
            ] : null,
            'shift' => $unifiedShift,
            'periods' => $periodsList,
            'active_period' => $currentActivePeriod,
            'is_currently_working' => $isCurrentlyWorking,
            'active_attendance' => $activeAttendance,
            'latest_attendance' => $latestAttendance,
            'attendance' => $primaryAtt,
            'has_checked_in' => $isCurrentlyWorking || ($latestAttendance !== null),
            'has_checked_out' => $isAllCompleted || ($latestAttendance?->check_out_at !== null && ! $isCurrentlyWorking),
            'is_completed' => $isAllCompleted,
            'check_in_time' => $primaryAtt?->check_in_at ? Carbon::parse($primaryAtt->check_in_at)->format('H:i:s') : null,
            'check_out_time' => $primaryAtt?->check_out_at ? Carbon::parse($primaryAtt->check_out_at)->format('H:i:s') : null,
            'status' => $primaryAtt ? [
                'code' => $primaryAtt->status?->value,
                'label' => $primaryAtt->status?->label(),
            ] : null,
            'late_minutes' => (int) ($primaryAtt?->late_minutes ?? 0),
            'current_working_hours' => $totalHoursToday,
            'total_working_hours_today' => $totalHoursToday,
            'attendances_today' => $todayAttendances,
            'can_check_in' => ! $isCurrentlyWorking && ! $isAllCompleted && ($currentActivePeriod ? $currentActivePeriod['is_check_in_open'] : false),
            'can_check_out' => $isCurrentlyWorking,
        ];
    }

    /**
     * Retrieve paginated attendance history with optional filters.
     */
    public function getHistory(Employee $employee, array $filters = [], int $perPage = 15): LengthAwarePaginator
    {
        $query = Attendance::where('employee_id', $employee->id)->with(['workSchedule', 'shiftPeriod', 'shift']);

        if (! empty($filters['month'])) {
            $query->whereMonth('date', (int) $filters['month']);
        }

        if (! empty($filters['year'])) {
            $query->whereYear('date', (int) $filters['year']);
        }

        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query->orderBy('date', 'desc')->orderBy('check_in_at', 'desc')->paginate($perPage);
    }
}
