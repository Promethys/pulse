import userEvent from '@testing-library/user-event';
import { render, screen } from '@testing-library/vue';
import { describe, expect, it, vi } from 'vite-plus/test';
import TipCard from '@/components/pulse/TipCard.vue';
import { learningPostProps } from '../../support/dayProps';

describe('TipCard', () => {
    it('links the clamped title to the full learning entry', () => {
        const tip = learningPostProps('tip');
        render(TipCard, { props: { tip } });
        const title = screen.getByRole('heading', { name: tip.title });
        expect(title).toHaveClass('line-clamp-2');
        expect(title).toHaveAttribute('title', tip.title);
        expect(screen.getByRole('link', { name: tip.title })).toHaveAttribute(
            'href',
            '/learning/21',
        );
        expect(screen.getByText('Programming')).toBeVisible();
        expect(
            screen.getByRole('button', { name: 'Ask ChatGPT' }),
        ).toBeVisible();
        expect(
            screen.queryByRole('button', { name: 'Read more' }),
        ).not.toBeInTheDocument();
    });

    it('renders server HTML as prose including formatting, code, lists and links', () => {
        render(TipCard, { props: { tip: learningPostProps('tip') } });
        expect(screen.getByText('EXPLAIN').tagName).toBe('STRONG');
        expect(screen.getByText('SELECT').tagName).toBe('CODE');
        expect(
            screen.getByText('SELECT 1;').closest('pre'),
        ).toBeInTheDocument();
        expect(screen.getByRole('listitem')).toHaveTextContent('Measure first');
        const link = screen.getByRole('link', { name: 'Query plan guide' });
        expect(link).toHaveAttribute('href', 'https://docs.example.test/plans');
        expect(link.closest('.pulse-prose')).toHaveClass('line-clamp-6');
    });

    it.each([
        null,
        [],
        [
            {
                question: 'Question?',
                options: ['One', 'Two', 'Three'],
                answer: 0,
            },
        ],
    ])('shows the quiz only when it has questions: %s', (quiz) => {
        const tip = { ...learningPostProps('tip'), quiz };
        render(TipCard, { props: { tip } });
        const button = screen.queryByRole('button', { name: /Quiz yourself/ });
        if (quiz?.length) expect(button).toBeVisible();
        else expect(button).not.toBeInTheDocument();
    });

    it('accepts no tags without inventing a chip', () => {
        const tip = learningPostProps('tip');
        tip.tags = [];
        render(TipCard, { props: { tip } });
        expect(screen.queryByText('Programming')).not.toBeInTheDocument();
        expect(screen.getByRole('heading', { name: tip.title })).toBeVisible();
    });

    it('shows the full title once the card is expanded', async () => {
        vi.spyOn(HTMLElement.prototype, 'scrollHeight', 'get').mockReturnValue(
            300,
        );
        vi.spyOn(HTMLElement.prototype, 'clientHeight', 'get').mockReturnValue(
            120,
        );
        const user = userEvent.setup();
        render(TipCard, { props: { tip: learningPostProps() } });
        const title = screen.getByRole('heading', { level: 3 });

        expect(title).toHaveClass('line-clamp-2');

        await user.click(
            await screen.findByRole('button', { name: 'Read more' }),
        );

        expect(title).not.toHaveClass('line-clamp-2');
    });
});

describe('tag links', () => {
    it('links the tip tag to filtered learning', () => {
        render(TipCard, { props: { tip: learningPostProps('tip') } });
        expect(
            screen.getByRole('link', { name: 'Programming' }),
        ).toHaveAttribute('href', '/learning?tag=programming');
    });
});
