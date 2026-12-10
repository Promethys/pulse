<?php

declare(strict_types=1);

namespace Tests\Unit\Digest;

use App\Digest\Learning\QuizSanitizer;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class QuizSanitizerTest extends TestCase
{
    public function test_returns_null_for_anything_but_an_array(): void
    {
        $sanitizer = new QuizSanitizer;

        $this->assertNull($sanitizer->sanitize(null));
        $this->assertNull($sanitizer->sanitize('quiz'));
        $this->assertNull($sanitizer->sanitize(3));
        $this->assertNull($sanitizer->sanitize([]));
    }

    public function test_keeps_a_valid_quiz_trimmed(): void
    {
        $quiz = [
            ['question' => '  What does an idempotency key prevent? ', 'options' => [' Duplicate retries ', 'Slow reads', 'Disk usage'], 'answer' => 0],
            ['question' => 'Where is it stored?', 'options' => ['A column with a unique constraint', 'The session', 'The cache', 'A log line'], 'answer' => 1],
        ];

        $this->assertSame([
            ['question' => 'What does an idempotency key prevent?', 'options' => ['Duplicate retries', 'Slow reads', 'Disk usage'], 'answer' => 0],
            ['question' => 'Where is it stored?', 'options' => ['A column with a unique constraint', 'The session', 'The cache', 'A log line'], 'answer' => 1],
        ], (new QuizSanitizer)->sanitize($quiz));
    }

    public function test_keeps_at_most_two_questions(): void
    {
        $quiz = [
            ['question' => 'First?', 'options' => ['a', 'b', 'c'], 'answer' => 0],
            ['question' => 'Second?', 'options' => ['a', 'b', 'c'], 'answer' => 1],
            ['question' => 'Third?', 'options' => ['a', 'b', 'c'], 'answer' => 2],
        ];

        $this->assertSame([
            ['question' => 'First?', 'options' => ['a', 'b', 'c'], 'answer' => 0],
            ['question' => 'Second?', 'options' => ['a', 'b', 'c'], 'answer' => 1],
        ], (new QuizSanitizer)->sanitize($quiz));
    }

    #[DataProvider('invalidQuestions')]
    public function test_drops_invalid_questions_and_returns_null_when_none_remain(mixed $question): void
    {
        $sanitizer = new QuizSanitizer;

        $this->assertNull($sanitizer->sanitize([$question]));
        $this->assertSame(
            [['question' => 'Valid?', 'options' => ['a', 'b', 'c'], 'answer' => 0]],
            $sanitizer->sanitize([$question, ['question' => 'Valid?', 'options' => ['a', 'b', 'c'], 'answer' => 0]]),
        );
    }

    /** @return array<string, array{mixed}> */
    public static function invalidQuestions(): array
    {
        return [
            'question not a string' => [['question' => ['nested'], 'options' => ['a', 'b', 'c'], 'answer' => 0]],
            'question blank' => [['question' => '   ', 'options' => ['a', 'b', 'c'], 'answer' => 0]],
            'question too long' => [['question' => str_repeat('q', 201), 'options' => ['a', 'b', 'c'], 'answer' => 0]],
            'question missing' => [['options' => ['a', 'b', 'c'], 'answer' => 0]],
            'options missing' => [['question' => 'Q?', 'answer' => 0]],
            'options not a list' => [['question' => 'Q?', 'options' => 'abc', 'answer' => 0]],
            'two options' => [['question' => 'Q?', 'options' => ['a', 'b'], 'answer' => 0]],
            'five options' => [['question' => 'Q?', 'options' => ['a', 'b', 'c', 'd', 'e'], 'answer' => 0]],
            'option not a string' => [['question' => 'Q?', 'options' => ['a', 2, 'c'], 'answer' => 0]],
            'option blank' => [['question' => 'Q?', 'options' => ['a', '  ', 'c'], 'answer' => 0]],
            'option too long' => [['question' => 'Q?', 'options' => ['a', str_repeat('b', 81), 'c'], 'answer' => 0]],
            'duplicate options' => [['question' => 'Q?', 'options' => ['a', 'a', 'c'], 'answer' => 0]],
            'answer missing' => [['question' => 'Q?', 'options' => ['a', 'b', 'c']]],
            'answer not an int' => [['question' => 'Q?', 'options' => ['a', 'b', 'c'], 'answer' => '1']],
            'answer negative' => [['question' => 'Q?', 'options' => ['a', 'b', 'c'], 'answer' => -1]],
            'answer out of range' => [['question' => 'Q?', 'options' => ['a', 'b', 'c'], 'answer' => 3]],
            'entry not an array' => ['not a question'],
        ];
    }

    public function test_reindexes_options_from_an_associative_array(): void
    {
        $quiz = [['question' => 'Q?', 'options' => ['x' => 'a', 'y' => 'b', 'z' => 'c'], 'answer' => 2]];

        $this->assertSame([['question' => 'Q?', 'options' => ['a', 'b', 'c'], 'answer' => 2]], (new QuizSanitizer)->sanitize($quiz));
    }
}
