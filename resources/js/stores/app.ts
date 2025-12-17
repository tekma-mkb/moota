import { defineStore } from 'pinia'
import { ref, computed } from 'vue'

export const useAppStore = defineStore('app', () => {
  // State
  const isLoading = ref(false)
  const notifications = ref<Array<{
    id: string
    type: 'success' | 'error' | 'warning' | 'info'
    title: string
    message?: string
    duration?: number
    actions?: Array<{
      label: string
      action: () => void
      variant?: 'default' | 'destructive' | 'outline' | 'secondary'
    }>
  }>>([])

  // Loading state management
  const setLoading = (loading: boolean) => {
    isLoading.value = loading
  }

  const withLoading = async <T>(fn: () => Promise<T>): Promise<T> => {
    setLoading(true)
    try {
      return await fn()
    } finally {
      setLoading(false)
    }
  }

  // Notification management
  const addNotification = (notification: Omit<typeof notifications.value[0], 'id'>) => {
    const id = `notification-${Date.now()}-${Math.random().toString(36).slice(2, 9)}`
    notifications.value.push({
      id,
      duration: 5000,
      ...notification,
    })

    // Auto-remove notification after duration
    if (notification.duration !== 0) {
      setTimeout(() => {
        removeNotification(id)
      }, notification.duration || 5000)
    }

    return id
  }

  const removeNotification = (id: string) => {
    const index = notifications.value.findIndex(n => n.id === id)
    if (index > -1) {
      notifications.value.splice(index, 1)
    }
  }

  const clearNotifications = () => {
    notifications.value = []
  }

  // Notification helpers
  const showSuccess = (title: string, message?: string) => {
    return addNotification({ type: 'success', title, message })
  }

  const showError = (title: string, message?: string) => {
    return addNotification({ type: 'error', title, message, duration: 0 })
  }

  const showWarning = (title: string, message?: string) => {
    return addNotification({ type: 'warning', title, message })
  }

  const showInfo = (title: string, message?: string) => {
    return addNotification({ type: 'info', title, message })
  }

  // Computed properties
  const hasNotifications = computed(() => notifications.value.length > 0)
  const errorNotifications = computed(() =>
    notifications.value.filter(n => n.type === 'error')
  )

  return {
    // State
    isLoading,
    notifications,

    // Computed
    hasNotifications,
    errorNotifications,

    // Loading methods
    setLoading,
    withLoading,

    // Notification methods
    addNotification,
    removeNotification,
    clearNotifications,
    showSuccess,
    showError,
    showWarning,
    showInfo,
  }
})