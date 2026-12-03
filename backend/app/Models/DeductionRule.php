<?php

namespace App\Models;

use App\Enums\DeductionType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DeductionRule extends Model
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
        'rate_type',
        'rate_value',
        'description',
        'is_active',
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
            'rate_value' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    /**
     * Deductions generated using this rule.
     */
    public function deductions(): HasMany
    {
        return $this->hasMany(Deduction::class, 'rule_id');
    }

    /**
     * Scope query to only active rules.
     */
    public function scopeActive(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope query by deduction type.
     */
    public function scopeByType(Builder $query, DeductionType|string $type): Builder
    {
        $value = $type instanceof DeductionType ? $type->value : $type;
        return $query->where('type', $value);
    }

    /**
     * Calculate penalty amount for an employee given late minutes or absence hours.
     */
    public function calculateAmount(Employee $employee, float $units = 1.0): float
    {
        return match ($this->rate_type) {
            'hourly_multiplier' => round($employee->effective_hourly_rate * (float) $this->rate_value * $units, 2),
            'percentage' => round(((float) $employee->base_salary * ((float) $this->rate_value / 100)) * $units, 2),
            default => (float) $this->rate_value * $units, // 'flat'
        };
    }
}
