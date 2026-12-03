<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class ShiftPeriod extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'work_schedule_id',
        'name',
        'period_order',
        'start_time',
        'end_time',
        'check_in_start_time',
        'check_in_end_time',
        'check_out_start_time',
        'check_out_end_time',
        'grace_period_minutes',
        'working_hours',
        'is_attendance_open',
        'is_active',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'period_order' => 'integer',
            'grace_period_minutes' => 'integer',
            'working_hours' => 'decimal:2',
            'is_attendance_open' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Parent work schedule.
     */
    public function workSchedule(): BelongsTo
    {
        return $this->belongsTo(WorkSchedule::class);
    }

    /**
     * Attendance records under this shift period.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Scope a query to only include active periods.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Determine if current or provided time is within the allowed Check-in window.
     */
    public function isCheckInWindowOpen(?CarbonInterface $time = null): bool
    {
        if (! $this->is_active || ! $this->is_attendance_open) {
            return false;
        }

        $now = $time ? Carbon::parse($time) : Carbon::now();
        $today = $now->toDateString();

        $windowStart = Carbon::parse($today . ' ' . $this->check_in_start_time);
        $windowEnd = Carbon::parse($today . ' ' . $this->check_in_end_time);

        if ($windowEnd->lessThan($windowStart)) {
            if ($now->greaterThanOrEqualTo($windowStart)) {
                $windowEnd->addDay();
            } else {
                $windowStart->subDay();
            }
        }

        return $now->betweenIncluded($windowStart, $windowEnd);
    }

    /**
     * Determine if current or provided time is within the allowed Check-out window.
     */
    public function isCheckOutWindowOpen(?CarbonInterface $time = null): bool
    {
        if (! $this->is_active) {
            return false;
        }

        $now = $time ? Carbon::parse($time) : Carbon::now();
        $today = $now->toDateString();

        $windowStart = Carbon::parse($today . ' ' . $this->check_out_start_time);
        $windowEnd = Carbon::parse($today . ' ' . $this->check_out_end_time);

        if ($windowEnd->lessThan($windowStart)) {
            if ($now->greaterThanOrEqualTo($windowStart)) {
                $windowEnd->addDay();
            } else {
                $windowStart->subDay();
            }
        }

        return $now->betweenIncluded($windowStart, $windowEnd);
    }

    /**
     * Calculate late minutes given a check-in timestamp.
     */
    public function calculateLateMinutes(CarbonInterface $checkInTime): int
    {
        $today = $checkInTime->toDateString();
        $scheduledStart = Carbon::parse($today . ' ' . $this->start_time);
        $graceDeadline = $scheduledStart->copy()->addMinutes($this->grace_period_minutes);

        if ($checkInTime->greaterThan($graceDeadline)) {
            return $scheduledStart->diffInMinutes($checkInTime);
        }

        return 0;
    }

    /**
     * Compute working hours based on start_time and end_time.
     */
    public static function calculateWorkingHours(string $startTime, string $endTime): float
    {
        $start = Carbon::createFromFormat('H:i', substr($startTime, 0, 5));
        $end = Carbon::createFromFormat('H:i', substr($endTime, 0, 5));

        if ($end->lessThanOrEqualTo($start)) {
            $end->addDay();
        }

        return round($start->diffInMinutes($end) / 60, 2);
    }
}
