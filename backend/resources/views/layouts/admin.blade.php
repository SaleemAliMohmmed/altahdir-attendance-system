<!DOCTYPE html>
<html lang="ar" dir="rtl" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'لوحة التحكم') - منظومة التحضير والرواتب الذكية</title>

    <!-- Google Fonts: Cairo -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@300;400;500;600;700;800;900&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Chart.js 4 (CDN) -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

    <!-- Alpine.js 3 (CDN) -->
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.8/dist/cdn.min.js"></script>

    <!-- Tailwind CSS (CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    fontFamily: {
                        sans: ['Cairo', 'sans-serif'],
                    },
                    colors: {
                        brand: {
                            50: '#ecfdf5',
                            100: '#d1fae5',
                            500: '#10b981',
                            600: '#059669',
                            700: '#047857',
                            800: '#065f46',
                            900: '#064e3b',
                        },
                        navy: {
                            800: '#1e293b',
                            900: '#0f172a',
                            950: '#020617',
                        }
                    }
                }
            }
        }
    </script>

    <style>
        [x-cloak] {
            display: none !important;
        }
        body {
            font-family: 'Cairo', sans-serif;
        }
        /* Custom scrollbar */
        ::-webkit-scrollbar {
            width: 6px;
            height: 6px;
        }
        ::-webkit-scrollbar-track {
            background: #f1f5f9;
        }
        ::-webkit-scrollbar-thumb {
            background: #cbd5e1;
            border-radius: 4px;
        }
        ::-webkit-scrollbar-thumb:hover {
            background: #94a3b8;
        }
    </style>
</head>
<body class="bg-slate-50 text-slate-800 antialiased h-full overflow-hidden flex flex-col">

    <div class="flex h-full overflow-hidden bg-slate-50">
        
        <!-- Mobile Sidebar Backdrop -->
        <div id="sidebar-backdrop" onclick="toggleSidebar()" class="fixed inset-0 bg-slate-900/60 z-40 hidden lg:hidden backdrop-blur-sm transition-opacity"></div>

        <!-- Sidebar -->
        <aside id="admin-sidebar" class="fixed lg:static inset-y-0 right-0 w-72 max-w-[85vw] bg-navy-900 text-white flex flex-col shrink-0 shadow-2xl lg:shadow-xl border-l border-slate-800 z-50 transition-transform duration-300 ease-in-out translate-x-full lg:translate-x-0 h-full">
            
            <!-- Brand Logo & Title -->
            <div class="p-5 border-b border-slate-800/80 flex items-center justify-between gap-3 shrink-0 bg-navy-950/20">
                <div class="flex items-center gap-3 min-w-0">
                    <div class="bg-white p-2 rounded-2xl shadow-md flex items-center justify-center shrink-0">
                        <img src="{{ asset('images/logo.png') }}" alt="شركة أفق التقنية" class="h-9 w-auto object-contain">
                    </div>
                    <div class="truncate">
                        <h1 class="font-black text-xs sm:text-sm text-white leading-tight truncate">شركة أفق التقنية</h1>
                        <p class="text-[10px] text-emerald-400 font-semibold mt-0.5 truncate">نظام التحضير وإدارة الرواتب</p>
                    </div>
                </div>

                <!-- Close Button (Mobile Only) -->
                <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 rounded-xl text-slate-400 hover:text-white hover:bg-slate-800 transition-colors shrink-0" title="إغلاق القائمة">
                    <i class="fa-solid fa-xmark text-lg"></i>
                </button>
            </div>

            <!-- Navigation Links -->
            <nav class="flex-1 px-4 py-5 space-y-1.5 overflow-y-auto">
                <a href="{{ route('admin.dashboard') }}" 
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.dashboard') ? 'bg-brand-600 text-white shadow-lg shadow-brand-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-chart-pie text-base w-5 text-center"></i>
                    <span>الرئيسية (لوحة التحكم)</span>
                </a>

                <a href="{{ route('admin.attendances.index') }}" 
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.attendances.*') ? 'bg-brand-600 text-white shadow-lg shadow-brand-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-clipboard-user text-base w-5 text-center"></i>
                    <span>سجلات التحضير اليومية</span>
                </a>

                <a href="{{ route('admin.employees.index') }}" 
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.employees.*') ? 'bg-brand-600 text-white shadow-lg shadow-brand-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-users text-base w-5 text-center"></i>
                    <span>إدارة الموظفين</span>
                </a>

                <a href="{{ route('admin.payrolls.index') }}" 
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.payrolls.*') ? 'bg-brand-600 text-white shadow-lg shadow-brand-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-money-check-dollar text-base w-5 text-center"></i>
                    <span>مسير الرواتب والخصومات</span>
                </a>

                <a href="{{ route('admin.reports.monthly-summary') }}" 
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.reports.*') ? 'bg-brand-600 text-white shadow-lg shadow-brand-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-chart-line text-base w-5 text-center"></i>
                    <span>التقارير ومسير الساعات</span>
                </a>

                <a href="{{ route('admin.shifts.index') }}" 
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.shifts.*') ? 'bg-brand-600 text-white shadow-lg shadow-brand-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-clock text-base w-5 text-center"></i>
                    <span>الورديات ومواعيد العمل</span>
                </a>

                <div class="pt-2 pb-1">
                    <div class="border-t border-slate-800/80 my-2"></div>
                </div>

                <a href="{{ route('admin.profile.edit') }}" 
                   class="flex items-center gap-3.5 px-4 py-3 rounded-xl text-sm font-semibold transition-all duration-200 {{ request()->routeIs('admin.profile.*') ? 'bg-brand-600 text-white shadow-lg shadow-brand-600/30' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fa-solid fa-user-gear text-base w-5 text-center text-emerald-400"></i>
                    <span>الملف الشخصي والإعدادات</span>
                </a>
            </nav>

            <!-- Admin User Profile & Logout Box -->
            <div class="p-4 border-t border-slate-800/80 bg-navy-950/70 shrink-0">
                <div class="flex items-center justify-between gap-2">
                    <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-3 hover:opacity-90 transition-opacity flex-1 min-w-0 group" title="تعديل الحساب الشخصي">
                        <div class="w-9 h-9 rounded-xl bg-brand-500/20 border border-brand-500/40 flex items-center justify-center text-brand-400 font-bold text-sm shrink-0 group-hover:scale-105 transition-transform">
                            {{ mb_substr(auth()->user()->name ?? 'A', 0, 1) }}
                        </div>
                        <div class="overflow-hidden min-w-0">
                            <p class="text-xs font-bold text-white truncate group-hover:text-emerald-300 transition-colors">{{ auth()->user()->name ?? 'مسؤول النظام' }}</p>
                            <p class="text-[11px] text-slate-400 truncate">{{ auth()->user()->email ?? '' }}</p>
                        </div>
                    </a>
                    
                    <div class="flex items-center shrink-0 gap-1">
                        <a href="{{ route('admin.profile.edit') }}" title="تعديل الحساب الشخصي" class="p-2 text-slate-400 hover:text-emerald-400 hover:bg-slate-800 rounded-lg transition-colors">
                            <i class="fa-solid fa-gear text-sm"></i>
                        </a>
                        <form action="{{ route('admin.logout') }}" method="POST" class="inline">
                            @csrf
                            <button type="submit" title="تسجيل الخروج" class="p-2 text-slate-400 hover:text-rose-400 hover:bg-slate-800 rounded-lg transition-colors">
                                <i class="fa-solid fa-right-from-bracket text-sm"></i>
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </aside>

        <!-- Main Content Wrapper -->
        <div class="flex-1 flex flex-col h-full min-w-0 overflow-hidden bg-slate-50">
            
            <!-- Topbar -->
            <header class="h-16 bg-white border-b border-slate-200 flex items-center justify-between px-4 lg:px-8 shadow-sm z-10 shrink-0">
                <div class="flex items-center gap-3">
                    <!-- Mobile Hamburger Button -->
                    <button type="button" onclick="toggleSidebar()" class="lg:hidden p-2 text-slate-600 hover:text-slate-900 hover:bg-slate-100 rounded-xl transition-colors">
                        <i class="fa-solid fa-bars text-lg"></i>
                    </button>

                    <div class="hidden sm:flex items-center gap-3">
                        <span class="text-slate-500 text-xs sm:text-sm font-medium">
                            <i class="fa-regular fa-calendar-days ml-1.5 text-brand-600"></i>
                            {{ \Carbon\Carbon::now()->translatedFormat('l، d F Y') }}
                        </span>
                        <span class="inline-block w-1.5 h-1.5 rounded-full bg-slate-300"></span>
                        <span class="text-[11px] font-bold px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 border border-emerald-200 flex items-center gap-1.5">
                            <span class="w-2 h-2 rounded-full bg-emerald-500 animate-pulse"></span>
                            النظام متصل
                        </span>
                    </div>
                </div>

                <div class="flex items-center gap-3">
                    <a href="{{ route('admin.employees.create') }}" class="hidden sm:inline-flex items-center gap-2 px-3.5 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-md shadow-brand-600/20 transition-all duration-150">
                        <i class="fa-solid fa-user-plus"></i>
                        <span>إضافة موظف</span>
                    </a>

                    <!-- Profile Quick Button -->
                    <a href="{{ route('admin.profile.edit') }}" class="flex items-center gap-2.5 px-3 py-1.5 rounded-xl border border-slate-200 hover:border-brand-500/50 hover:bg-slate-50 transition-all text-slate-700">
                        <div class="w-7 h-7 rounded-lg bg-slate-800 text-white flex items-center justify-center text-xs font-bold">
                            {{ mb_substr(auth()->user()->name ?? 'A', 0, 1) }}
                        </div>
                        <span class="text-xs font-bold hidden md:inline">{{ auth()->user()->name ?? 'المدير' }}</span>
                        <i class="fa-solid fa-chevron-left text-[10px] text-slate-400"></i>
                    </a>
                </div>
            </header>

            <!-- Scrollable Page Container -->
            <div class="flex-1 overflow-y-auto flex flex-col justify-between">
                <div>
                    <!-- Alerts Banner -->
                    <div class="px-4 lg:px-8 pt-6">
                        @if(session('success'))
                            <div class="flex items-center gap-3 p-4 rounded-2xl bg-emerald-50 border border-emerald-200 text-emerald-800 mb-4 shadow-sm">
                                <div class="w-8 h-8 rounded-xl bg-emerald-100 flex items-center justify-center text-emerald-600 shrink-0">
                                    <i class="fa-solid fa-circle-check text-lg"></i>
                                </div>
                                <p class="text-xs sm:text-sm font-bold">{{ session('success') }}</p>
                            </div>
                        @endif

                        @if(session('error'))
                            <div class="flex items-center gap-3 p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 mb-4 shadow-sm">
                                <div class="w-8 h-8 rounded-xl bg-rose-100 flex items-center justify-center text-rose-600 shrink-0">
                                    <i class="fa-solid fa-triangle-exclamation text-lg"></i>
                                </div>
                                <p class="text-xs sm:text-sm font-bold">{{ session('error') }}</p>
                            </div>
                        @endif

                        @if($errors->any())
                            <div class="p-4 rounded-2xl bg-rose-50 border border-rose-200 text-rose-800 mb-4 shadow-sm">
                                <div class="flex items-center gap-2 mb-2">
                                    <i class="fa-solid fa-circle-exclamation text-rose-600"></i>
                                    <span class="font-bold text-xs sm:text-sm">يرجى تصحيح الأخطاء التالية:</span>
                                </div>
                                <ul class="list-disc list-inside text-xs space-y-1 text-rose-700 mr-2">
                                    @foreach($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        @endif
                    </div>

                    <!-- Main Page View Content -->
                    <main class="px-4 lg:px-8 pb-12 pt-2">
                        @yield('content')
                    </main>
                </div>

                <!-- Footer -->
                <footer class="border-t border-slate-200 bg-white py-4 px-4 lg:px-8 text-center text-xs text-slate-400 mt-auto">
                    <div class="flex flex-col sm:flex-row items-center justify-between gap-2">
                        <p>© {{ date('Y') }} شركة أفق التقنية - جميع الحقوق محفوظة.</p>
                        <p class="text-[11px] text-slate-400">نظام إدارة الحضور والانصراف والرواتب المؤتمتة v1.0</p>
                    </div>
                </footer>
            </div>

        </div>
    </div>

    <!-- Mobile Sidebar Toggle Script -->
    <script>
        function toggleSidebar() {
            const sidebar = document.getElementById('admin-sidebar');
            const backdrop = document.getElementById('sidebar-backdrop');
            if (!sidebar || !backdrop) return;

            const isClosed = sidebar.classList.contains('translate-x-full');

            if (isClosed) {
                // Open sidebar smoothly
                sidebar.classList.remove('translate-x-full');
                sidebar.classList.add('translate-x-0');
                backdrop.classList.remove('hidden');
            } else {
                // Close sidebar smoothly
                sidebar.classList.add('translate-x-full');
                sidebar.classList.remove('translate-x-0');
                backdrop.classList.add('hidden');
            }
        }

        // Close sidebar on ESC key
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape') {
                const sidebar = document.getElementById('admin-sidebar');
                const backdrop = document.getElementById('sidebar-backdrop');
                if (sidebar && !sidebar.classList.contains('translate-x-full')) {
                    sidebar.classList.add('translate-x-full');
                    sidebar.classList.remove('translate-x-0');
                    if (backdrop) backdrop.classList.add('hidden');
                }
            }
        });
    </script>

    @stack('scripts')
</body>
</html>
