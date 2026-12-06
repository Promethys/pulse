<?php

declare(strict_types=1);

namespace App\Listeners;

use App\Enums\LoginMethod;
use Illuminate\Auth\Events\Login;
use Illuminate\Auth\SessionGuard;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Laravel\Fortify\Events\TwoFactorAuthenticationChallenged;

final class RememberLoginMethod
{
    public function handle(Login $event): void
    {
        $guard = Auth::guard($event->guard);

        if ($guard instanceof SessionGuard && $guard->viaRemember()) {
            return;
        }

        $request = request();
        $method = match ($request->route()?->getName()) {
            'login.store' => LoginMethod::Password,
            'passkey.login' => LoginMethod::Passkey,
            'social.callback' => match ($request->route('provider')) {
                LoginMethod::Google->value => LoginMethod::Google,
                LoginMethod::Github->value => LoginMethod::Github,
                default => null,
            },
            'two-factor.login.store' => LoginMethod::fromCookie($request->session()->pull('login.method')) ?? LoginMethod::Password,
            default => null,
        };

        if ($method !== null) {
            Cookie::queue('last_login_method', $method->value, 60 * 24 * 365);
        }
    }

    public function handleTwoFactorChallenge(TwoFactorAuthenticationChallenged $event): void
    {
        if (request()->route()?->getName() === 'login.store') {
            request()->session()->forget('login.method');
        }
    }
}
