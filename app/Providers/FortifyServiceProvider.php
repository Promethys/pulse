<?php

declare(strict_types=1);

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use App\Enums\LoginMethod;
use App\Http\Responses\FailedPasswordResetLinkRequestResponse;
use App\Http\Responses\SuccessfulPasswordResetLinkRequestResponse;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Laravel\Fortify\Contracts\FailedPasswordResetLinkRequestResponse as FailedPasswordResetLinkRequestResponseContract;
use Laravel\Fortify\Contracts\SuccessfulPasswordResetLinkRequestResponse as SuccessfulPasswordResetLinkRequestResponseContract;
use Laravel\Fortify\Features;
use Laravel\Fortify\Fortify;
use Symfony\Component\HttpFoundation\IpUtils;

class FortifyServiceProvider extends ServiceProvider
{
    private const int DAILY_MAIL_BUDGET = 50;

    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(FailedPasswordResetLinkRequestResponseContract::class, FailedPasswordResetLinkRequestResponse::class);
        $this->app->bind(SuccessfulPasswordResetLinkRequestResponseContract::class, SuccessfulPasswordResetLinkRequestResponse::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn (Request $request) => Inertia::render('auth/Login', [
            'canRegister' => Features::enabled(Features::registration()),
            'lastLoginMethod' => LoginMethod::fromCookie($request->cookie('last_login_method'))?->value,
            'canResetPassword' => Features::enabled(Features::resetPasswords()),
            'status' => $request->session()->get('status'),
        ]));

        Fortify::resetPasswordView(fn (Request $request) => Inertia::render('auth/ResetPassword', [
            'email' => $request->email,
            'token' => $request->route('token'),
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'passwordHint' => AppServiceProvider::passwordHint(),
        ]));

        Fortify::requestPasswordResetLinkView(fn (Request $request) => Inertia::render('auth/ForgotPassword', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::verifyEmailView(fn (Request $request) => Inertia::render('auth/VerifyEmail', [
            'status' => $request->session()->get('status'),
        ]));

        Fortify::registerView(fn () => Inertia::render('auth/Register', [
            'passwordRules' => Password::defaults()->toPasswordRulesString(),
            'passwordHint' => AppServiceProvider::passwordHint(),
        ]));

        Fortify::twoFactorChallengeView(fn () => Inertia::render('auth/TwoFactorChallenge'));

        Fortify::confirmPasswordView(fn () => Inertia::render('auth/ConfirmPassword'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by('two-factor:'.($request->session()->get('login.id') ?? $request->session()->getId()));
        });

        RateLimiter::for('login', function (Request $request) {
            $email = $request->input(Fortify::username());
            $account = Str::transliterate(Str::lower(is_string($email) ? $email : ''));
            $ip = $this->ipKey($request);

            return [
                Limit::perMinute(5)->by('account-ip:'.$account.'|'.$ip),
                Limit::perHour(30)->by('account:'.$account),
                Limit::perMinute(30)->by('ip:'.$ip),
            ];
        });

        RateLimiter::for('passkeys', function (Request $request) {
            return Limit::perMinute(10)->by('passkeys:'.$this->ipKey($request));
        });

        RateLimiter::for('social', function (Request $request) {
            $ip = $this->ipKey($request);
            $limits = [
                Limit::perMinute(10)->by('social:'.$ip),
                Limit::perHour(30)->by('social-hour:'.$ip),
            ];

            if ($request->user() !== null) {
                $limits[] = Limit::perMinute(10)->by('social-user:'.$request->user()->getAuthIdentifier());
            }

            return $limits;
        });

        RateLimiter::for('register', fn (Request $request) => [
            ...$this->addressLimits($request),
            Limit::perDay(self::DAILY_MAIL_BUDGET)->by('mail')->after(fn () => Auth::check()),
        ]);

        RateLimiter::for('forgot-password', function (Request $request) {
            $email = $request->input(Fortify::email());
            $account = Str::transliterate(Str::lower(is_string($email) ? $email : ''));

            return [
                ...$this->addressLimits($request),
                Limit::perHour(5)->by('account:'.$account),
                Limit::perDay(self::DAILY_MAIL_BUDGET)->by('mail')->after(fn () => $request->attributes->get('password_reset_link_sent') === true),
            ];
        });

        RateLimiter::for('reset-password', fn (Request $request) => $this->addressLimits($request));

        RateLimiter::for('verification', fn (Request $request) => [
            Limit::perMinute(6)->by('minute:'.$request->user()?->id),
            Limit::perHour(12)->by('hour:'.$request->user()?->id),
        ]);
    }

    /**
     * @return list<Limit>
     */
    private function addressLimits(Request $request): array
    {
        $ip = $this->ipKey($request);

        return [
            Limit::perMinute(5)->by('minute:'.$ip),
            Limit::perHour(20)->by('hour:'.$ip),
        ];
    }

    private function ipKey(Request $request): string
    {
        $ip = (string) $request->ip();

        return str_contains($ip, ':') ? IpUtils::anonymize($ip, 0, 8) : $ip;
    }
}
