<template>
  <main class="servio-page servio-stack">
    <!-- Top Header Bar With Sticky/Primary Save Action Above the Fold -->
    <header class="border-b border-[var(--color-line)] pb-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="min-w-0">
        <h1 class="servio-page-title text-[var(--color-ink)]">
          Store Settings
        </h1>
        <p class="text-sm text-[var(--color-muted)]">
          Receipt header details, VAT status, and dine-in service charge rules.
        </p>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <BaseButton variant="ghost" size="sm" @click="resetToDefaults">
          Reset defaults
        </BaseButton>
        <BaseButton
          type="submit"
          form="store-settings-form"
          variant="primary"
          size="sm"
          icon="check"
          :loading="settingsStore.isSaving"
        >
          Save Changes
        </BaseButton>
      </div>
    </header>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-start">
      <!-- Left: Single Flat Sectioned Settings Container -->
      <form
        id="store-settings-form"
        class="lg:col-span-7 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] divide-y divide-[var(--color-line)]"
        @submit.prevent="handleSave"
      >
        <!-- Receipt Header & Branch Info -->
        <section class="p-4 sm:p-5 space-y-3.5">
          <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
            Receipt Header &amp; Branch
          </h2>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1">
              <label for="store-name" class="block text-xs font-semibold text-[var(--color-ink)]">
                Restaurant name
              </label>
              <input
                id="store-name"
                v-model="form.restaurant_name"
                type="text"
                required
                maxlength="120"
                placeholder="Servio Kitchen"
                class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>

            <div class="space-y-1">
              <label for="store-tagline" class="block text-xs font-semibold text-[var(--color-ink)]">
                Tagline
              </label>
              <input
                id="store-tagline"
                v-model="form.tagline"
                type="text"
                maxlength="160"
                placeholder="Optional (e.g. Home-Style Dining)"
                class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>

            <div class="sm:col-span-2 space-y-1">
              <label for="store-address" class="block text-xs font-semibold text-[var(--color-ink)]">
                Branch address
              </label>
              <input
                id="store-address"
                v-model="form.branch_address"
                type="text"
                maxlength="255"
                placeholder="Optional (e.g. 124 Mabini St., Makati City)"
                class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>

            <div class="space-y-1">
              <label for="store-phone" class="block text-xs font-semibold text-[var(--color-ink)]">
                Contact phone
              </label>
              <input
                id="store-phone"
                v-model="form.contact_phone"
                type="text"
                maxlength="60"
                placeholder="Optional (e.g. (02) 8555-0199)"
                class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>

            <div class="space-y-1">
              <label for="store-tin" class="block text-xs font-semibold text-[var(--color-ink)]">
                TIN / Permit number
              </label>
              <input
                id="store-tin"
                v-model="form.tin"
                type="text"
                maxlength="60"
                placeholder="Optional (e.g. 009-123-456-000)"
                class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>

            <div class="sm:col-span-2 space-y-1">
              <label for="store-footer" class="block text-xs font-semibold text-[var(--color-ink)]">
                Receipt footer message
              </label>
              <input
                id="store-footer"
                v-model="form.receipt_footer"
                type="text"
                required
                maxlength="200"
                placeholder="Salamat po! Thank you for dining with us."
                class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>
          </div>
        </section>

        <!-- Tax & Service Charge -->
        <section class="p-4 sm:p-5 space-y-3.5">
          <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
            Tax &amp; Dine-in Billing
          </h2>

          <div class="flex items-center justify-between gap-4">
            <div>
              <p id="vat-switch-label" class="text-sm font-semibold text-[var(--color-ink)]">
                Include 12% VAT on orders &amp; receipts
              </p>
              <p class="text-xs text-[var(--color-muted)]">
                Turn off only for Non-VAT registered establishments.
              </p>
            </div>
            <BaseSwitch v-model="form.vat_enabled" aria-labelledby="vat-switch-label" />
          </div>

          <div class="pt-1 flex flex-col sm:flex-row sm:items-center justify-between gap-2">
            <div>
              <label for="store-service-charge" class="block text-sm font-semibold text-[var(--color-ink)]">
                Dine-in service charge (%)
              </label>
              <p class="text-xs text-[var(--color-muted)]">
                Applies to new dine-in bills only (takeout stays 0%). Set 0 to disable.
              </p>
            </div>
            <div class="flex items-center gap-1.5 shrink-0">
              <input
                id="store-service-charge"
                v-model.number="form.service_charge_rate"
                type="number"
                min="0"
                max="25"
                step="0.5"
                required
                class="w-24 min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm font-semibold tabular-nums text-right text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
              <span class="text-xs font-semibold text-[var(--color-muted)]">%</span>
            </div>
          </div>
        </section>

        <!-- Counter Receipt Printing -->
        <section class="p-4 sm:p-5 space-y-3.5">
          <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
              Counter Receipt Printing
            </h2>
            <span
              v-if="form.receipt_print_mode === 'thermal' && connectedPrinterLabel"
              class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-[6px] bg-[var(--color-leaf-bg)] border border-[var(--color-leaf)]/35 text-xs font-semibold text-[var(--color-leaf-ink)]"
            >
              <span class="w-1.5 h-1.5 rounded-full bg-[var(--color-leaf-ink)]" aria-hidden="true" />
              {{ connectedPrinterLabel }}
            </span>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5" role="radiogroup" aria-label="Receipt print mode">
            <button
              type="button"
              role="radio"
              :aria-checked="form.receipt_print_mode === 'browser'"
              class="p-3 rounded-[var(--radius-input)] border text-left transition-ui cursor-pointer space-y-1"
              :class="
                form.receipt_print_mode === 'browser'
                  ? 'border-[var(--color-accent)] bg-[var(--color-accent-subtle)]/50'
                  : 'border-[var(--color-line)] bg-[var(--color-bg)] hover:border-[var(--color-line-strong)]'
              "
              @click="form.receipt_print_mode = 'browser'"
            >
              <p class="text-sm font-semibold text-[var(--color-ink)]">Browser Print Dialog</p>
              <p class="text-xs text-[var(--color-muted)] leading-snug">
                Works on any phone, tablet, or counter PC using your system print screen.
              </p>
            </button>

            <button
              type="button"
              role="radio"
              :aria-checked="form.receipt_print_mode === 'thermal'"
              class="p-3 rounded-[var(--radius-input)] border text-left transition-ui cursor-pointer space-y-1"
              :class="
                form.receipt_print_mode === 'thermal'
                  ? 'border-[var(--color-accent)] bg-[var(--color-accent-subtle)]/50'
                  : 'border-[var(--color-line)] bg-[var(--color-bg)] hover:border-[var(--color-line-strong)]'
              "
              @click="form.receipt_print_mode = 'thermal'"
            >
              <p class="text-sm font-semibold text-[var(--color-ink)]">Direct 80mm Receipt Printer</p>
              <p class="text-xs text-[var(--color-muted)] leading-snug">
                One-tap instant thermal print on desktop Chrome or Edge with no popup dialog.
              </p>
            </button>
          </div>

          <div
            v-if="form.receipt_print_mode === 'thermal'"
            class="rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] p-3 space-y-2.5"
          >
            <div v-if="thermalSupported" class="flex flex-wrap items-center gap-2">
              <BaseButton
                v-if="serialSupported"
                type="button"
                variant="outline"
                size="sm"
                icon="printer"
                @click="pairPrinter('serial')"
              >
                Connect Serial / COM Printer
              </BaseButton>
              <BaseButton
                v-if="usbSupported"
                type="button"
                variant="outline"
                size="sm"
                icon="printer"
                @click="pairPrinter('usb')"
              >
                Connect USB Printer
              </BaseButton>
              <BaseButton
                type="button"
                variant="ghost"
                size="sm"
                :loading="isTestingPrinter"
                @click="handleTestPrint"
              >
                Print Test Slip
              </BaseButton>
            </div>
            <p v-else class="text-xs text-[var(--color-berry-ink)] font-medium leading-snug">
              This device browser does not allow direct printer pairing — receipts will fall back to your normal print screen automatically.
            </p>
            <p class="text-xs text-[var(--color-muted)] leading-snug">
              Tip: If no thermal printer is connected on a station, Servio automatically opens the normal print dialog instead.
            </p>
          </div>

          <div class="pt-1 flex items-center justify-between gap-4">
            <div>
              <p id="auto-print-switch-label" class="text-sm font-semibold text-[var(--color-ink)]">
                Automatically print receipt after payment
              </p>
              <p class="text-xs text-[var(--color-muted)]">
                Starts printing right away as soon as the Cashier confirms a bill.
              </p>
            </div>
            <BaseSwitch v-model="form.auto_print_receipt" aria-labelledby="auto-print-switch-label" />
          </div>
        </section>
      </form>

      <!-- Right: Single Un-nested Receipt Tray -->
      <aside
        class="lg:col-span-5 rounded-[var(--radius-input)] bg-[var(--color-surface-alt)] border border-[var(--color-line)] p-4 sm:p-5 space-y-3"
        aria-label="Live receipt preview"
      >
        <div class="flex items-center justify-between gap-2">
          <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
            Receipt Preview
          </span>
          <span class="text-xs font-medium text-[var(--color-accent)]">
            Live Dine-in Sample
          </span>
        </div>

        <ReceiptSlip :order="samplePreviewOrder" :settings-override="previewSettings" />

        <div class="pt-3 border-t border-[var(--color-line)] space-y-2">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
              Official Store Banner
            </span>
            <span class="text-[11px] font-medium text-[var(--color-muted)]">
              Printed Reports
            </span>
          </div>
          <div class="rounded-[var(--radius-input)] bg-white border border-[var(--color-line)] p-2 overflow-hidden">
            <img
              src="/servio-banner.jpg"
              alt="Servio Restaurant banner"
              class="w-full h-auto object-contain rounded-[4px]"
              loading="lazy"
            />
          </div>
        </div>
      </aside>
    </div>
  </main>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import { extractApiErrorMessage } from '@/services/api'
import { DEFAULT_SETTINGS } from '@/services/settingsService'
import { useSettingsStore } from '@/stores/settings'
import { useToastStore } from '@/stores/toast'
import type { Order, ReceiptPrintMode, StoreSetting } from '@/types'
import { computeBirPricing } from '@/utils/pricing'
import {
  buildTestSlipEscPos,
  connectThermalPrinter,
  getConnectedThermalPrinterLabel,
  hasSerialSupport,
  hasUsbSupport,
  isDirectThermalSupported,
  sendEscPosBytes,
} from '@/utils/thermalPrinter'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseSwitch from '@/components/base/BaseSwitch.vue'
import ReceiptSlip from '@/components/ReceiptSlip.vue'

const settingsStore = useSettingsStore()
const toastStore = useToastStore()

const thermalSupported = isDirectThermalSupported()
const serialSupported = hasSerialSupport()
const usbSupported = hasUsbSupport()
const connectedPrinterLabel = ref<string | null>(null)
const isTestingPrinter = ref(false)

const form = reactive({
  restaurant_name: settingsStore.settings.restaurant_name,
  tagline: settingsStore.settings.tagline ?? '',
  branch_address: settingsStore.settings.branch_address ?? '',
  contact_phone: settingsStore.settings.contact_phone ?? '',
  tin: settingsStore.settings.tin ?? '',
  receipt_footer: settingsStore.settings.receipt_footer,
  vat_enabled: settingsStore.settings.vat_enabled,
  service_charge_rate: settingsStore.settings.service_charge_rate,
  receipt_print_mode: (settingsStore.settings.receipt_print_mode ?? 'browser') as ReceiptPrintMode,
  auto_print_receipt: Boolean(settingsStore.settings.auto_print_receipt),
})

const syncFormFromStore = () => {
  const s = settingsStore.settings
  form.restaurant_name = s.restaurant_name
  form.tagline = s.tagline ?? ''
  form.branch_address = s.branch_address ?? ''
  form.contact_phone = s.contact_phone ?? ''
  form.tin = s.tin ?? ''
  form.receipt_footer = s.receipt_footer
  form.vat_enabled = s.vat_enabled
  form.service_charge_rate = s.service_charge_rate
  form.receipt_print_mode = s.receipt_print_mode ?? 'browser'
  form.auto_print_receipt = Boolean(s.auto_print_receipt)
}

onMounted(async () => {
  await settingsStore.fetchSettings().catch(() => {})
  syncFormFromStore()
  if (thermalSupported) {
    connectedPrinterLabel.value = await getConnectedThermalPrinterLabel().catch(() => null)
  }
})

const pairPrinter = async (transport: 'serial' | 'usb') => {
  const res = await connectThermalPrinter(transport)
  if (res.ok) {
    connectedPrinterLabel.value = res.label ?? 'Connected'
    toastStore.success('Printer connected', res.message)
  } else {
    toastStore.info('Printer pairing', res.message)
  }
}

const handleTestPrint = async () => {
  if (isTestingPrinter.value) return
  isTestingPrinter.value = true
  try {
    const bytes = buildTestSlipEscPos({
      ...settingsStore.settings,
      ...previewSettings.value,
    } as StoreSetting)
    const sent = await sendEscPosBytes(bytes)
    if (sent) {
      toastStore.success('Test slip sent', 'Check your 80mm receipt printer.')
    } else {
      toastStore.info('No connected printer', 'Connect a USB or Serial printer first, or use Browser Print Dialog.')
    }
  } finally {
    isTestingPrinter.value = false
  }
}

const previewSettings = computed<Partial<StoreSetting>>(() => ({
  restaurant_name: form.restaurant_name.trim() || DEFAULT_SETTINGS.restaurant_name,
  tagline: form.tagline.trim() || null,
  branch_address: form.branch_address.trim() || null,
  contact_phone: form.contact_phone.trim() || null,
  tin: form.tin.trim() || null,
  receipt_footer: form.receipt_footer.trim() || DEFAULT_SETTINGS.receipt_footer,
  vat_enabled: form.vat_enabled,
  service_charge_rate: Number(form.service_charge_rate || 0),
}))

const samplePreviewOrder = computed<Order>(() => {
  const pricing = computeBirPricing(650, 'none', null, {
    vatEnabled: form.vat_enabled,
    serviceChargeRate: Number(form.service_charge_rate || 0),
    isDineIn: true,
  })
  return {
    id: 1,
    order_ref: 'ORD-1001',
    order_type: 'dine_in',
    table_id: 3,
    table_number: 'T-03',
    customer_name: null,
    user_id: 1,
    server_name: 'Maria Santos',
    status: 'served',
    payment_status: 'paid',
    subtotal: pricing.subtotal,
    discount_type: 'none',
    discount_amount: 0,
    vat_amount: pricing.vat_amount,
    service_charge: pricing.service_charge,
    total: pricing.total,
    payment_method: 'cash',
    amount_paid: Math.ceil(pricing.total / 100) * 100,
    change_amount: Number(((Math.ceil(pricing.total / 100) * 100) - pricing.total).toFixed(2)),
    created_at: new Date().toISOString(),
    paid_at: new Date().toISOString(),
    items: [
      { menu_item_id: 1, name: 'Sinigang na Baboy', unit_price: 380, quantity: 1 },
      { menu_item_id: 2, name: 'Sizzling Pork Sisig', unit_price: 270, quantity: 1 },
    ],
  }
})

const resetToDefaults = () => {
  form.restaurant_name = DEFAULT_SETTINGS.restaurant_name
  form.tagline = DEFAULT_SETTINGS.tagline ?? ''
  form.branch_address = ''
  form.contact_phone = ''
  form.tin = ''
  form.receipt_footer = DEFAULT_SETTINGS.receipt_footer
  form.vat_enabled = DEFAULT_SETTINGS.vat_enabled
  form.service_charge_rate = DEFAULT_SETTINGS.service_charge_rate
  form.receipt_print_mode = DEFAULT_SETTINGS.receipt_print_mode ?? 'browser'
  form.auto_print_receipt = Boolean(DEFAULT_SETTINGS.auto_print_receipt)
}

const handleSave = async () => {
  try {
    await settingsStore.saveSettings({
      restaurant_name: form.restaurant_name.trim() || DEFAULT_SETTINGS.restaurant_name,
      tagline: form.tagline.trim() || null,
      branch_address: form.branch_address.trim() || null,
      contact_phone: form.contact_phone.trim() || null,
      tin: form.tin.trim() || null,
      receipt_footer: form.receipt_footer.trim() || DEFAULT_SETTINGS.receipt_footer,
      vat_enabled: Boolean(form.vat_enabled),
      service_charge_rate: Math.max(0, Math.min(25, Number(form.service_charge_rate || 0))),
      receipt_print_mode: form.receipt_print_mode,
      auto_print_receipt: Boolean(form.auto_print_receipt),
    })
    syncFormFromStore()
    toastStore.success('Store settings saved', 'Receipts and new orders now use these settings.')
  } catch (err: unknown) {
    toastStore.error('Save failed', extractApiErrorMessage(err, 'Could not save store settings.'))
  }
}
</script>
