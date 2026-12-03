@extends('layouts.admin')

@section('title', 'إضافة موظف جديد')

@section('content')
<div class="max-w-4xl mx-auto space-y-6">

    <!-- Header -->
    <div class="flex items-center justify-between">
        <div>
            <h2 class="text-2xl font-black text-slate-800">إضافة موظف جديد للنظام</h2>
            <p class="text-xs text-slate-500 mt-1">إنشاء حساب مستخدم وربطه بملف الموظف وتعيين الوردية والراتب</p>
        </div>
        <a href="{{ route('admin.employees.index') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
            <i class="fa-solid fa-arrow-right"></i>
            <span>العودة لقائمة الموظفين</span>
        </a>
    </div>

    <!-- Registration Form -->
    <form action="{{ route('admin.employees.store') }}" method="POST" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-8 space-y-8">
        @csrf

        <!-- Section 1: User Account & Login Credentials -->
        <div>
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2 pb-3 border-b border-slate-100 mb-5">
                <i class="fa-solid fa-user-lock text-brand-600"></i>
                بيانات الحساب وتسجيل الدخول
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">اسم الموظف الكامل <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white"
                           placeholder="مثال: أحمد عبد الله الغامدي">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">البريد الإلكتروني <span class="text-rose-500">*</span></label>
                    <input type="email" name="email" value="{{ old('email') }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white"
                           placeholder="ahmed@altahdir.com">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">كلمة المرور الابتدائية <span class="text-rose-500">*</span></label>
                    <input type="password" name="password" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white"
                           placeholder="••••••••">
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
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-bold text-slate-700">الرقم الوظيفي</label>
                        <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-2 py-0.5 rounded border border-emerald-200">
                            <i class="fa-solid fa-wand-magic-sparkles ml-1"></i>توليد آلي
                        </span>
                    </div>
                    <input type="text" name="employee_code" value="{{ old('employee_code', $suggestedCode ?? '') }}"
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-mono font-bold text-brand-700 focus:outline-none focus:border-brand-500 focus:bg-white"
                           placeholder="EMP-XXXX">
                    <p class="text-[10px] text-slate-400 mt-1">يُولد تلقائياً من النظام، ويمكنك تعديله إذا أردت</p>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">رقم الهوية الوطنية / الإقامة <span class="text-rose-500">*</span></label>
                    <input type="text" name="national_id" value="{{ old('national_id') }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-mono text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white"
                           placeholder="10XXXXXXXX / 20XXXXXXXX">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">الجنسية</label>
                    <input type="text" name="nationality" value="{{ old('nationality', 'سعودي') }}"
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white"
                           placeholder="مثال: سعودي، مصري، يمني...">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">تاريخ الميلاد</label>
                    <input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}"
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">تاريخ انتهاء الإقامة / الهوية</label>
                    <input type="date" name="iqama_expiry_date" value="{{ old('iqama_expiry_date') }}"
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white font-mono">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">رقم الجوال <span class="text-rose-500">*</span></label>
                    <input type="text" name="phone" value="{{ old('phone') }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-mono text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white"
                           placeholder="+9665XXXXXXXX">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">المسمى الوظيفي <span class="text-rose-500">*</span></label>
                    <input type="text" name="job_title" value="{{ old('job_title') }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white"
                           placeholder="مثال: مطور برمجيات">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">القسم / الإدارة <span class="text-rose-500">*</span></label>
                    <input type="text" name="department" value="{{ old('department') }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white"
                           placeholder="مثال: تقنية المعلومات">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">جدول الدوام والورديات <span class="text-rose-500">*</span></label>
                    <select name="work_schedule_id" id="workScheduleSelect" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white font-semibold">
                        <option value="" data-hours="">اختر جدول الدوام...</option>
                        @foreach($workSchedules as $schedule)
                            @php
                                $periodsStr = $schedule->periods->map(fn($p) => $p->name . ': ' . substr($p->start_time, 0, 5) . '-' . substr($p->end_time, 0, 5))->join(' | ');
                            @endphp
                            <option value="{{ $schedule->id }}" data-hours="{{ $schedule->total_working_hours }}" {{ old('work_schedule_id') == $schedule->id ? 'selected' : '' }}>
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

        <!-- Section 3: Salary & Contract Details -->
        <div>
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2 pb-3 border-b border-slate-100 mb-5">
                <i class="fa-solid fa-coins text-brand-600"></i>
                بيانات الراتب وساعات العمل
            </h3>
            <div class="grid grid-cols-1 md:grid-cols-4 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">نوع الراتب <span class="text-rose-500">*</span></label>
                    <select name="salary_type" required class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                        <option value="monthly" {{ old('salary_type') == 'monthly' ? 'selected' : '' }}>راتب شهري ثابت</option>
                        <option value="hourly" {{ old('salary_type') == 'hourly' ? 'selected' : '' }}>بالساعة</option>
                    </select>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">الراتب الأساسي (ر.س) <span class="text-rose-500">*</span></label>
                    <input type="number" step="0.01" name="base_salary" value="{{ old('base_salary') }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-mono text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white"
                           placeholder="8000.00">
                </div>

                <div>
                    <div class="flex items-center justify-between mb-2">
                        <label class="text-xs font-bold text-slate-700">ساعات العمل اليومية</label>
                        <span id="hoursAutoBadge" class="text-[10px] font-bold text-emerald-700 bg-emerald-50 px-1.5 py-0.5 rounded border border-emerald-200 hidden">
                            <i class="fa-solid fa-wand-magic-sparkles ml-0.5"></i>تعبئة تلقائية
                        </span>
                    </div>
                    <input type="number" step="0.5" name="work_hours_per_day" id="workHoursInput" value="{{ old('work_hours_per_day', 8.0) }}"
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-mono font-bold text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white transition-all"
                           placeholder="8">
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">تاريخ المباشرة <span class="text-rose-500">*</span></label>
                    <input type="date" name="date_of_joining" value="{{ old('date_of_joining', date('Y-m-d')) }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white">
                </div>
            </div>
        </div>

        <!-- Submit & Actions -->
        <div class="flex items-center justify-end gap-3 pt-4 border-t border-slate-100">
            <a href="{{ route('admin.employees.index') }}" class="px-6 py-2.5 rounded-xl bg-slate-100 hover:bg-slate-200 text-slate-700 text-xs font-bold transition-colors">
                إلغاء
            </a>
            <button type="submit" class="px-7 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-md shadow-brand-600/20 transition-all flex items-center gap-2">
                <i class="fa-solid fa-check"></i>
                <span>حفظ بيانات الموظف وتفعيل حسابه</span>
            </button>
        </div>
    </form>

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
        // Initial sync if schedule is preselected
        if (scheduleSelect.value) {
            syncScheduleHours();
        }
    }
});
</script>
@endsection
