<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use App\Http\Resources\UserResource;
use App\Models\Employee;
use App\Models\User;
use App\Traits\ApiResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    use ApiResponse;

    /**
     * Authenticate employee and issue Sanctum token with device lock check.
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $loginInput = $request->input('login');
        $password = $request->input('password');
        $deviceId = $request->input('device_id');
        $deviceModel = $request->input('device_model');
        $deviceName = $request->input('device_name');

        // 1. Locate user by email, employee_code, or national_id (Iqama/National ID)
        $user = User::where('email', $loginInput)->first();

        if (! $user) {
            $employee = Employee::where('employee_code', $loginInput)
                ->orWhere('national_id', $loginInput)
                ->first();
            if ($employee) {
                $user = $employee->user;
            }
        }

        // 2. Validate user and credentials
        if (! $user || ! Hash::check($password, $user->password)) {
            return $this->errorResponse(
                __('messages.auth.failed'),
                422,
                ['login' => [__('messages.auth.failed')]]
            );
        }

        // 3. Check account active status
        if (! $user->is_active) {
            return $this->forbiddenResponse(__('messages.auth.account_inactive'));
        }

        // 4. Check & Enforce Device Binding for Employees
        $employee = $user->employee;
        if ($employee) {
            if ($employee->is_device_locked) {
                if (empty($employee->device_id)) {
                    // Auto-bind device on initial login or after reset
                    $employee->update([
                        'device_id' => $deviceId,
                        'device_model' => $deviceModel,
                        'device_name' => $deviceName,
                        'is_device_locked' => true,
                    ]);
                } elseif ($employee->device_id !== $deviceId) {
                    return $this->forbiddenResponse(__('messages.auth.device_mismatch'));
                } else {
                    // Same bound device: update device model and name if changed
                    if ($deviceModel || $deviceName) {
                        $employee->update([
                            'device_model' => $deviceModel ?? $employee->device_model,
                            'device_name' => $deviceName ?? $employee->device_name,
                        ]);
                    }
                }
            } else {
                // Device restriction is unlocked/disabled (حر من أي جهاز):
                // Allow login immediately from any phone and record current device
                if (! empty($deviceId)) {
                    $employee->update([
                        'device_id' => $deviceId,
                        'device_model' => $deviceModel,
                        'device_name' => $deviceName,
                    ]);
                }
            }
        }

        // 5. Generate Sanctum Token
        $token = $user->createToken('flutter-mobile-' . ($deviceName ?: 'app'))->plainTextToken;

        return $this->successResponse([
            'token' => $token,
            'token_type' => 'Bearer',
            'user' => new UserResource($user->load(['employee.workSchedule.periods', 'employee.shift'])),
        ], __('messages.auth.login_success'));
    }

    /**
     * Log out authenticated user and revoke current API token.
     */
    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()?->delete();

        return $this->successResponse(null, __('messages.auth.logout_success'));
    }

    /**
     * Retrieve authenticated user profile with employee and shift details.
     */
    public function me(Request $request): JsonResponse
    {
        return $this->successResponse(
            new UserResource($request->user()->load(['employee.workSchedule.periods', 'employee.shift'])),
            __('messages.auth.profile_retrieved')
        );
    }
}
