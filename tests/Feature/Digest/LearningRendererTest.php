<?php

declare(strict_types=1);

namespace Tests\Feature\Digest;

use App\Digest\Rendering\LearningRenderer;
use App\Digest\Rendering\MessageSplitter;
use App\Digest\Rendering\RenderedPost;
use App\Enums\LearningKind;
use App\Enums\PostKind;
use App\Models\Post;
use Carbon\CarbonImmutable;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LearningRendererTest extends TestCase
{
    use RefreshDatabase;

    private CarbonImmutable $date;

    protected function setUp(): void
    {
        parent::setUp();
        $this->date = CarbonImmutable::parse('2026-10-16');
    }

    public function test_appends_one_quiz_block_after_the_topic_block_with_tip_questions_first(): void
    {
        $rendered = $this->render(
            tipQuiz: [['question' => 'What traces a slow query?', 'options' => ['EXPLAIN', 'SELECT', 'COUNT'], 'answer' => 0]],
            topicQuiz: [['question' => 'What makes retries safe?', 'options' => ['A unique constraint', 'A sleep', 'A cache'], 'answer' => 2]],
        );

        $this->assertSame(
            "## 💡 Trace a slow query\nUse an execution plan.\n\n## 📚 Idempotency keys\nRetries can be safe.\n\n## ❓ Quiz\n**What traces a slow query?**\nA. EXPLAIN\nB. SELECT\nC. COUNT\nAnswer: ||A||\n\n**What makes retries safe?**\nA. A unique constraint\nB. A sleep\nC. A cache\nAnswer: ||C||",
            $rendered->messages[0],
        );
    }

    public function test_escapes_quiz_questions_and_options(): void
    {
        $rendered = $this->render(
            tipQuiz: [['question' => 'Q *and* |', 'options' => ['A *', 'B |', 'C >'], 'answer' => 1]],
        );

        $this->assertStringContainsString(
            "## ❓ Quiz\n**Q \\*and\\* \\|**\nA. A \\*\nB. B \\|\nC. C \\>\nAnswer: ||B||",
            $rendered->messages[0],
        );
    }

    public function test_adds_no_quiz_block_without_quizzes(): void
    {
        $rendered = $this->render();

        $this->assertSame("## 💡 Trace a slow query\nUse an execution plan.\n\n## 📚 Idempotency keys\nRetries can be safe.", $rendered->messages[0]);
    }

    public function test_a_quiz_that_would_overflow_the_last_message_goes_to_its_own_message(): void
    {
        $option = str_repeat('o', 70);
        $rendered = $this->render(
            topicBody: str_repeat('a', 1900),
            tipQuiz: [
                ['question' => 'Which statement about idempotency keys is true?', 'options' => [$option, $option.' one', $option.' two', $option.' three'], 'answer' => 3],
                ['question' => 'Where should the key be checked?', 'options' => [$option, $option.' one', $option.' two', $option.' three'], 'answer' => 0],
            ],
        );

        $this->assertCount(2, $rendered->messages);
        $this->assertStringContainsString('## 📚 Idempotency keys', $rendered->messages[0]);
        $this->assertStringNotContainsString('❓', $rendered->messages[0]);
        $this->assertStringStartsWith('## ❓ Quiz', $rendered->messages[1]);
        foreach ($rendered->messages as $message) {
            $this->assertLessThanOrEqual(MessageSplitter::DISCORD_LIMIT, mb_strlen($message));
        }
    }

    /**
     * @param  list<array{question: string, options: list<string>, answer: int}>|null  $tipQuiz
     * @param  list<array{question: string, options: list<string>, answer: int}>|null  $topicQuiz
     */
    private function render(?array $tipQuiz = null, ?array $topicQuiz = null, string $topicBody = 'Retries can be safe.'): RenderedPost
    {
        $post = Post::factory()->create(['kind' => PostKind::Learning, 'date' => '2026-10-16']);
        $tip = $post->learningPosts()->create(['kind' => LearningKind::Tip, 'title' => 'Trace a slow query', 'body' => 'Use an execution plan.', 'links' => [], 'quiz' => $tipQuiz]);
        $topic = $post->learningPosts()->create(['kind' => LearningKind::Topic, 'title' => 'Idempotency keys', 'body' => $topicBody, 'links' => [], 'quiz' => $topicQuiz]);

        return (new LearningRenderer(new MessageSplitter))->render($this->date, $tip, $topic);
    }
}
