import api, { USE_MOCK, getActiveBranchHeader } from './api'
import { registerMockBranchTableSeeder, getMockBranchesSnapshot } from './branchService'
import { MOCK_TABLES } from './mockData'
import type { BranchSummary, DiningTable } from '@/types'

let memoryTables: DiningTable[] = JSON.parse(JSON.stringify(MOCK_TABLES))

export function getMockTablesSnapshot(): DiningTable[] {
  return memoryTables
}

registerMockBranchTableSeeder((branch) => {
  const caps = [2, 2, 4, 4, 6, 4, 4, 2]
  caps.forEach((cap, idx) => {
    const nextId = Math.max(...memoryTables.map((t) => t.id), 0) + 1
    const num = String(idx + 1).padStart(2, '0')
    memoryTables.push({
      id: nextId,
      branch_id: branch.id,
      branch: { id: branch.id, name: branch.name, code: branch.code },
      table_number: `T-${num}`,
      capacity: cap,
      status: 'available',
      active_order_id: null,
      active_order_ref: null,
    })
  })
})

const DEFAULT_CAPACITIES = [2, 2, 4, 4, 6, 4, 4, 2, 6, 8]

const normalizeTable = (raw: Record<string, unknown>, idx: number): DiningTable => {
  const activeOrder = raw.active_order as Record<string, unknown> | null | undefined
  const branchRaw = raw.branch as Record<string, unknown> | null | undefined
  const id = Number(raw.id)
  return {
    id,
    branch_id: raw.branch_id != null ? Number(raw.branch_id) : branchRaw?.id != null ? Number(branchRaw.id) : null,
    branch: branchRaw && typeof branchRaw === 'object'
      ? {
          id: Number(branchRaw.id ?? raw.branch_id ?? 1),
          name: String(branchRaw.name ?? 'Main Branch'),
          code: String(branchRaw.code ?? 'MAIN'),
        }
      : null,
    table_number: String(raw.table_number ?? `T-${String(id).padStart(2, '0')}`),
    capacity: Number(raw.capacity ?? DEFAULT_CAPACITIES[idx % DEFAULT_CAPACITIES.length] ?? 4),
    status: raw.status === 'occupied' ? 'occupied' : 'available',
    active_order_id:
      raw.active_order_id != null
        ? Number(raw.active_order_id)
        : activeOrder?.id != null
          ? Number(activeOrder.id)
          : null,
    active_order_ref:
      raw.active_order_ref != null
        ? String(raw.active_order_ref)
        : activeOrder?.order_ref != null
          ? String(activeOrder.order_ref)
          : null,
  }
}

function getActiveMockBranchScope(): number | null {
  const header = getActiveBranchHeader()
  if (!header || header === 'all') return null
  const n = Number(header)
  return Number.isInteger(n) && n > 0 ? n : null
}

export const tableService = {
  async getTables(): Promise<DiningTable[]> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 60))
      const scope = getActiveMockBranchScope()
      const filtered = scope !== null ? memoryTables.filter((t) => (t.branch_id ?? 1) === scope) : memoryTables
      return JSON.parse(JSON.stringify(filtered))
    }
    const res = await api.get('/tables')
    return Array.isArray(res.data) ? res.data.map(normalizeTable) : []
  },

  async occupyTable(tableId: number, orderId: number, orderRef: string): Promise<DiningTable | null> {
    if (USE_MOCK) {
      const table = memoryTables.find((t) => t.id === tableId)
      if (table) {
        table.status = 'occupied'
        table.active_order_id = orderId
        table.active_order_ref = orderRef
        return JSON.parse(JSON.stringify(table))
      }
      return null
    }
    const res = await api.patch(`/tables/${tableId}/occupy`, {
      order_id: orderId,
      order_ref: orderRef,
    })
    return normalizeTable(res.data, tableId - 1)
  },

  async releaseTable(tableId: number, force: boolean = false): Promise<DiningTable | null> {
    if (USE_MOCK) {
      const table = memoryTables.find((t) => t.id === tableId)
      if (table) {
        table.status = 'available'
        table.active_order_id = null
        table.active_order_ref = null
        return JSON.parse(JSON.stringify(table))
      }
      return null
    }
    const res = await api.patch(`/tables/${tableId}/release`, { force })
    const rawTable = res.data?.table ?? res.data
    return normalizeTable(rawTable, tableId - 1)
  },

  async createTable(payload: { table_number: string; capacity: number }): Promise<DiningTable> {
    const cleanNumber = payload.table_number.replace(/\s+/g, ' ').trim()
    const cleanCapacity = Math.max(1, Math.min(20, Math.round(Number(payload.capacity) || 4)))
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 90))
      const targetBranchId = getActiveMockBranchScope() ?? 1
      const branch = getMockBranchesSnapshot().find((b) => b.id === targetBranchId)
      if (
        memoryTables.some(
          (t) => (t.branch_id ?? 1) === targetBranchId && t.table_number.toLowerCase() === cleanNumber.toLowerCase(),
        )
      ) {
        throw new Error('That table label already exists on the floor plan.')
      }
      const nextId = Math.max(...memoryTables.map((t) => t.id), 0) + 1
      const created: DiningTable = {
        id: nextId,
        branch_id: targetBranchId,
        branch: branch ? ({ id: branch.id, name: branch.name, code: branch.code } satisfies BranchSummary) : null,
        table_number: cleanNumber,
        capacity: cleanCapacity,
        status: 'available',
        active_order_id: null,
        active_order_ref: null,
      }
      memoryTables.push(created)
      return JSON.parse(JSON.stringify(created))
    }
    const res = await api.post('/tables', {
      table_number: cleanNumber,
      capacity: cleanCapacity,
    })
    return normalizeTable(res.data, memoryTables.length)
  },

  async updateTable(
    tableId: number,
    payload: { table_number: string; capacity: number },
  ): Promise<DiningTable> {
    const cleanNumber = payload.table_number.replace(/\s+/g, ' ').trim()
    const cleanCapacity = Math.max(1, Math.min(20, Math.round(Number(payload.capacity) || 4)))
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 90))
      if (
        memoryTables.some(
          (t) => t.id !== tableId && t.table_number.toLowerCase() === cleanNumber.toLowerCase(),
        )
      ) {
        throw new Error('That table label already exists on the floor plan.')
      }
      const table = memoryTables.find((t) => t.id === tableId)
      if (!table) throw new Error('Dining table not found.')
      table.table_number = cleanNumber
      table.capacity = cleanCapacity
      return JSON.parse(JSON.stringify(table))
    }
    const res = await api.put(`/tables/${tableId}`, {
      table_number: cleanNumber,
      capacity: cleanCapacity,
    })
    return normalizeTable(res.data, tableId - 1)
  },

  async deleteTable(tableId: number): Promise<void> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 90))
      const table = memoryTables.find((t) => t.id === tableId)
      if (!table) throw new Error('Dining table not found.')
      if (table.status === 'occupied') {
        throw new Error('Cannot remove an occupied table. Clear active guests first.')
      }
      memoryTables = memoryTables.filter((t) => t.id !== tableId)
      return
    }
    await api.delete(`/tables/${tableId}`)
  },
}
