<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Enums\EmployeeStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Deduction;
use App\Models\Employee;
use App\Models\Shift;
use Carbon\Carbon;
use Illuminate\View\View;

class DashboardController extends Controller
{
    /**
     * Show the main admin dashboard with live KPIs and shift statuses.
     */
    public function index(): View
    {
        $today = Carbon::today()->toDateString();

        // Key Metric Counts
        $totalEmployees = Employee::where('status', EmployeeStatus::ACTIVE)->count();

        $presentToday = Attendance::whereDate('date', $today)
            ->whereIn('status', [AttendanceStatus::PRESENT, AttendanceStatus::LATE, AttendanceStatus::HALF_DAY])
            ->count();

        $lateToday = Attendance::whereDate('date', $today)
            ->where('status', AttendanceStatus::LATE)
            ->count();

        $absentToday = Attendance::whereDate('date', $today)
            ->where('status', AttendanceStatus::ABSENT)
            ->count();

        // Shifts with live attendance counts
        $shifts = Shift::withCount([
            'employees' => fn ($q) => $q->where('status', EmployeeStatus::ACTIVE),
            'attendances' => fn ($q) => $q->whereDate('date', $today),
        ])->get();

        // Live recent attendance logs
        $recentAttendances = Attendance::with(['employee.user', 'shift'])
            ->whereDate('date', $today)
            ->latest('check_in_at')
            ->take(8)
            ->get();

        // Deductions this month
        $monthlyDeductionsTotal = (float) Deduction::whereMonth('deduction_date', Carbon::now()->month)
            ->whereYear('deduction_date', Carbon::now()->year)
            ->where('is_approved', true)
            ->sum('amount');

        // Attendance rate today
        $attendanceRate = $totalEmployees > 0 ? round(($presentToday / $totalEmployees) * 100, 1) : 0;
        $onTimeToday = max(0, $presentToday - $lateToday);

        // 1. Chart Data: Today's Status Distribution
        $chartTodayDistribution = [
            'labels' => ['حاضر في الموعد', 'متأخر', 'غائب', 'لم يحضر بعد'],
            'data' => [
                $onTimeToday,
                $lateToday,
                $absentToday,
                max(0, $totalEmployees - ($presentToday + $absentToday)),
            ],
        ];

        // 2. Chart Data: Weekly Attendance Trend (Last 7 Days)
        $weeklyDates = [];
        $weeklyLabels = [];
        $weeklyOnTime = [];
        $weeklyLate = [];

        for ($i = 6; $i >= 0; $i--) {
            $day = Carbon::today()->subDays($i);
            $dayString = $day->toDateString();
            $weeklyDates[] = $dayString;
            $weeklyLabels[] = $day->translatedFormat('D d/m');

            $dayOnTime = Attendance::whereDate('date', $dayString)->where('status', AttendanceStatus::PRESENT)->count();
            $dayLate = Attendance::whereDate('date', $dayString)->where('status', AttendanceStatus::LATE)->count();

            $weeklyOnTime[] = $dayOnTime;
            $weeklyLate[] = $dayLate;
        }

        $chartWeeklyTrend = [
            'labels' => $weeklyLabels,
            'onTime' => $weeklyOnTime,
            'late' => $weeklyLate,
        ];

        // 3. Chart Data: Department Comparison
        $departments = Employee::where('status', EmployeeStatus::ACTIVE)
            ->whereNotNull('department')
            ->select('department')
            ->distinct()
            ->pluck('department');

        $deptLabels = [];
        $deptTotal = [];
        $deptPresent = [];

        foreach ($departments as $dept) {
            $deptLabels[] = $dept;
            $totalInDept = Employee::where('status', EmployeeStatus::ACTIVE)->where('department', $dept)->count();
            $presentInDept = Attendance::whereDate('date', $today)
                ->whereIn('status', [AttendanceStatus::PRESENT, AttendanceStatus::LATE])
                ->whereHas('employee', fn ($q) => $q->where('department', $dept))
                ->count();

            $deptTotal[] = $totalInDept;
            $deptPresent[] = $presentInDept;
        }

        $chartDepartmentStats = [
            'labels' => $deptLabels,
            'total' => $deptTotal,
            'present' => $deptPresent,
        ];

        return view('admin.dashboard', compact(
            'totalEmployees',
            'presentToday',
            'lateToday',
            'absentToday',
            'attendanceRate',
            'onTimeToday',
            'shifts',
            'recentAttendances',
            'monthlyDeductionsTotal',
            'chartTodayDistribution',
            'chartWeeklyTrend',
            'chartDepartmentStats'
        ));
    }
}
