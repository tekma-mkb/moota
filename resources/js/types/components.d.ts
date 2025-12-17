import type { ComponentPublicInstance } from 'vue'

// Base component types
export interface BaseButtonProps {
  variant?: 'default' | 'destructive' | 'outline' | 'secondary' | 'ghost' | 'link'
  size?: 'default' | 'sm' | 'lg' | 'icon'
  disabled?: boolean
  loading?: boolean
  fullWidth?: boolean
  asChild?: boolean
  type?: 'button' | 'submit' | 'reset'
  class?: string
  [key: string]: any
}

export interface BaseInputProps {
  modelValue?: string | number
  label?: string
  error?: string | string[]
  description?: string
  required?: boolean
  loading?: boolean
  leftIcon?: any
  rightIcon?: any
  placeholder?: string
  type?: string
  autocomplete?: string
  disabled?: boolean
  id?: string
  class?: string
  [key: string]: any
}

export interface FormFieldProps {
  name: string
  label?: string
  description?: string
  required?: boolean
  error?: string | string[]
  class?: string
}

export interface TableColumn<T = any> {
  key: keyof T
  label: string
  sortable?: boolean
  searchable?: boolean
  width?: string
  align?: 'left' | 'center' | 'right'
  render?: (value: any, item: T, index: number) => any
}

export interface TableAction<T = any> {
  key: string
  label: string
  icon?: any
  variant?: 'default' | 'destructive' | 'outline' | 'secondary' | 'ghost' | 'link'
  onClick: (item: T, index: number) => void
  disabled?: (item: T) => boolean
  show?: (item: T) => boolean
}

export interface BaseModalProps {
  modelValue: boolean
  title?: string
  description?: string
  size?: 'sm' | 'md' | 'lg' | 'xl' | 'full'
  closable?: boolean
  persistent?: boolean
  showCloseButton?: boolean
  maxWidth?: string
}

// Enhanced form types
export interface FormFieldConfig {
  name: string
  label: string
  type: 'text' | 'email' | 'password' | 'number' | 'textarea' | 'select' | 'checkbox' | 'radio'
  placeholder?: string
  description?: string
  required?: boolean
  disabled?: boolean
  validation?: {
    min?: number
    max?: number
    pattern?: RegExp
    custom?: (value: any) => string | true
  }
  options?: Array<{ label: string; value: any }>
  defaultValue?: any
}

// API response types
export interface ApiResponse<T = any> {
  data: T
  message?: string
  status: number
  success: boolean
}

export interface PaginatedResponse<T> {
  data: T[]
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
    from: number | null
    to: number | null
  }
  links: {
    first: string
    last: string
    prev: string | null
    next: string | null
  }
}

// Notification types
export interface NotificationConfig {
  id: string
  type: 'success' | 'error' | 'warning' | 'info'
  title: string
  message?: string
  duration?: number
  actions?: NotificationAction[]
}

export interface NotificationAction {
  label: string
  action: () => void
  variant?: 'default' | 'destructive' | 'outline' | 'secondary'
}

// Component instance types
export type BaseButtonInstance = ComponentPublicInstance<BaseButtonProps>
export type BaseInputInstance = ComponentPublicInstance<BaseInputProps>
export type BaseModalInstance = ComponentPublicInstance<BaseModalProps>

// Event types
export interface ComponentEvents {
  'base-button': {
    click: [event: MouseEvent]
  }
  'base-input': {
    'update:modelValue': [value: string | number]
    blur: [event: FocusEvent]
    focus: [event: FocusEvent]
    keydown: [event: KeyboardEvent]
  }
  'base-modal': {
    'update:modelValue': [value: boolean]
    close: []
    open: []
    closed: []
  }
}

// Utility types for component props
export type Optional<T, K extends keyof T> = Omit<T, K> & Partial<Pick<T, K>>
export type RequiredExcept<T, K extends keyof T> = Required<Omit<T, K>> & Partial<Pick<T, K>>

// Enhanced ERPNext types
export interface ErpNextSyncResult {
  success: boolean
  created: number
  updated: number
  skipped: number
  errors: string[]
  duration: number
}

export interface ErpNextSyncConfig {
  enabled: boolean
  interval: number
  lastSync: Date | null
  autoSync: boolean
}

// Entity types
export interface BaseEntity {
  id: number
  created_at: string
  updated_at: string
}

export interface Timestamps {
  created_at: string
  updated_at: string
}

export interface SoftDeletes {
  deleted_at?: string | null
}

// Component slots
export interface ComponentSlots {
  'base-button': {
    default: () => VNode[]
  }
  'base-input': {
    default?: () => VNode[]
    description?: () => VNode[]
  }
  'base-modal': {
    default: () => VNode[]
    header?: () => VNode[]
    footer?: () => VNode[]
  }
  'data-table': {
    default: () => VNode[]
    actions?: (props: { selectedItems: any[]; bulkAction: (action: () => Promise<void>) => Promise<void> }) => VNode[]
    [key: `cell-${string}`]: (props: { value: any; item: any; index: number }) => VNode[]
    [key: `action-${string}`]: (props: { action: TableAction; item: any; index: number; disabled: boolean; onClick: (e: Event) => void }) => VNode[]
    pagination?: (props: any) => VNode[]
  }
}