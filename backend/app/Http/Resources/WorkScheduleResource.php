<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class WorkScheduleResource extends JsonResource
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
            'code' => $this->code,
            'type' => $this->type,
            'total_working_hours' => (float) $this->total_working_hours,
            'description' => $this->description,
            'is_active' => (bool) $this->is_active,
            'periods' => ShiftPeriodResource::collection($this->whenLoaded('periods') ?: $this->periods),
        ];
    }
}
