<template>
  <main class="servio-page servio-stack">
    <!-- Top Header Bar With Sticky/Primary Save Action Above the Fold -->
    <header class="border-b border-[var(--color-line)] pb-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="min-w-0">
        <h1 class="servio-page-title text-[var(--color-ink)]">
          Store Settings
        </h1>
        <p class="text-sm text-[var(--color-muted)]">
          Receipt header details, VAT status, and dine-in service charge rules
          <template v-if="branchStore.hasMultipleBranches && branchStore.activeBranch">
            · Editing <strong class="text-[var(--color-ink)]">{{ branchStore.activeBranch.name }}</strong>
          </template>.
        </p>
      </div>

      <div class="flex items-center gap-2 shrink-0">
        <BaseButton variant="subtle" size="sm" icon="undo" @click="resetToDefaults">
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

    <!-- Branch Locations Management (Store Owner) -->
    <section
      v-if="authStore.isSuperAdmin"
      class="rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] overflow-hidden"
      aria-label="Branch locations"
    >
      <div class="p-4 sm:p-5 border-b border-[var(--color-line)] flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div>
          <h2 class="text-sm font-semibold text-[var(--color-ink)]">
            Branch Locations ({{ branchStore.branches.length }})
          </h2>
          <p class="text-xs text-[var(--color-muted)]">
            Add additional restaurant branches with their own floor tables, billing rules, and receipt headers.
          </p>
        </div>
        <BaseButton variant="primary" size="sm" icon="plus" @click="openCreateBranchModal">
          Add Branch
        </BaseButton>
      </div>

      <div class="divide-y divide-[var(--color-line)]">
        <div
          v-for="branch in branchStore.branches"
          :key="branch.id"
          class="p-4 sm:px-5 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
        >
          <div class="space-y-1 min-w-0">
            <div class="flex flex-wrap items-center gap-2">
              <p class="text-sm font-semibold text-[var(--color-ink)]">
                {{ branch.name }}
              </p>
              <span class="px-2 py-0.5 rounded-[5px] bg-[var(--color-bg)] border border-[var(--color-line)] font-mono text-[11px] font-semibold text-[var(--color-muted)]">
                {{ branch.code }}
              </span>
              <span
                v-if="branch.is_default"
                class="px-2 py-0.5 rounded-[5px] bg-[var(--color-accent-subtle)] text-[11px] font-semibold text-[var(--color-accent)]"
              >
                Main Default
              </span>
              <span
                v-if="branchStore.activeBranchId === branch.id"
                class="px-2 py-0.5 rounded-[5px] bg-[var(--color-leaf-bg)] text-[11px] font-semibold text-[var(--color-leaf-ink)]"
              >
                Editing
              </span>
              <span
                v-if="!branch.is_active"
                class="px-2 py-0.5 rounded-[5px] bg-[var(--color-berry-bg)] text-[11px] font-semibold text-[var(--color-berry-ink)]"
              >
                Inactive
              </span>
            </div>
            <p class="text-xs text-[var(--color-muted)]">
              {{ branch.address || 'No branch address yet' }} ·
              {{ branch.vat_enabled ? '12% VAT' : 'Non-VAT' }} ·
              {{ Number(branch.service_charge_rate || 0) }}% Service Charge
              <template v-if="branch.tables_count !== undefined">
                · {{ branch.tables_count }} tables
              </template>
            </p>
          </div>

          <div class="inline-flex items-center justify-end gap-2 shrink-0">
            <ActionMenu
              :items="getBranchActions(branch)"
              :label="`Actions for ${branch.name}`"
              @select="handleBranchAction(branch, $event)"
            />
          </div>
        </div>
      </div>
    </section>

    <!-- Create / Edit Branch Dialog -->
    <BaseDialog
      v-model="isBranchModalOpen"
      :title="editingBranchId ? 'Edit branch location' : 'Add new branch'"
      subtitle="Each branch has its own floor tables, staff assignments, orders, and receipts."
      max-width="md"
    >
      <form id="branch-editor-form" class="space-y-3" @submit.prevent="saveBranchModal">
        <div
          v-if="branchModalError"
          role="alert"
          class="px-3 py-2 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/45 text-xs font-semibold text-[var(--color-berry-ink)]"
        >
          {{ branchModalError }}
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
          <div class="sm:col-span-2 space-y-1">
            <label for="branch-name" class="block text-xs font-semibold text-[var(--color-ink)]">Branch name</label>
            <input
              id="branch-name"
              v-model="branchForm.name"
              type="text"
              required
              maxlength="120"
              placeholder="e.g. Makati Branch"
              class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            />
          </div>
          <div class="space-y-1">
            <label for="branch-code" class="block text-xs font-semibold text-[var(--color-ink)]">Branch code</label>
            <input
              id="branch-code"
              v-model="branchForm.code"
              type="text"
              required
              maxlength="20"
              placeholder="e.g. MKT"
              class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm font-mono uppercase text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="sm:col-span-2 space-y-1">
            <label for="branch-address" class="block text-xs font-semibold text-[var(--color-ink)]">Address</label>
            <input
              id="branch-address"
              v-model="branchForm.address"
              type="text"
              maxlength="255"
              placeholder="Optional branch street address"
              class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            />
          </div>
          <div class="space-y-1">
            <label for="branch-phone" class="block text-xs font-semibold text-[var(--color-ink)]">Contact phone</label>
            <input
              id="branch-phone"
              v-model="branchForm.contact_phone"
              type="text"
              maxlength="60"
              placeholder="Optional phone"
              class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            />
          </div>
          <div class="space-y-1">
            <label for="branch-tin" class="block text-xs font-semibold text-[var(--color-ink)]">TIN / Permit</label>
            <input
              id="branch-tin"
              v-model="branchForm.tin"
              type="text"
              maxlength="60"
              placeholder="Optional TIN"
              class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            />
          </div>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 pt-1">
          <div class="flex items-center justify-between gap-3 px-3 py-2 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)]">
            <span class="text-xs font-semibold text-[var(--color-ink)]">12% VAT enabled</span>
            <BaseSwitch v-model="branchForm.vat_enabled" aria-label="Branch 12% VAT enabled" />
          </div>
          <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)]">
            <label for="branch-sc" class="text-xs font-semibold text-[var(--color-ink)]">Service charge %</label>
            <input
              id="branch-sc"
              v-model.number="branchForm.service_charge_rate"
              type="number"
              min="0"
              max="25"
              step="0.5"
              class="w-16 px-2 py-1 rounded bg-[var(--color-surface)] border border-[var(--color-line)] text-xs font-semibold text-right tabular-nums"
            />
          </div>
        </div>

        <div class="flex flex-wrap items-center justify-between gap-3 pt-1">
          <label
            v-if="!editingBranchId"
            class="inline-flex items-center gap-2 text-xs font-medium text-[var(--color-ink)] cursor-pointer select-none"
          >
            <input
              v-model="branchForm.seed_default_tables"
              type="checkbox"
              class="w-4 h-4 accent-[var(--color-accent)] rounded cursor-pointer"
            />
            <span>Create 8 starter tables (T-01 to T-08)</span>
          </label>
          <div v-else class="flex items-center gap-2">
            <span class="text-xs font-semibold text-[var(--color-ink)]">Branch active</span>
            <BaseSwitch
              v-model="branchForm.is_active"
              :disabled="editingIsDefault"
              aria-label="Branch active status"
            />
          </div>
        </div>
      </form>

      <template #footer>
        <BaseButton variant="ghost" size="md" @click="isBranchModalOpen = false">
          Cancel
        </BaseButton>
        <BaseButton
          type="submit"
          form="branch-editor-form"
          variant="primary"
          size="md"
          :loading="branchStore.isSaving"
        >
          {{ editingBranchId ? 'Save branch' : 'Create branch' }}
        </BaseButton>
      </template>
    </BaseDialog>
  </main>
</template>

<script setup lang="ts">
import { ref, reactive, computed, watch, onMounted } from 'vue'
import { extractApiErrorMessage } from '@/services/api'
import { DEFAULT_SETTINGS } from '@/services/settingsService'
import { useAuthStore } from '@/stores/auth'
import { useBranchStore } from '@/stores/branch'
import { useSettingsStore } from '@/stores/settings'
import { useToastStore } from '@/stores/toast'
import type { Branch, Order, ReceiptPrintMode, StoreSetting } from '@/types'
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
import ActionMenu from '@/components/base/ActionMenu.vue'
import type { ActionMenuItem } from '@/components/base/ActionMenu.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'
import BaseSwitch from '@/components/base/BaseSwitch.vue'
import ReceiptSlip from '@/components/ReceiptSlip.vue'

const authStore = useAuthStore()
const branchStore = useBranchStore()
const settingsStore = useSettingsStore()
const toastStore = useToastStore()

const getBranchActions = (branch: Branch): ActionMenuItem[] => {
  const items: ActionMenuItem[] = []
  if (branchStore.activeBranchId !== branch.id) {
    items.push({ key: 'switch', label: 'Switch to branch', icon: 'check', tone: 'accent' })
  }
  items.push({ key: 'edit', label: 'Edit branch', icon: 'pencil' })
  if (!branch.is_default) {
    items.push({
      key: 'delete',
      label: 'Delete branch',
      icon: 'trash',
      tone: 'danger',
      dividerBefore: true,
    })
  }
  return items
}

const handleBranchAction = (branch: Branch, key: string) => {
  if (key === 'switch') void branchStore.setBranchScope(branch.id)
  else if (key === 'edit') openEditBranchModal(branch)
  else if (key === 'delete') confirmDeleteBranch(branch)
}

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
  await Promise.all([
    settingsStore.fetchSettings().catch(() => {}),
    branchStore.fetchBranches().catch(() => {}),
  ])
  syncFormFromStore()
  if (thermalSupported) {
    connectedPrinterLabel.value = await getConnectedThermalPrinterLabel().catch(() => null)
  }
})

watch(
  () => branchStore.scopeVersion,
  () => {
    syncFormFromStore()
  },
)

const isBranchModalOpen = ref(false)
const editingBranchId = ref<number | null>(null)
const editingIsDefault = ref(false)
const branchModalError = ref('')
const branchForm = reactive({
  name: '',
  code: '',
  address: '',
  contact_phone: '',
  tin: '',
  vat_enabled: true,
  service_charge_rate: 0,
  is_active: true,
  seed_default_tables: true,
})

const openCreateBranchModal = () => {
  editingBranchId.value = null
  editingIsDefault.value = false
  branchModalError.value = ''
  branchForm.name = ''
  branchForm.code = ''
  branchForm.address = ''
  branchForm.contact_phone = ''
  branchForm.tin = ''
  branchForm.vat_enabled = form.vat_enabled
  branchForm.service_charge_rate = Number(form.service_charge_rate || 0)
  branchForm.is_active = true
  branchForm.seed_default_tables = true
  isBranchModalOpen.value = true
}

const openEditBranchModal = (branch: Branch) => {
  editingBranchId.value = branch.id
  editingIsDefault.value = branch.is_default
  branchModalError.value = ''
  branchForm.name = branch.name
  branchForm.code = branch.code
  branchForm.address = branch.address ?? ''
  branchForm.contact_phone = branch.contact_phone ?? ''
  branchForm.tin = branch.tin ?? ''
  branchForm.vat_enabled = branch.vat_enabled
  branchForm.service_charge_rate = branch.service_charge_rate
  branchForm.is_active = branch.is_active
  branchForm.seed_default_tables = false
  isBranchModalOpen.value = true
}

const saveBranchModal = async () => {
  const cleanName = branchForm.name.trim()
  const cleanCode = branchForm.code.trim().toUpperCase().replace(/\s+/g, '-')
  if (cleanName.length < 2) {
    branchModalError.value = 'Please enter a branch name (at least 2 characters).'
    return
  }
  if (!/^[A-Z0-9_-]{2,20}$/.test(cleanCode)) {
    branchModalError.value = 'Branch code must be 2–20 letters/numbers (e.g. MKT, BGC-01).'
    return
  }
  branchModalError.value = ''

  try {
    if (editingBranchId.value) {
      const updated = await branchStore.updateBranch(editingBranchId.value, {
        name: cleanName,
        code: cleanCode,
        address: branchForm.address.trim() || null,
        contact_phone: branchForm.contact_phone.trim() || null,
        tin: branchForm.tin.trim() || null,
        vat_enabled: branchForm.vat_enabled,
        service_charge_rate: Math.max(0, Math.min(25, Number(branchForm.service_charge_rate || 0))),
        is_active: branchForm.is_active,
      })
      toastStore.success('Branch updated', `${updated.name} saved.`)
    } else {
      const created = await branchStore.createBranch({
        name: cleanName,
        code: cleanCode,
        address: branchForm.address.trim() || null,
        contact_phone: branchForm.contact_phone.trim() || null,
        tin: branchForm.tin.trim() || null,
        vat_enabled: branchForm.vat_enabled,
        service_charge_rate: Math.max(0, Math.min(25, Number(branchForm.service_charge_rate || 0))),
        seed_default_tables: branchForm.seed_default_tables,
      })
      toastStore.success('Branch added', `${created.name} is ready — use the sidebar switcher to manage it.`)
    }
    syncFormFromStore()
    isBranchModalOpen.value = false
  } catch (err: unknown) {
    branchModalError.value = extractApiErrorMessage(err, 'Could not save branch location.')
  }
}

const confirmDeleteBranch = async (branch: Branch) => {
  try {
    await branchStore.deleteBranch(branch.id)
    toastStore.info('Branch deleted', `${branch.name} was removed.`)
  } catch (err: unknown) {
    toastStore.error('Cannot delete branch', extractApiErrorMessage(err, 'Deactivate the branch instead.'))
  }
}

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
