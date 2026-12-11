<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\RatingReason;
use App\Enums\RatingValue;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property int $id
 * @property int $user_id
 * @property int $learning_post_id
 * @property RatingValue $value
 * @property RatingReason|null $reason
 * @property string|null $note
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read LearningPost $learningPost
 */
#[Fillable(['user_id', 'learning_post_id', 'value', 'reason', 'note'])]
class Rating extends Model
{
    protected function casts(): array
    {
        return ['value' => RatingValue::class, 'reason' => RatingReason::class];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<LearningPost, $this> */
    public function learningPost(): BelongsTo
    {
        return $this->belongsTo(LearningPost::class);
    }
}
