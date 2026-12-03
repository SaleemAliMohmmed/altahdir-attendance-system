@extends('layouts.admin')

@section('title', 'تعديل بيانات الموظف - ' . ($employee->user?->name ?? $employee->employee_code))

@section('content')
<div class="max-w-4xl mx-auto space-y-6 pb-12">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-gradient-to-l from-navy-900 to-slate-800 p-6 rounded-3xl text-white shadow-xl">
        <div class="flex items-center gap-4">
            <div class="w-14 h-14 rounded-2xl bg-brand-500/20 border border-brand-500/30 flex items-center justify-center text-brand-400 font-black text-2xl shadow-inner shrink-0">
                {{ mb_substr($employee->user?->name ?? 'م', 0, 1) }}
            </div>
            <div>
                <div class="flex items-center gap-2.5 flex-wrap">
                    <h2 class="text-xl font-black">{{ $employee->user?->name ?? '-' }}</h2>
                    <span class="font-mono text-xs font-bold px-2.5 py-0.5 rounded-lg bg-white/10 text-emerald-300">
                        {{ $employee->employee_code }}
                    </span>
                    @if($employee->status->value === 'active')
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                            نشط
                        </span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full text-xs font-bold bg-rose-500/20 text-rose-300 border border-rose-500/30">
                            {{ $employee->status->label() }}
                        </span>
                    @endif
                </div>
                <p class="text-xs text-slate-300 mt-1 flex items-center gap-2">
                    <span>{{ $employee->job_title }}</span>
                    <span class="text-slate-500">•</span>
                    <span>{{ $employee->department }}</span>
                </p>
            </div>
        </div>

        <div class="flex items-center gap-2">
            <a href="{{ route('admin.employees.index') }}" class="px-4 py-2 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition-all flex items-center gap-2">
                <i class="fa-solid fa-arrow-right"></i>
                <span>العودة للقائمة</span>
            </a>
        </div>
    </div>

    <!-- Edit Form -->
    <form action="{{ route('admin.employees.update', $employee) }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8 space-y-8">
        @csrf
        @method('PUT')

        <!-- Section 1: User Account & Login Credentials -->
        <div>
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2 pb-3 border-b border-slate-100 mb-5">
                <i class="fa-solid fa-user-lock text-brand-600"></i>
                بيانات الحساب وتسجيل الدخول
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">اسم الموظف الكامل <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name', $employee->user?->name ?? '') }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white @error('name') border-rose-500 @enderror"
                           placeholder="مثال: أحمد عبد الله الغامدي">
                    @error('name')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">البريد الإلكتروني (اسم المستخدم) <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email', $employee->user?->email ?? '') }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white @error('email') border-rose-500 @enderror"
                           placeholder="ahmed@altahdir.com">
                    @error('email')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">تعيين كلمة مرور جديدة</label>
                    <input type="password" name="password"
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white @error('password') border-rose-500 @enderror"
                           placeholder="اتركه فارغاً للإبقاء على الحالية">
                    <p class="text-[10px] text-slate-400 mt-1">اترك الحقل فارغاً إذا كنت لا ترغب في تغيير كلمة السر</p>
                    @error('password')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Section 2: Identity & Employment Info -->
        <div>
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2 pb-3 border-b border-slate-100 mb-5">
                <i class="fa-solid fa-id-card text-brand-600"></i>
                البيانات الوظيفية والشخصية
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">الرقم الوظيفي <span class="text-rose-500">*</span></label>
                    <input type="text" name="employee_code" value="{{ old('employee_code', $employee->employee_code) }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-mono font-bold text-brand-700 focus:outline-none focus:border-brand-500 focus:bg-white @error('employee_code') border-rose-500 @enderror">
                    @error('employee_code')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">رقم الهوية الوطنية / الإقامة <span class="text-rose-500">*</span></label>
                    <input type="text" name="national_id" value="{{ old('national_id', $employee->national_id) }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-mono text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white @error('national_id') border-rose-500 @enderror"
                           placeholder="10XXXXXXXX / 20XXXXXXXX">
                    @error('national_id')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">الجنسية</label>
                    <input type="text" name="nationality" value="{{ old('nationality', $employee->nationality) }}"
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white @error('nationality') border-rose-500 @enderror"
                           placeholder="مثال: سعودي، مصري، يمني...">
                    @error('nationality')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">تاريخ الميلاد</label>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth', $employee->date_of_birth ? $employee->date_of_birth->format('Y-m-d') : '') }}"
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white font-mono @error('date_of_birth') border-rose-500 @enderror">
                    @error('date_of_birth')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">تاريخ انتهاء الإقامة / الهوية</label>
                    <input type="date" name="iqama_expiry_date" value="{{ old('iqama_expiry_date', $employee->iqama_expiry_date ? $employee->iqama_expiry_date->format('Y-m-d') : '') }}"
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white font-mono @error('iqama_expiry_date') border-rose-500 @enderror">
                    @error('iqama_expiry_date')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">رقم الجوال <span class="text-rose-500">*</span></label>
                    <input type="text" name="phone" value="{{ old('phone', $employee->phone) }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-mono text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white @error('phone') border-rose-500 @enderror">
                    @error('phone')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">المسمى الوظيفي <span class="text-rose-500">*</span></label>
                    <input type="text" name="job_title" value="{{ old('job_title', $employee->job_title) }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white @error('job_title') border-rose-500 @enderror">
                    @error('job_title')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">القسم / الإدارة <span class="text-rose-500">*</span></label>
                    <input type="text" name="department" value="{{ old('department', $employee->department) }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white @error('department') border-rose-500 @enderror">
                    @error('department')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">جدول الدوام والورديات <span class="text-rose-500">*</span></label>
                    <select name="work_schedule_id" id="workScheduleSelect" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white font-semibold @error('work_schedule_id') border-rose-500 @enderror">
                        <option value="" data-hours="">اختر جدول الدوام...</option>
                        @foreach($workSchedules as $schedule)
                            @php
                                $periodsStr = $schedule->periods->map(fn($p) => $p->name . ': ' . substr($p->start_time, 0, 5) . '-' . substr($p->end_time, 0, 5))->join(' | ');
                            @endphp
                            <option value="{{ $schedule->id }}" data-hours="{{ $schedule->total_working_hours }}" {{ old('work_schedule_id', $employee->work_schedule_id) == $schedule->id ? 'selected' : '' }}>
                                {{ $schedule->name }} — [{{ $periodsStr ?: $schedule->total_working_hours . ' ساعة' }}]
                            </option>
                        @endforeach
                    </select>
                    @error('work_schedule_id')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>
            </div>
        </div>

        <!-- Section 3: Salary & Work Details -->
        <div>
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2 pb-3 border-b border-slate-100 mb-5">
                <i class="fa-solid fa-coins text-brand-600"></i>
                بيانات الراتب وساعات العمل
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">نوع الراتب <span class="text-rose-500">*</span></label>
                    <select name="salary_type" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                        <option value="monthly" {{ old('salary_type', $employee->salary_type->value) == 'monthly' ? 'selected' : '' }}>راتب شهري ثابت</option>
                        <option value="hourly" {{ old('salary_type', $employee->salary_type->value) == 'hourly' ? 'selected' : '' }}>بالساعة</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">الراتب الأساسي (ر.س) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" name="base_salary" value="{{ old('base_salary', $employee->base_salary) }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-mono text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-bold text-slate-700">ساعات العمل اليومية</label>
                        <span id="hoursAutoBadge" class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200 hidden">
                            <i class="fa-solid fa-wand-magic-sparkles ml-0.5"></i>تعبئة تلقائية
                        </span>
                    </div>
                    <input type="number" step="0.5" name="work_hours_per_day" id="workHoursInput" value="{{ old('work_hours_per_day', $employee->work_hours_per_day ?? 8.0) }}"
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-mono font-bold text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white transition-all">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">تاريخ المباشرة <span class="text-rose-500">*</span></label>
                    <input type="date" name="date_of_joining" value="{{ old('date_of_joining', $employee->date_of_joining ? $employee->date_of_joining->format('Y-m-d') : '') }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white">
                </div>
            </div>
        </div>

        <!-- Section 4: Status & Device Policy -->
        <div>
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2 pb-3 border-b border-slate-100 mb-5">
                <i class="fa-solid fa-toggle-on text-brand-600"></i>
                حالة الحساب وأمان الجهاز
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">حالة الموظف في النظام <span class="text-rose-500">*</span></label>
                    <select name="status" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                        <option value="active" {{ old('status', $employee->status->value) == 'active' ? 'selected' : '' }}>نشط (مسموح له بتسجيل الحضور والدخول)</option>
                        <option value="inactive" {{ old('status', $employee->status->value) == 'inactive' ? 'selected' : '' }}>غير نشط (معطل ومحظور من الدخول)</option>
                        <option value="on_leave" {{ old('status', $employee->status->value) == 'on_leave' ? 'selected' : '' }}>في إجازة رسمية</option>
                        <option value="terminated" {{ old('status', $employee->status->value) == 'terminated' ? 'selected' : '' }}>تم إنهاء الخدمة</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">تقييد الجهاز الذكي (Device Lock)</label>
                    <label class="flex items-center gap-3 p-2.5 bg-slate-50 border border-slate-200 rounded-xl cursor-pointer hover:bg-slate-100 transition-colors">
                        <input type="checkbox" name="is_device_locked" value="1" {{ old('is_device_locked', $employee->is_device_locked) ? 'checked' : '' }} class="w-4 h-4 text-brand-600 rounded border-slate-300 focus:ring-brand-500">
                        <span class="text-xs font-bold text-slate-700">تقييد التحضير بجهاز هاتف واحد فقط</span>
                    </label>
                </div>
            </div>

            <!-- Device Info Card if Bound -->
            @if($employee->device_id)
                <div class="mt-4 p-4 rounded-xl bg-slate-50 border border-slate-200 flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3">
                    <div class="flex items-center gap-3">
                        <div class="w-9 h-9 rounded-lg bg-emerald-100 text-emerald-700 flex items-center justify-center text-base">
                            <i class="fa-solid fa-mobile-screen-button"></i>
                        </div>
                        <div>
                            <p class="text-xs font-bold text-slate-800">الجهاز المقيد حالياً: <span class="font-mono text-emerald-700">{{ $employee->device_name ?? $employee->device_model ?? 'جوال مسجل' }}</span></p>
                            <p class="text-[11px] text-slate-400 font-mono">معرف الجهاز: {{ substr($employee->device_id, 0, 24) }}...</p>
                        </div>
                    </div>
                </div>
            @endif
        </div>

        <!-- Submit & Actions -->
        <div class="flex flex-col sm:flex-row items-center justify-between gap-4 pt-6 border-t border-slate-100">
            <div>
                <!-- Delete Button Trigger (Separate Form) -->
                <button type="button" onclick="document.getElementById('delete-modal').classList.remove('hidden')" class="px-4 py-2.5 rounded-xl bg-rose-50 hover:bg-rose-100 text-rose-700 border border-rose-200 text-xs font-bold transition-colors flex items-center gap-2">
                    <i class="fa-solid fa-trash-can"></i>
                    <span>حذف الموظف</span>
                </button>
            </div>

            <div class="flex items-center gap-3">
                <a href="{{ route('admin.employees.index') }}" class="px-6 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                    إلغاء
                </a>
                <button type="submit" class="px-7 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-md shadow-brand-600/20 transition-all flex items-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>حفظ التعديلات</span>
                </button>
            </div>
        </div>
    </form>

    <!-- Delete Confirmation Modal -->
    <div id="delete-modal" class="fixed inset-0 z-50 bg-slate-900/60 backdrop-blur-sm hidden flex items-center justify-center p-4">
        <div class="bg-white rounded-3xl max-w-md w-full p-6 shadow-2xl space-y-5 animate-scaleUp">
            <div class="w-14 h-14 rounded-2xl bg-rose-100 text-rose-600 flex items-center justify-center text-2xl mx-auto shadow-inner">
                <i class="fa-solid fa-triangle-exclamation"></i>
            </div>
            <div class="text-center space-y-2">
                <h3 class="text-lg font-black text-slate-800">هل أنت متأكد من حذف الموظف؟</h3>
                <p class="text-xs text-slate-500 leading-relaxed">
                    سيتم نقل الموظف <strong class="text-slate-800">({{ $employee->user->name ?? $employee->employee_code }})</strong> إلى الأرشيف وتعطيل إمكانية تسجيل دخوله للنظام، مع الحفاظ على السجلات المالية وتاريخ الحضور السابق.
                </p>
            </div>
            <div class="flex items-center gap-3 pt-2">
                <button type="button" onclick="document.getElementById('delete-modal').classList.add('hidden')" class="flex-1 py-3 px-4 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 font-bold text-xs transition-colors">
                    تراجع
                </button>
                <form action="{{ route('admin.employees.destroy', $employee) }}" method="POST" class="flex-1">
                    @csrf
                    @method('DELETE')
                    <button type="submit" class="w-full py-3 px-4 rounded-xl bg-rose-600 hover:bg-rose-700 text-white font-bold text-xs shadow-lg shadow-rose-600/20 transition-all">
                        تأكيد الحذف
                    </button>
                </form>
            </div>
        </div>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', () => {
    const scheduleSelect = document.getElementById('workScheduleSelect');
    const hoursInput = document.getElementById('workHoursInput');
    const badge = document.getElementById('hoursAutoBadge');

    function syncScheduleHours() {
        if (!scheduleSelect || !hoursInput) return;
        const selectedOption = scheduleSelect.options[scheduleSelect.selectedIndex];
        if (selectedOption && selectedOption.dataset.hours) {
            const hours = parseFloat(selectedOption.dataset.hours);
            if (!isNaN(hours) && hours > 0) {
                hoursInput.value = hours;
                if (badge) badge.classList.remove('hidden');
                hoursInput.classList.add('ring-2', 'ring-emerald-400', 'bg-emerald-50/60');
                setTimeout(() => {
                    hoursInput.classList.remove('ring-2', 'ring-emerald-400', 'bg-emerald-50/60');
                }, 800);
            }
        }
    }

    if (scheduleSelect) {
        scheduleSelect.addEventListener('change', syncScheduleHours);
    }
});
</script>
@endsection
