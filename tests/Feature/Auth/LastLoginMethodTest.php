<?php

declare(strict_types=1);

namespace Tests\Feature\Auth;

use App\Listeners\RememberLoginMethod;
use App\Models\User;
use Illuminate\Auth\Events\Login;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cookie;
use Inertia\Testing\AssertableInertia as Assert;
use Laravel\Fortify\Features;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as ProviderUser;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

final class LastLoginMethodTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        config(['fortify.features' => [Features::registration(), Features::twoFactorAuthentication(['confirm' => true])]]);

        foreach (['google', 'github'] as $provider) {
            config(["services.{$provider}" => [
                'client_id' => 'test-client',
                'client_secret' => 'test-secret',
                'redirect' => "https://example.com/auth/{$provider}/callback",
            ]]);
            Socialite::fake($provider, ProviderUser::fake([
                'id' => 'provider-123',
                'email' => 'reader@example.com',
                'email_verified' => true,
            ]));
        }
    }

    public static function providers(): array
    {
        return [['google'], ['github']];
    }

    public function test_password_login_remembers_the_method(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertCookie('last_login_method', 'password');
    }

    public function test_remembered_session_does_not_change_the_login_method(): void
    {
        $user = User::factory()->create(['remember_token' => 'remember-token']);
        $recaller = $user->id.'|'.$user->getRememberToken().'|'.$user->password;

        $this->withCookie('last_login_method', 'github')
            ->withCookie(Auth::guard()->getRecallerName(), $recaller)
            ->post(route('login.store'))
            ->assertRedirect(route('dashboard', absolute: false))
            ->assertCookieMissing('last_login_method');
    }

    public function test_password_login_with_remember_me_remembers_the_method(): void
    {
        $user = User::factory()->create();

        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password', 'remember' => 'on'])
            ->assertCookie('last_login_method', 'password');
    }

    #[DataProvider('providers')]
    public function test_social_login_remembers_the_provider(string $provider): void
    {
        User::factory()->create(['email' => 'reader@example.com']);

        $this->get(route('social.callback', $provider))->assertCookie('last_login_method', $provider);
    }

    public function test_passkey_login_event_remembers_passkey(): void
    {
        $request = Request::create('/passkeys/login', 'POST');
        $route = new Route('POST', '/passkeys/login', []);
        $route->name('passkey.login');
        $request->setRouteResolver(fn () => $route);
        $this->app->instance('request', $request);

        app(RememberLoginMethod::class)->handle(new Login('web', User::factory()->make(), false));

        $this->assertSame('passkey', Cookie::queued('last_login_method')->getValue());
    }

    #[DataProvider('providers')]
    public function test_social_two_factor_login_remembers_the_provider(string $provider): void
    {
        User::factory()->withTwoFactor()->create(['email' => 'reader@example.com']);

        $this->get(route('social.callback', $provider))
            ->assertRedirect(route('two-factor.login'))
            ->assertCookieMissing('last_login_method');
        $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
            ->assertCookie('last_login_method', $provider);
    }

    public function test_password_two_factor_login_remembers_password_after_an_abandoned_social_challenge(): void
    {
        $user = User::factory()->withTwoFactor()->create(['email' => 'reader@example.com']);

        $this->get(route('social.callback', 'google'))->assertRedirect(route('two-factor.login'));
        $this->post(route('login.store'), ['email' => $user->email, 'password' => 'password'])
            ->assertRedirect(route('two-factor.login'));
        $this->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
            ->assertCookie('last_login_method', 'password');
    }

    public function test_invalid_two_factor_method_defaults_to_password(): void
    {
        $user = User::factory()->withTwoFactor()->create();

        $this->withSession(['login.id' => $user->id, 'login.method' => 'discord'])
            ->post(route('two-factor.login.store'), ['recovery_code' => 'recovery-code-1'])
            ->assertCookie('last_login_method', 'password');
    }

    public function test_registration_does_not_remember_a_method(): void
    {
        $this->post(route('register'), [
            'name' => 'Reader', 'email' => 'reader@example.com',
            'password' => 'password', 'password_confirmation' => 'password',
        ])->assertCookieMissing('last_login_method');
    }

    public static function cookieValues(): array
    {
        return [['password', 'password'], ['passkey', 'passkey'], ['google', 'google'], ['github', 'github'], ['discord', null], [null, null]];
    }

    #[DataProvider('cookieValues')]
    public function test_login_page_only_exposes_valid_cookie_values(?string $cookie, ?string $expected): void
    {
        if ($cookie !== null) {
            $this->withCookie('last_login_method', $cookie);
        }

        $this->get(route('login'))->assertInertia(fn (Assert $page) => $page
            ->component('auth/Login')
            ->where('lastLoginMethod', $expected));
    }
}
