<script setup lang="ts">
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';
import { ExternalLink } from 'lucide-vue-next';
import { useErpNextUrl } from '@/utils/erpnext';

interface Props {
    docname: string;
    doctype: string;
}

const props = defineProps<Props>();

const { getErpNextDocumentUrl } = useErpNextUrl();

const erpNextUrl = computed(() => getErpNextDocumentUrl(props.docname, props.doctype));
const hasDocname = computed(() => Boolean(props.docname));
</script>

<template>
    <div v-if="hasDocname" class="flex items-center gap-2">
        <span class="font-mono text-xs bg-blue-100 text-blue-800 dark:bg-blue-900/30 dark:text-blue-200 px-2 py-1 rounded">
            {{ docname }}
        </span>
        <Link
            v-if="erpNextUrl"
            :href="erpNextUrl"
            target="_blank"
            rel="noopener noreferrer"
            class="inline-flex items-center justify-center rounded-md border border-input bg-background p-1 text-xs font-medium ring-offset-background transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
            title="Open in ERPNext"
        >
            <ExternalLink class="h-3 w-3" />
        </Link>
    </div>
    <span v-else class="italic text-muted-foreground/70">Not synced</span>
</template>