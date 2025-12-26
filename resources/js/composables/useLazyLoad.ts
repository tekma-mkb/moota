import { ref, onMounted } from 'vue';
import { router } from '@inertiajs/vue3';

export function useLazyLoad(propsKey: string) {
  const isLoading = ref(false);
  const isLoaded = ref(false);

  const load = () => {
    if (!isLoaded.value) {
      isLoading.value = true;
      router.reload({
        only: [propsKey],
        onFinish: () => {
          isLoading.value = false;
          isLoaded.value = true;
        }
      });
    }
  };

  // Auto-load on mount
  onMounted(() => {
    load();
  });

  return {
    isLoading,
    isLoaded,
    load
  };
}