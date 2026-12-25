import { describe, expect, it } from 'vitest'
import {
  formatCurrency,
  formatDiscreetStaffName,
  formatElapsedClock,
  formatOrderTarget,
  formatTableLabel,
  maskEmail,
} from '@/utils/format'

describe('format helpers', () => {
  it('formats Philippine Peso currency and floor table labels cleanly', () => {
    expect(formatCurrency(345)).toContain('345.00')
    expect(formatTableLabel('T-04')).toBe('Table 4')
    expect(formatTableLabel('takeout')).toBe('Takeout')
    expect(formatOrderTarget({ order_type: 'takeout', customer_name: 'Elena' })).toBe('Takeout · Elena')
    expect(formatOrderTarget({ order_type: 'dine_in', table_number: 'T-07' })).toBe('Table 7')
  })

  it('minimizes staff names and masks emails for privacy', () => {
    expect(formatDiscreetStaffName('Maria Santos')).toBe('Maria S.')
    expect(formatDiscreetStaffName('Ana')).toBe('Ana')
    expect(maskEmail('paolo@servio.local')).toBe('pa•••@servio.local')
    expect(maskEmail('ab@servio.local')).toBe('a••@servio.local')
  })

  it('formats elapsed mm:ss and hh:mm:ss ticket clocks cleanly', () => {
    const base = new Date('2026-12-25T10:00:00.000Z')
    expect(formatElapsedClock(base.toISOString(), base.getTime() + 125_000)).toBe('02:05')
    expect(formatElapsedClock(base.toISOString(), base.getTime() + 3_725_000)).toBe('1:02:05')
  })
})
