<template>
  <!-- 80mm Monochrome Thermal Print Roll -->
  <div
    v-if="forPrint"
    class="receipt-slip-print w-full font-mono text-[12px] leading-[1.45] text-black tabular-nums"
  >
    <div class="text-center space-y-0.5 pb-3 border-b border-dashed border-black">
      <p class="text-base font-semibold tracking-wide uppercase">
        {{ storeSettings.restaurant_name || 'SERVIO KITCHEN' }}
      </p>
      <p v-if="storeSettings.branch_address">{{ storeSettings.branch_address }}</p>
      <p class="font-bold uppercase tracking-wider pt-1">Order Reference Slip</p>
    </div>

    <div class="my-3 py-3 px-2 text-center border-2 border-dashed border-black rounded-[6px]">
      <p class="text-[10px] uppercase tracking-[0.12em] font-semibold">Reference Number</p>
      <p class="text-2xl font-bold tracking-wider mt-0.5">{{ order.order_ref }}</p>
      <p class="text-[10px] mt-1 font-medium">Cashier Payment &amp; Kitchen Order Ref</p>
    </div>

    <div class="py-2.5 space-y-1 border-y border-dashed border-black">
      <div class="flex justify-between gap-2">
        <span>{{ order.order_type === 'takeout' ? 'Service' : 'Table' }}</span>
        <span class="font-semibold">{{ order.order_type === 'takeout' ? 'Takeout' : order.table_number }}</span>
      </div>
      <div v-if="order.customer_name" class="flex justify-between gap-2">
        <span>Guest</span>
        <span class="font-semibold text-right">{{ order.customer_name }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span>Taken by</span>
        <span>{{ formatDiscreetStaffName(order.server_name) }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span>Time</span>
        <span class="text-right">{{ formatDateTimePH(order.created_at) }}</span>
      </div>
    </div>

    <div class="py-3 space-y-2 border-b border-dashed border-black">
      <div class="flex justify-between uppercase font-semibold">
        <span>Qty Item</span>
        <span>Amount</span>
      </div>
      <div v-for="(item, idx) in order.items" :key="`${item.menu_item_id}-${idx}`" class="space-y-0.5 break-inside-avoid">
        <div class="flex justify-between gap-2 items-baseline">
          <span class="break-words">{{ item.quantity }}x {{ item.name }}</span>
          <span class="text-right shrink-0">{{ formatCurrency(item.unit_price * item.quantity) }}</span>
        </div>
        <div v-if="item.notes" class="pl-3 italic break-words">Note: {{ item.notes }}</div>
      </div>
    </div>

    <div class="py-3 space-y-1 border-b border-dashed border-black">
      <div v-if="order.discount_amount > 0" class="flex justify-between gap-2">
        <span>Discount</span>
        <span class="text-right">-{{ formatCurrency(order.discount_amount) }}</span>
      </div>
      <div v-if="order.service_charge && order.service_charge > 0" class="flex justify-between gap-2">
        <span>Service Charge</span>
        <span class="text-right">{{ formatCurrency(order.service_charge) }}</span>
      </div>
      <div class="flex justify-between gap-2 text-sm font-bold pt-0.5">
        <span>AMOUNT DUE</span>
        <span class="text-right">{{ formatCurrency(order.total) }}</span>
      </div>
    </div>

    <div class="pt-3 text-center space-y-1">
      <p class="font-bold uppercase text-xs">UNPAID — PRESENT TO CASHIER</p>
      <p>Give this reference number to the Cashier to settle payment and send your order to the Kitchen.</p>
    </div>
  </div>

  <!-- Wide Two-Column On-Screen Preview (Eliminates vertical modal scrollbars on laptops) -->
  <div
    v-else
    class="w-full rounded-[var(--radius-input)] bg-[var(--color-bg)]/60 border border-[var(--color-line)] font-mono text-xs leading-[1.4] text-[var(--color-ink)] tabular-nums grid grid-cols-1 md:grid-cols-12 overflow-hidden"
  >
    <!-- Left Column: Store Header, Highlighted Reference Badge & Ticket Meta -->
    <div class="md:col-span-5 bg-[var(--color-surface)] p-4 flex flex-col justify-between gap-3 border-b md:border-b-0 md:border-r border-dashed border-[var(--color-line-strong)]">
      <div class="text-center space-y-1">
        <p class="text-sm font-bold tracking-wide uppercase">
          {{ storeSettings.restaurant_name || 'SERVIO KITCHEN' }}
        </p>
        <p v-if="storeSettings.branch_address" class="text-[11px] text-[var(--color-muted)]">
          {{ storeSettings.branch_address }}
        </p>
        <div class="mt-2 py-2.5 px-2 text-center border-2 border-dashed border-[var(--color-accent)] bg-[var(--color-accent-subtle)]/45 rounded-[6px]">
          <p class="text-[10px] uppercase tracking-[0.12em] font-semibold text-[var(--color-muted)]">
            Reference Number
          </p>
          <p class="text-2xl font-bold tracking-wider mt-0.5 text-[var(--color-accent)]">
            {{ order.order_ref }}
          </p>
          <p class="text-[10px] mt-0.5 font-medium text-[var(--color-muted)]">
            Cashier Payment &amp; Kitchen Order Ref
          </p>
        </div>
      </div>

      <div class="pt-2.5 border-t border-dashed border-[var(--color-line-strong)] space-y-1">
        <div class="flex justify-between gap-2">
          <span class="text-[var(--color-muted)]">{{ order.order_type === 'takeout' ? 'Service' : 'Table' }}</span>
          <span class="font-semibold">{{ order.order_type === 'takeout' ? 'Takeout' : order.table_number }}</span>
        </div>
        <div v-if="order.customer_name" class="flex justify-between gap-2">
          <span class="text-[var(--color-muted)]">Guest</span>
          <span class="font-semibold text-right">{{ order.customer_name }}</span>
        </div>
        <div class="flex justify-between gap-2">
          <span class="text-[var(--color-muted)]">Taken by</span>
          <span>{{ formatDiscreetStaffName(order.server_name) }}</span>
        </div>
        <div class="flex justify-between gap-2">
          <span class="text-[var(--color-muted)]">Time</span>
          <span class="text-right">{{ formatDateTimePH(order.created_at) }}</span>
        </div>
      </div>
    </div>

    <!-- Right Column: Ordered Items, Totals & Cashier Instruction -->
    <div class="md:col-span-7 bg-[var(--color-surface)] p-4 flex flex-col justify-between gap-3">
      <div class="space-y-1.5">
        <div class="flex justify-between uppercase text-[var(--color-muted)] font-semibold pb-1 border-b border-dashed border-[var(--color-line-strong)]">
          <span>Qty Item</span>
          <span>Amount</span>
        </div>
        <div v-for="(item, idx) in order.items" :key="`scr-${item.menu_item_id}-${idx}`" class="space-y-0.5">
          <div class="flex justify-between gap-2 items-baseline">
            <span class="truncate">{{ item.quantity }}x {{ item.name }}</span>
            <span class="text-right shrink-0">{{ formatCurrency(item.unit_price * item.quantity) }}</span>
          </div>
          <div v-if="item.notes" class="pl-3 italic text-[var(--color-muted)] break-words">
            Note: {{ item.notes }}
          </div>
        </div>
      </div>

      <div class="space-y-2.5 pt-2 border-t border-dashed border-[var(--color-line-strong)]">
        <div class="space-y-0.5">
          <div v-if="order.discount_amount > 0" class="flex justify-between gap-2">
            <span class="text-[var(--color-muted)]">Discount</span>
            <span class="text-right">-{{ formatCurrency(order.discount_amount) }}</span>
          </div>
          <div v-if="order.service_charge && order.service_charge > 0" class="flex justify-between gap-2">
            <span class="text-[var(--color-muted)]">Service Charge</span>
            <span class="text-right">{{ formatCurrency(order.service_charge) }}</span>
          </div>
          <div class="flex justify-between gap-2 text-sm font-bold pt-0.5">
            <span>AMOUNT DUE</span>
            <span class="text-right text-[var(--color-ink)]">{{ formatCurrency(order.total) }}</span>
          </div>
        </div>

        <div class="px-3 py-2 rounded-[6px] bg-[var(--color-bg)] border border-[var(--color-line)] text-center space-y-0.5">
          <p class="font-bold uppercase text-[11px] text-[var(--color-ink)]">UNPAID — PRESENT TO CASHIER</p>
          <p class="text-[11px] text-[var(--color-muted)] leading-snug">
            Present this reference number to the Cashier to pay and fire to the Kitchen.
          </p>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { Order } from '@/types'
import { useSettingsStore } from '@/stores/settings'
import { formatCurrency, formatDateTimePH, formatDiscreetStaffName } from '@/utils/format'

withDefaults(
  defineProps<{
    order: Order
    forPrint?: boolean
  }>(),
  {
    forPrint: false,
  },
)

const settingsStore = useSettingsStore()
const storeSettings = computed(() => settingsStore.settings)
</script>
