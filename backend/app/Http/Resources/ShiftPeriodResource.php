<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShiftPeriodResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'period_order' => (int) $this->period_order,
            'start_time' => substr($this->start_time, 0, 5),
            'end_time' => substr($this->end_time, 0, 5),
            'check_in_start_time' => substr($this->check_in_start_time, 0, 5),
            'check_in_end_time' => substr($this->check_in_end_time, 0, 5),
            'check_out_start_time' => substr($this->check_out_start_time, 0, 5),
            'check_out_end_time' => substr($this->check_out_end_time, 0, 5),
            'grace_period_minutes' => (int) $this->grace_period_minutes,
            'working_hours' => (float) $this->working_hours,
            'is_attendance_open' => (bool) $this->is_attendance_open,
            'is_active' => (bool) $this->is_active,
        ];
    }
}
