<script setup lang="ts">
import { Check, ChevronDown, CircleHelp, X } from '@lucide/vue';
import { nextTick, ref } from 'vue';
import { Button } from '@/components/ui/button';
import {
    Collapsible,
    CollapsibleContent,
    CollapsibleTrigger,
} from '@/components/ui/collapsible';
import type { QuizQuestion } from '@/types';

defineProps<{ quiz: QuizQuestion[] }>();

const open = ref(false);
const answers = ref<Record<number, number>>({});

function letter(index: number) {
    return String.fromCharCode(65 + index);
}

function choose(index: number, option: number, event: Event) {
    answers.value[index] = option;
    const fieldset = (event.currentTarget as HTMLElement).closest('fieldset');
    void nextTick(() =>
        fieldset?.querySelector<HTMLElement>('[data-try-again]')?.focus(),
    );
}
function reset(index: number, event: Event) {
    const fieldset = (event.currentTarget as HTMLElement).closest('fieldset');
    delete answers.value[index];
    void nextTick(() => fieldset?.querySelector('button')?.focus());
}
</script>

<template>
    <Collapsible v-model:open="open">
        <CollapsibleTrigger as-child>
            <Button
                type="button"
                variant="ghost"
                size="sm"
                class="-ml-2 hover:bg-foreground/5 hover:text-foreground dark:hover:bg-foreground/10"
            >
                <CircleHelp aria-hidden="true" />
                Quiz yourself ({{ quiz.length }})
                <ChevronDown
                    :class="{ 'rotate-180': open }"
                    class="transition-transform motion-reduce:transition-none"
                    aria-hidden="true"
                />
            </Button>
        </CollapsibleTrigger>
        <CollapsibleContent class="space-y-4 pt-2">
            <fieldset
                v-for="(question, index) in quiz"
                :key="index"
                class="space-y-2"
            >
                <legend class="font-medium">{{ question.question }}</legend>
                <div class="grid gap-1">
                    <button
                        v-for="(option, optionIndex) in question.options"
                        :key="optionIndex"
                        type="button"
                        class="flex w-full items-center gap-2 rounded-md border px-2 py-1.5 text-left text-foreground outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50 disabled:opacity-100"
                        :class="
                            answers[index] === undefined
                                ? 'border-border bg-background/60 hover:bg-foreground/5 dark:hover:bg-foreground/10'
                                : optionIndex === question.answer
                                  ? 'border-success/50 bg-success/15'
                                  : answers[index] === optionIndex
                                    ? 'border-destructive/50 bg-destructive/10'
                                    : 'border-border bg-background/60'
                        "
                        :data-state="
                            answers[index] === undefined
                                ? undefined
                                : optionIndex === question.answer
                                  ? 'correct'
                                  : answers[index] === optionIndex
                                    ? 'wrong'
                                    : undefined
                        "
                        :disabled="answers[index] !== undefined"
                        :aria-pressed="answers[index] === optionIndex"
                        @click="choose(index, optionIndex, $event)"
                    >
                        <span class="flex-1"
                            >{{ letter(optionIndex) }}. {{ option }}</span
                        >
                        <Check
                            v-if="
                                answers[index] !== undefined &&
                                optionIndex === question.answer
                            "
                            class="size-4 text-success"
                            aria-hidden="true"
                        />
                        <X
                            v-else-if="answers[index] === optionIndex"
                            class="size-4 text-destructive"
                            aria-hidden="true"
                        />
                    </button>
                </div>
                <div
                    v-if="answers[index] !== undefined"
                    class="flex flex-wrap items-center gap-2 text-sm text-foreground"
                >
                    <p role="status">
                        {{
                            answers[index] === question.answer
                                ? 'Correct.'
                                : `Not quite. The answer is ${letter(question.answer)}.`
                        }}
                    </p>
                    <button
                        type="button"
                        data-try-again
                        class="rounded-md underline underline-offset-4 outline-none focus-visible:ring-[3px] focus-visible:ring-ring/50"
                        @click="reset(index, $event)"
                    >
                        Try again
                    </button>
                </div>
            </fieldset>
        </CollapsibleContent>
    </Collapsible>
</template>
