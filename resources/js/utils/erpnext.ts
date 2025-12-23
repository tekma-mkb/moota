import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'

export function useErpNextUrl() {
    const page = usePage()
    const erpNextBaseUrl = computed(() => page.props.settings.erpnext.base_url)

    const getErpNextDocumentUrl = (docname: string, doctype: string): string | undefined => {
        if (!erpNextBaseUrl.value || !docname) {
            return undefined
        }
        return `${erpNextBaseUrl.value}/app/${doctype}/${docname}`
    }

    return {
        erpNextBaseUrl,
        getErpNextDocumentUrl,
    }
}