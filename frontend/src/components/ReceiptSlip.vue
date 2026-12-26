<template>
  <div
    :class="
      forPrint
        ? 'receipt-slip-print w-full font-mono text-[12px] leading-[1.45] text-black tabular-nums'
        : 'mx-auto w-full bg-[var(--color-surface)] border border-[var(--color-line)] rounded-[var(--radius-input)] p-3 font-mono text-[11px] leading-[1.35] text-[var(--color-ink)] tabular-nums'
    "
  >
    <!-- Header -->
    <div
      class="text-center border-b border-dashed"
      :class="forPrint ? 'pb-3 space-y-0.5 border-black' : 'pb-1.5 space-y-0.5 border-[var(--color-line-strong)]'"
    >
      <p :class="forPrint ? 'text-base' : 'text-sm'" class="font-semibold tracking-wide uppercase">
        {{ storeSettings.restaurant_name || 'SERVIO KITCHEN' }}
      </p>
      <p v-if="storeSettings.tagline" :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">
        {{ storeSettings.tagline }}
      </p>
      <p v-if="forPrint && storeSettings.branch_address" class="text-black">
        {{ storeSettings.branch_address }}
      </p>
      <p v-if="forPrint && storeSettings.contact_phone" class="text-black">
        {{ storeSettings.contact_phone }}
      </p>
      <p
        v-if="!forPrint && (storeSettings.branch_address || storeSettings.contact_phone)"
        class="text-[var(--color-muted)]"
      >
        {{ [storeSettings.branch_address, storeSettings.contact_phone].filter(Boolean).join(' · ') }}
      </p>
      <p v-if="storeSettings.tin" :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">
        TIN: {{ storeSettings.tin }}
      </p>
      <p
        :class="forPrint ? 'text-black' : 'text-[10px] font-semibold uppercase tracking-wider text-[var(--color-muted)] pt-0.5'"
      >
        Order Slip · Customer Copy
      </p>
    </div>

    <!-- Ticket Meta -->
    <div
      class="border-b border-dashed"
      :class="forPrint ? 'py-3 space-y-1 border-black' : 'py-1.5 border-[var(--color-line-strong)]'"
    >
      <template v-if="forPrint">
        <div class="flex justify-between gap-2">
          <span class="text-black">Order</span>
          <span class="font-semibold">{{ order.order_ref }}</span>
        </div>
        <div class="flex justify-between gap-2">
          <span class="text-black">
            {{ order.order_type === 'takeout' ? 'Type' : 'Table' }}
          </span>
          <span class="font-semibold">{{ order.order_type === 'takeout' ? 'Takeout' : order.table_number }}</span>
        </div>
        <div v-if="order.customer_name" class="flex justify-between gap-2">
          <span class="text-black">Guest</span>
          <span class="font-semibold text-right">{{ order.customer_name }}</span>
        </div>
        <div class="flex justify-between gap-2">
          <span class="text-black">Staff</span>
          <span>{{ formatDiscreetStaffName(order.server_name) }}</span>
        </div>
        <div class="flex justify-between gap-2">
          <span class="text-black">Date</span>
          <span class="text-right">{{ formatDateTimePH(order.paid_at || order.created_at) }}</span>
        </div>
      </template>

      <div v-else class="grid grid-cols-12 gap-x-3 gap-y-0.5">
        <div class="col-span-5 flex items-baseline justify-between gap-1.5 min-w-0">
          <span class="text-[var(--color-muted)] shrink-0">Order</span>
          <span class="font-semibold truncate">{{ order.order_ref }}</span>
        </div>
        <div class="col-span-7 flex items-baseline justify-between gap-1.5 min-w-0">
          <span class="text-[var(--color-muted)] shrink-0">
            {{ order.order_type === 'takeout' ? 'Type' : 'Table' }}
          </span>
          <span class="font-semibold truncate">{{ order.order_type === 'takeout' ? 'Takeout' : order.table_number }}</span>
        </div>
        <div class="col-span-5 flex items-baseline justify-between gap-1.5 min-w-0">
          <span class="text-[var(--color-muted)] shrink-0">Staff</span>
          <span class="truncate">{{ formatDiscreetStaffName(order.server_name) }}</span>
        </div>
        <div class="col-span-7 flex items-baseline justify-between gap-1.5 min-w-0">
          <span class="text-[var(--color-muted)] shrink-0">Date</span>
          <span class="text-right whitespace-nowrap">{{ formatDateTimePH(order.paid_at || order.created_at) }}</span>
        </div>
        <div v-if="order.customer_name" class="col-span-12 flex items-baseline justify-between gap-2 min-w-0">
          <span class="text-[var(--color-muted)] shrink-0">Guest</span>
          <span class="font-semibold text-right truncate">{{ order.customer_name }}</span>
        </div>
      </div>
    </div>

    <!-- Snapshotted Line Items -->
    <div
      class="border-b border-dashed"
      :class="forPrint ? 'py-3 space-y-2 border-black' : 'py-1.5 space-y-0.5 border-[var(--color-line-strong)]'"
    >
      <div
        class="flex justify-between uppercase"
        :class="forPrint ? 'text-black font-semibold' : 'text-[10px] font-semibold text-[var(--color-muted)]'"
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
          <span class="break-words">{{ item.quantity }}x {{ item.name }}</span>
          <span class="text-right shrink-0">{{ formatCurrency(item.unit_price * item.quantity) }}</span>
        </div>
        <div
          v-if="item.quantity > 1"
          class="pl-3"
          :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'"
        >
          @ {{ formatCurrency(item.unit_price) }} each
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

    <!-- Totals & Tender Breakdown -->
    <div
      class="border-b border-dashed"
      :class="forPrint ? 'py-3 space-y-1 border-black' : 'py-1.5 space-y-0.5 border-[var(--color-line-strong)]'"
    >
      <div
        v-if="order.subtotal && (order.discount_amount > 0 || order.vat_amount > 0)"
        class="flex justify-between gap-2"
      >
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Subtotal</span>
        <span class="text-right">{{ formatCurrency(order.subtotal) }}</span>
      </div>

      <div
        v-if="order.discount_amount > 0"
        class="flex justify-between gap-2"
      >
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">
          {{ discountShortLabel }}
        </span>
        <span class="text-right">-{{ formatCurrency(order.discount_amount) }}</span>
      </div>

      <div v-if="storeSettings.vat_enabled || order.vat_amount > 0" class="flex justify-between gap-2">
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">
          {{ order.discount_type === 'senior' || order.discount_type === 'pwd' ? 'VAT (Exempt)' : '12% VAT (incl.)' }}
        </span>
        <span class="text-right">{{ formatCurrency(order.vat_amount) }}</span>
      </div>
      <div v-else class="flex justify-between gap-2">
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Tax Status</span>
        <span class="text-right">Non-VAT</span>
      </div>

      <div
        v-if="order.service_charge && order.service_charge > 0"
        class="flex justify-between gap-2"
      >
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Service Charge</span>
        <span class="text-right">{{ formatCurrency(order.service_charge) }}</span>
      </div>

      <div class="flex justify-between gap-2 font-semibold pt-0.5" :class="forPrint ? 'text-sm' : 'text-xs'">
        <span>TOTAL DUE</span>
        <span class="text-right">{{ formatCurrency(order.total) }}</span>
      </div>

      <template v-if="chargeLegs.length > 0">
        <div
          v-for="(leg, idx) in chargeLegs"
          :key="`leg-${idx}`"
          class="space-y-0.5"
          :class="forPrint ? 'pt-1' : 'pt-0.5'"
        >
          <div class="flex justify-between gap-2">
            <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">
              Paid ({{ leg.payment_method.toUpperCase() }})
            </span>
            <span class="text-right font-semibold">{{ formatCurrency(leg.tendered_amount) }}</span>
          </div>
          <div v-if="leg.reference_no" class="flex justify-between gap-2 pl-2">
            <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Ref</span>
            <span class="text-right">{{ leg.reference_no }}</span>
          </div>
        </div>
      </template>

      <template v-else>
        <div v-if="order.payment_method" class="flex justify-between gap-2" :class="forPrint ? 'pt-1.5' : 'pt-0.5'">
          <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Method</span>
          <span class="uppercase font-semibold">{{ order.payment_method }}</span>
        </div>

        <div v-if="order.amount_paid != null" class="flex justify-between gap-2">
          <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Amount Paid</span>
          <span class="text-right">{{ formatCurrency(order.amount_paid) }}</span>
        </div>
      </template>

      <div v-if="order.change_amount != null" class="flex justify-between gap-2 font-semibold">
        <span>Change</span>
        <span class="text-right">{{ formatCurrency(order.change_amount) }}</span>
      </div>

      <template v-if="refundLegs.length > 0">
        <div
          v-for="(refLeg, idx) in refundLegs"
          :key="`ref-${idx}`"
          class="flex justify-between gap-2 pt-0.5"
        >
          <span>Refund ({{ refLeg.payment_method.toUpperCase() }})</span>
          <span class="text-right">-{{ formatCurrency(refLeg.amount) }}</span>
        </div>
      </template>
    </div>

    <!-- Warm Footer Copy & Non-Invoice Disclaimer -->
    <div :class="forPrint ? 'pt-3 space-y-1' : 'pt-1.5 space-y-0.5'" class="text-center">
      <p :class="forPrint ? 'text-sm' : 'text-[11px]'" class="font-semibold">{{ storeSettings.receipt_footer || 'Salamat po! Thank you for dining with us.' }}</p>
      <p
        :class="forPrint ? 'text-[10px] font-semibold text-black' : 'text-[9px] font-medium text-[var(--color-muted)]'"
        class="uppercase tracking-wider"
      >
        THIS IS NOT AN OFFICIAL RECEIPT / SALES INVOICE
      </p>
    </div>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { Order, StoreSetting } from '@/types'
import { useSettingsStore } from '@/stores/settings'
import { formatCurrency, formatDateTimePH, formatDiscreetStaffName } from '@/utils/format'

const props = withDefaults(
  defineProps<{
    order: Order
    forPrint?: boolean
    settingsOverride?: Partial<StoreSetting>
  }>(),
  {
    forPrint: false,
    settingsOverride: undefined,
  },
)

const settingsStore = useSettingsStore()

const storeSettings = computed(() => ({
  ...settingsStore.settings,
  ...(props.settingsOverride ?? {}),
}))

const chargeLegs = computed(() =>
  (props.order.payments ?? []).filter((p) => p.type === 'charge'),
)

const refundLegs = computed(() =>
  (props.order.payments ?? []).filter((p) => p.type === 'refund'),
)

const discountShortLabel = computed(() => {
  if (props.order.discount_type === 'senior') return 'Senior Disc (20%)'
  if (props.order.discount_type === 'pwd') return 'PWD Disc (20%)'
  if (props.order.discount_type === 'promo') return 'Promo Discount'
  return 'Discount'
})
</script>
