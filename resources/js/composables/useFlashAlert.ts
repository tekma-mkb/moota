import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

export function useFlashAlert() {
    const page = usePage()
    const flash = computed(() => page.props.flash)

    const resolveFlashClasses = (type: string | null | undefined): string => {
        switch (type) {
            case 'success':
                return 'border-emerald-200 bg-emerald-50 text-emerald-700 dark:border-emerald-900/60 dark:bg-emerald-900/20 dark:text-emerald-200'
            case 'warning':
                return 'border-amber-200 bg-amber-50 text-amber-800 dark:border-amber-900/60 dark:bg-amber-900/20 dark:text-amber-200'
            case 'error':
                return 'border-red-200 bg-red-50 text-red-700 dark:border-red-900/60 dark:bg-red-950/40 dark:text-red-200'
            default:
                return 'border-primary/30 bg-primary/10 text-primary-700 dark:border-primary/40 dark:bg-primary/10 dark:text-primary-200'
        }
    }

    const flashAlert = computed(() => {
        const message = flash.value?.message

        if (!message) {
            return null
        }

        return {
            message,
            classes: resolveFlashClasses(flash.value?.type),
        }
    })

    return {
        flashAlert,
        flash,
    }
}