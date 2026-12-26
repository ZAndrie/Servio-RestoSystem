import type { Order, StoreSetting } from '@/types'
import { formatDateTimePH, formatDiscreetStaffName } from '@/utils/format'

interface SerialPortLike {
  open(options: { baudRate: number }): Promise<void>
  close(): Promise<void>
  writable: {
    getWriter(): {
      write(data: Uint8Array): Promise<void>
      releaseLock(): void
    }
  } | null
  getInfo?: () => { usbVendorId?: number; usbProductId?: number }
}

interface SerialNavigator extends Navigator {
  serial?: {
    getPorts(): Promise<SerialPortLike[]>
    requestPort(): Promise<SerialPortLike>
  }
}

interface USBEndpointLike {
  direction: 'in' | 'out'
  type: 'bulk' | 'interrupt' | 'isochronous'
  endpointNumber: number
}

interface USBAlternateLike {
  interfaceClass: number
  endpoints: USBEndpointLike[]
}

interface USBInterfaceLike {
  interfaceNumber: number
  alternates: USBAlternateLike[]
}

interface USBDeviceLike {
  productName?: string
  manufacturerName?: string
  configuration: {
    interfaces: USBInterfaceLike[]
  } | null
  open(): Promise<void>
  close(): Promise<void>
  selectConfiguration(configurationValue: number): Promise<void>
  claimInterface(interfaceNumber: number): Promise<void>
  releaseInterface(interfaceNumber: number): Promise<void>
  transferOut(endpointNumber: number, data: BufferSource): Promise<unknown>
}

interface UsbNavigator extends Navigator {
  usb?: {
    getDevices(): Promise<USBDeviceLike[]>
    requestDevice(options: { filters: Array<{ classCode?: number }> }): Promise<USBDeviceLike>
  }
}

const LINE_WIDTH = 48
const STORAGE_TRANSPORT_KEY = 'servio_thermal_transport'

const ESC = 0x1b
const GS = 0x1d
const LF = 0x0a

export function hasSerialSupport(): boolean {
  return typeof navigator !== 'undefined' && 'serial' in navigator
}

export function hasUsbSupport(): boolean {
  return typeof navigator !== 'undefined' && 'usb' in navigator
}

export function isDirectThermalSupported(): boolean {
  return hasSerialSupport() || hasUsbSupport()
}

function getPreferredTransport(): 'serial' | 'usb' | null {
  if (typeof window === 'undefined') return null
  try {
    const val = window.localStorage.getItem(STORAGE_TRANSPORT_KEY)
    return val === 'serial' || val === 'usb' ? val : null
  } catch {
    return null
  }
}

function setPreferredTransport(transport: 'serial' | 'usb'): void {
  if (typeof window === 'undefined') return
  try {
    window.localStorage.setItem(STORAGE_TRANSPORT_KEY, transport)
  } catch {
    // Ignore storage unavailability
  }
}

function sanitizeThermalText(input: string): string {
  return input
    .replace(/₱/g, 'PHP ')
    .replace(/×/g, 'x')
    .replace(/[—–]/g, '-')
    .replace(/·/g, '|')
    .normalize('NFD')
    .replace(/[\u0300-\u036f]/g, '')
    .replace(/[^\x20-\x7E]/g, ' ')
}

function formatPhp(amount: number): string {
  return `PHP ${Number(amount || 0).toFixed(2)}`
}

function formatCols(left: string, right: string, width = LINE_WIDTH): string {
  const cleanLeft = sanitizeThermalText(left).trim()
  const cleanRight = sanitizeThermalText(right).trim()
  const minGap = 1
  const maxLeft = Math.max(4, width - cleanRight.length - minGap)
  const clippedLeft =
    cleanLeft.length > maxLeft ? `${cleanLeft.slice(0, Math.max(1, maxLeft - 1))}.` : cleanLeft
  const spaces = Math.max(minGap, width - clippedLeft.length - cleanRight.length)
  return `${clippedLeft}${' '.repeat(spaces)}${cleanRight}`
}

function divider(width = LINE_WIDTH): string {
  return '-'.repeat(width)
}

class EscPosBuilder {
  private readonly chunks: number[] = []
  private readonly encoder = new TextEncoder()

  init(): this {
    this.chunks.push(ESC, 0x40)
    return this
  }

  align(mode: 'left' | 'center' | 'right'): this {
    const code = mode === 'center' ? 1 : mode === 'right' ? 2 : 0
    this.chunks.push(ESC, 0x61, code)
    return this
  }

  bold(enabled: boolean): this {
    this.chunks.push(ESC, 0x45, enabled ? 1 : 0)
    return this
  }

  doubleSize(enabled: boolean): this {
    this.chunks.push(GS, 0x21, enabled ? 0x11 : 0x00)
    return this
  }

  line(text = ''): this {
    const bytes = this.encoder.encode(sanitizeThermalText(text))
    for (const b of bytes) this.chunks.push(b)
    this.chunks.push(LF)
    return this
  }

  divider(): this {
    return this.line(divider())
  }

  feedAndCut(lines = 4): this {
    for (let i = 0; i < lines; i += 1) this.chunks.push(LF)
    this.chunks.push(GS, 0x56, 0x42, 0x03)
    return this
  }

  build(): Uint8Array {
    return new Uint8Array(this.chunks)
  }
}

export function buildOrderReceiptEscPos(order: Order, settings: StoreSetting): Uint8Array {
  const b = new EscPosBuilder().init()
  const chargeLegs = (order.payments ?? []).filter((p) => p.type === 'charge')
  const refundLegs = (order.payments ?? []).filter((p) => p.type === 'refund')

  b.align('center').bold(true).line((settings.restaurant_name || 'SERVIO KITCHEN').toUpperCase()).bold(false)
  if (settings.tagline) b.line(settings.tagline)
  if (settings.branch_address) b.line(settings.branch_address)
  if (settings.contact_phone) b.line(settings.contact_phone)
  if (settings.tin) b.line(`TIN: ${settings.tin}`)
  b.line('ORDER SLIP - CUSTOMER COPY').align('left').divider()

  b.line(formatCols('Order', order.order_ref))
  b.line(formatCols(order.order_type === 'takeout' ? 'Type' : 'Table', order.order_type === 'takeout' ? 'Takeout' : order.table_number))
  if (order.customer_name) b.line(formatCols('Guest', order.customer_name))
  b.line(formatCols('Staff', formatDiscreetStaffName(order.server_name)))
  b.line(formatCols('Date', formatDateTimePH(order.paid_at || order.created_at)))
  b.divider()

  b.bold(true).line(formatCols('QTY ITEM', 'AMOUNT')).bold(false)
  for (const item of order.items) {
    b.line(formatCols(`${item.quantity}x ${item.name}`, formatPhp(item.unit_price * item.quantity)))
    if (item.quantity > 1) {
      b.line(`   @ ${formatPhp(item.unit_price)} each`)
    }
    if (item.notes) {
      b.line(`   Note: ${item.notes}`)
    }
  }
  b.divider()

  if (order.subtotal && (order.discount_amount > 0 || order.vat_amount > 0)) {
    b.line(formatCols('Subtotal', formatPhp(order.subtotal)))
  }
  if (order.discount_amount > 0) {
    const label =
      order.discount_type === 'senior'
        ? 'Senior Disc (20%)'
        : order.discount_type === 'pwd'
          ? 'PWD Disc (20%)'
          : order.discount_type === 'promo'
            ? 'Promo Discount'
            : 'Discount'
    b.line(formatCols(label, `-${formatPhp(order.discount_amount)}`))
  }
  if (settings.vat_enabled || order.vat_amount > 0) {
    const vatLabel =
      order.discount_type === 'senior' || order.discount_type === 'pwd'
        ? 'VAT (Exempt)'
        : '12% VAT (incl.)'
    b.line(formatCols(vatLabel, formatPhp(order.vat_amount)))
  } else {
    b.line(formatCols('Tax Status', 'Non-VAT'))
  }
  if (order.service_charge && order.service_charge > 0) {
    b.line(formatCols('Service Charge', formatPhp(order.service_charge)))
  }

  b.bold(true).line(formatCols('TOTAL DUE', formatPhp(order.total))).bold(false)

  if (chargeLegs.length > 0) {
    for (const leg of chargeLegs) {
      b.line(formatCols(`Paid (${leg.payment_method.toUpperCase()})`, formatPhp(leg.tendered_amount)))
      if (leg.reference_no) {
        b.line(formatCols('  Ref', leg.reference_no))
      }
    }
  } else {
    if (order.payment_method) {
      b.line(formatCols('Method', order.payment_method.toUpperCase()))
    }
    if (order.amount_paid != null) {
      b.line(formatCols('Amount Paid', formatPhp(order.amount_paid)))
    }
  }
  if (order.change_amount != null) {
    b.bold(true).line(formatCols('Change', formatPhp(order.change_amount))).bold(false)
  }
  for (const refLeg of refundLegs) {
    b.line(formatCols(`Refund (${refLeg.payment_method.toUpperCase()})`, `-${formatPhp(refLeg.amount)}`))
  }

  b.divider().align('center').bold(true)
  b.line(settings.receipt_footer || 'Salamat po! Thank you for dining with us.')
  b.bold(false).line('NOT AN OFFICIAL RECEIPT / SALES INVOICE').feedAndCut()

  return b.build()
}

export function buildReferenceSlipEscPos(order: Order, settings: StoreSetting): Uint8Array {
  const b = new EscPosBuilder().init()

  b.align('center').bold(true).line((settings.restaurant_name || 'SERVIO KITCHEN').toUpperCase()).bold(false)
  if (settings.branch_address) b.line(settings.branch_address)
  b.line('ORDER REFERENCE SLIP').divider()

  b.line('REFERENCE NUMBER')
  b.bold(true).doubleSize(true).line(order.order_ref).doubleSize(false).bold(false)
  b.line('Cashier Payment & Kitchen Order Ref').divider().align('left')

  b.line(formatCols(order.order_type === 'takeout' ? 'Service' : 'Table', order.order_type === 'takeout' ? 'Takeout' : order.table_number))
  if (order.customer_name) b.line(formatCols('Guest', order.customer_name))
  b.line(formatCols('Taken by', formatDiscreetStaffName(order.server_name)))
  b.line(formatCols('Time', formatDateTimePH(order.created_at)))
  b.divider()

  b.bold(true).line(formatCols('QTY ITEM', 'AMOUNT')).bold(false)
  for (const item of order.items) {
    b.line(formatCols(`${item.quantity}x ${item.name}`, formatPhp(item.unit_price * item.quantity)))
    if (item.notes) {
      b.line(`   Note: ${item.notes}`)
    }
  }
  b.divider()

  if (order.discount_amount > 0) {
    b.line(formatCols('Discount', `-${formatPhp(order.discount_amount)}`))
  }
  if (order.service_charge && order.service_charge > 0) {
    b.line(formatCols('Service Charge', formatPhp(order.service_charge)))
  }
  b.bold(true).line(formatCols('AMOUNT DUE', formatPhp(order.total))).bold(false)
  b.divider().align('center').bold(true)
  b.line('UNPAID - PRESENT TO CASHIER').bold(false)
  b.line('Present this slip to settle payment.')
  b.feedAndCut()

  return b.build()
}

export function buildTestSlipEscPos(settings: StoreSetting): Uint8Array {
  const b = new EscPosBuilder().init()
  b.align('center').bold(true).line((settings.restaurant_name || 'SERVIO KITCHEN').toUpperCase()).bold(false)
  b.line('PRINTER CONNECTION TEST').divider().align('left')
  b.line(formatCols('Paper Width', '80mm (48 cols)'))
  b.line(formatCols('Status', 'Ready for rush hour'))
  b.divider().align('center').bold(true)
  b.line(settings.receipt_footer || 'Salamat po! Thank you for dining with us.')
  b.bold(false).line('NOT AN OFFICIAL RECEIPT / SALES INVOICE').feedAndCut()
  return b.build()
}

export async function getConnectedThermalPrinterLabel(): Promise<string | null> {
  const preferred = getPreferredTransport()
  const serialNav = navigator as SerialNavigator
  const usbNav = navigator as UsbNavigator

  const checkSerial = async () => {
    if (!serialNav.serial) return null
    const ports = await serialNav.serial.getPorts()
    if (ports.length > 0) return 'Connected via Serial / COM port'
    return null
  }

  const checkUsb = async () => {
    if (!usbNav.usb) return null
    const devices = await usbNav.usb.getDevices()
    if (devices.length > 0) {
      const name = devices[0]?.productName || devices[0]?.manufacturerName || 'USB 80mm Printer'
      return `Connected: ${name}`
    }
    return null
  }

  if (preferred === 'usb') {
    return (await checkUsb()) || (await checkSerial())
  }
  return (await checkSerial()) || (await checkUsb())
}

export async function connectThermalPrinter(
  transport: 'serial' | 'usb',
): Promise<{ ok: boolean; label?: string; message: string }> {
  try {
    if (transport === 'serial') {
      const serialNav = navigator as SerialNavigator
      if (!serialNav.serial) {
        return {
          ok: false,
          message: 'Direct serial connection is not supported in this browser. Use Chrome or Edge on desktop.',
        }
      }
      await serialNav.serial.requestPort()
      setPreferredTransport('serial')
      return {
        ok: true,
        label: 'Connected via Serial / COM port',
        message: 'Receipt printer connected and ready for one-tap printing.',
      }
    }

    const usbNav = navigator as UsbNavigator
    if (!usbNav.usb) {
      return {
        ok: false,
        message: 'Direct USB printer access is not supported in this browser. Use Chrome or Edge on desktop.',
      }
    }
    const device = await usbNav.usb.requestDevice({ filters: [{ classCode: 7 }] })
    setPreferredTransport('usb')
    const name = device.productName || device.manufacturerName || 'USB 80mm Printer'
    return {
      ok: true,
      label: `Connected: ${name}`,
      message: `${name} connected and ready for one-tap printing.`,
    }
  } catch (err: unknown) {
    if (err instanceof DOMException && err.name === 'NotFoundError') {
      return { ok: false, message: 'No printer was selected.' }
    }
    return {
      ok: false,
      message:
        err instanceof Error && err.message
          ? err.message
          : 'Could not connect to the printer. Make sure it is powered on and plugged in.',
    }
  }
}

async function writeSerialBytes(bytes: Uint8Array): Promise<boolean> {
  const serialNav = navigator as SerialNavigator
  if (!serialNav.serial) return false
  const ports = await serialNav.serial.getPorts()
  const port = ports[0]
  if (!port) return false

  await port.open({ baudRate: 9600 })
  try {
    if (!port.writable) return false
    const writer = port.writable.getWriter()
    try {
      await writer.write(bytes)
    } finally {
      writer.releaseLock()
    }
    return true
  } finally {
    await port.close().catch(() => {})
  }
}

async function writeUsbBytes(bytes: Uint8Array): Promise<boolean> {
  const usbNav = navigator as UsbNavigator
  if (!usbNav.usb) return false
  const devices = await usbNav.usb.getDevices()
  const device = devices[0]
  if (!device) return false

  await device.open()
  let claimedInterface: number | null = null
  try {
    if (!device.configuration) {
      await device.selectConfiguration(1)
    }
    const interfaces = device.configuration?.interfaces ?? []
    for (const iface of interfaces) {
      const printerAlt =
        iface.alternates.find((a) => a.interfaceClass === 7) ?? iface.alternates[0]
      const outEndpoint = printerAlt?.endpoints.find((e) => e.direction === 'out')
      if (outEndpoint) {
        claimedInterface = iface.interfaceNumber
        await device.claimInterface(iface.interfaceNumber)
        const payload = new Uint8Array(bytes.byteLength)
        payload.set(bytes)
        await device.transferOut(outEndpoint.endpointNumber, payload)
        return true
      }
    }
    return false
  } finally {
    if (claimedInterface !== null) {
      await device.releaseInterface(claimedInterface).catch(() => {})
    }
    await device.close().catch(() => {})
  }
}

export async function sendEscPosBytes(bytes: Uint8Array): Promise<boolean> {
  const preferred = getPreferredTransport()
  try {
    if (preferred === 'usb') {
      if (await writeUsbBytes(bytes)) return true
      return await writeSerialBytes(bytes)
    }
    if (await writeSerialBytes(bytes)) return true
    return await writeUsbBytes(bytes)
  } catch {
    return false
  }
}

async function printOrFallback(
  buildBytes: () => Uint8Array,
  settings: StoreSetting,
): Promise<'thermal' | 'browser'> {
  if (settings.receipt_print_mode === 'thermal' && isDirectThermalSupported()) {
    const sent = await sendEscPosBytes(buildBytes())
    if (sent) return 'thermal'
  }
  if (typeof window !== 'undefined') {
    window.print()
  }
  return 'browser'
}

export function printReceiptFast(
  order: Order,
  settings: StoreSetting,
): Promise<'thermal' | 'browser'> {
  return printOrFallback(() => buildOrderReceiptEscPos(order, settings), settings)
}

export function printReferenceSlipFast(
  order: Order,
  settings: StoreSetting,
): Promise<'thermal' | 'browser'> {
  return printOrFallback(() => buildReferenceSlipEscPos(order, settings), settings)
}
