import { ref } from 'vue'
import api, { USE_MOCK, getActiveBranchHeader } from './api'
import { getMockBranchesSnapshot } from './branchService'
import { MOCK_USERS } from './mockData'
import type { Role, User } from '@/types'

let memoryUsers: User[] = JSON.parse(JSON.stringify(MOCK_USERS))

/** Shared reactive count of newly registered staff accounts waiting for Admin approval. */
export const pendingStaffCount = ref(0)

export const updatePendingCount = (users: User[]) => {
  pendingStaffCount.value = users.filter((u) => !u.is_active).length
}

export interface CreateUserPayload {
  name: string
  email: string
  role: Role
  branch_id?: number | null
  password: string
  password_confirmation?: string
}

export interface UpdateUserPayload {
  name?: string
  email?: string
  role?: Role
  branch_id?: number | null
  password?: string
}

export const userService = {
  async getUsers(): Promise<User[]> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 70))
      const header = getActiveBranchHeader()
      const branchScope = header && header !== 'all' ? Number(header) : null
      const filtered = branchScope
        ? memoryUsers.filter((u) => u.branch_id === branchScope)
        : memoryUsers
      const snapshot: User[] = JSON.parse(JSON.stringify(filtered))
      updatePendingCount(snapshot)
      return snapshot
    }
    const res = await api.get<User[]>('/users')
    updatePendingCount(res.data)
    return res.data
  },

  async createUser(payload: CreateUserPayload): Promise<User> {
    const cleanPayload = {
      ...payload,
      name: payload.name.trim(),
      email: payload.email.toLowerCase().trim(),
      password_confirmation: payload.password_confirmation ?? payload.password,
    }
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 120))
      if (memoryUsers.some((u) => u.email.toLowerCase() === cleanPayload.email)) {
        throw new Error('This email address is already registered to another staff member.')
      }
      const resolvedBranchId =
        cleanPayload.branch_id !== undefined
          ? cleanPayload.branch_id
          : cleanPayload.role === 'admin'
            ? null
            : 1
      const branch = resolvedBranchId != null ? getMockBranchesSnapshot().find((b) => b.id === resolvedBranchId) : null
      const nextId = Math.max(...memoryUsers.map((u) => u.id), 0) + 1
      const created: User = {
        id: nextId,
        name: cleanPayload.name,
        email: cleanPayload.email,
        role: cleanPayload.role,
        branch_id: resolvedBranchId,
        branch: branch ? { id: branch.id, name: branch.name, code: branch.code, is_default: branch.is_default, is_active: branch.is_active } : null,
        is_active: true,
        must_change_password: true,
        created_at: new Date().toISOString().slice(0, 10),
      }
      memoryUsers.unshift(created)
      return JSON.parse(JSON.stringify(created))
    }
    const res = await api.post('/users', cleanPayload)
    return res.data
  },

  async toggleActive(userId: number): Promise<User> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 90))
      const user = memoryUsers.find((u) => u.id === userId)
      if (!user) throw new Error('Staff account not found.')
      user.is_active = !user.is_active
      updatePendingCount(memoryUsers)
      return JSON.parse(JSON.stringify(user))
    }
    const res = await api.patch<User>(`/users/${userId}/toggle-active`)
    pendingStaffCount.value = Math.max(0, pendingStaffCount.value + (res.data.is_active ? -1 : 1))
    return res.data
  },

  async resetPassword(
    userId: number,
    temporaryPassword: string,
    passwordConfirmation?: string,
  ): Promise<void> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 120))
      const user = memoryUsers.find((u) => u.id === userId)
      if (!user) throw new Error('Staff account not found.')
      user.must_change_password = true
      return
    }
    await api.post(`/users/${userId}/reset-password`, {
      password: temporaryPassword,
      password_confirmation: passwordConfirmation ?? temporaryPassword,
    })
  },

  async updateUser(userId: number, payload: UpdateUserPayload): Promise<User> {
    const cleanPayload: UpdateUserPayload = {
      ...payload,
      ...(payload.name !== undefined ? { name: payload.name.trim() } : {}),
      ...(payload.email !== undefined ? { email: payload.email.toLowerCase().trim() } : {}),
    }
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 110))
      const user = memoryUsers.find((u) => u.id === userId)
      if (!user) throw new Error('Staff account not found.')
      if (cleanPayload.email) {
        if (memoryUsers.some((u) => u.id !== userId && u.email.toLowerCase() === cleanPayload.email)) {
          throw new Error('This email address is already registered to another staff member.')
        }
        user.email = cleanPayload.email
      }
      if (cleanPayload.name) user.name = cleanPayload.name
      if (cleanPayload.role) user.role = cleanPayload.role
      if (cleanPayload.branch_id !== undefined) {
        user.branch_id = cleanPayload.branch_id
        const br =
          cleanPayload.branch_id != null
            ? getMockBranchesSnapshot().find((b) => b.id === cleanPayload.branch_id)
            : null
        user.branch = br ? { id: br.id, name: br.name, code: br.code, is_default: br.is_default, is_active: br.is_active } : null
      }
      if (cleanPayload.password) user.must_change_password = true
      return JSON.parse(JSON.stringify(user))
    }
    const res = await api.put(`/users/${userId}`, cleanPayload)
    return res.data
  },

  async deleteUser(userId: number): Promise<void> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 100))
      memoryUsers = memoryUsers.filter((u) => u.id !== userId)
      return
    }
    await api.delete(`/users/${userId}`)
  },
}
