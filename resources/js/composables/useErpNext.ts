import { computed } from 'vue'
import { usePage } from '@inertiajs/vue3'
import {
  constructErpNextDocumentUrl,
  formatErpNextDocumentDisplayName,
  isValidErpNextDocumentName,
} from '@/lib/erpnext'

export type ErpNextDocumentType = 'customer' | 'address' | 'item'

export interface ErpNextSettings {
  base_url?: string
  api_key?: string
  api_secret?: string
  is_active?: boolean
  available_customer?: boolean
  available_customer_field_name?: string
  background_update_interval?: number
  allowed_item_group?: string[]
}

export function useErpNext() {
  const page = usePage()

  const erpNextSettings = computed<ErpNextSettings>(() => {
    const props = page.props as any
    return props.settings?.erpnext || {}
  })

  const erpNextBaseUrl = computed(() => erpNextSettings.value.base_url)

  const isErpNextConfigured = computed(() => {
    return !!(erpNextBaseUrl.value && erpNextSettings.value.api_key && erpNextSettings.value.api_secret)
  })

  const isErpNextActive = computed(() => erpNextSettings.value.is_active === true)

  const getErpNextDocumentUrl = (docname: string, documentType: ErpNextDocumentType): string | null => {
    if (!docname || !erpNextBaseUrl.value) {
      return null
    }

    try {
      return constructErpNextDocumentUrl(erpNextBaseUrl.value, docname, documentType)
    } catch (error) {
      console.error('Error constructing ERPNext document URL:', error)
      return null
    }
  }

  const formatErpNextDocumentName = (docname: string | null | undefined): string => {
    return formatErpNextDocumentDisplayName(docname)
  }

  const hasErpNextDocument = (docname: string | null | undefined): boolean => {
    return isValidErpNextDocumentName(docname || '')
  }

  const validateDocumentName = (docname: string): { isValid: boolean; message?: string } => {
    if (!isValidErpNextDocumentName(docname)) {
      return {
        isValid: false,
        message: 'Invalid ERPNext document name. Please use only letters, numbers, dots, hyphens, and underscores.'
      }
    }

    return { isValid: true }
  }

  return {
    erpNextSettings,
    erpNextBaseUrl,
    isErpNextConfigured,
    isErpNextActive,
    getErpNextDocumentUrl,
    formatErpNextDocumentName,
    hasErpNextDocument,
    validateDocumentName,
  }
}