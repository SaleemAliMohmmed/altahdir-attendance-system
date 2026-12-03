@extends('layouts.admin')

@section('title', 'التقرير الشهري الختامي لمسير الساعات والرواتب')

@section('content')
<div class="space-y-6 pb-12">

    <!-- Header & Action Bar -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center gap-2">
                <span class="px-2.5 py-0.5 rounded-full text-[10px] font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">التقرير الختامي للإدارة والمالية</span>
                <span class="text-xs text-slate-400">• للفترة من {{ $periodStart }} إلى {{ $periodEnd }}</span>
            </div>
            <h2 class="text-2xl font-black text-slate-900 mt-1">التقرير الشهري الختامي (مسير الساعات والرواتب)</h2>
            <p class="text-xs text-slate-500 mt-0.5">مطابقة ساعات الدوام الفعلية مقابل المستهدفة، رصد ساعات العجز والإضافي، واحتساب الرواتب المستحقة الصافية</p>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            <!-- Printable / PDF View -->
            <a href="{{ route('admin.reports.monthly-summary.pdf', request()->query()) }}" target="_blank"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md shadow-rose-600/20 transition-all">
                <i class="fa-solid fa-file-pdf text-sm"></i>
                <span>تصدير وطباعة PDF</span>
            </a>

            <!-- Excel Export -->
            <a href="{{ route('admin.reports.monthly-summary.export', request()->query()) }}"
               class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-600/20 transition-all">
                <i class="fa-solid fa-file-excel text-sm"></i>
                <span>تصدير Excel (CSV)</span>
            </a>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
        <a href="{{ route('admin.reports.monthly-summary', request()->query()) }}" 
           class="px-4 py-2 rounded-xl text-xs font-black bg-brand-600 text-white shadow-md shadow-brand-600/20 flex items-center gap-2">
            <i class="fa-solid fa-calculator"></i>
            <span>التقرير الشهري الختامي والرواتب</span>
        </a>

        <a href="{{ route('admin.reports.index', request()->query()) }}" 
           class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition-colors flex items-center gap-2">
            <i class="fa-solid fa-list-check"></i>
            <span>سجل الحركات التفصيلي العام</span>
        </a>
    </div>

    <!-- Filter Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 flex-wrap gap-2">
            <h3 class="text-xs font-bold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-filter text-brand-600"></i>
                <span>فلاتر واختيار فترة التقرير الختامي</span>
            </h3>

            <!-- Quick Presets -->
            <div class="flex items-center gap-1.5 text-xs flex-wrap">
                <span class="text-slate-400 text-[11px] ml-1">فترات سريعة:</span>
                <a href="{{ route('admin.reports.monthly-summary', array_merge(request()->except(['date_from', 'date_to']), ['preset' => 'this_month'])) }}" 
                   class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition-colors {{ ($filters['preset'] ?? '') === 'this_month' || empty($filters['preset']) ? 'bg-brand-600 text-white border-brand-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                    الشهر الحالي
                </a>
                <a href="{{ route('admin.reports.monthly-summary', array_merge(request()->except(['date_from', 'date_to']), ['preset' => 'last_month'])) }}" 
                   class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition-colors {{ ($filters['preset'] ?? '') === 'last_month' ? 'bg-brand-600 text-white border-brand-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                    الشهر السابق
                </a>
            </div>
        </div>

        <form action="{{ route('admin.reports.monthly-summary') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
            <!-- Date From -->
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1.5">من تاريخ</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] }}" 
                       class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white font-mono">
            </div>

            <!-- Date To -->
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1.5">إلى تاريخ</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] }}" 
                       class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white font-mono">
            </div>

            <!-- Department Dropdown -->
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1.5">القسم / الإدارة</label>
                <select name="department" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                    <option value="">كافة الأقسام</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept }}" {{ ($filters['department'] ?? '') == $dept ? 'selected' : '' }}>{{ $dept }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Work Schedule Dropdown -->
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1.5">جدول الدوام</label>
                <select name="work_schedule_id" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                    <option value="">كافة الجداول</option>
                    @foreach($workSchedules as $sch)
                        <option value="{{ $sch->id }}" {{ ($filters['work_schedule_id'] ?? '') == $sch->id ? 'selected' : '' }}>{{ $sch->name }}</option>
                    @endforeach
                </select>
            </div>

            <!-- Search & Submit -->
            <div class="flex items-end gap-2">
                <div class="flex-1">
                    <label class="block text-xs font-bold text-slate-600 mb-1.5">بحث بالاسم / الكود</label>
                    <input type="text" name="search" value="{{ $filters['search'] ?? '' }}" placeholder="ابحث باسم الموظف..." 
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white">
                </div>
                <button type="submit" class="px-4 py-2 rounded-xl bg-slate-900 hover:bg-slate-800 text-white text-xs font-bold h-[38px] transition-colors flex items-center gap-1.5 shrink-0">
                    <i class="fa-solid fa-magnifying-glass"></i>
                    <span>تطبيق</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Company Key Metrics Grid -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <!-- 1. Total Employees & Compliance -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden group hover:border-brand-500 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-500">إجمالي الموظفين المشمولين</p>
                    <p class="text-2xl font-black text-slate-800 mt-1">{{ $companyTotals['total_employees'] }} <span class="text-xs font-normal text-slate-400">موظف</span></p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-brand-50 border border-brand-100 flex items-center justify-center text-brand-600 text-lg">
                    <i class="fa-solid fa-users-gear"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-2">
                <span class="text-[11px] font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-md">
                    {{ $companyTotals['overall_compliance'] }}% نسبة الالتزام العامة
                </span>
            </div>
        </div>

        <!-- 2. Target vs Actual Hours -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden group hover:border-blue-500 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-500">الساعات المنجزة / المستهدفة</p>
                    <p class="text-2xl font-black text-blue-700 mt-1 font-mono">{{ number_format($companyTotals['total_worked_hours'], 0) }} <span class="text-xs font-normal text-slate-400 font-sans">/ {{ number_format($companyTotals['total_scheduled_hours'], 0) }} س</span></p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-blue-50 border border-blue-100 flex items-center justify-center text-blue-600 text-lg">
                    <i class="fa-solid fa-business-time"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-2">
                <span class="text-[11px] font-bold text-blue-600 bg-blue-50 px-2 py-0.5 rounded-md">
                    +{{ number_format($companyTotals['total_overtime_hours'], 1) }} س إضافي
                </span>
            </div>
        </div>

        <!-- 3. Shortage Hours (Hours Deficit) -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden group hover:border-amber-500 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-500">إجمالي الساعات الناقصة</p>
                    <p class="text-2xl font-black text-amber-600 mt-1 font-mono">- {{ number_format($companyTotals['total_shortage_hours'], 1) }} <span class="text-xs font-normal text-slate-400 font-sans">ساعة</span></p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-amber-50 border border-amber-100 flex items-center justify-center text-amber-600 text-lg">
                    <i class="fa-solid fa-clock-rotate-left"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-2 text-[11px] text-slate-500">
                <span>{{ $companyTotals['total_absent_days'] }} يوم غياب</span>
                <span>•</span>
                <span>{{ $companyTotals['total_late_minutes'] }} دقيقة تأخير</span>
            </div>
        </div>

        <!-- 4. Total Deductions -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm relative overflow-hidden group hover:border-rose-500 transition-colors">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-500">إجمالي الخصومات والجزاءات</p>
                    <p class="text-2xl font-black text-rose-600 mt-1 font-mono">{{ number_format($companyTotals['total_deductions'], 2) }} <span class="text-xs font-normal text-slate-400 font-sans">ر.س</span></p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-rose-50 border border-rose-100 flex items-center justify-center text-rose-600 text-lg">
                    <i class="fa-solid fa-file-invoice-dollar"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-2">
                <span class="text-[11px] font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-md">
                    خصومات غياب وتأخيرات
                </span>
            </div>
        </div>

        <!-- 5. Total Net Payable Salaries -->
        <div class="bg-gradient-to-br from-slate-900 to-navy-900 text-white p-5 rounded-2xl shadow-md relative overflow-hidden">
            <div class="flex items-center justify-between">
                <div>
                    <p class="text-xs font-bold text-slate-300">صافي الرواتب المستحقة</p>
                    <p class="text-2xl font-black text-emerald-400 mt-1 font-mono">{{ number_format($companyTotals['total_net_salaries'], 2) }} <span class="text-xs font-normal text-slate-300 font-sans">ر.س</span></p>
                </div>
                <div class="w-12 h-12 rounded-xl bg-emerald-500/20 border border-emerald-500/30 flex items-center justify-center text-emerald-400 text-lg">
                    <i class="fa-solid fa-sack-dollar"></i>
                </div>
            </div>
            <div class="mt-3 flex items-center gap-2 text-[11px] text-slate-300">
                <span>أساسي: {{ number_format($companyTotals['total_base_salaries'], 2) }} ر.س</span>
            </div>
        </div>
    </div>

    <!-- Main Reconciliation Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex flex-col sm:flex-row sm:items-center justify-between gap-3 bg-slate-50/50">
            <div>
                <h3 class="text-sm font-black text-slate-800 flex items-center gap-2">
                    <i class="fa-solid fa-table-list text-brand-600"></i>
                    <span>جدول المسير والمطابقة الشهرية لكافة الموظفين</span>
                </h3>
                <p class="text-[11px] text-slate-500 mt-0.5">انقر على زر "كشف الأحداث والتفاصيل" لأي موظف لعرض جدول أيامه وتفاصيل أين نقصت ساعاته</p>
            </div>

            <div class="text-xs text-slate-500 font-mono font-bold bg-white px-3 py-1.5 rounded-xl border border-slate-200">
                إجمالي النتائج: {{ $employeesSummary->count() }} موظف
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-100 text-slate-700 font-bold border-b border-slate-200 text-[11px]">
                        <th class="py-3 px-3 text-center w-10">#</th>
                        <th class="py-3 px-3">الموظف والبيانات الوظيفية</th>
                        <th class="py-3 px-3">جدول الدوام</th>
                        <th class="py-3 px-3 text-center">نوع الراتب</th>
                        <th class="py-3 px-3 text-center">الساعات المستهدفة</th>
                        <th class="py-3 px-3 text-center">الساعات المنجزة</th>
                        <th class="py-3 px-3 text-center">الساعات الناقصة</th>
                        <th class="py-3 px-3 text-center">الإضافي</th>
                        <th class="py-3 px-3 text-center">الحضور / الغياب</th>
                        <th class="py-3 px-3 text-center">الراتب الأساسي</th>
                        <th class="py-3 px-3 text-center">الخصومات</th>
                        <th class="py-3 px-3 text-center">صافي الراتب المستحق</th>
                        <th class="py-3 px-3 text-center">كشف الأحداث</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($employeesSummary as $index => $item)
                        @php
                            $emp = $item['employee'];
                            $m = $item['metrics'];
                            $f = $item['financials'];
                            $compliance = $m['compliance_percentage'];
                        @endphp
                        <tr class="hover:bg-slate-50/80 transition-colors {{ $m['total_shortage_hours'] > 10 ? 'bg-amber-50/30' : '' }}">
                            <td class="py-3 px-3 text-center font-mono font-bold text-slate-400">{{ $index + 1 }}</td>
                            
                            <!-- Employee Info -->
                            <td class="py-3 px-3 whitespace-nowrap">
                                <div class="flex items-center gap-2.5">
                                    <div class="w-8 h-8 rounded-lg bg-slate-100 text-slate-700 font-bold text-xs flex items-center justify-center shrink-0 border border-slate-200">
                                        {{ mb_substr($emp->user?->name ?? 'E', 0, 1) }}
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.reports.employee-detailed', ['employee' => $emp->id, 'date_from' => $periodStart, 'date_to' => $periodEnd]) }}" 
                                           class="font-black text-slate-800 hover:text-brand-600 transition-colors flex items-center gap-1">
                                            <span>{{ $emp->user?->name ?? 'غير معروف' }}</span>
                                            <i class="fa-solid fa-arrow-up-right-from-square text-[10px] text-slate-400"></i>
                                        </a>
                                        <p class="text-[10px] text-slate-400 font-mono">{{ $emp->employee_code }} • {{ $emp->department ?? 'عام' }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- Work Schedule -->
                            <td class="py-3 px-3 whitespace-nowrap text-slate-600">
                                <span class="px-2 py-0.5 rounded-md bg-slate-100 text-[11px] font-semibold border border-slate-200">
                                    {{ $emp->workSchedule?->name ?? ($emp->shift?->name ?? 'دوام قياسي') }}
                                </span>
                            </td>

                            <!-- Salary Type -->
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <span class="px-2 py-0.5 rounded-full text-[10px] font-bold {{ $f['salary_type_raw'] === 'hourly' ? 'bg-indigo-100 text-indigo-800' : 'bg-slate-100 text-slate-700' }}">
                                    {{ $f['salary_type'] }}
                                </span>
                            </td>

                            <!-- Target Scheduled Hours -->
                            <td class="py-3 px-3 text-center font-mono font-bold text-slate-700 whitespace-nowrap">
                                {{ number_format($m['total_scheduled_hours'], 1) }} س
                            </td>

                            <!-- Actual Worked Hours + Progress Bar -->
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <span class="font-mono font-black {{ $m['total_worked_hours'] >= $m['total_scheduled_hours'] ? 'text-emerald-700' : 'text-slate-800' }}">
                                    {{ number_format($m['total_worked_hours'], 1) }} س
                                </span>
                                <div class="w-20 bg-slate-200 h-1.5 rounded-full mx-auto mt-1 overflow-hidden" title="نسبة الإنجاز: {{ $compliance }}%">
                                    <div class="h-full rounded-full {{ $compliance >= 95 ? 'bg-emerald-500' : ($compliance >= 75 ? 'bg-amber-500' : 'bg-rose-500') }}" 
                                         style="width: {{ min(100, $compliance) }}%"></div>
                                </div>
                                <span class="text-[9px] text-slate-400 font-mono">{{ $compliance }}%</span>
                            </td>

                            <!-- Shortage Hours -->
                            <td class="py-3 px-3 text-center font-mono whitespace-nowrap">
                                @if($m['total_shortage_hours'] > 0)
                                    <span class="inline-flex items-center gap-1 font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-lg border border-rose-200">
                                        <i class="fa-solid fa-arrow-down text-[9px]"></i>
                                        -{{ number_format($m['total_shortage_hours'], 1) }} س
                                    </span>
                                @else
                                    <span class="text-slate-400 font-semibold">0.0 س</span>
                                @endif
                            </td>

                            <!-- Overtime Hours -->
                            <td class="py-3 px-3 text-center font-mono whitespace-nowrap">
                                @if($m['total_overtime_hours'] > 0)
                                    <span class="inline-flex items-center gap-1 font-bold text-emerald-600 bg-emerald-50 px-2 py-0.5 rounded-lg border border-emerald-200">
                                        <i class="fa-solid fa-plus text-[9px]"></i>
                                        +{{ number_format($m['total_overtime_hours'], 1) }} س
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <!-- Attendance Breakdown -->
                            <td class="py-3 px-3 text-center whitespace-nowrap text-[11px]">
                                <div class="flex items-center justify-center gap-1.5 font-mono">
                                    <span class="text-emerald-700 font-bold" title="أيام الحضور">{{ $m['attended_days'] }}ح</span>
                                    <span class="text-slate-300">/</span>
                                    <span class="text-rose-600 font-bold" title="أيام الغياب">{{ $m['absent_days'] }}غ</span>
                                    @if($m['total_late_minutes'] > 0)
                                        <span class="text-slate-300">/</span>
                                        <span class="text-amber-600 font-bold" title="دقائق التأخير">{{ $m['total_late_minutes'] }}د تأخير</span>
                                    @endif
                                </div>
                            </td>

                            <!-- Base Salary -->
                            <td class="py-3 px-3 text-center font-mono font-semibold text-slate-700 whitespace-nowrap">
                                {{ number_format($f['base_salary'], 2) }}
                            </td>

                            <!-- Deductions -->
                            <td class="py-3 px-3 text-center font-mono font-bold whitespace-nowrap {{ $f['total_deductions'] > 0 ? 'text-rose-600' : 'text-slate-400' }}">
                                {{ $f['total_deductions'] > 0 ? '- ' . number_format($f['total_deductions'], 2) : '0.00' }}
                            </td>

                            <!-- Payable Net Salary -->
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <span class="px-2.5 py-1 rounded-xl bg-emerald-50 border border-emerald-200 font-mono font-black text-emerald-700 text-xs shadow-sm">
                                    {{ number_format($f['net_salary'], 2) }} ر.س
                                </span>
                            </td>

                            <!-- Actions: Detailed Timesheet Trigger -->
                            <td class="py-3 px-3 text-center whitespace-nowrap">
                                <a href="{{ route('admin.reports.employee-detailed', ['employee' => $emp->id, 'date_from' => $periodStart, 'date_to' => $periodEnd]) }}"
                                   class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-xl bg-slate-900 hover:bg-brand-600 text-white font-bold text-[11px] shadow-sm transition-all">
                                    <i class="fa-solid fa-calendar-day text-xs"></i>
                                    <span>كشف الأحداث والتفاصيل</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="13" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-users-slash text-3xl mb-2 text-slate-300 block"></i>
                                <p class="text-xs font-bold text-slate-600">لا توجد بيانات موظفين مطابقة للفترة والمعايير المحددة</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
                @if($employeesSummary->isNotEmpty())
                    <tfoot>
                        <tr class="bg-slate-900 text-white font-black text-xs border-t-2 border-slate-700">
                            <td colspan="4" class="py-3.5 px-4 text-right font-black">
                                الإجمالي العام لـ ({{ $companyTotals['total_employees'] }}) موظف
                            </td>
                            <td class="py-3.5 px-3 text-center font-mono">{{ number_format($companyTotals['total_scheduled_hours'], 1) }} س</td>
                            <td class="py-3.5 px-3 text-center font-mono text-emerald-400">{{ number_format($companyTotals['total_worked_hours'], 1) }} س</td>
                            <td class="py-3.5 px-3 text-center font-mono text-amber-400">-{{ number_format($companyTotals['total_shortage_hours'], 1) }} س</td>
                            <td class="py-3.5 px-3 text-center font-mono text-emerald-400">+{{ number_format($companyTotals['total_overtime_hours'], 1) }} س</td>
                            <td class="py-3.5 px-3 text-center font-mono">{{ $companyTotals['total_absent_days'] }} غياب</td>
                            <td class="py-3.5 px-3 text-center font-mono">{{ number_format($companyTotals['total_base_salaries'], 2) }}</td>
                            <td class="py-3.5 px-3 text-center font-mono text-rose-300">-{{ number_format($companyTotals['total_deductions'], 2) }}</td>
                            <td class="py-3.5 px-3 text-center font-mono text-emerald-400 text-sm">{{ number_format($companyTotals['total_net_salaries'], 2) }} ر.س</td>
                            <td></td>
                        </tr>
                    </tfoot>
                @endif
            </table>
        </div>
    </div>
</div>
@endsection
