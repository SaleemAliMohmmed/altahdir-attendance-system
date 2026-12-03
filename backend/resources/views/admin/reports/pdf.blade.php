<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $reportTitle }} - شركة أفق التقنية</title>

    <!-- Google Fonts: Cairo -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800;900&display=swap" rel="stylesheet">

    <!-- FontAwesome 6 -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">

    <!-- Tailwind CSS (CDN) -->
    <script src="https://cdn.tailwindcss.com"></script>

    <!-- html2pdf.js for Direct PDF File Download -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js"></script>

    <style>
        body {
            font-family: 'Cairo', sans-serif;
            -webkit-print-color-adjust: exact !important;
            print-color-adjust: exact !important;
        }

        @page {
            size: A4 {{ $orientation }};
            margin: 10mm 12mm;
        }

        @media print {
            .no-print {
                display: none !important;
            }
            body {
                background: #ffffff !important;
                padding: 0 !important;
            }
            .page-break {
                page-break-after: always;
            }
            table {
                page-break-inside: auto;
            }
            tr {
                page-break-inside: avoid;
                page-break-after: auto;
            }
            thead {
                display: table-header-group;
            }
            tfoot {
                display: table-footer-group;
            }
        }
    </style>
</head>
<body class="bg-slate-100 text-slate-800 antialiased min-h-screen">

    <!-- Floating Top Control Bar (No Print) -->
    <header class="no-print sticky top-0 z-50 bg-slate-900 text-white shadow-xl border-b border-slate-800 px-6 py-3.5 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.reports.index', request()->query()) }}" class="p-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-bold transition-colors flex items-center gap-1.5" title="العودة">
                <i class="fa-solid fa-arrow-right"></i>
                <span class="hidden sm:inline">العودة للوحة التقارير</span>
            </a>
            <div class="h-5 w-px bg-slate-700"></div>
            <div>
                <h1 class="text-sm font-bold text-white leading-none">معاينة وتصدير التقرير المخصص (PDF)</h1>
                <p class="text-[11px] text-emerald-400 mt-0.5">{{ $totalRecords }} سجل مضمن في هذا التقرير</p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <!-- Direct PDF Download Button -->
            <button type="button" onclick="downloadPdfFile()" id="download-btn" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-lg shadow-emerald-600/30 transition-all flex items-center gap-2">
                <i class="fa-solid fa-file-arrow-down text-sm"></i>
                <span>تحميل ملف PDF</span>
            </button>

            <!-- Native Browser Print / Save as PDF Button -->
            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-brand-600 hover:bg-brand-700 text-white text-xs font-bold shadow-lg shadow-brand-600/30 transition-all flex items-center gap-2">
                <i class="fa-solid fa-print text-sm"></i>
                <span>طباعة / حفظ كـ PDF</span>
            </button>
        </div>
    </header>

    <!-- Printable Paper Sheet -->
    <div class="max-w-6xl mx-auto my-6 p-8 bg-white rounded-3xl shadow-lg border border-slate-200 print:shadow-none print:border-none print:m-0 print:p-0" id="report-sheet">

        <!-- 1. Company Official Header -->
        @if($includeHeader)
            <div class="pb-5 border-b-2 border-slate-800 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
                <!-- Company Info & Logo -->
                <div class="flex items-center gap-4">
                    <img src="{{ asset('images/logo.png') }}" alt="شعار الشركة" class="h-16 w-auto object-contain">
                    <div>
                        <h2 class="text-lg font-black text-slate-900 leading-tight">شركة أفق التقنية</h2>
                        <p class="text-xs text-slate-600 font-semibold mt-0.5">منظومة التحضير الذكي وإدارة الرواتب المؤتمتة</p>
                        <p class="text-[10px] text-slate-400 font-mono mt-0.5">المملكة العربية السعودية</p>
                    </div>
                </div>

                <!-- Report Title & Date Meta -->
                <div class="text-left sm:text-left rtl:sm:text-left">
                    <div class="inline-block bg-slate-900 text-white px-4 py-1.5 rounded-xl text-sm font-black mb-1">
                        {{ $reportTitle }}
                    </div>
                    <div class="text-xs text-slate-500 space-y-0.5 mt-1 font-mono">
                        <p><strong>الفترة:</strong> {{ $filters['date_from'] }} إلى {{ $filters['date_to'] }}</p>
                        <p><strong>تاريخ التصدير:</strong> {{ \Carbon\Carbon::now()->translatedFormat('Y-m-d H:i') }}</p>
                        <p><strong>المسؤول:</strong> {{ auth()->user()->name ?? 'مدير النظام' }}</p>
                    </div>
                </div>
            </div>

            <!-- Active Filters Summary Line -->
            <div class="mt-3.5 mb-5 flex flex-wrap items-center gap-2 text-[11px] bg-slate-50 p-2.5 rounded-xl border border-slate-200">
                <span class="font-bold text-slate-700 flex items-center gap-1">
                    <i class="fa-solid fa-filter text-slate-400"></i> معايير التصفية:
                </span>
                @if($selectedEmployeeName)
                    <span class="px-2 py-0.5 rounded bg-emerald-100 text-emerald-800 font-semibold">الموظف: {{ $selectedEmployeeName }}</span>
                @else
                    <span class="px-2 py-0.5 rounded bg-slate-200 text-slate-700">كافة الموظفين</span>
                @endif

                @if(!empty($filters['department']))
                    <span class="px-2 py-0.5 rounded bg-blue-100 text-blue-800 font-semibold">القسم: {{ $filters['department'] }}</span>
                @endif

                @if(!empty($filters['status']))
                    <span class="px-2 py-0.5 rounded bg-amber-100 text-amber-800 font-semibold">الحالة: {{ $filters['status'] }}</span>
                @endif

                <span class="mr-auto font-mono font-bold text-slate-700">إجمالي النتائج: {{ $totalRecords }} سجل</span>
            </div>
        @endif

        <!-- 2. KPI Summary Boxes -->
        @if($includeKpis)
            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-3 mb-6">
                <!-- Total Records -->
                <div class="bg-slate-50 p-3 rounded-xl border border-slate-200 text-center">
                    <p class="text-[10px] font-bold text-slate-500">إجمالي السجلات</p>
                    <p class="text-lg font-black text-slate-800 font-mono">{{ $totalRecords }}</p>
                </div>
                <!-- On-Time -->
                <div class="bg-emerald-50/60 p-3 rounded-xl border border-emerald-200 text-center">
                    <p class="text-[10px] font-bold text-emerald-700">حاضر بالموعد</p>
                    <p class="text-lg font-black text-emerald-700 font-mono">{{ $presentOnTimeCount }}</p>
                </div>
                <!-- Late -->
                <div class="bg-amber-50/60 p-3 rounded-xl border border-amber-200 text-center">
                    <p class="text-[10px] font-bold text-amber-700">حالات التأخير</p>
                    <p class="text-lg font-black text-amber-700 font-mono">{{ $lateCount }}</p>
                </div>
                <!-- Absent -->
                <div class="bg-rose-50/60 p-3 rounded-xl border border-rose-200 text-center">
                    <p class="text-[10px] font-bold text-rose-700">حالات الغياب</p>
                    <p class="text-lg font-black text-rose-700 font-mono">{{ $absentCount }}</p>
                </div>
                <!-- Worked Hours -->
                <div class="bg-blue-50/60 p-3 rounded-xl border border-blue-200 text-center">
                    <p class="text-[10px] font-bold text-blue-700">ساعات العمل</p>
                    <p class="text-lg font-black text-blue-700 font-mono">{{ number_format($totalWorkedHours, 1) }} س</p>
                </div>
                <!-- Deductions -->
                <div class="bg-rose-50/80 p-3 rounded-xl border border-rose-200 text-center">
                    <p class="text-[10px] font-bold text-rose-700">إجمالي الخصومات</p>
                    <p class="text-lg font-black text-rose-700 font-mono">{{ number_format($totalDeductions, 2) }} ر.س</p>
                </div>
            </div>
        @endif

        <!-- 3. Report Records Table -->
        <div class="overflow-x-auto mb-6">
            <table class="w-full text-right border-collapse border border-slate-300 text-xs">
                <thead>
                    <tr class="bg-slate-900 text-white font-bold text-[11px]">
                        <th class="p-2 border border-slate-700 text-center w-8">#</th>
                        @if($columns['date'])
                            <th class="p-2 border border-slate-700 whitespace-nowrap">التاريخ واليوم</th>
                        @endif
                        @if($columns['employee'])
                            <th class="p-2 border border-slate-700 whitespace-nowrap">الموظف</th>
                        @endif
                        @if($columns['department'])
                            <th class="p-2 border border-slate-700 whitespace-nowrap">القسم</th>
                        @endif
                        @if($columns['job_title'])
                            <th class="p-2 border border-slate-700 whitespace-nowrap">المسمى</th>
                        @endif
                        @if($columns['shift'])
                            <th class="p-2 border border-slate-700 whitespace-nowrap">الوردية</th>
                        @endif
                        @if($columns['check_in'])
                            <th class="p-2 border border-slate-700 whitespace-nowrap">الحضور</th>
                        @endif
                        @if($columns['check_out'])
                            <th class="p-2 border border-slate-700 whitespace-nowrap">الانصراف</th>
                        @endif
                        @if($columns['hours'])
                            <th class="p-2 border border-slate-700 whitespace-nowrap text-center">الساعات</th>
                        @endif
                        @if($columns['status'])
                            <th class="p-2 border border-slate-700 whitespace-nowrap text-center">الحالة</th>
                        @endif
                        @if($columns['late'])
                            <th class="p-2 border border-slate-700 whitespace-nowrap text-center">التأخير</th>
                        @endif
                        @if($columns['deductions'])
                            <th class="p-2 border border-slate-700 whitespace-nowrap text-center">الخصم</th>
                        @endif
                        @if($columns['verification'])
                            <th class="p-2 border border-slate-700 whitespace-nowrap text-center">التحقق</th>
                        @endif
                        @if($columns['notes'])
                            <th class="p-2 border border-slate-700 whitespace-nowrap">الملاحظات</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200">
                    @forelse($attendances as $index => $att)
                        @php
                            $rowDeduction = (float) $att->deductions->sum('amount');
                        @endphp
                        <tr class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-slate-50/70' }}">
                            <td class="p-2 border border-slate-300 text-center font-mono font-bold text-slate-500">{{ $index + 1 }}</td>
                            
                            @if($columns['date'])
                                <td class="p-2 border border-slate-300 font-mono whitespace-nowrap">
                                    <span class="font-bold text-slate-800">{{ $att->date }}</span>
                                    <span class="block text-[10px] text-slate-500 font-sans">{{ \Carbon\Carbon::parse($att->date)->translatedFormat('l') }}</span>
                                </td>
                            @endif

                            @if($columns['employee'])
                                <td class="p-2 border border-slate-300 whitespace-nowrap">
                                    <p class="font-bold text-slate-800">{{ $att->employee?->user?->name ?? 'موظف سابق' }}</p>
                                    <p class="text-[10px] text-slate-500 font-mono">{{ $att->employee?->employee_code ?? '-' }}</p>
                                </td>
                            @endif

                            @if($columns['department'])
                                <td class="p-2 border border-slate-300 whitespace-nowrap text-slate-700">
                                    {{ $att->employee?->department ?? '-' }}
                                </td>
                            @endif

                            @if($columns['job_title'])
                                <td class="p-2 border border-slate-300 whitespace-nowrap text-slate-700">
                                    {{ $att->employee?->job_title ?? '-' }}
                                </td>
                            @endif

                            @if($columns['shift'])
                                <td class="p-2 border border-slate-300 whitespace-nowrap text-slate-700">
                                    {{ $att->shift?->name ?? '-' }}
                                </td>
                            @endif

                            @if($columns['check_in'])
                                <td class="p-2 border border-slate-300 font-mono font-bold text-slate-800 whitespace-nowrap">
                                    {{ $att->check_in_at ? \Carbon\Carbon::parse($att->check_in_at)->format('h:i A') : '-' }}
                                </td>
                            @endif

                            @if($columns['check_out'])
                                <td class="p-2 border border-slate-300 font-mono text-slate-700 whitespace-nowrap">
                                    {{ $att->check_out_at ? \Carbon\Carbon::parse($att->check_out_at)->format('h:i A') : '-' }}
                                </td>
                            @endif

                            @if($columns['hours'])
                                <td class="p-2 border border-slate-300 font-mono font-bold text-center whitespace-nowrap">
                                    {{ number_format((float) $att->total_working_hours, 2) }}
                                </td>
                            @endif

                            @if($columns['status'])
                                <td class="p-2 border border-slate-300 text-center whitespace-nowrap">
                                    @if($att->status->value === 'present')
                                        <span class="font-bold text-emerald-700">حاضر</span>
                                    @elseif($att->status->value === 'late')
                                        <span class="font-bold text-amber-700">متأخر</span>
                                    @elseif($att->status->value === 'absent')
                                        <span class="font-bold text-rose-700">غائب</span>
                                    @else
                                        <span class="font-bold text-slate-600">{{ $att->status->label() }}</span>
                                    @endif
                                </td>
                            @endif

                            @if($columns['late'])
                                <td class="p-2 border border-slate-300 text-center font-mono whitespace-nowrap">
                                    {{ $att->late_minutes > 0 ? $att->late_minutes . ' د' : '-' }}
                                </td>
                            @endif

                            @if($columns['deductions'])
                                <td class="p-2 border border-slate-300 text-center font-mono font-bold text-rose-600 whitespace-nowrap">
                                    {{ $rowDeduction > 0 ? number_format($rowDeduction, 2) : '-' }}
                                </td>
                            @endif

                            @if($columns['verification'])
                                <td class="p-2 border border-slate-300 text-center text-[10px] text-slate-600 whitespace-nowrap">
                                    {{ $att->verification_method?->label() ?? 'بصمة حيوية' }}
                                </td>
                            @endif

                            @if($columns['notes'])
                                <td class="p-2 border border-slate-300 text-slate-500 text-[10px]">
                                    {{ $att->admin_notes ?? $att->notes ?? '-' }}
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="14" class="p-6 text-center text-slate-400 font-bold">
                                لا توجد سجلات مطابقة للفلاتر المحددة في هذا التقرير.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- 4. Signatures and Approval Block -->
        @if($includeSignatures)
            <div class="mt-8 pt-6 border-t-2 border-slate-300 grid grid-cols-3 gap-6 text-center text-xs">
                <!-- HR Preparation -->
                <div class="space-y-6">
                    <p class="font-bold text-slate-700">إعداد / مسؤول الموارد البشرية</p>
                    <div class="h-10 border-b border-dotted border-slate-400 mx-6"></div>
                    <p class="text-[11px] text-slate-400 font-mono">التاريخ: ____ / ____ / 2026م</p>
                </div>

                <!-- Financial Review -->
                <div class="space-y-6">
                    <p class="font-bold text-slate-700">تدقيق / الإدارة المالية</p>
                    <div class="h-10 border-b border-dotted border-slate-400 mx-6"></div>
                    <p class="text-[11px] text-slate-400 font-mono">التاريخ: ____ / ____ / 2026م</p>
                </div>

                <!-- Executive Approval & Official Stamp -->
                <div class="space-y-6">
                    <p class="font-bold text-slate-900">اعتماد / المدير العام (الختم الرسمي)</p>
                    <div class="h-10 border-b border-dotted border-slate-400 mx-6"></div>
                    <p class="text-[11px] text-slate-400 font-mono">التاريخ: ____ / ____ / 2026م</p>
                </div>
            </div>
        @endif

        <!-- Document Footer Note -->
        <div class="mt-8 pt-3 border-t border-slate-200 flex items-center justify-between text-[10px] text-slate-400 font-mono">
            <span>منظومة التحضير والرواتب الذكية - شركة أفق التقنية</span>
            <span>تقرير صادر إلكترونياً ولا يتطلب توقيعاً خطياً في حال وجود الرمز الأمني</span>
            <span>صفحة 1 من 1</span>
        </div>

    </div>

    <!-- Scripts for Direct PDF Download and Auto Print -->
    <script>
        @if($autoPrint)
            window.addEventListener('load', function() {
                setTimeout(function() {
                    window.print();
                }, 400);
            });
        @endif

        function downloadPdfFile() {
            const btn = document.getElementById('download-btn');
            const originalText = btn.innerHTML;
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جاري التوليد...';
            btn.disabled = true;

            const element = document.getElementById('report-sheet');
            const opt = {
                margin:       [8, 10, 8, 10],
                filename:     '{{ str_replace(" ", "_", $reportTitle) }}_{{ date("Y-m-d") }}.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: '{{ $orientation }}' }
            };

            html2pdf().set(opt).from(element).save().then(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
            }).catch(() => {
                btn.innerHTML = originalText;
                btn.disabled = false;
                window.print();
            });
        }
    </script>
</body>
</html>
