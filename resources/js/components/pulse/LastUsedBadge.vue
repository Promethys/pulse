<script setup lang="ts">
import { Badge } from '@/components/ui/badge';
</script>

<template>
    <Badge
        variant="outline"
        class="pointer-events-none absolute -top-2 -right-2 rounded-full border border-border bg-background px-1.5 py-0.5 text-[10px] leading-none font-medium text-foreground shadow-sm"
        ><span class="sr-only">, </span>Last used</Badge
    >
</template>
