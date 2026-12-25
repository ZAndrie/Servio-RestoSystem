import api, { USE_MOCK, getActiveBranchHeader } from './api'
import { getMockBranchesSnapshot } from './branchService'
import { MOCK_ORDERS } from './mockData'
import { computeBirPricing } from '@/utils/pricing'
import { useSettingsStore } from '@/stores/settings'
import type {
  BranchSummary,
  DiscountType,
  Order,
  OrderItem,
  OrderLogsResponse,
  OrderPaymentsSummary,
  OrderStatus,
  OrderStatusLog,
  OrderType,
  PaymentEntry,
  PaymentLegInput,
  PaymentMethod,
  Role,
} from '@/types'

let memoryOrders: Order[] = JSON.parse(JSON.stringify(MOCK_ORDERS))
const memoryLogs = new Map<number, OrderStatusLog[]>()

const normalizePaymentEntry = (raw: Record<string, unknown>): PaymentEntry => {
  const procUser = raw.processed_by as Record<string, unknown> | undefined
  return {
    id: raw.id !== undefined ? Number(raw.id) : undefined,
    order_id: raw.order_id !== undefined ? Number(raw.order_id) : undefined,
    type: raw.type === 'refund' ? 'refund' : 'charge',
    payment_method: (raw.payment_method as PaymentMethod) || 'cash',
    amount: Number(raw.amount ?? 0),
    tendered_amount: Number(raw.tendered_amount ?? raw.amount ?? 0),
    change_amount: Number(raw.change_amount ?? 0),
    reference_no: raw.reference_no ? String(raw.reference_no) : null,
    notes: raw.notes ? String(raw.notes) : null,
    processed_by: procUser && typeof procUser === 'object' ? Number(procUser.id ?? 0) : raw.processed_by != null ? Number(raw.processed_by) : null,
    processed_by_user:
      procUser && typeof procUser === 'object'
        ? {
            id: Number(procUser.id ?? 0),
            name: String(procUser.name ?? 'Staff'),
            role: (procUser.role as Role) || 'cashier',
          }
        : null,
    paid_at: String(raw.paid_at || raw.created_at || new Date().toISOString()),
  }
}

const normalizeOrderItem = (raw: Record<string, unknown>): OrderItem => {
  const menuItem = raw.menu_item as Record<string, unknown> | undefined
  const unitPrice = Number(raw.unit_price ?? menuItem?.price ?? 0)
  return {
    id: raw.id !== undefined ? Number(raw.id) : undefined,
    order_id: raw.order_id !== undefined ? Number(raw.order_id) : undefined,
    menu_item_id: Number(raw.menu_item_id),
    name: String(raw.name ?? menuItem?.name ?? 'Dish'),
    unit_price: Number.isFinite(unitPrice) ? unitPrice : 0,
    quantity: Number(raw.quantity ?? 1),
    notes: raw.notes ? String(raw.notes) : '',
    image: (raw.image ?? menuItem?.image) ? String(raw.image ?? menuItem?.image) : undefined,
    artwork: (raw.artwork ?? menuItem?.artwork) as OrderItem['artwork'],
  }
}

export const normalizeOrder = (payload: unknown, stripFinancials: boolean = false): Order => {
  const container = payload as Record<string, unknown>
  const raw = (container?.order && typeof container.order === 'object'
    ? container.order
    : container) as Record<string, unknown>

  const table = raw.table as Record<string, unknown> | null | undefined
  const user = raw.user as Record<string, unknown> | undefined
  const branchRaw = raw.branch as Record<string, unknown> | null | undefined
  const rawItems = Array.isArray(raw.items) ? (raw.items as Record<string, unknown>[]) : []
  const rawPayments = Array.isArray(raw.payments) ? (raw.payments as Record<string, unknown>[]) : []
  const status = (raw.status as OrderStatus) || 'pending'
  const paymentStatus =
    raw.payment_status === 'paid' || status === 'paid' ? 'paid' : 'unpaid'

  const id = Number(raw.id)
  const orderType: OrderType = raw.order_type === 'takeout' ? 'takeout' : 'dine_in'
  const tableIdRaw = raw.table_id ?? table?.id ?? null
  const tableId = orderType === 'takeout' || tableIdRaw == null ? null : Number(tableIdRaw)
  const total = stripFinancials ? 0 : Number(raw.total ?? 0)
  const subtotal = stripFinancials ? 0 : Number(raw.subtotal ?? total)
  const changeRaw = raw.change_amount ?? raw.change ?? container?.change

  return {
    id,
    branch_id: raw.branch_id != null ? Number(raw.branch_id) : branchRaw?.id != null ? Number(branchRaw.id) : null,
    branch: branchRaw && typeof branchRaw === 'object'
      ? ({
          id: Number(branchRaw.id ?? raw.branch_id ?? 1),
          name: String(branchRaw.name ?? 'Main Branch'),
          code: String(branchRaw.code ?? 'MAIN'),
        } satisfies BranchSummary)
      : null,
    order_ref: String(raw.order_ref || `ORD-${1000 + id}`),
    order_type: orderType,
    table_id: tableId,
    table_number:
      orderType === 'takeout'
        ? 'Takeout'
        : String(raw.table_number ?? table?.table_number ?? `T-${tableId ?? ''}`),
    customer_name: raw.customer_name ? String(raw.customer_name) : null,
    user_id: stripFinancials ? 0 : Number(raw.user_id ?? user?.id ?? 0),
    server_name: stripFinancials ? '' : String(raw.server_name ?? user?.name ?? 'Staff'),
    status,
    payment_status: paymentStatus,
    subtotal,
    discount_type: stripFinancials
      ? 'none'
      : ((raw.discount_type as DiscountType | undefined) ?? 'none'),
    discount_amount: stripFinancials ? 0 : Number(raw.discount_amount ?? 0),
    vat_amount: stripFinancials ? 0 : Number(raw.vat_amount ?? 0),
    service_charge: stripFinancials
      ? null
      : raw.service_charge != null
        ? Number(raw.service_charge)
        : null,
    total,
    payment_method: stripFinancials
      ? null
      : ((raw.payment_method as PaymentMethod | null | undefined) ?? null),
    amount_paid: stripFinancials ? null : raw.amount_paid != null ? Number(raw.amount_paid) : null,
    change_amount: stripFinancials ? null : changeRaw != null ? Number(changeRaw) : null,
    payments: stripFinancials ? undefined : rawPayments.map(normalizePaymentEntry),
    cancellation_reason: stripFinancials
      ? null
      : raw.cancellation_reason
        ? String(raw.cancellation_reason)
        : null,
    cancelled_by: stripFinancials || raw.cancelled_by == null ? null : Number(raw.cancelled_by),
    cancelled_at: stripFinancials || !raw.cancelled_at ? null : String(raw.cancelled_at),
    paid_at: raw.paid_at ? String(raw.paid_at) : null,
    created_at: String(raw.created_at || new Date().toISOString()),
    updated_at: raw.updated_at ? String(raw.updated_at) : undefined,
    items: rawItems.map(normalizeOrderItem).map((it) =>
      stripFinancials ? { ...it, unit_price: 0 } : it,
    ),
  }
}

const appendMockLog = (
  orderId: number,
  fromStatus: string | null,
  toStatus: string,
  notes?: string,
) => {
  const existing = memoryLogs.get(orderId) ?? []
  existing.push({
    id: existing.length + 1,
    order_id: orderId,
    from_status: fromStatus,
    to_status: toStatus,
    notes: notes || null,
    changed_at: new Date().toISOString(),
  })
  memoryLogs.set(orderId, existing)
}

export function getMockOrdersSnapshot(): Order[] {
  return JSON.parse(JSON.stringify(memoryOrders))
}

export interface CreateOrderPayload {
  orderType?: OrderType
  tableId: number | null
  tableNumber: string
  customerName?: string | null
  items: OrderItem[]
  serverName: string
  userId: number
  allowOccupied?: boolean
  discountType?: DiscountType
  discountAmount?: number | null
  idempotencyKey?: string
}

export const orderService = {
  async getOrders(options: {
    kitchenQueueOnly?: boolean
    activeOnly?: boolean
    date?: string
    startDate?: string
    endDate?: string
    search?: string
    orderType?: OrderType
  } = {}): Promise<Order[]> {
    const kitchenQueueOnly = Boolean(options.kitchenQueueOnly)
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 60))
      const branchHdr = getActiveBranchHeader()
      const branchScope = branchHdr && branchHdr !== 'all' ? Number(branchHdr) : null
      let rawList: Order[] = JSON.parse(JSON.stringify(memoryOrders))
      if (branchScope !== null) {
        rawList = rawList.filter((o) => (o.branch_id ?? 1) === branchScope)
      }
      if (options.orderType) {
        rawList = rawList.filter((o) => o.order_type === options.orderType)
      }
      if (options.search && !kitchenQueueOnly) {
        const needle = options.search.trim().toLowerCase()
        rawList = rawList.filter(
          (o) =>
            o.order_ref.toLowerCase().includes(needle) ||
            (o.customer_name && o.customer_name.toLowerCase().includes(needle)) ||
            o.table_number.toLowerCase().includes(needle) ||
            (o.payments ?? []).some((p) => p.reference_no?.toLowerCase().includes(needle)),
        )
      }
      if (kitchenQueueOnly) {
        return rawList
          .filter(
            (o) =>
              (o.payment_status === 'paid' || o.status === 'paid') &&
              ['pending', 'preparing', 'ready'].includes(o.status),
          )
          .map((o) => normalizeOrder(o, true))
      }
      if (options.activeOnly) {
        return rawList.filter((o) => ['pending', 'preparing', 'ready', 'served'].includes(o.status))
      }
      return rawList
    }

    const params: Record<string, string | boolean> = {}
    if (kitchenQueueOnly) {
      params.status = 'pending,preparing,ready'
      params.payment_status = 'paid'
    } else {
      if (options.activeOnly) params.active_only = true
      if (options.date) params.date = options.date
      if (options.startDate && options.endDate) {
        params.start_date = options.startDate
        params.end_date = options.endDate
      }
      if (options.search?.trim()) {
        params.search = options.search.trim()
      }
    }
    if (options.orderType) {
      params.order_type = options.orderType
    }

    const res = await api.get('/orders', {
      params: Object.keys(params).length > 0 ? params : undefined,
    })
    return Array.isArray(res.data)
      ? res.data.map((row) => normalizeOrder(row, kitchenQueueOnly))
      : []
  },

  // Pay-First, Dine-After: Order starts as 'unpaid'; Kitchen receives it once payment is confirmed
  async createOrder(payload: CreateOrderPayload): Promise<Order> {
    const orderType: OrderType = payload.orderType === 'takeout' ? 'takeout' : 'dine_in'
    const discountType: DiscountType = payload.discountType ?? 'none'

    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 240))
      const orderId = Math.max(...memoryOrders.map((o) => o.id), 200) + 1
      const orderRef = `ORD-${1000 + orderId}`
      const rawSubtotal = payload.items.reduce(
        (sum, item) => sum + item.unit_price * item.quantity,
        0,
      )
      const settingsStore = useSettingsStore()
      const pricing = computeBirPricing(rawSubtotal, discountType, payload.discountAmount, {
        vatEnabled: settingsStore.vatEnabled,
        serviceChargeRate: settingsStore.serviceChargeRate,
        isDineIn: orderType === 'dine_in',
      })

      const branchHdr = getActiveBranchHeader()
      const targetBranchId = branchHdr && branchHdr !== 'all' ? Number(branchHdr) : 1
      const branchObj = getMockBranchesSnapshot().find((b) => b.id === targetBranchId)

      const newOrder: Order = {
        id: orderId,
        branch_id: targetBranchId,
        branch: branchObj ? { id: branchObj.id, name: branchObj.name, code: branchObj.code } : null,
        order_ref: orderRef,
        order_type: orderType,
        table_id: orderType === 'takeout' ? null : payload.tableId,
        table_number: orderType === 'takeout' ? 'Takeout' : payload.tableNumber,
        customer_name: payload.customerName?.trim() || null,
        user_id: payload.userId,
        server_name: payload.serverName,
        status: 'pending',
        payment_status: 'unpaid',
        subtotal: pricing.subtotal,
        discount_type: pricing.discount_type,
        discount_amount: pricing.discount_amount,
        vat_amount: pricing.vat_amount,
        service_charge: pricing.service_charge,
        total: pricing.total,
        created_at: new Date().toISOString(),
        items: JSON.parse(JSON.stringify(payload.items)),
      }

      memoryOrders.unshift(newOrder)
      appendMockLog(orderId, null, 'pending', `Order created (${orderType})`)
      return JSON.parse(JSON.stringify(newOrder))
    }

    const generatedKey =
      payload.idempotencyKey ||
      (typeof crypto !== 'undefined' && crypto.randomUUID
        ? crypto.randomUUID()
        : `ord-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`)

    const body: Record<string, unknown> = {
      order_type: orderType,
      allow_occupied: Boolean(payload.allowOccupied),
      discount_type: discountType,
      items: payload.items.map((i) => ({
        menu_item_id: i.menu_item_id,
        quantity: i.quantity,
        notes: i.notes || undefined,
      })),
    }

    if (orderType === 'dine_in') {
      body.table_id = payload.tableId
    }
    if (payload.customerName?.trim()) {
      body.customer_name = payload.customerName.trim()
    }
    if (discountType === 'promo' && payload.discountAmount != null) {
      body.discount_amount = payload.discountAmount
    }

    const res = await api.post('/orders', body, {
      headers: {
        'Idempotency-Key': generatedKey,
      },
    })
    return normalizeOrder(res.data)
  },

  // Lookup a specific order by its printed Reference Number (e.g. "ORD-1001" or "1001")
  async getOrderByReference(orderRef: string): Promise<Order> {
    const clean = orderRef.trim()
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 120))
      const normalized = clean.replace(/^#/, '').replace(/\s+/g, '').toUpperCase()
      const targetRef = /^\d+$/.test(normalized)
        ? `ORD-${normalized}`
        : /^ORD\d+$/.test(normalized)
          ? `ORD-${normalized.slice(3)}`
          : normalized
      const found = memoryOrders.find((o) => o.order_ref.toUpperCase() === targetRef)
      if (!found) {
        throw new Error(`No order found with reference number ${targetRef || clean}.`)
      }
      return JSON.parse(JSON.stringify(found))
    }

    const res = await api.get(`/orders/reference/${encodeURIComponent(clean)}`)
    return normalizeOrder(res.data)
  },

  // Edit / override an unpaid order's line items, service type/table, or discount at checkout
  async updateUnpaidOrderItems(
    orderId: number,
    items: OrderItem[],
    discountType?: DiscountType,
    discountAmount?: number | null,
    overrideOptions?: {
      orderType?: OrderType
      tableId?: number | null
      customerName?: string | null
      overrideReason?: string
    },
  ): Promise<Order> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 180))
      const order = memoryOrders.find((o) => o.id === orderId)
      if (!order) throw new Error('Order not found')
      if (order.payment_status === 'paid') {
        throw new Error('Paid orders cannot be edited. Cancel/refund or create a new order instead.')
      }
      if (overrideOptions?.orderType) {
        order.order_type = overrideOptions.orderType
      }
      if (overrideOptions?.orderType === 'takeout') {
        order.table_id = null
        order.table_number = 'Takeout'
      } else if (overrideOptions?.tableId !== undefined) {
        order.table_id = overrideOptions.tableId
      }
      if (overrideOptions?.customerName !== undefined) {
        order.customer_name = overrideOptions.customerName
      }
      order.items = JSON.parse(JSON.stringify(items))
      const rawSubtotal = order.items.reduce((sum, i) => sum + i.unit_price * i.quantity, 0)
      const nextDiscountType = discountType ?? order.discount_type ?? 'none'
      const settingsStore = useSettingsStore()
      const pricing = computeBirPricing(
        rawSubtotal,
        nextDiscountType,
        discountAmount !== undefined ? discountAmount : order.discount_amount,
        {
          vatEnabled: settingsStore.vatEnabled,
          serviceChargeRate: settingsStore.serviceChargeRate,
          isDineIn: order.order_type === 'dine_in',
        },
      )
      order.subtotal = pricing.subtotal
      order.discount_type = pricing.discount_type
      order.discount_amount = pricing.discount_amount
      order.vat_amount = pricing.vat_amount
      order.service_charge = pricing.service_charge
      order.total = pricing.total
      order.updated_at = new Date().toISOString()
      return JSON.parse(JSON.stringify(order))
    }

    const body: Record<string, unknown> = {
      items: items.map((i) => ({
        menu_item_id: i.menu_item_id,
        quantity: i.quantity,
        notes: i.notes || undefined,
      })),
    }
    if (discountType) {
      body.discount_type = discountType
      if (discountType === 'promo' && discountAmount != null) {
        body.discount_amount = discountAmount
      }
    }
    if (overrideOptions?.orderType) {
      body.order_type = overrideOptions.orderType
    }
    if (overrideOptions?.tableId !== undefined) {
      body.table_id = overrideOptions.tableId
    }
    if (overrideOptions?.customerName !== undefined) {
      body.customer_name = overrideOptions.customerName
    }
    if (overrideOptions?.overrideReason) {
      body.override_reason = overrideOptions.overrideReason
    }

    const res = await api.put(`/orders/${orderId}/items`, body)
    return normalizeOrder(res.data)
  },

  async updateStatus(orderId: number, status: OrderStatus): Promise<Order> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 80))
      const order = memoryOrders.find((o) => o.id === orderId)
      if (!order) throw new Error('Order not found')
      const prev = order.status
      order.status = status
      order.updated_at = new Date().toISOString()
      appendMockLog(orderId, prev, status)
      return JSON.parse(JSON.stringify(order))
    }

    const res = await api.patch(`/orders/${orderId}/status`, { status })
    return normalizeOrder(res.data)
  },

  async cancelOrder(orderId: number, reason: string, cancelledByUserId: number): Promise<Order> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 150))
      const order = memoryOrders.find((o) => o.id === orderId)
      if (!order) throw new Error('Order not found')
      const prev = order.status
      const now = new Date().toISOString()
      order.status = 'cancelled'
      order.cancellation_reason = reason
      order.cancelled_by = cancelledByUserId
      order.cancelled_at = now
      order.updated_at = now

      if (order.payment_status === 'paid') {
        const payments = order.payments ?? []
        const charged = payments
          .filter((p) => p.type === 'charge')
          .reduce((s, p) => s + p.amount, 0) || order.total
        const refunded = payments
          .filter((p) => p.type === 'refund')
          .reduce((s, p) => s + p.amount, 0)
        const remaining = Math.max(0, Number((charged - refunded).toFixed(2)))
        if (remaining > 0) {
          payments.push({
            id: payments.length + 1,
            order_id: order.id,
            type: 'refund',
            payment_method: order.payment_method || 'cash',
            amount: remaining,
            tendered_amount: remaining,
            change_amount: 0,
            notes: reason,
            processed_by: cancelledByUserId,
            paid_at: now,
          })
          order.payments = payments
        }
      }

      appendMockLog(orderId, prev, 'cancelled', reason)
      return JSON.parse(JSON.stringify(order))
    }

    // Server derives cancelled_by strictly from the authenticated Sanctum token user
    const res = await api.post(`/orders/${orderId}/cancel`, {
      reason,
    })
    return normalizeOrder(res.data)
  },

  // Pay-First, Dine-After: Single or split tender settlement
  async settlePayment(orderId: number, legs: PaymentLegInput[]): Promise<Order> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 400))
      const order = memoryOrders.find((o) => o.id === orderId)
      if (!order) throw new Error('Order not found')

      const totalCents = Math.round(order.total * 100)
      const tenderedCents = legs.reduce((s, l) => s + Math.round(l.amount_paid * 100), 0)
      if (tenderedCents < totalCents) {
        throw new Error('Amount received is less than the order total.')
      }

      const now = new Date().toISOString()
      let remaining = totalCents
      const createdPayments: PaymentEntry[] = []
      const sortedLegs = [
        ...legs.filter((l) => l.payment_method !== 'cash'),
        ...legs.filter((l) => l.payment_method === 'cash'),
      ]

      sortedLegs.forEach((leg, idx) => {
        const legCents = Math.round(leg.amount_paid * 100)
        const appliedCents = Math.min(legCents, remaining)
        remaining -= appliedCents
        createdPayments.push({
          id: idx + 1,
          order_id: order.id,
          type: 'charge',
          payment_method: leg.payment_method,
          amount: Number((appliedCents / 100).toFixed(2)),
          tendered_amount: Number((legCents / 100).toFixed(2)),
          change_amount: Number(((legCents - appliedCents) / 100).toFixed(2)),
          reference_no: leg.reference_no || null,
          notes: leg.notes || null,
          paid_at: now,
        })
      })

      order.payment_status = 'paid'
      order.status = 'pending' // Released to Kitchen Board to cook!
      order.payment_method = legs[0]?.payment_method ?? 'cash'
      order.amount_paid = Number((tenderedCents / 100).toFixed(2))
      order.change_amount = Math.max(0, Number(((tenderedCents - totalCents) / 100).toFixed(2)))
      order.paid_at = now
      order.payments = createdPayments
      appendMockLog(orderId, 'pending', 'pending', `Payment settled`)
      return JSON.parse(JSON.stringify(order))
    }

    if (legs.length === 1) {
      const leg = legs[0]!
      const res = await api.post(`/orders/${orderId}/pay`, {
        payment_method: leg.payment_method,
        amount_paid: leg.amount_paid,
        ...(leg.reference_no ? { reference_no: leg.reference_no } : {}),
        ...(leg.notes ? { notes: leg.notes } : {}),
      })
      return normalizeOrder(res.data)
    }

    const res = await api.post(`/orders/${orderId}/pay`, {
      payments: legs.map((l) => ({
        payment_method: l.payment_method,
        amount_paid: l.amount_paid,
        ...(l.reference_no ? { reference_no: l.reference_no } : {}),
        ...(l.notes ? { notes: l.notes } : {}),
      })),
    })
    return normalizeOrder(res.data)
  },

  async getOrderPayments(orderId: number): Promise<OrderPaymentsSummary> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 80))
      const order = memoryOrders.find((o) => o.id === orderId)
      if (!order) throw new Error('Order not found')
      const payments =
        order.payments && order.payments.length > 0
          ? order.payments
          : order.payment_status === 'paid' && order.payment_method
            ? [
                {
                  id: 1,
                  order_id: order.id,
                  type: 'charge' as const,
                  payment_method: order.payment_method,
                  amount: order.total,
                  tendered_amount: order.amount_paid ?? order.total,
                  change_amount: order.change_amount ?? 0,
                  paid_at: order.paid_at || order.created_at,
                },
              ]
            : []
      const charged = payments.filter((p) => p.type === 'charge').reduce((s, p) => s + p.amount, 0)
      const refunded = payments.filter((p) => p.type === 'refund').reduce((s, p) => s + p.amount, 0)
      return {
        order_id: order.id,
        order_ref: order.order_ref,
        order_total: order.total,
        charged_total: Number(charged.toFixed(2)),
        refunded_total: Number(refunded.toFixed(2)),
        net_paid: Number(Math.max(0, charged - refunded).toFixed(2)),
        payments: JSON.parse(JSON.stringify(payments)),
      }
    }

    const res = await api.get(`/orders/${orderId}/payments`)
    const data = res.data as Record<string, unknown>
    const rawPayments = Array.isArray(data.payments)
      ? (data.payments as Record<string, unknown>[])
      : []
    return {
      order_id: Number(data.order_id ?? orderId),
      order_ref: String(data.order_ref ?? ''),
      order_total: Number(data.order_total ?? 0),
      charged_total: Number(data.charged_total ?? 0),
      refunded_total: Number(data.refunded_total ?? 0),
      net_paid: Number(data.net_paid ?? 0),
      payments: rawPayments.map(normalizePaymentEntry),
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
  ): Promise<PaymentEntry> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 150))
      const order = memoryOrders.find((o) => o.id === orderId)
      if (!order) throw new Error('Order not found')
      if (order.payment_status !== 'paid') throw new Error('Only paid orders can be refunded.')
      const existing = order.payments ?? [
        {
          id: 1,
          order_id: order.id,
          type: 'charge' as const,
          payment_method: order.payment_method || 'cash',
          amount: order.total,
          tendered_amount: order.amount_paid ?? order.total,
          change_amount: order.change_amount ?? 0,
          paid_at: order.paid_at || order.created_at,
        },
      ]
      const charged = existing.filter((p) => p.type === 'charge').reduce((s, p) => s + p.amount, 0)
      const refunded = existing.filter((p) => p.type === 'refund').reduce((s, p) => s + p.amount, 0)
      const refundable = Number(Math.max(0, charged - refunded).toFixed(2))
      if (payload.amount > refundable) {
        throw new Error(`Refund amount exceeds remaining balance (₱${refundable.toFixed(2)}).`)
      }
      const entry: PaymentEntry = {
        id: existing.length + 1,
        order_id: order.id,
        type: 'refund',
        payment_method: payload.payment_method,
        amount: Number(payload.amount.toFixed(2)),
        tendered_amount: Number(payload.amount.toFixed(2)),
        change_amount: 0,
        reference_no: payload.reference_no || null,
        notes: payload.reason.trim(),
        paid_at: new Date().toISOString(),
      }
      order.payments = [...existing, entry]
      appendMockLog(order.id, order.status, order.status, `Refund ₱${payload.amount.toFixed(2)}: ${payload.reason}`)
      return JSON.parse(JSON.stringify(entry))
    }

    const res = await api.post(`/orders/${orderId}/refund`, payload)
    return normalizePaymentEntry(res.data as Record<string, unknown>)
  },

  async getOrderLogs(orderId: number): Promise<OrderLogsResponse> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 70))
      const order = memoryOrders.find((o) => o.id === orderId)
      const logs = memoryLogs.get(orderId) ?? [
        {
          id: 1,
          order_id: orderId,
          from_status: null,
          to_status: 'pending',
          notes: `Order created (${order?.order_type ?? 'dine_in'})`,
          changed_at: order?.created_at || new Date().toISOString(),
        },
        ...(order?.paid_at
          ? [
              {
                id: 2,
                order_id: orderId,
                from_status: 'pending',
                to_status: 'pending',
                notes: `Payment settled (${order.payment_method ?? 'cash'})`,
                changed_at: order.paid_at,
              },
            ]
          : []),
      ]
      return {
        order_id: orderId,
        order_ref: order?.order_ref || `ORD-${1000 + orderId}`,
        metrics: {
          kitchen_wait_seconds: null,
          prep_seconds: null,
          total_cycle_seconds: null,
        },
        logs: JSON.parse(JSON.stringify(logs)),
      }
    }

    const res = await api.get(`/orders/${orderId}/logs`)
    const data = res.data as Record<string, unknown>
    const metrics = (data.metrics as Record<string, unknown>) ?? {}
    const logs = Array.isArray(data.logs) ? (data.logs as OrderStatusLog[]) : []
    return {
      order_id: Number(data.order_id ?? orderId),
      order_ref: String(data.order_ref ?? ''),
      metrics: {
        kitchen_wait_seconds:
          metrics.kitchen_wait_seconds != null ? Number(metrics.kitchen_wait_seconds) : null,
        prep_seconds: metrics.prep_seconds != null ? Number(metrics.prep_seconds) : null,
        total_cycle_seconds:
          metrics.total_cycle_seconds != null ? Number(metrics.total_cycle_seconds) : null,
      },
      logs,
    }
  },

  // Called once guests finish dining and leave the table
  async completeDiningForTable(tableId: number, force: boolean = false): Promise<Order[]> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 120))
      const updated: Order[] = []
      for (const order of memoryOrders) {
        if (
          order.table_id === tableId &&
          order.payment_status === 'paid' &&
          ['pending', 'preparing', 'ready', 'served'].includes(order.status)
        ) {
          const prev = order.status
          order.status = 'paid'
          order.updated_at = new Date().toISOString()
          appendMockLog(order.id, prev, 'paid', force ? 'Table force-cleared' : 'Table cleared after dining')
          updated.push(JSON.parse(JSON.stringify(order)))
        }
      }
      return updated
    }

    const res = await api.patch(`/tables/${tableId}/release`, { force })
    const rawOrders = Array.isArray(res.data?.orders) ? res.data.orders : []
    return rawOrders.map((row: unknown) => normalizeOrder(row))
  },
}
