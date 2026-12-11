import { describe, expect, it } from 'vite-plus/test';
import {
    askAiUrl,
    learningPrompt,
    MAX_AI_CHAT_URL_LENGTH,
    newsPrompt,
    renderPrompt,
} from '@/lib/askAi';

function decoded(url: string | null): string {
    expect(url).not.toBeNull();
    expect(url!.length).toBeLessThan(MAX_AI_CHAT_URL_LENGTH);
    return decodeURIComponent(url!.split('?q=')[1]);
}

describe('Ask AI prompts', () => {
    it('includes news details and builds URLs for every target', () => {
        const parts = newsPrompt({
            title: 'Release',
            source: 'News',
            url: 'https://example.test',
            summary: 'A new release',
        });
        const prompt = renderPrompt(parts);
        expect(prompt).toContain(
            'Title: Release\nSource: News\nLink: https://example.test\nSummary: A new release',
        );
        for (const [target, base] of [
            ['chatgpt', 'https://chatgpt.com/?q='],
            ['claude', 'https://claude.ai/new?q='],
            ['perplexity', 'https://www.perplexity.ai/search/new?q='],
        ] as const) {
            expect(askAiUrl(target, parts)).toBe(
                base + encodeURIComponent(prompt),
            );
        }
        expect(askAiUrl('copy', parts)).toBeNull();
    });

    it.each([null, ''])(
        'omits empty news summary and missing source: %s',
        (summary) => {
            const prompt = renderPrompt(
                newsPrompt({
                    title: 'Release',
                    source: null,
                    url: 'https://example.test',
                    summary,
                }),
            );
            expect(prompt).not.toContain('Source:');
            expect(prompt).not.toContain('Summary:');
            expect(prompt).toContain('Link: https://example.test');
        },
    );

    it('strips Markdown and retains up to three sources', () => {
        const prompt = renderPrompt(
            learningPrompt({
                kind: 'tip',
                title: 'A tip',
                body: '# Heading\n**bold** and [link](https://example.test)\n```js\nconst x = 1;\n```',
                links: [1, 2, 3, 4].map((n) => ({
                    title: String(n),
                    url: `https://example.test/${n}`,
                })),
            }),
        );
        expect(prompt).toContain('Excerpt: Heading bold and link const x = 1;');
        expect(prompt).toContain('https://example.test/3');
        expect(prompt).not.toContain('https://example.test/4');
    });

    it('trims a long excerpt while keeping title and links', () => {
        const parts = learningPrompt({
            kind: 'topic',
            title: 'Important title',
            body: 'long words '.repeat(1000),
            links: [{ title: 'Source', url: 'https://example.test/source' }],
        });
        const prompt = decoded(askAiUrl('perplexity', parts));
        expect(prompt).toContain('Important title');
        expect(prompt).toContain('https://example.test/source');
        expect(prompt).toContain('...');
    });

    it('drops the body when the title leaves no room for an ellipsis', () => {
        const parts = {
            head: 'x'.repeat(1970),
            body: 'Excerpt: words',
            tail: 'end',
        };
        const prompt = decoded(askAiUrl('chatgpt', parts));
        expect(prompt).toBe(`${parts.head}\nend`);
    });

    it('drops sources from the end until the prompt fits', () => {
        const parts = {
            head: 'x'.repeat(1880),
            body: 'Excerpt: words',
            tail: `Sources:\nfirst\n${'y'.repeat(150)}\nend`,
        };
        const prompt = decoded(askAiUrl('chatgpt', parts));
        expect(prompt).toContain('Sources:\nfirst\nend');
        expect(prompt).not.toContain('Excerpt:');
        expect(prompt).not.toContain('y');
    });

    it('cuts prompt characters as a last resort without breaking encoding', () => {
        const parts = {
            head: '😀%'.repeat(2000),
            body: 'Excerpt: words',
            tail: 'end',
        };
        const prompt = decoded(askAiUrl('chatgpt', parts));
        const [cutHead, tail] = prompt.split('\n');
        expect(parts.head.startsWith(cutHead)).toBe(true);
        expect(cutHead.length).toBeLessThan(parts.head.length);
        expect(tail).toBe('end');
    });

    it('keeps the instruction when a news link alone exceeds the limit', () => {
        const parts = newsPrompt({
            title: 'Huge link',
            url: `https://example.com/${'a'.repeat(3000)}`,
            summary: 'Short summary',
            source: null,
        });
        const prompt = decoded(askAiUrl('claude', parts));
        expect(prompt).toContain('Title: Huge link');
        expect(prompt.endsWith(parts.tail)).toBe(true);
    });
});
