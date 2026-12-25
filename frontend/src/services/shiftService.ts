import { api, USE_MOCK, getActiveBranchHeader } from './api'
import { getMockBranchesSnapshot } from './branchService'
import { getManilaDateISO } from '@/utils/format'
import type { ShiftCloseout, ShiftCloseoutResponse } from '@/types'

let mockCloseouts: ShiftCloseout[] = []
let nextCloseoutId = 1

function normalizeCloseout(raw: ShiftCloseout): ShiftCloseout {
  return {
    ...raw,
    id: Number(raw.id),
    opening_float: Number(raw.opening_float ?? 0),
    expected_cash: Number(raw.expected_cash ?? 0),
    actual_cash: Number(raw.actual_cash ?? 0),
    cash_variance: Number(raw.cash_variance ?? 0),
    expected_gcash: Number(raw.expected_gcash ?? 0),
    expected_card: Number(raw.expected_card ?? 0),
    gross_sales: Number(raw.gross_sales ?? 0),
    discounts_total: Number(raw.discounts_total ?? 0),
    refunds_total: Number(raw.refunds_total ?? 0),
    net_sales: Number(raw.net_sales ?? 0),
    order_count: Number(raw.order_count ?? 0),
  }
}

export interface CreateShiftCloseoutPayload {
  shift_date?: string
  opening_float: number
  actual_cash: number
  notes?: string | null
  idempotencyKey?: string
}

export async function getShiftCloseouts(shiftDate?: string): Promise<ShiftCloseoutResponse> {
  if (USE_MOCK) {
    const date = shiftDate || getManilaDateISO()
    const hdr = getActiveBranchHeader()
    const branchScope = hdr && hdr !== 'all' ? Number(hdr) : null
    const filtered = branchScope
      ? mockCloseouts.filter((c) => (c.branch_id ?? 1) === branchScope)
      : mockCloseouts
    return {
      branch_id: branchScope,
      today_summary: {
        shift_date: date,
        expected_cash: 0,
        expected_gcash: 0,
        expected_card: 0,
        gross_sales: 0,
        discounts_total: 0,
        refunds_total: 0,
        net_sales: 0,
        order_count: 0,
      },
      closeouts: filtered.map((c) => ({ ...c })),
    }
  }

  const { data } = await api.get<ShiftCloseoutResponse>('/shift-closeouts', {
    params: shiftDate ? { shift_date: shiftDate } : undefined,
  })

  return {
    today_summary: {
      shift_date: data.today_summary.shift_date,
      expected_cash: Number(data.today_summary.expected_cash ?? 0),
      expected_gcash: Number(data.today_summary.expected_gcash ?? 0),
      expected_card: Number(data.today_summary.expected_card ?? 0),
      gross_sales: Number(data.today_summary.gross_sales ?? 0),
      discounts_total: Number(data.today_summary.discounts_total ?? 0),
      refunds_total: Number(data.today_summary.refunds_total ?? 0),
      net_sales: Number(data.today_summary.net_sales ?? 0),
      order_count: Number(data.today_summary.order_count ?? 0),
    },
    closeouts: data.closeouts.map(normalizeCloseout),
  }
}

export async function createShiftCloseout(payload: CreateShiftCloseoutPayload): Promise<ShiftCloseout> {
  if (USE_MOCK) {
    const date = payload.shift_date || getManilaDateISO()
    const hdr = getActiveBranchHeader()
    const branchId = hdr && hdr !== 'all' ? Number(hdr) : 1
    const branch = getMockBranchesSnapshot().find((b) => b.id === branchId)
    const entry: ShiftCloseout = {
      id: nextCloseoutId++,
      branch_id: branchId,
      branch: branch ? { id: branch.id, name: branch.name, code: branch.code } : null,
      shift_date: date,
      closed_by: 1,
      closed_by_user: { id: 1, name: 'Admin', email: 'admin@servio.local', role: 'admin' },
      opening_float: payload.opening_float,
      expected_cash: 0,
      actual_cash: payload.actual_cash,
      cash_variance: payload.actual_cash - payload.opening_float,
      expected_gcash: 0,
      expected_card: 0,
      gross_sales: 0,
      discounts_total: 0,
      refunds_total: 0,
      net_sales: 0,
      order_count: 0,
      notes: payload.notes ?? null,
      closed_at: new Date().toISOString(),
    }
    mockCloseouts.unshift(entry)
    return { ...entry }
  }

  const { idempotencyKey, ...body } = payload
  const resolvedKey =
    idempotencyKey ||
    (typeof crypto !== 'undefined' && crypto.randomUUID
      ? crypto.randomUUID()
      : `shift-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`)

  const { data } = await api.post<ShiftCloseout>('/shift-closeouts', body, {
    headers: {
      'Idempotency-Key': resolvedKey,
    },
  })
  return normalizeCloseout(data)
}
