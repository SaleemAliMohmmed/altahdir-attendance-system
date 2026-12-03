@extends('layouts.admin')

@section('title', 'الملف الشخصي وإعدادات الحساب')

@section('content')
<div class="max-w-5xl mx-auto space-y-8 pb-8">

    <!-- Header Section -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 bg-gradient-to-l from-navy-900 to-slate-800 p-6 rounded-3xl text-white shadow-xl">
        <div class="flex items-center gap-4">
            <div class="w-16 h-16 rounded-2xl bg-brand-500/20 border border-brand-500/30 flex items-center justify-center text-brand-400 font-black text-2xl shadow-inner">
                {{ mb_substr($user->name ?? 'A', 0, 1) }}
            </div>
            <div>
                <div class="flex items-center gap-2.5">
                    <h2 class="text-xl sm:text-2xl font-black">{{ $user->name }}</h2>
                    <span class="px-3 py-0.5 rounded-full text-xs font-bold bg-emerald-500/20 text-emerald-300 border border-emerald-500/30">
                        {{ $user->isAdmin() ? 'مدير النظام العام' : 'مستخدم' }}
                    </span>
                </div>
                <p class="text-xs sm:text-sm text-slate-300 mt-1 flex items-center gap-2">
                    <i class="fa-regular fa-envelope text-brand-400"></i>
                    <span>{{ $user->email }}</span>
                    <span class="text-slate-500">•</span>
                    <span class="text-slate-400">عضو منذ {{ $user->created_at ? $user->created_at->translatedFormat('d F Y') : '-' }}</span>
                </p>
            </div>
        </div>

        <div>
            <a href="{{ route('admin.dashboard') }}" class="px-4 py-2.5 rounded-xl bg-white/10 hover:bg-white/20 text-white text-xs font-bold transition-all flex items-center gap-2">
                <i class="fa-solid fa-arrow-right"></i>
                <span>العودة للرئيسية</span>
            </a>
        </div>
    </div>

    <!-- Main Form Grid: Two Columns -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">

        <!-- Column 1: Basic Information -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
            <div class="p-6 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-user-pen"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-slate-800">البيانات الأساسية</h3>
                        <p class="text-xs text-slate-400 mt-0.5">تعديل الاسم والبريد الإلكتروني المسجل في النظام</p>
                    </div>
                </div>
            </div>

            <form action="{{ route('admin.profile.update') }}" method="POST" class="p-6 flex-1 flex flex-col justify-between space-y-6">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    <!-- Name Input -->
                    <div>
                        <label for="name" class="block text-xs font-bold text-slate-700 mb-2">
                            الاسم الكامل <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="text" 
                                   id="name" 
                                   name="name" 
                                   value="{{ old('name', $user->name) }}" 
                                   required 
                                   class="w-full pr-10 pl-4 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 transition-all text-slate-800 font-semibold outline-none @error('name') border-rose-500 bg-rose-50/20 @enderror"
                                   placeholder="أدخل الاسم الكامل">
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="fa-regular fa-user"></i>
                            </div>
                        </div>
                        @error('name')
                            <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Email Input -->
                    <div>
                        <label for="email" class="block text-xs font-bold text-slate-700 mb-2">
                            البريد الإلكتروني (اسم المستخدم للدخول) <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="email" 
                                   id="email" 
                                   name="email" 
                                   value="{{ old('email', $user->email) }}" 
                                   required 
                                   dir="ltr"
                                   class="w-full pr-10 pl-4 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 transition-all text-slate-800 font-semibold outline-none text-right @error('email') border-rose-500 bg-rose-50/20 @enderror"
                                   placeholder="admin@example.com">
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="fa-regular fa-envelope"></i>
                            </div>
                        </div>
                        @error('email')
                            <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Account Status Readonly Card -->
                    <div class="p-4 rounded-xl bg-slate-50 border border-slate-100 flex items-center justify-between text-xs">
                        <div class="flex items-center gap-2">
                            <i class="fa-solid fa-shield-halved text-emerald-600"></i>
                            <span class="font-bold text-slate-700">مستوى الصلاحية:</span>
                        </div>
                        <span class="font-extrabold text-emerald-700 bg-emerald-100/70 px-2.5 py-1 rounded-lg">مدير مسؤول (Super Admin)</span>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <button type="submit" class="w-full py-3 px-4 rounded-xl bg-brand-600 hover:bg-brand-700 text-white font-bold text-sm shadow-lg shadow-brand-600/20 transition-all duration-150 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-floppy-disk"></i>
                        <span>حفظ التعديلات الأساسية</span>
                    </button>
                </div>
            </form>
        </div>

        <!-- Column 2: Password & Security -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden flex flex-col justify-between">
            <div class="p-6 border-b border-slate-100">
                <div class="flex items-center gap-3">
                    <div class="w-10 h-10 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center text-lg">
                        <i class="fa-solid fa-key"></i>
                    </div>
                    <div>
                        <h3 class="text-base font-black text-slate-800">تغيير كلمة المرور</h3>
                        <p class="text-xs text-slate-400 mt-0.5">تحديث كلمة السر لحماية الحساب الإداري من الاختراق</p>
                    </div>
                </div>
            </div>

            <form action="{{ route('admin.profile.password') }}" method="POST" class="p-6 flex-1 flex flex-col justify-between space-y-6">
                @csrf
                @method('PUT')

                <div class="space-y-4">
                    <!-- Current Password -->
                    <div>
                        <label for="current_password" class="block text-xs font-bold text-slate-700 mb-2">
                            كلمة المرور الحالية <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="password" 
                                   id="current_password" 
                                   name="current_password" 
                                   required 
                                   class="w-full pr-10 pl-10 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 transition-all text-slate-800 font-semibold outline-none @error('current_password') border-rose-500 bg-rose-50/20 @enderror"
                                   placeholder="••••••••">
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="fa-solid fa-lock"></i>
                            </div>
                            <button type="button" onclick="togglePasswordVisibility('current_password', 'current_icon')" class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors">
                                <i id="current_icon" class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        @error('current_password')
                            <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- New Password -->
                    <div>
                        <label for="password" class="block text-xs font-bold text-slate-700 mb-2">
                            كلمة المرور الجديدة <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="password" 
                                   id="password" 
                                   name="password" 
                                   required 
                                   class="w-full pr-10 pl-10 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 transition-all text-slate-800 font-semibold outline-none @error('password') border-rose-500 bg-rose-50/20 @enderror"
                                   placeholder="أدخل 8 أحرف على الأقل">
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="fa-solid fa-shield-keyhole"></i>
                            </div>
                            <button type="button" onclick="togglePasswordVisibility('password', 'new_icon')" class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors">
                                <i id="new_icon" class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="text-xs text-rose-600 mt-1 font-semibold">{{ $message }}</p>
                        @enderror
                    </div>

                    <!-- Confirm New Password -->
                    <div>
                        <label for="password_confirmation" class="block text-xs font-bold text-slate-700 mb-2">
                            تأكيد كلمة المرور الجديدة <span class="text-rose-500">*</span>
                        </label>
                        <div class="relative">
                            <input type="password" 
                                   id="password_confirmation" 
                                   name="password_confirmation" 
                                   required 
                                   class="w-full pr-10 pl-10 py-3 text-sm bg-slate-50 border border-slate-200 rounded-xl focus:bg-white focus:border-brand-500 focus:ring-4 focus:ring-brand-500/10 transition-all text-slate-800 font-semibold outline-none"
                                   placeholder="أعد كتابة كلمة المرور">
                            <div class="absolute inset-y-0 right-0 pr-3.5 flex items-center pointer-events-none text-slate-400">
                                <i class="fa-solid fa-circle-check"></i>
                            </div>
                            <button type="button" onclick="togglePasswordVisibility('password_confirmation', 'confirm_icon')" class="absolute inset-y-0 left-0 pl-3.5 flex items-center text-slate-400 hover:text-slate-600 transition-colors">
                                <i id="confirm_icon" class="fa-regular fa-eye"></i>
                            </button>
                        </div>
                    </div>
                </div>

                <div class="pt-4 border-t border-slate-100">
                    <button type="submit" class="w-full py-3 px-4 rounded-xl bg-slate-800 hover:bg-slate-900 text-white font-bold text-sm shadow-lg shadow-slate-800/20 transition-all duration-150 flex items-center justify-center gap-2">
                        <i class="fa-solid fa-lock"></i>
                        <span>تحديث كلمة المرور</span>
                    </button>
                </div>
            </form>
        </div>

    </div>

    <!-- Security Tips Card -->
    <div class="bg-gradient-to-r from-emerald-500/10 via-teal-500/5 to-cyan-500/10 border border-emerald-200/60 rounded-2xl p-6 flex flex-col sm:flex-row items-start sm:items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-emerald-500 text-white flex items-center justify-center text-xl shrink-0 shadow-md shadow-emerald-500/30">
            <i class="fa-solid fa-shield-cat"></i>
        </div>
        <div>
            <h4 class="font-bold text-sm text-slate-800 mb-1">نصائح أمنية لحماية حساب الإدارة</h4>
            <p class="text-xs text-slate-600 leading-relaxed">
                احرص على استخدام كلمة مرور قوية تحتوي على مزيج من الأحرف الكبيرة والصغيرة والأرقام والرموز. تجنب مشاركة بيانات الدخول مع أي شخص لضمان دقة سجلات الحضور واحتساب الرواتب.
            </p>
        </div>
    </div>

</div>
@endsection

@push('scripts')
<script>
function togglePasswordVisibility(inputId, iconId) {
    const input = document.getElementById(inputId);
    const icon = document.getElementById(iconId);
    if (!input || !icon) return;

    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('fa-eye');
        icon.classList.add('fa-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('fa-eye-slash');
        icon.classList.add('fa-eye');
    }
}
</script>
@endpush
