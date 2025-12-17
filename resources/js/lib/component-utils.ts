import type { VNode } from 'vue'
import { warn } from 'vue'

/**
 * Validate component props and emit warnings for invalid values
 */
export function validateProps<Props extends Record<string, any>>(
  props: Props,
  validations: {
    [K in keyof Props]?: {
      type?: 'string' | 'number' | 'boolean' | 'array' | 'object' | 'function'
      required?: boolean
      validator?: (value: Props[K]) => boolean
      message?: string
    }
  },
  componentName: string
) {
  for (const [key, validation] of Object.entries(validations)) {
    const value = props[key as keyof Props]

    // Check required
    if (validation?.required && (value === undefined || value === null)) {
      warn(`[Component: ${componentName}] Required prop "${String(key)} is missing.`)
      continue
    }

    // Skip validation if value is undefined and not required
    if (value === undefined && !validation?.required) {
      continue
    }

    // Type validation
    if (validation?.type) {
      const actualType = Array.isArray(value) ? 'array' : typeof value
      if (actualType !== validation.type) {
        warn(
          `[Component: ${componentName}] Prop "${String(key)} expected ${validation.type}, got ${actualType}.`
        )
      }
    }

    // Custom validator
    if (validation?.validator && !validation.validator(value)) {
      warn(
        `[Component: ${componentName}] ${validation?.message || `Invalid value for prop "${String(key)}".`}`
      )
    }
  }
}

/**
 * Create a composable for common component patterns
 */
export function createComponentPattern<T extends Record<string, any>>(
  config: {
    defaultProps?: Partial<T>
    validations?: {
      [K in keyof T]?: {
        type?: 'string' | 'number' | 'boolean' | 'array' | 'object' | 'function'
        required?: boolean
        validator?: (value: T[K]) => boolean
        message?: string
      }
    }
    componentName: string
  }
) {
  return {
    validateProps: (props: T) => {
      if (config.validations) {
        validateProps(props, config.validations, config.componentName)
      }
    },
    getDefaults: (): Partial<T> => config.defaultProps || {},
  }
}

/**
 * Utility for handling slot content with fallbacks
 */
export function renderSlotContent(
  slots: Record<string, (() => VNode[]) | undefined>,
  slotName: string,
  fallback?: () => VNode[]
) {
  const slot = slots[slotName]
  return slot ? slot() : fallback ? fallback() : null
}

/**
 * Generate unique IDs for component instances
 */
export function useComponentId(prefix = 'comp') {
  const id = `${prefix}-${Math.random().toString(36).slice(2, 9)}`
  return {
    id,
    generateId: (suffix = '') => suffix ? `${id}-${suffix}` : id,
  }
}

/**
 * Debounce utility for component events
 */
export function debounce<T extends (...args: any[]) => any>(
  fn: T,
  delay: number
): (...args: Parameters<T>) => void {
  let timeoutId: NodeJS.Timeout | null = null

  return (...args: Parameters<T>) => {
    if (timeoutId) {
      clearTimeout(timeoutId)
    }

    timeoutId = setTimeout(() => {
      fn(...args)
    }, delay)
  }
}

/**
 * Throttle utility for component events
 */
export function throttle<T extends (...args: any[]) => any>(
  fn: T,
  delay: number
): (...args: Parameters<T>) => void {
  let lastCall = 0

  return (...args: Parameters<T>) => {
    const now = Date.now()
    if (now - lastCall >= delay) {
      lastCall = now
      fn(...args)
    }
  }
}

/**
 * Utility for creating controlled/uncontrolled component patterns
 */
export function useControlled<T>(
  modelValue: T | undefined,
  defaultValue: T,
  emit: (event: 'update:modelValue', value: T) => void
) {
  const isControlled = modelValue !== undefined
  const internalValue = ref(defaultValue)

  const computedValue = computed<T>({
    get: () => isControlled ? modelValue! : internalValue.value,
    set: (value) => {
      if (isControlled) {
        emit('update:modelValue', value)
      } else {
        internalValue.value = value
      }
    },
  })

  return {
    value: computedValue,
    isControlled,
  }
}

/**
 * Format file size for display
 */
export function formatFileSize(bytes: number): string {
  if (bytes === 0) return '0 Bytes'

  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB', 'TB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))

  return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i]
}

/**
 * Validate file type and size
 */
export function validateFile(
  file: File,
  options: {
    allowedTypes?: string[]
    maxSize?: number // in bytes
  }
): { valid: boolean; error?: string } {
  // Check file type
  if (options.allowedTypes && !options.allowedTypes.includes(file.type)) {
    return {
      valid: false,
      error: `Invalid file type. Allowed types: ${options.allowedTypes.join(', ')}`,
    }
  }

  // Check file size
  if (options.maxSize && file.size > options.maxSize) {
    return {
      valid: false,
      error: `File size exceeds maximum of ${formatFileSize(options.maxSize)}`,
    }
  }

  return { valid: true }
}

/**
 * Create a copy utility for deep cloning objects
 */
export function deepClone<T>(obj: T): T {
  if (obj === null || typeof obj !== 'object') {
    return obj
  }

  if (obj instanceof Date) {
    return new Date(obj.getTime()) as unknown as T
  }

  if (Array.isArray(obj)) {
    return obj.map(item => deepClone(item)) as unknown as T
  }

  const cloned = {} as T
  for (const key in obj) {
    if (obj.hasOwnProperty(key)) {
      cloned[key] = deepClone(obj[key])
    }
  }

  return cloned
}

/**
 * Compare two objects for deep equality
 */
export function deepEqual(a: any, b: any): boolean {
  if (a === b) return true

  if (a instanceof Date && b instanceof Date) {
    return a.getTime() === b.getTime()
  }

  if (!a || !b || (typeof a !== 'object' && typeof b !== 'object')) {
    return a === b
  }

  if (a === null || a === undefined || b === null || b === undefined) {
    return false
  }

  if (a.prototype !== b.prototype) return false

  const keys = Object.keys(a)
  if (keys.length !== Object.keys(b).length) {
    return false
  }

  return keys.every(k => deepEqual(a[k], b[k]))
}