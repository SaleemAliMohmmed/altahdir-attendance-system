<?php

namespace App\Models;

use App\Casts\DateOnly;
use App\Enums\AttendanceStatus;
use App\Enums\VerificationMethod;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Attendance extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'employee_id',
        'work_schedule_id',
        'shift_period_id',
        'shift_id',
        'date',
        'check_in_at',
        'check_out_at',
        'status',
        'verification_method',
        'check_in_device_id',
        'check_out_device_id',
        'check_in_ip',
        'check_out_ip',
        'check_in_location',
        'check_out_location',
        'late_minutes',
        'early_leave_minutes',
        'total_working_hours',
        'notes',
        'admin_override',
        'admin_notes',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string|class-string>
     */
    protected function casts(): array
    {
        return [
            'date' => DateOnly::class,
            'check_in_at' => 'datetime',
            'check_out_at' => 'datetime',
            'status' => AttendanceStatus::class,
            'verification_method' => VerificationMethod::class,
            'check_in_location' => 'array',
            'check_out_location' => 'array',
            'late_minutes' => 'integer',
            'early_leave_minutes' => 'integer',
            'total_working_hours' => 'decimal:2',
            'admin_override' => 'boolean',
        ];
    }

    /**
     * The employee who logged this attendance.
     */
    public function employee(): BelongsTo
    {
        return $this->belongsTo(Employee::class)->withTrashed();
    }

    /**
     * The work schedule governing this attendance.
     */
    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    /**
     * The specific shift period (e.g. morning / evening) of this attendance.
     */
    public function shiftPeriod(): BelongsTo
    {
        return $this->belongsTo(ShiftPeriod::class);
    }

    /**
     * The shift schedule governing this attendance record (legacy).
     */
    public function shift(): BelongsTo
    {
        return $this->belongsTo(Shift::class);
    }

    /**
     * Deductions triggered by this attendance log.
     */
    public function deductions(): HasMany
    {
        return $this->hasMany(Deduction::class);
    }

    /**
     * Scope query to today's date.
     */
    public function scopeForToday(Builder $query): Builder
    {
        return $query->whereDate('date', Carbon::today());
    }

    /**
     * Scope query to a specific date.
     */
    public function scopeForDate(Builder $query, string $date): Builder
    {
        return $query->whereDate('date', $date);
    }

    /**
     * Scope query within a date range.
     */
    public function scopeWithinPeriod(Builder $query, string $startDate, string $endDate): Builder
    {
        // whereDate keeps the end day inclusive on every driver (SQLite stores
        // date casts as 'Y-m-d H:i:s', which sorts after a plain 'Y-m-d').
        return $query->whereDate('date', '>=', $startDate)
            ->whereDate('date', '<=', $endDate);
    }

    /**
     * Scope query to late attendances.
     */
    public function scopeLate(Builder $query): Builder
    {
        return $query->where('status', AttendanceStatus::LATE);
    }

    /**
     * Scope query to absent records.
     */
    public function scopeAbsent(Builder $query): Builder
    {
        return $query->where('status', AttendanceStatus::ABSENT);
    }

    /**
     * Scope query to present attendances (including late and half_day).
     */
    public function scopePresent(Builder $query): Builder
    {
        return $query->whereIn('status', [
            AttendanceStatus::PRESENT,
            AttendanceStatus::LATE,
            AttendanceStatus::HALF_DAY,
        ]);
    }

    /**
     * Scope query for a specific employee.
     */
    public function scopeForEmployee(Builder $query, int $employeeId): Builder
    {
        return $query->where('employee_id', $employeeId);
    }

    /**
     * Calculate working hours between check-in and check-out with shift boundary clamping.
     */
    public function calculateWorkingHours(): float
    {
        if ($this->check_in_at && $this->check_out_at) {
            $shiftOrPeriod = $this->shiftPeriod ?: $this->shift;
            if ($shiftOrPeriod) {
                $dateStr = $this->date ? $this->date->format('Y-m-d') : $this->check_in_at->format('Y-m-d');
                $scheduledStart = \Carbon\Carbon::parse($dateStr . ' ' . $shiftOrPeriod->start_time);
                $scheduledEnd = \Carbon\Carbon::parse($dateStr . ' ' . $shiftOrPeriod->end_time);
                if ($scheduledEnd->lessThan($scheduledStart)) {
                    $scheduledEnd->addDay();
                }

                $effIn = $this->check_in_at->greaterThan($scheduledStart) ? $this->check_in_at : $scheduledStart;
                $effOut = $this->check_out_at->lessThan($scheduledEnd) ? $this->check_out_at : $scheduledEnd;

                if ($effOut->greaterThan($effIn)) {
                    $regMinutes = $effIn->diffInMinutes($effOut);
                    $maxHours = (float) $shiftOrPeriod->working_hours;
                    $calcHours = round($regMinutes / 60, 2);
                    return $maxHours > 0 ? min($maxHours, $calcHours) : $calcHours;
                }
                return 0.0;
            }

            $minutes = $this->check_in_at->diffInMinutes($this->check_out_at);
            return round($minutes / 60, 2);
        }

        return 0.0;
    }
}
