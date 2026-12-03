<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Shift extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'code',
        'start_time',
        'end_time',
        'check_in_start_time',
        'check_in_end_time',
        'check_out_start_time',
        'check_out_end_time',
        'grace_period_minutes',
        'is_attendance_open',
        'working_hours',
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
            'grace_period_minutes' => 'integer',
            'is_attendance_open' => 'boolean',
            'working_hours' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Employees assigned to this shift.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Attendance records under this shift.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Scope a query to only include active shifts.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope a query to only include shifts where attendance is currently open.
     */
    public function scopeAttendanceOpen(Builder $query): Builder
    {
        return $query->where('is_active', true)->where('is_attendance_open', true);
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
