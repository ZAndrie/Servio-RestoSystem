import api, { USE_MOCK, getActiveBranchHeader } from './api'
import { getMockBranchesSnapshot } from './branchService'
import { getMockOrdersSnapshot, normalizeOrder } from './orderService'
import { getMockTablesSnapshot } from './tableService'
import { getManilaDateISO } from '@/utils/format'
import type {
  AuditReport,
  BranchDashboardMetric,
  DashboardSummary,
  Order,
  ReportInsights,
  SalesReport,
} from '@/types'

const toNum = (val: unknown, fallback = 0): number => {
  const n = Number(val)
  return Number.isFinite(n) ? n : fallback
}

function getMockBranchScope(): number | null {
  const hdr = getActiveBranchHeader()
  if (!hdr || hdr === 'all') return null
  const n = Number(hdr)
  return Number.isInteger(n) && n > 0 ? n : null
}

export const reportService = {
  async getDashboard(): Promise<DashboardSummary> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 60))
      const today = getManilaDateISO()
      const branchScope = getMockBranchScope()
      const allOrdersAll = getMockOrdersSnapshot()
      const allOrders = branchScope !== null
        ? allOrdersAll.filter((o) => (o.branch_id ?? 1) === branchScope)
        : allOrdersAll

      const paidTodayOrders = allOrders.filter(
        (o) =>
          o.payment_status === 'paid' &&
          o.status !== 'cancelled' &&
          getManilaDateISO(new Date(o.paid_at || o.created_at)) === today,
      )
      const unpaidOrders = allOrders.filter(
        (o) => o.payment_status !== 'paid' && o.status !== 'cancelled',
      )
      const activePaid = allOrders.filter(
        (o) =>
          o.payment_status === 'paid' &&
          ['pending', 'preparing', 'ready', 'served'].includes(o.status),
      )

      const countStatus = (status: Order['status']) =>
        activePaid.filter((o) => o.status === status).length

      const allTables = getMockTablesSnapshot()
      const scopedTables = branchScope !== null
        ? allTables.filter((t) => (t.branch_id ?? 1) === branchScope)
        : allTables
      const occupiedCount = scopedTables.filter((t) => t.status === 'occupied').length

      const mockBranches = getMockBranchesSnapshot()
      const branchBreakdown: BranchDashboardMetric[] =
        branchScope === null && mockBranches.length > 1
          ? mockBranches.map((b) => {
              const bOrders = allOrdersAll.filter((o) => (o.branch_id ?? 1) === b.id)
              const bPaidToday = bOrders.filter(
                (o) =>
                  o.payment_status === 'paid' &&
                  o.status !== 'cancelled' &&
                  getManilaDateISO(new Date(o.paid_at || o.created_at)) === today,
              )
              const bActive = bOrders.filter((o) =>
                ['pending', 'preparing', 'ready', 'served'].includes(o.status),
              )
              return {
                branch_id: b.id,
                name: b.name,
                code: b.code,
                is_active: b.is_active,
                today_sales: Number(bPaidToday.reduce((s, o) => s + o.total, 0).toFixed(2)),
                paid_orders_today: bPaidToday.length,
                active_orders_count: bActive.length,
              }
            })
          : []

      return {
        branch_id: branchScope,
        date: today,
        timezone: 'Asia/Manila',
        today_sales: Number(paidTodayOrders.reduce((s, o) => s + o.total, 0).toFixed(2)),
        paid_orders_today: paidTodayOrders.length,
        unpaid_orders_count: unpaidOrders.length,
        active_orders_count: unpaidOrders.length + activePaid.length,
        orders_by_status: {
          unpaid: unpaidOrders.length,
          pending: countStatus('pending'),
          preparing: countStatus('preparing'),
          ready: countStatus('ready'),
          served: countStatus('served'),
          paid_today: paidTodayOrders.length,
        },
        tables: {
          total: scopedTables.length,
          available: scopedTables.length - occupiedCount,
          occupied: occupiedCount,
        },
        recent_orders: allOrders.slice(0, 10),
        branch_breakdown: branchBreakdown,
      }
    }

    const res = await api.get('/dashboard')
    const raw = res.data as Record<string, unknown>
    const statusMap = (raw.orders_by_status as Record<string, unknown>) ?? {}
    const tablesMap = (raw.tables as Record<string, unknown>) ?? {}
    const recentRaw = Array.isArray(raw.recent_orders) ? raw.recent_orders : []
    const breakdownRaw = Array.isArray(raw.branch_breakdown)
      ? (raw.branch_breakdown as Record<string, unknown>[])
      : []

    return {
      branch_id: raw.branch_id != null ? Number(raw.branch_id) : null,
      date: String(raw.date ?? getManilaDateISO()),
      timezone: String(raw.timezone ?? 'Asia/Manila'),
      today_sales: toNum(raw.today_sales),
      paid_orders_today: toNum(raw.paid_orders_today),
      unpaid_orders_count: toNum(raw.unpaid_orders_count),
      active_orders_count: toNum(raw.active_orders_count),
      orders_by_status: {
        unpaid: toNum(statusMap.unpaid),
        pending: toNum(statusMap.pending),
        preparing: toNum(statusMap.preparing),
        ready: toNum(statusMap.ready),
        served: toNum(statusMap.served),
        paid_today: toNum(statusMap.paid_today),
      },
      tables: {
        total: toNum(tablesMap.total),
        available: toNum(tablesMap.available),
        occupied: toNum(tablesMap.occupied),
      },
      recent_orders: recentRaw.map((row) => normalizeOrder(row)),
      branch_breakdown: breakdownRaw.map((b) => ({
        branch_id: toNum(b.branch_id),
        name: String(b.name ?? 'Branch'),
        code: String(b.code ?? ''),
        is_active: b.is_active !== false,
        today_sales: toNum(b.today_sales),
        paid_orders_today: toNum(b.paid_orders_today),
        active_orders_count: toNum(b.active_orders_count),
      })),
    }
  },

  async getSalesReport(startDate: string, endDate: string): Promise<SalesReport> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 80))
      const branchScope = getMockBranchScope()
      const allOrdersSnapshot = getMockOrdersSnapshot()
      const allOrders = branchScope !== null
        ? allOrdersSnapshot.filter((o) => (o.branch_id ?? 1) === branchScope)
        : allOrdersSnapshot

      const paidInRange = allOrders.filter((o) => {
        if (o.payment_status !== 'paid' || o.status === 'cancelled') return false
        const iso = getManilaDateISO(new Date(o.paid_at || o.created_at))
        return iso >= startDate && iso <= endDate
      })

      const cancelledCount = allOrders.filter((o) => {
        if (o.status !== 'cancelled') return false
        const iso = getManilaDateISO(new Date(o.cancelled_at || o.updated_at || o.created_at))
        return iso >= startDate && iso <= endDate
      }).length

      const byMethod = {
        cash: { count: 0, total: 0 },
        gcash: { count: 0, total: 0 },
        card: { count: 0, total: 0 },
      }
      const byType = {
        dine_in: { count: 0, total: 0 },
        takeout: { count: 0, total: 0 },
      }
      const buckets = new Map<
        string,
        { date: string; order_count: number; total_sales: number; discounts_total: number; refunds_total: number }
      >()

      // Build day buckets
      const cursor = new Date(`${startDate}T00:00:00+08:00`)
      const endObj = new Date(`${endDate}T00:00:00+08:00`)
      while (cursor <= endObj) {
        const key = getManilaDateISO(cursor)
        buckets.set(key, {
          date: key,
          order_count: 0,
          total_sales: 0,
          discounts_total: 0,
          refunds_total: 0,
        })
        cursor.setDate(cursor.getDate() + 1)
      }

      let subtotalTotal = 0
      let serviceChargeTotal = 0
      let vatTotal = 0
      let totalSales = 0
      let discountsTotal = 0
      let refundsTotal = 0
      let cancellationRefundsTotal = 0
      const itemMap = new Map<
        number,
        { menu_item_id: number; name: string; quantity_sold: number; revenue: number }
      >()

      for (const o of paidInRange) {
        subtotalTotal += o.subtotal ?? o.total
        serviceChargeTotal += o.service_charge ?? 0
        vatTotal += o.vat_amount ?? 0
        totalSales += o.total
        discountsTotal += o.discount_amount ?? 0
        const day = getManilaDateISO(new Date(o.paid_at || o.created_at))
        const bucket = buckets.get(day)
        if (bucket) {
          bucket.order_count += 1
          bucket.total_sales = Number((bucket.total_sales + o.total).toFixed(2))
          bucket.discounts_total = Number((bucket.discounts_total + (o.discount_amount ?? 0)).toFixed(2))
        }

        const tKey = o.order_type === 'takeout' ? 'takeout' : 'dine_in'
        byType[tKey].count += 1
        byType[tKey].total = Number((byType[tKey].total + o.total).toFixed(2))

        const charges = (o.payments ?? []).filter((p) => p.type === 'charge')
        if (charges.length > 0) {
          const seen = new Set<string>()
          for (const leg of charges) {
            byMethod[leg.payment_method].total = Number(
              (byMethod[leg.payment_method].total + leg.amount).toFixed(2),
            )
            if (!seen.has(leg.payment_method)) {
              byMethod[leg.payment_method].count += 1
              seen.add(leg.payment_method)
            }
          }
        } else if (o.payment_method) {
          byMethod[o.payment_method].count += 1
          byMethod[o.payment_method].total = Number(
            (byMethod[o.payment_method].total + o.total).toFixed(2),
          )
        }

        for (const it of o.items) {
          const current = itemMap.get(it.menu_item_id) ?? {
            menu_item_id: it.menu_item_id,
            name: it.name,
            quantity_sold: 0,
            revenue: 0,
          }
          current.quantity_sold += it.quantity
          current.revenue = Number((current.revenue + it.unit_price * it.quantity).toFixed(2))
          itemMap.set(it.menu_item_id, current)
        }
      }

      // Only subtract refunds on non-cancelled orders from total_sales to prevent double-deduction
      for (const o of allOrders) {
        for (const p of o.payments ?? []) {
          if (p.type !== 'refund') continue
          const rDay = getManilaDateISO(new Date(p.paid_at))
          if (rDay >= startDate && rDay <= endDate) {
            if (o.status === 'cancelled') {
              cancellationRefundsTotal = Number((cancellationRefundsTotal + p.amount).toFixed(2))
              continue
            }
            refundsTotal = Number((refundsTotal + p.amount).toFixed(2))
            const bucket = buckets.get(rDay)
            if (bucket) {
              bucket.refunds_total = Number((bucket.refunds_total + p.amount).toFixed(2))
            }
          }
        }
      }

      const itemsSold = Array.from(itemMap.values()).sort(
        (a, b) => b.quantity_sold - a.quantity_sold || b.revenue - a.revenue,
      )

      return {
        date: startDate === endDate ? startDate : null,
        start_date: startDate,
        end_date: endDate,
        timezone: 'Asia/Manila',
        summary: {
          subtotal_total: Number(subtotalTotal.toFixed(2)),
          service_charge_total: Number(serviceChargeTotal.toFixed(2)),
          vat_total: Number(vatTotal.toFixed(2)),
          total_sales: Number(totalSales.toFixed(2)),
          discounts_total: Number(discountsTotal.toFixed(2)),
          refunds_total: Number(refundsTotal.toFixed(2)),
          cancellation_refunds_total: Number(cancellationRefundsTotal.toFixed(2)),
          order_count: paidInRange.length,
          average_order_value:
            paidInRange.length > 0 ? Number((totalSales / paidInRange.length).toFixed(2)) : 0,
          cancelled_orders_count: cancelledCount,
          by_payment_method: byMethod,
          by_order_type: byType,
        },
        daily_breakdown: Array.from(buckets.values()),
        items_sold: itemsSold,
        orders: paidInRange,
      }
    }

    const res = await api.get('/reports/sales', {
      params: { start_date: startDate, end_date: endDate },
    })
    const raw = res.data as Record<string, unknown>
    const summary = (raw.summary as Record<string, unknown>) ?? {}
    const methodRaw = (summary.by_payment_method as Record<string, Record<string, unknown>>) ?? {}
    const typeRaw = (summary.by_order_type as Record<string, Record<string, unknown>>) ?? {}
    const dailyRaw = Array.isArray(raw.daily_breakdown)
      ? (raw.daily_breakdown as Record<string, unknown>[])
      : []
    const itemsRaw = Array.isArray(raw.items_sold)
      ? (raw.items_sold as Record<string, unknown>[])
      : []
    const ordersRaw = Array.isArray(raw.orders) ? raw.orders : []

    return {
      date: raw.date ? String(raw.date) : null,
      start_date: String(raw.start_date ?? startDate),
      end_date: String(raw.end_date ?? endDate),
      timezone: String(raw.timezone ?? 'Asia/Manila'),
      summary: {
        subtotal_total: toNum(summary.subtotal_total, toNum(summary.total_sales)),
        service_charge_total: toNum(summary.service_charge_total),
        vat_total: toNum(summary.vat_total),
        total_sales: toNum(summary.total_sales),
        discounts_total: toNum(summary.discounts_total),
        refunds_total: toNum(summary.refunds_total),
        cancellation_refunds_total: toNum(summary.cancellation_refunds_total),
        order_count: toNum(summary.order_count),
        average_order_value: toNum(summary.average_order_value),
        cancelled_orders_count: toNum(summary.cancelled_orders_count),
        by_payment_method: {
          cash: {
            count: toNum(methodRaw.cash?.count),
            total: toNum(methodRaw.cash?.total),
          },
          gcash: {
            count: toNum(methodRaw.gcash?.count),
            total: toNum(methodRaw.gcash?.total),
          },
          card: {
            count: toNum(methodRaw.card?.count),
            total: toNum(methodRaw.card?.total),
          },
        },
        by_order_type: {
          dine_in: {
            count: toNum(typeRaw.dine_in?.count),
            total: toNum(typeRaw.dine_in?.total),
          },
          takeout: {
            count: toNum(typeRaw.takeout?.count),
            total: toNum(typeRaw.takeout?.total),
          },
        },
      },
      daily_breakdown: dailyRaw.map((d) => ({
        date: String(d.date ?? ''),
        order_count: toNum(d.order_count),
        total_sales: toNum(d.total_sales),
        discounts_total: toNum(d.discounts_total),
        refunds_total: toNum(d.refunds_total),
      })),
      items_sold: itemsRaw.map((it) => ({
        menu_item_id: toNum(it.menu_item_id),
        name: String(it.name ?? 'Dish'),
        quantity_sold: toNum(it.quantity_sold),
        revenue: toNum(it.revenue),
      })),
      orders: ordersRaw.map((row) => normalizeOrder(row)),
    }
  },

  async getInsights(startDate: string, endDate: string): Promise<ReportInsights> {
    if (USE_MOCK) {
      return {
        range: { start_date: startDate, end_date: endDate, timezone: 'Asia/Manila' },
        hourly_breakdown: Array.from({ length: 24 }, (_, hour) => ({
          hour,
          label: `${String(hour).padStart(2, '0')}:00`,
          order_count: 0,
          total_sales: 0,
        })),
        peak_hour: null,
        kitchen_metrics: {
          sample_count: 0,
          avg_wait_seconds: 0,
          avg_prep_seconds: 0,
          avg_total_seconds: 0,
        },
        staff_breakdown: [],
      }
    }

    const res = await api.get<ReportInsights>('/reports/insights', {
      params: { start_date: startDate, end_date: endDate },
    })
    return res.data
  },

  async getAuditLogs(
    startDate: string,
    endDate: string,
    type: 'all' | 'refunds' | 'cancellations' | 'force_clears' = 'all',
  ): Promise<AuditReport> {
    if (USE_MOCK) {
      return {
        range: { start_date: startDate, end_date: endDate },
        type,
        summary: {
          total_events: 0,
          refund_count: 0,
          refund_amount: 0,
          cancellation_count: 0,
          force_clear_count: 0,
          completed_orders_count: 0,
          completed_orders_total: 0,
        },
        events: [],
        completed_orders: [],
      }
    }

    const res = await api.get<AuditReport>('/reports/audit', {
      params: { start_date: startDate, end_date: endDate, type },
    })
    return res.data
  },
}
