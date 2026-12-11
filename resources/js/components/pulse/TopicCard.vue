<script setup lang="ts">
import { Link } from '@inertiajs/vue3';
import { BookOpen } from '@lucide/vue';
import { ref } from 'vue';
import AskAiButton from '@/components/pulse/AskAiButton.vue';
import QuizSection from '@/components/pulse/QuizSection.vue';
import RatingButtons from '@/components/pulse/RatingButtons.vue';
import ClampedProse from '@/components/pulse/ClampedProse.vue';
import TagChip from '@/components/pulse/TagChip.vue';
import { Card, CardContent, CardHeader } from '@/components/ui/card';
import { learningPrompt } from '@/lib/askAi';
import { index, show } from '@/routes/learning';
import { categoryLabel } from '@/lib/categories';
import type { LearningPost } from '@/types';

defineProps<{ topic: LearningPost }>();

const expanded = ref(false);
</script>

<template>
    <Card class="h-full gap-3 shadow-none">
        <CardHeader class="gap-1">
            <div
                class="flex items-center gap-1.5 text-xs font-semibold tracking-wider text-accent-foreground uppercase"
            >
                <BookOpen class="size-3.5" aria-hidden="true" />
                Topic<template v-if="topic.category">
                    · {{ categoryLabel(topic.category) }}</template
                >
            </div>
            <h3
                :title="topic.title"
                :class="[
                    'text-lg leading-snug font-semibold',
                    { 'line-clamp-2': !expanded },
                ]"
            >
                <Link
                    :href="show.url(topic.id)"
                    class="focus-ring hover:underline active:underline"
                    >{{ topic.title }}</Link
                >
            </h3>
        </CardHeader>
        <CardContent class="flex flex-1 flex-col gap-3 text-sm leading-relaxed">
            <ClampedProse v-model:expanded="expanded" :html="topic.body_html" />
            <div
                v-if="topic.tags.length"
                class="flex flex-wrap items-center gap-1"
            >
                <TagChip
                    v-for="tag in topic.tags"
                    :key="tag.id"
                    :slug="tag.slug"
                    :name="tag.name"
                    :href="index.url({ query: { tag: tag.slug } })"
                />
            </div>
            <QuizSection v-if="topic.quiz?.length" :quiz="topic.quiz" />
            <div class="mt-auto flex items-center justify-between gap-2">
                <AskAiButton :parts="learningPrompt(topic)" />
                <RatingButtons
                    :learning-post-id="topic.id"
                    :rating="topic.rating ?? null"
                />
            </div>
        </CardContent>
    </Card>
</template>
