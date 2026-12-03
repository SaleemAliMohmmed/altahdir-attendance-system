@extends('layouts.admin')

@section('title', 'التقارير وسجلات الحضور الشاملة')

@section('content')
<div class="space-y-6 pb-12">

    <!-- Page Header & Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-black text-slate-800">منظومة التقارير وسجلات الحضور</h2>
            <p class="text-xs text-slate-500 mt-1">إنشاء تقارير مخصصة، تحليل مؤشرات الالتزام، وتصدير البيانات المفلترة إلى PDF و Excel</p>
        </div>

        <div class="flex items-center gap-3 flex-wrap">
            <!-- PDF Customizer & Export Trigger Button -->
            <button type="button" onclick="openPdfModal()" 
                    class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-bold shadow-md shadow-rose-600/20 transition-all">
                <i class="fa-solid fa-file-pdf text-sm"></i>
                <span>تخصيص وتصدير PDF</span>
            </button>

            <!-- Excel Export Button -->
            <a href="{{ route('admin.reports.export', request()->query()) }}" 
               class="inline-flex items-center gap-2 px-5 py-2.5 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-md shadow-emerald-600/20 transition-all">
                <i class="fa-solid fa-file-excel text-sm"></i>
                <span>تحميل Excel (CSV)</span>
            </a>
        </div>
    </div>

    <!-- Navigation Tabs -->
    <div class="flex items-center gap-2 border-b border-slate-200 pb-2">
        <a href="{{ route('admin.reports.monthly-summary', request()->query()) }}" 
           class="px-4 py-2 rounded-xl text-xs font-bold text-slate-600 bg-white border border-slate-200 hover:bg-slate-50 transition-colors flex items-center gap-2">
            <i class="fa-solid fa-calculator text-slate-400"></i>
            <span>التقرير الشهري الختامي والرواتب</span>
        </a>

        <a href="{{ route('admin.reports.index', request()->query()) }}" 
           class="px-4 py-2 rounded-xl text-xs font-black bg-brand-600 text-white shadow-md shadow-brand-600/20 flex items-center gap-2">
            <i class="fa-solid fa-list-check"></i>
            <span>سجل الحركات التفصيلي العام</span>
        </a>
    </div>

    <!-- Advanced Filter Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
        <div class="flex items-center justify-between pb-3 border-b border-slate-100 flex-wrap gap-2">
            <h3 class="text-xs font-bold text-slate-700 flex items-center gap-2">
                <i class="fa-solid fa-filter text-brand-600"></i>
                <span>فلاتر وخيارات بناء التقرير</span>
            </h3>

            <!-- Quick Date Presets -->
            <div class="flex items-center gap-1.5 text-xs flex-wrap">
                <span class="text-slate-400 text-[11px] ml-1">فترات سريعة:</span>
                <a href="{{ route('admin.reports.index', array_merge(request()->except(['date_from', 'date_to']), ['preset' => 'today'])) }}" 
                   class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition-colors {{ ($filters['preset'] ?? '') === 'today' ? 'bg-brand-600 text-white border-brand-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                    اليوم
                </a>
                <a href="{{ route('admin.reports.index', array_merge(request()->except(['date_from', 'date_to']), ['preset' => 'this_week'])) }}" 
                   class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition-colors {{ ($filters['preset'] ?? '') === 'this_week' ? 'bg-brand-600 text-white border-brand-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                    هذا الأسبوع
                </a>
                <a href="{{ route('admin.reports.index', array_merge(request()->except(['date_from', 'date_to']), ['preset' => 'this_month'])) }}" 
                   class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition-colors {{ ($filters['preset'] ?? '') === 'this_month' ? 'bg-brand-600 text-white border-brand-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                    هذا الشهر
                </a>
                <a href="{{ route('admin.reports.index', array_merge(request()->except(['date_from', 'date_to']), ['preset' => 'last_month'])) }}" 
                   class="px-2.5 py-1 rounded-lg border text-[11px] font-bold transition-colors {{ ($filters['preset'] ?? '') === 'last_month' ? 'bg-brand-600 text-white border-brand-600' : 'bg-slate-50 text-slate-600 border-slate-200 hover:bg-slate-100' }}">
                    الشهر السابق
                </a>
            </div>
        </div>

        <form action="{{ route('admin.reports.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-4">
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

            <!-- Employee Dropdown -->
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1.5">الموظف المخصص</label>
                <select name="employee_id" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                    <option value="">كافة الموظفين</option>
                    @foreach($employees as $emp)
                        <option value="{{ $emp->id }}" {{ ($filters['employee_id'] ?? '') == $emp->id ? 'selected' : '' }}>
                            {{ $emp->user?->name ?? $emp->employee_code }} ({{ $emp->employee_code }})
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Department Dropdown -->
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1.5">القسم / الإدارة</label>
                <select name="department" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                    <option value="">كافة الأقسام</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept }}" {{ ($filters['department'] ?? '') == $dept ? 'selected' : '' }}>
                            {{ $dept }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Shift Dropdown -->
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1.5">الوردية</label>
                <select name="shift_id" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                    <option value="">كافة الورديات</option>
                    @foreach($shifts as $shift)
                        <option value="{{ $shift->id }}" {{ ($filters['shift_id'] ?? '') == $shift->id ? 'selected' : '' }}>
                            {{ $shift->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Attendance Status Dropdown -->
            <div>
                <label class="block text-xs font-bold text-slate-600 mb-1.5">حالة الحضور</label>
                <select name="status" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                    <option value="">كافة الحالات</option>
                    @foreach($statuses as $st)
                        <option value="{{ $st->value }}" {{ ($filters['status'] ?? '') == $st->value ? 'selected' : '' }}>
                            {{ $st->label() }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Form Submit Actions (Full Width on Mobile) -->
            <div class="sm:col-span-2 lg:col-span-6 flex items-center justify-end gap-2 pt-3 border-t border-slate-100">
                @if(request()->hasAny(['date_from', 'date_to', 'employee_id', 'department', 'shift_id', 'status', 'preset']))
                    <a href="{{ route('admin.reports.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs font-bold transition-colors">
                        إعادة تعيين الفلاتر
                    </a>
                @endif
                <button type="submit" class="px-6 py-2 bg-slate-800 hover:bg-slate-900 text-white rounded-xl text-xs font-bold transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-magnifying-glass text-xs"></i>
                    <span>تطبيق التصفية واستخراج التقرير</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Summary KPI Cards -->
    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <!-- Total Logs -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between text-slate-400 mb-2">
                <span class="text-[11px] font-bold text-slate-500">إجمالي السجلات</span>
                <i class="fa-solid fa-list-check text-slate-400"></i>
            </div>
            <p class="text-2xl font-black text-slate-800 font-mono">{{ number_format($totalRecords) }}</p>
        </div>

        <!-- Present On Time -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between text-emerald-500 mb-2">
                <span class="text-[11px] font-bold text-emerald-700">حاضر بالموعد</span>
                <i class="fa-solid fa-user-check"></i>
            </div>
            <p class="text-2xl font-black text-emerald-600 font-mono">{{ number_format($presentOnTimeCount) }}</p>
            <p class="text-[10px] text-slate-400 mt-1">نسبة الالتزام: <strong class="text-emerald-700 font-mono">{{ $onTimeRate }}%</strong></p>
        </div>

        <!-- Late Count -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between text-amber-500 mb-2">
                <span class="text-[11px] font-bold text-amber-700">حالات التأخير</span>
                <i class="fa-solid fa-clock-rotate-left"></i>
            </div>
            <p class="text-2xl font-black text-amber-600 font-mono">{{ number_format($lateCount) }}</p>
            <p class="text-[10px] text-slate-400 mt-1">مجموع: <strong class="text-amber-700 font-mono">{{ $totalLateMinutes }} دقيقة</strong></p>
        </div>

        <!-- Absent Count -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between text-rose-500 mb-2">
                <span class="text-[11px] font-bold text-rose-700">حالات الغياب</span>
                <i class="fa-solid fa-user-xmark"></i>
            </div>
            <p class="text-2xl font-black text-rose-600 font-mono">{{ number_format($absentCount) }}</p>
        </div>

        <!-- Worked Hours -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between text-blue-500 mb-2">
                <span class="text-[11px] font-bold text-blue-700">ساعات العمل</span>
                <i class="fa-solid fa-business-time"></i>
            </div>
            <p class="text-2xl font-black text-blue-600 font-mono">{{ number_format($totalWorkedHours, 1) }} <span class="text-xs font-sans">س</span></p>
        </div>

        <!-- Total Deductions -->
        <div class="bg-white p-4 rounded-2xl border border-slate-200 shadow-sm flex flex-col justify-between">
            <div class="flex items-center justify-between text-rose-500 mb-2">
                <span class="text-[11px] font-bold text-rose-700">إجمالي الخصومات</span>
                <i class="fa-solid fa-circle-minus"></i>
            </div>
            <p class="text-2xl font-black text-rose-600 font-mono">{{ number_format($totalDeductions, 2) }} <span class="text-[10px] font-sans">ر.س</span></p>
        </div>
    </div>

    <!-- Data Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="p-5 border-b border-slate-100 flex items-center justify-between flex-wrap gap-3">
            <div class="flex items-center gap-3">
                <span class="text-xs font-bold text-slate-700">نتائج البحث:</span>
                <span class="font-mono text-xs font-extrabold px-2.5 py-0.5 rounded-lg bg-slate-100 text-slate-700">
                    {{ $attendances->total() }} سجل
                </span>
            </div>
            <div class="flex items-center gap-2">
                <button type="button" onclick="openPdfModal()" class="text-xs font-bold text-rose-600 hover:text-rose-700 flex items-center gap-1.5">
                    <i class="fa-solid fa-file-pdf"></i>
                    <span>تصدير النتائج كـ PDF</span>
                </button>
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse text-xs">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 font-bold">
                        <th class="py-3 px-4">التاريخ واليوم</th>
                        <th class="py-3 px-4">الموظف</th>
                        <th class="py-3 px-4">القسم</th>
                        <th class="py-3 px-4">الوردية</th>
                        <th class="py-3 px-4">وقت الحضور</th>
                        <th class="py-3 px-4">وقت الانصراف</th>
                        <th class="py-3 px-4">ساعات العمل</th>
                        <th class="py-3 px-4">الحالة</th>
                        <th class="py-3 px-4">الخصومات المترتبة</th>
                        <th class="py-3 px-4 text-center">كشف الأحداث</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($attendances as $att)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <!-- Date & Day -->
                            <td class="py-3 px-4 font-mono whitespace-nowrap">
                                <span class="font-bold text-slate-800">{{ $att->date }}</span>
                                <span class="block text-[10px] text-slate-400 font-sans">{{ \Carbon\Carbon::parse($att->date)->translatedFormat('l') }}</span>
                            </td>

                            <!-- Employee Info -->
                            <td class="py-3 px-4">
                                <div class="flex items-center gap-2">
                                    <div class="w-7 h-7 rounded-lg bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-700 font-bold text-[11px] shrink-0">
                                        {{ mb_substr($att->employee?->user?->name ?? 'م', 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-800 whitespace-nowrap">{{ $att->employee?->user?->name ?? 'موظف سابق' }}</p>
                                        <p class="text-[10px] text-brand-700 font-mono font-semibold">{{ $att->employee?->employee_code ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- Department -->
                            <td class="py-3 px-4 text-slate-600 whitespace-nowrap">
                                {{ $att->employee?->department ?? '-' }}
                            </td>

                            <!-- Shift -->
                            <td class="py-3 px-4 text-slate-600 whitespace-nowrap">
                                {{ $att->workSchedule?->name ?? ($att->shift?->name ?? '-') }}
                            </td>

                            <!-- Check-in Time -->
                            <td class="py-3 px-4 font-mono font-bold text-slate-700 whitespace-nowrap">
                                {{ $att->check_in_at ? \Carbon\Carbon::parse($att->check_in_at)->format('h:i A') : '-' }}
                            </td>

                            <!-- Check-out Time -->
                            <td class="py-3 px-4 font-mono text-slate-600 whitespace-nowrap">
                                {{ $att->check_out_at ? \Carbon\Carbon::parse($att->check_out_at)->format('h:i A') : 'لم ينصرف' }}
                            </td>

                            <!-- Worked Hours -->
                            <td class="py-3 px-4 font-mono font-bold text-slate-800 whitespace-nowrap">
                                {{ number_format((float) $att->total_working_hours, 2) }} س
                            </td>

                            <!-- Status Badge -->
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if($att->status->value === 'present')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fa-solid fa-check text-[9px]"></i>
                                        {{ $att->status->label() }}
                                    </span>
                                @elseif($att->status->value === 'late')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i class="fa-solid fa-clock-rotate-left text-[9px]"></i>
                                        {{ $att->status->label() }}
                                    </span>
                                @elseif($att->status->value === 'absent')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-full text-[11px] font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i class="fa-solid fa-xmark text-[9px]"></i>
                                        {{ $att->status->label() }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2 py-0.5 rounded-full text-[11px] font-bold bg-slate-100 text-slate-700">
                                        {{ $att->status->label() }}
                                    </span>
                                @endif
                            </td>

                            <!-- Late Minutes -->
                            <td class="py-3 px-4 whitespace-nowrap">
                                @if($att->late_minutes > 0)
                                    <span class="text-amber-700 font-bold font-mono bg-amber-50 px-2 py-0.5 rounded border border-amber-200">{{ $att->late_minutes }} د</span>
                                @else
                                    <span class="text-slate-400 font-mono">-</span>
                                @endif
                            </td>

                            <!-- Deductions Amount -->
                            <td class="py-3 px-4 whitespace-nowrap">
                                @php $rowDeduction = (float) $att->deductions->sum('amount'); @endphp
                                @if($rowDeduction > 0)
                                    <span class="font-bold text-rose-700 font-mono">{{ number_format($rowDeduction, 2) }} ر.س</span>
                                @else
                                    <span class="text-slate-400 font-mono">-</span>
                                @endif
                            </td>

                            <!-- Detailed Timesheet Link -->
                            <td class="py-3 px-4 text-center whitespace-nowrap">
                                @if($att->employee)
                                    <a href="{{ route('admin.reports.employee-detailed', ['employee' => $att->employee->id, 'date_from' => $filters['date_from'], 'date_to' => $filters['date_to']]) }}"
                                       class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-slate-900 hover:bg-brand-600 text-white font-bold text-[10px] transition-colors" title="عرض سجل وأحداث هذا الموظف">
                                        <i class="fa-solid fa-calendar-day"></i>
                                        <span>كشف الموظف</span>
                                    </a>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="11" class="py-12 text-center text-slate-400">
                                <i class="fa-solid fa-magnifying-glass text-3xl mb-2 block"></i>
                                <span>لا توجد سجلات تطابق الفلاتر المحددة. جرب تغيير التاريخ أو معايير البحث.</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($attendances->hasPages())
            <div class="p-4 border-t border-slate-100 bg-slate-50/60">
                {{ $attendances->links() }}
            </div>
        @endif
    </div>

</div>

<!-- Interactive PDF Customizer Modal -->
<div id="pdf-customizer-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4 overflow-y-auto">
    <div class="bg-white rounded-3xl max-w-2xl w-full p-6 sm:p-8 shadow-2xl space-y-6 my-8 animate-scaleUp">
        
        <!-- Modal Header -->
        <div class="flex items-center justify-between pb-4 border-b border-slate-100">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-2xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg shadow-inner">
                    <i class="fa-solid fa-file-pdf"></i>
                </div>
                <div>
                    <h3 class="text-base font-black text-slate-800">تخصيص وتصدير تقرير PDF</h3>
                    <p class="text-xs text-slate-400 mt-0.5">اختر الأعمدة والتنسيقات والفلاتر التي ترغب بتضمينها في ملف PDF</p>
                </div>
            </div>
            <button type="button" onclick="closePdfModal()" class="p-2 text-slate-400 hover:text-slate-600 hover:bg-slate-100 rounded-xl transition-colors">
                <i class="fa-solid fa-xmark text-base"></i>
            </button>
        </div>

        <!-- Customization Form -->
        <form id="pdf-export-form" action="{{ route('admin.reports.preview-pdf') }}" method="GET" target="_blank" class="space-y-6">
            
            <!-- Hidden inputs to inherit current active filters -->
            <input type="hidden" name="date_from" value="{{ $filters['date_from'] }}">
            <input type="hidden" name="date_to" value="{{ $filters['date_to'] }}">
            <input type="hidden" name="employee_id" value="{{ $filters['employee_id'] ?? '' }}">
            <input type="hidden" name="department" value="{{ $filters['department'] ?? '' }}">
            <input type="hidden" name="shift_id" value="{{ $filters['shift_id'] ?? '' }}">
            <input type="hidden" name="status" value="{{ $filters['status'] ?? '' }}">

            <!-- 1. Report Title & Page Orientation -->
            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div class="sm:col-span-2">
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">عنوان التقرير</label>
                    <input type="text" name="report_title" value="تقرير الحضور والانصراف والالتزام الوظيفي" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 font-semibold focus:outline-none focus:border-rose-500 focus:bg-white">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">اتجاه الصفحة</label>
                    <select name="orientation" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs text-slate-700 font-semibold focus:outline-none focus:border-rose-500 focus:bg-white">
                        <option value="landscape">أفقي (Landscape) - موصى به</option>
                        <option value="portrait">عمودي (Portrait)</option>
                    </select>
                </div>
            </div>

            <!-- 2. Columns Selection Grid -->
            <div>
                <div class="flex items-center justify-between mb-2">
                    <label class="text-xs font-bold text-slate-800">الأعمدة المضمنة في جدول التقرير</label>
                    <div class="flex items-center gap-2 text-[11px]">
                        <button type="button" onclick="toggleAllColumns(true)" class="text-brand-600 font-bold hover:underline">تحديد الكل</button>
                        <span class="text-slate-300">•</span>
                        <button type="button" onclick="toggleAllColumns(false)" class="text-slate-400 hover:underline">إلغاء الكل</button>
                    </div>
                </div>

                <div class="grid grid-cols-2 sm:grid-cols-3 gap-2.5 p-4 rounded-2xl bg-slate-50 border border-slate-200 text-xs">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="col_date" value="1" checked class="col-checkbox rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-slate-700 font-semibold">التاريخ واليوم</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="col_employee" value="1" checked class="col-checkbox rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-slate-700 font-semibold">اسم ورقم الموظف</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="col_dept" value="1" checked class="col-checkbox rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-slate-700 font-semibold">القسم / الإدارة</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="col_job" value="1" checked class="col-checkbox rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-slate-700 font-semibold">المسمى الوظيفي</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="col_shift" value="1" checked class="col-checkbox rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-slate-700 font-semibold">الوردية المحددة</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="col_check_in" value="1" checked class="col-checkbox rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-slate-700 font-semibold">وقت الحضور</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="col_check_out" value="1" checked class="col-checkbox rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-slate-700 font-semibold">وقت الانصراف</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="col_hours" value="1" checked class="col-checkbox rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-slate-700 font-semibold">ساعات العمل</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="col_status" value="1" checked class="col-checkbox rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-slate-700 font-semibold">حالة الحضور</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="col_late" value="1" checked class="col-checkbox rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-slate-700 font-semibold">دقائق التأخير</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="col_deductions" value="1" checked class="col-checkbox rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-slate-700 font-semibold">الخصومات المترتبة</span>
                    </label>

                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="checkbox" name="col_verification" value="1" class="col-checkbox rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-slate-700 font-semibold">وسيلة التحقق</span>
                    </label>
                </div>
            </div>

            <!-- 3. Layout & Section Options -->
            <div>
                <label class="block text-xs font-bold text-slate-800 mb-2">عناصر وتنسيقات التقرير الإضافية</label>
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:bg-slate-100 transition-colors">
                        <input type="checkbox" name="include_header" value="1" checked class="rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-xs font-bold text-slate-700">شعار وترويسة الشركة</span>
                    </label>

                    <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:bg-slate-100 transition-colors">
                        <input type="checkbox" name="include_kpis" value="1" checked class="rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-xs font-bold text-slate-700">ملخص المؤشرات (KPIs)</span>
                    </label>

                    <label class="flex items-center gap-2.5 p-3 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer hover:bg-slate-100 transition-colors">
                        <input type="checkbox" name="include_signatures" value="1" checked class="rounded text-rose-600 focus:ring-rose-500">
                        <span class="text-xs font-bold text-slate-700">خانات الاعتماد والتوقيع</span>
                    </label>
                </div>
            </div>

            <!-- Modal Action Buttons -->
            <div class="flex flex-col sm:flex-row items-center justify-end gap-3 pt-4 border-t border-slate-100">
                <button type="button" onclick="closePdfModal()" class="w-full sm:w-auto px-5 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                    إلغاء
                </button>

                <!-- Preview PDF Button -->
                <button type="submit" onclick="setPdfAction('preview')" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-xs shadow-md shadow-slate-800/20 transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-eye"></i>
                    <span>معاينة الـ PDF في المتصفح</span>
                </button>

                <!-- Direct Export PDF Button -->
                <button type="submit" onclick="setPdfAction('export')" class="w-full sm:w-auto px-6 py-2.5 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-md shadow-rose-600/20 transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-file-arrow-down"></i>
                    <span>تصدير وتحميل PDF فوراً</span>
                </button>
            </div>

        </form>

    </div>
</div>
@endsection

@push('scripts')
<script>
function openPdfModal() {
    document.getElementById('pdf-customizer-modal').classList.remove('hidden');
}

function closePdfModal() {
    document.getElementById('pdf-customizer-modal').classList.add('hidden');
}

function toggleAllColumns(checked) {
    document.querySelectorAll('.col-checkbox').forEach(cb => cb.checked = checked);
}

function setPdfAction(action) {
    const form = document.getElementById('pdf-export-form');
    if (action === 'export') {
        form.action = "{{ route('admin.reports.pdf') }}";
        // Remove existing auto_print if any
        let existing = form.querySelector('input[name="auto_print"]');
        if (!existing) {
            let input = document.createElement('input');
            input.type = 'hidden';
            input.name = 'auto_print';
            input.value = '1';
            form.appendChild(input);
        }
    } else {
        form.action = "{{ route('admin.reports.preview-pdf') }}";
        let existing = form.querySelector('input[name="auto_print"]');
        if (existing) existing.remove();
    }
}
</script>
@endpush
