@extends('layouts.admin')

@section('title', 'إدارة الموظفين')

@section('content')
<div class="space-y-6 pb-12">

    <!-- Page Header & Actions -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h2 class="text-2xl font-black text-slate-800">إدارة الموظفين والربط بالأجهزة</h2>
            <p class="text-xs text-slate-500 mt-1">تعديل بيانات الموظفين، تنشيط وتعطيل الحسابات، إدارة الأجهزة، وحذف الموظفين</p>
        </div>
        <a href="{{ route('admin.employees.create') }}" class="inline-flex items-center justify-center gap-2 px-5 py-2.5 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-md shadow-brand-600/20 transition-all">
            <i class="fa-solid fa-user-plus"></i>
            <span>إضافة موظف جديد</span>
        </a>
    </div>

    <!-- Filter & Search Bar -->
    <div class="bg-white p-5 rounded-2xl border border-slate-200 shadow-sm">
        <form action="{{ route('admin.employees.index') }}" method="GET" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-6 gap-3.5">
            <!-- Search Text -->
            <div class="lg:col-span-2 relative">
                <input type="text" name="search" value="{{ request('search') }}" 
                       placeholder="بحث بالاسم، الرقم الوظيفي، الهوية، الجوال..." 
                       class="w-full bg-slate-50 border border-slate-300 rounded-xl pr-10 pl-4 py-2.5 text-xs text-slate-800 placeholder-slate-400 focus:outline-none focus:border-brand-500 focus:bg-white transition-colors">
                <span class="absolute inset-y-0 right-0 flex items-center pr-3.5 pointer-events-none text-slate-400">
                    <i class="fa-solid fa-magnifying-glass"></i>
                </span>
            </div>

            <!-- Shift Filter -->
            <div>
                <select name="shift_id" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                    <option value="">جميع الورديات</option>
                    @foreach($shifts as $shift)
                        <option value="{{ $shift->id }}" {{ request('shift_id') == $shift->id ? 'selected' : '' }}>
                            {{ $shift->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Department Filter -->
            <div>
                <select name="department" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                    <option value="">جميع الأقسام</option>
                    @foreach($departments as $dept)
                        <option value="{{ $dept }}" {{ request('department') == $dept ? 'selected' : '' }}>
                            {{ $dept }}
                        </option>
                    @endforeach
                </select>
            </div>

            <!-- Status Filter -->
            <div>
                <select name="status" class="w-full bg-slate-50 border border-slate-300 rounded-xl px-3 py-2.5 text-xs text-slate-700 focus:outline-none focus:border-brand-500 focus:bg-white">
                    <option value="">جميع الحالات</option>
                    <option value="active" {{ request('status') == 'active' ? 'selected' : '' }}>نشط</option>
                    <option value="inactive" {{ request('status') == 'inactive' ? 'selected' : '' }}>غير نشط / معطل</option>
                    <option value="on_leave" {{ request('status') == 'on_leave' ? 'selected' : '' }}>في إجازة</option>
                    <option value="terminated" {{ request('status') == 'terminated' ? 'selected' : '' }}>تم إنهاء الخدمة</option>
                </select>
            </div>

            <!-- Submit Filters Button -->
            <div class="flex items-center gap-2">
                <button type="submit" class="flex-1 bg-slate-800 hover:bg-slate-900 text-white font-bold py-2.5 px-4 rounded-xl text-xs transition-colors flex items-center justify-center gap-1.5">
                    <i class="fa-solid fa-filter text-xs"></i>
                    <span>تصفية</span>
                </button>
                @if(request()->hasAny(['search', 'shift_id', 'department', 'status']))
                    <a href="{{ route('admin.employees.index') }}" class="p-2.5 bg-slate-100 hover:bg-slate-200 text-slate-600 rounded-xl text-xs transition-colors" title="إعادة تعيين">
                        <i class="fa-solid fa-xmark"></i>
                    </a>
                @endif
            </div>
        </form>
    </div>

    <!-- Employees Table -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-right border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-slate-600 text-xs font-bold">
                        <th class="py-3.5 px-6">الموظف</th>
                        <th class="py-3.5 px-6">الوظيفة والقسم</th>
                        <th class="py-3.5 px-6">الوردية</th>
                        <th class="py-3.5 px-6">الراتب</th>
                        <th class="py-3.5 px-6">حالة الحساب</th>
                        <th class="py-3.5 px-6">حالة الجهاز</th>
                        <th class="py-3.5 px-6 text-center">الإجراءات</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse($employees as $employee)
                        @php
                            $isActive = ($employee->status->value === 'active') && ($employee->user?->is_active);
                        @endphp
                        <tr class="hover:bg-slate-50/70 transition-colors {{ ! $isActive ? 'bg-slate-50/40 opacity-80' : '' }}">
                            <!-- Employee Info -->
                            <td class="py-4 px-6">
                                <div class="flex items-center gap-3">
                                    <div class="w-10 h-10 rounded-xl {{ $isActive ? 'bg-emerald-50 text-emerald-700 border-emerald-200' : 'bg-slate-100 text-slate-500 border-slate-200' }} border flex items-center justify-center font-bold text-sm shrink-0">
                                        {{ mb_substr($employee->user?->name ?? 'م', 0, 1) }}
                                    </div>
                                    <div>
                                        <div class="flex items-center gap-2">
                                            <a href="{{ route('admin.employees.edit', $employee) }}" class="font-bold text-slate-800 hover:text-brand-600 transition-colors">
                                                {{ $employee->user?->name ?? '-' }}
                                            </a>
                                            @if(! $isActive)
                                                <span class="px-2 py-0.5 rounded text-[10px] font-extrabold bg-rose-50 text-rose-600 border border-rose-200">معطل</span>
                                            @endif
                                        </div>
                                        <div class="flex items-center gap-2 text-xs text-slate-400 mt-0.5">
                                            <span class="font-mono text-brand-700 font-semibold">{{ $employee->employee_code }}</span>
                                            <span>•</span>
                                            <span class="text-slate-500 font-mono"><i class="fa-solid fa-id-card text-[11px] text-slate-400 ml-0.5"></i>{{ $employee->national_id }}</span>
                                            @if($employee->nationality)
                                                <span>•</span>
                                                <span class="text-slate-500">{{ $employee->nationality }}</span>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                            </td>

                            <!-- Job Title & Dept -->
                            <td class="py-4 px-6">
                                <p class="font-semibold text-slate-800 text-xs">{{ $employee->job_title }}</p>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-md bg-slate-100 text-slate-600 text-[11px]">
                                    {{ $employee->department }}
                                </span>
                            </td>

                            <!-- Schedule & Shift Periods -->
                            <td class="py-4 px-6 text-xs text-slate-700">
                                @php
                                    $sched = $employee->workSchedule ?: null;
                                    $pCount = $sched?->periods?->count() ?? ($employee->shift ? 1 : 0);
                                @endphp
                                <div class="flex items-center gap-1.5">
                                    <span class="font-bold text-slate-800">{{ $sched?->name ?? ($employee->shift?->name ?? '-') }}</span>
                                    @if($pCount > 1)
                                        <span class="px-1.5 py-0.5 rounded text-[10px] font-bold bg-purple-50 text-purple-700 border border-purple-200">فترتين</span>
                                    @endif
                                </div>
                                <p class="text-[11px] text-slate-400 font-mono mt-0.5">
                                    @if($sched && $sched->periods->isNotEmpty())
                                        {{ $sched->periods->map(fn($p) => substr($p->start_time, 0, 5) . '-' . substr($p->end_time, 0, 5))->join(' | ') }}
                                    @elseif($employee->shift)
                                        {{ substr($employee->shift->start_time, 0, 5) . ' - ' . substr($employee->shift->end_time, 0, 5) }}
                                    @endif
                                </p>
                            </td>

                            <!-- Salary Info -->
                            <td class="py-4 px-6 text-xs">
                                <p class="font-bold text-slate-800 font-mono">{{ number_format((float) $employee->base_salary, 2) }} ر.س</p>
                                <span class="text-[11px] text-slate-500">{{ $employee->salary_type->label() }}</span>
                            </td>

                            <!-- Account Status Badge -->
                            <td class="py-4 px-6">
                                @if($isActive)
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-emerald-50 text-emerald-700 border border-emerald-200">
                                        <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                                        <span>نشط</span>
                                    </span>
                                @elseif($employee->status->value === 'on_leave')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-amber-50 text-amber-700 border border-amber-200">
                                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                                        <span>في إجازة</span>
                                    </span>
                                @elseif($employee->status->value === 'terminated')
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-slate-100 text-slate-600 border border-slate-200">
                                        <span class="w-2 h-2 rounded-full bg-slate-400"></span>
                                        <span>منهي الخدمة</span>
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold bg-rose-50 text-rose-700 border border-rose-200">
                                        <span class="w-2 h-2 rounded-full bg-rose-500"></span>
                                        <span>غير نشط</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Bound Device Status -->
                            <td class="py-4 px-6">
                                @if($employee->device_id)
                                    <div class="space-y-1">
                                        <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-bold bg-indigo-50 text-indigo-700 border border-indigo-200">
                                            <i class="fa-solid fa-mobile-screen-button text-[10px]"></i>
                                            <span>مقيد</span>
                                        </span>
                                        <p class="text-[11px] text-slate-500 font-mono truncate max-w-[140px]" title="{{ $employee->device_name ?? $employee->device_id }}">
                                            {{ $employee->device_name ?? substr($employee->device_id, 0, 12) . '...' }}
                                        </p>
                                    </div>
                                @else
                                    <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-md text-[11px] font-semibold bg-slate-100 text-slate-500">
                                        <i class="fa-solid fa-link-slash text-[10px]"></i>
                                        <span>حر</span>
                                    </span>
                                @endif
                            </td>

                            <!-- Action Buttons -->
                            <td class="py-4 px-6 text-center">
                                <div class="flex items-center justify-center gap-1">
                                    
                                    <!-- Toggle Status Button -->
                                    <form action="{{ route('admin.employees.toggle-status', $employee) }}" method="POST" class="inline">
                                        @csrf
                                        @if($isActive)
                                            <button type="submit" 
                                                    title="تعطيل الحساب وحظر الدخول" 
                                                    class="p-2 text-emerald-600 hover:text-rose-600 hover:bg-rose-50 rounded-lg transition-colors border border-transparent hover:border-rose-200">
                                                <i class="fa-solid fa-toggle-on text-lg"></i>
                                            </button>
                                        @else
                                            <button type="submit" 
                                                    title="تنشيط الحساب والسماح بالدخول" 
                                                    class="p-2 text-slate-400 hover:text-emerald-600 hover:bg-emerald-50 rounded-lg transition-colors border border-transparent hover:border-emerald-200">
                                                <i class="fa-solid fa-toggle-off text-lg"></i>
                                            </button>
                                        @endif
                                    </form>

                                    <!-- Edit Button -->
                                    <a href="{{ route('admin.employees.edit', $employee) }}" 
                                       title="تعديل بيانات الموظف" 
                                       class="p-2 text-slate-500 hover:text-brand-700 hover:bg-brand-50 rounded-lg transition-colors border border-transparent hover:border-brand-200">
                                        <i class="fa-solid fa-pen-to-square text-sm"></i>
                                    </a>

                                    <!-- Unbind Device Button (if bound) -->
                                    @if($employee->device_id)
                                        <form action="{{ route('admin.employees.reset-device', $employee) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من فك ربط جهاز هذا الموظف؟')">
                                            @csrf
                                            <button type="submit" title="فك ربط الجهاز" class="p-2 text-amber-600 hover:text-amber-800 hover:bg-amber-50 rounded-lg transition-colors border border-transparent hover:border-amber-200">
                                                <i class="fa-solid fa-unlock-keyhole text-sm"></i>
                                            </button>
                                        </form>
                                    @endif

                                    <!-- Delete Button with Confirm Dialog -->
                                    <form action="{{ route('admin.employees.destroy', $employee) }}" method="POST" onsubmit="return confirm('هل أنت متأكد من رغبتك في حذف الموظف ({{ $employee->user?->name ?? $employee->employee_code }}) ونقله للأرشيف؟')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" title="حذف الموظف" class="p-2 text-rose-500 hover:text-rose-700 hover:bg-rose-50 rounded-lg transition-colors border border-transparent hover:border-rose-200">
                                            <i class="fa-solid fa-trash-can text-sm"></i>
                                        </button>
                                    </form>

                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-12 text-center text-slate-400 text-xs">
                                <i class="fa-solid fa-users-slash text-3xl mb-2"></i>
                                <p>لم يتم العثور على أي موظفين مطابقين للبحث.</p>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        @if($employees->hasPages())
            <div class="p-4 border-t border-slate-100">
                {{ $employees->links() }}
            </div>
        @endif
    </div>

</div>
@endsection
