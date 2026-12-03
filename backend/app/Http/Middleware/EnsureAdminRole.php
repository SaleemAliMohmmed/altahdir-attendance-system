<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminRole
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
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.auth.unauthenticated'),
                    'errors' => null,
                ], 401);
            }

            return redirect()->guest(route('admin.login'))
                ->with('error', 'يجب تسجيل الدخول كمسؤول للوصول إلى هذه الصفحة.');
        }

        if (! $user->is_active) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.auth.account_inactive'),
                    'errors' => null,
                ], 403);
            }

            auth()->logout();
            return redirect()->route('admin.login')
                ->with('error', 'هذا الحساب معطل، يرجى التواصل مع الإدارة.');
        }

        if (! $user->isAdmin()) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => false,
                    'message' => __('messages.auth.unauthorized'),
                    'errors' => null,
                ], 403);
            }

            abort(403, 'غير مصرح لك بالوصول إلى لوحة التحكم الإدارية.');
        }

        return $next($request);
    }
}
