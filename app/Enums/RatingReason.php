<?php

declare(strict_types=1);

namespace App\Enums;

enum RatingReason: string
{
    case TooBasic = 'too_basic';
    case TooAdvanced = 'too_advanced';
    case NotRelevant = 'not_relevant';
    case Inaccurate = 'inaccurate';
    case TooLong = 'too_long';
    case LearnedSomething = 'learned_something';
    case RightLevel = 'right_level';
    case UsefulAtWork = 'useful_at_work';
    case WellExplained = 'well_explained';
    case Other = 'other';

    public function value(): ?RatingValue
    {
        return match ($this) {
            self::TooBasic, self::TooAdvanced, self::NotRelevant, self::Inaccurate, self::TooLong => RatingValue::Down,
            self::LearnedSomething, self::RightLevel, self::UsefulAtWork, self::WellExplained => RatingValue::Up,
            self::Other => null,
        };
    }

    /** @return list<self> */
    public static function for(RatingValue $value): array
    {
        return array_values(array_filter(self::cases(), fn (self $reason) => $reason->value() === null || $reason->value() === $value));
    }

    public function label(): string
    {
        return match ($this) {
            self::TooBasic => 'Too basic', self::TooAdvanced => 'Too advanced', self::NotRelevant => 'Not relevant to me',
            self::Inaccurate => 'Inaccurate', self::TooLong => 'Too long', self::LearnedSomething => 'Learned something',
            self::RightLevel => 'Right level', self::UsefulAtWork => 'Useful at work', self::WellExplained => 'Well explained', self::Other => 'Other',
        };
    }
}
