<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Enums\VerificationMethod;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\ShiftPeriod;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * Display a listing of daily attendance logs with comprehensive filters.
     */
    public function index(Request $request): View
    {
        $selectedDate = $request->input('date', Carbon::today()->toDateString());

        $query = Attendance::with(['employee.user', 'employee.workSchedule.periods', 'shiftPeriod', 'shift', 'deductions'])
            ->whereDate('date', $selectedDate)
            ->latest('check_in_at');

        // Filter by Shift / Work Schedule
        if ($shiftId = $request->input('shift_id')) {
            $query->where('shift_id', $shiftId);
        }
        if ($scheduleId = $request->input('work_schedule_id')) {
            $query->where('work_schedule_id', $scheduleId);
        }

        // Filter by Status
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        // Filter by Verification Method
        if ($method = $request->input('verification_method')) {
            $query->where('verification_method', $method);
        }

        // Filter by Employee Name or Code
        if ($search = $request->input('search')) {
            $query->whereHas('employee', function ($eq) use ($search) {
                $eq->where('employee_code', 'like', "%{$search}%")
                   ->orWhereHas('user', function ($uq) use ($search) {
                       $uq->where('name', 'like', "%{$search}%");
                   });
            });
        }

        $attendances = $query->paginate(20)->withQueryString();

        // Calculate summary for selected date
        $summary = [
            'total' => Attendance::whereDate('date', $selectedDate)->count(),
            'present' => Attendance::whereDate('date', $selectedDate)->where('status', AttendanceStatus::PRESENT)->count(),
            'late' => Attendance::whereDate('date', $selectedDate)->where('status', AttendanceStatus::LATE)->count(),
            'absent' => Attendance::whereDate('date', $selectedDate)->where('status', AttendanceStatus::ABSENT)->count(),
            'half_day' => Attendance::whereDate('date', $selectedDate)->where('status', AttendanceStatus::HALF_DAY)->count(),
            'manual' => Attendance::whereDate('date', $selectedDate)->where('verification_method', VerificationMethod::MANUAL)->count(),
        ];

        $shifts = Shift::active()->get();
        $workSchedules = WorkSchedule::with('periods')->active()->get();
        $activeEmployees = Employee::with(['user', 'workSchedule.periods'])
            ->active()
            ->get()
            ->sortBy('user.name');

        return view('admin.attendances.index', compact(
            'attendances',
            'selectedDate',
            'summary',
            'shifts',
            'workSchedules',
            'activeEmployees'
        ));
    }

    /**
     * Store a manual attendance record created by the administrator.
     */
    public function storeManual(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'employee_id' => ['required', 'exists:employees,id'],
            'date' => ['required', 'date'],
            'action_type' => ['required', 'in:check_in_only,full_day,absent,on_leave'],
            'shift_period_id' => ['nullable', 'exists:shift_periods,id'],
            'check_in_time' => ['nullable', 'required_if:action_type,check_in_only,full_day', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'required_if:action_type,full_day', 'date_format:H:i'],
            'status' => ['nullable', 'in:present,late,absent,half_day,on_leave'],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'employee_id.required' => 'يرجى اختيار الموظف المراد تحضيره.',
            'date.required' => 'يرجى تحديد تاريخ التحضير.',
            'reason.required' => 'يرجى إدخال سبب التحضير اليدوي للتوثيق.',
            'check_in_time.required_if' => 'وقت الحضور مطلوب.',
            'check_out_time.required_if' => 'وقت الانصراف مطلوب عند تسجيل يوم كامل.',
        ]);

        $employee = Employee::with('workSchedule.periods')->findOrFail($validated['employee_id']);
        $date = $validated['date'];
        $adminName = Auth::user()?->name ?? 'الإدارة';

        $targetPeriodId = $validated['shift_period_id'] ?? $employee->workSchedule?->periods->first()?->id;

        $existing = Attendance::where('employee_id', $employee->id)
            ->whereDate('date', $date)
            ->when($targetPeriodId, fn ($q) => $q->where('shift_period_id', $targetPeriodId))
            ->first();

        if ($existing && $validated['action_type'] !== 'absent' && $validated['action_type'] !== 'on_leave') {
            return back()->withErrors(['employee_id' => "يوجد سجل حضور مسجل مسبقاً للموظف ({$employee->user?->name}) في هذا التاريخ والفترة."])->withInput();
        }

        $checkInAt = null;
        $checkOutAt = null;
        $lateMinutes = 0;
        $earlyLeaveMinutes = 0;
        $workingHours = 0.0;
        $period = $targetPeriodId ? ShiftPeriod::find($targetPeriodId) : null;

        if ($validated['action_type'] === 'absent') {
            $status = AttendanceStatus::ABSENT;
        } elseif ($validated['action_type'] === 'on_leave') {
            $status = AttendanceStatus::ON_LEAVE;
        } else {
            // Parse check-in
            $checkInAt = Carbon::parse($date . ' ' . $validated['check_in_time']);

            // Calculate late minutes if period exists
            if ($period) {
                $scheduledStart = Carbon::parse($date . ' ' . $period->start_time);
                $graceDeadline = $scheduledStart->copy()->addMinutes($period->grace_period_minutes);
                if ($checkInAt->greaterThan($graceDeadline)) {
                    $lateMinutes = $scheduledStart->diffInMinutes($checkInAt);
                }
            }

            // Parse check-out if provided
            if (! empty($validated['check_out_time'])) {
                $checkOutAt = Carbon::parse($date . ' ' . $validated['check_out_time']);
                if ($checkOutAt->lessThanOrEqualTo($checkInAt)) {
                    $checkOutAt->addDay();
                }

                if ($period) {
                    $scheduledStart = Carbon::parse($date . ' ' . $period->start_time);
                    $scheduledEnd = Carbon::parse($date . ' ' . $period->end_time);
                    if ($scheduledEnd->lessThan($scheduledStart)) {
                        $scheduledEnd->addDay();
                    }

                    $effectiveIn = $checkInAt->greaterThan($scheduledStart) ? $checkInAt : $scheduledStart;
                    $effectiveOut = $checkOutAt->lessThan($scheduledEnd) ? $checkOutAt : $scheduledEnd;

                    if ($effectiveOut->greaterThan($effectiveIn)) {
                        $regularMins = $effectiveIn->diffInMinutes($effectiveOut);
                        $maxH = (float) $period->working_hours;
                        $calculatedH = round($regularMins / 60, 2);
                        $workingHours = $maxH > 0 ? min($maxH, $calculatedH) : $calculatedH;
                    }

                    if ($checkOutAt->lessThan($scheduledEnd)) {
                        $earlyLeaveMinutes = $checkOutAt->diffInMinutes($scheduledEnd);
                    }
                } else {
                    $workingHours = round($checkInAt->diffInMinutes($checkOutAt) / 60, 2);
                }
            }

            // Determine status
            if (! empty($validated['status'])) {
                $status = AttendanceStatus::from($validated['status']);
            } else {
                $status = ($lateMinutes > 0) ? AttendanceStatus::LATE : AttendanceStatus::PRESENT;
            }
        }

        $adminNotes = "[تحضير يدوي بواسطة: {$adminName}] - السبب: {$validated['reason']}"
            . (! empty($validated['notes']) ? " | ملاحظات: {$validated['notes']}" : '');

        DB::transaction(function () use (
            $employee, $date, $targetPeriodId, $checkInAt, $checkOutAt, $status,
            $lateMinutes, $earlyLeaveMinutes, $workingHours, $adminNotes, $validated
        ) {
            Attendance::create([
                'employee_id' => $employee->id,
                'work_schedule_id' => $employee->work_schedule_id,
                'shift_period_id' => $targetPeriodId,
                'shift_id' => null,
                'date' => $date,
                'check_in_at' => $checkInAt,
                'check_out_at' => $checkOutAt,
                'status' => $status,
                'verification_method' => VerificationMethod::MANUAL,
                'late_minutes' => $lateMinutes,
                'early_leave_minutes' => $earlyLeaveMinutes,
                'total_working_hours' => $workingHours,
                'notes' => $validated['notes'] ?? 'تحضير يدوي من الإدارة',
                'admin_override' => true,
                'admin_notes' => $adminNotes,
            ]);
        });

        return redirect()->route('admin.attendances.index', ['date' => $date])
            ->with('success', "تم تسجيل التحضير اليدوي للموظف ({$employee->user?->name}) بنجاح وتوثيقه باسم الإدارة.");
    }

    /**
     * Record a manual checkout for an existing open attendance.
     */
    public function manualCheckOut(Request $request, Attendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'check_out_time' => ['required', 'date_format:H:i'],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'check_out_time.required' => 'يرجى إدخال وقت الانصراف.',
            'reason.required' => 'يرجى إدخال سبب تسجيل الانصراف اليدوي.',
        ]);

        $adminName = Auth::user()?->name ?? 'الإدارة';
        $dateStr = $attendance->date instanceof Carbon ? $attendance->date->toDateString() : substr((string) $attendance->date, 0, 10);
        $checkOutAt = Carbon::parse($dateStr . ' ' . $validated['check_out_time']);

        if ($attendance->check_in_at) {
            $checkInAt = Carbon::parse($attendance->check_in_at);
            if ($checkOutAt->lessThanOrEqualTo($checkInAt)) {
                $checkOutAt->addDay();
            }

            $period = $attendance->shiftPeriod;
            if ($period) {
                $scheduledStart = Carbon::parse($dateStr . ' ' . $period->start_time);
                $scheduledEnd = Carbon::parse($dateStr . ' ' . $period->end_time);
                if ($scheduledEnd->lessThan($scheduledStart)) {
                    $scheduledEnd->addDay();
                }

                $effectiveIn = $checkInAt->greaterThan($scheduledStart) ? $checkInAt : $scheduledStart;
                $effectiveOut = $checkOutAt->lessThan($scheduledEnd) ? $checkOutAt : $scheduledEnd;

                if ($effectiveOut->greaterThan($effectiveIn)) {
                    $regularMins = $effectiveIn->diffInMinutes($effectiveOut);
                    $maxH = (float) $period->working_hours;
                    $calculatedH = round($regularMins / 60, 2);
                    $workingHours = $maxH > 0 ? min($maxH, $calculatedH) : $calculatedH;
                }

                if ($checkOutAt->lessThan($scheduledEnd)) {
                    $earlyLeaveMinutes = $checkOutAt->diffInMinutes($scheduledEnd);
                }
            } else {
                $workingHours = round($checkInAt->diffInMinutes($checkOutAt) / 60, 2);
            }
        } else {
            $workingHours = (float) ($attendance->employee?->work_hours_per_day ?? 8.0);
        }

        $newAdminNote = "\n[انصراف يدوي بواسطة: {$adminName}] - السبب: {$validated['reason']}"
            . (! empty($validated['notes']) ? " | {$validated['notes']}" : '');

        $attendance->update([
            'check_out_at' => $checkOutAt,
            'total_working_hours' => $workingHours,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'admin_override' => true,
            'admin_notes' => ($attendance->admin_notes ?? '') . $newAdminNote,
        ]);

        return redirect()->route('admin.attendances.index', ['date' => $dateStr])
            ->with('success', "تم تسجيل انصراف الموظف ({$attendance->employee?->user?->name}) بنجاح واحتساب ساعات العمل ({$workingHours} ساعة).");
    }

    /**
     * Update an attendance record manually.
     */
    public function updateManual(Request $request, Attendance $attendance): RedirectResponse
    {
        $validated = $request->validate([
            'check_in_time' => ['nullable', 'date_format:H:i'],
            'check_out_time' => ['nullable', 'date_format:H:i'],
            'status' => ['required', 'in:present,late,absent,half_day,on_leave'],
            'reason' => ['required', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:500'],
        ], [
            'status.required' => 'حالة الحضور مطلوبة.',
            'reason.required' => 'يرجى إدخال سبب التعديل الإداري.',
        ]);

        $adminName = Auth::user()?->name ?? 'الإدارة';
        $dateStr = $attendance->date instanceof Carbon ? $attendance->date->toDateString() : substr((string) $attendance->date, 0, 10);

        $checkInAt = null;
        $checkOutAt = null;
        $workingHours = 0.0;
        $lateMinutes = 0;
        $earlyLeaveMinutes = 0;
        $status = AttendanceStatus::from($validated['status']);

        if (! empty($validated['check_in_time'])) {
            $checkInAt = Carbon::parse($dateStr . ' ' . $validated['check_in_time']);
            if ($attendance->shiftPeriod) {
                $scheduledStart = Carbon::parse($dateStr . ' ' . $attendance->shiftPeriod->start_time);
                $graceDeadline = $scheduledStart->copy()->addMinutes($attendance->shiftPeriod->grace_period_minutes);
                if ($checkInAt->greaterThan($graceDeadline)) {
                    $lateMinutes = $scheduledStart->diffInMinutes($checkInAt);
                }
            }
        }

        if (! empty($validated['check_out_time']) && $checkInAt) {
            $checkOutAt = Carbon::parse($dateStr . ' ' . $validated['check_out_time']);
            if ($checkOutAt->lessThanOrEqualTo($checkInAt)) {
                $checkOutAt->addDay();
            }

            $period = $attendance->shiftPeriod;
            if ($period) {
                $scheduledStart = Carbon::parse($dateStr . ' ' . $period->start_time);
                $scheduledEnd = Carbon::parse($dateStr . ' ' . $period->end_time);
                if ($scheduledEnd->lessThan($scheduledStart)) {
                    $scheduledEnd->addDay();
                }

                $effectiveIn = $checkInAt->greaterThan($scheduledStart) ? $checkInAt : $scheduledStart;
                $effectiveOut = $checkOutAt->lessThan($scheduledEnd) ? $checkOutAt : $scheduledEnd;

                if ($effectiveOut->greaterThan($effectiveIn)) {
                    $regularMins = $effectiveIn->diffInMinutes($effectiveOut);
                    $maxH = (float) $period->working_hours;
                    $calculatedH = round($regularMins / 60, 2);
                    $workingHours = $maxH > 0 ? min($maxH, $calculatedH) : $calculatedH;
                }

                if ($checkOutAt->lessThan($scheduledEnd)) {
                    $earlyLeaveMinutes = $checkOutAt->diffInMinutes($scheduledEnd);
                }
            } else {
                $workingHours = round($checkInAt->diffInMinutes($checkOutAt) / 60, 2);
            }
        }

        $updateAudit = "\n[تعديل إداري بواسطة: {$adminName}] - السبب: {$validated['reason']}"
            . (! empty($validated['notes']) ? " | {$validated['notes']}" : '');

        $attendance->update([
            'check_in_at' => $checkInAt,
            'check_out_at' => $checkOutAt,
            'status' => $status,
            'late_minutes' => $lateMinutes,
            'early_leave_minutes' => $earlyLeaveMinutes,
            'total_working_hours' => $workingHours,
            'admin_override' => true,
            'admin_notes' => ($attendance->admin_notes ?? '') . $updateAudit,
        ]);

        return redirect()->route('admin.attendances.index', ['date' => $dateStr])
            ->with('success', "تم تحديث سجل الموظف ({$attendance->employee?->user?->name}) إدارياً بنجاح.");
    }

    /**
     * Delete an attendance record.
     */
    public function destroy(Attendance $attendance): RedirectResponse
    {
        $employeeName = $attendance->employee?->user?->name ?? 'الموظف';
        $dateStr = $attendance->date instanceof Carbon ? $attendance->date->toDateString() : substr((string) $attendance->date, 0, 10);

        DB::transaction(function () use ($attendance) {
            $attendance->deductions()->delete();
            $attendance->delete();
        });

        return redirect()->route('admin.attendances.index', ['date' => $dateStr])
            ->with('success', "تم حذف سجل حضور ({$employeeName}) بنجاح.");
    }
}
