<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\RatingReason;
use App\Enums\RatingValue;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class RateLearningPostRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('rate', $this->route('learningPost'));
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'value' => ['required', Rule::enum(RatingValue::class)],
            'reason' => ['nullable', Rule::enum(RatingReason::class)],
            'note' => ['nullable', 'string', 'max:500', Rule::prohibitedIf($this->input('reason') !== 'other')],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [function (Validator $validator) {
            $valueInput = $this->input('value');
            $reasonInput = $this->input('reason');
            $value = is_string($valueInput) ? RatingValue::tryFrom($valueInput) : null;
            $reason = is_string($reasonInput) ? RatingReason::tryFrom($reasonInput) : null;
            if ($value !== null && $reason !== null && ! in_array($reason, RatingReason::for($value), true)) {
                $validator->errors()->add('reason', 'Pick a reason that matches your rating.');
            }
        }];
    }
}
