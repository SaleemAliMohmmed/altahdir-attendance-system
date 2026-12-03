@extends('layouts.admin')

@section('title', 'مسير الرواتب والخصومات')

@section('content')
<div class="space-y-6">

    <!-- Page Header -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-black text-slate-800">مسير الرواتب والخصومات الآلية</h2>
            <p class="text-xs text-slate-500 mt-1">احتساب الرواتب الصافية بناءً على سجلات الحضور الفعلي وخصومات التأخير والغياب</p>
        </div>
    </div>

    <!-- Period Selector & Generation Bar -->
    <div class="bg-white p-6 rounded-2xl border border-slate-200 shadow-sm">
        <form action="{{ route('admin.payrolls.generate') }}" method="POST" class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            @csrf
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 flex-1 max-w-xl">
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">بداية الفترة</label>
                    <input type="date" name="period_start" value="{{ $periodStart }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white font-mono">
                </div>
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1.5">نهاية الفترة</label>
                    <input type="date" name="period_end" value="{{ $periodEnd }}" required
                           class="w-full bg-slate-50 border border-slate-300 rounded-xl px-4 py-2.5 text-xs text-slate-800 focus:outline-none focus:border-brand-500 focus:bg-white font-mono">
                </div>
            </div>

            <div class="flex items-center gap-3">
                <button type="submit" class="w-full md:w-auto px-6 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-md shadow-brand-600/20 transition-all flex items-center justify-center gap-2">
                    <i class="fa-solid fa-arrows-rotate"></i>
                    <span>إعادة احتساب وتحديث مسير الفترة</span>
                </button>
            </div>
        </form>
    </div>

    <!-- Summary KPI Cards for Current Period -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- Total Base Salary -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-500 mb-1">إجمالي الرواتب الأساسية</p>
                <h4 class="text-2xl font-black text-slate-800 font-mono">{{ number_format($metrics['total_base'], 2) }} <span class="text-xs font-sans text-slate-500">ر.س</span></h4>
            </div>
            <div class="w-12 h-12 rounded-xl bg-slate-100 text-slate-700 flex items-center justify-center text-xl">
                <i class="fa-solid fa-wallet"></i>
            </div>
        </div>

        <!-- Total Deductions -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-500 mb-1">إجمالي الخصومات والجزاءات</p>
                <h4 class="text-2xl font-black text-rose-600 font-mono">-{{ number_format($metrics['total_deductions'], 2) }} <span class="text-xs font-sans text-slate-500">ر.س</span></h4>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-circle-minus"></i>
            </div>
        </div>

        <!-- Total Net Pay -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm flex items-center justify-between">
            <div>
                <p class="text-[11px] font-bold text-slate-500 mb-1">صافي الرواتب المستحقة</p>
                <h4 class="text-2xl font-black text-emerald-600 font-mono">{{ number_format($metrics['total_net'], 2) }} <span class="text-xs font-sans text-slate-500">ر.س</span></h4>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-xl">
                <i class="fa-solid fa-money-bill-wave"></i>
            </div>
        </div>

        <!-- Status Breakdown -->
        <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
            <p class="text-[11px] font-bold text-slate-500 mb-2">حالة المسيرات للفترة</p>
            <div class="flex items-center gap-2 text-xs">
                <span class="px-2 py-0.5 rounded-md bg-amber-50 text-amber-700 border border-amber-200 font-semibold font-mono">
                    {{ $metrics['draft_count'] }} مسودة
                </span>
                <span class="px-2 py-0.5 rounded-md bg-blue-50 text-blue-700 border border-blue-200 font-semibold font-mono">
                    {{ $metrics['approved_count'] }} معتمد
                </span>
                <span class="px-2 py-0.5 rounded-md bg-emerald-50 text-emerald-700 border border-emerald-200 font-semibold font-mono">
                    {{ $metrics['paid_count'] }} منصرف
                </span>
            </div>
        </div>
    </div>

    <!-- Payrolls Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs font-bold">
                        <th class="py-3.5 px-6">الموظف</th>
                        <th class="py-3.5 px-6">الراتب الأساسي</th>
                        <th class="py-3.5 px-6">الحضور / الغياب</th>
                        <th class="py-3.5 px-6">ساعات العمل</th>
                        <th class="py-3.5 px-6">الخصومات</th>
                        <th class="py-3.5 px-6">الصافي المستحق</th>
                        <th class="py-3.5 px-6">الحالة</th>
                        <th class="py-3.5 px-6 text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($payrolls as $payroll)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <!-- Employee -->
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-9 h-9 rounded-full bg-slate-100 border border-slate-200 flex items-center justify-center text-slate-700 font-bold text-xs shrink-0">
                                        {{ mb_substr($payroll->employee?->user?->name ?? 'م', 0, 1) }}
                                    </div>
                                    <div>
                                        <p class="font-bold text-slate-800">{{ $payroll->employee?->user?->name ?? 'موظف سابق' }}</p>
                                        <div class="flex items-center gap-2 text-xs text-slate-400">
                                            <span class="font-mono text-brand-700 font-semibold">{{ $payroll->employee?->employee_code ?? '-' }}</span>
                                            <span>•</span>
                                            <span>{{ $payroll->employee?->department ?? '-' }}</span>
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Base Salary -->
                            <td class="py-4 px-6 text-xs font-mono font-bold text-slate-700">
                                {{ number_format((float) $payroll->base_salary, 2) }} ر.س
                            </td>

                            <!-- Attendance Stats -->
                            <td class="py-4 px-6 text-xs">
                                <div class="space-y-0.5">
                                    <span class="text-emerald-700 font-semibold">{{ $payroll->actual_attended_days }} حضور</span>
                                    @if($payroll->absent_days > 0)
                                        <span class="text-rose-600 font-semibold">• {{ $payroll->absent_days }} غياب</span>
                                    @endif
                                    @if($payroll->late_days > 0)
                                        <p class="text-amber-600 text-[11px]">{{ $payroll->late_days }} تأخير ({{ $payroll->total_late_minutes }} دقيقة)</p>
                                    @endif
                                </div>
                            </td>

                            <!-- Total Working Hours -->
                            <td class="py-4 px-6 text-xs font-mono font-semibold text-slate-800">
                                {{ number_format((float) $payroll->total_working_hours, 2) }} س
                            </td>

                            <!-- Total Deductions -->
                            <td class="py-4 px-6 text-xs">
                                @if($payroll->total_deductions > 0)
                                    <span class="font-mono font-bold text-rose-600 bg-rose-50 px-2 py-0.5 rounded-md border border-rose-200">
                                        -{{ number_format((float) $payroll->total_deductions, 2) }} ر.س
                                    </span>
                                @else
                                    <span class="text-slate-400 font-mono">0.00 ر.س</span>
                                @endif
                            </td>

                            <!-- Net Salary -->
                            <td class="py-4 px-6 text-sm font-mono font-black text-emerald-600">
                                {{ number_format((float) $payroll->net_salary, 2) }} ر.س
                            </td>

                            <!-- Status Badge -->
                            <td class="py-4 px-6">
                                @if($payroll->status->value === 'draft')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <i class="fa-solid fa-file-pen text-[10px]"></i>
                                        {{ $payroll->status->label() }}
                                    </span>
                                @elseif($payroll->status->value === 'approved')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-blue-50 text-blue-700 border border-blue-200">
                                        <i class="fa-solid fa-stamp text-[10px]"></i>
                                        {{ $payroll->status->label() }}
                                    </span>
                                @elseif($payroll->status->value === 'paid')
                                    <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <i class="fa-solid fa-circle-check text-[10px]"></i>
                                        {{ $payroll->status->label() }}
                                    </span>
                                @endif
                            </td>

                            <!-- Actions -->
                            <td class="py-4 px-6 text-center">
                                <div class="flex items-center justify-center gap-2">
                                    @if($payroll->status->value === 'draft')
                                        <form action="{{ route('admin.payrolls.approve', $payroll) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-blue-50 hover:bg-blue-100 text-blue-700 border border-blue-200 text-xs font-bold transition-colors">
                                                اعتماد
                                            </button>
                                        </form>
                                    @elseif($payroll->status->value === 'approved')
                                        <form action="{{ route('admin.payrolls.mark-paid', $payroll) }}" method="POST">
                                            @csrf
                                            <button type="submit" class="px-3 py-1.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-sm transition-colors flex items-center gap-1">
                                                <i class="fa-solid fa-money-bill-transfer text-[10px]"></i>
                                                <span>صرف الراتب</span>
                                            </button>
                                        </form>
                                    @else
                                        <span class="text-xs text-slate-400 font-mono">
                                            {{ $payroll->paid_at ? \Carbon\Carbon::parse($payroll->paid_at)->format('Y-m-d') : 'تم الصرف' }}
                                        </span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="py-12 text-center text-slate-400 text-xs">
                                <i class="fa-solid fa-receipt text-3xl mb-2"></i>
                                <p>لم يتم العثور على أي مسيرات رواتب للفترة المحددة. انقر على "إعادة احتساب وتحديث مسير الفترة" لتوليدها.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payrolls->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $payrolls->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
