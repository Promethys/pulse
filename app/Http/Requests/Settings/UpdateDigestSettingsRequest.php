<?php

declare(strict_types=1);

namespace App\Http\Requests\Settings;

use App\Concerns\DigestSettingsValidationRules;
use App\Enums\AiChatTarget;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

final class UpdateDigestSettingsRequest extends FormRequest
{
    use DigestSettingsValidationRules;

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [...$this->digestSettingsRules(), 'ai_chat' => ['sometimes', Rule::enum(AiChatTarget::class)], 'quizzes_enabled' => ['sometimes', 'boolean']];
    }

    /** @return list<callable> */
    public function after(): array
    {
        return [function (Validator $validator): void {
            if ($this->boolean('learning_enabled') && ! $this->user()->learningAvailable()) {
                $validator->errors()->add('learning_enabled', __('Available with a learning interest'));
            }
        }];
    }
}
