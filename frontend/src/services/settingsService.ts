import { api, USE_MOCK, getActiveBranchHeader } from './api'
import { getMockBranchesSnapshot, branchService } from './branchService'
import type { ReceiptPrintMode, StoreSetting } from '@/types'

const DEFAULT_SETTINGS: StoreSetting = {
  id: 1,
  restaurant_name: 'Servio Kitchen',
  tagline: 'Home-Style Filipino Dining',
  branch_address: null,
  contact_phone: null,
  tin: null,
  receipt_footer: 'Salamat po! Thank you for dining with us.',
  vat_enabled: true,
  service_charge_rate: 0,
  receipt_print_mode: 'browser',
  auto_print_receipt: false,
}

let mockSettings: StoreSetting = { ...DEFAULT_SETTINGS }

function normalizeStoreSetting(raw: StoreSetting): StoreSetting {
  return {
    ...raw,
    id: Number(raw.id || 1),
    vat_enabled: Boolean(raw.vat_enabled),
    service_charge_rate: Number(raw.service_charge_rate ?? 0),
    receipt_print_mode: raw.receipt_print_mode === 'thermal' ? 'thermal' : 'browser',
    auto_print_receipt: Boolean(raw.auto_print_receipt),
  }
}

export interface UpdateStoreSettingPayload {
  restaurant_name: string
  tagline: string | null
  branch_address: string | null
  contact_phone: string | null
  tin: string | null
  receipt_footer: string
  vat_enabled: boolean
  service_charge_rate: number
  receipt_print_mode?: ReceiptPrintMode
  auto_print_receipt?: boolean
}

export async function getStoreSettings(): Promise<StoreSetting> {
  if (USE_MOCK) {
    const hdr = getActiveBranchHeader()
    const targetId = hdr && hdr !== 'all' ? Number(hdr) : 1
    const branches = getMockBranchesSnapshot()
    const branch = branches.find((b) => b.id === targetId) ?? branches[0]
    if (branch && !branch.is_default) {
      return {
        ...mockSettings,
        branch_address: branch.address,
        contact_phone: branch.contact_phone,
        tin: branch.tin,
        vat_enabled: branch.vat_enabled,
        service_charge_rate: branch.service_charge_rate,
        receipt_footer: branch.receipt_footer ?? mockSettings.receipt_footer,
        active_branch: {
          id: branch.id,
          name: branch.name,
          code: branch.code,
          is_default: branch.is_default,
          is_active: branch.is_active,
        },
      }
    }
    return {
      ...mockSettings,
      active_branch: branch
        ? {
            id: branch.id,
            name: branch.name,
            code: branch.code,
            is_default: branch.is_default,
            is_active: branch.is_active,
          }
        : null,
    }
  }
  const { data } = await api.get<StoreSetting>('/settings')
  return normalizeStoreSetting(data)
}

export async function updateStoreSettings(payload: UpdateStoreSettingPayload): Promise<StoreSetting> {
  if (USE_MOCK) {
    const hdr = getActiveBranchHeader()
    const targetId = hdr && hdr !== 'all' ? Number(hdr) : 1
    const branches = getMockBranchesSnapshot()
    const branch = branches.find((b) => b.id === targetId) ?? branches[0]
    if (branch) {
      await branchService.updateBranch(branch.id, {
        address: payload.branch_address,
        contact_phone: payload.contact_phone,
        tin: payload.tin,
        vat_enabled: payload.vat_enabled,
        service_charge_rate: payload.service_charge_rate,
        receipt_footer: payload.receipt_footer,
      })
    }
    if (!branch || branch.is_default) {
      mockSettings = {
        ...mockSettings,
        ...payload,
        updated_at: new Date().toISOString(),
      }
    }
    return getStoreSettings()
  }
  const { data } = await api.put<StoreSetting>('/settings', payload)
  return normalizeStoreSetting(data)
}

export { DEFAULT_SETTINGS }
