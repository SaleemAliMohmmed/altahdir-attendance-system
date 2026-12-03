<?php

namespace App\Models;

use App\Enums\EmployeeStatus;
use App\Enums\SalaryType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Employee extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'work_schedule_id',
        'shift_id',
        'employee_code',
        'national_id',
        'nationality',
        'date_of_birth',
        'iqama_expiry_date',
        'phone',
        'job_title',
        'department',
        'salary_type',
        'base_salary',
        'hourly_rate',
        'work_hours_per_day',
        'date_of_joining',
        'status',
        'device_id',
        'device_model',
        'device_name',
        'is_device_locked',
        'pin_code',
        'biometric_public_key',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'pin_code',
        'biometric_public_key',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'salary_type' => SalaryType::class,
            'status' => EmployeeStatus::class,
            'base_salary' => 'decimal:2',
            'hourly_rate' => 'decimal:2',
            'work_hours_per_day' => 'decimal:2',
            'date_of_joining' => 'date',
            'date_of_birth' => 'date',
            'iqama_expiry_date' => 'date',
            'is_device_locked' => 'boolean',
            'pin_code' => 'hashed',
        ];
    }

    /**
     * User authentication account linked to this employee.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Work schedule assigned to this employee (with one or more shift periods).
     */
    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    /**
     * Shift schedule assigned to this employee (legacy / fallback).
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /**
     * Daily attendance logs for this employee.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Deductions and penalties recorded for this employee.
     */
    public function deductions(): HasMany
    {
        return $this->hasMany(Deduction::class);
    }

    /**
     * Payroll records generated for this employee.
     */
    public function payrolls(): HasMany
    {
        return $this->hasMany(Payroll::class);
    }

    /**
     * Scope a query to only include active employees.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('status', EmployeeStatus::ACTIVE);
    }

    /**
     * Scope a query by department.
     */
    public function scopeByDepartment(Builder $query, string $department): Builder
    {
        return $query->where('department', $department);
    }

    /**
     * Scope a query to include only device-bound employees.
     */
    public function scopeDeviceBound(Builder $query): Builder
    {
        return $query->whereNotNull('device_id');
    }

    /**
     * Computed effective hourly rate.
     * For hourly employees: returns hourly_rate or base_salary.
     * For monthly employees: base_salary / (30 days * work_hours_per_day).
     */
    public function getEffectiveHourlyRateAttribute(): float
    {
        if ($this->salary_type === SalaryType::HOURLY) {
            return (float) ($this->hourly_rate ?: $this->base_salary);
        }

        $dailyHours = (float) ($this->work_hours_per_day ?: 8.0);
        $standardMonthlyHours = 30 * $dailyHours;

        return $standardMonthlyHours > 0 ? round((float) $this->base_salary / $standardMonthlyHours, 2) : 0.0;
    }

    /**
     * Check if a specific hardware device ID matches this employee's bound device.
     */
    public function matchesDevice(?string $deviceId): bool
    {
        if (! $this->is_device_locked || empty($this->device_id)) {
            return true;
        }

        return $this->device_id === $deviceId;
    }

    /**
     * Generate the next sequential employee code (e.g. EMP-1014).
     */
    public static function generateNextCode(): string
    {
        $lastEmployee = self::withTrashed()
            ->where('employee_code', 'LIKE', 'EMP-%')
            ->orderByRaw('CAST(SUBSTRING(employee_code, 5) AS UNSIGNED) DESC')
            ->first();

        if ($lastEmployee && preg_match('/EMP-(\d+)/', $lastEmployee->employee_code, $matches)) {
            $nextNumber = ((int) $matches[1]) + 1;
        } else {
            $maxId = self::withTrashed()->max('id') ?? 0;
            $nextNumber = 1000 + $maxId + 1;
        }

        return 'EMP-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
    }
}
