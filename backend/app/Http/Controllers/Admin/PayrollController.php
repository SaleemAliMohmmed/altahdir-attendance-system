<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PayrollStatus;
use App\Http\Controllers\Controller;
use App\Models\Payroll;
use App\Services\PayrollService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PayrollController extends Controller
{
    /**
     * Display a listing of monthly payroll statements with filters and metrics.
     */
    public function index(Request $request): View
    {
        $periodStart = $request->input('period_start', Carbon::now()->startOfMonth()->toDateString());
        $periodEnd = $request->input('period_end', Carbon::now()->endOfMonth()->toDateString());

        $query = Payroll::with(['employee.user', 'employee.shift', 'approver', 'deductions'])
            ->where('payroll_period_start', $periodStart)
            ->where('payroll_period_end', $periodEnd)
            ->latest('id');

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        if ($search = $request->input('search')) {
            $query->whereHas('employee', function ($eq) use ($search) {
                $eq->where('employee_code', 'like', "%{$search}%")
                   ->orWhereHas('user', function ($uq) use ($search) {
                       $uq->where('name', 'like', "%{$search}%");
                   });
            });
        }

        $payrolls = $query->paginate(20)->withQueryString();

        // Calculate period metrics
        $allPeriodPayrolls = Payroll::where('payroll_period_start', $periodStart)
            ->where('payroll_period_end', $periodEnd)
            ->get();

        $metrics = [
            'total_count' => $allPeriodPayrolls->count(),
            'total_base' => (float) $allPeriodPayrolls->sum('base_salary'),
            'total_deductions' => (float) $allPeriodPayrolls->sum('total_deductions'),
            'total_net' => (float) $allPeriodPayrolls->sum('net_salary'),
            'draft_count' => $allPeriodPayrolls->where('status', PayrollStatus::DRAFT)->count(),
            'approved_count' => $allPeriodPayrolls->where('status', PayrollStatus::APPROVED)->count(),
            'paid_count' => $allPeriodPayrolls->where('status', PayrollStatus::PAID)->count(),
        ];

        return view('admin.payrolls.index', compact(
            'payrolls',
            'periodStart',
            'periodEnd',
            'metrics'
        ));
    }

    /**
     * Generate or recalculate payrolls for all active employees for the selected period.
     */
    public function generate(Request $request, PayrollService $payrollService): RedirectResponse
    {
        $validated = $request->validate([
            'period_start' => ['required', 'date'],
            'period_end' => ['required', 'date', 'after_or_equal:period_start'],
        ], [
            'period_start.required' => 'يرجى تحديد بداية الفترة.',
            'period_end.required' => 'يرجى تحديد نهاية الفترة.',
            'period_end.after_or_equal' => 'تاريخ نهاية الفترة يجب أن يكون بعد أو مساوياً لتاريخ البداية.',
        ]);

        $generated = $payrollService->generateMonthlyPayroll(
            $validated['period_start'],
            $validated['period_end'],
            auth()->id()
        );

        return redirect()->route('admin.payrolls.index', [
            'period_start' => $validated['period_start'],
            'period_end' => $validated['period_end'],
        ])->with('success', "تم احتساب وتحديث مسيرات الرواتب بنجاح لعدد ({$generated->count()}) موظف.");
    }

    /**
     * Approve a draft payroll record.
     */
    public function approve(Payroll $payroll, PayrollService $payrollService): RedirectResponse
    {
        $payrollService->approvePayroll($payroll, auth()->id());

        return back()->with('success', "تم اعتماد مسير الراتب للموظف ({$payroll->employee->user->name}) بنجاح.");
    }

    /**
     * Mark an approved payroll record as paid.
     */
    public function markAsPaid(Request $request, Payroll $payroll, PayrollService $payrollService): RedirectResponse
    {
        $paymentMethod = $request->input('payment_method', 'تحويل بنكي');
        $notes = $request->input('notes');

        $payrollService->markAsPaid($payroll, $paymentMethod, $notes);

        return back()->with('success', "تم تسجيل صرف راتب الموظف ({$payroll->employee->user->name}) بنجاح عبر {$paymentMethod}.");
    }
}
