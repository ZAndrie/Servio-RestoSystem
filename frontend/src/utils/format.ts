/**
 * Servio Formatting & Information Minimization Utilities
 */

export const phCurrencyFormatter = new Intl.NumberFormat('en-PH', {
  style: 'currency',
  currency: 'PHP',
  minimumFractionDigits: 2,
  maximumFractionDigits: 2,
})

export const formatCurrency = (amount: number): string => {
  return phCurrencyFormatter.format(Number.isFinite(amount) ? amount : 0)
}

export const formatTableLabel = (tableNumber?: string | null): string => {
  const raw = (tableNumber || '').trim()
  if (!raw) return 'Table'
  const num = Number(raw.replace(/\D/g, ''))
  return Number.isFinite(num) && num > 0 ? `Table ${num}` : raw
}

/**
 * Privacy-minimized staff display ("Ana Reyes" -> "Ana R.") for shared floor tickets & guest receipts.
 */
export const formatDiscreetStaffName = (fullName?: string | null): string => {
  const clean = (fullName || '').trim()
  if (!clean) return 'Staff'
  const parts = clean.split(/\s+/).filter(Boolean)
  if (parts.length === 1) return parts[0]!
  const first = parts[0]!
  const lastInitial = parts[parts.length - 1]?.[0]?.toUpperCase()
  return lastInitial ? `${first} ${lastInitial}.` : first
}

/**
 * Masks an internal staff account handle ("waiter_paolo" -> "wa••••lo") until revealed by an Admin.
 */
export const maskUsername = (username?: string | null): string => {
  const clean = (username || '').trim()
  if (!clean) return '••••'
  if (clean.length <= 3) return `${clean[0] ?? '•'}••`
  if (clean.length <= 6) return `${clean.slice(0, 2)}•••`
  return `${clean.slice(0, 2)}••••${clean.slice(-2)}`
}

export const getManilaHour = (date: Date = new Date()): number => {
  const parts = new Intl.DateTimeFormat('en-US', {
    timeZone: 'Asia/Manila',
    hour: 'numeric',
    hour12: false,
  }).formatToParts(date)
  const hourStr = parts.find((p) => p.type === 'hour')?.value ?? '12'
  return Number(hourStr) % 24
}

export const getManilaGreeting = (fullName?: string | null): string => {
  const hour = getManilaHour()
  let salutation = 'Good evening'
  if (hour >= 5 && hour < 12) salutation = 'Good morning'
  else if (hour >= 12 && hour < 18) salutation = 'Good afternoon'

  const firstName = fullName?.trim().split(/\s+/)[0]
  return firstName ? `${salutation}, ${firstName}` : salutation
}

export const getManilaDateISO = (date: Date = new Date()): string => {
  const parts = new Intl.DateTimeFormat('en-CA', {
    timeZone: 'Asia/Manila',
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  }).formatToParts(date)
  const y = parts.find((p) => p.type === 'year')?.value ?? '2026'
  const m = parts.find((p) => p.type === 'month')?.value ?? '01'
  const d = parts.find((p) => p.type === 'day')?.value ?? '01'
  return `${y}-${m}-${d}`
}

export const formatElapsedClock = (isoDate: string, nowMs: number = Date.now()): string => {
  const created = new Date(isoDate).getTime()
  const totalSeconds = Math.max(0, Math.floor((nowMs - created) / 1000))
  const hours = Math.floor(totalSeconds / 3600)
  const mins = Math.floor((totalSeconds % 3600) / 60)
  const secs = totalSeconds % 60
  const pad = (n: number) => String(n).padStart(2, '0')
  if (hours > 0) return `${hours}:${pad(mins)}:${pad(secs)}`
  return `${pad(mins)}:${pad(secs)}`
}

export const getElapsedMinutes = (isoDate: string, nowMs: number = Date.now()): number => {
  const created = new Date(isoDate).getTime()
  return Math.max(0, Math.floor((nowMs - created) / 60000))
}

export const formatDateTimePH = (isoDate?: string | null): string => {
  const d = isoDate ? new Date(isoDate) : new Date()
  return d.toLocaleString('en-PH', {
    timeZone: 'Asia/Manila',
    year: 'numeric',
    month: 'short',
    day: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
  })
}

export const formatTimePH = (isoDate?: string | null): string => {
  const d = isoDate ? new Date(isoDate) : new Date()
  return d.toLocaleTimeString('en-PH', {
    timeZone: 'Asia/Manila',
    hour: '2-digit',
    minute: '2-digit',
    hour12: true,
  })
}
