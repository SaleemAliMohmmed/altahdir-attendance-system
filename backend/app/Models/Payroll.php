<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\PayrollStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Payroll extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'payroll_period_start',
        'payroll_period_end',
        'base_salary',
        'total_working_days',
        'actual_attended_days',
        'absent_days',
        'late_days',
        'total_late_minutes',
        'total_working_hours',
        'total_deductions',
        'total_bonuses',
        'net_salary',
        'status',
        'payment_method',
        'paid_at',
        'notes',
        'approved_by',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'payroll_period_start' => DateOnly::class,
            'payroll_period_end' => DateOnly::class,
            'base_salary' => 'decimal:2',
            'total_working_hours' => 'decimal:2',
            'total_deductions' => 'decimal:2',
            'total_bonuses' => 'decimal:2',
            'net_salary' => 'decimal:2',
            'status' => PayrollStatus::class,
            'paid_at' => 'datetime',
        ];
    }

    /**
     * The employee this payroll belongs to.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    /**
     * Deductions aggregated in this payroll period.
     */
    public function deductions(): HasMany
    {
        return $this->hasMany(Deduction::class);
    }

    /**
     * Admin user who approved the payroll.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Scope query to draft payrolls.
     */
    public function scopeDraft(Builder $query): Builder
    {
        return $query->where('status', PayrollStatus::DRAFT);
    }

    /**
     * Scope query to approved payrolls.
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', PayrollStatus::APPROVED);
    }

    /**
     * Scope query to paid payrolls.
     */
    public function scopePaid(Builder $query): Builder
    {
        return $query->where('status', PayrollStatus::PAID);
    }

    /**
     * Scope query for a given payroll calculation period.
     */
    public function scopeForPeriod(Builder $query, string $startDate, string $endDate): Builder
    {
        return $query->where('payroll_period_start', $startDate)
                     ->where('payroll_period_end', $endDate);
    }

    /**
     * Scope query for a specific employee.
     */
    public function scopeForEmployee(Builder $query, int $employeeId): Builder
    {
        return $query->where('employee_id', $employeeId);
    }
}
