<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>كشف سجل الحضور والأحداث - {{ $employee->user?->name ?? $employee->employee_code }}</title>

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
            size: A4 portrait;
            margin: 8mm 8mm;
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
            <a href="{{ route('admin.reports.employee-detailed', ['employee' => $employee->id, 'date_from' => $periodStart, 'date_to' => $periodEnd]) }}" class="p-2 bg-slate-800 hover:bg-slate-700 text-slate-300 rounded-xl text-xs font-bold transition-colors flex items-center gap-1.5">
                <i class="fa-solid fa-arrow-right"></i>
                <span>العودة لصفحة الموظف</span>
            </a>
            <div class="h-5 w-px bg-slate-700"></div>
            <div>
                <h1 class="text-sm font-bold text-white leading-none">كشف سجل الحضور والأحداث: {{ $employee->user?->name ?? $employee->employee_code }}</h1>
                <p class="text-[11px] text-emerald-400 mt-0.5">الفترة: {{ $periodStart }} إلى {{ $periodEnd }}</p>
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
    <div class="max-w-4xl mx-auto my-6 p-8 bg-white rounded-3xl shadow-lg border border-slate-200 print:shadow-none print:border-none print:m-0 print:p-0" id="report-sheet">

        <!-- 1. Official Header -->
        <div class="pb-4 border-b-2 border-slate-900 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div class="flex items-center gap-4">
                <img src="{{ asset('images/logo.png') }}" alt="شعار الشركة" class="h-14 w-auto object-contain">
                <div>
                    <h2 class="text-base font-black text-slate-900 leading-tight">شركة أفق التقنية</h2>
                    <p class="text-xs text-slate-600 font-semibold mt-0.5">كشف سجل الحضور والأحداث وتدقيق الساعات الفردي</p>
                    <p class="text-[10px] text-slate-400 font-mono">نظام التحضير الذكي المؤتمت</p>
                </div>
            </div>

            <div class="text-left sm:text-left rtl:sm:text-left font-mono text-xs text-slate-600 space-y-0.5">
                <p><strong>فترة التقرير:</strong> {{ $periodStart }} إلى {{ $periodEnd }}</p>
                <p><strong>تاريخ الطباعة:</strong> {{ \Carbon\Carbon::now()->translatedFormat('Y-m-d H:i') }}</p>
                <p><strong>المشرف:</strong> {{ auth()->user()->name ?? 'مدير النظام' }}</p>
            </div>
        </div>

        <!-- 2. Employee Info Grid -->
        <div class="my-4 p-4 bg-slate-50 rounded-2xl border border-slate-200 grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
            <div>
                <span class="text-slate-400 block text-[10px]">اسم الموظف</span>
                <strong class="text-slate-900 text-sm">{{ $employee->user?->name ?? 'غير معروف' }}</strong>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">الرقم الوظيفي</span>
                <strong class="text-slate-800 font-mono">{{ $employee->employee_code }}</strong>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">القسم والمسمى</span>
                <strong class="text-slate-800">{{ $employee->department ?? '-' }} • {{ $employee->job_title ?? '-' }}</strong>
            </div>
            <div>
                <span class="text-slate-400 block text-[10px]">جدول الدوام</span>
                <strong class="text-slate-800">{{ $employee->workSchedule?->name ?? ($employee->shift?->name ?? 'دوام قياسي') }}</strong>
            </div>
        </div>

        <!-- 3. KPI Summary Boxes -->
        <div class="grid grid-cols-4 gap-2.5 mb-5">
            <div class="bg-slate-100 p-2.5 rounded-xl border border-slate-200 text-center">
                <p class="text-[10px] font-bold text-slate-500">الساعات المستهدفة</p>
                <p class="text-base font-black text-slate-800 font-mono">{{ number_format($metrics['total_scheduled_hours'], 1) }} س</p>
            </div>
            <div class="bg-blue-50/70 p-2.5 rounded-xl border border-blue-200 text-center">
                <p class="text-[10px] font-bold text-blue-700">الساعات المنجزة</p>
                <p class="text-base font-black text-blue-700 font-mono">{{ number_format($metrics['total_worked_hours'], 1) }} س</p>
            </div>
            <div class="bg-rose-50/70 p-2.5 rounded-xl border border-rose-200 text-center">
                <p class="text-[10px] font-bold text-rose-700">ساعات النقص (العجز)</p>
                <p class="text-base font-black text-rose-600 font-mono">
                    {{ $metrics['total_shortage_hours'] > 0 ? '-' . number_format($metrics['total_shortage_hours'], 1) : '0.0' }} س
                </p>
            </div>
            <div class="bg-emerald-50/80 p-2.5 rounded-xl border border-emerald-200 text-center">
                <p class="text-[10px] font-bold text-emerald-800">صافي الراتب المستحق</p>
                <p class="text-base font-black text-emerald-700 font-mono">{{ number_format($financials['net_salary'], 2) }} ر.س</p>
            </div>
        </div>

        <!-- 4. Day-by-Day Detailed Table -->
        <div class="overflow-x-auto mb-6">
            <table class="w-full text-right border-collapse border border-slate-300 text-[11px]">
                <thead>
                    <tr class="bg-slate-900 text-white font-bold text-[10px]">
                        <th class="p-1.5 border border-slate-700 text-center w-6">#</th>
                        <th class="p-1.5 border border-slate-700">التاريخ واليوم</th>
                        <th class="p-1.5 border border-slate-700 text-center">المطلوب</th>
                        <th class="p-1.5 border border-slate-700 text-center">الحضور</th>
                        <th class="p-1.5 border border-slate-700 text-center">الانصراف</th>
                        <th class="p-1.5 border border-slate-700 text-center">المنجز</th>
                        <th class="p-1.5 border border-slate-700 text-center">الفارق</th>
                        <th class="p-1.5 border border-slate-700 text-center">الحالة</th>
                        <th class="p-1.5 border border-slate-700">التفاصيل والأسباب</th>
                        <th class="p-1.5 border border-slate-700 text-center">الخصم</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 font-sans">
                    @foreach($dailyRecords as $index => $day)
                        @php
                            $isAbsent = $day['status_key'] === 'absent';
                            $isShortage = $day['status_key'] === 'shortage';
                            $isWeekend = $day['status_key'] === 'weekend';
                            
                            $rowBg = 'bg-white';
                            if ($isAbsent) $rowBg = 'bg-rose-50/50';
                            elseif ($isShortage) $rowBg = 'bg-amber-50/40';
                            elseif ($isWeekend) $rowBg = 'bg-slate-50 text-slate-400';
                        @endphp
                        <tr class="{{ $rowBg }}">
                            <td class="p-1.5 border border-slate-300 text-center font-mono font-bold text-slate-500">{{ $index + 1 }}</td>
                            <td class="p-1.5 border border-slate-300 font-mono whitespace-nowrap">
                                <span class="font-bold text-slate-900">{{ $day['date'] }}</span>
                                <span class="text-[9px] text-slate-500 block font-sans">{{ $day['day_name'] }}</span>
                            </td>
                            <td class="p-1.5 border border-slate-300 text-center font-mono">{{ $day['scheduled_hours'] > 0 ? number_format($day['scheduled_hours'], 1) : '-' }}</td>
                            <td class="p-1.5 border border-slate-300 text-center font-mono whitespace-nowrap">
                                {{ $day['check_in'] ? substr($day['check_in'], 0, 5) : '-' }}
                                @if($day['late_minutes'] > 0)
                                    <span class="block text-[8px] text-rose-600 font-sans font-bold">تأخير {{ $day['late_minutes'] }}د</span>
                                @endif
                            </td>
                            <td class="p-1.5 border border-slate-300 text-center font-mono whitespace-nowrap">
                                {{ $day['check_out'] ? substr($day['check_out'], 0, 5) : '-' }}
                                @if($day['early_leave_minutes'] > 0)
                                    <span class="block text-[8px] text-amber-600 font-sans font-bold">مبكر {{ $day['early_leave_minutes'] }}د</span>
                                @endif
                            </td>
                            <td class="p-1.5 border border-slate-300 text-center font-mono font-bold text-slate-900">
                                {{ $day['actual_worked_hours'] > 0 ? number_format($day['actual_worked_hours'], 2) : '0.00' }}
                            </td>
                            <td class="p-1.5 border border-slate-300 text-center font-mono whitespace-nowrap {{ $day['shortage_hours'] > 0 ? 'text-rose-600 font-bold' : ($day['overtime_hours'] > 0 ? 'text-emerald-700 font-bold' : 'text-slate-400') }}">
                                @if($day['shortage_hours'] > 0)
                                    -{{ number_format($day['shortage_hours'], 2) }}
                                @elseif($day['overtime_hours'] > 0)
                                    +{{ number_format($day['overtime_hours'], 2) }}
                                @else
                                    0.00
                                @endif
                            </td>
                            <td class="p-1.5 border border-slate-300 text-center whitespace-nowrap text-[10px]">
                                {{ $day['status_label'] }}
                            </td>
                            <td class="p-1.5 border border-slate-300 text-[10px]">
                                @php
                                    $details = array_merge($day['reasons'], $day['events']);
                                @endphp
                                @if(!empty($details))
                                    {{ implode(' • ', $details) }}
                                @elseif($day['scheduled_hours'] > 0 && $day['actual_worked_hours'] >= $day['scheduled_hours'])
                                    دوام ملتزم بالكامل
                                @else
                                    -
                                @endif
                            </td>
                            <td class="p-1.5 border border-slate-300 text-center font-mono text-rose-600 font-bold whitespace-nowrap">
                                {{ $day['deductions_amount'] > 0 ? '-' . number_format($day['deductions_amount'], 2) : '-' }}
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-slate-900 text-white font-bold text-[11px]">
                        <td colspan="2" class="p-2 text-right">الإجمالي للشهر</td>
                        <td class="p-2 text-center font-mono">{{ number_format($metrics['total_scheduled_hours'], 1) }}</td>
                        <td colspan="2"></td>
                        <td class="p-2 text-center font-mono text-emerald-400">{{ number_format($metrics['total_worked_hours'], 2) }}</td>
                        <td class="p-2 text-center font-mono text-amber-400">
                            {{ $metrics['total_shortage_hours'] > 0 ? '-' . number_format($metrics['total_shortage_hours'], 2) : '0.00' }}
                        </td>
                        <td class="p-2 text-center font-mono text-emerald-400">{{ $metrics['compliance_percentage'] }}%</td>
                        <td class="p-2 text-[10px]">{{ $metrics['absent_days'] }} غياب • {{ $metrics['total_late_minutes'] }} د تأخير</td>
                        <td class="p-2 text-center font-mono text-rose-300">
                            {{ $financials['total_deductions'] > 0 ? '-' . number_format($financials['total_deductions'], 2) : '0.00' }}
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>

        <!-- 5. Employee Acknowledgment & Signatures -->
        <div class="p-4 bg-slate-50 rounded-2xl border border-slate-200 mt-6 space-y-4">
            <div class="text-[11px] text-slate-600 text-justify leading-relaxed">
                <strong>إقرار وتعهد الموظف:</strong> أقر أنا الموظف الموضحة بياناتي أعلاه بصحة كافة الساعات وأوقات الحضور والانصراف وأيام الغياب وحالات التأخير والخصومات المترتبة عليها المسجلة بهذا الكشف للشهر المحدد، وبموافقتي على صافي الاستحقاق المالي.
            </div>

            <div class="grid grid-cols-2 gap-8 pt-2 text-center text-xs">
                <div>
                    <p class="font-bold text-slate-800">توقيع الموظف المقر بما فيه:</p>
                    <div class="h-10 border-b border-dashed border-slate-400 mt-2"></div>
                    <p class="text-[10px] text-slate-400 mt-1">الاسم والتوقيع</p>
                </div>
                <div>
                    <p class="font-bold text-slate-800">اعتماد إدارة الموارد البشرية:</p>
                    <div class="h-10 border-b border-dashed border-slate-400 mt-2"></div>
                    <p class="text-[10px] text-slate-400 mt-1">الختم والتوقيع</p>
                </div>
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
                margin:       [6, 6, 6, 6],
                filename:     'Employee_Audit_{{ $employee->employee_code }}_{{ $periodStart }}_to_{{ $periodEnd }}.pdf',
                image:        { type: 'jpeg', quality: 0.98 },
                html2canvas:  { scale: 2, useCORS: true, letterRendering: true },
                jsPDF:        { unit: 'mm', format: 'a4', orientation: 'portrait' }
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
