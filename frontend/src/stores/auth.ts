import axios from 'axios'
import { defineStore } from 'pinia'
import type { ActiveSession, Role, User } from '@/types'
import api, { USE_MOCK, extractApiErrorMessage } from '@/services/api'
import { MOCK_USERS } from '@/services/mockData'

import { useBranchStore } from './branch'
import { useCartStore } from './cart'
import { useOrdersStore } from './orders'
import { useTablesStore } from './tables'

interface AuthState {
  user: User | null
  token: string | null
  sessionExpiresAt: string | null
  isLoading: boolean
  loggingOut: boolean
  error: string | null
  sessionVerified: boolean
  setupNeeded: boolean | null
  setupChecked: boolean
}

const VALID_ROLES: ReadonlySet<Role> = new Set(['admin', 'hostess', 'cashier', 'kitchen'])
let inFlightSetupCheck: Promise<boolean | null> | null = null

// Strip non-essential fields (email, created_at, extra DB columns) from persisted client storage
function toMinimalSessionUser(raw: Partial<User>): User {
  return {
    id: Number(raw.id),
    name: String(raw.name || 'Staff'),
    email: '',
    role: raw.role as Role,
    is_owner: Boolean(raw.is_owner),
    branch_id: raw.branch_id != null ? Number(raw.branch_id) : null,
    branch: raw.branch
      ? {
          id: Number(raw.branch.id),
          name: String(raw.branch.name || 'Main Branch'),
          code: String(raw.branch.code || 'MAIN'),
          is_default: Boolean(raw.branch.is_default),
          is_active: raw.branch.is_active !== false,
        }
      : null,
    is_active: raw.is_active !== false,
    must_change_password: Boolean(raw.must_change_password),
  }
}

// Dev/offline mock credentials (tree-shaken in production builds when USE_MOCK is false)
const DEV_MOCK_PASSWORDS: Record<string, string> = USE_MOCK
  ? {
      'admin@servio.local': 'admin123',
      'hostess@servio.local': 'hostess123',
      'cashier@servio.local': 'cashier123',
      'kitchen@servio.local': 'kitchen123',
      'liza@servio.local': 'kitchen123',
    }
  : {}

function loadStoredUser(): User | null {
  if (typeof window === 'undefined') return null
  try {
    const raw = window.localStorage.getItem('servio_user')
    if (!raw) return null
    const parsed = JSON.parse(raw) as Partial<User> | null
    if (
      !parsed ||
      typeof parsed !== 'object' ||
      typeof parsed.id !== 'number' ||
      !VALID_ROLES.has(parsed.role as Role)
    ) {
      window.localStorage.removeItem('servio_user')
      window.localStorage.removeItem('servio_token')
      return null
    }
    return toMinimalSessionUser(parsed)
  } catch {
    window.localStorage.removeItem('servio_user')
    window.localStorage.removeItem('servio_token')
    return null
  }
}

function loadStoredToken(hasValidUser: boolean): string | null {
  if (typeof window === 'undefined' || !hasValidUser) return null
  return window.localStorage.getItem('servio_token') || null
}

function loadStoredExpiresAt(hasValidUser: boolean): string | null {
  if (typeof window === 'undefined' || !hasValidUser) return null
  return window.localStorage.getItem('servio_expires_at') || null
}

function persistMinimalSession(token: string, user: User, expiresAt?: string | null) {
  if (typeof window === 'undefined') return
  window.localStorage.setItem('servio_token', token)
  window.localStorage.setItem(
    'servio_user',
    JSON.stringify({
      id: user.id,
      name: user.name,
      role: user.role,
      is_owner: Boolean(user.is_owner),
      branch_id: user.branch_id ?? null,
      branch: user.branch ?? null,
      is_active: user.is_active,
      must_change_password: user.must_change_password,
    }),
  )
  if (expiresAt) {
    window.localStorage.setItem('servio_expires_at', expiresAt)
  } else if (expiresAt === null) {
    window.localStorage.removeItem('servio_expires_at')
  }
}

export const useAuthStore = defineStore('auth', {
  state: (): AuthState => {
    const user = loadStoredUser()
    const token = loadStoredToken(Boolean(user))
    const sessionExpiresAt = token ? loadStoredExpiresAt(Boolean(user)) : null
    return {
      user: token ? user : null,
      token,
      sessionExpiresAt,
      isLoading: false,
      loggingOut: false,
      error: null,
      sessionVerified: false,
      setupNeeded: null,
      setupChecked: false,
    }
  },

  getters: {
    isAuthenticated: (state) => !!state.token && !!state.user,
    role: (state): Role | null => state.user?.role || null,
    isSuperAdmin: (state) => state.user?.role === 'admin' && Boolean(state.user?.is_owner),
    isAdmin: (state) => state.user?.role === 'admin',
    roleLabel: (state): string => {
      if (!state.user) return 'Staff'
      if (state.user.role === 'admin') {
        return state.user.is_owner ? 'Store Owner' : 'Manager'
      }
      if (state.user.role === 'hostess') return 'Hostess'
      if (state.user.role === 'cashier') return 'Cashier'
      if (state.user.role === 'kitchen') return 'Kitchen'
      return 'Staff'
    },
    isHostess: (state) => state.user?.role === 'hostess',
    isCashier: (state) => state.user?.role === 'cashier',
    isKitchen: (state) => state.user?.role === 'kitchen',
    canManageTables: (state) => ['hostess', 'admin'].includes(state.user?.role || ''),
    canCollectPayment: (state) => ['cashier', 'admin'].includes(state.user?.role || ''),
    canTakeOrders: (state) => ['hostess', 'cashier', 'admin'].includes(state.user?.role || ''),
    mustChangePassword: (state) => !!state.user?.must_change_password,
    isSessionExpiringSoon: (state) => {
      if (!state.sessionExpiresAt) return false
      const ms = Date.parse(state.sessionExpiresAt)
      if (!Number.isFinite(ms)) return false
      const diff = ms - Date.now()
      return diff > 0 && diff <= 30 * 60 * 1000
    },
    initials: (state) => {
      if (!state.user?.name) return 'SV'
      return state.user.name
        .split(/\s+/)
        .slice(0, 2)
        .map((p) => p[0]?.toUpperCase() ?? '')
        .join('')
    },
  },

  actions: {
    clearLocalSession() {
      this.user = null
      this.token = null
      this.sessionExpiresAt = null
      this.error = null
      this.sessionVerified = true
      if (typeof window !== 'undefined') {
        window.localStorage.removeItem('servio_token')
        window.localStorage.removeItem('servio_user')
        window.localStorage.removeItem('servio_expires_at')
      }
      try {
        useOrdersStore().clearSessionData()
        useTablesStore().tables = []
        useCartStore().resetAll()
        useBranchStore().resetForSession()
      } catch {
        // Ignore if Pinia stores are not active yet during bootstrap
      }
    },

    syncCurrentUserProfile(updated: Partial<User>) {
      if (!this.user || !this.token) return
      this.user = toMinimalSessionUser({ ...this.user, ...updated })
      persistMinimalSession(this.token, this.user)
    },

    // Re-validate persisted session on startup against server /me (or canonical mock directory)
    async verifySession(): Promise<boolean> {
      if (!this.token || !this.user) {
        this.clearLocalSession()
        return false
      }

      if (this.sessionExpiresAt) {
        const expMs = Date.parse(this.sessionExpiresAt)
        if (Number.isFinite(expMs) && expMs <= Date.now()) {
          this.clearLocalSession()
          return false
        }
      }

      if (USE_MOCK) {
        const canonical = MOCK_USERS.find((u) => u.id === this.user?.id)
        if (!canonical || !canonical.is_active) {
          this.clearLocalSession()
          return false
        }
        this.user = toMinimalSessionUser({
          ...canonical,
          must_change_password: this.user.must_change_password,
        })
        persistMinimalSession(this.token, this.user)
        this.sessionVerified = true
        return true
      }

      try {
        const response = await api.get('/me')
        const serverUser = response.data?.user ?? response.data
        if (!serverUser || serverUser.is_active === false) {
          this.clearLocalSession()
          return false
        }
        this.user = toMinimalSessionUser(serverUser)
        persistMinimalSession(this.token, this.user)
        this.sessionVerified = true
        return true
      } catch (err: unknown) {
        const status = axios.isAxiosError(err) ? err.response?.status : undefined
        if (status === 401 || status === 403) {
          this.clearLocalSession()
          return false
        }
        // Keep active station signed in across temporary cold-start timeouts or Wi-Fi hiccups
        this.sessionVerified = false
        return true
      }
    },

    async login(email: string, password: string = ''): Promise<{ success: boolean; message?: string }> {
      this.isLoading = true
      this.error = null
      const normalized = email.toLowerCase().trim()

      try {
        if (!USE_MOCK) {
          const response = await api.post('/login', { email: normalized, password })
          this.token = response.data.token
          this.user = toMinimalSessionUser(response.data.user)
          this.sessionExpiresAt =
            typeof response.data.expires_at === 'string' ? response.data.expires_at : null
          this.sessionVerified = true
          persistMinimalSession(this.token as string, this.user, this.sessionExpiresAt)
          return { success: true }
        }

        // Offline/dev mock authentication — enforces password match and active status
        await new Promise((r) => setTimeout(r, 180))
        const matched = MOCK_USERS.find((u) => u.email.toLowerCase() === normalized)

        if (!matched) {
          this.error = 'Invalid email or password.'
          return { success: false, message: this.error }
        }

        const expectedPassword = DEV_MOCK_PASSWORDS[normalized]
        if (!password || (expectedPassword && password !== expectedPassword)) {
          this.error = 'Invalid email or password.'
          return { success: false, message: this.error }
        }

        if (!matched.is_active) {
          this.error = 'This account is waiting for manager approval or has been turned off.'
          return { success: false, message: this.error }
        }

        this.token = `mock_token_${normalized}_${Date.now()}`
        this.user = toMinimalSessionUser(matched)
        this.sessionExpiresAt = new Date(Date.now() + 720 * 60 * 1000).toISOString()
        this.sessionVerified = true
        persistMinimalSession(this.token, this.user, this.sessionExpiresAt)
        return { success: true }
      } catch (err: unknown) {
        const msg = extractApiErrorMessage(
          err,
          'Could not sign you in. Please check your email and password and try again.',
        )
        this.error = msg
        return { success: false, message: msg }
      } finally {
        this.isLoading = false
      }
    },

    async register(payload: {
      name: string
      email: string
      password: string
      role: 'hostess' | 'cashier' | 'kitchen'
    }): Promise<{ success: boolean; message: string }> {
      this.isLoading = true
      this.error = null
      const normalizedEmail = payload.email.toLowerCase().trim()
      const cleanName = payload.name.trim()
      const requestedRole: 'hostess' | 'cashier' | 'kitchen' =
        payload.role === 'kitchen' || payload.role === 'cashier' ? payload.role : 'hostess'

      try {
        if (!USE_MOCK) {
          const response = await api.post('/register', {
            name: cleanName,
            email: normalizedEmail,
            password: payload.password,
            role: requestedRole,
          })
          return {
            success: true,
            message:
              response.data?.message ||
              'Account request received. Ask your manager to approve your email before signing in.',
          }
        }

        await new Promise((r) => setTimeout(r, 180))
        if (MOCK_USERS.some((u) => u.email.toLowerCase() === normalizedEmail)) {
          const dupMsg = 'This email is already registered.'
          this.error = dupMsg
          return { success: false, message: dupMsg }
        }

        const nextId = Math.max(...MOCK_USERS.map((u) => u.id), 0) + 1
        MOCK_USERS.push({
          id: nextId,
          name: cleanName,
          email: normalizedEmail,
          role: requestedRole,
          is_active: false,
          must_change_password: false,
          created_at: new Date().toISOString().slice(0, 10),
        })
        DEV_MOCK_PASSWORDS[normalizedEmail] = payload.password

        return {
          success: true,
          message:
            'Account request received. Ask your manager to approve your email before signing in.',
        }
      } catch (err: unknown) {
        const msg = extractApiErrorMessage(
          err,
          'Could not create your account right now. Please check your details and try again.',
        )
        this.error = msg
        return { success: false, message: msg }
      } finally {
        this.isLoading = false
      }
    },

    async checkSetupStatus(force = false): Promise<boolean | null> {
      if (!force && this.setupChecked && this.setupNeeded !== null) {
        return this.setupNeeded
      }

      if (USE_MOCK) {
        const needs = !MOCK_USERS.some((u) => u.role === 'admin' && u.is_active)
        this.setupNeeded = needs
        this.setupChecked = true
        return needs
      }

      if (inFlightSetupCheck && !force) {
        return inFlightSetupCheck
      }

      let requestPromise: Promise<boolean | null> | null = null
      requestPromise = (async () => {
        try {
          const response = await api.get('/setup/status')
          const needs = Boolean(response.data?.needs_setup)
          this.setupNeeded = needs
          this.setupChecked = true
          return needs
        } catch {
          this.setupNeeded = null
          this.setupChecked = false
          return null
        } finally {
          if (inFlightSetupCheck === requestPromise) {
            inFlightSetupCheck = null
          }
        }
      })()

      inFlightSetupCheck = requestPromise
      return requestPromise
    },

    async setupAdmin(payload: {
      name: string
      email: string
      password: string
      password_confirmation?: string
    }): Promise<{ success: boolean; message?: string; locked?: boolean }> {
      this.isLoading = true
      this.error = null
      const cleanName = payload.name.trim()
      const normalizedEmail = payload.email.toLowerCase().trim()
      const passwordConfirmation = payload.password_confirmation ?? payload.password

      try {
        if (!USE_MOCK) {
          const response = await api.post('/setup/admin', {
            name: cleanName,
            email: normalizedEmail,
            password: payload.password,
            password_confirmation: passwordConfirmation,
          })
          this.token = response.data.token
          this.user = toMinimalSessionUser(response.data.user)
          this.sessionExpiresAt =
            typeof response.data.expires_at === 'string' ? response.data.expires_at : null
          this.sessionVerified = true
          this.setupNeeded = false
          this.setupChecked = true
          persistMinimalSession(this.token as string, this.user, this.sessionExpiresAt)
          return { success: true }
        }

        await new Promise((r) => setTimeout(r, 180))
        if (payload.password !== passwordConfirmation) {
          const mismatchMsg = 'The password field confirmation does not match.'
          this.error = mismatchMsg
          return { success: false, message: mismatchMsg }
        }
        if (MOCK_USERS.some((u) => u.role === 'admin')) {
          const lockedMsg =
            'Store setup is already complete. Please sign in or ask your Store Owner or Manager to add your account.'
          this.error = lockedMsg
          this.setupNeeded = false
          this.setupChecked = true
          return { success: false, message: lockedMsg, locked: true }
        }

        const nextId = Math.max(...MOCK_USERS.map((u) => u.id), 0) + 1
        const newAdmin: User = {
          id: nextId,
          name: cleanName,
          email: normalizedEmail,
          role: 'admin',
          is_active: true,
          must_change_password: false,
          created_at: new Date().toISOString().slice(0, 10),
        }
        MOCK_USERS.push(newAdmin)
        DEV_MOCK_PASSWORDS[normalizedEmail] = payload.password

        this.token = `mock_token_${normalizedEmail}_${Date.now()}`
        this.user = toMinimalSessionUser(newAdmin)
        this.sessionExpiresAt = new Date(Date.now() + 720 * 60 * 1000).toISOString()
        this.sessionVerified = true
        this.setupNeeded = false
        this.setupChecked = true
        persistMinimalSession(this.token, this.user, this.sessionExpiresAt)
        return { success: true }
      } catch (err: unknown) {
        const locked = axios.isAxiosError(err) && err.response?.status === 403
        if (locked) {
          this.setupNeeded = false
          this.setupChecked = true
        }
        const msg = extractApiErrorMessage(
          err,
          'Could not complete store setup right now. Please check your details and try again.',
        )
        this.error = msg
        return { success: false, message: msg, locked }
      } finally {
        this.isLoading = false
      }
    },

    async logout() {
      const tokenToRevoke = this.token
      this.clearLocalSession()
      this.loggingOut = false
      // An already-authenticated store already has an admin; keep setup check cached so /login opens synchronously
      if (this.setupNeeded !== true) {
        this.setupNeeded = false
        this.setupChecked = true
      }

      if (!USE_MOCK && tokenToRevoke && !tokenToRevoke.startsWith('mock_token_')) {
        void api
          .post('/logout', null, {
            headers: { Authorization: `Bearer ${tokenToRevoke}` },
          })
          .catch(() => {
            // Proceed cleanly even if token already expired or LAN server is unreachable
          })
      }
    },

    async changePassword(
      newPassword: string,
      currentPassword?: string,
      passwordConfirmation?: string,
    ): Promise<boolean> {
      this.isLoading = true
      this.error = null
      const confirmation = passwordConfirmation ?? newPassword
      try {
        if (!USE_MOCK && this.token && !this.token.startsWith('mock_token_')) {
          await api.post('/change-password', {
            password: newPassword,
            password_confirmation: confirmation,
            ...(currentPassword ? { current_password: currentPassword } : {}),
          })
        } else {
          await new Promise((r) => setTimeout(r, 180))
          if (newPassword !== confirmation) {
            this.error = 'The password field confirmation does not match.'
            return false
          }
          const matched = MOCK_USERS.find((u) => u.id === this.user?.id)
          if (matched) {
            DEV_MOCK_PASSWORDS[matched.email.toLowerCase()] = newPassword
          }
        }
        if (this.user && this.token) {
          this.user.must_change_password = false
          persistMinimalSession(this.token, this.user)
        }
        return true
      } catch (err: unknown) {
        this.error = extractApiErrorMessage(err, 'Could not update password. Please try again.')
        return false
      } finally {
        this.isLoading = false
      }
    },

    async requestPasswordReset(
      email: string,
    ): Promise<{ ok: boolean; message: string; unavailable?: boolean }> {
      this.isLoading = true
      this.error = null
      const cleanEmail = email.trim().toLowerCase()

      try {
        if (USE_MOCK) {
          await new Promise((r) => setTimeout(r, 180))
          return {
            ok: true,
            message: 'If an active account exists for that email, a password reset link has been sent.',
          }
        }
        const res = await api.post('/forgot-password', { email: cleanEmail })
        return {
          ok: true,
          message:
            (typeof res.data?.message === 'string' && res.data.message.trim()) ||
            'If an active account exists for that email, a password reset link has been sent.',
        }
      } catch (err: unknown) {
        const status = axios.isAxiosError(err) ? err.response?.status : undefined
        const msg = extractApiErrorMessage(
          err,
          'Could not send a recovery email right now. Please try again shortly.',
        )
        this.error = msg
        return { ok: false, message: msg, unavailable: status === 503 }
      } finally {
        this.isLoading = false
      }
    },

    async confirmPasswordReset(payload: {
      token: string
      email: string
      password: string
      password_confirmation: string
    }): Promise<{ ok: boolean; message: string }> {
      this.isLoading = true
      this.error = null
      const cleanEmail = payload.email.trim().toLowerCase()

      try {
        if (USE_MOCK) {
          await new Promise((r) => setTimeout(r, 180))
          if (payload.password !== payload.password_confirmation) {
            const msg = 'Passwords do not match.'
            this.error = msg
            return { ok: false, message: msg }
          }
          DEV_MOCK_PASSWORDS[cleanEmail] = payload.password
          return { ok: true, message: 'Your password has been updated. You can now sign in.' }
        }
        const res = await api.post('/reset-password', {
          token: payload.token,
          email: cleanEmail,
          password: payload.password,
          password_confirmation: payload.password_confirmation,
        })
        return {
          ok: true,
          message:
            (typeof res.data?.message === 'string' && res.data.message.trim()) ||
            'Your password has been updated. You can now sign in.',
        }
      } catch (err: unknown) {
        const msg = extractApiErrorMessage(
          err,
          'This reset link is invalid or has expired. Please request a new one.',
        )
        this.error = msg
        return { ok: false, message: msg }
      } finally {
        this.isLoading = false
      }
    },

    async getSessions(): Promise<ActiveSession[]> {
      if (USE_MOCK) {
        await new Promise((r) => setTimeout(r, 80))
        const now = Date.now()
        const exp = this.sessionExpiresAt ?? new Date(now + 720 * 60 * 1000).toISOString()
        return [
          {
            id: 1,
            name: 'servio-browser-current',
            abilities: [`role:${this.user?.role ?? 'staff'}`],
            is_current: true,
            last_used_at: new Date(now - 30_000).toISOString(),
            expires_at: exp,
            created_at: new Date(now - 25 * 60_000).toISOString(),
          },
          {
            id: 2,
            name: 'servio-floor-tablet',
            abilities: [`role:${this.user?.role ?? 'staff'}`],
            is_current: false,
            last_used_at: new Date(now - 42 * 60_000).toISOString(),
            expires_at: new Date(now + 650 * 60_000).toISOString(),
            created_at: new Date(now - 70 * 60_000).toISOString(),
          },
        ]
      }

      const res = await api.get('/sessions')
      const rows = Array.isArray(res.data?.sessions) ? (res.data.sessions as ActiveSession[]) : []
      const current = rows.find((s) => s.is_current)
      if (current?.expires_at && this.token && this.user) {
        this.sessionExpiresAt = current.expires_at
        persistMinimalSession(this.token, this.user, this.sessionExpiresAt)
      }
      return rows
    },

    async logoutAllDevices(): Promise<{ ok: boolean; revokedSessions: number; message: string }> {
      this.isLoading = true
      this.error = null
      try {
        let revokedSessions = 1
        let message = 'All active sessions have been signed out.'

        if (!USE_MOCK && this.token && !this.token.startsWith('mock_token_')) {
          const res = await api.post('/logout-all')
          revokedSessions = Number(res.data?.revoked_sessions ?? 1)
          if (typeof res.data?.message === 'string' && res.data.message.trim()) {
            message = res.data.message.trim()
          }
        } else {
          await new Promise((r) => setTimeout(r, 120))
          revokedSessions = 2
        }

        this.clearLocalSession()
        this.loggingOut = false
        if (this.setupNeeded !== true) {
          this.setupNeeded = false
          this.setupChecked = true
        }
        return { ok: true, revokedSessions, message }
      } catch (err: unknown) {
        const msg = extractApiErrorMessage(err, 'Could not sign out active sessions right now.')
        this.error = msg
        return { ok: false, revokedSessions: 0, message: msg }
      } finally {
        this.isLoading = false
      }
    },
  },
})
