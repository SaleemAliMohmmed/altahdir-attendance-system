<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class AttendanceResource extends JsonResource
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
            'employee_id' => $this->employee_id,
            'work_schedule_id' => $this->work_schedule_id,
            'shift_period_id' => $this->shift_period_id,
            'shift_id' => $this->shift_id,
            'date' => $this->date ? $this->date->format('Y-m-d') : null,
            'check_in_at' => $this->check_in_at ? $this->check_in_at->format('Y-m-d H:i:s') : null,
            'check_out_at' => $this->check_out_at ? $this->check_out_at->format('Y-m-d H:i:s') : null,
            'status' => [
                'code' => $this->status?->value,
                'label' => $this->status?->label(),
            ],
            'verification_method' => $this->verification_method ? [
                'code' => $this->verification_method->value,
                'label' => $this->verification_method->label(),
            ] : null,
            'late_minutes' => (int) $this->late_minutes,
            'early_leave_minutes' => (int) $this->early_leave_minutes,
            'total_working_hours' => (float) $this->total_working_hours,
            'check_in_device_id' => $this->check_in_device_id,
            'check_out_device_id' => $this->check_out_device_id,
            'check_in_location' => $this->check_in_location,
            'check_out_location' => $this->check_out_location,
            'notes' => $this->notes,
            'admin_override' => (bool) $this->admin_override,
            'shift_period' => new ShiftPeriodResource($this->whenLoaded('shiftPeriod') ?: $this->shiftPeriod),
            'work_schedule' => new WorkScheduleResource($this->whenLoaded('workSchedule') ?: $this->workSchedule),
            'shift' => new ShiftResource($this->whenLoaded('shift')),
            'created_at' => $this->created_at?->format('Y-m-d H:i:s'),
        ];
    }
}
