<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        ResetPassword::createUrlUsing(
            fn (User $user, string $token) => rtrim(config('app.url'), '/').'/reset-sandi.html?'.http_build_query([
                'token' => $token,
                'email' => $user->email,
            ])
        );
    }
}
