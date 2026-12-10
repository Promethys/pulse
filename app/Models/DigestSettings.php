<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\AiChatTarget;
use Carbon\CarbonImmutable;
use Database\Factories\DigestSettingsFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property string $timezone
 * @property string|null $profile
 * @property bool $news_enabled
 * @property string $news_time
 * @property bool $learning_enabled
 * @property string $learning_time
 * @property AiChatTarget $ai_chat
 * @property bool $quizzes_enabled
 * @property int $max_items
 * @property CarbonImmutable|null $paused_at
 * @property CarbonImmutable|null $paused_until
 * @property CarbonImmutable|null $onboarded_at
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read User $user
 */
#[Fillable(['timezone', 'profile', 'news_enabled', 'news_time', 'learning_enabled', 'learning_time', 'max_items', 'ai_chat', 'quizzes_enabled'])]
class DigestSettings extends Model
{
    /** @use HasFactory<DigestSettingsFactory> */
    use HasFactory;

    protected $table = 'digest_settings';

    /** @var array<string, mixed> */
    protected $attributes = ['ai_chat' => 'chatgpt'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'news_enabled' => 'boolean',
            'learning_enabled' => 'boolean',
            'quizzes_enabled' => 'boolean',
            'max_items' => 'integer',
            'ai_chat' => AiChatTarget::class,
            'onboarded_at' => 'datetime',
            'paused_at' => 'datetime',
            'paused_until' => 'date',
        ];
    }

    public function isPausedOn(CarbonImmutable $localDate): bool
    {
        return $this->paused_at !== null
            && ($this->paused_until === null || $localDate->toDateString() <= $this->paused_until->toDateString());
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
