import { api, USE_MOCK } from './api'
import type { Promo, PromoType } from '@/types'

let mockPromos: Promo[] = []
let nextMockId = 1

function normalizePromo(raw: Promo): Promo {
  return {
    ...raw,
    id: Number(raw.id),
    value: Number(raw.value ?? 0),
    min_order_amount: Number(raw.min_order_amount ?? 0),
    is_active: Boolean(raw.is_active),
  }
}

export interface SavePromoPayload {
  name: string
  discount_type: PromoType
  value: number
  min_order_amount?: number
  is_active?: boolean
}

export async function getPromos(): Promise<Promo[]> {
  if (USE_MOCK) {
    return mockPromos.map((p) => ({ ...p }))
  }
  const { data } = await api.get<Promo[]>('/promos')
  return data.map(normalizePromo)
}

export async function createPromo(payload: SavePromoPayload): Promise<Promo> {
  if (USE_MOCK) {
    const promo: Promo = {
      id: nextMockId++,
      name: payload.name,
      discount_type: payload.discount_type,
      value: payload.value,
      min_order_amount: payload.min_order_amount ?? 0,
      is_active: payload.is_active ?? true,
    }
    mockPromos.unshift(promo)
    return { ...promo }
  }
  const { data } = await api.post<Promo>('/promos', payload)
  return normalizePromo(data)
}

export async function updatePromo(id: number, payload: Partial<SavePromoPayload>): Promise<Promo> {
  if (USE_MOCK) {
    const index = mockPromos.findIndex((p) => p.id === id)
    if (index === -1) throw new Error('Promo not found')
    const updated: Promo = { ...mockPromos[index], ...payload }
    mockPromos[index] = updated
    return { ...updated }
  }
  const { data } = await api.put<Promo>(`/promos/${id}`, payload)
  return normalizePromo(data)
}

export async function togglePromoActive(id: number): Promise<Promo> {
  if (USE_MOCK) {
    const index = mockPromos.findIndex((p) => p.id === id)
    if (index === -1) throw new Error('Promo not found')
    mockPromos[index] = { ...mockPromos[index], is_active: !mockPromos[index].is_active }
    return { ...mockPromos[index] }
  }
  const { data } = await api.patch<Promo>(`/promos/${id}/toggle`)
  return normalizePromo(data)
}

export async function deletePromo(id: number): Promise<void> {
  if (USE_MOCK) {
    mockPromos = mockPromos.filter((p) => p.id !== id)
    return
  }
  await api.delete(`/promos/${id}`)
}
