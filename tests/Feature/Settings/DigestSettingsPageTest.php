<?php

declare(strict_types=1);

namespace Tests\Feature\Settings;

use App\Models\DigestSettings;
use App\Models\Interest;
use App\Models\User;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class DigestSettingsPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_page_exposes_only_the_readers_settings_and_learning_availability(): void
    {
        $user = User::factory()->onboarded()->create();
        $user->digestSettings()->update(['profile' => 'A curious reader', 'news_time' => '10:15']);
        DigestSettings::factory()->create(['profile' => 'Other profile']);
        $this->assertSame(url('/settings/digest'), route('digest.edit'));
        $this->actingAs($user)->get('/settings/digest')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->component('settings/Digest', false)
            ->where('settings.profile', 'A curious reader')->where('settings.news_time', '10:15')
            ->where('settings.learning_available', false)->missing('settings.user_id')
            ->where('timezones', fn ($zones) => in_array('UTC', $zones->all(), true) && in_array('Europe/Paris', $zones->all(), true)));
    }

    #[DataProvider('boundaries')]
    public function test_save_updates_only_the_current_reader_and_preserves_onboarding(?string $profile, int $maxItems): void
    {
        $user = User::factory()->onboarded()->create();
        $user->interests()->attach(Interest::factory()->create(['has_learning' => true]));
        $other = DigestSettings::factory()->create();
        $otherBefore = $other->fresh()->getAttributes();
        $onboarded = $user->digestSettings()->sole()->onboarded_at->toIso8601String();
        $payload = [...$this->payload(), 'profile' => $profile, 'max_items' => $maxItems, 'learning_enabled' => true];
        $this->assertSame(url('/settings/digest'), route('digest.update'));
        $this->actingAs($user)->from('/settings/digest')->put('/settings/digest', [...$payload, 'user_id' => $other->user_id, 'onboarded_at' => null])
            ->assertRedirect('/settings/digest')->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.type', 'success');
        $saved = $user->digestSettings()->sole()->fresh();
        foreach ($payload as $field => $value) {
            $this->assertSame($value, $saved->{$field});
        }
        $this->assertSame($onboarded, $saved->onboarded_at->toIso8601String());
        $this->assertSame($otherBefore, $other->fresh()->getAttributes());
    }

    public static function boundaries(): array
    {
        return [[null, 1], [str_repeat('a', 2000), 20]];
    }

    #[DataProvider('invalidSettings')]
    public function test_invalid_settings_leave_the_saved_values_unchanged(string $field, mixed $value): void
    {
        $user = User::factory()->onboarded()->create();
        $before = $user->digestSettings()->sole()->fresh()->getAttributes();
        $this->actingAs($user)->putJson('/settings/digest', [...$this->payload(), $field => $value])
            ->assertUnprocessable()->assertJsonValidationErrors($field);
        $this->assertSame($before, $user->digestSettings()->sole()->fresh()->getAttributes());
    }

    public static function invalidSettings(): array
    {
        return [
            ['timezone', null], ['timezone', 'Mars/Olympus'], ['profile', str_repeat('p', 2001)], ['profile', []],
            ['news_enabled', null], ['news_enabled', 'yes'], ['learning_enabled', null], ['learning_enabled', 'yes'],
            ['news_time', '09:01'], ['news_time', '24:00'], ['news_time', null],
            ['learning_time', '9:30'], ['learning_time', '09:60'], ['learning_time', null],
            ['ai_chat', 'invalid'], ['max_items', 0], ['max_items', 21], ['max_items', 1.5], ['max_items', null],
            ['quizzes_enabled', null], ['quizzes_enabled', 'yes'],
        ];
    }

    public function test_quizzes_enabled_defaults_to_false_can_be_saved_and_is_kept_when_omitted(): void
    {
        $user = User::factory()->onboarded()->create();
        $this->actingAs($user)->get('/settings/digest')->assertInertia(fn (Assert $page) => $page
            ->where('settings.quizzes_enabled', false));

        $this->actingAs($user)->from('/settings/digest')->put('/settings/digest', [...$this->payload(), 'quizzes_enabled' => true])
            ->assertRedirect('/settings/digest')->assertSessionHasNoErrors();
        $this->assertTrue($user->digestSettings()->sole()->refresh()->quizzes_enabled);
        $this->get('/settings/digest')->assertInertia(fn (Assert $page) => $page
            ->where('settings.quizzes_enabled', true));

        $this->put('/settings/digest', $this->payload())->assertSessionHasNoErrors();
        $this->assertTrue($user->digestSettings()->sole()->refresh()->quizzes_enabled);
    }

    public function test_ai_chat_defaults_to_chatgpt_and_is_shared(): void
    {
        $user = User::factory()->onboarded()->create();
        $this->actingAs($user)->get('/settings/digest')->assertInertia(fn (Assert $page) => $page
            ->where('settings.ai_chat', 'chatgpt')->where('aiChat', 'chatgpt'));
    }

    public function test_ai_chat_defaults_when_the_reader_has_no_settings(): void
    {
        $user = User::factory()->create();
        $this->assertFalse($user->digestSettings()->exists());
        $this->actingAs($user)->get('/features')->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('aiChat', 'chatgpt'));
    }

    public function test_ai_chat_can_be_saved_and_omitted(): void
    {
        $user = User::factory()->onboarded()->create();
        foreach (['chatgpt', 'claude', 'perplexity', 'copy'] as $target) {
            $this->actingAs($user)->put('/settings/digest', [...$this->payload(), 'ai_chat' => $target])->assertSessionHasNoErrors();
            $this->get('/settings/digest')->assertInertia(fn (Assert $page) => $page
                ->where('settings.ai_chat', $target)->where('aiChat', $target));
        }
        $this->put('/settings/digest', $this->payload())->assertSessionHasNoErrors();
        $this->assertSame('copy', $user->digestSettings()->sole()->ai_chat->value);
    }

    public function test_learning_cannot_be_enabled_without_a_learning_interest(): void
    {
        $user = User::factory()->onboarded()->create();
        $user->interests()->attach(Interest::factory()->create(['has_learning' => false]));
        $user->digestSettings()->update(['learning_enabled' => false]);
        $before = $user->digestSettings()->sole()->fresh()->getAttributes();
        $this->actingAs($user)->putJson('/settings/digest', [...$this->payload(), 'learning_enabled' => true])
            ->assertUnprocessable()->assertJsonValidationErrors('learning_enabled');
        $this->assertSame($before, $user->digestSettings()->sole()->fresh()->getAttributes());
    }

    #[DataProvider('pages')]
    public function test_new_pages_require_authentication_verification_and_onboarding(string $path): void
    {
        $this->get($path)->assertRedirect('/login');
        $this->actingAs(User::factory()->unverified()->create())->get($path)->assertRedirect('/email/verify');
        $this->actingAs(User::factory()->create())->get($path)->assertRedirect('/onboarding');
    }

    public static function pages(): array
    {
        return [['/settings/digest'], ['/settings/ai-keys'], ['/settings/delivery']];
    }

    #[DataProvider('pauseEnds')]
    public function test_pause_updates_only_the_reader_and_preserves_digest_flags(?string $until): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-15 12:00:00', 'UTC'));
        $user = User::factory()->onboarded()->create();
        $user->digestSettings->update(['news_enabled' => false, 'learning_enabled' => true]);
        $before = $user->digestSettings->fresh()->getAttributes();
        $other = DigestSettings::factory()->create();
        $otherBefore = $other->fresh()->getAttributes();

        $this->actingAs($user)->from('/settings/digest')->put(route('digest.pause'), [
            'until' => $until, 'user_id' => $other->user_id, 'news_enabled' => true, 'learning_enabled' => false,
        ])->assertRedirect('/settings/digest')->assertSessionHasNoErrors()->assertInertiaFlash('toast.type', 'success');

        $settings = $user->digestSettings->fresh();
        $this->assertInstanceOf(CarbonImmutable::class, $settings->paused_at);
        $this->assertSame('2026-11-15 12:00:00', $settings->paused_at->toDateTimeString());
        $this->assertSame($until === '' ? null : $until, $settings->paused_until?->toDateString());
        $this->assertSame(array_diff_key($before, array_flip(['paused_at', 'paused_until', 'updated_at'])),
            array_diff_key($settings->getAttributes(), array_flip(['paused_at', 'paused_until', 'updated_at'])));
        $this->assertSame($otherBefore, $other->fresh()->getAttributes());
    }

    public static function pauseEnds(): array
    {
        return ['indefinite' => [null], 'empty' => [''], 'today' => ['2026-11-15'], 'maximum' => ['2027-11-15']];
    }

    public function test_pause_without_an_end_replaces_an_existing_dated_pause(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-15 12:00:00', 'UTC'));
        $user = User::factory()->onboarded()->create();
        $user->digestSettings->forceFill(['paused_at' => now()->subDay(), 'paused_until' => '2026-11-16'])->save();

        $this->actingAs($user)->from('/settings/digest')->put(route('digest.pause'), [])
            ->assertRedirect('/settings/digest')->assertSessionHasNoErrors();

        $this->assertSame('2026-11-15 12:00:00', $user->digestSettings->fresh()->paused_at->toDateTimeString());
        $this->assertNull($user->digestSettings->fresh()->paused_until);
    }

    public function test_resume_clears_only_the_readers_pause_and_is_idempotent(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-15 12:00:00', 'UTC'));
        $user = User::factory()->onboarded()->create();
        $user->digestSettings->forceFill(['news_enabled' => true, 'learning_enabled' => false, 'paused_at' => now(), 'paused_until' => '2026-11-16'])->save();
        $other = DigestSettings::factory()->create(['paused_at' => now(), 'paused_until' => null]);
        $otherBefore = $other->fresh()->getAttributes();
        $before = $user->digestSettings->fresh()->getAttributes();

        $this->actingAs($user)->from('/settings/digest')->delete(route('digest.resume'), ['user_id' => $other->user_id])
            ->assertRedirect('/settings/digest')->assertInertiaFlash('toast.type', 'success');
        $this->delete(route('digest.resume'))->assertRedirect('/settings/digest');

        $settings = $user->digestSettings->fresh();
        $this->assertNull($settings->paused_at);
        $this->assertNull($settings->paused_until);
        $this->assertSame(array_diff_key($before, array_flip(['paused_at', 'paused_until', 'updated_at'])),
            array_diff_key($settings->getAttributes(), array_flip(['paused_at', 'paused_until', 'updated_at'])));
        $this->assertSame($otherBefore, $other->fresh()->getAttributes());
    }

    #[DataProvider('invalidPauseEnds')]
    public function test_invalid_pause_end_leaves_settings_unchanged(mixed $until, string $message): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-15 12:00:00', 'UTC'));
        $user = User::factory()->onboarded()->create();
        $before = $user->digestSettings->fresh()->getAttributes();

        $this->actingAs($user)->putJson(route('digest.pause'), ['until' => $until])
            ->assertUnprocessable()->assertJsonValidationErrors('until')
            ->assertJsonPath('errors.until.0', $message);

        $this->assertSame($before, $user->digestSettings->fresh()->getAttributes());
    }

    public static function invalidPauseEnds(): array
    {
        return [
            'past' => ['2026-11-14', 'The end date field must be a date after or equal to 2026-11-15.'],
            'too far' => ['2027-11-16', 'The end date field must be a date before or equal to 2027-11-15.'],
            'invalid format' => ['11/16/2026', 'The end date field must match the format Y-m-d.'],
            'invalid date' => ['2026-11-31', 'The end date field must match the format Y-m-d.'],
            'array' => [[], 'The end date field must match the format Y-m-d.'],
        ];
    }

    #[DataProvider('localPauseEnds')]
    public function test_pause_validation_uses_the_readers_local_today(string $timezone, string $until, bool $valid): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-15 00:30:00', 'UTC'));
        $user = User::factory()->onboarded()->create();
        $user->digestSettings->update(['timezone' => $timezone]);

        $response = $this->actingAs($user)->putJson(route('digest.pause'), ['until' => $until]);

        if ($valid) {
            $response->assertRedirect()->assertSessionHasNoErrors();
            $this->assertSame($until, $user->digestSettings->fresh()->paused_until->toDateString());
        } else {
            $response->assertUnprocessable()->assertJsonValidationErrors('until');
            $this->assertNull($user->digestSettings->fresh()->paused_at);
        }
    }

    public static function localPauseEnds(): array
    {
        return [
            'Los Angeles today' => ['America/Los_Angeles', '2026-11-14', true],
            'Los Angeles maximum' => ['America/Los_Angeles', '2027-11-14', true],
            'Los Angeles beyond maximum' => ['America/Los_Angeles', '2027-11-15', false],
            'Tokyo yesterday' => ['Asia/Tokyo', '2026-11-14', false],
        ];
    }

    #[DataProvider('pauseMethods')]
    public function test_pause_endpoints_require_authentication_verification_and_onboarding(string $method): void
    {
        $this->{$method}('/settings/digest/pause')->assertRedirect('/login');
        $this->actingAs(User::factory()->unverified()->create())->{$method}('/settings/digest/pause')->assertRedirect('/email/verify');
        $this->actingAs(User::factory()->create())->{$method}('/settings/digest/pause')->assertRedirect('/onboarding');
    }

    public static function pauseMethods(): array
    {
        return [['put'], ['delete']];
    }

    #[DataProvider('pauseProps')]
    public function test_settings_exposes_pause_for_the_readers_local_today(?string $pausedAt, ?string $until, bool $paused, ?string $expectedUntil): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-11-15 15:00:00', 'UTC'));
        $user = User::factory()->onboarded()->create();
        $user->digestSettings->forceFill(['timezone' => 'Asia/Tokyo', 'paused_at' => $pausedAt, 'paused_until' => $until])->save();

        $this->actingAs($user)->get(route('digest.edit'))->assertOk()->assertInertia(fn (Assert $page) => $page
            ->where('settings.paused', $paused)->where('settings.paused_until', $expectedUntil));
    }

    public static function pauseProps(): array
    {
        return [
            'unpaused' => [null, null, false, null],
            'indefinite' => ['2026-11-14 12:00:00', null, true, null],
            'last local day' => ['2026-11-14 12:00:00', '2026-11-16', true, '2026-11-16'],
            'expired locally' => ['2026-11-14 12:00:00', '2026-11-15', false, null],
        ];
    }

    private function payload(): array
    {
        return ['timezone' => 'Europe/Paris', 'profile' => 'Reader profile', 'news_enabled' => false,
            'news_time' => '00:00', 'learning_enabled' => false, 'learning_time' => '23:45', 'max_items' => 12];
    }
}
