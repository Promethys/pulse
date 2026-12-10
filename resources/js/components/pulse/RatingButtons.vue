<script setup lang="ts">
import { useHttp } from '@inertiajs/vue3';
import { ThumbsDown, ThumbsUp } from '@lucide/vue';
import { nextTick, ref, useId, useTemplateRef, watch } from 'vue';
import type { ComponentPublicInstance } from 'vue';
import { toast } from 'vue-sonner';
import { Button } from '@/components/ui/button';
import {
    Popover,
    PopoverContent,
    PopoverTrigger,
} from '@/components/ui/popover';
import { Textarea } from '@/components/ui/textarea';
import { update, destroy } from '@/routes/learning/rating';

type Value = 'up' | 'down';
type Rating = { value: Value; reason: string | null; note: string | null };
const props = defineProps<{ learningPostId: number; rating: Rating | null }>();
const rating = ref<Rating | null>(props.rating);
const open = ref<Value | null>(null);
const other = ref(false);
const note = ref('');
const id = useId();
const textareaRef = useTemplateRef('textareaRef');
const http = useHttp<
    { value: Value; reason: string | null; note: string | null },
    Rating
>({ value: 'up', reason: null, note: null });
const reasons = {
    up: [
        ['learned_something', 'Learned something'],
        ['right_level', 'Right level'],
        ['useful_at_work', 'Useful at work'],
        ['well_explained', 'Well explained'],
        ['other', 'Other'],
    ],
    down: [
        ['too_basic', 'Too basic'],
        ['too_advanced', 'Too advanced'],
        ['not_relevant', 'Not relevant to me'],
        ['inaccurate', 'Inaccurate'],
        ['too_long', 'Too long'],
        ['other', 'Other'],
    ],
};
watch(
    () => props.rating,
    (value) => {
        rating.value = value;
        confirmed = value;
    },
);

let pending = Promise.resolve();
let revision = 0;
let confirmed = props.rating;
function save(next: Rating | null) {
    const current = ++revision;
    rating.value = next;
    pending = pending.then(async () => {
        try {
            if (next) Object.assign(http, next);
            let failed = false;
            await http.submit(
                next
                    ? update(props.learningPostId)
                    : destroy(props.learningPostId),
                {
                    onError: () => {
                        failed = true;
                    },
                },
            );
            if (failed) throw new Error();
            confirmed = next;
            if (revision === current) rating.value = next;
        } catch {
            if (revision === current) {
                rating.value = confirmed;
                open.value = null;
            }
            toast.error('Could not save your rating');
        }
    });
}
function vote(value: Value) {
    other.value = false;
    note.value = '';
    if (rating.value?.value === value) {
        open.value = null;
        void save(null);
    } else {
        open.value = value;
        void save({ value, reason: null, note: null });
    }
}
function choose(value: Value, reason: string) {
    if (reason === 'other') {
        if (!other.value && rating.value?.value === value) {
            note.value = rating.value?.note ?? '';
        }
        other.value = true;
        void nextTick(() => {
            const textarea = [textareaRef.value].flat()[0];
            (textarea?.$el as HTMLElement | undefined)?.focus();
        });
        return;
    }
    open.value = null;
    void save({ value, reason, note: null });
}
function send(value: Value) {
    open.value = null;
    void save({ value, reason: 'other', note: note.value || null });
}
// reka pins the content's aria-labelledby to the trigger, so repoint it at the heading
function labelDialog(el: Element | ComponentPublicInstance | null) {
    if (el instanceof HTMLElement) {
        el.parentElement?.setAttribute('aria-labelledby', el.id);
    }
}
</script>

<template>
    <div class="flex items-center gap-1">
        <Popover
            v-for="value in ['up', 'down'] as const"
            :key="value"
            :open="open === value"
            @update:open="
                (state) => {
                    if (!state && open === value) open = null;
                }
            "
        >
            <PopoverTrigger as-child>
                <Button
                    type="button"
                    variant="ghost"
                    size="icon"
                    :aria-label="value === 'up' ? 'Useful' : 'Not useful'"
                    :aria-pressed="rating?.value === value"
                    :class="[
                        'hover:bg-foreground/5 data-[state=open]:bg-foreground/5 dark:hover:bg-foreground/10 dark:data-[state=open]:bg-foreground/10',
                        rating?.value === value
                            ? 'text-primary-strong hover:text-primary-strong'
                            : 'hover:text-foreground data-[state=open]:text-foreground',
                    ]"
                    @click.prevent="vote(value)"
                >
                    <ThumbsUp
                        v-if="value === 'up'"
                        class="size-4"
                        :fill="
                            rating?.value === value ? 'currentColor' : 'none'
                        "
                        aria-hidden="true"
                    />
                    <ThumbsDown
                        v-else
                        class="size-4"
                        :fill="
                            rating?.value === value ? 'currentColor' : 'none'
                        "
                        aria-hidden="true"
                    />
                </Button>
            </PopoverTrigger>
            <PopoverContent
                align="end"
                class="space-y-3 border-border bg-card shadow-lg dark:border-foreground/20"
            >
                <h2
                    :id="`${id}-${value}`"
                    :ref="labelDialog"
                    class="text-sm font-medium"
                >
                    {{
                        value === 'up'
                            ? 'What made it useful?'
                            : 'What was wrong?'
                    }}
                </h2>
                <div class="flex flex-wrap gap-1.5">
                    <Button
                        v-for="[key, label] in reasons[value]"
                        :key="key"
                        type="button"
                        variant="outline"
                        size="sm"
                        :aria-pressed="
                            rating?.value === value && rating?.reason === key
                        "
                        :class="[
                            'hover:bg-foreground/5 hover:text-foreground dark:hover:bg-foreground/10',
                            rating?.value === value && rating?.reason === key
                                ? 'border-primary-strong/60 bg-primary/40 text-foreground dark:border-primary-strong/60 dark:bg-primary/40'
                                : '',
                        ]"
                        @click="choose(value, key)"
                        >{{ label }}</Button
                    >
                </div>
                <div v-if="other" class="space-y-2">
                    <Textarea
                        ref="textareaRef"
                        v-model="note"
                        aria-label="Reason"
                        maxlength="500"
                        placeholder="Tell us more (optional)"
                    />
                    <div
                        class="flex items-center justify-between text-xs text-muted-foreground"
                    >
                        <span>{{ note.length }} / 500</span>
                        <Button type="button" size="sm" @click="send(value)"
                            >Send</Button
                        >
                    </div>
                </div>
            </PopoverContent>
        </Popover>
    </div>
</template>
