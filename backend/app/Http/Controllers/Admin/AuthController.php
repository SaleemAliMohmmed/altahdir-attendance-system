<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthController extends Controller
{
    /**
     * Show admin login form.
     */
    public function showLoginForm(): View|RedirectResponse
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            return redirect()->route('admin.dashboard');
        }

        return view('admin.auth.login');
    }

    /**
     * Handle admin login request.
     */
    public function login(Request $request): RedirectResponse
    {
        $request->validate([
            'email' => ['required', 'string'],
            'password' => ['required', 'string'],
        ], [
            'email.required' => 'يرجى إدخال البريد الإلكتروني أو رقم الهوية الوطنية.',
            'password.required' => 'يرجى إدخال كلمة المرور.',
        ]);

        $loginInput = $request->input('email');
        $password = $request->input('password');
        $remember = $request->boolean('remember');

        // Locate user by email, or via linked employee national_id or employee_code
        $user = \App\Models\User::where('email', $loginInput)->first();

        if (! $user) {
            $employee = \App\Models\Employee::where('employee_code', $loginInput)
                ->orWhere('national_id', $loginInput)
                ->first();
            if ($employee) {
                $user = $employee->user;
            }
        }

        if ($user && \Illuminate\Support\Facades\Hash::check($password, $user->password)) {
            if (! $user->isAdmin()) {
                return back()->withErrors([
                    'email' => 'هذا الحساب ليس لديه صلاحيات الإدارة.',
                ])->onlyInput('email');
            }

            if (! $user->is_active) {
                return back()->withErrors([
                    'email' => 'هذا الحساب معطل حالياً. يرجى مراجعة إدارة النظام.',
                ])->onlyInput('email');
            }

            Auth::login($user, $remember);
            $request->session()->regenerate();

            return redirect()->intended(route('admin.dashboard'))
                ->with('success', 'مرحباً بك مجدداً في لوحة التحكم الإدارية!');
        }

        return back()->withErrors([
            'email' => 'بيانات الاعتماد المدخلة غير صحيحة.',
        ])->onlyInput('email');
    }

    /**
     * Handle admin logout request.
     */
    public function logout(Request $request): RedirectResponse
    {
        Auth::logout();

        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('admin.login')
            ->with('success', 'تم تسجيل الخروج بنجاح.');
    }
}
