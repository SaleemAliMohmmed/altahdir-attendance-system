@extends('layouts.admin')

@section('title', 'سجلات التحضير اليومية')

@section('content')
<div class="space-y-6" x-data="attendanceManager()">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-black text-slate-800">سجلات الحضور والانصراف</h2>
            <p class="text-xs text-slate-500 mt-1">متابعة دقيقة لعمليات الحضور، البصمة الحيوية، والتحضير اليدوي الإداري الموثق</p>
        </div>
        <div>
            <button type="button" 
                    @click="openCreateModal()"
                    class="bg-gradient-to-r from-brand-600 to-emerald-600 hover:from-brand-700 hover:to-emerald-700 text-white font-bold py-2.5 px-5 rounded-xl text-xs shadow-sm hover:shadow transition-all flex items-center gap-2">
                <i class="fa-solid fa-user-clock text-sm"></i>
                <span>تسجيل تحضير يدوي جديد</span>
            </button>
        </div>
    </div>

    <!-- Filter Bar -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <form action="{{ route('admin.attendances.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3.5">
            <!-- Date Filter -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">تاريخ التحضير</label>
                <input type="date" name="date" value="{{ $selectedDate }}" 
                       class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white">
            </div>

            <!-- Shift / Schedule Filter -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">جدول الدوام / الوردية</label>
                <select name="work_schedule_id" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                    <option value="">جميع الجداول والورديات</option>
                    @foreach($workSchedules as $sch)
                        <option value="{{ $sch->id }}" {{ request('work_schedule_id') == $sch->id ? 'selected' : '' }}>
                            {{ $sch->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Status Filter -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">حالة الحضور</label>
                <select name="status" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                    <option value="">جميع الحالات</option>
                    <option value="present" {{ request('status') == 'present' ? 'selected' : '' }}>حاضر</option>
                    <option value="late" {{ request('status') == 'late' ? 'selected' : '' }}>متأخر</option>
                    <option value="absent" {{ request('status') == 'absent' ? 'selected' : '' }}>غائب</option>
                    <option value="half_day" {{ request('status') == 'half_day' ? 'selected' : '' }}>نصف يوم</option>
                    <option value="on_leave" {{ request('status') == 'on_leave' ? 'selected' : '' }}>في إجازة</option>
                </select>
            </div>

            <!-- Verification Method Filter -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">وسيلة التحضير</label>
                <select name="verification_method" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                    <option value="">جميع الوسائل</option>
                    <option value="biometric" {{ request('verification_method') == 'biometric' ? 'selected' : '' }}>بصمة حيوية</option>
                    <option value="manual" {{ request('verification_method') == 'manual' ? 'selected' : '' }}>يدوي (من الإدارة)</option>
                    <option value="pin" {{ request('verification_method') == 'pin' ? 'selected' : '' }}>رمز سري (PIN)</option>
                    <option value="button" {{ request('verification_method') == 'button' ? 'selected' : '' }}>زر التطبيق</option>
                </select>
            </div>

            <!-- Employee Search -->
            <div>
                <label class="block text-[11px] font-bold text-slate-500 mb-1">الموظف</label>
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="اسم أو كود الموظف..." 
                       class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white">
            </div>

            <!-- Submit Button -->
            <div class="flex items-end gap-2">
                <button type="submit" class="flex-1 bg-slate-800 hover:bg-slate-900 text-white font-bold py-2.5 px-4 rounded-xl text-xs transition-colors flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-filter text-xs"></i>
                    <span>تصفية</span>
                </button>
                @if(request()->hasAny(['work_schedule_id', 'status', 'verification_method', 'search']) || $selectedDate !== date('Y-m-d'))
                    <a href="{{ route('admin.attendances.index') }}" class="p-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs transition-colors" title="إعادة تعيين لليوم">
                        <i class="fa-solid fa-rotate-left"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Daily Summary Stat Pills -->
    <div class="grid grid-cols-2 sm:grid-cols-5 gap-4">
        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-500">الحاضرون</p>
                <p class="text-xl font-black text-emerald-600">{{ $summary['present'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-check"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-500">حالات التأخير</p>
                <p class="text-xl font-black text-amber-500">{{ $summary['late'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-clock"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-500">الغائبون</p>
                <p class="text-xl font-black text-rose-500">{{ $summary['absent'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-xmark"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-purple-200 bg-purple-50/30 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-purple-700">تحضير يدوي إداري</p>
                <p class="text-xl font-black text-purple-700">{{ $summary['manual'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-purple-100 text-purple-700 flex items-center justify-center text-lg">
                <i class="fa-solid fa-shield-halved"></i>
            </div>
        </div>

        <div class="bg-white p-4 rounded-xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-500">إجمالي السجلات</p>
                <p class="text-xl font-black text-slate-700">{{ $summary['total'] }}</p>
            </div>
            <div class="w-10 h-10 rounded-xl bg-slate-100 text-slate-600 flex items-center justify-center text-lg">
                <i class="fa-solid fa-clipboard-list"></i>
            </div>
        </div>
    </div>

    <!-- Attendance Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs font-bold">
                        <th class="py-3.5 px-5">الموظف</th>
                        <th class="py-3.5 px-4">الجدول / الفترة</th>
                        <th class="py-3.5 px-4">تسجيل الحضور</th>
                        <th class="py-3.5 px-4">تسجيل الانصراف</th>
                        <th class="py-3.5 px-4">الحالة</th>
                        <th class="py-3.5 px-4">التأخير</th>
                        <th class="py-3.5 px-4">ساعات العمل</th>
                        <th class="py-3.5 px-5">التحقق والتوثيق</th>
                        <th class="py-3.5 px-5 text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($attendances as $attendance)
                        @php
                            $isManual = ($attendance->verification_method?->value === 'manual') || $attendance->admin_override;
                            $hasNoCheckOut = empty($attendance->check_out_at) && in_array($attendance->status?->value, ['present', 'late', 'half_day']);
                            $checkInFormatted = $attendance->check_in_at ? \Carbon\Carbon::parse($attendance->check_in_at)->format('H:i') : '';
                            $checkOutFormatted = $attendance->check_out_at ? \Carbon\Carbon::parse($attendance->check_out_at)->format('H:i') : '';
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors {{ $isManual ? 'bg-purple-50/15' : '' }}">
                            <!-- Employee -->
                            <td class="py-4 px-5">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-700 font-bold text-xs shrink-0">
                                        {{ mb_substr($attendance->employee?->user?->name ?? 'م', 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-800">{{ $attendance->employee?->user?->name ?? 'موظف محذوف' }}</p>
                                        <p class="text-xs text-slate-400 font-mono">{{ $attendance->employee?->employee_code ?? '-' }}</p>
                                    </div>
                                </div>
                            </td>

                            <!-- Shift / Schedule -->
                            <td class="py-4 px-4 text-xs">
                                <span class="font-semibold text-slate-700 block">{{ $attendance->shiftPeriod?->name ?? $attendance->employee?->workSchedule?->name ?? '-' }}</span>
                                @if($attendance->shiftPeriod)
                                    <span class="text-[10px] text-slate-400 font-mono">
                                        {{ substr($attendance->shiftPeriod->start_time, 0, 5) }} - {{ substr($attendance->shiftPeriod->end_time, 0, 5) }}
                                    </span>
                                @endif
                            </td>

                            <!-- Check-in Time -->
                            <td class="py-4 px-4 text-xs font-mono font-bold text-slate-700">
                                @if($attendance->check_in_at)
                                    <span class="inline-flex items-center gap-1">
                                        <i class="fa-regular fa-clock text-[10px] text-emerald-500"></i>
                                        {{ \Carbon\Carbon::parse($attendance->check_in_at)->format('h:i A') }}
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <!-- Check-out Time -->
                            <td class="py-4 px-4 text-xs font-mono text-slate-700">
                                @if($attendance->check_out_at)
                                    <span class="inline-flex items-center gap-1 font-bold">
                                        <i class="fa-regular fa-clock text-[10px] text-slate-400"></i>
                                        {{ \Carbon\Carbon::parse($attendance->check_out_at)->format('h:i A') }}
                                    </span>
                                @elseif(in_array($attendance->status?->value, ['present', 'late']))
                                    <span class="inline-flex items-center gap-1 text-amber-600 font-medium text-[11px] bg-amber-50 px-2 py-0.5 rounded-md border border-amber-200">
                                        <span class="w-1.5 h-1.5 rounded-full bg-amber-500 animate-pulse"></span>
                                        جارٍ العمل
                                    </span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <!-- Status Badge -->
                            <td class="py-4 px-4">
                                @if($attendance->status?->value === 'present')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fa-solid fa-check text-[10px]"></i>
                                        {{ $attendance->status->label() }}
                                    </span>
                                @elseif($attendance->status?->value === 'late')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i class="fa-solid fa-clock text-[10px]"></i>
                                        {{ $attendance->status->label() }}
                                    </span>
                                @elseif($attendance->status?->value === 'absent')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <i class="fa-solid fa-xmark text-[10px]"></i>
                                        {{ $attendance->status->label() }}
                                    </span>
                                @elseif($attendance->status?->value === 'on_leave')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                        <i class="fa-solid fa-calendar-day text-[10px]"></i>
                                        {{ $attendance->status->label() }}
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-700">
                                        {{ $attendance->status?->label() ?? '-' }}
                                    </span>
                                @endif
                            </td>

                            <!-- Late Minutes -->
                            <td class="py-4 px-4 text-xs">
                                @if($attendance->late_minutes > 0)
                                    <span class="font-bold text-amber-600 font-mono">{{ $attendance->late_minutes }} دقيقة</span>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <!-- Working Hours -->
                            <td class="py-4 px-4 text-xs font-mono font-semibold text-slate-800">
                                {{ $attendance->total_working_hours > 0 ? number_format((float) $attendance->total_working_hours, 2) . ' س' : '-' }}
                            </td>

                            <!-- Verification Method & Admin Override Badge -->
                            <td class="py-4 px-5 text-xs">
                                @if($isManual)
                                    <div class="relative group inline-block">
                                        <span class="inline-flex items-center gap-1.5 bg-purple-100 text-purple-800 border border-purple-200 px-2.5 py-1 rounded-lg text-xs font-bold cursor-help shadow-xs">
                                            <i class="fa-solid fa-shield-halved text-purple-600"></i>
                                            <span>يدوي (الإدارة)</span>
                                            <i class="fa-solid fa-circle-info text-[10px] text-purple-500"></i>
                                        </span>
                                        @if($attendance->admin_notes)
                                            <div class="absolute z-20 hidden group-hover:block bottom-full mb-2 right-0 w-64 p-2.5 bg-slate-900 text-white text-[11px] rounded-xl shadow-xl border border-slate-700 leading-relaxed text-right">
                                                <div class="font-bold text-purple-300 mb-1 flex items-center gap-1">
                                                    <i class="fa-solid fa-user-shield"></i>
                                                    <span>توثيق الإدارة:</span>
                                                </div>
                                                <p class="whitespace-pre-line text-slate-200 font-mono text-[10px]">{{ $attendance->admin_notes }}</p>
                                            </div>
                                        @endif
                                    </div>
                                @elseif($attendance->verification_method?->value === 'biometric')
                                    <span class="inline-flex items-center gap-1 bg-emerald-50 text-emerald-800 border border-emerald-200 px-2 py-1 rounded-md text-[11px] font-medium">
                                        <i class="fa-solid fa-fingerprint text-emerald-600"></i>
                                        <span>بصمة حيوية</span>
                                    </span>
                                @elseif($attendance->verification_method?->value === 'pin')
                                    <span class="inline-flex items-center gap-1 bg-blue-50 text-blue-800 border border-blue-200 px-2 py-1 rounded-md text-[11px] font-medium">
                                        <i class="fa-solid fa-key text-blue-600"></i>
                                        <span>رمز PIN</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1 bg-slate-100 text-slate-700 px-2 py-1 rounded-md text-[11px] font-medium">
                                        <i class="fa-solid fa-mobile-screen-button text-slate-500"></i>
                                        <span>{{ $attendance->verification_method?->label() ?? 'تطبيق الجوال' }}</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Actions Column -->
                            <td class="py-4 px-5 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    @if($hasNoCheckOut)
                                        <button type="button"
                                                @click="openCheckOutModal({{ $attendance->id }}, '{{ addslashes($attendance->employee?->user?->name ?? 'الموظف') }}', '{{ $checkInFormatted }}')"
                                                class="px-2.5 py-1.5 bg-amber-500 hover:bg-amber-600 text-white rounded-lg text-xs font-bold transition-all shadow-xs flex items-center gap-1"
                                                title="تسجيل انصراف يدوي للموظف الآن">
                                            <i class="fa-solid fa-right-from-bracket"></i>
                                            <span>انصراف</span>
                                        </button>
                                    @endif

                                    <!-- Edit Button -->
                                    <button type="button"
                                            @click="openEditModal({{ $attendance->id }}, '{{ addslashes($attendance->employee?->user?->name ?? 'الموظف') }}', '{{ $checkInFormatted }}', '{{ $checkOutFormatted }}', '{{ $attendance->status?->value ?? 'present' }}', '{{ addslashes($attendance->notes ?? '') }}')"
                                            class="p-1.5 text-slate-500 hover:text-brand-600 hover:bg-brand-50 rounded-lg text-xs transition-colors"
                                            title="تعديل إداري للسجل">
                                        <i class="fa-solid fa-pen-to-square"></i>
                                    </button>

                                    <!-- Delete Button -->
                                    <form action="{{ route('admin.attendances.destroy', $attendance->id) }}" 
                                          method="POST" 
                                          onsubmit="return confirm('هل أنت متأكد من حذف هذا السجل بشكل نهائي؟');" 
                                          class="inline">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" 
                                                class="p-1.5 text-slate-400 hover:text-rose-600 hover:bg-rose-50 rounded-lg text-xs transition-colors"
                                                title="حذف السجل">
                                            <i class="fa-regular fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="py-12 text-center text-slate-400 text-xs">
                                <i class="fa-regular fa-calendar-xmark text-3xl mb-2 block text-slate-300"></i>
                                <p class="font-bold text-slate-600">لا توجد سجلات حضور مسجلة لهذا التاريخ</p>
                                <p class="text-[11px] text-slate-400 mt-1">يمكنك استخدام زر "تسجيل تحضير يدوي جديد" بالأعلى لإضافة حضور أو غياب إداري</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($attendances->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $attendances->links() }}
            </div>
        @endif
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 1: تسجيل تحضير يدوي جديد (New Manual Attendance Modal) -->
    <!-- ========================================================================= -->
    <div x-show="showCreateModal" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
         @keydown.escape.window="showCreateModal = false">
        <div class="bg-white w-full max-w-xl rounded-2xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all"
             @click.away="showCreateModal = false">
            
            <!-- Modal Header -->
            <div class="bg-gradient-to-r from-slate-900 via-slate-800 to-slate-900 text-white p-5 flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-brand-500/20 text-brand-400 flex items-center justify-center text-lg border border-brand-500/30">
                        <i class="fa-solid fa-user-clock"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-base">تسجيل تحضير يدوي من الإدارة</h3>
                        <p class="text-xs text-slate-300">تسجيل حضور أو انصراف مع التوثيق الإداري وحساب الساعات آلياً</p>
                    </div>
                </div>
                <button @click="showCreateModal = false" class="text-slate-400 hover:text-white transition-colors text-lg">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <!-- Modal Form -->
            <form action="{{ route('admin.attendances.manual-store') }}" method="POST" class="p-6 space-y-4">
                @csrf

                <!-- Employee Selection -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">الموظف المعني <span class="text-rose-500">*</span></label>
                    <select name="employee_id" 
                            x-model="form.employee_id" 
                            @change="onEmployeeChange()"
                            required 
                            class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3.5 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white font-bold">
                        <option value="">-- اختر الموظف --</option>
                        @foreach($activeEmployees as $emp)
                            <option value="{{ $emp->id }}" 
                                    data-schedule-name="{{ $emp->workSchedule?->name ?? 'افتراضي' }}"
                                    data-schedule-hours="{{ $emp->work_hours_per_day ?? 8 }}"
                                    data-periods='@json($emp->workSchedule?->periods ?? [])'>
                                {{ $emp->user?->name }} ({{ $emp->employee_code }}) - {{ $emp->department }}
                            </option>
                        @endforeach
                    </select>
                </div>

                <!-- Date & Shift Period -->
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">تاريخ التحضير <span class="text-rose-500">*</span></label>
                        <input type="date" name="date" x-model="form.date" required 
                               class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1.5">فترة الدوام</label>
                        <select name="shift_period_id" x-model="form.shift_period_id" @change="onPeriodChange()"
                                class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                            <option value="">الفترة الافتراضية للجدول</option>
                            <template x-for="p in availablePeriods" :key="p.id">
                                <option :value="p.id" x-text="p.name + ' (' + p.start_time.substring(0,5) + ' - ' + p.end_time.substring(0,5) + ')'"></option>
                            </template>
                        </select>
                    </div>
                </div>

                <!-- Action Type Selection (Radio Pills) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">نوع الإجراء الإداري <span class="text-rose-500">*</span></label>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
                        <label class="border rounded-xl p-2.5 text-center cursor-pointer transition-all text-xs font-bold flex flex-col items-center gap-1"
                               :class="form.action_type === 'check_in_only' ? 'border-brand-500 bg-brand-50 text-brand-700' : 'border-slate-200 hover:bg-slate-50 text-slate-600'">
                            <input type="radio" name="action_type" value="check_in_only" x-model="form.action_type" class="sr-only">
                            <i class="fa-solid fa-right-to-bracket text-sm"></i>
                            <span>حضور فقط</span>
                        </label>

                        <label class="border rounded-xl p-2.5 text-center cursor-pointer transition-all text-xs font-bold flex flex-col items-center gap-1"
                               :class="form.action_type === 'full_day' ? 'border-blue-500 bg-blue-50 text-blue-700' : 'border-slate-200 hover:bg-slate-50 text-slate-600'">
                            <input type="radio" name="action_type" value="full_day" x-model="form.action_type" class="sr-only">
                            <i class="fa-solid fa-clock-rotate-left text-sm"></i>
                            <span>يوم كامل (حضور+انصراف)</span>
                        </label>

                        <label class="border rounded-xl p-2.5 text-center cursor-pointer transition-all text-xs font-bold flex flex-col items-center gap-1"
                               :class="form.action_type === 'absent' ? 'border-rose-500 bg-rose-50 text-rose-700' : 'border-slate-200 hover:bg-slate-50 text-slate-600'">
                            <input type="radio" name="action_type" value="absent" x-model="form.action_type" class="sr-only">
                            <i class="fa-solid fa-user-xmark text-sm"></i>
                            <span>غياب مبرر</span>
                        </label>

                        <label class="border rounded-xl p-2.5 text-center cursor-pointer transition-all text-xs font-bold flex flex-col items-center gap-1"
                               :class="form.action_type === 'on_leave' ? 'border-purple-500 bg-purple-50 text-purple-700' : 'border-slate-200 hover:bg-slate-50 text-slate-600'">
                            <input type="radio" name="action_type" value="on_leave" x-model="form.action_type" class="sr-only">
                            <i class="fa-solid fa-calendar-day text-sm"></i>
                            <span>إجازة / إذن</span>
                        </label>
                    </div>
                </div>

                <!-- Check-in & Check-out Times (Shown for attendance actions) -->
                <div x-show="form.action_type === 'check_in_only' || form.action_type === 'full_day'" 
                     class="grid grid-cols-1 sm:grid-cols-2 gap-3 bg-slate-50 p-3.5 rounded-xl border border-slate-200">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">وقت الحضور <span class="text-rose-500">*</span></label>
                        <input type="time" name="check_in_time" x-model="form.check_in_time" 
                               :required="form.action_type === 'check_in_only' || form.action_type === 'full_day'"
                               class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-xs font-mono font-bold text-slate-800 focus:outline-none focus:border-brand-500">
                    </div>

                    <div x-show="form.action_type === 'full_day'">
                        <label class="block text-xs font-bold text-slate-700 mb-1">وقت الانصراف <span class="text-rose-500">*</span></label>
                        <input type="time" name="check_out_time" x-model="form.check_out_time" 
                               :required="form.action_type === 'full_day'"
                               class="w-full bg-white border border-slate-300 rounded-lg px-3 py-2 text-xs font-mono font-bold text-slate-800 focus:outline-none focus:border-brand-500">
                    </div>
                </div>

                <!-- Reason Selection (Mandatory for Audit Trail) -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">سبب التحضير الإداري <span class="text-rose-500">*</span></label>
                    <select name="reason" x-model="form.reason" required 
                            class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white font-medium">
                        <option value="">-- اختر سبب التحضير --</option>
                        <option value="عطل في جهاز البصمة / هاتف الموظف">عطل في جهاز البصمة / هاتف الموظف</option>
                        <option value="نسيان الموظف تسجيل البصمة في الموعد">نسيان الموظف تسجيل البصمة في الموعد</option>
                        <option value="مهمة عمل وتكليف ميداني خارجي">مهمة عمل وتكليف ميداني خارجي</option>
                        <option value="إذن وتفويض إداري مسبق">إذن وتفويض إداري مسبق</option>
                        <option value="ظرف طارئ مبرر ومقبول من الإدارة">ظرف طارئ مبرر ومقبول من الإدارة</option>
                        <option value="تسجيل بأمر الإدارة العامة">تسجيل بأمر الإدارة العامة</option>
                    </select>
                </div>

                <!-- Additional Notes -->
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ملاحظات إضافية (اختياري)</label>
                    <textarea name="notes" x-model="form.notes" rows="2" 
                              placeholder="أي تفاصيل إضافية للتوثيق..."
                              class="w-full bg-slate-50 border border-slate-300 rounded-xl p-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white"></textarea>
                </div>

                <!-- Modal Actions -->
                <div class="pt-2 flex items-center justify-end gap-3 border-t border-slate-100">
                    <button type="button" @click="showCreateModal = false" 
                            class="px-4 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors">
                        إلغاء
                    </button>
                    <button type="submit" 
                            class="px-5 py-2.5 bg-brand-600 hover:bg-brand-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all flex items-center gap-1.5">
                        <i class="fa-solid fa-check"></i>
                        <span>اعتماد وحفظ السجل</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 2: تسجيل انصراف يدوي سريع (Quick Manual Check-out Modal) -->
    <!-- ========================================================================= -->
    <div x-show="showCheckOutModal" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
         @keydown.escape.window="showCheckOutModal = false">
        <div class="bg-white w-full max-w-md rounded-2xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all"
             @click.away="showCheckOutModal = false">
            
            <div class="bg-slate-900 text-white p-4 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-amber-500/20 text-amber-400 flex items-center justify-center text-sm border border-amber-500/30">
                        <i class="fa-solid fa-right-from-bracket"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-sm">تسجيل انصراف يدوي للموظف</h3>
                        <p class="text-[11px] text-slate-300" x-text="checkOutData.employeeName"></p>
                    </div>
                </div>
                <button @click="showCheckOutModal = false" class="text-slate-400 hover:text-white text-base">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form :action="'{{ url('admin/attendances') }}/' + checkOutData.attendanceId + '/manual-checkout'" method="POST" class="p-5 space-y-4">
                @csrf

                <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 flex items-center justify-between text-xs">
                    <span class="text-slate-500 font-bold">وقت الحضور المسجل:</span>
                    <span class="font-mono font-bold text-emerald-700" x-text="checkOutData.checkInTime"></span>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">وقت الانصراف الفعلي <span class="text-rose-500">*</span></label>
                    <input type="time" name="check_out_time" x-model="checkOutData.checkOutTime" required 
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono font-bold text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">سبب تسجيل الانصراف اليدوي <span class="text-rose-500">*</span></label>
                    <select name="reason" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white">
                        <option value="انتهاء فترة الدوام الرسمي للموظف">انتهاء فترة الدوام الرسمي للموظف</option>
                        <option value="نسيان تسجيل بصمة الانصراف عند الخروج">نسيان تسجيل بصمة الانصراف عند الخروج</option>
                        <option value="خروج مبكر بإذن إداري مسبق">خروج مبكر بإذن إداري مسبق</option>
                        <option value="عطل في هاتف الموظف أو التطبيق">عطل في هاتف الموظف أو التطبيق</option>
                        <option value="مهمة عمل خارجية استمرت لنهاية اليوم">مهمة عمل خارجية استمرت لنهاية اليوم</option>
                    </select>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2.5">
                    <button type="button" @click="showCheckOutModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-bold">
                        إلغاء
                    </button>
                    <button type="submit" class="px-4 py-2 bg-amber-600 hover:bg-amber-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all flex items-center gap-1.5">
                        <i class="fa-solid fa-check"></i>
                        <span>اعتماد الانصراف وحساب الساعات</span>
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- ========================================================================= -->
    <!-- MODAL 3: تعديل إداري لسجل الحضور (Edit Attendance Modal) -->
    <!-- ========================================================================= -->
    <div x-show="showEditModal" 
         x-cloak 
         class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-slate-900/60 backdrop-blur-xs transition-opacity"
         @keydown.escape.window="showEditModal = false">
        <div class="bg-white w-full max-w-lg rounded-2xl shadow-2xl border border-slate-200 overflow-hidden transform transition-all"
             @click.away="showEditModal = false">
            
            <div class="bg-slate-900 text-white p-4 flex items-center justify-between">
                <div class="flex items-center gap-2.5">
                    <div class="w-8 h-8 rounded-lg bg-blue-500/20 text-blue-400 flex items-center justify-center text-sm border border-blue-500/30">
                        <i class="fa-solid fa-pen-to-square"></i>
                    </div>
                    <div>
                        <h3 class="font-bold text-sm">تعديل سجل حضور إدارياً</h3>
                        <p class="text-[11px] text-slate-300" x-text="editData.employeeName"></p>
                    </div>
                </div>
                <button @click="showEditModal = false" class="text-slate-400 hover:text-white text-base">
                    <i class="fa-solid fa-xmark"></i>
                </button>
            </div>

            <form :action="'{{ url('admin/attendances') }}/' + editData.attendanceId + '/manual-update'" method="POST" class="p-5 space-y-4">
                @csrf
                @method('PUT')

                <div class="grid grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">وقت الحضور</label>
                        <input type="time" name="check_in_time" x-model="editData.checkInTime" 
                               class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono font-bold text-slate-800">
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">وقت الانصراف</label>
                        <input type="time" name="check_out_time" x-model="editData.checkOutTime" 
                               class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono font-bold text-slate-800">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">الحالة المعتمَدة <span class="text-rose-500">*</span></label>
                    <select name="status" x-model="editData.status" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800 font-bold">
                        <option value="present">حاضر</option>
                        <option value="late">متأخر</option>
                        <option value="absent">غائب</option>
                        <option value="half_day">نصف يوم</option>
                        <option value="on_leave">في إجازة</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">سبب التعديل الإداري <span class="text-rose-500">*</span></label>
                    <input type="text" name="reason" required placeholder="مثال: تصحيح وقت الانصراف بناءً على إذن المشرف..."
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2 text-xs text-slate-800">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">ملاحظات إضافية</label>
                    <textarea name="notes" x-model="editData.notes" rows="2" class="w-full bg-slate-50 border border-slate-300 rounded-xl p-2.5 text-xs text-slate-800"></textarea>
                </div>

                <div class="pt-2 flex items-center justify-end gap-2.5">
                    <button type="button" @click="showEditModal = false" class="px-4 py-2 bg-slate-100 text-slate-700 rounded-xl text-xs font-bold">
                        إلغاء
                    </button>
                    <button type="submit" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-xl text-xs font-bold shadow-sm transition-all">
                        حفظ التعديل
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<!-- Alpine.js Manager Script -->
<script>
    function attendanceManager() {
        return {
            showCreateModal: false,
            showCheckOutModal: false,
            showEditModal: false,

            form: {
                employee_id: '',
                date: '{{ $selectedDate }}',
                shift_period_id: '',
                action_type: 'full_day',
                check_in_time: '08:00',
                check_out_time: '16:00',
                reason: 'عطل في جهاز البصمة / هاتف الموظف',
                notes: '',
            },

            availablePeriods: [],

            checkOutData: {
                attendanceId: null,
                employeeName: '',
                checkInTime: '',
                checkOutTime: '{{ date('H:i') }}',
            },

            editData: {
                attendanceId: null,
                employeeName: '',
                checkInTime: '',
                checkOutTime: '',
                status: 'present',
                notes: '',
            },

            openCreateModal() {
                this.showCreateModal = true;
            },

            onEmployeeChange() {
                const select = document.querySelector('select[name="employee_id"]');
                const selectedOpt = select.options[select.selectedIndex];
                if (!selectedOpt || !selectedOpt.value) {
                    this.availablePeriods = [];
                    return;
                }

                try {
                    const rawPeriods = selectedOpt.getAttribute('data-periods');
                    this.availablePeriods = rawPeriods ? JSON.parse(rawPeriods) : [];
                    if (this.availablePeriods.length > 0) {
                        const firstP = this.availablePeriods[0];
                        this.form.shift_period_id = firstP.id;
                        this.form.check_in_time = firstP.start_time ? firstP.start_time.substring(0, 5) : '08:00';
                        this.form.check_out_time = firstP.end_time ? firstP.end_time.substring(0, 5) : '16:00';
                    }
                } catch (e) {
                    this.availablePeriods = [];
                }
            },

            onPeriodChange() {
                const period = this.availablePeriods.find(p => p.id == this.form.shift_period_id);
                if (period) {
                    this.form.check_in_time = period.start_time ? period.start_time.substring(0, 5) : this.form.check_in_time;
                    this.form.check_out_time = period.end_time ? period.end_time.substring(0, 5) : this.form.check_out_time;
                }
            },

            openCheckOutModal(id, name, inTime) {
                this.checkOutData.attendanceId = id;
                this.checkOutData.employeeName = name;
                this.checkOutData.checkInTime = inTime || 'غير محدد';
                this.checkOutData.checkOutTime = '{{ date('H:i') }}';
                this.showCheckOutModal = true;
            },

            openEditModal(id, name, inTime, outTime, status, notes) {
                this.editData.attendanceId = id;
                this.editData.employeeName = name;
                this.editData.checkInTime = inTime;
                this.editData.checkOutTime = outTime;
                this.editData.status = status || 'present';
                this.editData.notes = notes || '';
                this.showEditModal = true;
            }
        };
    }
</script>
@endsection
