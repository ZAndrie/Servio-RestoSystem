<template>
  <div
    :class="
      forPrint
        ? 'receipt-slip-print w-full font-mono text-[12px] leading-[1.45] text-black tabular-nums'
        : 'mx-auto w-full max-w-[42ch] bg-[var(--color-surface)] border border-[var(--color-line)] rounded-[var(--radius-input)] p-5 font-mono text-xs leading-[1.45] text-[var(--color-ink)] tabular-nums'
    "
  >
    <!-- Header -->
    <div
      class="text-center space-y-0.5 pb-3 border-b border-dashed"
      :class="forPrint ? 'border-black' : 'border-[var(--color-line-strong)]'"
    >
      <p class="text-base font-semibold tracking-wide uppercase">
        {{ storeSettings.restaurant_name || 'SERVIO KITCHEN' }}
      </p>
      <p v-if="storeSettings.branch_address" :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">
        {{ storeSettings.branch_address }}
      </p>
      <p class="font-bold uppercase tracking-wider pt-1">
        Order Reference Slip
      </p>
    </div>

    <!-- Prominent Reference Number Box (Used by Cashier & Kitchen) -->
    <div
      class="my-3 py-3 px-2 text-center border-2 border-dashed rounded-[6px]"
      :class="forPrint ? 'border-black' : 'border-[var(--color-accent)] bg-[var(--color-accent-subtle)]/40'"
    >
      <p
        class="text-[10px] uppercase tracking-[0.12em] font-semibold"
        :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'"
      >
        Reference Number
      </p>
      <p
        class="text-2xl font-bold tracking-wider mt-0.5"
        :class="forPrint ? 'text-black' : 'text-[var(--color-accent)]'"
      >
        {{ order.order_ref }}
      </p>
      <p
        class="text-[10px] mt-1 font-medium"
        :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'"
      >
        Cashier Payment &amp; Kitchen Order Ref
      </p>
    </div>

    <!-- Ticket Meta -->
    <div
      class="py-2.5 space-y-1 border-y border-dashed"
      :class="forPrint ? 'border-black' : 'border-[var(--color-line-strong)]'"
    >
      <div class="flex justify-between gap-2">
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">
          {{ order.order_type === 'takeout' ? 'Service' : 'Table' }}
        </span>
        <span class="font-semibold">
          {{ order.order_type === 'takeout' ? 'Takeout' : order.table_number }}
        </span>
      </div>
      <div v-if="order.customer_name" class="flex justify-between gap-2">
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Guest</span>
        <span class="font-semibold text-right">{{ order.customer_name }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Taken by</span>
        <span>{{ formatDiscreetStaffName(order.server_name) }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Time</span>
        <span class="text-right">{{ formatDateTimePH(order.created_at) }}</span>
      </div>
    </div>

    <!-- Ordered Items -->
    <div
      class="py-3 space-y-2 border-b border-dashed"
      :class="forPrint ? 'border-black' : 'border-[var(--color-line-strong)]'"
    >
      <div
        class="flex justify-between uppercase"
        :class="forPrint ? 'text-black font-semibold' : 'text-[var(--color-muted)]'"
      >
        <span>Qty Item</span>
        <span>Amount</span>
      </div>
      <div
        v-for="(item, idx) in order.items"
        :key="`${item.menu_item_id}-${idx}`"
        class="space-y-0.5 break-inside-avoid"
      >
        <div class="flex justify-between gap-2 items-baseline">
          <span :class="forPrint ? 'break-words' : 'truncate'">{{ item.quantity }}x {{ item.name }}</span>
          <span class="text-right shrink-0">{{ formatCurrency(item.unit_price * item.quantity) }}</span>
        </div>
        <div
          v-if="item.notes"
          class="pl-3 italic break-words"
          :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'"
        >
          Note: {{ item.notes }}
        </div>
      </div>
    </div>

    <!-- Estimated Bill Summary -->
    <div
      class="py-3 space-y-1 border-b border-dashed"
      :class="forPrint ? 'border-black' : 'border-[var(--color-line-strong)]'"
    >
      <div v-if="order.discount_amount > 0" class="flex justify-between gap-2">
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Discount</span>
        <span class="text-right">-{{ formatCurrency(order.discount_amount) }}</span>
      </div>
      <div v-if="order.service_charge && order.service_charge > 0" class="flex justify-between gap-2">
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Service Charge</span>
        <span class="text-right">{{ formatCurrency(order.service_charge) }}</span>
      </div>
      <div class="flex justify-between gap-2 text-sm font-bold pt-0.5">
        <span>AMOUNT DUE</span>
        <span class="text-right">{{ formatCurrency(order.total) }}</span>
      </div>
    </div>

    <!-- Cashier Payment Instructions -->
    <div class="pt-3 text-center space-y-1">
      <p class="font-bold uppercase text-xs">
        UNPAID — PRESENT TO CASHIER
      </p>
      <p :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">
        Give this reference number to the Cashier to settle payment and send your order to the Kitchen.
      </p>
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
