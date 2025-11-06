<script setup lang="ts">
import { Link } from '@inertiajs/vue3';

interface PaginationLink {
    url: string | null;
    label: string;
    active: boolean;
}

defineProps<{
    links: PaginationLink[];
}>();
</script>

<template>
    <nav
        v-if="links.length > 1"
        class="flex flex-wrap items-center justify-end gap-2 text-sm"
        aria-label="Pagination"
    >
        <template v-for="(link, key) in links" :key="`${key}-${link.url ?? link.label}`">
            <span
                v-if="!link.url"
                class="rounded-sm border border-border/60 bg-muted/30 px-3 py-1 text-xs font-medium uppercase tracking-wide text-muted-foreground/70"
                v-html="link.label"
            />
            <Link
                v-else
                :href="link.url"
                class="rounded-sm border px-3 py-1 text-xs font-medium uppercase tracking-wide transition-colors"
                :class="link.active
                    ? 'border-transparent bg-foreground text-background shadow-sm'
                    : 'border-border/60 text-muted-foreground hover:border-foreground/60 hover:text-foreground'
                "
                preserve-state
                preserve-scroll
                v-html="link.label"
            />
        </template>
    </nav>
</template>
