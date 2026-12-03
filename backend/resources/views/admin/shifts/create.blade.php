@extends('layouts.admin')

@section('title', 'إضافة جدول دوام جديد')

@section('content')
<div class="max-w-5xl mx-auto space-y-6">

    <!-- Breadcrumb & Header -->
    <div class="flex items-center justify-between">
        <div>
            <div class="flex items-center gap-2 text-xs text-slate-500 mb-1">
                <a href="{{ route('admin.shifts.index') }}" class="hover:text-brand-600 transition-colors">جداول الدوام والورديات</a>
                <span>/</span>
                <span>إضافة جدول دوام جديد</span>
            </div>
            <h2 class="text-2xl font-black text-slate-800">إنشاء جدول دوام وفترات العمل</h2>
            <p class="text-xs text-slate-500 mt-0.5">يمكنك إنشاء دوام من فترة واحدة أو دوام مقسم لعدة فترات (صباحية ومسائية)</p>
        </div>
        <a href="{{ route('admin.shifts.index') }}" class="px-4 py-2 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors flex items-center gap-2">
            <i class="fa-solid fa-arrow-right"></i>
            <span>العودة للقائمة</span>
        </a>
    </div>

    <!-- Main Form -->
    <form action="{{ route('admin.shifts.store') }}" method="POST" id="scheduleForm" class="space-y-6">
        @csrf

        <!-- Section 1: Basic Schedule Info -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
            <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2 pb-3 border-b border-slate-100">
                <i class="fa-solid fa-calendar-days text-brand-600"></i>
                البيانات الأساسية لجدول الدوام
            </h3>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">اسم جدول الدوام <span class="text-rose-500">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white"
                           placeholder="مثال: دوام المعارض (فترتين)، دوام الإدارة...">
                    @error('name')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">كود الدوام الفريد</label>
                    <input type="text" name="code" value="{{ old('code', $suggestedCode ?? '') }}"
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs font-mono font-bold text-brand-700 focus:outline-none focus:border-brand-500 focus:bg-white"
                           placeholder="SCH_XXXX">
                    <p class="text-[10px] text-slate-400 mt-1">يُولد تلقائياً أو يمكنك تخصيصه</p>
                    @error('code')
                        <p class="text-[11px] text-rose-600 mt-1">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">نوع نظام الدوام <span class="text-rose-500">*</span></label>
                    <select name="type" id="scheduleType" required onchange="handleTypeChange(this.value)"
                            class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs text-slate-800 font-bold focus:outline-none focus:border-brand-500 focus:bg-white">
                        <option value="single" {{ old('type') === 'single' ? 'selected' : '' }}>فترة واحدة متصلة (Single Shift)</option>
                        <option value="split" {{ old('type') === 'split' || !old('type') ? 'selected' : '' }}>فترتين مجزأة (صباحي + مسائي - Split Shift)</option>
                        <option value="flexible" {{ old('type') === 'flexible' ? 'selected' : '' }}>متعدد الفترات (Multi-Period)</option>
                    </select>
                </div>

                <div class="md:col-span-3">
                    <label class="block text-xs font-bold text-slate-700 mb-2">ملاحظات / وصف الدوام (اختياري)</label>
                    <input type="text" name="description" value="{{ old('description') }}"
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white"
                           placeholder="مثال: يطبق على موظفي الفروع والمبيعات بنظام شفتين مع استراحة 3 ساعات">
                </div>
            </div>
        </div>

        <!-- Section 2: Dynamic Shift Periods -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
            <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3 border-b border-slate-100">
                <div>
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <i class="fa-solid fa-clock text-brand-600"></i>
                        فترات الدوام ومواعيد البصمة
                    </h3>
                    <p class="text-xs text-slate-500 mt-0.5">قم بتحديد أوقات البداية والنهاية ونوافذ البصمة لكل فترة على حدة</p>
                </div>
                <button type="button" onclick="addPeriod()" class="inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-slate-800 hover:bg-slate-900 text-white text-xs font-bold transition-all shrink-0">
                    <i class="fa-solid fa-plus text-[11px]"></i>
                    <span>إضافة فترة دوام أخرى</span>
                </button>
            </div>

            <!-- Periods Container -->
            <div id="periodsContainer" class="space-y-6">
                <!-- Periods will be rendered here by JS / Blade -->
            </div>

            <!-- Total Hours Summary Banner -->
            <div class="p-4 bg-brand-50/70 border border-brand-200 rounded-xl flex items-center justify-between">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-brand-600 text-white flex items-center justify-center font-bold">
                        <i class="fa-solid fa-calculator"></i>
                    </div>
                    <div>
                        <p class="text-xs font-bold text-brand-900">إجمالي ساعات الدوام اليومي المحتسبة</p>
                        <p class="text-[11px] text-brand-700">مجموع ساعات كافة الفترات أعلاه التي سيعتمد عليها تقرير الحضور والراتب</p>
                    </div>
                </div>
                <div class="text-left">
                    <span id="totalHoursDisplay" class="text-2xl font-black font-mono text-brand-800">0.00</span>
                    <span class="text-xs font-bold text-brand-700 mr-1">ساعة / يوم</span>
                </div>
            </div>
        </div>

        <!-- Section 3: Activation & Submit -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col sm:flex-row items-center justify-between gap-4">
            <label class="flex items-center gap-3 cursor-pointer">
                <input type="checkbox" name="is_active" value="1" checked class="w-4 h-4 rounded text-brand-600 focus:ring-brand-500">
                <span class="text-xs font-bold text-slate-700">تفعيل جدول الدوام فور إنشائه لإتاحته للموظفين</span>
            </label>

            <div class="flex items-center gap-3 w-full sm:w-auto">
                <a href="{{ route('admin.shifts.index') }}" class="flex-1 sm:flex-none px-5 py-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors text-center">
                    إلغاء
                </a>
                <button type="submit" class="flex-1 sm:flex-none px-6 py-2.5 bg-brand-600 hover:bg-brand-700 text-white rounded-xl text-xs font-bold shadow-md shadow-brand-600/20 transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-floppy-disk"></i>
                    <span>حفظ جدول الدوام</span>
                </button>
            </div>
        </div>
    </form>
</div>

<script>
let periodIndex = 0;

const defaultPeriods = [
    {
        name: 'الفترة الأولى (الصباحية)',
        start_time: '08:00',
        end_time: '13:00',
        check_in_start_time: '07:30',
        check_in_end_time: '08:30',
        check_out_start_time: '12:45',
        check_out_end_time: '13:30',
        grace_period_minutes: 15,
        working_hours: 5.00
    },
    {
        name: 'الفترة الثانية (المسائية)',
        start_time: '16:00',
        end_time: '21:00',
        check_in_start_time: '15:30',
        check_in_end_time: '16:30',
        check_out_start_time: '20:45',
        check_out_end_time: '21:30',
        grace_period_minutes: 15,
        working_hours: 5.00
    }
];

function createPeriodHTML(index, data = {}) {
    const name = data.name || (index === 0 ? 'الفترة الأولى (الصباحية)' : (index === 1 ? 'الفترة الثانية (المسائية)' : `الفترة ${index + 1}`));
    const startTime = data.start_time || '08:00';
    const endTime = data.end_time || '13:00';
    const checkInStart = data.check_in_start_time || '07:30';
    const checkInEnd = data.check_in_end_time || '08:30';
    const checkOutStart = data.check_out_start_time || '12:45';
    const checkOutEnd = data.check_out_end_time || '13:30';
    const gracePeriod = data.grace_period_minutes || 15;
    const workingHours = data.working_hours || 5.00;

    return `
    <div class="period-card bg-slate-50/70 rounded-2xl border border-slate-200 p-5 space-y-4 relative" id="period-card-${index}">
        <div class="flex items-center justify-between pb-3 border-b border-slate-200">
            <div class="flex items-center gap-3">
                <span class="w-7 h-7 rounded-xl bg-brand-600 text-white font-mono font-bold text-xs flex items-center justify-center period-badge">${index + 1}</span>
                <input type="text" name="periods[${index}][name]" value="${name}" required
                       class="font-bold text-slate-800 text-sm bg-transparent border-b border-dashed border-slate-300 focus:border-brand-500 focus:outline-none px-1 py-0.5"
                       placeholder="اسم الفترة (مثال: الفترة الصباحية)">
            </div>
            <button type="button" onclick="removePeriod(${index})" class="remove-btn text-rose-500 hover:text-rose-700 text-xs font-bold flex items-center gap-1.5 px-3 py-1.5 rounded-lg hover:bg-rose-50 transition-colors">
                <i class="fa-solid fa-trash-can"></i>
                <span>حذف الفترة</span>
            </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <!-- Official Start & End -->
            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">وقت بداية الدوام <span class="text-rose-500">*</span></label>
                <input type="time" name="periods[${index}][start_time]" value="${startTime}" required 
                       oninput="autoCalculatePeriodTimes(${index})" onchange="autoCalculatePeriodTimes(${index})"
                       class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono text-slate-800 focus:outline-none focus:border-brand-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">وقت نهاية الدوام <span class="text-rose-500">*</span></label>
                <input type="time" name="periods[${index}][end_time]" value="${endTime}" required 
                       oninput="autoCalculatePeriodTimes(${index})" onchange="autoCalculatePeriodTimes(${index})"
                       class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono text-slate-800 focus:outline-none focus:border-brand-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">فترة السماح (دقائق) <span class="text-rose-500">*</span></label>
                <input type="number" name="periods[${index}][grace_period_minutes]" value="${gracePeriod}" min="0" max="120" required 
                       oninput="autoCalculatePeriodTimes(${index})" onchange="autoCalculatePeriodTimes(${index})"
                       class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono text-slate-800 focus:outline-none focus:border-brand-500">
            </div>

            <div>
                <label class="block text-xs font-bold text-slate-700 mb-1.5">ساعات العمل المحتسبة</label>
                <input type="number" step="0.01" name="periods[${index}][working_hours]" value="${workingHours}" onchange="updateTotalHours()"
                       class="period-hours w-full bg-slate-100 border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono font-bold text-brand-700 focus:outline-none">
            </div>
        </div>

        <!-- Punch Windows Header with Auto Sync Indicator -->
        <div class="pt-3 border-t border-slate-200/60">
            <div class="flex items-center justify-between mb-2">
                <span class="text-[11px] font-bold text-slate-600 flex items-center gap-1.5">
                    <i class="fa-solid fa-fingerprint text-brand-600"></i>
                    نوافذ تسجيل البصمة (يتم ضبطها آلياً ويمكنك تعديلها)
                </span>
                <span class="text-[10px] font-bold text-emerald-700 bg-emerald-50 border border-emerald-200 px-2 py-0.5 rounded-full">
                    <i class="fa-solid fa-wand-magic-sparkles ml-1"></i>مزامنة ذكية تلقائية
                </span>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <div>
                    <label class="block text-[11px] text-slate-500 mb-1 flex items-center gap-1">
                        <i class="fa-solid fa-arrow-right-to-bracket text-brand-500 text-[10px]"></i>
                        بداية نافذة الحضور
                    </label>
                    <input type="time" name="periods[${index}][check_in_start_time]" value="${checkInStart}" required
                           class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono text-slate-800 focus:outline-none focus:border-brand-500">
                </div>

                <div>
                    <label class="block text-[11px] text-slate-500 mb-1 flex items-center gap-1">
                        <i class="fa-solid fa-arrow-right-to-bracket text-brand-500 text-[10px]"></i>
                        نهاية نافذة الحضور
                    </label>
                    <input type="time" name="periods[${index}][check_in_end_time]" value="${checkInEnd}" required
                           class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono text-slate-800 focus:outline-none focus:border-brand-500">
                </div>

                <div>
                    <label class="block text-[11px] text-slate-500 mb-1 flex items-center gap-1">
                        <i class="fa-solid fa-arrow-right-from-bracket text-amber-500 text-[10px]"></i>
                        بداية نافذة الانصراف
                    </label>
                    <input type="time" name="periods[${index}][check_out_start_time]" value="${checkOutStart}" required
                           class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono text-slate-800 focus:outline-none focus:border-brand-500">
                </div>

                <div>
                    <label class="block text-[11px] text-slate-500 mb-1 flex items-center gap-1">
                        <i class="fa-solid fa-arrow-right-from-bracket text-amber-500 text-[10px]"></i>
                        نهاية نافذة الانصراف
                    </label>
                    <input type="time" name="periods[${index}][check_out_end_time]" value="${checkOutEnd}" required
                           class="w-full bg-white border border-slate-300 rounded-xl px-3 py-2 text-xs font-mono text-slate-800 focus:outline-none focus:border-brand-500">
                </div>
            </div>
        </div>
    </div>
    `;
}

function addPeriod(data = {}) {
    const container = document.getElementById('periodsContainer');
    const div = document.createElement('div');
    div.innerHTML = createPeriodHTML(periodIndex, data);
    container.appendChild(div.firstElementChild);
    const currentIndex = periodIndex;
    periodIndex++;
    updateBadgesAndRemoveButtons();
    autoCalculatePeriodTimes(currentIndex);
    updateTotalHours();
}

function removePeriod(index) {
    const card = document.getElementById(`period-card-${index}`);
    if (card) {
        card.remove();
        updateBadgesAndRemoveButtons();
        updateTotalHours();
    }
}

function updateBadgesAndRemoveButtons() {
    const cards = document.querySelectorAll('.period-card');
    cards.forEach((card, idx) => {
        const badge = card.querySelector('.period-badge');
        if (badge) badge.innerText = idx + 1;
        const removeBtn = card.querySelector('.remove-btn');
        if (removeBtn) {
            removeBtn.style.display = cards.length > 1 ? 'flex' : 'none';
        }
    });
}

function formatMinutesToTime(totalMinutes) {
    totalMinutes = ((totalMinutes % 1440) + 1440) % 1440;
    const hours = Math.floor(totalMinutes / 60).toString().padStart(2, '0');
    const mins = (totalMinutes % 60).toString().padStart(2, '0');
    return `${hours}:${mins}`;
}

function parseTimeToMinutes(timeStr) {
    if (!timeStr) return 0;
    const parts = timeStr.split(':').map(Number);
    return (parts[0] || 0) * 60 + (parts[1] || 0);
}

function autoCalculatePeriodTimes(index) {
    const card = document.getElementById(`period-card-${index}`);
    if (!card) return;

    const startInput = card.querySelector(`input[name="periods[${index}][start_time]"]`);
    const endInput = card.querySelector(`input[name="periods[${index}][end_time]"]`);
    const graceInput = card.querySelector(`input[name="periods[${index}][grace_period_minutes]"]`);
    const hoursInput = card.querySelector(`input[name="periods[${index}][working_hours]"]`);

    const checkInStartInput = card.querySelector(`input[name="periods[${index}][check_in_start_time]"]`);
    const checkInEndInput = card.querySelector(`input[name="periods[${index}][check_in_end_time]"]`);
    const checkOutStartInput = card.querySelector(`input[name="periods[${index}][check_out_start_time]"]`);
    const checkOutEndInput = card.querySelector(`input[name="periods[${index}][check_out_end_time]"]`);

    const startVal = startInput ? startInput.value : '';
    const endVal = endInput ? endInput.value : '';
    const graceVal = parseInt(graceInput ? graceInput.value : '15', 10) || 15;

    // 1. Auto calculate check-in windows from start_time & grace
    if (startVal) {
        const startMins = parseTimeToMinutes(startVal);
        // Window starts 30 mins before shift
        if (checkInStartInput) {
            checkInStartInput.value = formatMinutesToTime(startMins - 30);
        }
        // Window ends after grace period + 30 mins (or at least 60 mins from start)
        const graceExtension = Math.max(graceVal + 30, 60);
        if (checkInEndInput) {
            checkInEndInput.value = formatMinutesToTime(startMins + graceExtension);
        }
    }

    // 2. Auto calculate check-out windows from end_time
    if (endVal) {
        const endMins = parseTimeToMinutes(endVal);
        // Check-out opens 15 mins before end of shift
        if (checkOutStartInput) {
            checkOutStartInput.value = formatMinutesToTime(endMins - 15);
        }
        // Check-out closes 60 mins after end of shift
        if (checkOutEndInput) {
            checkOutEndInput.value = formatMinutesToTime(endMins + 60);
        }
    }

    // 3. Auto calculate working hours between start & end
    if (startVal && endVal) {
        const startMins = parseTimeToMinutes(startVal);
        const endMins = parseTimeToMinutes(endVal);
        let diffMinutes = endMins - startMins;
        if (diffMinutes <= 0) diffMinutes += 1440; // Handles overnight wrap
        const hours = (diffMinutes / 60).toFixed(2);
        if (hoursInput) {
            hoursInput.value = hours;
        }
    }

    updateTotalHours();
}

function updateTotalHours() {
    let sum = 0;
    document.querySelectorAll('.period-hours').forEach(input => {
        sum += parseFloat(input.value) || 0;
    });
    document.getElementById('totalHoursDisplay').innerText = sum.toFixed(2);
}

function handleTypeChange(type) {
    const container = document.getElementById('periodsContainer');
    container.innerHTML = '';
    periodIndex = 0;

    if (type === 'single') {
        addPeriod({
            name: 'الفترة الأساسية',
            start_time: '08:00',
            end_time: '17:00',
            check_in_start_time: '07:30',
            check_in_end_time: '09:00',
            check_out_start_time: '16:45',
            check_out_end_time: '18:00',
            grace_period_minutes: 15,
            working_hours: 8.00
        });
    } else {
        // Split (default 2 periods)
        defaultPeriods.forEach(p => addPeriod(p));
    }
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    handleTypeChange(document.getElementById('scheduleType').value);
});
</script>
@endsection
