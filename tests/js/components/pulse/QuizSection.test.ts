import userEvent from '@testing-library/user-event';
import { render, screen, waitFor, within } from '@testing-library/vue';
import { describe, expect, it } from 'vite-plus/test';
import QuizSection from '@/components/pulse/QuizSection.vue';

const quiz = [
    {
        question: 'First question?',
        options: ['One', 'Two', 'Three'],
        answer: 1,
    },
    {
        question: 'Second question?',
        options: ['Red', 'Blue', 'Green'],
        answer: 0,
    },
];

describe('QuizSection', () => {
    it('starts closed and opens with questions and lettered options', async () => {
        const user = userEvent.setup();
        render(QuizSection, { props: { quiz } });
        expect(screen.queryByText('First question?')).not.toBeInTheDocument();
        await user.click(
            screen.getByRole('button', { name: 'Quiz yourself (2)' }),
        );
        expect(screen.getByText('First question?')).toBeVisible();
        expect(screen.getByRole('button', { name: 'A. One' })).toBeVisible();
        expect(screen.getByRole('button', { name: 'B. Two' })).toBeVisible();
    });

    it('locks a correct answer and resets it', async () => {
        const user = userEvent.setup();
        render(QuizSection, { props: { quiz } });
        await user.click(
            screen.getByRole('button', { name: 'Quiz yourself (2)' }),
        );
        const question = screen.getByRole('group', { name: 'First question?' });
        await user.click(
            within(question).getByRole('button', { name: 'B. Two' }),
        );
        expect(within(question).getByRole('status')).toHaveTextContent(
            'Correct.',
        );
        expect(
            within(question).getByRole('button', { name: 'B. Two' }),
        ).toHaveAttribute('aria-pressed', 'true');
        expect(
            within(question).getByRole('button', { name: 'B. Two' }),
        ).toHaveAttribute('data-state', 'correct');
        expect(
            within(question).getByRole('button', { name: 'A. One' }),
        ).toBeDisabled();
        await user.click(
            within(question).getByRole('button', { name: 'Try again' }),
        );
        expect(within(question).queryByRole('status')).not.toBeInTheDocument();
        expect(
            within(question).getByRole('button', { name: 'A. One' }),
        ).toBeEnabled();
        expect(
            within(question).getByRole('button', { name: 'A. One' }),
        ).toHaveFocus();
        expect(
            within(question).getByRole('button', { name: 'B. Two' }),
        ).toHaveAttribute('aria-pressed', 'false');
    });

    it('shows the correct answer after a wrong choice and keeps questions independent', async () => {
        const user = userEvent.setup();
        render(QuizSection, { props: { quiz } });
        await user.click(
            screen.getByRole('button', { name: 'Quiz yourself (2)' }),
        );
        const first = screen.getByRole('group', { name: 'First question?' });
        const second = screen.getByRole('group', { name: 'Second question?' });
        await user.click(within(first).getByRole('button', { name: 'A. One' }));
        expect(within(first).getByRole('status')).toHaveTextContent(
            'Not quite. The answer is B.',
        );
        expect(
            within(first).getByRole('button', { name: 'A. One' }),
        ).toHaveAttribute('data-state', 'wrong');
        expect(
            within(first).getByRole('button', { name: 'B. Two' }),
        ).toHaveAttribute('data-state', 'correct');
        expect(
            within(first).getByRole('button', { name: 'B. Two' }),
        ).toBeDisabled();
        expect(
            within(second).getByRole('button', { name: 'A. Red' }),
        ).toBeEnabled();
        await user.click(
            within(second).getByRole('button', { name: 'A. Red' }),
        );
        await user.click(
            within(first).getByRole('button', { name: 'Try again' }),
        );
        expect(within(second).getByRole('status')).toHaveTextContent(
            'Correct.',
        );
        await user.click(
            within(second).getByRole('button', { name: 'Try again' }),
        );
        expect(
            within(second).getByRole('button', { name: 'A. Red' }),
        ).toHaveFocus();
    });

    it('moves focus to Try again after answering', async () => {
        const user = userEvent.setup();
        render(QuizSection, { props: { quiz } });
        await user.click(
            screen.getByRole('button', { name: 'Quiz yourself (2)' }),
        );
        const question = screen.getByRole('group', { name: 'First question?' });
        await user.click(
            within(question).getByRole('button', { name: 'A. One' }),
        );
        await waitFor(() =>
            expect(
                within(question).getByRole('button', { name: 'Try again' }),
            ).toHaveFocus(),
        );
    });
});
