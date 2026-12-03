<?php

namespace App\Models;

use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class WorkSchedule extends Model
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
        'type',
        'total_working_hours',
        'description',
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
            'total_working_hours' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Shift periods under this schedule.
     */
    public function periods(): HasMany
    {
        return $this->hasMany(ShiftPeriod::class)->orderBy('period_order');
    }

    /**
     * Active shift periods under this schedule.
     */
    public function activePeriods(): HasMany
    {
        return $this->hasMany(ShiftPeriod::class)->where('is_active', true)->orderBy('period_order');
    }

    /**
     * Employees assigned to this schedule.
     */
    public function employees(): HasMany
    {
        return $this->hasMany(Employee::class);
    }

    /**
     * Attendance records under this schedule.
     */
    public function attendances(): HasMany
    {
        return $this->hasMany(Attendance::class);
    }

    /**
     * Scope a query to only include active schedules.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Recalculate total working hours based on periods.
     */
    public function recalculateTotalHours(): float
    {
        $total = (float) $this->periods()->where('is_active', true)->sum('working_hours');
        $this->update(['total_working_hours' => $total]);
        return $total;
    }

    /**
     * Find the period that is currently in its check-in window or next upcoming.
     */
    public function getActiveOrNextCheckInPeriod(?CarbonInterface $time = null): ?ShiftPeriod
    {
        $now = $time ? Carbon::parse($time) : Carbon::now();
        $periods = $this->activePeriods;

        // 1. Check if any period has its check-in window open right now
        foreach ($periods as $period) {
            if ($period->isCheckInWindowOpen($now)) {
                return $period;
            }
        }

        // 2. Return first period by order as fallback if none is open
        return $periods->first();
    }
}
