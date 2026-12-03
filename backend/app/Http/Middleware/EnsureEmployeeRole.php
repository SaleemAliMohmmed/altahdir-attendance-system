<?php

namespace App\Http\Middleware;

use App\Enums\EmployeeStatus;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmployeeRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'success' => false,
                'message' => __('messages.auth.unauthenticated'),
                'errors' => null,
            ], 401);
        }

        if (! $user->is_active) {
            return response()->json([
                'success' => false,
                'message' => __('messages.auth.account_inactive'),
                'errors' => null,
            ], 403);
        }

        $employee = $user->employee;

        if (! $employee || $employee->status !== EmployeeStatus::ACTIVE) {
            return response()->json([
                'success' => false,
                'message' => __('messages.auth.unauthorized'),
                'errors' => null,
            ], 403);
        }

        return $next($request);
    }
}
