<script setup lang="ts">
import { computed } from 'vue';
import { useFlashAlert } from '@/composables/useFlashAlert';

const { flashAlert } = useFlashAlert();

const show = computed(() => flashAlert.value !== null);
</script>

<template>
    <Transition
        enter-active-class="transition ease-in-out"
        enter-from-class="opacity-0 -translate-y-1"
        leave-active-class="transition ease-in-out"
        leave-to-class="opacity-0 -translate-y-1"
    >
        <div
            v-if="flashAlert"
            class="rounded-md border px-4 py-3 text-sm shadow-sm"
            :class="flashAlert.classes"
        >
            {{ flashAlert.message }}
        </div>
    </Transition>
</template>