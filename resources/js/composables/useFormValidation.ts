import { computed, ref, type Ref } from 'vue'

export type ValidationRule<T = string> = (value: T) => string | true
export type ValidationRules<T> = Record<keyof T, ValidationRule<T[keyof T]>[]>

export interface ValidationErrors<T> {
  [K in keyof T]?: string[]
}

export interface FormState<T> {
  values: Ref<T>
  errors: Ref<ValidationErrors<T>>
  touched: Ref<Partial<Record<keyof T, boolean>>>
  isSubmitting: Ref<boolean>
  isValid: Ref<boolean>
  isDirty: Ref<boolean>
  validateField: (field: keyof T, value?: any) => string[]
  validateForm: () => boolean
  updateField: (field: keyof T, value: T[keyof T]) => void
  setErrors: (errors: ValidationErrors<T>) => void
  clearErrors: (field?: keyof T) => void
  resetForm: () => void
  getFieldError: (field: keyof T) => string | undefined
  hasFieldError: (field: keyof T) => boolean
}

/**
 * Composable for form validation with comprehensive error handling
 */
export function useFormValidation<T extends Record<string, any>>(
  initialValues: T,
  validationRules?: ValidationRules<T>
) {
  const values = ref<T>({ ...initialValues }) as Ref<T>
  const errors = ref<ValidationErrors<T>>({})
  const touched = ref<Partial<Record<keyof T, boolean>>>({})
  const isSubmitting = ref(false)

  const validateField = (field: keyof T, value?: any): string[] => {
    const fieldRules = validationRules?.[field] || []
    const fieldValue = value !== undefined ? value : values.value[field]
    const fieldErrors: string[] = []

    for (const rule of fieldRules) {
      const result = rule(fieldValue)
      if (result !== true) {
        fieldErrors.push(result)
      }
    }

    return fieldErrors
  }

  const validateForm = (): boolean => {
    const newErrors: ValidationErrors<T> = {}

    if (validationRules) {
      for (const field in validationRules) {
        const fieldErrors = validateField(field as keyof T)
        if (fieldErrors.length > 0) {
          newErrors[field as keyof T] = fieldErrors
        }
      }
    }

    errors.value = newErrors
    return Object.keys(newErrors).length === 0
  }

  const updateField = (field: keyof T, value: T[keyof T]) => {
    values.value[field] = value
    touched.value[field] = true

    if (touched.value[field] && validationRules?.[field]) {
      const fieldErrors = validateField(field, value)
      if (fieldErrors.length > 0) {
        errors.value[field] = fieldErrors
      } else {
        delete errors.value[field]
      }
    }
  }

  const setErrors = (newErrors: ValidationErrors<T>) => {
    errors.value = { ...newErrors }
  }

  const clearErrors = (field?: keyof T) => {
    if (field) {
      delete errors.value[field]
    } else {
      errors.value = {}
    }
  }

  const resetForm = () => {
    values.value = { ...initialValues }
    errors.value = {}
    touched.value = {}
    isSubmitting.value = false
  }

  const getFieldError = (field: keyof T): string | undefined => {
    const fieldErrors = errors.value[field]
    return fieldErrors && fieldErrors.length > 0 ? fieldErrors[0] : undefined
  }

  const hasFieldError = (field: keyof T): boolean => {
    const fieldErrors = errors.value[field]
    return fieldErrors ? fieldErrors.length > 0 : false
  }

  const isValid = computed(() => {
    if (!validationRules) return true
    return Object.keys(errors.value).length === 0
  })

  const isDirty = computed(() => {
    return Object.keys(touched.value).length > 0
  })

  return {
    // State
    values,
    errors,
    touched,
    isSubmitting,
    isValid,
    isDirty,

    // Methods
    validateField,
    validateForm,
    updateField,
    setErrors,
    clearErrors,
    resetForm,
    getFieldError,
    hasFieldError,
  } as FormState<T>
}

/**
 * Common validation rules
 */
export const validationRules = {
  required: (message = 'This field is required'): ValidationRule => {
    return (value) => {
      if (value === null || value === undefined || value === '') {
        return message
      }
      return true
    }
  },

  minLength: (min: number, message?: string): ValidationRule<string> => {
    return (value) => {
      if (value && value.length < min) {
        return message || `Must be at least ${min} characters`
      }
      return true
    }
  },

  maxLength: (max: number, message?: string): ValidationRule<string> => {
    return (value) => {
      if (value && value.length > max) {
        return message || `Must be no more than ${max} characters`
      }
      return true
    }
  },

  email: (message = 'Must be a valid email address'): ValidationRule<string> => {
    return (value) => {
      if (!value) return true
      const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
      return emailRegex.test(value) ? true : message
    }
  },

  phone: (message = 'Must be a valid phone number'): ValidationRule<string> => {
    return (value) => {
      if (!value) return true
      const phoneRegex = /^[\d\s\-\+\(\)]+$/
      return phoneRegex.test(value) ? true : message
    }
  },

  url: (message = 'Must be a valid URL'): ValidationRule<string> => {
    return (value) => {
      if (!value) return true
      try {
        new URL(value)
        return true
      } catch {
        return message
      }
    }
  },

  numeric: (message = 'Must be a number'): ValidationRule<string | number> => {
    return (value) => {
      if (value === '' || value === null || value === undefined) return true
      const num = Number(value)
      return !isNaN(num) ? true : message
    }
  },

  min: (min: number, message?: string): ValidationRule<number | string> => {
    return (value) => {
      if (value === '' || value === null || value === undefined) return true
      const num = Number(value)
      return num >= min ? true : (message || `Must be at least ${min}`)
    }
  },

  max: (max: number, message?: string): ValidationRule<number | string> => {
    return (value) => {
      if (value === '' || value === null || value === undefined) return true
      const num = Number(value)
      return num <= max ? true : (message || `Must be no more than ${max}`)
    }
  },

  pattern: (regex: RegExp, message = 'Invalid format'): ValidationRule<string> => {
    return (value) => {
      if (!value) return true
      return regex.test(value) ? true : message
    }
  },

  erpNextDocumentName: (message = 'Invalid ERPNext document name'): ValidationRule<string> => {
    return (value) => {
      if (!value) return true
      return /^[a-zA-Z0-9\-_.\s]+$/.test(value.trim()) ? true : message
    }
  },
}