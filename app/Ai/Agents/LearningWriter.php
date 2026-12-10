<?php

declare(strict_types=1);

namespace App\Ai\Agents;

use App\Enums\RatingReason;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Illuminate\JsonSchema\Types\ArrayType;
use Illuminate\Support\Str;
use Laravel\Ai\Contracts\Agent;
use Laravel\Ai\Contracts\HasStructuredOutput;
use Laravel\Ai\Promptable;

/** Writes the daily developer tip and the explanation of the topic of the day. */
class LearningWriter implements Agent, HasStructuredOutput
{
    use Promptable;

    /**
     * @param  list<string>  $recentTipTitles
     * @param  list<array{title: string, value: string, reason: ?string, note: ?string}>  $feedback
     * @param  list<string>  $existingTags
     */
    public function __construct(
        private readonly string $profile,
        private readonly array $recentTipTitles,
        private readonly array $existingTags,
        private readonly array $feedback = [],
        private readonly bool $withQuiz = false,
    ) {}

    public function instructions(): string
    {
        $lines = ['You write a daily learning post for one software developer: a practical tip and the explanation of a software-engineering topic.'];

        if (trim($this->profile) !== '') {
            $lines[] = "Reader profile: {$this->profile}";
        }

        return implode("\n", [
            ...$lines,
            'Level: intermediate to advanced, never basics. No beginner material such as how to declare a variable; prefer something non-obvious that is worth researching further.',
            ...$this->feedbackLines(),
            '',
            'Tip:',
            '- One practical, specific tip (git, the command line, Laravel, PHP, Claude Code, debugging, tooling…), not related to the topic.',
            '- title: plain text, at most 80 characters.',
            '- body: Markdown, a few lines, at most 600 characters; a short code snippet is welcome, always in a fenced block naming its language (for example ```php).',
            '',
            'Topic:',
            '- body: Markdown, about 5 lines, at most 900 characters, explaining the idea, why it matters and when to use it.',
            '- stack_angle: one short paragraph applying the topic to the reader\'s main stack as described in their profile. Use an empty string when the profile names no stack or the topic does not apply.',
            '- links: 1 or 2 references you are certain exist (official documentation or well-known articles), each with a title and a URL.',
            '',
            'Tags for both: 1 to 3 lowercase slugs. Reuse an existing tag whenever one fits.',
            'Existing tags: '.($this->existingTags === [] ? '(none yet)' : implode(', ', $this->existingTags)),
            ...$this->quizInstructions(),
            '',
            'Do not repeat any of these recent tips: '.($this->recentTipTitles === [] ? '(none yet)' : implode(' | ', $this->recentTipTitles)),
        ]);
    }

    /** @return list<string> */
    private function feedbackLines(): array
    {
        if ($this->feedback === []) {
            return [];
        }

        $lines = ['Reader feedback on recent posts (adapt the level and the choice of subjects; never mention this feedback):'];
        foreach ($this->feedback as $feedback) {
            $description = $feedback['value'] === 'up' ? 'Liked' : 'Disliked';
            $reason = $feedback['reason'] === null ? null : RatingReason::tryFrom($feedback['reason']);
            if ($reason === RatingReason::Other && filled($feedback['note'])) {
                $description .= ', note: "'.Str::substr(Str::squish(str_replace('"', "'", $feedback['note'])), 0, 200).'"';
            } elseif ($reason !== null) {
                $description .= ', '.strtolower($reason->label());
            }
            $lines[] = "- {$description}: {$feedback['title']}";
        }

        return $lines;
    }

    /** @return list<string> */
    private function quizInstructions(): array
    {
        if (! $this->withQuiz) {
            return [];
        }

        return [
            '',
            'Quiz for both: 1 or 2 multiple-choice questions that check understanding of that tip or topic, never trivia. Each has 3 or 4 short options (plain text, at most 80 characters) and exactly one correct option; answer is its 0-based index. Vary the position of the correct option.',
        ];
    }

    public function schema(JsonSchema $schema): array
    {
        return [
            'tip' => $schema->object(fn (JsonSchema $schema) => [
                'title' => $schema->string()->required(),
                'body' => $schema->string()->required(),
                'tags' => $schema->array()->items($schema->string())->required(),
                ...$this->quizSchema($schema),
            ])->required(),
            'topic' => $schema->object(fn (JsonSchema $schema) => [
                'body' => $schema->string()->required(),
                'stack_angle' => $schema->string()->required(),
                'links' => $schema->array()->items($schema->object(fn (JsonSchema $schema) => [
                    'title' => $schema->string()->required(),
                    'url' => $schema->string()->required(),
                ]))->required(),
                'tags' => $schema->array()->items($schema->string())->required(),
                ...$this->quizSchema($schema),
            ])->required(),
        ];
    }

    /** @return array<string, ArrayType> */
    private function quizSchema(JsonSchema $schema): array
    {
        if (! $this->withQuiz) {
            return [];
        }

        return ['quiz' => $schema->array()->items($schema->object(fn (JsonSchema $schema) => [
            'question' => $schema->string()->required(),
            'options' => $schema->array()->items($schema->string())->required(),
            'answer' => $schema->integer()->required(),
        ]))->required()];
    }
}
