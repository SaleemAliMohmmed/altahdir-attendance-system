<?php

namespace App\Http\Controllers\Admin;

use App\Enums\EmployeeStatus;
use App\Enums\SalaryType;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;
use Illuminate\View\View;

class EmployeeController extends Controller
{
    /**
     * Display a listing of employees with search and filters.
     */
    public function index(Request $request): View
    {
        $query = Employee::with(['user', 'shift'])
            ->latest('id');

        // Search query
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->where('employee_code', 'like', "%{$search}%")
                  ->orWhere('national_id', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('job_title', 'like', "%{$search}%")
                  ->orWhere('department', 'like', "%{$search}%")
                  ->orWhereHas('user', function ($uq) use ($search) {
                      $uq->where('name', 'like', "%{$search}%")
                         ->orWhere('email', 'like', "%{$search}%");
                  });
            });
        }

        // Shift filter
        if ($shiftId = $request->input('shift_id')) {
            $query->where('shift_id', $shiftId);
        }

        // Department filter
        if ($department = $request->input('department')) {
            $query->where('department', $department);
        }

        // Status filter
        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $employees = $query->paginate(15)->withQueryString();
        $workSchedules = \App\Models\WorkSchedule::with('periods')->active()->get();
        $shifts = Shift::active()->get();
        $departments = Employee::select('department')->whereNotNull('department')->distinct()->pluck('department');

        return view('admin.employees.index', compact('employees', 'workSchedules', 'shifts', 'departments'));
    }

    /**
     * Show the form for creating a new employee.
     */
    public function create(): View
    {
        $workSchedules = \App\Models\WorkSchedule::with('periods')->active()->get();
        $shifts = Shift::active()->get();
        $suggestedCode = Employee::generateNextCode();

        return view('admin.employees.create', compact('workSchedules', 'shifts', 'suggestedCode'));
    }

    /**
     * Store a newly created employee and user account in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:6'],
            'employee_code' => ['nullable', 'string', 'max:50', 'unique:employees,employee_code'],
            'national_id' => ['required', 'string', 'max:50', 'unique:employees,national_id'],
            'nationality' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date'],
            'iqama_expiry_date' => ['nullable', 'date'],
            'phone' => ['required', 'string', 'max:20'],
            'job_title' => ['required', 'string', 'max:100'],
            'department' => ['required', 'string', 'max:100'],
            'work_schedule_id' => ['required', 'exists:work_schedules,id'],
            'salary_type' => ['required', new Enum(SalaryType::class)],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'work_hours_per_day' => ['nullable', 'numeric', 'min:1', 'max:24'],
            'date_of_joining' => ['required', 'date'],
        ], [
            'name.required' => 'يرجى إدخال اسم الموظف.',
            'email.required' => 'يرجى إدخال البريد الإلكتروني.',
            'email.unique' => 'البريد الإلكتروني مسجل مسبقاً في النظام.',
            'password.required' => 'يرجى إدخال كلمة المرور.',
            'password.min' => 'يجب ألا تقل كلمة المرور عن 6 أحرف.',
            'employee_code.unique' => 'الرقم الوظيفي مسجل مسبقاً لموظف آخر.',
            'national_id.required' => 'يرجى إدخال رقم الهوية الوطنية/الإقامة.',
            'national_id.unique' => 'رقم الهوية مسجل مسبقاً.',
            'phone.required' => 'يرجى إدخال رقم الجوال.',
            'job_title.required' => 'يرجى إدخال المسمى الوظيفي.',
            'department.required' => 'يرجى إدخال القسم/الإدارة.',
            'work_schedule_id.required' => 'يرجى اختيار جدول الدوام المخصص للموظف.',
            'base_salary.required' => 'يرجى تحديد الراتب الأساسي.',
            'date_of_joining.required' => 'يرجى تحديد تاريخ المباشرة.',
        ]);

        $employeeCode = ! empty($validated['employee_code'])
            ? $validated['employee_code']
            : Employee::generateNextCode();

        $schedule = \App\Models\WorkSchedule::with('periods')->find($validated['work_schedule_id']);

        DB::transaction(function () use ($validated, $employeeCode, $schedule) {
            $user = User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'role' => UserRole::EMPLOYEE,
                'is_active' => true,
            ]);

            Employee::create([
                'user_id' => $user->id,
                'work_schedule_id' => $validated['work_schedule_id'],
                'shift_id' => null,
                'employee_code' => $employeeCode,
                'national_id' => $validated['national_id'],
                'nationality' => $validated['nationality'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'iqama_expiry_date' => $validated['iqama_expiry_date'] ?? null,
                'phone' => $validated['phone'],
                'job_title' => $validated['job_title'],
                'department' => $validated['department'],
                'salary_type' => $validated['salary_type'],
                'base_salary' => $validated['base_salary'],
                'hourly_rate' => $validated['hourly_rate'] ?? null,
                'work_hours_per_day' => $validated['work_hours_per_day'] ?? ($schedule?->total_working_hours ?? 8.0),
                'date_of_joining' => $validated['date_of_joining'],
                'status' => EmployeeStatus::ACTIVE,
                'device_id' => null,
                'is_device_locked' => true,
            ]);
        });

        return redirect()->route('admin.employees.index')
            ->with('success', "تم إضافة الموظف ({$validated['name']}) بالرقم الوظيفي ({$employeeCode}) بنجاح.");
    }

    /**
     * Show the form for editing an existing employee.
     */
    public function edit(Employee $employee): View
    {
        $employee->load(['user', 'workSchedule.periods', 'shift']);
        $workSchedules = \App\Models\WorkSchedule::with('periods')->active()->get();
        $shifts = Shift::active()->get();

        return view('admin.employees.edit', compact('employee', 'workSchedules', 'shifts'));
    }

    /**
     * Update employee and linked user account details.
     */
    public function update(Request $request, Employee $employee): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($employee->user_id),
            ],
            'password' => ['nullable', 'string', 'min:6'],
            'employee_code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('employees', 'employee_code')->ignore($employee->id),
            ],
            'national_id' => [
                'required',
                'string',
                'max:50',
                Rule::unique('employees', 'national_id')->ignore($employee->id),
            ],
            'nationality' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date'],
            'iqama_expiry_date' => ['nullable', 'date'],
            'phone' => ['required', 'string', 'max:20'],
            'job_title' => ['required', 'string', 'max:100'],
            'department' => ['required', 'string', 'max:100'],
            'work_schedule_id' => ['required', 'exists:work_schedules,id'],
            'salary_type' => ['required', new Enum(SalaryType::class)],
            'base_salary' => ['required', 'numeric', 'min:0'],
            'hourly_rate' => ['nullable', 'numeric', 'min:0'],
            'work_hours_per_day' => ['nullable', 'numeric', 'min:1', 'max:24'],
            'date_of_joining' => ['required', 'date'],
            'status' => ['required', new Enum(EmployeeStatus::class)],
            'is_device_locked' => ['nullable', 'boolean'],
        ], [
            'name.required' => 'يرجى إدخال اسم الموظف.',
            'email.required' => 'يرجى إدخال البريد الإلكتروني.',
            'email.unique' => 'البريد الإلكتروني مستخدم بالفعل لموظف آخر.',
            'password.min' => 'كلمة المرور الجديدة يجب ألا تقل عن 6 أحرف.',
            'employee_code.required' => 'الرقم الوظيفي مطلوب.',
            'employee_code.unique' => 'الرقم الوظيفي مسجل مسبقاً لموظف آخر.',
            'national_id.required' => 'يرجى إدخال رقم الهوية/الإقامة.',
            'national_id.unique' => 'رقم الهوية مسجل مسبقاً لموظف آخر.',
            'phone.required' => 'يرجى إدخال رقم الجوال.',
            'job_title.required' => 'يرجى إدخال المسمى الوظيفي.',
            'department.required' => 'يرجى إدخال القسم/الإدارة.',
            'work_schedule_id.required' => 'يرجى اختيار جدول الدوام المخصص للموظف.',
            'base_salary.required' => 'يرجى تحديد الراتب الأساسي.',
            'date_of_joining.required' => 'يرجى تحديد تاريخ المباشرة.',
        ]);

        $schedule = \App\Models\WorkSchedule::with('periods')->find($validated['work_schedule_id']);

        DB::transaction(function () use ($validated, $employee, $request, $schedule) {
            // Update linked User
            $userData = [
                'name' => $validated['name'],
                'email' => $validated['email'],
                'is_active' => $validated['status'] === EmployeeStatus::ACTIVE->value || $validated['status'] === EmployeeStatus::ACTIVE,
            ];

            if (! empty($validated['password'])) {
                $userData['password'] = Hash::make($validated['password']);
            }

            $employee->user->update($userData);

            // If account was marked inactive or terminated, revoke mobile login tokens
            if (! $userData['is_active']) {
                $employee->user->tokens()->delete();
            }

            // Update Employee record
            $employee->update([
                'work_schedule_id' => $validated['work_schedule_id'],
                'shift_id' => null,
                'employee_code' => $validated['employee_code'],
                'national_id' => $validated['national_id'],
                'nationality' => $validated['nationality'] ?? null,
                'date_of_birth' => $validated['date_of_birth'] ?? null,
                'iqama_expiry_date' => $validated['iqama_expiry_date'] ?? null,
                'phone' => $validated['phone'],
                'job_title' => $validated['job_title'],
                'department' => $validated['department'],
                'salary_type' => $validated['salary_type'],
                'base_salary' => $validated['base_salary'],
                'hourly_rate' => $validated['hourly_rate'] ?? null,
                'work_hours_per_day' => $validated['work_hours_per_day'] ?? ($schedule?->total_working_hours ?? 8.0),
                'date_of_joining' => $validated['date_of_joining'],
                'status' => $validated['status'],
                'is_device_locked' => $request->boolean('is_device_locked'),
            ]);
        });

        return redirect()->route('admin.employees.index')
            ->with('success', "تم تحديث بيانات الموظف ({$validated['name']}) بنجاح.");
    }

    /**
     * Toggle employee account activation status (Active / Inactive).
     */
    public function toggleStatus(Employee $employee): RedirectResponse
    {
        $employee->load('user');

        $isCurrentlyActive = ($employee->status === EmployeeStatus::ACTIVE) && ($employee->user?->is_active);

        DB::transaction(function () use ($employee, $isCurrentlyActive) {
            if ($isCurrentlyActive) {
                // Deactivate
                $employee->update(['status' => EmployeeStatus::INACTIVE]);
                $employee->user?->update(['is_active' => false]);
                $employee->user?->tokens()->delete(); // Kick out from mobile app
            } else {
                // Activate
                $employee->update(['status' => EmployeeStatus::ACTIVE]);
                $employee->user?->update(['is_active' => true]);
            }
        });

        $employeeName = $employee->user->name ?? $employee->employee_code;
        $statusMsg = $isCurrentlyActive
            ? "تم تعطيل حساب الموظف ({$employeeName}) وحظر دخوله للتطبيق بنجاح."
            : "تم تنشيط وتفعيل حساب الموظف ({$employeeName}) بنجاح.";

        return back()->with('success', $statusMsg);
    }

    /**
     * Soft-delete an employee and disable login access.
     */
    public function destroy(Employee $employee): RedirectResponse
    {
        $employee->load('user');
        $employeeName = $employee->user->name ?? $employee->employee_code;

        DB::transaction(function () use ($employee) {
            // Deactivate and revoke login sessions
            if ($employee->user) {
                $employee->user->update(['is_active' => false]);
                $employee->user->tokens()->delete();
            }

            // Soft-delete employee
            $employee->delete();
        });

        return redirect()->route('admin.employees.index')
            ->with('success', "تم حذف الموظف ({$employeeName}) بأمان ونقله للأرشيف.");
    }

    /**
     * Unbind/Reset the mobile device attached to the employee.
     */
    public function resetDevice(Employee $employee): RedirectResponse
    {
        $employee->update([
            'device_id' => null,
            'device_model' => null,
            'device_name' => null,
            'is_device_locked' => true,
        ]);

        $employeeName = $employee->user->name ?? $employee->employee_code;

        return back()->with('success', "تم فك ربط الجهاز عن الموظف ({$employeeName}) بنجاح. سيتم ربط جهازه الجديد تلقائياً عند أول تسجيل دخول من هاتفه.");
    }

    /**
     * Toggle device lock enforcement.
     */
    public function toggleDeviceLock(Employee $employee): RedirectResponse
    {
        $newState = ! $employee->is_device_locked;
        $employee->update(['is_device_locked' => $newState]);

        $statusText = $newState ? 'مفعل (مقيد بجهاز واحد)' : 'معطل (دخول حر من أي جهاز)';

        return back()->with('success', "تم تعديل حالة تقييد الجهاز للموظف إلى: {$statusText}.");
    }
}
