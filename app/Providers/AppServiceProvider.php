<?php

namespace App\Providers;

use App\Models\RestaurantSetting;
use App\Models\SocialLink;
use App\Models\WebsiteSetting;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\View;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;
use Throwable;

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
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }
        RateLimiter::for('login', fn (Request $request) => [
            Limit::perMinute(5)->by('login-account:'.hash('sha256', strtolower(trim((string) $request->input('email'))))),
            Limit::perMinute(20)->by('login-ip:'.$request->ip()),
        ]);
        Gate::define('permission', fn ($user, string $permission): bool => $user->hasPermission($permission));

        View::composer('*', function ($view): void {
            $settings = [];
            $restaurant = [];
            $socialLinks = collect();

            try {
                $settings = WebsiteSetting::query()->pluck('value', 'key')->all();
                $restaurant = RestaurantSetting::query()->pluck('value', 'key')->all();
                $socialLinks = SocialLink::query()->where('is_active', true)->orderBy('display_order')->get();
            } catch (Throwable) {
                // The application can still render the installation/error pages before migrations run.
            }

            $restaurant['currency_symbol'] = '₱';

            $view->with('siteSettings', $settings)->with('restaurantSettings', $restaurant)->with('socialLinks', $socialLinks);
        });
    }
}
