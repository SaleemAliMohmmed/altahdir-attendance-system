<?php

namespace App\Models;

use App\Enums\DeductionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Deduction extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'payroll_id',
        'attendance_id',
        'rule_id',
        'type',
        'amount',
        'reason',
        'deduction_date',
        'is_approved',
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
            'type' => DeductionType::class,
            'amount' => 'decimal:2',
            'deduction_date' => 'date',
            'is_approved' => 'boolean',
        ];
    }

    /**
     * The employee penalized by this deduction.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    /**
     * The payroll period run this deduction is attached to.
     */
    public function payroll(): BelongsTo
    {
        return $this->belongsTo(Payroll::class);
    }

    /**
     * The specific attendance incident that caused this deduction.
     */
    public function attendance(): BelongsTo
    {
        return $this->belongsTo(Attendance::class);
    }

    /**
     * The deduction rule template used.
     */
    public function rule(): BelongsTo
    {
        return $this->belongsTo(DeductionRule::class, 'rule_id');
    }

    /**
     * The admin user who approved or manually recorded this deduction.
     */
    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    /**
     * Scope query to approved deductions.
     */
    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('is_approved', true);
    }

    /**
     * Scope query to pending deductions.
     */
    public function scopePending(Builder $query): Builder
    {
        return $query->where('is_approved', false);
    }

    /**
     * Scope query to deductions not yet attached to a payroll run.
     */
    public function scopeUnprocessed(Builder $query): Builder
    {
        return $query->whereNull('payroll_id')->where('is_approved', true);
    }

    /**
     * Scope query within a date range.
     */
    public function scopeWithinPeriod(Builder $query, string $startDate, string $endDate): Builder
    {
        return $query->whereBetween('deduction_date', [$startDate, $endDate]);
    }

    /**
     * Scope query for a specific employee.
     */
    public function scopeForEmployee(Builder $query, int $employeeId): Builder
    {
        return $query->where('employee_id', $employeeId);
    }
}
