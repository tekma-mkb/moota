<script setup lang="ts">
import InputError from '@/components/InputError.vue';
import { Label } from '@/components/ui/label';
import { ExternalLink } from 'lucide-vue-next';
import { useErpNext, type ErpNextDocumentType } from '@/composables/useErpNext';
import { computed } from 'vue';

interface Props {
  documentType: ErpNextDocumentType;
  value?: string | null;
  error?: string;
  name?: string;
  placeholder?: string;
  disabled?: boolean;
  showLink?: boolean;
}

const props = withDefaults(defineProps<Props>(), {
  name: 'erpnext_docname',
  placeholder: 'Enter ERPNext document name',
  disabled: false,
  showLink: true,
});

const { getErpNextDocumentUrl, hasErpNextDocument } = useErpNext();

const erpNextDocumentUrl = computed(() => {
  if (!props.value || !hasErpNextDocument(props.value)) return null;
  return getErpNextDocumentUrl(props.value, props.documentType);
});

const displayValue = computed(() => props.value || '');
const showDocumentLink = computed(() =>
  props.showLink &&
  hasErpNextDocument(props.value) &&
  !!erpNextDocumentUrl.value
);
</script>

<template>
  <div class="grid gap-2">
    <Label :for="name">ERPNext Document Name</Label>
    <div class="flex gap-2">
      <input
        :id="name"
        :name="name"
        type="text"
        :value="displayValue"
        :placeholder="placeholder"
        :disabled="disabled"
        class="border-input focus-visible:ring-ring/50 dark:bg-input/30 selection:bg-primary selection:text-primary-foreground flex-1 min-w-0 rounded-md border bg-transparent px-3 py-2 text-base font-mono shadow-xs outline-none transition-[color,box-shadow] focus-visible:border-ring focus-visible:ring-[3px] md:text-sm disabled:cursor-not-allowed disabled:opacity-50"
      />
      <a
        v-if="showDocumentLink"
        :href="erpNextDocumentUrl"
        target="_blank"
        rel="noopener noreferrer"
        class="inline-flex items-center justify-center rounded-md border border-input bg-background px-3 py-2 text-sm font-medium ring-offset-background transition-colors hover:bg-accent hover:text-accent-foreground focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-ring focus-visible:ring-offset-2"
        title="Open in ERPNext"
      >
        <ExternalLink class="h-4 w-4" />
      </a>
    </div>
    <p class="text-xs text-muted-foreground">
      Enter the ERPNext document name to link this {{ documentType }}.
    </p>
    <InputError v-if="error" :message="error" />
  </div>
</template>