<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Http\Middleware\TrustProxies;
use Illuminate\Http\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if ($proxies = config('pasarin.trusted_proxies')) {
            TrustProxies::at($proxies);
            TrustProxies::withHeaders(Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO);
        }

        ResetPassword::createUrlUsing(
            fn (User $user, string $token) => rtrim(config('app.url'), '/').'/reset-sandi.html?'.http_build_query([
                'token' => $token,
                'email' => $user->email,
            ])
        );
    }
}
