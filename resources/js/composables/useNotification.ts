import { useAppStore } from '@/stores/app'

export interface NotificationOptions {
  title: string
  message?: string
  duration?: number
  actions?: Array<{
    label: string
    action: () => void
    variant?: 'default' | 'destructive' | 'outline' | 'secondary'
  }>
}

/**
 * Composable for showing notifications
 */
export function useNotification() {
  const appStore = useAppStore()

  const success = (title: string, message?: string) => {
    return appStore.showSuccess(title, message)
  }

  const error = (title: string, message?: string) => {
    return appStore.showError(title, message)
  }

  const warning = (title: string, message?: string) => {
    return appStore.showWarning(title, message)
  }

  const info = (title: string, message?: string) => {
    return appStore.showInfo(title, message)
  }

  const custom = (options: NotificationOptions & { type: 'success' | 'error' | 'warning' | 'info' }) => {
    return appStore.addNotification(options)
  }

  const dismiss = (id: string) => {
    appStore.removeNotification(id)
  }

  const dismissAll = () => {
    appStore.clearNotifications()
  }

  return {
    success,
    error,
    warning,
    info,
    custom,
    dismiss,
    dismissAll,
  }
}

/**
 * Composable for handling API errors with notifications
 */
export function useApiError() {
  const { error } = useNotification()

  const handleError = (err: any, defaultMessage = 'An error occurred') => {
    const message = err?.response?.data?.message || err?.message || defaultMessage
    error('Error', message)
    console.error('API Error:', err)
  }

  const handleValidationError = (errors: Record<string, string[]>) => {
    const firstError = Object.values(errors)[0]?.[0]
    if (firstError) {
      error('Validation Error', firstError)
    }
  }

  return {
    handleError,
    handleValidationError,
  }
}