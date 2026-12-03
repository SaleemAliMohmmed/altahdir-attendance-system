@extends('layouts.admin')

@section('title', 'كشف سجل الحضور وتدقيق أحداث الموظف: ' . ($employee->user?->name ?? $employee->employee_code))

@section('content')
<div class="space-y-6 pb-12">

    <!-- Top Navigation & Return -->
    <div class="flex items-center justify-between gap-4 flex-wrap">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.reports.monthly-summary', ['date_from' => $periodStart, 'date_to' => $periodEnd]) }}" 
               class="p-2.5 rounded-xl bg-white border border-slate-200 text-slate-600 hover:text-slate-900 hover:bg-slate-50 transition-colors flex items-center gap-2 text-xs font-bold shadow-sm">
                <i class="fa-solid fa-arrow-right"></i>
                <span>العودة للتقرير الشهري الختامي</span>
            </a>
            <span class="text-slate-300">/</span>
            <span class="text-xs font-bold text-slate-500">كشف سجل الأحداث وتدقيق الساعات اليومية</span>
        </div>

        <div class="flex items-center gap-2 flex-wrap">
            <!-- Fast Employee Switcher -->
            <div class="flex items-center gap-2">
                <label class="text-xs font-bold text-slate-500 hidden sm:inline">تبديل الموظف:</label>
                <select onchange="window.location.href=this.value" 
                        class="bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-bold text-slate-700 focus:outline-none focus:border-brand-500 shadow-sm">
                    @foreach($allEmployees as $emp)
                        <option value="{{ route('admin.reports.employee-detailed', ['employee' => $emp->id, 'date_from' => $periodStart, 'date_to' => $periodEnd]) }}"
                                {{ $emp->id === $employee->id ? 'selected' : '' }}>
                            {{ $emp->user?->name ?? $emp->employee_code }} ({{ $emp->employee_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- PDF Export Button -->
            <a href="{{ route('admin.reports.employee-detailed.pdf', ['employee' => $employee->id, 'date_from' => $periodStart, 'date_to' => $periodEnd]) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md shadow-rose-600/20 transition-all">
                <i class="fa-solid fa-file-pdf text-sm"></i>
                <span>طباعة / تصدير PDF</span>
            </a>

            <!-- Excel Export Button -->
            <a href="{{ route('admin.reports.employee-detailed.export', ['employee' => $employee->id, 'date_from' => $periodStart, 'date_to' => $periodEnd]) }}"
               class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-600/20 transition-all">
                <i class="fa-solid fa-file-excel text-sm"></i>
                <span>تحميل Excel</span>
            </a>
        </div>
    </div>

    <!-- Employee Profile Banner -->
    <div class="bg-gradient-to-r from-slate-900 via-navy-900 to-slate-900 text-white rounded-3xl p-6 shadow-xl border border-slate-800 relative overflow-hidden">
        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
            
            <!-- Identity Info -->
            <div class="flex items-center gap-4">
                <div class="w-16 h-16 rounded-2xl bg-emerald-500/20 border border-emerald-500/30 flex items-center justify-center text-emerald-400 font-black text-2xl shadow-inner shrink-0">
                    {{ mb_substr($employee->user?->name ?? 'E', 0, 1) }}
                </div>
                <div>
                    <div class="flex items-center gap-2 flex-wrap">
                        <h2 class="text-xl font-black text-white">{{ $employee->user?->name ?? 'غير معروف' }}</h2>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30 font-mono">
                            {{ $employee->employee_code }}
                        </span>
                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-slate-800 text-slate-300 border border-slate-700">
                            {{ $employee->department ?? 'الإدارة العامة' }}
                        </span>
                    </div>
                    <p class="text-xs text-slate-400 mt-1">
                        {{ $employee->job_title ?? 'موظف' }} • جدول العمل: <span class="text-slate-200 font-bold">{{ $employee->workSchedule?->name ?? ($employee->shift?->name ?? 'دوام قياسي') }}</span>
                    </p>
                </div>
            </div>

            <!-- Period Selector Inline Form -->
            <form action="{{ route('admin.reports.employee-detailed', $employee->id) }}" method="GET" class="flex items-center gap-2 flex-wrap bg-white/10 p-2.5 rounded-2xl backdrop-blur-sm border border-white/10">
                <div class="text-xs text-slate-300 font-bold ml-1">فترة التقرير:</div>
                <input type="date" name="date_from" value="{{ $periodStart }}" class="bg-slate-900 text-white border border-slate-700 rounded-xl px-2.5 py-1.5 text-xs font-mono focus:outline-none focus:border-brand-500">
                <span class="text-slate-400 text-xs">إلى</span>
                <input type="date" name="date_to" value="{{ $periodEnd }}" class="bg-slate-900 text-white border border-slate-700 rounded-xl px-2.5 py-1.5 text-xs font-mono focus:outline-none focus:border-brand-500">
                <button type="submit" class="px-3.5 py-1.5 rounded-xl bg-brand-600 hover:bg-brand-500 text-white text-xs font-bold transition-all flex items-center gap-1">
                    <i class="fa-solid fa-sync"></i>
                    <span>تحديث</span>
                </button>
            </form>
        </div>

        <!-- Quick Tabs for Periods -->
        <div class="mt-5 pt-4 border-t border-slate-800/80 flex items-center justify-between flex-wrap gap-3 text-xs">
            <div class="flex items-center gap-2">
                <span class="text-slate-400 text-[11px]">فترات سريعة:</span>
                <a href="{{ route('admin.reports.employee-detailed', ['employee' => $employee->id, 'preset' => 'this_month']) }}" 
                   class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition-colors {{ ($filters['preset'] ?? '') === 'this_month' || empty($filters['preset']) ? 'bg-emerald-600 text-white border-emerald-500' : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700' }}">
                    الشهر الحالي
                </a>
                <a href="{{ route('admin.reports.employee-detailed', ['employee' => $employee->id, 'preset' => 'last_month']) }}" 
                   class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition-colors {{ ($filters['preset'] ?? '') === 'last_month' ? 'bg-emerald-600 text-white border-emerald-500' : 'bg-slate-800 text-slate-300 border-slate-700 hover:bg-slate-700' }}">
                    الشهر السابق
                </a>
            </div>

            <div class="text-[11px] text-slate-400 font-mono">
                نوع الراتب: <strong class="text-white">{{ $financials['salary_type'] }}</strong> | الراتب الأساسي: <strong class="text-emerald-400">{{ number_format($financials['base_salary'], 2) }} ر.س</strong>
            </div>
        </div>
    </div>

    <!-- KPI Metric Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3">
        <!-- 1. Scheduled Hours -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm text-center">
            <p class="text-[11px] font-bold text-slate-500">الساعات المستهدفة</p>
            <p class="text-xl font-black text-slate-800 mt-1 font-mono">{{ number_format($metrics['total_scheduled_hours'], 1) }} <span class="text-[10px] font-normal text-slate-400">ساعة</span></p>
            <p class="text-[10px] text-slate-400 mt-0.5">{{ $metrics['scheduled_work_days'] }} يوم عمل مخطط</p>
        </div>

        <!-- 2. Worked Hours -->
        <div class="bg-blue-50/60 p-4 rounded-2xl border border-blue-200 shadow-sm text-center">
            <p class="text-[11px] font-bold text-blue-700">الساعات المنجزة فعلياً</p>
            <p class="text-xl font-black text-blue-700 mt-1 font-mono">{{ number_format($metrics['total_worked_hours'], 1) }} <span class="text-[10px] font-normal text-blue-500">ساعة</span></p>
            <p class="text-[10px] text-blue-600 mt-0.5">{{ $metrics['attended_days'] }} يوم حضور</p>
        </div>

        <!-- 3. Shortage Hours (Red Deficit) -->
        <div class="bg-rose-50/70 p-4 rounded-2xl border border-rose-200 shadow-sm text-center relative overflow-hidden">
            <p class="text-[11px] font-bold text-rose-700">ساعات النقص (العجز)</p>
            <p class="text-xl font-black text-rose-600 mt-1 font-mono">
                @if($metrics['total_shortage_hours'] > 0)
                    -{{ number_format($metrics['total_shortage_hours'], 1) }}
                @else
                    0.0
                @endif
                <span class="text-[10px] font-normal text-rose-400">ساعة</span>
            </p>
            <p class="text-[10px] text-rose-600 mt-0.5 font-semibold">{{ $metrics['absent_days'] }} غياب • {{ $metrics['total_late_minutes'] }} د تأخير</p>
        </div>

        <!-- 4. Overtime Hours -->
        <div class="bg-emerald-50/60 p-4 rounded-2xl border border-emerald-200 shadow-sm text-center">
            <p class="text-[11px] font-bold text-emerald-700">الساعات الإضافية</p>
            <p class="text-xl font-black text-emerald-700 mt-1 font-mono">+{{ number_format($metrics['total_overtime_hours'], 1) }} <span class="text-[10px] font-normal text-emerald-500">ساعة</span></p>
            <p class="text-[10px] text-emerald-600 mt-0.5">عمل إضافي / عطل</p>
        </div>

        <!-- 5. Compliance Rate -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm text-center">
            <p class="text-[11px] font-bold text-slate-500">معدل الالتزام</p>
            <p class="text-xl font-black {{ $metrics['compliance_percentage'] >= 90 ? 'text-emerald-600' : ($metrics['compliance_percentage'] >= 75 ? 'text-amber-600' : 'text-rose-600') }} mt-1 font-mono">
                {{ $metrics['compliance_percentage'] }}%
            </p>
            <div class="w-16 bg-slate-200 h-1.5 rounded-full mx-auto mt-1.5 overflow-hidden">
                <div class="h-full rounded-full {{ $metrics['compliance_percentage'] >= 90 ? 'bg-emerald-500' : ($metrics['compliance_percentage'] >= 75 ? 'bg-amber-500' : 'bg-rose-500') }}" 
                     style="width: {{ min(100, $metrics['compliance_percentage']) }}%"></div>
            </div>
        </div>

        <!-- 6. Payable Net Salary -->
        <div class="bg-slate-900 text-white p-4 rounded-2xl shadow-sm text-center">
            <p class="text-[11px] font-bold text-slate-300">الراتب المستحق الصافي</p>
            <p class="text-xl font-black text-emerald-400 mt-1 font-mono">{{ number_format($financials['net_salary'], 2) }} <span class="text-[10px] font-normal text-slate-300">ر.س</span></p>
            <p class="text-[10px] text-rose-300 mt-0.5">خصومات: {{ number_format($financials['total_deductions'], 2) }} ر.س</p>
        </div>
    </div>

    <!-- Day-by-Day Detailed Audit Log Table -->
    <div class="bg-white rounded-3xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/60">
            <div>
                <h3 class="text-sm font-black text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-calendar-days text-brand-600"></i>
                    <span>سجل الحركات والأحداث اليومي (Day-by-Day Attendance & Deficit Audit)</span>
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5">تحليل كل يوم لمعرفة مواعيد البصمة، وساعات النقص وأسبابها (تأخير، خروج مبكر، غياب)</p>
            </div>

            <div class="flex items-center gap-2 text-xs">
                <span class="flex items-center gap-1 text-[11px] text-emerald-700 font-bold bg-emerald-50 px-2 py-1 rounded-lg border border-emerald-200">
                    <span class="w-2 h-2 rounded-full bg-emerald-500"></span> مكتمل
                </span>
                <span class="flex items-center gap-1 text-[11px] text-amber-700 font-bold bg-amber-50 px-2 py-1 rounded-lg border border-amber-200">
                    <span class="w-2 h-2 rounded-full bg-amber-500"></span> نقص ساعات
                </span>
                <span class="flex items-center gap-1 text-[11px] text-rose-700 font-bold bg-rose-50 px-2 py-1 rounded-lg border border-rose-200">
                    <span class="w-2 h-2 rounded-full bg-rose-500"></span> غياب
                </span>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200 text-[11px]">
                        <th class="py-3 px-3 text-center w-10">#</th>
                        <th class="py-3 px-3">التاريخ واليوم</th>
                        <th class="py-3 px-3 text-center">الساعات المجدولة</th>
                        <th class="py-3 px-3 text-center">وقت الحضور الفعلي</th>
                        <th class="py-3 px-3 text-center">وقت الانصراف الفعلي</th>
                        <th class="py-3 px-3 text-center">الساعات المنجزة</th>
                        <th class="py-3 px-3 text-center">فارق الساعات (نقص / زيادة)</th>
                        <th class="py-3 px-3 text-center">حالة اليوم</th>
                        <th class="py-3 px-3">التفاصيل والأسباب (أين نقصت الساعات؟)</th>
                        <th class="py-3 px-3 text-center">الخصم المالي</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 font-sans">
                    @foreach($dailyRecords as $index => $day)
                        @php
                            $isAbsent = $day['status_key'] === 'absent';
                            $isShortage = $day['status_key'] === 'shortage';
                            $isWeekend = $day['status_key'] === 'weekend';
                            $isOvertime = $day['status_key'] === 'overtime' || $day['status_key'] === 'overtime_weekend';
                            
                            $rowBg = 'bg-white';
                            if ($isAbsent) $rowBg = 'bg-rose-50/40';
                            elseif ($isShortage) $rowBg = 'bg-amber-50/40';
                            elseif ($isWeekend) $rowBg = 'bg-slate-50/50 text-slate-400';
                            elseif ($day['is_today']) $rowBg = 'bg-blue-50/30';
                        @endphp
                        <tr class="{{ $rowBg }} hover:bg-slate-100/60 transition-colors">
                            <!-- Index -->
                            <td class="py-3 px-3 text-center font-mono font-bold text-slate-400">{{ $index + 1 }}</td>

                            <!-- Date & Day -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                <div class="flex items-center gap-2">
                                    @if($day['is_today'])
                                        <span class="w-2 h-2 rounded-full bg-blue-600 shrink-0" title="اليوم الحالي"></span>
                                    @endif
                                    <div>
                                        <p class="font-bold {{ $isWeekend ? 'text-slate-500' : 'text-slate-800' }} font-mono">{{ $day['date'] }}</p>
                                        <p class="text-[10px] {{ $isWeekend ? 'text-slate-400' : 'text-slate-500' }} font-sans font-semibold">{{ $day['day_name'] }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- Scheduled Hours -->
                            <td class="py-3 px-3 text-center font-mono whitespace-nowrap">
                                @if($day['scheduled_hours'] > 0)
                                    <span class="font-bold text-slate-700">{{ number_format($day['scheduled_hours'], 1) }} س</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <!-- Actual Check-in -->
                            <td class="py-3 px-3 text-center font-mono whitespace-nowrap">
                                @if($day['check_in'])
                                    <span class="font-bold text-slate-800">{{ substr($day['check_in'], 0, 5) }}</span>
                                    @if($day['late_minutes'] > 0)
                                        <span class="block text-[9px] text-rose-600 font-bold font-sans">تأخير {{ $day['late_minutes'] }} د</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <!-- Actual Check-out -->
                            <td class="py-3 px-3 text-center font-mono whitespace-nowrap">
                                @if($day['check_out'])
                                    <span class="font-bold text-slate-800">{{ substr($day['check_out'], 0, 5) }}</span>
                                    @if($day['early_leave_minutes'] > 0)
                                        <span class="block text-[9px] text-amber-600 font-bold font-sans">خروج مبكر {{ $day['early_leave_minutes'] }} د</span>
                                    @endif
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <!-- Actual Worked Hours -->
                            <td class="py-3 px-3 text-center font-mono whitespace-nowrap">
                                @if($day['actual_worked_hours'] > 0)
                                    <span class="font-black text-slate-900 {{ $day['actual_worked_hours'] >= $day['scheduled_hours'] ? 'text-emerald-700' : '' }}">
                                        {{ number_format($day['actual_worked_hours'], 2) }} س
                                    </span>
                                @else
                                    <span class="text-slate-400 font-semibold">0.00 س</span>
                                @endif
                            </td>

                            <!-- Variance (Shortage / Overtime) -->
                            <td class="py-3 px-3 text-center font-mono whitespace-nowrap">
                                @if($day['shortage_hours'] > 0)
                                    <span class="inline-flex items-center gap-1 font-black text-rose-600 bg-rose-100/70 px-2 py-0.5 rounded-lg border border-rose-200">
                                        <i class="fa-solid fa-arrow-down text-[9px]"></i>
                                        -{{ number_format($day['shortage_hours'], 2) }} س
                                    </span>
                                @elseif($day['overtime_hours'] > 0)
                                    <span class="inline-flex items-center gap-1 font-black text-emerald-700 bg-emerald-100/70 px-2 py-0.5 rounded-lg border border-emerald-200">
                                        <i class="fa-solid fa-plus text-[9px]"></i>
                                        +{{ number_format($day['overtime_hours'], 2) }} س
                                    </span>
                                @elseif($day['scheduled_hours'] > 0 && $day['actual_worked_hours'] == $day['scheduled_hours'])
                                    <span class="text-emerald-600 font-bold text-[11px]">مكتمل (0)</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <!-- Status Badge -->
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                @if($day['status_key'] === 'present')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 flex items-center justify-center gap-1">
                                        <i class="fa-solid fa-circle-check text-[9px]"></i>
                                        <span>حاضر ومكتمل</span>
                                    </span>
                                @elseif($day['status_key'] === 'shortage')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-amber-100 text-amber-800 border border-amber-200 flex items-center justify-center gap-1">
                                        <i class="fa-solid fa-triangle-exclamation text-[9px]"></i>
                                        <span>نقص ساعات</span>
                                    </span>
                                @elseif($day['status_key'] === 'absent')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-rose-100 text-rose-800 border border-rose-200 flex items-center justify-center gap-1">
                                        <i class="fa-solid fa-circle-xmark text-[9px]"></i>
                                        <span>غياب كامل</span>
                                    </span>
                                @elseif($day['status_key'] === 'overtime' || $day['status_key'] === 'overtime_weekend')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200 flex items-center justify-center gap-1">
                                        <i class="fa-solid fa-clock text-[9px]"></i>
                                        <span>إضافي</span>
                                    </span>
                                @elseif($day['status_key'] === 'weekend')
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-500 border border-slate-200">
                                        عطلة أسبوعية
                                    </span>
                                @else
                                    <span class="px-2.5 py-1 rounded-full text-[10px] font-bold bg-slate-100 text-slate-400">
                                        يوم قادم
                                    </span>
                                @endif
                            </td>

                            <!-- Reasons & Detailed Explanations -->
                            <td class="py-3 px-3">
                                <div class="space-y-1">
                                    @if(!empty($day['reasons']))
                                        <div class="flex items-center gap-1 flex-wrap">
                                            @foreach($day['reasons'] as $reason)
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold {{ str_contains($reason, 'غياب') ? 'bg-rose-100 text-rose-800' : 'bg-amber-100 text-amber-800' }}">
                                                    {{ $reason }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if(!empty($day['events']))
                                        <div class="flex items-center gap-1 flex-wrap">
                                            @foreach($day['events'] as $event)
                                                <span class="px-2 py-0.5 rounded text-[10px] font-bold bg-purple-100 text-purple-800">
                                                    <i class="fa-solid fa-user-shield text-[9px]"></i> {{ $event }}
                                                </span>
                                            @endforeach
                                        </div>
                                    @endif

                                    @if(empty($day['reasons']) && empty($day['events']) && $day['scheduled_hours'] > 0 && $day['actual_worked_hours'] >= $day['scheduled_hours'])
                                        <span class="text-emerald-700 text-[11px] font-semibold flex items-center gap-1">
                                            <i class="fa-solid fa-check text-emerald-500"></i> دوام ملتزم بالكامل
                                        </span>
                                    @endif
                                </div>
                            </td>

                            <!-- Deductions Amount -->
                            <td class="py-3 px-3 text-center font-mono whitespace-nowrap">
                                @if($day['deductions_amount'] > 0)
                                    <span class="font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-lg border border-rose-200">
                                        -{{ number_format($day['deductions_amount'], 2) }} ر.س
                                    </span>
                                @else
                                    <span class="text-slate-400">0.00</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-slate-900 text-white font-black text-xs border-t-2 border-slate-700">
                        <td colspan="2" class="py-3.5 px-4 text-right">إجمالي حصيلة الشهر</td>
                        <td class="py-3.5 px-3 text-center font-mono">{{ number_format($metrics['total_scheduled_hours'], 1) }} س</td>
                        <td colspan="2"></td>
                        <td class="py-3.5 px-3 text-center font-mono text-emerald-400">{{ number_format($metrics['total_worked_hours'], 2) }} س</td>
                        <td class="py-3.5 px-3 text-center font-mono text-amber-400">
                            @if($metrics['total_shortage_hours'] > 0)
                                -{{ number_format($metrics['total_shortage_hours'], 2) }} س
                            @else
                                0.00
                            @endif
                        </td>
                        <td class="py-3.5 px-3 text-center font-mono text-emerald-400">{{ $metrics['compliance_percentage'] }}%</td>
                        <td class="py-3.5 px-3 text-slate-300">
                            {{ $metrics['absent_days'] }} يوم غياب • {{ $metrics['total_late_minutes'] }} دقيقة تأخير
                        </td>
                        <td class="py-3.5 px-3 text-center font-mono text-rose-300">
                            -{{ number_format($financials['total_deductions'], 2) }} ر.س
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
@endsection
