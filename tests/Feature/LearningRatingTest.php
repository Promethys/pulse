<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\LearningKind;
use App\Enums\PostKind;
use App\Models\LearningPost;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class LearningRatingTest extends TestCase
{
    use RefreshDatabase;

    public function test_owner_can_rate_switch_and_remove_a_rating(): void
    {
        $user = User::factory()->onboarded()->create();
        $entry = $this->entry($user);
        $url = '/learning/'.$entry->id.'/rating';

        $this->actingAs($user)->putJson($url, ['value' => 'down', 'reason' => 'other', 'note' => 'Details'])
            ->assertOk()->assertExactJson(['value' => 'down', 'reason' => 'other', 'note' => 'Details']);
        $this->putJson($url, ['value' => 'up'])->assertOk()
            ->assertExactJson(['value' => 'up', 'reason' => null, 'note' => null]);
        $this->assertDatabaseCount('ratings', 1);
        $this->deleteJson($url)->assertNoContent();
        $this->assertDatabaseCount('ratings', 0);
    }

    public function test_rating_validation_rejects_mismatched_reason_and_invalid_note(): void
    {
        $user = User::factory()->onboarded()->create();
        $url = '/learning/'.$this->entry($user)->id.'/rating';

        $this->actingAs($user)->putJson($url, ['value' => 'up', 'reason' => 'too_basic'])->assertUnprocessable()->assertJsonValidationErrors('reason');
        $this->putJson($url, ['value' => 'down', 'note' => 'Details'])->assertUnprocessable()->assertJsonValidationErrors('note');
        $this->putJson($url, ['value' => 'down', 'reason' => 'other', 'note' => str_repeat('a', 501)])->assertUnprocessable()->assertJsonValidationErrors('note');
        $this->putJson($url, ['value' => 'unknown'])->assertUnprocessable()->assertJsonValidationErrors('value');
    }

    public function test_rating_requires_authentication_and_ownership(): void
    {
        $entry = $this->entry(User::factory()->onboarded()->create());
        $url = '/learning/'.$entry->id.'/rating';

        $this->put($url, ['value' => 'up'])->assertRedirect(route('login'));
        $this->actingAs(User::factory()->onboarded()->create())->putJson($url, ['value' => 'up'])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();
    }

    #[DataProvider('ratingReasons')]
    public function test_reasons_match_their_rating(string $value, string $reason): void
    {
        $user = User::factory()->onboarded()->create();
        $url = '/learning/'.$this->entry($user)->id.'/rating';

        $this->actingAs($user)->putJson($url, ['value' => $value, 'reason' => $reason])
            ->assertOk()->assertJsonPath('reason', $reason);
        $this->putJson($url, ['value' => $value === 'up' ? 'down' : 'up', 'reason' => $reason])
            ->assertUnprocessable()->assertJsonValidationErrors('reason');
    }

    public static function ratingReasons(): array
    {
        return [
            'learned' => ['up', 'learned_something'], 'level' => ['up', 'right_level'],
            'work' => ['up', 'useful_at_work'], 'explained' => ['up', 'well_explained'],
            'basic' => ['down', 'too_basic'], 'advanced' => ['down', 'too_advanced'],
            'relevant' => ['down', 'not_relevant'], 'inaccurate' => ['down', 'inaccurate'],
            'long' => ['down', 'too_long'],
        ];
    }

    public function test_other_accepts_a_note_for_either_vote_and_non_other_rejects_it(): void
    {
        $user = User::factory()->onboarded()->create();
        $url = '/learning/'.$this->entry($user)->id.'/rating';
        $this->actingAs($user);
        foreach (['up' => 'right_level', 'down' => 'too_basic'] as $value => $reason) {
            $this->putJson($url, ['value' => $value, 'reason' => 'other', 'note' => str_repeat('a', 500)])
                ->assertOk()->assertExactJson(['value' => $value, 'reason' => 'other', 'note' => str_repeat('a', 500)]);
            $this->putJson($url, ['value' => $value, 'reason' => $reason, 'note' => 'Details'])
                ->assertUnprocessable()->assertJsonValidationErrors('note');
        }
    }

    public function test_deleting_a_missing_rating_is_harmless(): void
    {
        $user = User::factory()->onboarded()->create();
        $url = '/learning/'.$this->entry($user)->id.'/rating';
        $this->actingAs($user)->deleteJson($url)->assertNoContent();
        $this->assertDatabaseCount('ratings', 0);
    }

    public function test_unverified_and_not_onboarded_readers_cannot_rate(): void
    {
        $unverified = User::factory()->unverified()->onboarded()->create();
        $url = '/learning/'.$this->entry($unverified)->id.'/rating';
        $this->actingAs($unverified)->putJson($url, ['value' => 'up'])->assertForbidden();
        $this->deleteJson($url)->assertForbidden();

        $user = User::factory()->create();
        $url = '/learning/'.$this->entry($user)->id.'/rating';
        $this->actingAs($user)->putJson($url, ['value' => 'up'])->assertRedirect(route('onboarding.show'));
        $this->deleteJson($url)->assertRedirect(route('onboarding.show'));
        $this->assertDatabaseCount('ratings', 0);
    }

    public function test_rating_requests_are_limited_per_reader(): void
    {
        $user = User::factory()->onboarded()->create();
        $url = '/learning/'.$this->entry($user)->id.'/rating';
        $this->actingAs($user);
        for ($i = 0; $i < 60; $i++) {
            $this->putJson($url, ['value' => 'up'])->assertOk();
        }
        $this->putJson($url, ['value' => 'up'])->assertTooManyRequests();
    }

    public function test_rating_is_exposed_on_learning_surfaces_only_for_the_reader(): void
    {
        $this->travelTo(now()->setDate(2026, 10, 28)->startOfDay());
        $user = User::factory()->onboarded()->create();
        $entry = $this->entry($user);
        $other = User::factory()->create();
        $other->ratings()->create(['learning_post_id' => $entry->id, 'value' => 'down', 'reason' => 'other', 'note' => 'Private']);
        $urls = [
            '/dashboard' => 'day.learning.tip.rating',
            '/learning' => 'entries.0.rating',
            '/learning/'.$entry->id => 'entry.rating',
            '/search?type=learning&q=Tip' => 'results.0.rating',
        ];
        $this->actingAs($user);
        foreach ($urls as $url => $path) {
            $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where($path, null));
        }
        $user->ratings()->create(['learning_post_id' => $entry->id, 'value' => 'up', 'reason' => 'other', 'note' => 'Mine']);
        foreach ($urls as $url => $path) {
            $this->get($url)->assertOk()->assertInertia(fn (Assert $page) => $page->where($path, ['value' => 'up', 'reason' => 'other', 'note' => 'Mine']));
        }
    }

    private function entry(User $user): LearningPost
    {
        $post = Post::query()->create(['user_id' => $user->id, 'date' => '2026-10-28', 'kind' => PostKind::Learning]);

        return $post->learningPosts()->create(['kind' => LearningKind::Tip, 'title' => 'Tip', 'body' => 'Body', 'links' => []]);
    }
}
