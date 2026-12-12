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
      <p v-if="storeSettings.tagline" :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">
        {{ storeSettings.tagline }}
      </p>
      <p v-if="storeSettings.branch_address" :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">
        {{ storeSettings.branch_address }}
      </p>
      <p v-if="storeSettings.contact_phone" :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">
        {{ storeSettings.contact_phone }}
      </p>
      <p v-if="storeSettings.tin" :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">
        TIN: {{ storeSettings.tin }}
      </p>
      <p :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Official Order Receipt</p>
    </div>

    <!-- Ticket Meta -->
    <div
      class="py-3 space-y-1 border-b border-dashed"
      :class="forPrint ? 'border-black' : 'border-[var(--color-line-strong)]'"
    >
      <div class="flex justify-between gap-2">
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Order</span>
        <span class="font-semibold">{{ order.order_ref }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">
          {{ order.order_type === 'takeout' ? 'Type' : 'Table' }}
        </span>
        <span class="font-semibold">{{ order.order_type === 'takeout' ? 'Takeout' : order.table_number }}</span>
      </div>
      <div v-if="order.customer_name" class="flex justify-between gap-2">
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Guest</span>
        <span class="font-semibold text-right">{{ order.customer_name }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Server</span>
        <span>{{ formatDiscreetStaffName(order.server_name) }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Date</span>
        <span class="text-right">{{ formatDateTimePH(order.paid_at || order.created_at) }}</span>
      </div>
    </div>

    <!-- Snapshotted Line Items -->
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
      class="py-3 space-y-1 border-b border-dashed"
      :class="forPrint ? 'border-black' : 'border-[var(--color-line-strong)]'"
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

      <div class="flex justify-between gap-2 text-sm font-semibold pt-1">
        <span>TOTAL DUE</span>
        <span class="text-right">{{ formatCurrency(order.total) }}</span>
      </div>

      <template v-if="chargeLegs.length > 0">
        <div
          v-for="(leg, idx) in chargeLegs"
          :key="`leg-${idx}`"
          class="pt-1 space-y-0.5"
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
        <div v-if="order.payment_method" class="flex justify-between gap-2 pt-1.5">
          <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Method</span>
          <span class="uppercase font-semibold">{{ order.payment_method }}</span>
        </div>

        <div v-if="order.amount_paid != null" class="flex justify-between gap-2">
          <span :class="forPrint ? 'text-black' : 'text-[var(--color-muted)]'">Tendered</span>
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
          class="flex justify-between gap-2 pt-1"
        >
          <span>Refund ({{ refLeg.payment_method.toUpperCase() }})</span>
          <span class="text-right">-{{ formatCurrency(refLeg.amount) }}</span>
        </div>
      </template>
    </div>

    <!-- Warm Footer Copy -->
    <div class="pt-3 text-center space-y-1">
      <p class="font-semibold text-sm">{{ storeSettings.receipt_footer || 'Salamat po! Thank you for dining with us.' }}</p>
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
