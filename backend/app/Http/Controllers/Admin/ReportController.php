<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AttendanceStatus;
use App\Enums\EmployeeStatus;
use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\Deduction;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\WorkSchedule;
use App\Services\TimesheetCalculationService;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Response;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportController extends Controller
{
    /**
     * Display the comprehensive interactive attendance and financial reports page.
     */
    public function index(Request $request): View
    {
        $filters = $this->extractFilters($request);
        $query = $this->buildReportQuery($filters);

        // Calculate KPI summary metrics for the filtered dataset
        $summaryQuery = clone $query;
        $totalRecords = $summaryQuery->count();

        $presentOnTimeCount = (clone $summaryQuery)->where('status', AttendanceStatus::PRESENT)->count();
        $lateCount = (clone $summaryQuery)->where('status', AttendanceStatus::LATE)->count();
        $absentCount = (clone $summaryQuery)->where('status', AttendanceStatus::ABSENT)->count();
        $totalLateMinutes = (int) (clone $summaryQuery)->sum('late_minutes');
        $totalWorkedHours = (float) (clone $summaryQuery)->sum('total_working_hours');

        // Deductions sum for attendances in this query
        $attendanceIds = (clone $summaryQuery)->pluck('id');
        $totalDeductions = (float) Deduction::whereIn('attendance_id', $attendanceIds)->sum('amount');

        $onTimeRate = $totalRecords > 0 ? round(($presentOnTimeCount / $totalRecords) * 100, 1) : 0;

        // Paginate records
        $attendances = $query->latest('date')->latest('check_in_at')->paginate(25)->withQueryString();

        // Dropdown options
        $employees = Employee::with('user')->where('status', EmployeeStatus::ACTIVE)->get()->sortBy('user.name');
        $departments = Employee::select('department')->whereNotNull('department')->distinct()->pluck('department');
        $shifts = Shift::all();
        $workSchedules = WorkSchedule::where('is_active', true)->get();
        $statuses = AttendanceStatus::cases();

        return view('admin.reports.index', compact(
            'attendances',
            'employees',
            'departments',
            'shifts',
            'workSchedules',
            'statuses',
            'filters',
            'totalRecords',
            'presentOnTimeCount',
            'lateCount',
            'absentCount',
            'totalLateMinutes',
            'totalWorkedHours',
            'totalDeductions',
            'onTimeRate'
        ));
    }

    /**
     * Display the Monthly Final Summary Report (Total Hours Worked vs Target Hours & Payable Salary for all employees).
     */
    public function monthlySummary(Request $request, TimesheetCalculationService $timesheetService): View
    {
        $filters = $this->extractFilters($request);
        $summaryData = $timesheetService->getCompanyMonthlySummary($filters);

        $departments = Employee::select('department')->whereNotNull('department')->distinct()->pluck('department');
        $workSchedules = WorkSchedule::where('is_active', true)->get();

        return view('admin.reports.monthly_summary', [
            'periodStart' => $summaryData['period_start'],
            'periodEnd' => $summaryData['period_end'],
            'employeesSummary' => $summaryData['employees_summary'],
            'companyTotals' => $summaryData['company_totals'],
            'departments' => $departments,
            'workSchedules' => $workSchedules,
            'filters' => $filters,
        ]);
    }

    /**
     * Export Monthly Final Summary Report as an Excel-compatible CSV with UTF-8 BOM.
     */
    public function exportMonthlySummaryExcel(Request $request, TimesheetCalculationService $timesheetService): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $summaryData = $timesheetService->getCompanyMonthlySummary($filters);

        $filename = 'Monthly_Final_Summary_' . Carbon::now()->format('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return Response::stream(function () use ($summaryData) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF)); // UTF-8 BOM

            // Headers
            fputcsv($handle, [
                'الرقم الوظيفي',
                'اسم الموظف',
                'القسم / الإدارة',
                'المسمى الوظيفي',
                'جدول الدوام',
                'نوع الراتب',
                'الراتب الأساسي (ر.س)',
                'أيام الحضور',
                'أيام الغياب',
                'الساعات المستهدفة (س)',
                'الساعات المنجزة فعلياً (س)',
                'الساعات الناقصة (س)',
                'الساعات الإضافية (س)',
                'دقائق التأخير (د)',
                'نسبة الالتزام (%)',
                'إجمالي الخصومات (ر.س)',
                'صافي الراتب المستحق (ر.س)',
            ]);

            foreach ($summaryData['employees_summary'] as $item) {
                $emp = $item['employee'];
                $m = $item['metrics'];
                $f = $item['financials'];

                fputcsv($handle, [
                    $emp->employee_code ?? '-',
                    $emp->user?->name ?? 'غير معروف',
                    $emp->department ?? '-',
                    $emp->job_title ?? '-',
                    $emp->workSchedule?->name ?? ($emp->shift?->name ?? 'افتراضي'),
                    $f['salary_type'],
                    number_format($f['base_salary'], 2),
                    $m['attended_days'],
                    $m['absent_days'],
                    number_format($m['total_scheduled_hours'], 2),
                    number_format($m['total_worked_hours'], 2),
                    number_format($m['total_shortage_hours'], 2),
                    number_format($m['total_overtime_hours'], 2),
                    $m['total_late_minutes'],
                    $m['compliance_percentage'] . '%',
                    number_format($f['total_deductions'], 2),
                    number_format($f['net_salary'], 2),
                ]);
            }

            // Totals Row
            $t = $summaryData['company_totals'];
            fputcsv($handle, [
                'الإجمالي العام',
                'عدد الموظفين: ' . $t['total_employees'],
                '-',
                '-',
                '-',
                '-',
                number_format($t['total_base_salaries'], 2),
                '-',
                $t['total_absent_days'],
                number_format($t['total_scheduled_hours'], 2),
                number_format($t['total_worked_hours'], 2),
                number_format($t['total_shortage_hours'], 2),
                number_format($t['total_overtime_hours'], 2),
                $t['total_late_minutes'],
                $t['overall_compliance'] . '%',
                number_format($t['total_deductions'], 2),
                number_format($t['total_net_salaries'], 2),
            ]);

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Preview or Export Monthly Final Summary as a printable PDF view.
     */
    public function exportMonthlySummaryPdf(Request $request, TimesheetCalculationService $timesheetService): View
    {
        $filters = $this->extractFilters($request);
        $summaryData = $timesheetService->getCompanyMonthlySummary($filters);

        return view('admin.reports.pdf.monthly_summary_pdf', [
            'periodStart' => $summaryData['period_start'],
            'periodEnd' => $summaryData['period_end'],
            'employeesSummary' => $summaryData['employees_summary'],
            'companyTotals' => $summaryData['company_totals'],
            'filters' => $filters,
            'reportTitle' => $request->input('report_title', 'التقرير الشهري الختامي لمسير الساعات والرواتب المستحقة'),
            'autoPrint' => $request->boolean('auto_print', false),
        ]);
    }

    /**
     * Display the Detailed Day-by-Day Events & Hours Audit Report for a specific Employee.
     */
    public function employeeDetailed(
        Request $request,
        Employee $employee,
        TimesheetCalculationService $timesheetService
    ): View {
        $filters = $this->extractFilters($request);
        $timesheet = $timesheetService->getEmployeeMonthlyTimesheet($employee, $filters['date_from'], $filters['date_to']);

        // All active employees for fast switcher
        $allEmployees = Employee::with('user')->where('status', EmployeeStatus::ACTIVE)->get()->sortBy('user.name');

        return view('admin.reports.employee_detailed', [
            'employee' => $employee,
            'dailyRecords' => $timesheet['daily_records'],
            'metrics' => $timesheet['metrics'],
            'financials' => $timesheet['financials'],
            'periodStart' => $timesheet['period_start'],
            'periodEnd' => $timesheet['period_end'],
            'filters' => $filters,
            'allEmployees' => $allEmployees,
        ]);
    }

    /**
     * Export Employee Detailed Audit Timesheet as printable / downloadable PDF.
     */
    public function exportEmployeeDetailedPdf(
        Request $request,
        Employee $employee,
        TimesheetCalculationService $timesheetService
    ): View {
        $filters = $this->extractFilters($request);
        $timesheet = $timesheetService->getEmployeeMonthlyTimesheet($employee, $filters['date_from'], $filters['date_to']);

        return view('admin.reports.pdf.employee_detailed_pdf', [
            'employee' => $employee,
            'dailyRecords' => $timesheet['daily_records'],
            'metrics' => $timesheet['metrics'],
            'financials' => $timesheet['financials'],
            'periodStart' => $timesheet['period_start'],
            'periodEnd' => $timesheet['period_end'],
            'filters' => $filters,
            'reportTitle' => 'كشف سجل الحضور والأحداث وتدقيق الساعات الشهري',
            'autoPrint' => $request->boolean('auto_print', false),
        ]);
    }

    /**
     * Export Employee Detailed Audit Timesheet as Excel CSV.
     */
    public function exportEmployeeDetailedExcel(
        Request $request,
        Employee $employee,
        TimesheetCalculationService $timesheetService
    ): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $timesheet = $timesheetService->getEmployeeMonthlyTimesheet($employee, $filters['date_from'], $filters['date_to']);

        $filename = 'Employee_Audit_' . ($employee->employee_code ?: $employee->id) . '_' . Carbon::now()->format('Y-m-d') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return Response::stream(function () use ($employee, $timesheet) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            // Metadata info
            fputcsv($handle, ['اسم الموظف:', $employee->user?->name ?? 'غير معروف', 'الرقم الوظيفي:', $employee->employee_code]);
            fputcsv($handle, ['الفترة من:', $timesheet['period_start'], 'إلى:', $timesheet['period_end']]);
            fputcsv($handle, ['الساعات المستهدفة:', $timesheet['metrics']['total_scheduled_hours'], 'الساعات المنجزة:', $timesheet['metrics']['total_worked_hours'], 'الساعات الناقصة:', $timesheet['metrics']['total_shortage_hours']]);
            fputcsv($handle, ['الراتب الأساسي:', $timesheet['financials']['base_salary'], 'إجمالي الخصومات:', $timesheet['financials']['total_deductions'], 'صافي الراتب المستحق:', $timesheet['financials']['net_salary']]);
            fputcsv($handle, []);

            // Daily table headers
            fputcsv($handle, [
                'التاريخ',
                'اليوم',
                'الساعات المجدولة (س)',
                'وقت الحضور الفعلي',
                'وقت الانصراف الفعلي',
                'الساعات المنجزة (س)',
                'الساعات الناقصة (س)',
                'الساعات الإضافية (س)',
                'حالة اليوم',
                'دقائق التأخير',
                'دقائق الخروج المبكر',
                'الخصومات المترتبة (ر.س)',
                'الأسباب والتفاصيل',
            ]);

            foreach ($timesheet['daily_records'] as $day) {
                fputcsv($handle, [
                    $day['date'],
                    $day['day_name'],
                    number_format($day['scheduled_hours'], 2),
                    $day['check_in'] ?: '-',
                    $day['check_out'] ?: '-',
                    number_format($day['actual_worked_hours'], 2),
                    number_format($day['shortage_hours'], 2),
                    number_format($day['overtime_hours'], 2),
                    $day['status_label'],
                    $day['late_minutes'],
                    $day['early_leave_minutes'],
                    number_format($day['deductions_amount'], 2),
                    implode(' | ', array_merge($day['reasons'], $day['events'])),
                ]);
            }

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Preview customized PDF report in browser.
     */
    public function previewPdf(Request $request): View
    {
        $data = $this->preparePdfData($request);
        $data['autoPrint'] = false;

        return view('admin.reports.pdf', $data);
    }

    /**
     * Direct export customized PDF report with auto-print/download trigger.
     */
    public function exportPdf(Request $request): View
    {
        $data = $this->preparePdfData($request);
        $data['autoPrint'] = $request->boolean('auto_print', true);

        return view('admin.reports.pdf', $data);
    }

    /**
     * Helper to prepare all data, filters, columns, and metrics for PDF generation.
     */
    protected function preparePdfData(Request $request): array
    {
        $filters = $this->extractFilters($request);
        $query = $this->buildReportQuery($filters)->latest('date')->latest('check_in_at');

        $attendances = $query->get();

        // Metrics
        $totalRecords = $attendances->count();
        $presentOnTimeCount = $attendances->where('status', AttendanceStatus::PRESENT)->count();
        $lateCount = $attendances->where('status', AttendanceStatus::LATE)->count();
        $absentCount = $attendances->where('status', AttendanceStatus::ABSENT)->count();
        $totalLateMinutes = (int) $attendances->sum('late_minutes');
        $totalWorkedHours = (float) $attendances->sum('total_working_hours');

        $totalDeductions = (float) $attendances->reduce(function ($carry, $att) {
            return $carry + (float) $att->deductions->sum('amount');
        }, 0);

        $onTimeRate = $totalRecords > 0 ? round(($presentOnTimeCount / $totalRecords) * 100, 1) : 0;

        // Customization options
        $reportTitle = $request->input('report_title') ?: 'تقرير الحضور والانصراف والالتزام الوظيفي';
        $orientation = $request->input('orientation', 'landscape');
        $includeKpis = $request->has('include_kpis') ? $request->boolean('include_kpis') : true;
        $includeSignatures = $request->has('include_signatures') ? $request->boolean('include_signatures') : true;
        $includeHeader = $request->has('include_header') ? $request->boolean('include_header') : true;

        // Columns toggles
        $columns = [
            'date' => $request->has('col_date') ? $request->boolean('col_date') : true,
            'employee' => $request->has('col_employee') ? $request->boolean('col_employee') : true,
            'department' => $request->has('col_dept') ? $request->boolean('col_dept') : true,
            'job_title' => $request->has('col_job') ? $request->boolean('col_job') : true,
            'shift' => $request->has('col_shift') ? $request->boolean('col_shift') : true,
            'check_in' => $request->has('col_check_in') ? $request->boolean('col_check_in') : true,
            'check_out' => $request->has('col_check_out') ? $request->boolean('col_check_out') : true,
            'hours' => $request->has('col_hours') ? $request->boolean('col_hours') : true,
            'status' => $request->has('col_status') ? $request->boolean('col_status') : true,
            'late' => $request->has('col_late') ? $request->boolean('col_late') : true,
            'deductions' => $request->has('col_deductions') ? $request->boolean('col_deductions') : true,
            'verification' => $request->boolean('col_verification', false),
            'notes' => $request->boolean('col_notes', false),
        ];

        // Specific filtered employee name if selected
        $selectedEmployeeName = null;
        if (! empty($filters['employee_id'])) {
            $emp = Employee::withTrashed()->with('user')->find($filters['employee_id']);
            $selectedEmployeeName = $emp?->user?->name ?? $emp?->employee_code;
        }

        return compact(
            'attendances',
            'filters',
            'totalRecords',
            'presentOnTimeCount',
            'lateCount',
            'absentCount',
            'totalLateMinutes',
            'totalWorkedHours',
            'totalDeductions',
            'onTimeRate',
            'reportTitle',
            'orientation',
            'includeKpis',
            'includeSignatures',
            'includeHeader',
            'columns',
            'selectedEmployeeName'
        );
    }

    /**
     * Export the filtered report directly as a spreadsheet (Excel-compatible CSV with UTF-8 BOM).
     */
    public function exportExcel(Request $request): StreamedResponse
    {
        $filters = $this->extractFilters($request);
        $query = $this->buildReportQuery($filters)->latest('date')->latest('check_in_at');

        $filename = 'Attendance_Report_' . Carbon::now()->format('Y-m-d_His') . '.csv';

        $headers = [
            'Content-Type' => 'text/csv; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            'Pragma' => 'no-cache',
            'Cache-Control' => 'must-revalidate, post-check=0, pre-check=0',
            'Expires' => '0',
        ];

        return Response::stream(function () use ($query) {
            $handle = fopen('php://output', 'w');
            fprintf($handle, chr(0xEF).chr(0xBB).chr(0xBF));

            fputcsv($handle, [
                'رقم السجل',
                'التاريخ',
                'اليوم',
                'اسم الموظف',
                'الرقم الوظيفي',
                'القسم / الإدارة',
                'المسمى الوظيفي',
                'الوردية',
                'وقت الحضور',
                'وقت الانصراف',
                'ساعات العمل المنجزة',
                'حالة الحضور',
                'دقائق التأخير',
                'طريقة التحقق',
                'الخصومات المترتبة (ر.س)',
            ]);

            $query->chunk(200, function ($attendances) use ($handle) {
                foreach ($attendances as $att) {
                    $date = Carbon::parse($att->date);
                    $checkIn = $att->check_in_at ? Carbon::parse($att->check_in_at)->format('H:i:s') : '-';
                    $checkOut = $att->check_out_at ? Carbon::parse($att->check_out_at)->format('H:i:s') : '-';
                    $deductionsSum = (float) $att->deductions()->sum('amount');

                    fputcsv($handle, [
                        $att->id,
                        $att->date,
                        $date->translatedFormat('l'),
                        $att->employee?->user?->name ?? 'غير معروف',
                        $att->employee?->employee_code ?? '-',
                        $att->employee?->department ?? '-',
                        $att->employee?->job_title ?? '-',
                        $att->shift?->name ?? '-',
                        $checkIn,
                        $checkOut,
                        number_format((float) $att->total_working_hours, 2),
                        $att->status?->label() ?? $att->status?->value ?? '-',
                        $att->late_minutes ?: 0,
                        $att->verification_method?->label() ?? 'بصمة حيوية',
                        number_format($deductionsSum, 2),
                    ]);
                }
            });

            fclose($handle);
        }, 200, $headers);
    }

    /**
     * Extract and normalize filter parameters with presets.
     */
    protected function extractFilters(Request $request): array
    {
        $preset = $request->input('preset');
        $now = Carbon::now();

        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        if ($preset === 'today') {
            $dateFrom = $now->toDateString();
            $dateTo = $now->toDateString();
        } elseif ($preset === 'this_week') {
            $dateFrom = $now->copy()->startOfWeek(Carbon::SUNDAY)->toDateString();
            $dateTo = $now->copy()->endOfWeek(Carbon::THURSDAY)->toDateString();
        } elseif ($preset === 'this_month') {
            $dateFrom = $now->copy()->startOfMonth()->toDateString();
            $dateTo = $now->copy()->endOfMonth()->toDateString();
        } elseif ($preset === 'last_month') {
            $dateFrom = $now->copy()->subMonth()->startOfMonth()->toDateString();
            $dateTo = $now->copy()->subMonth()->endOfMonth()->toDateString();
        } else {
            // Default: current month start to end
            $dateFrom = $dateFrom ?: $now->copy()->startOfMonth()->toDateString();
            $dateTo = $dateTo ?: $now->copy()->endOfMonth()->toDateString();
        }

        return [
            'employee_id' => $request->input('employee_id'),
            'department' => $request->input('department'),
            'work_schedule_id' => $request->input('work_schedule_id'),
            'shift_id' => $request->input('shift_id'),
            'status' => $request->input('status'),
            'search' => $request->input('search'),
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'preset' => $preset,
        ];
    }

    /**
     * Build the Eloquent query applying all requested filters.
     */
    protected function buildReportQuery(array $filters): Builder
    {
        $query = Attendance::with(['employee.user', 'shift', 'workSchedule', 'shiftPeriod', 'deductions']);

        // Date range
        if (! empty($filters['date_from'])) {
            $query->whereDate('date', '>=', $filters['date_from']);
        }
        if (! empty($filters['date_to'])) {
            $query->whereDate('date', '<=', $filters['date_to']);
        }

        // Specific Employee
        if (! empty($filters['employee_id'])) {
            $query->where('employee_id', $filters['employee_id']);
        }

        // Department
        if (! empty($filters['department'])) {
            $query->whereHas('employee', function ($eq) use ($filters) {
                $eq->where('department', $filters['department']);
            });
        }

        // Work Schedule
        if (! empty($filters['work_schedule_id'])) {
            $query->where('work_schedule_id', $filters['work_schedule_id']);
        }

        // Shift
        if (! empty($filters['shift_id'])) {
            $query->where('shift_id', $filters['shift_id']);
        }

        // Attendance Status
        if (! empty($filters['status'])) {
            $query->where('status', $filters['status']);
        }

        return $query;
    }
}
