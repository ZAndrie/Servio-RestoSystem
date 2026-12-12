import type { DiscountType } from '@/types'

export interface ComputedPricing {
  subtotal: number
  discount_type: DiscountType
  discount_amount: number
  vat_amount: number
  service_charge: number
  total: number
}

const VAT_RATE = 0.12
const STATUTORY_DISCOUNT_RATE = 0.2

/**
 * Mirrors server-side Philippine BIR 12% VAT-inclusive pricing (and store tax/service charge settings) in exact centavos.
 * Note: Authoritative totals are always computed and persisted by Laravel.
 */
export function computeBirPricing(
  subtotalInput: number,
  discountType: DiscountType = 'none',
  promoDiscountInput?: number | null,
  options?: {
    vatEnabled?: boolean
    serviceChargeRate?: number
    isDineIn?: boolean
  },
): ComputedPricing {
  const vatEnabled = options?.vatEnabled ?? true
  const scRate = options?.isDineIn ? Math.max(0, Number(options?.serviceChargeRate ?? 0)) : 0
  const subtotalCents = Math.max(0, Math.round((Number(subtotalInput) || 0) * 100))

  let discountCents = 0
  let vatCents = 0
  let netFoodCents = subtotalCents

  if (discountType === 'senior' || discountType === 'pwd') {
    const vatExemptCents = vatEnabled
      ? Math.round(subtotalCents / (1 + VAT_RATE))
      : subtotalCents
    discountCents = Math.round(vatExemptCents * STATUTORY_DISCOUNT_RATE)
    vatCents = 0
    netFoodCents = Math.max(0, vatExemptCents - discountCents)
  } else if (discountType === 'promo') {
    const requestedCents = Math.max(0, Math.round((Number(promoDiscountInput) || 0) * 100))
    discountCents = Math.min(subtotalCents, requestedCents)
    netFoodCents = Math.max(0, subtotalCents - discountCents)
    const netOfVatCents = vatEnabled ? Math.round(netFoodCents / (1 + VAT_RATE)) : netFoodCents
    vatCents = vatEnabled ? Math.max(0, netFoodCents - netOfVatCents) : 0
  } else {
    const netOfVatCents = vatEnabled ? Math.round(netFoodCents / (1 + VAT_RATE)) : netFoodCents
    vatCents = vatEnabled ? Math.max(0, netFoodCents - netOfVatCents) : 0
  }

  const serviceChargeCents = scRate > 0 ? Math.round(netFoodCents * (scRate / 100)) : 0
  const totalCents = netFoodCents + serviceChargeCents

  return {
    subtotal: Number((subtotalCents / 100).toFixed(2)),
    discount_type: discountType,
    discount_amount: Number((discountCents / 100).toFixed(2)),
    vat_amount: Number((vatCents / 100).toFixed(2)),
    service_charge: Number((serviceChargeCents / 100).toFixed(2)),
    total: Number((totalCents / 100).toFixed(2)),
  }
}

export function formatDiscountLabel(type?: DiscountType | null): string {
  switch (type) {
    case 'senior':
      return 'Senior Citizen (20% VAT-exempt)'
    case 'pwd':
      return 'PWD (20% VAT-exempt)'
    case 'promo':
      return 'Promo Discount'
    default:
      return 'No Discount'
  }
}
