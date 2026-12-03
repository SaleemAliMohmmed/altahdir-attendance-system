<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Attendance\CheckInRequest;
use App\Http\Requests\Attendance\CheckOutRequest;
use App\Http\Resources\AttendanceResource;
use App\Services\AttendanceService;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AttendanceController extends Controller
{
    use ApiResponse;

    public function __construct(
        protected AttendanceService $attendanceService
    ) {}

    /**
     * Submit Check-in record for authenticated employee.
     */
    public function checkIn(CheckInRequest $request): JsonResponse
    {
        $employee = $request->user()->employee;

        $attendance = $this->attendanceService->checkIn(
            $employee,
            $request->validated()
        );

        return $this->successResponse(
            new AttendanceResource($attendance->load(['workSchedule', 'shiftPeriod', 'shift'])),
            __('messages.attendance.check_in_success')
        );
    }

    /**
     * Submit Check-out record for authenticated employee.
     */
    public function checkOut(CheckOutRequest $request): JsonResponse
    {
        $employee = $request->user()->employee;

        $attendance = $this->attendanceService->checkOut(
            $employee,
            $request->validated()
        );

        return $this->successResponse(
            new AttendanceResource($attendance->load(['workSchedule', 'shiftPeriod', 'shift'])),
            __('messages.attendance.check_out_success')
        );
    }

    /**
     * Retrieve today's live attendance status and window metrics.
     */
    public function today(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        $statusData = $this->attendanceService->getTodayStatus($employee);

        if (! empty($statusData['active_attendance'])) {
            $statusData['active_attendance'] = new AttendanceResource($statusData['active_attendance']);
        }

        if (! empty($statusData['latest_attendance'])) {
            $statusData['latest_attendance'] = new AttendanceResource($statusData['latest_attendance']);
        }

        if (! empty($statusData['attendance'])) {
            $statusData['attendance'] = new AttendanceResource($statusData['attendance']);
        }

        return $this->successResponse(
            $statusData,
            __('messages.attendance.today_status_retrieved')
        );
    }

    /**
     * Retrieve paginated attendance logs with optional filters.
     */
    public function history(Request $request): JsonResponse
    {
        $employee = $request->user()->employee;

        $history = $this->attendanceService->getHistory(
            $employee,
            $request->only(['month', 'year', 'status']),
            (int) $request->input('per_page', 15)
        );

        return $this->successResponse([
            'items' => AttendanceResource::collection($history->items()),
            'pagination' => [
                'current_page' => $history->currentPage(),
                'last_page' => $history->lastPage(),
                'per_page' => $history->perPage(),
                'total' => $history->total(),
            ],
        ], __('messages.attendance.history_retrieved'));
    }
}
