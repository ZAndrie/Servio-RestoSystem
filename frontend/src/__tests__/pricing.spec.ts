import { describe, expect, it } from 'vitest'
import { computeBirPricing, formatDiscountLabel } from '@/utils/pricing'

describe('computeBirPricing', () => {
  it('computes 12% VAT-inclusive totals and dine-in service charge in exact centavos', () => {
    const res = computeBirPricing(112, 'none', null, {
      vatEnabled: true,
      serviceChargeRate: 10,
      isDineIn: true,
    })

    expect(res.subtotal).toBe(112)
    expect(res.vat_amount).toBe(12)
    expect(res.discount_amount).toBe(0)
    expect(res.service_charge).toBe(11.2)
    expect(res.total).toBe(123.2)
  })

  it('excludes dine-in service charge on takeout orders and non-VAT stores', () => {
    const res = computeBirPricing(250, 'none', null, {
      vatEnabled: false,
      serviceChargeRate: 10,
      isDineIn: false,
    })

    expect(res.vat_amount).toBe(0)
    expect(res.service_charge).toBe(0)
    expect(res.total).toBe(250)
  })

  it('applies Philippine BIR 20% Senior/PWD discount and VAT exemption correctly', () => {
    const senior = computeBirPricing(1120, 'senior', null, {
      vatEnabled: true,
      serviceChargeRate: 0,
      isDineIn: true,
    })
    expect(senior.vat_amount).toBe(0)
    expect(senior.discount_amount).toBe(200)
    expect(senior.total).toBe(800)

    const pwdNonVat = computeBirPricing(500, 'pwd', null, {
      vatEnabled: false,
      serviceChargeRate: 10,
      isDineIn: true,
    })
    expect(pwdNonVat.vat_amount).toBe(0)
    expect(pwdNonVat.discount_amount).toBe(100)
    expect(pwdNonVat.service_charge).toBe(40)
    expect(pwdNonVat.total).toBe(440)
  })

  it('caps promo discounts at subtotal and computes remaining VAT cleanly', () => {
    const promo = computeBirPricing(224, 'promo', 500, {
      vatEnabled: true,
      serviceChargeRate: 0,
      isDineIn: false,
    })

    expect(promo.discount_amount).toBe(224)
    expect(promo.vat_amount).toBe(0)
    expect(promo.total).toBe(0)
  })
})

describe('formatDiscountLabel', () => {
  it('returns clear human labels for all discount types', () => {
    expect(formatDiscountLabel('senior')).toBe('Senior Citizen (20% VAT-exempt)')
    expect(formatDiscountLabel('pwd')).toBe('PWD (20% VAT-exempt)')
    expect(formatDiscountLabel('promo')).toBe('Promo Discount')
    expect(formatDiscountLabel('none')).toBe('No Discount')
  })
})
