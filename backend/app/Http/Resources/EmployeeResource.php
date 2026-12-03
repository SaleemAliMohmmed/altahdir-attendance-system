<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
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
            'employee_code' => $this->employee_code,
            'national_id' => $this->national_id,
            'nationality' => $this->nationality,
            'date_of_birth' => $this->date_of_birth ? $this->date_of_birth->format('Y-m-d') : null,
            'iqama_expiry_date' => $this->iqama_expiry_date ? $this->iqama_expiry_date->format('Y-m-d') : null,
            'phone' => $this->phone,
            'job_title' => $this->job_title,
            'department' => $this->department,
            'salary_type' => [
                'code' => $this->salary_type?->value,
                'label' => $this->salary_type?->label(),
            ],
            'base_salary' => (float) $this->base_salary,
            'hourly_rate' => $this->hourly_rate ? (float) $this->hourly_rate : null,
            'effective_hourly_rate' => (float) $this->effective_hourly_rate,
            'work_hours_per_day' => (float) $this->work_hours_per_day,
            'date_of_joining' => $this->date_of_joining ? $this->date_of_joining->format('Y-m-d') : null,
            'status' => [
                'code' => $this->status?->value,
                'label' => $this->status?->label(),
            ],
            'device_id' => $this->device_id,
            'device_model' => $this->device_model,
            'device_name' => $this->device_name,
            'is_device_locked' => (bool) $this->is_device_locked,
            'has_pin_configured' => ! empty($this->pin_code),
            'work_schedule' => new WorkScheduleResource($this->whenLoaded('workSchedule') ?: $this->workSchedule),
            'shift' => new ShiftResource($this->whenLoaded('shift') ?: $this->shift),
        ];
    }
}
