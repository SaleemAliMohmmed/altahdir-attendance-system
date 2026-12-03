<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ShiftPeriod;
use App\Models\WorkSchedule;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ShiftController extends Controller
{
    /**
     * Display a listing of all work schedules and shift periods.
     */
    public function index(): View
    {
        $today = Carbon::today()->toDateString();

        $shifts = WorkSchedule::with(['periods' => fn ($q) => $q->orderBy('period_order')])
            ->withCount([
                'employees',
                'attendances' => fn ($q) => $q->whereDate('date', $today),
            ])
            ->get();

        return view('admin.shifts.index', compact('shifts'));
    }

    /**
     * Show the form for creating a new work schedule with dynamic periods.
     */
    public function create(): View
    {
        $suggestedCode = 'SCH_' . strtoupper(Str::random(5));
        return view('admin.shifts.create', compact('suggestedCode'));
    }

    /**
     * Store a newly created work schedule and its shift periods in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['nullable', 'string', 'max:50', 'unique:work_schedules,code'],
            'type' => ['required', 'in:single,split,flexible'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'periods' => ['required', 'array', 'min:1'],
            'periods.*.name' => ['required', 'string', 'max:255'],
            'periods.*.start_time' => ['required', 'date_format:H:i'],
            'periods.*.end_time' => ['required', 'date_format:H:i'],
            'periods.*.check_in_start_time' => ['required', 'date_format:H:i'],
            'periods.*.check_in_end_time' => ['required', 'date_format:H:i'],
            'periods.*.check_out_start_time' => ['required', 'date_format:H:i'],
            'periods.*.check_out_end_time' => ['required', 'date_format:H:i'],
            'periods.*.grace_period_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'periods.*.working_hours' => ['nullable', 'numeric', 'min:0.5', 'max:24'],
        ], [
            'name.required' => 'يرجى إدخال اسم جدول الدوام.',
            'code.unique' => 'كود الدوام مسجل مسبقاً، يرجى اختيار كود آخر.',
            'periods.required' => 'يجب إضافة فترة دوام واحدة على الأقل.',
            'periods.min' => 'يجب إضافة فترة دوام واحدة على الأقل.',
            'periods.*.name.required' => 'يرجى تحديد مسمى الفترة (مثال: الفترة الصباحية).',
            'periods.*.start_time.required' => 'يرجى تحديد وقت بداية الفترة.',
            'periods.*.end_time.required' => 'يرجى تحديد وقت نهاية الفترة.',
            'periods.*.check_in_start_time.required' => 'يرجى تحديد بداية نافذة الحضور.',
            'periods.*.check_in_end_time.required' => 'يرجى تحديد نهاية نافذة الحضور.',
            'periods.*.check_out_start_time.required' => 'يرجى تحديد بداية نافذة الانصراف.',
            'periods.*.check_out_end_time.required' => 'يرجى تحديد نهاية نافذة الانصراف.',
            'periods.*.grace_period_minutes.required' => 'يرجى تحديد فترة السماح بالدقائق.',
        ]);

        $code = ! empty($validated['code'])
            ? Str::upper(str_replace(' ', '_', $validated['code']))
            : 'SCH_' . strtoupper(Str::random(6));

        DB::transaction(function () use ($validated, $code, $request) {
            $schedule = WorkSchedule::create([
                'name' => $validated['name'],
                'code' => $code,
                'type' => $validated['type'],
                'description' => $validated['description'] ?? null,
                'is_active' => $request->boolean('is_active', true),
                'total_working_hours' => 0,
            ]);

            $totalHours = 0.0;
            foreach ($validated['periods'] as $index => $periodData) {
                $hours = ! empty($periodData['working_hours'])
                    ? (float) $periodData['working_hours']
                    : ShiftPeriod::calculateWorkingHours($periodData['start_time'], $periodData['end_time']);

                $totalHours += $hours;

                ShiftPeriod::create([
                    'work_schedule_id' => $schedule->id,
                    'name' => $periodData['name'],
                    'period_order' => $index + 1,
                    'start_time' => $periodData['start_time'],
                    'end_time' => $periodData['end_time'],
                    'check_in_start_time' => $periodData['check_in_start_time'],
                    'check_in_end_time' => $periodData['check_in_end_time'],
                    'check_out_start_time' => $periodData['check_out_start_time'],
                    'check_out_end_time' => $periodData['check_out_end_time'],
                    'grace_period_minutes' => (int) $periodData['grace_period_minutes'],
                    'working_hours' => $hours,
                    'is_attendance_open' => true,
                    'is_active' => true,
                ]);
            }

            $schedule->update(['total_working_hours' => $totalHours]);
        });

        return redirect()->route('admin.shifts.index')
            ->with('success', "تم إنشاء جدول الدوام بنجاح مع الفترات المحددة.");
    }

    /**
     * Show the form for editing the specified work schedule.
     */
    public function edit(WorkSchedule $shift): View
    {
        $shift->load(['periods' => fn ($q) => $q->orderBy('period_order')])->loadCount('employees');

        return view('admin.shifts.edit', ['shift' => $shift]);
    }

    /**
     * Update the specified work schedule in storage.
     */
    public function update(Request $request, WorkSchedule $shift): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:50', Rule::unique('work_schedules', 'code')->ignore($shift->id)],
            'type' => ['required', 'in:single,split,flexible'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
            'periods' => ['required', 'array', 'min:1'],
            'periods.*.id' => ['nullable', 'integer'],
            'periods.*.name' => ['required', 'string', 'max:255'],
            'periods.*.start_time' => ['required', 'date_format:H:i'],
            'periods.*.end_time' => ['required', 'date_format:H:i'],
            'periods.*.check_in_start_time' => ['required', 'date_format:H:i'],
            'periods.*.check_in_end_time' => ['required', 'date_format:H:i'],
            'periods.*.check_out_start_time' => ['required', 'date_format:H:i'],
            'periods.*.check_out_end_time' => ['required', 'date_format:H:i'],
            'periods.*.grace_period_minutes' => ['required', 'integer', 'min:0', 'max:180'],
            'periods.*.working_hours' => ['nullable', 'numeric', 'min:0.5', 'max:24'],
        ], [
            'name.required' => 'يرجى إدخال اسم جدول الدوام.',
            'code.required' => 'يرجى إدخال كود الدوام.',
            'code.unique' => 'كود الدوام مسجل مسبقاً لجدول آخر.',
            'periods.required' => 'يجب تحديد فترة دوام واحدة على الأقل.',
            'periods.min' => 'يجب تحديد فترة دوام واحدة على الأقل.',
            'periods.*.name.required' => 'يرجى إدخال اسم الفترة.',
            'periods.*.start_time.required' => 'يرجى تحديد وقت بداية الفترة.',
            'periods.*.end_time.required' => 'يرجى تحديد وقت نهاية الفترة.',
        ]);

        DB::transaction(function () use ($validated, $shift, $request) {
            $shift->update([
                'name' => $validated['name'],
                'code' => Str::upper(str_replace(' ', '_', $validated['code'])),
                'type' => $validated['type'],
                'description' => $validated['description'] ?? null,
                'is_active' => $request->boolean('is_active'),
            ]);

            $totalHours = 0.0;
            $keptPeriodIds = [];

            foreach ($validated['periods'] as $index => $periodData) {
                $hours = ! empty($periodData['working_hours'])
                    ? (float) $periodData['working_hours']
                    : ShiftPeriod::calculateWorkingHours($periodData['start_time'], $periodData['end_time']);

                $totalHours += $hours;

                $periodAttributes = [
                    'name' => $periodData['name'],
                    'period_order' => $index + 1,
                    'start_time' => $periodData['start_time'],
                    'end_time' => $periodData['end_time'],
                    'check_in_start_time' => $periodData['check_in_start_time'],
                    'check_in_end_time' => $periodData['check_in_end_time'],
                    'check_out_start_time' => $periodData['check_out_start_time'],
                    'check_out_end_time' => $periodData['check_out_end_time'],
                    'grace_period_minutes' => (int) $periodData['grace_period_minutes'],
                    'working_hours' => $hours,
                ];

                if (! empty($periodData['id'])) {
                    $period = ShiftPeriod::where('work_schedule_id', $shift->id)->find($periodData['id']);
                    if ($period) {
                        $period->update($periodAttributes);
                        $keptPeriodIds[] = $period->id;
                    }
                } else {
                    $newPeriod = $shift->periods()->create(array_merge($periodAttributes, [
                        'is_attendance_open' => true,
                        'is_active' => true,
                    ]));
                    $keptPeriodIds[] = $newPeriod->id;
                }
            }

            // Remove deleted periods that are not in the submitted list
            $shift->periods()->whereNotIn('id', $keptPeriodIds)->delete();

            $shift->update(['total_working_hours' => $totalHours]);
        });

        return redirect()->route('admin.shifts.index')
            ->with('success', "تم تحديث جدول الدوام وفتراته بنجاح.");
    }

    /**
     * Remove the specified work schedule from storage with safety checks.
     */
    public function destroy(WorkSchedule $shift): RedirectResponse
    {
        $employeesCount = $shift->employees()->count();

        if ($employeesCount > 0) {
            return back()->withErrors([
                'shift_delete' => "لا يمكن حذف جدول الدوام ({$shift->name}) لوجود {$employeesCount} موظف مرتبطين به حالياً. يرجى نقل الموظفين لجدول دوام آخر أولاً.",
            ]);
        }

        $scheduleName = $shift->name;
        $shift->delete();

        return redirect()->route('admin.shifts.index')
            ->with('success', "تم حذف جدول الدوام ({$scheduleName}) بنجاح.");
    }

    /**
     * Toggle the attendance open/closed state for all periods in a schedule.
     */
    public function toggle(WorkSchedule $shift): RedirectResponse
    {
        $hasAnyOpen = $shift->periods()->where('is_attendance_open', true)->exists();
        $newState = ! $hasAnyOpen;

        $shift->periods()->update(['is_attendance_open' => $newState]);

        $stateText = $newState ? 'مفتوح (يستقبل التحضير لكافة الفترات)' : 'مغلق (تم إيقاف استقبال التحضير)';

        return back()->with('success', "تم تحديث حالة جدول دوام ({$shift->name}) بنجاح إلى: {$stateText}.");
    }
}
