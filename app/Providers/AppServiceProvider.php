<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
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
        Gate::define('absensi.koreksi', fn (User $user) => $user->hasRole([
            User::ROLE_ADMIN,
            User::ROLE_GURU,
        ]));

        Gate::define('absensi.manual_koordinat', fn (User $user) => $user->hasRole([
            User::ROLE_ADMIN,
            User::ROLE_GURU,
        ]));

        RateLimiter::for('generate-nipd', function (Request $request) {
            $key = 'generate-nipd:'.($request->user()?->id ?? $request->ip());

            return Limit::perMinute(5)
                ->by($key)
                ->response(function (Request $request, array $headers) {
                    if ($request->expectsJson()) {
                        return response()->json([
                            'message' => 'Terlalu banyak permintaan generate NIPD. Silakan tunggu sebentar.',
                        ], 429, $headers);
                    }

                    return back()->with('toast_error', 'Terlalu banyak permintaan generate NIPD. Silakan tunggu sebentar sebelum mencoba lagi.');
                });
        });
    }
}
