import { render, screen, waitFor } from '@testing-library/vue';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vite-plus/test';
import { toast } from 'vue-sonner';
import RatingButtons from '@/components/pulse/RatingButtons.vue';
import { http } from '../../support/inertia';

describe('RatingButtons', () => {
    it('saves a vote and offers matching reasons', async () => {
        const user = userEvent.setup();
        render(RatingButtons, { props: { learningPostId: 1, rating: null } });
        const useful = screen.getByRole('button', { name: 'Useful' });
        expect(useful).toHaveAttribute('aria-pressed', 'false');
        await user.click(useful);
        expect(useful).toHaveAttribute('aria-pressed', 'true');
        expect(http.submit).toHaveBeenCalled();
        expect(
            screen.getByRole('button', { name: 'Right level' }),
        ).toBeVisible();
        expect(
            screen.queryByRole('button', { name: 'Too basic' }),
        ).not.toBeInTheDocument();
    });

    it.each([
        [null, 'false', 'false'],
        [{ value: 'up' as const, reason: null, note: null }, 'true', 'false'],
        [{ value: 'down' as const, reason: null, note: null }, 'false', 'true'],
    ])('reflects the initial rating', (rating, up, down) => {
        render(RatingButtons, { props: { learningPostId: 1, rating } });
        expect(screen.getByRole('button', { name: 'Useful' })).toHaveAttribute(
            'aria-pressed',
            up,
        );
        expect(
            screen.getByRole('button', { name: 'Not useful' }),
        ).toHaveAttribute('aria-pressed', down);
    });

    it.each([
        ['Useful', 'Right level', 'Too basic', 'up', 'right_level'],
        ['Not useful', 'Too basic', 'Right level', 'down', 'too_basic'],
    ])(
        'saves %s and a matching reason',
        async (thumb, reason, absent, value, reasonValue) => {
            const user = userEvent.setup();
            const payloads: unknown[] = [];
            http.submit.mockImplementation(async () => {
                payloads.push({
                    value: Reflect.get(http, 'value'),
                    reason: Reflect.get(http, 'reason'),
                    note: Reflect.get(http, 'note'),
                });
            });
            render(RatingButtons, {
                props: { learningPostId: 1, rating: null },
            });
            await user.click(screen.getByRole('button', { name: thumb }));
            await waitFor(() => expect(http.submit).toHaveBeenCalledTimes(1));
            expect(http.submit.mock.calls[0][0]).toEqual({
                url: '/learning/1/rating',
                method: 'put',
            });
            expect(
                screen.queryByRole('button', { name: absent }),
            ).not.toBeInTheDocument();
            await user.click(screen.getByRole('button', { name: reason }));
            await waitFor(() => expect(http.submit).toHaveBeenCalledTimes(2));
            expect(payloads).toEqual([
                { value, reason: null, note: null },
                { value, reason: reasonValue, note: null },
            ]);
            await waitFor(() =>
                expect(
                    screen.queryByRole('button', { name: reason }),
                ).not.toBeInTheDocument(),
            );
        },
    );

    it('sends an Other note and displays its character count', async () => {
        const user = userEvent.setup();
        const payloads: unknown[] = [];
        http.submit.mockImplementation(async () => {
            payloads.push({
                value: Reflect.get(http, 'value'),
                reason: Reflect.get(http, 'reason'),
                note: Reflect.get(http, 'note'),
            });
        });
        render(RatingButtons, { props: { learningPostId: 1, rating: null } });
        await user.click(screen.getByRole('button', { name: 'Not useful' }));
        await user.click(screen.getByRole('button', { name: 'Other' }));
        await user.type(
            screen.getByRole('textbox', { name: 'Reason' }),
            'Details',
        );
        expect(screen.getByText('7 / 500')).toBeVisible();
        await user.click(screen.getByRole('button', { name: 'Send' }));
        await waitFor(() => expect(http.submit).toHaveBeenCalledTimes(2));
        expect(payloads[1]).toEqual({
            value: 'down',
            reason: 'other',
            note: 'Details',
        });
        await waitFor(() =>
            expect(
                screen.queryByRole('textbox', { name: 'Reason' }),
            ).not.toBeInTheDocument(),
        );
    });

    it('labels each popover with a heading', async () => {
        const user = userEvent.setup();
        render(RatingButtons, { props: { learningPostId: 1, rating: null } });
        await user.click(screen.getByRole('button', { name: 'Not useful' }));
        expect(
            await screen.findByRole('dialog', { name: 'What was wrong?' }),
        ).toBeVisible();
        await user.click(screen.getByRole('button', { name: 'Useful' }));
        expect(
            await screen.findByRole('dialog', {
                name: 'What made it useful?',
            }),
        ).toBeVisible();
    });

    it('marks the saved reason chip as pressed', async () => {
        const user = userEvent.setup();
        const view = render(RatingButtons, {
            props: { learningPostId: 1, rating: null },
        });
        await user.click(screen.getByRole('button', { name: 'Not useful' }));
        await view.rerender({
            rating: { value: 'down', reason: 'too_basic', note: null },
        });
        expect(
            screen.getByRole('button', { name: 'Too basic' }),
        ).toHaveAttribute('aria-pressed', 'true');
        expect(
            screen.getByRole('button', { name: 'Too long' }),
        ).toHaveAttribute('aria-pressed', 'false');
    });

    it('focuses the textarea when Other is chosen', async () => {
        const user = userEvent.setup();
        render(RatingButtons, { props: { learningPostId: 1, rating: null } });
        await user.click(screen.getByRole('button', { name: 'Not useful' }));
        await user.click(screen.getByRole('button', { name: 'Other' }));
        const textarea = screen.getByRole('textbox', { name: 'Reason' });
        expect(textarea).toHaveAttribute(
            'placeholder',
            'Tell us more (optional)',
        );
        await waitFor(() => expect(textarea).toHaveFocus());
    });

    it('prefills a saved note when Other is chosen', async () => {
        const user = userEvent.setup();
        const view = render(RatingButtons, {
            props: { learningPostId: 1, rating: null },
        });
        await user.click(screen.getByRole('button', { name: 'Not useful' }));
        await view.rerender({
            rating: {
                value: 'down',
                reason: 'other',
                note: 'Already knew the basics',
            },
        });
        await user.click(screen.getByRole('button', { name: 'Other' }));
        expect(screen.getByRole('textbox', { name: 'Reason' })).toHaveValue(
            'Already knew the basics',
        );
    });

    it('closes on Escape without removing or resending the vote', async () => {
        const user = userEvent.setup();
        render(RatingButtons, { props: { learningPostId: 1, rating: null } });
        await user.click(screen.getByRole('button', { name: 'Useful' }));
        await waitFor(() => expect(http.submit).toHaveBeenCalledTimes(1));
        await user.keyboard('{Escape}');
        await waitFor(() =>
            expect(
                screen.queryByRole('button', { name: 'Right level' }),
            ).not.toBeInTheDocument(),
        );
        expect(screen.getByRole('button', { name: 'Useful' })).toHaveAttribute(
            'aria-pressed',
            'true',
        );
        expect(http.submit).toHaveBeenCalledTimes(1);
    });

    it('deletes an active vote and switches to the other thumb', async () => {
        const user = userEvent.setup();
        render(RatingButtons, {
            props: {
                learningPostId: 1,
                rating: { value: 'up', reason: 'right_level', note: null },
            },
        });
        await user.click(screen.getByRole('button', { name: 'Useful' }));
        await waitFor(() => expect(http.submit).toHaveBeenCalledTimes(1));
        expect(http.submit.mock.calls[0][0]).toEqual({
            url: '/learning/1/rating',
            method: 'delete',
        });
        expect(
            screen.queryByRole('button', { name: 'Right level' }),
        ).not.toBeInTheDocument();
        await user.click(screen.getByRole('button', { name: 'Not useful' }));
        expect(
            screen.getByRole('button', { name: 'Not useful' }),
        ).toHaveAttribute('aria-pressed', 'true');
        expect(screen.getByRole('button', { name: 'Too basic' })).toBeVisible();
        await user.click(screen.getByRole('button', { name: 'Useful' }));
        expect(
            screen.getByRole('button', { name: 'Not useful' }),
        ).toHaveAttribute('aria-pressed', 'false');
        expect(screen.getByRole('button', { name: 'Useful' })).toHaveAttribute(
            'aria-pressed',
            'true',
        );
        expect(
            screen.getByRole('button', { name: 'Right level' }),
        ).toBeVisible();
    });

    it('reverts a failed save to the confirmed vote and shows a toast', async () => {
        const user = userEvent.setup();
        http.submit.mockRejectedValueOnce(new Error('offline'));
        render(RatingButtons, {
            props: {
                learningPostId: 1,
                rating: { value: 'up', reason: null, note: null },
            },
        });
        await user.click(screen.getByRole('button', { name: 'Not useful' }));
        await waitFor(() =>
            expect(
                screen.getByRole('button', { name: 'Useful' }),
            ).toHaveAttribute('aria-pressed', 'true'),
        );
        expect(
            screen.getByRole('button', { name: 'Not useful' }),
        ).toHaveAttribute('aria-pressed', 'false');
        expect(toast.error).toHaveBeenCalledWith('Could not save your rating');
    });

    it('reverts a failed queued save to the first confirmed vote', async () => {
        const user = userEvent.setup();
        let resolveFirst!: () => void;
        http.submit.mockReturnValueOnce(
            new Promise<void>((resolve) => {
                resolveFirst = resolve;
            }),
        );
        http.submit.mockRejectedValueOnce(new Error('offline'));
        render(RatingButtons, { props: { learningPostId: 1, rating: null } });
        await user.click(screen.getByRole('button', { name: 'Useful' }));
        await waitFor(() => expect(http.submit).toHaveBeenCalledTimes(1));
        await user.click(screen.getByRole('button', { name: 'Not useful' }));
        expect(
            screen.getByRole('button', { name: 'Not useful' }),
        ).toHaveAttribute('aria-pressed', 'true');
        resolveFirst();
        await waitFor(() => expect(http.submit).toHaveBeenCalledTimes(2));
        await waitFor(() =>
            expect(
                screen.getByRole('button', { name: 'Useful' }),
            ).toHaveAttribute('aria-pressed', 'true'),
        );
        expect(
            screen.getByRole('button', { name: 'Not useful' }),
        ).toHaveAttribute('aria-pressed', 'false');
        expect(toast.error).toHaveBeenCalledWith('Could not save your rating');
    });
});

vi.mock('vue-sonner', () => ({ toast: { error: vi.fn() } }));
