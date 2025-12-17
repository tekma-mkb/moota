import type { ErpNextApiError, ErpNextDocument } from '@/types'

/**
 * Validates ERPNext document name format
 */
export function isValidErpNextDocumentName(docname: string): boolean {
  if (!docname || typeof docname !== 'string') {
    return false
  }

  const trimmed = docname.trim()

  // Basic validation: should not be empty and should contain reasonable characters
  return trimmed.length > 0 && /^[a-zA-Z0-9\-_.\s]+$/.test(trimmed)
}

/**
 * Normalizes ERPNext document name
 */
export function normalizeErpNextDocumentName(docname: string | null | undefined): string {
  if (!docname) return ''

  return docname.trim()
}

/**
 * Creates a formatted display name for ERPNext document
 */
export function formatErpNextDocumentDisplayName(docname: string | null | undefined): string {
  const normalized = normalizeErpNextDocumentName(docname)
  return normalized || 'Not synced'
}

/**
 * Extracts document type from ERPNext API response
 */
export function extractDocumentTypeFromResponse(response: any): string | null {
  return response?.doctype || null
}

/**
 * Handles ERPNext API errors and formats user-friendly messages
 */
export function formatErpNextErrorMessage(error: ErpNextApiError | string): string {
  if (typeof error === 'string') {
    return error
  }

  if (error.status) {
    switch (error.status) {
      case 401:
        return 'Authentication failed. Please check your ERPNext API credentials.'
      case 403:
        return 'Access denied. You may not have permission to access this resource.'
      case 404:
        return 'The requested ERPNext resource was not found.'
      case 429:
        return 'Too many requests. Please wait before trying again.'
      case 500:
      case 502:
      case 503:
        return 'ERPNext server is temporarily unavailable. Please try again later.'
      default:
        return error.message || 'An unexpected error occurred while connecting to ERPNext.'
    }
  }

  return error.message || 'An unknown error occurred.'
}

/**
 * Checks if a document from ERPNext is active (not disabled)
 */
export function isErpNextDocumentActive(document: ErpNextDocument): boolean {
  return document.disabled !== true
}

/**
 * Generates a search query for ERPNext API
 */
export function generateErpNextSearchQuery(
  searchTerm: string,
  fields: string[] = ['name', 'docname']
): string {
  if (!searchTerm.trim()) {
    return ''
  }

  const searchFields = fields.map(field => `${field}:like:"${searchTerm}"`).join(',')
  return searchFields
}

/**
 * Validates ERPNext API endpoint
 */
export function isValidErpNextEndpoint(endpoint: string): boolean {
  if (!endpoint || typeof endpoint !== 'string') {
    return false
  }

  return /^resource\/[a-zA-Z0-9\-_.]+$/.test(endpoint)
}

/**
 * Constructs ERPNext document URL with proper encoding
 */
export function constructErpNextDocumentUrl(
  baseUrl: string,
  docname: string,
  documentType: string
): string {
  const cleanBaseUrl = baseUrl.replace(/\/$/, '')
  const encodedDocname = encodeURIComponent(docname.trim())

  return `${cleanBaseUrl}/app/${documentType}/${encodedDocname}`
}