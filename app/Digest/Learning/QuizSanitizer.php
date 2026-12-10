<?php

declare(strict_types=1);

namespace App\Digest\Learning;

/** Drops anything the model may return that is not a well-formed multiple-choice quiz. */
final class QuizSanitizer
{
    private const MAX_QUESTIONS = 2;

    private const MAX_QUESTION_LENGTH = 200;

    private const MAX_OPTION_LENGTH = 80;

    /**
     * @return list<array{question: string, options: list<string>, answer: int}>|null
     */
    public function sanitize(mixed $quiz): ?array
    {
        if (! is_array($quiz)) {
            return null;
        }

        $questions = [];

        foreach ($quiz as $entry) {
            $question = $this->question($entry);

            if ($question !== null) {
                $questions[] = $question;
            }

            if (count($questions) === self::MAX_QUESTIONS) {
                break;
            }
        }

        return $questions === [] ? null : $questions;
    }

    /**
     * @return array{question: string, options: list<string>, answer: int}|null
     */
    private function question(mixed $entry): ?array
    {
        if (! is_array($entry) || ! is_string($entry['question'] ?? null)) {
            return null;
        }

        $question = trim($entry['question']);
        if ($question === '' || mb_strlen($question) > self::MAX_QUESTION_LENGTH) {
            return null;
        }

        $answer = $entry['answer'] ?? null;
        if (! is_int($answer)) {
            return null;
        }

        $options = [];
        foreach (is_array($entry['options'] ?? null) ? $entry['options'] : [] as $option) {
            if (! is_string($option)) {
                return null;
            }

            $trimmed = trim($option);
            if ($trimmed === '' || mb_strlen($trimmed) > self::MAX_OPTION_LENGTH) {
                return null;
            }

            $options[] = $trimmed;
        }

        if (count($options) < 3 || count($options) > 4 || count($options) !== count(array_unique($options))) {
            return null;
        }

        if ($answer < 0 || $answer >= count($options)) {
            return null;
        }

        return ['question' => $question, 'options' => $options, 'answer' => $answer];
    }
}
