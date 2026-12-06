import { render, screen } from '@testing-library/vue';
import userEvent from '@testing-library/user-event';
import { describe, expect, it, vi } from 'vite-plus/test';
import { toast } from 'vue-sonner';
import AskAiButton from '@/components/pulse/AskAiButton.vue';
import { renderPrompt } from '@/lib/askAi';
import { page } from '../../support/inertia';

vi.mock('vue-sonner', () => ({ toast: { success: vi.fn(), error: vi.fn() } }));

const parts = { head: 'A prompt', body: 'Excerpt: words', tail: 'Explain' };

describe('AskAiButton', () => {
    it.each([
        ['chatgpt', 'Ask ChatGPT', 'https://chatgpt.com/?q='],
        ['claude', 'Ask Claude', 'https://claude.ai/new?q='],
        [
            'perplexity',
            'Ask Perplexity',
            'https://www.perplexity.ai/search/new?q=',
        ],
    ] as const)('opens %s', async (target, label, base) => {
        page.props.aiChat = target;
        const open = vi.spyOn(window, 'open').mockImplementation(() => null);
        render(AskAiButton, { props: { parts } });
        const button = screen.getByRole('button', { name: label });
        expect(
            button.querySelector('.lucide-messages-square'),
        ).toBeInTheDocument();
        await userEvent.setup().click(button);
        expect(open).toHaveBeenCalledWith(
            base + encodeURIComponent(renderPrompt(parts)),
            '_blank',
            'noopener,noreferrer',
        );
        open.mockRestore();
    });

    it('renders a compact button for news rows', () => {
        page.props.aiChat = 'chatgpt';
        render(AskAiButton, { props: { parts, compact: true } });
        const button = screen.getByRole('button', { name: 'Ask ChatGPT' });
        expect(button).toHaveClass('h-6', 'text-xs', 'text-muted-foreground');
        expect(button).not.toHaveClass('-ml-2');
        expect(button.querySelector('svg')).toHaveClass('size-3.5');
    });

    it('copies the full prompt and reports success or rejection', async () => {
        page.props.aiChat = 'copy';
        const user = userEvent.setup();
        const write = vi
            .spyOn(navigator.clipboard, 'writeText')
            .mockResolvedValueOnce()
            .mockRejectedValueOnce(new Error());
        const longParts = { ...parts, body: 'word '.repeat(2000) };
        render(AskAiButton, { props: { parts: longParts } });
        const button = screen.getByRole('button', { name: 'Copy prompt' });
        expect(button.querySelector('.lucide-copy')).toBeInTheDocument();
        await user.click(button);
        expect(write).toHaveBeenCalledWith(renderPrompt(longParts));
        expect(toast.success).toHaveBeenCalledWith('Prompt copied');
        await user.click(button);
        expect(toast.error).toHaveBeenCalledWith('Could not copy the prompt');
        write.mockRestore();
    });

    it('reports an error when the clipboard is unavailable', async () => {
        page.props.aiChat = 'copy';
        const user = userEvent.setup();
        const clipboard = Object.getOwnPropertyDescriptor(
            navigator,
            'clipboard',
        );
        Object.defineProperty(navigator, 'clipboard', {
            configurable: true,
            value: undefined,
        });
        render(AskAiButton, { props: { parts } });
        await user.click(screen.getByRole('button', { name: 'Copy prompt' }));
        expect(toast.error).toHaveBeenCalledWith('Could not copy the prompt');
        if (clipboard) Object.defineProperty(navigator, 'clipboard', clipboard);
        else Reflect.deleteProperty(navigator, 'clipboard');
    });
});
