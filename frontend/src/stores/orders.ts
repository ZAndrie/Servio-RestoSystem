import { defineStore } from 'pinia'
import type {
  DiscountType,
  Order,
  OrderItem,
  OrderStatus,
  PaymentLegInput,
  PaymentMethod,
} from '@/types'
import { USE_MOCK, extractApiErrorMessage } from '@/services/api'
import { orderService, type CreateOrderPayload } from '@/services/orderService'
import { formatOrderTarget, getManilaDateISO } from '@/utils/format'
import { useAuthStore } from './auth'
import { useTablesStore } from './tables'
import { useToastStore } from './toast'

interface OrdersState {
  orders: Order[]
  isPolling: boolean
  pollingTimer: number | null
  pollingScope: 'active' | 'today' | 'cashier' | 'all'
  isLoading: boolean
  isSubmitting: boolean
  error: string | null
  lastPolledAt: string | null
}

const isOrderPaid = (o: Order) => o.payment_status === 'paid' || o.status === 'paid'

let visibilityHandler: (() => void) | null = null
let ordersMutationEpoch = 0
let activeOrdersMutations = 0

export const useOrdersStore = defineStore('orders', {
  state: (): OrdersState => ({
    orders: [],
    isPolling: false,
    pollingTimer: null,
    pollingScope: 'active',
    isLoading: false,
    isSubmitting: false,
    error: null,
    lastPolledAt: null,
  }),

  getters: {
    // Unpaid orders awaiting upfront payment (Pay-First rule)
    unpaidOrders: (state) =>
      state.orders.filter((o) => !isOrderPaid(o) && o.status !== 'cancelled'),

    // Active orders currently in dining/kitchen workflow (includes both unpaid awaiting payment & paid dining)
    activeOrders: (state) =>
      state.orders.filter((o) => ['pending', 'preparing', 'ready', 'served'].includes(o.status)),

    // Kitchen Display ONLY sees paid orders (Pay-First, Dine-After!)
    kdsPendingOrders: (state) =>
      state.orders.filter((o) => isOrderPaid(o) && o.status === 'pending'),
    kdsPreparingOrders: (state) =>
      state.orders.filter((o) => isOrderPaid(o) && o.status === 'preparing'),
    kdsReadyOrders: (state) =>
      state.orders.filter((o) => isOrderPaid(o) && o.status === 'ready'),
    servedOrders: (state) =>
      state.orders.filter((o) => isOrderPaid(o) && o.status === 'served'),

    // All valid paid orders (excludes cancelled orders so revenue reports stay accurate!)
    paidOrders: (state) =>
      state.orders.filter((o) => isOrderPaid(o) && o.status !== 'cancelled'),

    cancelledOrders: (state) => state.orders.filter((o) => o.status === 'cancelled'),
    getOrderById: (state) => (id: number) => state.orders.find((o) => o.id === id),

    // Active dining/unpaid order for a specific table (prioritizes unpaid first, then latest active)
    getOrderByTableId: (state) => (tableId: number) => {
      const tableActive = state.orders.filter(
        (o) =>
          o.table_id === tableId &&
          ['pending', 'preparing', 'ready', 'served'].includes(o.status),
      )
      return tableActive.find((o) => !isOrderPaid(o)) ?? tableActive[0] ?? undefined
    },

    getActiveOrdersForTable: (state) => (tableId: number | null) => {
      if (tableId == null) return []
      return state.orders.filter(
        (o) =>
          o.table_id === tableId &&
          ['pending', 'preparing', 'ready', 'served'].includes(o.status),
      )
    },

    // True when a table has paid orders still waiting/cooking/ready in the kitchen
    hasUnservedKitchenOrdersForTable: (state) => (tableId: number | null) => {
      if (tableId == null) return false
      return state.orders.some(
        (o) =>
          o.table_id === tableId &&
          isOrderPaid(o) &&
          ['pending', 'preparing', 'ready'].includes(o.status),
      )
    },
  },

  actions: {
    // Polling patches existing order objects in place without reflowing lists
    async fetchOrders(
      silent: boolean = false,
      scope?: 'active' | 'today' | 'cashier' | 'all',
    ) {
      if (!silent) {
        this.isLoading = true
        this.error = null
      } else if (activeOrdersMutations > 0) {
        return
      }

      const resolvedScope = scope ?? this.pollingScope
      const pollEpoch = ordersMutationEpoch

      try {
        const authStore = useAuthStore()
        let incoming: Order[]

        if (!authStore.isKitchen && resolvedScope === 'cashier') {
          // Load BOTH every unpaid/active order (across midnight or prior shifts) AND today's paid receipts.
          const [todayList, activeList] = await Promise.all([
            orderService.getOrders({ date: getManilaDateISO() }),
            orderService.getOrders({ activeOnly: true }),
          ])
          const seenIds = new Set(todayList.map((o) => o.id))
          incoming = [...todayList, ...activeList.filter((o) => !seenIds.has(o.id))]
        } else {
          incoming = await orderService.getOrders({
            kitchenQueueOnly: authStore.isKitchen,
            activeOnly: !authStore.isKitchen && resolvedScope === 'active',
            date: !authStore.isKitchen && resolvedScope === 'today' ? getManilaDateISO() : undefined,
          })
        }

        // Discard stale background polls if a user mutation started or is still running
        if (silent && (activeOrdersMutations > 0 || pollEpoch !== ordersMutationEpoch)) {
          return
        }

        if (this.orders.length === 0) {
          this.orders = incoming
        } else {
          const incomingIds = new Set(incoming.map((i) => i.id))
          for (const inc of incoming) {
            const existing = this.orders.find((o) => o.id === inc.id)
            if (existing) {
              if (existing.status !== inc.status) existing.status = inc.status
              if (existing.payment_status !== inc.payment_status) {
                existing.payment_status = inc.payment_status
              }
              if (existing.order_type !== inc.order_type) existing.order_type = inc.order_type
              if (existing.customer_name !== inc.customer_name) {
                existing.customer_name = inc.customer_name
              }
              if (existing.user_id !== inc.user_id) existing.user_id = inc.user_id
              if (existing.server_name !== inc.server_name) existing.server_name = inc.server_name
              if (existing.subtotal !== inc.subtotal) existing.subtotal = inc.subtotal
              if (existing.discount_type !== inc.discount_type) {
                existing.discount_type = inc.discount_type
              }
              if (existing.discount_amount !== inc.discount_amount) {
                existing.discount_amount = inc.discount_amount
              }
              if (existing.vat_amount !== inc.vat_amount) existing.vat_amount = inc.vat_amount
              if (existing.total !== inc.total) existing.total = inc.total
              if (existing.service_charge !== inc.service_charge) {
                existing.service_charge = inc.service_charge
              }
              if (existing.created_at !== inc.created_at) existing.created_at = inc.created_at
              if (existing.payment_method !== inc.payment_method) {
                existing.payment_method = inc.payment_method
              }
              if (existing.amount_paid !== inc.amount_paid) existing.amount_paid = inc.amount_paid
              if (existing.change_amount !== inc.change_amount) {
                existing.change_amount = inc.change_amount
              }
              if (existing.paid_at !== inc.paid_at) existing.paid_at = inc.paid_at
              if (existing.cancellation_reason !== inc.cancellation_reason) {
                existing.cancellation_reason = inc.cancellation_reason
              }
              if (JSON.stringify(existing.payments) !== JSON.stringify(inc.payments)) {
                existing.payments = inc.payments
              }
              if (
                existing.status !== 'paid' &&
                existing.status !== 'cancelled' &&
                JSON.stringify(existing.items) !== JSON.stringify(inc.items)
              ) {
                existing.items = inc.items
              }
            } else {
              this.orders.unshift(inc)
            }
          }
          if (this.orders.some((o) => !incomingIds.has(o.id))) {
            this.orders = this.orders.filter((o) => incomingIds.has(o.id))
          }
        }
        this.lastPolledAt = new Date().toISOString()
      } catch (err: unknown) {
        if (!silent) {
          this.error = extractApiErrorMessage(err, 'Could not load orders.')
        }
      } finally {
        if (!silent) this.isLoading = false
      }
    },

    startPolling(
      intervalMs: number = 3500,
      scope: 'active' | 'today' | 'cashier' | 'all' = 'active',
    ) {
      const scopeChanged = this.pollingScope !== scope
      this.pollingScope = scope
      if (this.isPolling) {
        if (scopeChanged) {
          void this.fetchOrders(this.orders.length > 0, scope)
        }
        return
      }
      this.isPolling = true
      const tablesStore = useTablesStore()

      const pollOnce = () => {
        if (typeof document !== 'undefined' && document.visibilityState === 'hidden') return
        const authStore = useAuthStore()
        this.fetchOrders(true, this.pollingScope)
        if (!authStore.isKitchen && tablesStore.tables.length > 0) {
          tablesStore.fetchTables(true)
        }
      }

      this.fetchOrders(this.orders.length > 0, scope)
      this.pollingTimer = window.setInterval(pollOnce, intervalMs)

      if (typeof document !== 'undefined') {
        visibilityHandler = () => {
          if (document.visibilityState === 'visible') {
            pollOnce()
          }
        }
        document.addEventListener('visibilitychange', visibilityHandler)
      }
    },

    stopPolling() {
      if (this.pollingTimer !== null) {
        clearInterval(this.pollingTimer)
        this.pollingTimer = null
      }
      if (typeof document !== 'undefined' && visibilityHandler) {
        document.removeEventListener('visibilitychange', visibilityHandler)
        visibilityHandler = null
      }
      this.isPolling = false
    },

    clearSessionData() {
      this.stopPolling()
      this.orders = []
      this.error = null
      this.lastPolledAt = null
    },

    async createOrderForPayment(payload: CreateOrderPayload): Promise<Order> {
      const toastStore = useToastStore()
      const tablesStore = useTablesStore()
      ordersMutationEpoch += 1
      activeOrdersMutations += 1
      this.isSubmitting = true

      try {
        const newOrder = await orderService.createOrder(payload)
        this.orders.unshift(newOrder)
        if (newOrder.order_type === 'dine_in' && newOrder.table_id != null) {
          tablesStore.markTableOccupiedLocally(newOrder.table_id, newOrder.id, newOrder.order_ref)
        }
        return newOrder
      } catch (err: unknown) {
        const msg = extractApiErrorMessage(err, 'Could not prepare the bill.')
        toastStore.error('Order could not be created', msg)
        throw err
      } finally {
        activeOrdersMutations = Math.max(0, activeOrdersMutations - 1)
        this.isSubmitting = false
      }
    },

    async lookupOrderByReference(orderRef: string): Promise<Order> {
      ordersMutationEpoch += 1
      const order = await orderService.getOrderByReference(orderRef)
      const existingIndex = this.orders.findIndex((o) => o.id === order.id)
      if (existingIndex !== -1) {
        Object.assign(this.orders[existingIndex]!, order)
      } else {
        this.orders.unshift(order)
      }
      return order
    },

    async updateUnpaidOrderItems(
      orderId: number,
      items: OrderItem[],
      discountType?: DiscountType,
      discountAmount?: number | null,
      overrideOptions?: {
        orderType?: 'dine_in' | 'takeout'
        tableId?: number | null
        customerName?: string | null
        overrideReason?: string
      },
    ): Promise<Order> {
      const toastStore = useToastStore()
      const tablesStore = useTablesStore()
      ordersMutationEpoch += 1
      activeOrdersMutations += 1
      this.isSubmitting = true

      try {
        const updated = await orderService.updateUnpaidOrderItems(
          orderId,
          items,
          discountType,
          discountAmount,
          overrideOptions,
        )
        const existing = this.orders.find((o) => o.id === orderId)
        if (existing) Object.assign(existing, updated)
        else this.orders.unshift(updated)
        if (overrideOptions?.orderType || overrideOptions?.tableId !== undefined) {
          void tablesStore.fetchTables(true)
        }
        toastStore.info('Order overridden', 'Updated order is ready for payment.')
        return updated
      } catch (err: unknown) {
        const msg = extractApiErrorMessage(err, 'Could not update the unpaid order.')
        toastStore.error('Update failed', msg)
        throw err
      } finally {
        activeOrdersMutations = Math.max(0, activeOrdersMutations - 1)
        this.isSubmitting = false
      }
    },

    // Optimistic status progression with rollback on failure
    async updateStatus(
      orderId: number,
      nextStatus: OrderStatus,
      simulateFailure: boolean = false,
    ): Promise<boolean> {
      const order = this.orders.find((o) => o.id === orderId)
      if (!order) return false

      ordersMutationEpoch += 1
      activeOrdersMutations += 1
      const previousStatus = order.status
      order.status = nextStatus
      const toastStore = useToastStore()

      try {
        if (simulateFailure) throw new Error('Connection dropped while updating status.')
        const saved = await orderService.updateStatus(orderId, nextStatus)
        Object.assign(order, saved)
        if (nextStatus === 'ready') {
          toastStore.success(
            `${formatOrderTarget(order)} food is ready!`,
            'Ready at the kitchen counter.',
          )
        }
        return true
      } catch (err: unknown) {
        order.status = previousStatus
        const msg = extractApiErrorMessage(err, 'Restored previous status.')
        toastStore.error('Status change could not be saved', msg)
        return false
      } finally {
        activeOrdersMutations = Math.max(0, activeOrdersMutations - 1)
      }
    },

    async cancelOrder(orderId: number, reason: string, cancelledByUserId: number): Promise<boolean> {
      const toastStore = useToastStore()
      const tablesStore = useTablesStore()
      ordersMutationEpoch += 1
      activeOrdersMutations += 1
      this.isSubmitting = true

      try {
        const cancelled = await orderService.cancelOrder(orderId, reason, cancelledByUserId)
        const existing = this.orders.find((o) => o.id === orderId)
        if (existing) {
          Object.assign(existing, cancelled)
        }
        if (cancelled.table_id != null) {
          const stillActive = this.getActiveOrdersForTable(cancelled.table_id)
          if (stillActive.length === 0) {
            tablesStore.markTableAvailableLocally(cancelled.table_id)
            if (USE_MOCK && cancelled.payment_status === 'unpaid') {
              await tablesStore.releaseTable(cancelled.table_id)
            } else if (!USE_MOCK) {
              // Server already synced table occupancy inside POST /orders/{id}/cancel
              void tablesStore.fetchTables(true)
            }
          }
        }
        toastStore.info(
          cancelled.payment_status === 'paid' ? 'Order cancelled & refunded' : 'Order cancelled',
          `${formatOrderTarget(cancelled)} updated.`,
        )
        return true
      } catch (err: unknown) {
        const msg = extractApiErrorMessage(err, 'Please try again.')
        toastStore.error('Could not cancel order', msg)
        return false
      } finally {
        activeOrdersMutations = Math.max(0, activeOrdersMutations - 1)
        this.isSubmitting = false
      }
    },

    async settlePayment(orderId: number, legs: PaymentLegInput[]): Promise<Order | null> {
      const toastStore = useToastStore()
      const tablesStore = useTablesStore()
      ordersMutationEpoch += 1
      activeOrdersMutations += 1
      this.isSubmitting = true

      try {
        const paidOrder = await orderService.settlePayment(orderId, legs)
        const existing = this.orders.find((o) => o.id === orderId)
        if (existing) {
          Object.assign(existing, paidOrder)
        } else {
          this.orders.unshift(paidOrder)
        }
        if (paidOrder.order_type === 'dine_in' && paidOrder.table_id != null) {
          tablesStore.markTableOccupiedLocally(paidOrder.table_id, paidOrder.id, paidOrder.order_ref)
        }
        toastStore.success(
          'Paid & sent to kitchen!',
          `${formatOrderTarget(paidOrder)} order is now on the Kitchen Board.`,
        )
        return paidOrder
      } catch (err: unknown) {
        const msg = extractApiErrorMessage(err, 'Please check the amount and try again.')
        toastStore.error('Payment not completed', msg)
        return null
      } finally {
        activeOrdersMutations = Math.max(0, activeOrdersMutations - 1)
        this.isSubmitting = false
      }
    },

    async refundOrder(
      orderId: number,
      payload: {
        payment_method: PaymentMethod
        amount: number
        reason: string
        reference_no?: string
      },
    ): Promise<boolean> {
      const toastStore = useToastStore()
      ordersMutationEpoch += 1
      activeOrdersMutations += 1
      this.isSubmitting = true

      try {
        const entry = await orderService.refundOrder(orderId, payload)
        const existing = this.orders.find((o) => o.id === orderId)
        if (existing) {
          existing.payments = [...(existing.payments ?? []), entry]
        }
        toastStore.success('Refund recorded', `₱${payload.amount.toFixed(2)} refunded on ${existing?.order_ref ?? 'order'}.`)
        return true
      } catch (err: unknown) {
        const msg = extractApiErrorMessage(err, 'Could not process refund.')
        toastStore.error('Refund failed', msg)
        return false
      } finally {
        activeOrdersMutations = Math.max(0, activeOrdersMutations - 1)
        this.isSubmitting = false
      }
    },

    async clearTableAfterDining(tableId: number, force: boolean = false): Promise<boolean> {
      const toastStore = useToastStore()
      const tablesStore = useTablesStore()
      ordersMutationEpoch += 1
      activeOrdersMutations += 1
      this.isSubmitting = true

      try {
        const archived = await orderService.completeDiningForTable(tableId, force)
        for (const completed of archived) {
          const existing = this.orders.find((o) => o.id === completed.id)
          if (existing) Object.assign(existing, completed)
        }
        tablesStore.markTableAvailableLocally(tableId)
        const table = tablesStore.getTableById(tableId)
        const num = table ? Number(table.table_number.replace(/\D/g, '')) : tableId
        toastStore.success(`Table ${num} is now available`, 'Ready for the next guests.')
        return true
      } catch (err: unknown) {
        const msg = extractApiErrorMessage(err, 'Please try again.')
        toastStore.error('Could not clear table', msg)
        return false
      } finally {
        activeOrdersMutations = Math.max(0, activeOrdersMutations - 1)
        this.isSubmitting = false
      }
    },
  },
})
