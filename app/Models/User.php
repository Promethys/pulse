<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property CarbonImmutable|null $email_verified_at
 * @property string|null $password
 * @property-read bool $has_password
 * @property bool $is_admin
 * @property bool $uses_instance_ai
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property CarbonImmutable|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property CarbonImmutable|null $created_at
 * @property CarbonImmutable|null $updated_at
 * @property-read DigestSettings|null $digestSettings
 * @property-read Collection<int, DeliveryChannel> $deliveryChannels
 * @property-read Collection<int, SocialAccount> $socialAccounts
 * @property-read Collection<int, AiKey> $aiKeys
 * @property-read Collection<int, DiscordGuild> $discordGuilds
 * @property-read Collection<int, Interest> $interests
 * @property-read Collection<int, SourceSubscription> $sourceSubscriptions
 * @property-read Collection<int, Source> $customSources
 * @property-read Collection<int, Post> $posts
 * @property-read Collection<int, LearningTopicUsage> $learningTopicUsages
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token', 'is_admin', 'uses_instance_ai'])]
class User extends Authenticatable implements FilamentUser, MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /** @var list<string> */
    protected $appends = ['has_password'];

    /**
     * @return Attribute<bool, never>
     */
    protected function hasPassword(): Attribute
    {
        return Attribute::get(fn (): bool => $this->password !== null);
    }

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'two_factor_confirmed_at' => 'datetime',
            'is_admin' => 'boolean',
            'uses_instance_ai' => 'boolean',
        ];
    }

    /**
     * @return HasOne<DigestSettings, $this>
     */
    public function digestSettings(): HasOne
    {
        return $this->hasOne(DigestSettings::class);
    }

    /**
     * @return HasMany<DeliveryChannel, $this>
     */
    public function deliveryChannels(): HasMany
    {
        return $this->hasMany(DeliveryChannel::class);
    }

    /**
     * @return HasMany<SocialAccount, $this>
     */
    public function socialAccounts(): HasMany
    {
        return $this->hasMany(SocialAccount::class);
    }

    /**
     * @return HasMany<AiKey, $this>
     */
    public function aiKeys(): HasMany
    {
        return $this->hasMany(AiKey::class)->orderBy('position');
    }

    /**
     * @return HasMany<DiscordGuild, $this>
     */
    public function discordGuilds(): HasMany
    {
        return $this->hasMany(DiscordGuild::class);
    }

    /**
     * @return BelongsToMany<Interest, $this>
     */
    public function interests(): BelongsToMany
    {
        return $this->belongsToMany(Interest::class)->withTimestamps();
    }

    /**
     * @return HasMany<SourceSubscription, $this>
     */
    public function sourceSubscriptions(): HasMany
    {
        return $this->hasMany(SourceSubscription::class);
    }

    /**
     * @return HasMany<Source, $this>
     */
    public function customSources(): HasMany
    {
        return $this->hasMany(Source::class);
    }

    /**
     * @return HasMany<Post, $this>
     */
    public function posts(): HasMany
    {
        return $this->hasMany(Post::class);
    }

    /**
     * @return HasMany<LearningTopicUsage, $this>
     */
    public function learningTopicUsages(): HasMany
    {
        return $this->hasMany(LearningTopicUsage::class);
    }

    /** @return HasMany<Rating, $this> */
    public function ratings(): HasMany
    {
        return $this->hasMany(Rating::class);
    }

    public function learningAvailable(): bool
    {
        return $this->interests()->where('has_learning', true)->exists();
    }

    public function canAccessPanel(Panel $panel): bool
    {
        return $this->is_admin && $this->hasVerifiedEmail();
    }
}
