import axios from 'axios'

// Fail-closed in production builds: mock mode is active by default ONLY in Vite dev unless explicitly opted in
export const USE_MOCK = import.meta.env.DEV
  ? import.meta.env.VITE_USE_MOCK !== 'false'
  : import.meta.env.VITE_USE_MOCK === 'true'

const API_BASE_URL = (import.meta.env.VITE_API_BASE_URL || 'http://localhost:8000/api')
  .trim()
  .replace(/\/+$/, '')

export const ACTIVE_BRANCH_STORAGE_KEY = 'servio_active_branch'

export function getActiveBranchHeader(): string | null {
  if (typeof window === 'undefined') return null
  const val = window.localStorage.getItem(ACTIVE_BRANCH_STORAGE_KEY)
  if (!val) return null
  const trimmed = val.trim()
  return trimmed === 'all' || (/^\d+$/.test(trimmed) && Number(trimmed) > 0) ? trimmed : null
}

export const api = axios.create({
  baseURL: API_BASE_URL,
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json',
  },
  timeout: 15000,
})

interface ApiErrorPayload {
  message?: unknown
  errors?: Record<string, unknown>
}

/**
 * Extracts a human-friendly message from Laravel validation/HTTP errors or mock Errors.
 */
export function extractApiErrorMessage(err: unknown, fallback: string): string {
  if (axios.isAxiosError(err)) {
    const status = err.response?.status
    const data = err.response?.data as ApiErrorPayload | undefined

    if (status === 429) {
      const retryHeader = err.response?.headers?.['retry-after']
      const retrySeconds = retryHeader != null ? Number(retryHeader) : NaN
      if (Number.isFinite(retrySeconds) && retrySeconds > 0) {
        const rounded = Math.ceil(retrySeconds)
        return `Too many requests. Please wait ${rounded} ${rounded === 1 ? 'second' : 'seconds'} before trying again.`
      }
      if (typeof data?.message === 'string' && data.message.trim()) {
        return data.message.trim()
      }
      return 'Too many attempts right now. Please wait a moment and try again.'
    }

    if (data?.errors && typeof data.errors === 'object') {
      for (const value of Object.values(data.errors)) {
        if (Array.isArray(value) && typeof value[0] === 'string' && value[0].trim()) {
          return value[0].trim()
        }
        if (typeof value === 'string' && value.trim()) {
          return value.trim()
        }
      }
    }
    if (typeof data?.message === 'string' && data.message.trim()) {
      return data.message.trim()
    }
    if (!err.response) {
      return 'Cannot connect right now. Please check your internet connection and try again.'
    }
    return fallback
  }

  if (err instanceof Error && err.message.trim()) {
    return err.message.trim()
  }

  return fallback
}

// Request Interceptor: Attach Sanctum Bearer token & active branch header
api.interceptors.request.use(
  (config) => {
    const token = localStorage.getItem('servio_token')
    if (token) {
      config.headers.Authorization = `Bearer ${token}`
    }
    const branchScope = getActiveBranchHeader()
    if (branchScope && !config.headers['X-Branch-Id']) {
      config.headers['X-Branch-Id'] = branchScope
    }
    return config
  },
  (error) => Promise.reject(error),
)

// Response Interceptor: Handle 401 Unauthorized
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response && error.response.status === 401) {
      const hadToken = Boolean(localStorage.getItem('servio_token'))
      localStorage.removeItem('servio_token')
      localStorage.removeItem('servio_user')
      if (hadToken && window.location.pathname !== '/login') {
        window.location.href = '/login'
      }
    }
    return Promise.reject(error)
  },
)

export default api
