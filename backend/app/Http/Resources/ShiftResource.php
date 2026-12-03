<?php

namespace App\Http\Resources;

use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class ShiftResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        $now = Carbon::now();

        return [
            'id' => $this->id,
            'name' => $this->name,
            'code' => $this->code,
            'start_time' => $this->start_time,
            'end_time' => $this->end_time,
            'check_in_start_time' => $this->check_in_start_time,
            'check_in_end_time' => $this->check_in_end_time,
            'check_out_start_time' => $this->check_out_start_time,
            'check_out_end_time' => $this->check_out_end_time,
            'grace_period_minutes' => $this->grace_period_minutes,
            'working_hours' => (float) $this->working_hours,
            'is_attendance_open' => (bool) $this->is_attendance_open,
            'is_active' => (bool) $this->is_active,
            'is_check_in_window_open' => $this->isCheckInWindowOpen($now),
            'is_check_out_window_open' => $this->isCheckOutWindowOpen($now),
        ];
    }
}
