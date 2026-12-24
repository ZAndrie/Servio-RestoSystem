import { defineStore } from 'pinia'
import type { DiningTable } from '@/types'
import { USE_MOCK, extractApiErrorMessage } from '@/services/api'
import { tableService } from '@/services/tableService'
import { useToastStore } from './toast'

interface TablesState {
  tables: DiningTable[]
  isLoading: boolean
  error: string | null
}

let tablesMutationEpoch = 0
let activeTableMutations = 0

export const useTablesStore = defineStore('tables', {
  state: (): TablesState => ({
    tables: [],
    isLoading: false,
    error: null,
  }),

  getters: {
    availableTables: (state) => state.tables.filter((t) => t.status === 'available'),
    occupiedTables: (state) => state.tables.filter((t) => t.status === 'occupied'),
    getTableById: (state) => (id: number) => state.tables.find((t) => t.id === id),
  },

  actions: {
    async fetchTables(silent: boolean = false) {
      if (!silent) {
        this.isLoading = true
        this.error = null
      } else if (activeTableMutations > 0) {
        return
      }
      const pollEpoch = tablesMutationEpoch
      try {
        const incoming = await tableService.getTables()
        if (silent && (activeTableMutations > 0 || pollEpoch !== tablesMutationEpoch)) {
          return
        }
        if (this.tables.length === 0) {
          this.tables = incoming
        } else {
          const incomingIds = new Set(incoming.map((t) => t.id))
          this.tables = this.tables.filter((t) => incomingIds.has(t.id))
          for (const inc of incoming) {
            const existing = this.tables.find((t) => t.id === inc.id)
            if (existing) {
              if (existing.table_number !== inc.table_number) {
                existing.table_number = inc.table_number
              }
              if (existing.status !== inc.status) existing.status = inc.status
              if (existing.capacity !== inc.capacity) existing.capacity = inc.capacity
              if (existing.active_order_id !== inc.active_order_id) {
                existing.active_order_id = inc.active_order_id
              }
              if (existing.active_order_ref !== inc.active_order_ref) {
                existing.active_order_ref = inc.active_order_ref
              }
            } else {
              this.tables.push(inc)
            }
          }
        }
      } catch (err: unknown) {
        if (!silent) {
          this.error = extractApiErrorMessage(err, 'Unable to load dining tables.')
        }
      } finally {
        if (!silent) this.isLoading = false
      }
    },

    markTableOccupiedLocally(tableId: number, orderId: number, orderRef: string) {
      tablesMutationEpoch += 1
      const table = this.tables.find((t) => t.id === tableId)
      if (table) {
        table.status = 'occupied'
        table.active_order_id = orderId
        table.active_order_ref = orderRef
      }
      if (USE_MOCK) {
        void tableService.occupyTable(tableId, orderId, orderRef)
      }
    },

    occupyTable(tableId: number, orderId: number, orderRef: string) {
      tablesMutationEpoch += 1
      activeTableMutations += 1
      const table = this.tables.find((t) => t.id === tableId)
      const prevStatus = table?.status
      if (table) {
        table.status = 'occupied'
        table.active_order_id = orderId
        table.active_order_ref = orderRef
      }
      tableService
        .occupyTable(tableId, orderId, orderRef)
        .catch((err: unknown) => {
          if (table && prevStatus) table.status = prevStatus
          const toastStore = useToastStore()
          toastStore.error(
            'Table update',
            extractApiErrorMessage(err, 'Could not save this table update right now.'),
          )
        })
        .finally(() => {
          activeTableMutations = Math.max(0, activeTableMutations - 1)
        })
    },

    markTableAvailableLocally(tableId: number) {
      tablesMutationEpoch += 1
      const table = this.tables.find((t) => t.id === tableId)
      if (table) {
        table.status = 'available'
        table.active_order_id = null
        table.active_order_ref = null
      }
    },

    async releaseTable(tableId: number, force: boolean = false) {
      tablesMutationEpoch += 1
      activeTableMutations += 1
      this.markTableAvailableLocally(tableId)
      try {
        await tableService.releaseTable(tableId, force)
      } catch {
        // Error surfaced by caller or next poll
      } finally {
        activeTableMutations = Math.max(0, activeTableMutations - 1)
      }
    },

    async createTable(payload: { table_number: string; capacity: number }): Promise<DiningTable> {
      tablesMutationEpoch += 1
      activeTableMutations += 1
      try {
        const created = await tableService.createTable(payload)
        this.tables.push(created)
        return created
      } finally {
        activeTableMutations = Math.max(0, activeTableMutations - 1)
      }
    },

    async updateTable(
      tableId: number,
      payload: { table_number: string; capacity: number },
    ): Promise<DiningTable> {
      tablesMutationEpoch += 1
      activeTableMutations += 1
      try {
        const updated = await tableService.updateTable(tableId, payload)
        const idx = this.tables.findIndex((t) => t.id === updated.id)
        if (idx !== -1) {
          this.tables[idx] = updated
        }
        return updated
      } finally {
        activeTableMutations = Math.max(0, activeTableMutations - 1)
      }
    },

    async deleteTable(tableId: number): Promise<void> {
      tablesMutationEpoch += 1
      activeTableMutations += 1
      try {
        await tableService.deleteTable(tableId)
        this.tables = this.tables.filter((t) => t.id !== tableId)
      } finally {
        activeTableMutations = Math.max(0, activeTableMutations - 1)
      }
    },
  },
})
