import api, { USE_MOCK } from './api'
import { MOCK_BRANCHES } from './mockData'
import type { Branch } from '@/types'

let memoryBranches: Branch[] = JSON.parse(JSON.stringify(MOCK_BRANCHES))

function normalizeBranch(raw: Record<string, unknown>): Branch {
  return {
    id: Number(raw.id),
    name: String(raw.name ?? 'Main Branch'),
    code: String(raw.code ?? 'MAIN'),
    address: raw.address != null && String(raw.address).trim() !== '' ? String(raw.address) : null,
    contact_phone:
      raw.contact_phone != null && String(raw.contact_phone).trim() !== ''
        ? String(raw.contact_phone)
        : null,
    tin: raw.tin != null && String(raw.tin).trim() !== '' ? String(raw.tin) : null,
    vat_enabled: raw.vat_enabled !== false,
    service_charge_rate: Number(raw.service_charge_rate ?? 0),
    receipt_footer:
      raw.receipt_footer != null && String(raw.receipt_footer).trim() !== ''
        ? String(raw.receipt_footer)
        : null,
    is_active: raw.is_active !== false,
    is_default: Boolean(raw.is_default),
    tables_count: raw.tables_count !== undefined ? Number(raw.tables_count) : undefined,
    users_count: raw.users_count !== undefined ? Number(raw.users_count) : undefined,
    orders_count: raw.orders_count !== undefined ? Number(raw.orders_count) : undefined,
    created_at: raw.created_at ? String(raw.created_at) : undefined,
    updated_at: raw.updated_at ? String(raw.updated_at) : undefined,
  }
}

export interface SaveBranchPayload {
  name: string
  code: string
  address?: string | null
  contact_phone?: string | null
  tin?: string | null
  vat_enabled?: boolean
  service_charge_rate?: number
  receipt_footer?: string | null
  is_active?: boolean
  seed_default_tables?: boolean
}

export function getMockBranchesSnapshot(): Branch[] {
  return JSON.parse(JSON.stringify(memoryBranches))
}

let mockTableSeedCallback: ((branch: Branch) => void) | null = null
export function registerMockBranchTableSeeder(fn: (branch: Branch) => void): void {
  mockTableSeedCallback = fn
}

export const branchService = {
  async getBranches(): Promise<Branch[]> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 50))
      return JSON.parse(JSON.stringify(memoryBranches))
    }
    const res = await api.get('/branches')
    return Array.isArray(res.data) ? res.data.map(normalizeBranch) : []
  },

  async createBranch(payload: SaveBranchPayload): Promise<Branch> {
    const cleanCode = payload.code.trim().toUpperCase().replace(/\s+/g, '-')
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 90))
      if (memoryBranches.some((b) => b.code.toUpperCase() === cleanCode)) {
        throw new Error('That branch code is already in use.')
      }
      const nextId = Math.max(...memoryBranches.map((b) => b.id), 0) + 1
      const created: Branch = {
        id: nextId,
        name: payload.name.trim(),
        code: cleanCode,
        address: payload.address?.trim() || null,
        contact_phone: payload.contact_phone?.trim() || null,
        tin: payload.tin?.trim() || null,
        vat_enabled: payload.vat_enabled ?? true,
        service_charge_rate: Number(payload.service_charge_rate ?? 0),
        receipt_footer: payload.receipt_footer?.trim() || 'Salamat po! Thank you for dining with us.',
        is_active: payload.is_active ?? true,
        is_default: false,
        tables_count: payload.seed_default_tables !== false ? 8 : 0,
        users_count: 0,
        orders_count: 0,
      }
      memoryBranches.push(created)
      if (payload.seed_default_tables !== false && mockTableSeedCallback) {
        mockTableSeedCallback(created)
      }
      return JSON.parse(JSON.stringify(created))
    }
    const res = await api.post('/branches', { ...payload, code: cleanCode })
    return normalizeBranch(res.data)
  },

  async updateBranch(branchId: number, payload: Partial<SaveBranchPayload>): Promise<Branch> {
    const cleanCode = payload.code ? payload.code.trim().toUpperCase().replace(/\s+/g, '-') : undefined
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 90))
      const target = memoryBranches.find((b) => b.id === branchId)
      if (!target) throw new Error('Branch not found.')
      if (cleanCode && memoryBranches.some((b) => b.id !== branchId && b.code.toUpperCase() === cleanCode)) {
        throw new Error('That branch code is already in use.')
      }
      Object.assign(target, {
        ...payload,
        code: cleanCode ?? target.code,
        name: payload.name !== undefined ? payload.name.trim() : target.name,
      })
      return JSON.parse(JSON.stringify(target))
    }
    const res = await api.put(`/branches/${branchId}`, {
      ...payload,
      ...(cleanCode ? { code: cleanCode } : {}),
    })
    return normalizeBranch(res.data)
  },

  async deleteBranch(branchId: number): Promise<void> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 80))
      const target = memoryBranches.find((b) => b.id === branchId)
      if (!target) throw new Error('Branch not found.')
      if (target.is_default) throw new Error('The primary default branch cannot be deleted.')
      memoryBranches = memoryBranches.filter((b) => b.id !== branchId)
      return
    }
    await api.delete(`/branches/${branchId}`)
  },
}
