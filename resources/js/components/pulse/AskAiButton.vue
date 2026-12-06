<script setup lang="ts">
import { usePage } from '@inertiajs/vue3';
import { Copy, MessagesSquare } from '@lucide/vue';
import { computed } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import { AI_CHAT_LABELS, askAiUrl, renderPrompt } from '@/lib/askAi';
import type { PromptParts } from '@/lib/askAi';

const props = defineProps<{ parts: PromptParts; compact?: boolean }>();
const target = computed(() => usePage().props.aiChat ?? 'chatgpt');

async function ask() {
    const url = askAiUrl(target.value, props.parts);
    if (url) {
        window.open(url, '_blank', 'noopener,noreferrer');
        return;
    }
    try {
        if (!navigator.clipboard?.writeText) throw new Error();
        await navigator.clipboard.writeText(renderPrompt(props.parts));
        toast.success('Prompt copied');
    } catch {
        toast.error('Could not copy the prompt');
    }
}
</script>

<template>
    <Button
        type="button"
        variant="ghost"
        size="sm"
        :class="[
            'hover:bg-foreground/5 hover:text-foreground dark:hover:bg-foreground/10',
            compact
                ? 'h-6 gap-1 px-1.5 text-xs text-muted-foreground has-[>svg]:px-1.5'
                : '-ml-2',
        ]"
        @click="ask"
    >
        <Copy
            v-if="target === 'copy'"
            :class="{ 'size-3.5': compact }"
            aria-hidden="true"
        />
        <MessagesSquare
            v-else
            :class="{ 'size-3.5': compact }"
            aria-hidden="true"
        />
        {{ AI_CHAT_LABELS[target] }}
    </Button>
</template>
