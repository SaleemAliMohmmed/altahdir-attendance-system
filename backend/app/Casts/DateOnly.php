<?php

namespace App\Casts;

use Carbon\Carbon;
use Illuminate\Contracts\Database\Eloquent\CastsAttributes;
use Illuminate\Database\Eloquent\Model;

/**
 * Stores a calendar date as a plain "Y-m-d" string on every database driver.
 *
 * Laravel's built-in "date" cast writes "Y-m-d H:i:s". MySQL DATE columns
 * truncate that, but SQLite keeps the full string, so equality checks such as
 * where('payroll_period_start', '2026-09-01') or updateOrCreate() silently
 * stop matching there. Reads still return a Carbon instance (start of day).
 */
class DateOnly implements CastsAttributes
{
    public function get(Model $model, string $key, mixed $value, array $attributes): ?Carbon
    {
        return $value === null ? null : Carbon::parse($value)->startOfDay();
    }

    public function set(Model $model, string $key, mixed $value, array $attributes): ?string
    {
        return $value === null || $value === '' ? null : Carbon::parse($value)->toDateString();
    }
}
