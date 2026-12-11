export type AiChatTarget = 'chatgpt' | 'claude' | 'perplexity' | 'copy';

export type PromptParts = { head: string; body: string; tail: string };

export const MAX_AI_CHAT_URL_LENGTH = 2000;

export const AI_CHAT_LABELS: Record<AiChatTarget, string> = {
    chatgpt: 'Ask ChatGPT',
    claude: 'Ask Claude',
    perplexity: 'Ask Perplexity',
    copy: 'Copy prompt',
};

const urls = {
    chatgpt: 'https://chatgpt.com/?q=',
    claude: 'https://claude.ai/new?q=',
    perplexity: 'https://www.perplexity.ai/search/new?q=',
};

export function newsPrompt(item: {
    title: string;
    url: string;
    summary: string | null;
    source: string | null;
}): PromptParts {
    return {
        head: [
            'I want to discuss this news item from my daily tech digest.',
            `Title: ${item.title}`,
            ...(item.source ? [`Source: ${item.source}`] : []),
            `Link: ${item.url}`,
        ].join('\n'),
        body: item.summary ? `Summary: ${item.summary}` : '',
        tail: 'Explain what it is about, why it matters for a developer, and what I should look at next.',
    };
}

export function learningPrompt(post: {
    kind: 'tip' | 'topic';
    title: string;
    body: string;
    links: { title: string; url: string }[];
}): PromptParts {
    const excerpt = post.body
        .replace(/```[^\n]*\n?/g, '')
        .replace(/!?\[([^\]]*)\]\([^)]*\)/g, '$1')
        .replace(/^\s{0,3}#{1,6}\s+/gm, '')
        .replace(/[*_~`]/g, '')
        .replace(/\s+/g, ' ')
        .trim();
    const sources = post.links.slice(0, 3).map((link) => link.url);

    return {
        head: `I want to go deeper on this developer ${post.kind} from my daily digest.\nTitle: ${post.title}`,
        body: excerpt ? `Excerpt: ${excerpt}` : '',
        tail: [
            ...(sources.length ? ['Sources:', ...sources] : []),
            'Explain it in more depth with a practical example, then ask me what I want to explore next.',
        ].join('\n'),
    };
}

export function renderPrompt(parts: PromptParts, body = parts.body): string {
    return [parts.head, body, parts.tail].filter(Boolean).join('\n');
}

export function askAiUrl(
    target: AiChatTarget,
    parts: PromptParts,
): string | null {
    if (target === 'copy') return null;

    const base = urls[target];
    const makeUrl = (value: string) => base + encodeURIComponent(value);
    const fits = (value: string) =>
        makeUrl(value).length < MAX_AI_CHAT_URL_LENGTH;
    const full = renderPrompt(parts);
    if (fits(full)) return makeUrl(full);

    const words = parts.body.trim().split(/\s+/);
    let low = 0;
    let high = words.length - 1;
    let best = '';
    while (low <= high && parts.body) {
        const middle = Math.floor((low + high) / 2);
        const body = `${words.slice(0, middle).join(' ')}...`;
        if (fits(renderPrompt(parts, body))) {
            best = body;
            low = middle + 1;
        } else {
            high = middle - 1;
        }
    }
    if (best) return makeUrl(renderPrompt(parts, best));

    const tailLines = parts.tail.split('\n');
    let tail = parts.tail;
    let prompt = renderPrompt(parts, '');
    if (fits(prompt)) return makeUrl(prompt);
    if (tailLines[0] === 'Sources:') {
        while (tailLines.length > 2) {
            tailLines.splice(tailLines.length - 2, 1);
            tail = tailLines.length === 2 ? tailLines[1] : tailLines.join('\n');
            prompt = renderPrompt({ ...parts, tail }, '');
            if (fits(prompt)) return makeUrl(prompt);
        }
    }

    const head = Array.from(parts.head);
    const withHead = (length: number) =>
        renderPrompt({ head: head.slice(0, length).join(''), body: '', tail });
    low = 0;
    high = head.length;
    while (low < high) {
        const middle = Math.ceil((low + high) / 2);
        if (fits(withHead(middle))) low = middle;
        else high = middle - 1;
    }
    return makeUrl(withHead(low));
}
