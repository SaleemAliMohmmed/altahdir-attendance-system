@extends('layouts.admin')

@section('title', 'الرئيسية - لوحة التحكم')

@section('content')
<div class="space-y-8">

    <!-- Welcome Header & Live Date -->
    <div class="flex flex-col md:flex-row md:items-center justify-between gap-4 bg-gradient-to-l from-navy-900 to-slate-800 p-6 rounded-3xl text-white shadow-xl">
        <div>
            <h2 class="text-2xl font-black mb-1">مرحباً بك، {{ auth()->user()->name }} 👋</h2>
            <p class="text-sm text-slate-300">متابعة فورية للحضور والانصراف، حالة الورديات، ومسيرات الرواتب</p>
        </div>
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.reports.index') }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition-colors flex items-center gap-2 backdrop-blur-md">
                <i class="fa-solid fa-chart-line text-brand-400"></i>
                <span>التقارير وسجلات الحضور</span>
            </a>
            <a href="{{ route('admin.payrolls.index') }}" class="px-4 py-2.5 rounded-xl bg-brand-500 hover:bg-brand-600 text-white text-xs font-bold shadow-lg shadow-brand-500/30 transition-all flex items-center gap-2">
                <i class="fa-solid fa-calculator"></i>
                <span>احتساب مسير الرواتب</span>
            </a>
        </div>
    </div>

    <!-- KPIs Stats Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Total Active Employees -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
            <div>
                <p class="text-xs font-bold text-slate-500 mb-1">إجمالي الموظفين</p>
                <h3 class="text-3xl font-black text-slate-800">{{ $totalEmployees }}</h3>
                <p class="text-[11px] text-emerald-600 font-semibold mt-1">
                    <i class="fa-solid fa-circle-check ml-1"></i>حسابات نشطة في النظام
                </p>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-blue-50 text-blue-600 flex items-center justify-center text-2xl p-3.5">
                <i class="fa-solid fa-users"></i>
            </div>
        </div>

        <!-- Present Today -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
            <div>
                <p class="text-xs font-bold text-slate-500 mb-1">الحاضرون اليوم</p>
                <h3 class="text-3xl font-black text-emerald-600">{{ $presentToday }}</h3>
                <p class="text-[11px] text-slate-400 font-medium mt-1">
                    نسبة الحضور: <span class="font-bold text-emerald-600">{{ $attendanceRate }}%</span>
                </p>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-2xl p-3.5">
                <i class="fa-solid fa-user-check"></i>
            </div>
        </div>

        <!-- Late Today -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
            <div>
                <p class="text-xs font-bold text-slate-500 mb-1">حالات التأخير اليوم</p>
                <h3 class="text-3xl font-black text-amber-500">{{ $lateToday }}</h3>
                <p class="text-[11px] text-amber-600 font-medium mt-1">
                    <i class="fa-solid fa-clock-rotate-left ml-1"></i>تجاوزوا فترة السماح
                </p>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-amber-50 text-amber-600 flex items-center justify-center text-2xl p-3.5">
                <i class="fa-solid fa-user-clock"></i>
            </div>
        </div>

        <!-- Absent Today -->
        <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between hover:shadow-md transition-shadow">
            <div>
                <p class="text-xs font-bold text-slate-500 mb-1">الغائبون المسجلون</p>
                <h3 class="text-3xl font-black text-rose-500">{{ $absentToday }}</h3>
                <p class="text-[11px] text-rose-500 font-medium mt-1">
                    <i class="fa-solid fa-user-xmark ml-1"></i>يتم حصرهم آلياً
                </p>
            </div>
            <div class="w-13 h-13 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-2xl p-3.5">
                <i class="fa-solid fa-user-xmark"></i>
            </div>
        </div>
    </div>

    <!-- Visual Interactive Charts Section -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Chart 1: Weekly Attendance & Punctuality Trend (2 Columns) -->
        <div class="lg:col-span-2 bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-black text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-chart-line text-brand-600"></i>
                        <span>منحنى الحضور والانضباط (آخر 7 أيام)</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-0.5">تتبع حركة الحضور في الموعد ومعدل التأخير اليومي</p>
                </div>
                <div class="flex items-center gap-4 text-xs font-bold">
                    <span class="flex items-center gap-1.5 text-emerald-700">
                        <span class="w-3 h-3 rounded-full bg-emerald-500"></span> حاضر بالموعد
                    </span>
                    <span class="flex items-center gap-1.5 text-amber-700">
                        <span class="w-3 h-3 rounded-full bg-amber-500"></span> متأخر
                    </span>
                </div>
            </div>
            <div class="relative h-64 w-full">
                <canvas id="weeklyTrendChart"></canvas>
            </div>
        </div>

        <!-- Chart 2: Today's Status Donut Distribution (1 Column) -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-black text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-chart-pie text-brand-600"></i>
                        <span>توزيع الحضور اليومي</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-0.5">نسب الحالات المسجلة اليوم</p>
                </div>
            </div>
            <div class="relative h-56 w-full flex items-center justify-center">
                <canvas id="todayDonutChart"></canvas>
            </div>
            <div class="grid grid-cols-2 gap-2 mt-3 pt-3 border-t border-slate-100 text-[11px] font-bold">
                <div class="flex items-center gap-1.5 text-slate-700">
                    <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span>
                    <span>حاضر بالموعد: {{ $onTimeToday }}</span>
                </div>
                <div class="flex items-center gap-1.5 text-slate-700">
                    <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span>
                    <span>متأخر: {{ $lateToday }}</span>
                </div>
                <div class="flex items-center gap-1.5 text-slate-700">
                    <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span>
                    <span>غائب: {{ $absentToday }}</span>
                </div>
                <div class="flex items-center gap-1.5 text-slate-700">
                    <span class="w-2.5 h-2.5 rounded-full bg-slate-300"></span>
                    <span>لم يحضر: {{ max(0, $totalEmployees - ($presentToday + $absentToday)) }}</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Chart 3: Department Attendance Breakdown -->
    @if(!empty($chartDepartmentStats['labels']))
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
            <div class="flex items-center justify-between mb-4 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-base font-black text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-building text-brand-600"></i>
                        <span>معدل حضور الموظفين حسب الأقسام والإدارات</span>
                    </h3>
                    <p class="text-xs text-slate-400 mt-0.5">مقارنة إجمالي الموظفين بالحاضرين فعلياً اليوم في كل قسم</p>
                </div>
                <div class="flex items-center gap-4 text-xs font-bold">
                    <span class="flex items-center gap-1.5 text-slate-600">
                        <span class="w-3 h-3 rounded-full bg-slate-300"></span> إجمالي الموظفين
                    </span>
                    <span class="flex items-center gap-1.5 text-brand-700">
                        <span class="w-3 h-3 rounded-full bg-brand-600"></span> الحاضرون اليوم
                    </span>
                </div>
            </div>
            <div class="relative h-60 w-full">
                <canvas id="deptBarChart"></canvas>
            </div>
        </div>
    @endif

    <!-- Shifts & Instant Attendance Control Section -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <div class="flex items-center justify-between mb-6 pb-4 border-b border-slate-100">
            <div>
                <h3 class="text-lg font-black text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-sliders text-brand-600"></i>
                    التحكم الفوري في استقبال تحضير الورديات
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">يمكنك فتح أو إغلاق استقبال التحضير بالبصمة للموظفين بنقرة زر واحدة فوراً</p>
            </div>
            <a href="{{ route('admin.shifts.index') }}" class="text-xs font-bold text-brand-600 hover:text-brand-700 flex items-center gap-1">
                <span>عرض تفاصيل الورديات</span>
                <i class="fa-solid fa-arrow-left"></i>
            </a>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5">
            @forelse($shifts as $shift)
                <div class="rounded-2xl border p-5 transition-all duration-200 {{ $shift->is_attendance_open ? 'border-emerald-200 bg-emerald-50/40 shadow-sm' : 'border-slate-200 bg-slate-50/60' }}">
                    <div class="flex items-start justify-between mb-3">
                        <div>
                            <span class="text-xs font-mono font-bold text-slate-400 block mb-0.5">{{ $shift->code }}</span>
                            <h4 class="font-bold text-base text-slate-800">{{ $shift->name }}</h4>
                        </div>
                        @if($shift->is_attendance_open)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                مفتوح للتحضير
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-slate-200 text-slate-700">
                                <i class="fa-solid fa-lock text-[10px]"></i>
                                مغلق
                            </span>
                        @endif
                    </div>

                    <div class="space-y-1.5 text-xs text-slate-600 mb-4 bg-white/70 p-3 rounded-xl border border-slate-100">
                        <div class="flex justify-between">
                            <span>ساعات الدوام:</span>
                            <span class="font-mono font-bold text-slate-800">{{ substr($shift->start_time, 0, 5) }} - {{ substr($shift->end_time, 0, 5) }}</span>
                        </div>
                        <div class="flex justify-between">
                            <span>فترة السماح:</span>
                            <span class="font-bold text-slate-800">{{ $shift->grace_period_minutes }} دقيقة</span>
                        </div>
                        <div class="flex justify-between">
                            <span>الموظفون المسجلون:</span>
                            <span class="font-bold text-slate-800">{{ $shift->employees_count }} موظف</span>
                        </div>
                        <div class="flex justify-between">
                            <span>تم تحضيرهم اليوم:</span>
                            <span class="font-bold text-emerald-600">{{ $shift->attendances_count }} حاضر</span>
                        </div>
                    </div>

                    <!-- Instant Toggle Form -->
                    <form action="{{ route('admin.shifts.toggle', $shift) }}" method="POST">
                        @csrf
                        @if($shift->is_attendance_open)
                            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-rose-50 hover:bg-rose-100 border border-rose-200 text-rose-700 font-bold text-xs transition-colors flex items-center justify-center gap-2">
                                <i class="fa-solid fa-lock"></i>
                                <span>إغلاق استقبال التحضير للوردية</span>
                            </button>
                        @else
                            <button type="submit" class="w-full py-2.5 px-4 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white font-bold text-xs shadow-md shadow-emerald-600/20 transition-all flex items-center justify-center gap-2">
                                <i class="fa-solid fa-lock-open"></i>
                                <span>فتح استقبال التحضير للوردية</span>
                            </button>
                        @endif
                    </form>
                </div>
            @empty
                <div class="col-span-3 text-center py-8 text-slate-400">
                    <i class="fa-regular fa-calendar-xmark text-3xl mb-2"></i>
                    <p>لا توجد ورديات معرفة في النظام حالياً.</p>
                </div>
            @endforelse
        </div>
    </div>

    <!-- Live Recent Check-ins Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-6 border-b border-slate-100 flex items-center justify-between">
            <div>
                <h3 class="text-lg font-black text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-fingerprint text-brand-600"></i>
                    آخر عمليات تسجيل الحضور اليومية
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">تسجيلات الحضور اللحظية عبر تطبيق الجوال المربوط بالبصمة</p>
            </div>
            <a href="{{ route('admin.attendances.index') }}" class="px-3.5 py-1.5 rounded-lg bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                عرض كامل السجل
            </a>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs font-bold">
                        <th class="py-3.5 px-6">الموظف</th>
                        <th class="py-3.5 px-6">الوردية</th>
                        <th class="py-3.5 px-6">وقت الحضور</th>
                        <th class="py-3.5 px-6">الحالة</th>
                        <th class="py-3.5 px-6">دقائق التأخير</th>
                        <th class="py-3.5 px-6">وسيلة التحقق</th>
                        <th class="py-3.5 px-6">وقت الانصراف</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($recentAttendances as $attendance)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-700 font-bold text-xs">
                                        {{ mb_substr($attendance->employee?->user?->name ?? 'م', 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-800">{{ $attendance->employee?->user?->name ?? 'موظف سابق' }}</p>
                                        <p class="text-xs text-slate-400 font-mono">{{ $attendance->employee?->employee_code ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>
                            <td class="py-4 px-6 text-xs text-slate-600 font-medium">
                                {{ $attendance->shift->name ?? '-' }}
                            </td>
                            <td class="py-4 px-6 text-xs font-mono font-bold text-slate-700">
                                {{ $attendance->check_in_at ? \Carbon\Carbon::parse($attendance->check_in_at)->format('h:i A') : '-' }}
                            </td>
                            <td class="py-4 px-6">
                                @if($attendance->status->value === 'present')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fa-solid fa-check text-[10px]"></i>
                                        {{ $attendance->status->label() }}
                                    </span>
                                @elseif($attendance->status->value === 'late')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i class="fa-solid fa-clock-rotate-left text-[10px]"></i>
                                        {{ $attendance->status->label() }}
                                    </span>
                                @elseif($attendance->status->value === 'absent')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i class="fa-solid fa-xmark text-[10px]"></i>
                                        {{ $attendance->status->label() }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                                        {{ $attendance->status->label() }}
                                    </span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-xs font-semibold">
                                @if($attendance->late_minutes > 0)
                                    <span class="text-amber-600 font-bold font-mono">{{ $attendance->late_minutes }} دقيقة</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                            <td class="py-4 px-6 text-xs text-slate-600">
                                <span class="inline-flex items-center gap-1 bg-slate-100 px-2 py-1 rounded-md text-slate-700 text-[11px] font-medium">
                                    <i class="fa-solid fa-fingerprint text-brand-600"></i>
                                    {{ $attendance->verification_method->label() ?? 'بصمة حيوية' }}
                                </span>
                            </td>
                            <td class="py-4 px-6 text-xs font-mono text-slate-700">
                                {{ $attendance->check_out_at ? \Carbon\Carbon::parse($attendance->check_out_at)->format('h:i A') : 'لم ينصرف بعد' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-8 text-center text-slate-400 text-xs">
                                لا توجد سجلات حضور مسجلة اليوم حتى الآن.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Chart.js Initializations -->
<script>
document.addEventListener('DOMContentLoaded', function () {
    // 1. Weekly Attendance Trend Chart (Line / Area)
    const weeklyTrendCtx = document.getElementById('weeklyTrendChart');
    if (weeklyTrendCtx) {
        new Chart(weeklyTrendCtx, {
            type: 'line',
            data: {
                labels: {!! json_encode($chartWeeklyTrend['labels']) !!},
                datasets: [
                    {
                        label: 'حاضر في الموعد',
                        data: {!! json_encode($chartWeeklyTrend['onTime']) !!},
                        borderColor: '#059669',
                        backgroundColor: 'rgba(5, 150, 105, 0.12)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2.5,
                        pointBackgroundColor: '#059669',
                        pointRadius: 4,
                    },
                    {
                        label: 'متأخر',
                        data: {!! json_encode($chartWeeklyTrend['late']) !!},
                        borderColor: '#f59e0b',
                        backgroundColor: 'rgba(245, 158, 11, 0.08)',
                        fill: true,
                        tension: 0.35,
                        borderWidth: 2,
                        pointBackgroundColor: '#f59e0b',
                        pointRadius: 4,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        rtl: true,
                        bodyFont: { family: 'Cairo' },
                        titleFont: { family: 'Cairo' }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { family: 'Cairo' } },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        ticks: { font: { family: 'Cairo' } },
                        grid: { display: false }
                    }
                }
            }
        });
    }

    // 2. Today's Status Distribution (Doughnut)
    const todayDonutCtx = document.getElementById('todayDonutChart');
    if (todayDonutCtx) {
        new Chart(todayDonutCtx, {
            type: 'doughnut',
            data: {
                labels: {!! json_encode($chartTodayDistribution['labels']) !!},
                datasets: [{
                    data: {!! json_encode($chartTodayDistribution['data']) !!},
                    backgroundColor: [
                        '#10b981', // On Time (Emerald)
                        '#f59e0b', // Late (Amber)
                        '#ef4444', // Absent (Rose)
                        '#cbd5e1'  // Remaining (Slate)
                    ],
                    borderWidth: 0,
                    hoverOffset: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                cutout: '72%',
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        rtl: true,
                        bodyFont: { family: 'Cairo' },
                        titleFont: { family: 'Cairo' }
                    }
                }
            }
        });
    }

    // 3. Department Comparison Bar Chart
    const deptBarCtx = document.getElementById('deptBarChart');
    if (deptBarCtx) {
        new Chart(deptBarCtx, {
            type: 'bar',
            data: {
                labels: {!! json_encode($chartDepartmentStats['labels']) !!},
                datasets: [
                    {
                        label: 'إجمالي الموظفين',
                        data: {!! json_encode($chartDepartmentStats['total']) !!},
                        backgroundColor: '#e2e8f0',
                        borderRadius: 8,
                        barPercentage: 0.6,
                        categoryPercentage: 0.7
                    },
                    {
                        label: 'الحاضرون اليوم',
                        data: {!! json_encode($chartDepartmentStats['present']) !!},
                        backgroundColor: '#059669',
                        borderRadius: 8,
                        barPercentage: 0.6,
                        categoryPercentage: 0.7
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        rtl: true,
                        bodyFont: { family: 'Cairo' },
                        titleFont: { family: 'Cairo' }
                    }
                },
                scales: {
                    y: {
                        beginAtZero: true,
                        ticks: { stepSize: 1, font: { family: 'Cairo' } },
                        grid: { color: '#f1f5f9' }
                    },
                    x: {
                        ticks: { font: { family: 'Cairo' } },
                        grid: { display: false }
                    }
                }
            }
        });
    }
});
</script>
@endsection
