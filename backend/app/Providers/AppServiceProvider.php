<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('attendance', function (Request $request) {
            $identifier = $request->user()?->id ?: $request->ip();

            return Limit::perMinute(5)
                ->by($identifier)
                ->response(function () {
                    return response()->json([
                        'success' => false,
                        'message' => 'تم تجاوز الحد المسموح من المحاولات (5 محاولات في الدقيقة). يرجى الانتظار دقيقة واحدة ثم المحاولة مرة أخرى.',
                        'errors' => null,
                    ], 429);
                });
        });
    }
}
