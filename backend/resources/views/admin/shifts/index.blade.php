@extends('layouts.admin')

@section('title', 'جداول الدوام والورديات')

@section('content')
<div class="space-y-6">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-black text-slate-800">إدارة جداول الدوام والورديات</h2>
            <p class="text-xs text-slate-500 mt-1">التحكم في مواعيد وساعات الدوام، الدوامات المجزأة (فترتين أو أكثر)، فترات استقبال التحضير والانصراف</p>
        </div>
        <a href="{{ route('admin.shifts.create') }}" class="inline-flex items-center gap-2 px-4 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-md shadow-brand-600/20 transition-all">
            <i class="fa-solid fa-plus"></i>
            <span>إضافة جدول دوام جديد</span>
        </a>
    </div>

    <!-- Error Alert for Schedule Operations -->
    @if ($errors->has('shift_delete') || $errors->any())
        <div class="p-4 rounded-xl bg-rose-50 border border-rose-200 text-rose-800 text-xs flex items-start gap-3">
            <i class="fa-solid fa-triangle-exclamation text-base mt-0.5 shrink-0 text-rose-600"></i>
            <div class="space-y-1">
                @if($errors->has('shift_delete'))
                    <p class="font-bold">{{ $errors->first('shift_delete') }}</p>
                @else
                    @foreach ($errors->all() as $error)
                        <p>{{ $error }}</p>
                    @endforeach
                @endif
            </div>
        </div>
    @endif

    <!-- Schedules Grid -->
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6">
        @forelse($shifts as $shift)
            @php
                $periodsCount = $shift->periods->count();
                $hasAnyOpen = $shift->periods->where('is_attendance_open', true)->isNotEmpty();
            @endphp
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col justify-between hover:shadow-md transition-shadow relative">
                <div>
                    <!-- Card Top -->
                    <div class="flex items-start justify-between mb-4">
                        <div>
                            <div class="flex items-center gap-2 mb-1">
                                <span class="text-[11px] font-mono font-bold text-slate-400 bg-slate-100 px-2 py-0.5 rounded">{{ $shift->code }}</span>
                                @if($shift->type === 'split' || $periodsCount > 1)
                                    <span class="text-[10px] font-bold text-purple-700 bg-purple-50 border border-purple-200 px-2 py-0.5 rounded-full flex items-center gap-1">
                                        <i class="fa-solid fa-layer-group text-[9px]"></i>
                                        دوام فترتين ({{ $periodsCount }} فترات)
                                    </span>
                                @else
                                    <span class="text-[10px] font-bold text-blue-700 bg-blue-50 border border-blue-200 px-2 py-0.5 rounded-full">
                                        فترة واحدة
                                    </span>
                                @endif
                                @if(! $shift->is_active)
                                    <span class="text-[10px] font-bold text-slate-500 bg-slate-200 px-1.5 py-0.5 rounded">معطل</span>
                                @endif
                            </div>
                            <h3 class="text-lg font-bold text-slate-800">{{ $shift->name }}</h3>
                            @if($shift->description)
                                <p class="text-[11px] text-slate-400 mt-0.5 line-clamp-1">{{ $shift->description }}</p>
                            @endif
                        </div>

                        <!-- Open/Close Badge -->
                        @if($hasAnyOpen)
                            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-300 shrink-0">
                                <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                التحضير مفتوح
                            </span>
                        @else
                            <span class="inline-flex items-center gap-1 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200 shrink-0">
                                <i class="fa-solid fa-lock text-[10px]"></i>
                                التحضير مغلق
                            </span>
                        @endif
                    </div>

                    <!-- Shift Periods List -->
                    <div class="space-y-3 mb-6">
                        <div class="flex items-center justify-between text-xs font-bold text-slate-700 pb-1 border-b border-slate-100">
                            <span>فترات الدوام المقررة:</span>
                            <span class="text-brand-600 font-mono">الإجمالي: {{ $shift->total_working_hours }} ساعة</span>
                        </div>

                        @forelse($shift->periods as $index => $period)
                            <div class="bg-slate-50 p-3.5 rounded-xl border border-slate-200/70 space-y-2 text-xs">
                                <div class="flex items-center justify-between">
                                    <div class="flex items-center gap-2 font-bold text-slate-800">
                                        <span class="w-5 h-5 rounded-full bg-brand-100 text-brand-700 text-[10px] flex items-center justify-center font-mono font-bold">{{ $period->period_order }}</span>
                                        <span>{{ $period->name }}</span>
                                    </div>
                                    <span class="font-mono font-bold text-brand-700 bg-brand-50 px-2 py-0.5 rounded text-[11px]">
                                        {{ substr($period->start_time, 0, 5) }} - {{ substr($period->end_time, 0, 5) }}
                                    </span>
                                </div>

                                <div class="grid grid-cols-2 gap-2 text-[11px] text-slate-500 pt-1 border-t border-slate-100">
                                    <div>
                                        <span class="text-slate-400">حضور:</span>
                                        <span class="font-mono text-slate-700">{{ substr($period->check_in_start_time, 0, 5) }}-{{ substr($period->check_in_end_time, 0, 5) }}</span>
                                    </div>
                                    <div>
                                        <span class="text-slate-400">انصراف:</span>
                                        <span class="font-mono text-slate-700">{{ substr($period->check_out_start_time, 0, 5) }}-{{ substr($period->check_out_end_time, 0, 5) }}</span>
                                    </div>
                                </div>
                            </div>
                        @empty
                            <p class="text-xs text-slate-400 text-center py-2">لا توجد فترات مسجلة لهذا الدوام</p>
                        @endforelse
                    </div>

                    <!-- Statistics -->
                    <div class="grid grid-cols-2 gap-3 mb-6">
                        <div class="bg-slate-50 rounded-xl p-3 text-center border border-slate-100">
                            <p class="text-[10px] text-slate-400 mb-0.5">الموظفون المسجلون</p>
                            <p class="text-lg font-black text-slate-800">{{ $shift->employees_count ?? 0 }}</p>
                        </div>
                        <div class="bg-slate-50 rounded-xl p-3 text-center border border-slate-100">
                            <p class="text-[10px] text-slate-400 mb-0.5">حضور اليوم</p>
                            <p class="text-lg font-black text-emerald-600">{{ $shift->attendances_count ?? 0 }}</p>
                        </div>
                    </div>
                </div>

                <!-- Card Footer & Actions -->
                <div class="pt-4 border-t border-slate-100 flex items-center justify-between gap-2">
                    <form action="{{ route('admin.shifts.toggle', $shift) }}" method="POST">
                        @csrf
                        <button type="submit" class="p-2.5 rounded-xl border {{ $hasAnyOpen ? 'bg-amber-50 border-amber-200 text-amber-700 hover:bg-amber-100' : 'bg-emerald-50 border-emerald-200 text-emerald-700 hover:bg-emerald-100' }} text-xs font-bold transition-colors flex items-center gap-1.5" title="{{ $hasAnyOpen ? 'إغلاق استقبال التحضير يدوياً' : 'فتح استقبال التحضير يدوياً' }}">
                            <i class="fa-solid {{ $hasAnyOpen ? 'fa-lock' : 'fa-lock-open' }}"></i>
                            <span>{{ $hasAnyOpen ? 'إغلاق البصمة' : 'فتح البصمة' }}</span>
                        </button>
                    </form>

                    <div class="flex items-center gap-1.5">
                        <a href="{{ route('admin.shifts.edit', $shift) }}" class="p-2.5 bg-slate-100 hover:bg-slate-200 text-slate-700 rounded-xl text-xs font-bold transition-colors" title="تعديل جدول الدوام والفترات">
                            <i class="fa-solid fa-pen-to-square"></i>
                        </a>

                        <form action="{{ route('admin.shifts.destroy', $shift) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من رغبتك في حذف هذا الدوام؟ سيتم التحقق من عدم وجود موظفين مرتبطين به أولاً.');">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="p-2.5 bg-rose-50 hover:bg-rose-100 text-rose-600 rounded-xl text-xs font-bold transition-colors" title="حذف جدول الدوام">
                                <i class="fa-solid fa-trash-can"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="col-span-full py-12 text-center bg-white rounded-2xl border border-slate-200">
                <i class="fa-solid fa-business-time text-4xl text-slate-300 mb-3"></i>
                <h3 class="text-sm font-bold text-slate-700">لا توجد جداول دوام مسجلة حتى الآن</h3>
                <p class="text-xs text-slate-400 mt-1 mb-4">ابدأ بإضافة أول جدول دوام (سواء فترة واحدة أو فترتين)</p>
                <a href="{{ route('admin.shifts.create') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold transition-colors">
                    <i class="fa-solid fa-plus"></i>
                    <span>إضافة جدول دوام الآن</span>
                </a>
            </div>
        @endforelse
    </div>

</div>
@endsection
