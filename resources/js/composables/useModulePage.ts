import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import { useFlashAlert } from './useFlashAlert'
import type { DataTableResponse } from '@/types/datatable'

export function useModulePage<T extends DataTableResponse = DataTableResponse>() {
    const page = usePage()
    const { flashAlert } = useFlashAlert()

    const datatable = computed(() => (page.props as any).datatable as T)

    return {
        datatable,
        flashAlert,
    }
}