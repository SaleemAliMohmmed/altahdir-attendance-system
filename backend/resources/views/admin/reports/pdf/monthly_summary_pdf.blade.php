<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $reportTitle }} ({{ $periodStart }} إلى {{ $periodEnd }})</title>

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
            size: A4 landscape;
            margin: 8mm 10mm;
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
    <header class="no-print sticky top-0 z-50 bg-slate-900 text-white shadow-xl border-b border-slate-800 px-6 py-3 flex flex-wrap items-center justify-between gap-4">
        <div class="flex items-center gap-3">
            <a href="{{ route('admin.reports.monthly-summary', request()->query()) }}" class="p-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-bold transition-colors flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-right"></i>
                <span>العودة للوحة التقارير</span>
            </a>
            <div class="h-5 w-px bg-slate-700"></div>
            <div>
                <h1 class="text-sm font-bold text-white leading-none">{{ $reportTitle }}</h1>
                <p class="text-[11px] text-emerald-400 mt-0.5">الفترة: {{ $periodStart }} إلى {{ $periodEnd }} • {{ $companyTotals['total_employees'] }} موظف</p>
            </div>
        </div>

        <div class="flex items-center gap-3">
            <button type="button" onclick="downloadPdfFile()" id="download-btn" class="px-4 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-lg shadow-emerald-600/30 transition-all flex items-center gap-2">
                <i class="fa-solid fa-file-arrow-down text-sm"></i>
                <span>تحميل ملف PDF</span>
            </button>

            <button type="button" onclick="window.print()" class="px-4 py-2 rounded-xl bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold shadow-lg shadow-blue-600/30 transition-all flex items-center gap-2">
                <i class="fa-solid fa-print text-sm"></i>
                <span>طباعة / حفظ</span>
            </button>
        </div>
    </header>

    <!-- Printable Paper Sheet -->
    <div class="max-w-7xl mx-auto my-6 p-8 bg-white rounded-3xl shadow-lg border border-slate-200 print:shadow-none print:border-none print:m-0 print:p-0" id="report-sheet">

        <!-- 1. Official Header -->
        <div class="pb-4 border-b-2 border-slate-900 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/logo.png') }}" alt="شعار الشركة" class="h-14 w-auto object-contain">
                <div>
                    <h2 class="text-base font-black text-slate-900 leading-tight">شركة أفق التقنية</h2>
                    <p class="text-xs text-slate-600 font-semibold mt-0.5">التقرير الشهري الختامي لمسير الساعات والرواتب المستحقة</p>
                    <p class="text-[10px] text-slate-400 font-mono">نظام التحضير الذكي المؤتمت</p>
                </div>
            </div>

            <div class="text-left sm:text-left rtl:sm:text-left font-mono text-xs text-slate-600 space-y-0.5">
                <p><strong>فترة المسير:</strong> {{ $periodStart }} إلى {{ $periodEnd }}</p>
                <p><strong>تاريخ التصدير:</strong> {{ \Carbon\Carbon::now()->translatedFormat('Y-m-d H:i') }}</p>
                <p><strong>مسؤول الاستخراج:</strong> {{ auth()->user()->name ?? 'مدير النظام' }}</p>
            </div>
        </div>

        <!-- 2. KPI Summary Boxes -->
        <div class="grid grid-cols-5 gap-3 my-4">
            <div class="bg-slate-50 p-2.5 rounded-xl border border-slate-200 text-center">
                <p class="text-[10px] font-bold text-slate-500">إجمالي الموظفين</p>
                <p class="text-base font-black text-slate-800 font-mono">{{ $companyTotals['total_employees'] }}</p>
            </div>
            <div class="bg-blue-50/60 p-2.5 rounded-xl border border-blue-200 text-center">
                <p class="text-[10px] font-bold text-blue-700">الساعات المنجزة / المطلوبة</p>
                <p class="text-base font-black text-blue-700 font-mono">{{ number_format($companyTotals['total_worked_hours'], 0) }} / {{ number_format($companyTotals['total_scheduled_hours'], 0) }} س</p>
            </div>
            <div class="bg-amber-50/60 p-2.5 rounded-xl border border-amber-200 text-center">
                <p class="text-[10px] font-bold text-amber-700">الساعات الناقصة (العجز)</p>
                <p class="text-base font-black text-amber-700 font-mono">-{{ number_format($companyTotals['total_shortage_hours'], 1) }} س</p>
            </div>
            <div class="bg-rose-50/60 p-2.5 rounded-xl border border-rose-200 text-center">
                <p class="text-[10px] font-bold text-rose-700">إجمالي الخصومات</p>
                <p class="text-base font-black text-rose-700 font-mono">{{ number_format($companyTotals['total_deductions'], 2) }} ر.س</p>
            </div>
            <div class="bg-emerald-50/80 p-2.5 rounded-xl border border-emerald-200 text-center">
                <p class="text-[10px] font-bold text-emerald-800">صافي الرواتب المستحقة</p>
                <p class="text-base font-black text-emerald-700 font-mono">{{ number_format($companyTotals['total_net_salaries'], 2) }} ر.س</p>
            </div>
        </div>

        <!-- 3. Full Data Table -->
        <div class="overflow-x-auto mb-6">
            <table class="w-full text-right border-collapse border border-slate-300 text-[11px]">
                <thead>
                    <tr class="bg-slate-900 text-white font-bold text-[10px]">
                        <th class="p-2 border border-slate-700 text-center w-8">#</th>
                        <th class="p-2 border border-slate-700">الموظف</th>
                        <th class="p-2 border border-slate-700 text-center">الكود</th>
                        <th class="p-2 border border-slate-700">القسم</th>
                        <th class="p-2 border border-slate-700 text-center">نظام الراتب</th>
                        <th class="p-2 border border-slate-700 text-center">المستهدف (س)</th>
                        <th class="p-2 border border-slate-700 text-center">المنجز (س)</th>
                        <th class="p-2 border border-slate-700 text-center">النقص (س)</th>
                        <th class="p-2 border border-slate-700 text-center">الإضافي</th>
                        <th class="p-2 border border-slate-700 text-center">الحضور/الغياب</th>
                        <th class="p-2 border border-slate-700 text-center">الأساسي</th>
                        <th class="p-2 border border-slate-700 text-center">الخصومات</th>
                        <th class="p-2 border border-slate-700 text-center">الصافي المستحق</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-sans">
                    @foreach($employeesSummary as $index => $item)
                        @php
                            $emp = $item['employee'];
                            $m = $item['metrics'];
                            $f = $item['financials'];
                        @endphp
                        <tr class="{{ $index % 2 === 0 ? 'bg-white' : 'bg-slate-50/70' }}">
                            <td class="p-2 border border-slate-300 text-center font-mono font-bold text-slate-500">{{ $index + 1 }}</td>
                            <td class="p-2 border border-slate-300 font-bold text-slate-900 whitespace-nowrap">{{ $emp->user?->name ?? 'غير معروف' }}</td>
                            <td class="p-2 border border-slate-300 text-center font-mono text-slate-600">{{ $emp->employee_code }}</td>
                            <td class="p-2 border border-slate-300 text-slate-700 whitespace-nowrap">{{ $emp->department ?? 'الإدارة' }}</td>
                            <td class="p-2 border border-slate-300 text-center whitespace-nowrap">{{ $f['salary_type'] }}</td>
                            <td class="p-2 border border-slate-300 text-center font-mono font-bold text-slate-800">{{ number_format($m['total_scheduled_hours'], 1) }}</td>
                            <td class="p-2 border border-slate-300 text-center font-mono font-black text-slate-900">{{ number_format($m['total_worked_hours'], 1) }}</td>
                            <td class="p-2 border border-slate-300 text-center font-mono whitespace-nowrap {{ $m['total_shortage_hours'] > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">
                                {{ $m['total_shortage_hours'] > 0 ? '-' . number_format($m['total_shortage_hours'], 1) : '0.0' }}
                            </td>
                            <td class="p-2 border border-slate-300 text-center font-mono whitespace-nowrap {{ $m['total_overtime_hours'] > 0 ? 'text-emerald-700 font-bold' : 'text-slate-400' }}">
                                {{ $m['total_overtime_hours'] > 0 ? '+' . number_format($m['total_overtime_hours'], 1) : '-' }}
                            </td>
                            <td class="p-2 border border-slate-300 text-center font-mono text-[10px] whitespace-nowrap">
                                <span class="text-emerald-700 font-bold">{{ $m['attended_days'] }}ح</span> / 
                                <span class="text-rose-600 font-bold">{{ $m['absent_days'] }}غ</span>
                            </td>
                            <td class="p-2 border border-slate-300 text-center font-mono">{{ number_format($f['base_salary'], 2) }}</td>
                            <td class="p-2 border border-slate-300 text-center font-mono {{ $f['total_deductions'] > 0 ? 'text-rose-600 font-bold' : 'text-slate-400' }}">
                                {{ $f['total_deductions'] > 0 ? '-' . number_format($f['total_deductions'], 2) : '0.00' }}
                            </td>
                            <td class="p-2 border border-slate-300 text-center font-mono font-black text-emerald-700 bg-emerald-50/50">
                                {{ number_format($f['net_salary'], 2) }} ر.س
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-slate-900 text-white font-bold text-[11px]">
                        <td colspan="5" class="p-2.5 text-right">الإجمالي العام لـ ({{ $companyTotals['total_employees'] }}) موظف</td>
                        <td class="p-2.5 text-center font-mono">{{ number_format($companyTotals['total_scheduled_hours'], 1) }}</td>
                        <td class="p-2.5 text-center font-mono text-emerald-400">{{ number_format($companyTotals['total_worked_hours'], 1) }}</td>
                        <td class="p-2.5 text-center font-mono text-amber-400">-{{ number_format($companyTotals['total_shortage_hours'], 1) }}</td>
                        <td class="p-2.5 text-center font-mono text-emerald-400">+{{ number_format($companyTotals['total_overtime_hours'], 1) }}</td>
                        <td class="p-2.5 text-center font-mono">{{ $companyTotals['total_absent_days'] }} غياب</td>
                        <td class="p-2.5 text-center font-mono">{{ number_format($companyTotals['total_base_salaries'], 2) }}</td>
                        <td class="p-2.5 text-center font-mono text-rose-300">-{{ number_format($companyTotals['total_deductions'], 2) }}</td>
                        <td class="p-2.5 text-center font-mono text-emerald-400 font-black">{{ number_format($companyTotals['total_net_salaries'], 2) }} ر.س</td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- 4. Official Signatures Block -->
        <div class="mt-8 pt-4 border-t border-slate-300 grid grid-cols-3 gap-6 text-center text-xs">
            <div>
                <p class="font-bold text-slate-700">إعداد / قسم الموارد البشرية</p>
                <div class="h-12 border-b border-dashed border-slate-400 mt-2"></div>
                <p class="text-[10px] text-slate-400 mt-1">التوقيع والتاريخ</p>
            </div>
            <div>
                <p class="font-bold text-slate-700">مراجعة / الإدارة المالية</p>
                <div class="h-12 border-b border-dashed border-slate-400 mt-2"></div>
                <p class="text-[10px] text-slate-400 mt-1">التوقيع والتاريخ</p>
            </div>
            <div>
                <p class="font-bold text-slate-700">اعتماد / المدير العام</p>
                <div class="h-12 border-b border-dashed border-slate-400 mt-2"></div>
                <p class="text-[10px] text-slate-400 mt-1">الختم والتوقيع</p>
            </div>
        </div>
    </div>

    <!-- html2pdf.js Script -->
    <script>
        function downloadPdfFile() {
            const element = document.getElementById('report-sheet');
            const btn = document.getElementById('download-btn');
            
            btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> جاري التوليد...';
            btn.disabled = true;

            const opt = {
                margin:       [6, 8, 6, 8],
                filename:     'Monthly_Payroll_Summary_{{ $periodStart }}_to_{{ $periodEnd }}.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true, letterRendering: true },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'landscape' }
            };

            html2pdf().set(opt).from(element).save().then(function(){
                btn.innerHTML = '<i class="fa-solid fa-file-arrow-down text-sm"></i> <span>تحميل ملف PDF</span>';
                btn.disabled = false;
            }).catch(function(err){
                console.error('PDF generation error', err);
                btn.innerHTML = '<i class="fa-solid fa-file-arrow-down text-sm"></i> <span>تحميل ملف PDF</span>';
                btn.disabled = false;
                window.print();
            });
        }

        @if($autoPrint)
            window.addEventListener('load', function() {
                setTimeout(function() {
                    window.print();
                }, 500);
            });
        @endif
    </script>
</body>
</html>
