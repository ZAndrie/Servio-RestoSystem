<template>
  <article
    class="rounded-[var(--radius-card)] border flex flex-col justify-between transition-ui overflow-hidden"
    :class="cardClasses"
  >
    <div>
      <!-- Ticket Header -->
      <header
        class="px-5 py-4 border-b flex items-start justify-between gap-3"
        :class="kds ? 'border-[var(--color-kds-line)]' : 'border-[var(--color-line)]'"
      >
        <div class="space-y-1 min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <span
              class="font-display font-bold tabular-nums"
              :class="kds ? 'text-xl text-[var(--color-kds-ink)]' : 'text-lg text-[var(--color-ink)]'"
            >
              {{ friendlyTable }}
            </span>
            <span
              v-if="order.order_type === 'takeout'"
              class="px-2 py-0.5 rounded-[var(--radius-input)] text-xs font-semibold border"
              :class="
                kds
                  ? 'bg-[var(--color-kds-surface-hover)] text-[var(--color-kds-honey)] border-[var(--color-kds-honey)]/40'
                  : 'bg-[var(--color-accent-subtle)] text-[var(--color-accent)] border-[var(--color-accent)]/35'
              "
            >
              Takeout
            </span>
            <span
              class="font-mono font-bold tabular-nums px-2 py-0.5 rounded-[6px]"
              :class="
                kds
                  ? 'text-base bg-[var(--color-kds-honey)]/20 text-[var(--color-kds-honey)] border border-[var(--color-kds-honey)]/40'
                  : 'text-xs bg-[var(--color-surface-alt)] text-[var(--color-ink)] border border-[var(--color-line)]'
              "
            >
              {{ order.order_ref }}
            </span>
            <span
              v-if="showBranchTag"
              class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded-[5px] border"
              :class="
                kds
                  ? 'bg-[var(--color-kds-bg)] border-[var(--color-kds-line)] text-[var(--color-kds-muted)]'
                  : 'bg-[var(--color-bg)] border-[var(--color-line)] text-[var(--color-muted)]'
              "
            >
              {{ order.branch?.code }}
            </span>
          </div>
          <p
            v-if="!kds"
            class="text-sm truncate"
            :class="'text-[var(--color-muted)]'"
          >
            {{ discreetServerName }}
          </p>
        </div>

        <div class="flex flex-col items-end gap-1.5 shrink-0">
          <div class="flex items-center gap-1.5">
            <span
              v-if="!kds && order.payment_status === 'unpaid'"
              class="inline-flex items-center px-2.5 py-1 rounded-[var(--radius-input)] bg-[var(--color-honey-bg)] text-[var(--color-honey-ink)] border border-[var(--color-honey)]/50 text-sm font-semibold"
            >
              Unpaid
            </span>
            <StatusBadge v-if="kds || order.payment_status === 'paid'" :status="order.status" :dark="kds" compact />
          </div>

          <span
            class="inline-flex items-center gap-1 tabular-nums text-sm font-medium px-2 py-0.5"
            :class="isOverdue ? (kds ? 'text-[var(--color-kds-berry)] font-bold' : 'text-[var(--color-berry-ink)] font-bold bg-[var(--color-berry-bg)] rounded-[var(--radius-input)]') : (kds ? 'text-[var(--color-kds-muted)]' : 'text-[var(--color-muted)]')"
          >
            <BaseIcon name="clock" :size="kds ? 15 : 14" />
            <span>{{ elapsedClock }}</span>
            <span v-if="isOverdue" class="ml-0.5">· Late</span>
          </span>
        </div>
      </header>

      <!-- Ticket Line Items (KDS >= 20px, leading 1.3) -->
      <ul
        class="px-5 py-4 divide-y"
        :class="kds ? 'divide-[var(--color-kds-line)]/70' : 'divide-[var(--color-line)]/80'"
      >
        <li
          v-for="(item, idx) in visibleItems"
          :key="`${item.menu_item_id}-${idx}`"
          class="py-2.5 first:pt-0 last:pb-0"
        >
          <div class="flex items-baseline justify-between gap-3">
            <div class="flex items-baseline gap-2.5 min-w-0">
              <span
                class="font-bold tabular-nums shrink-0"
                :class="
                  kds
                    ? 'text-xl text-[var(--color-kds-honey)]'
                    : 'text-base text-[var(--color-accent)]'
                "
              >
                {{ item.quantity }}×
              </span>
              <span
                class="font-bold leading-ticket text-pretty"
                :class="
                  kds
                    ? 'text-xl text-[var(--color-kds-ink)]'
                    : 'text-base text-[var(--color-ink)]'
                "
              >
                {{ item.name }}
              </span>
            </div>

            <span
              v-if="!kds"
              class="text-sm font-semibold tabular-nums text-right text-[var(--color-muted)] shrink-0"
            >
              {{ formatCurrency(item.unit_price * item.quantity) }}
            </span>
          </div>

          <p
            v-if="item.notes"
            class="mt-1.5 ml-8 px-3 py-1.5 rounded-[var(--radius-input)] text-pretty prose-measure"
            :class="
              kds
                ? 'bg-[var(--color-kds-honey)]/15 text-[var(--color-kds-honey)] text-base font-semibold leading-ticket'
                : 'bg-[var(--color-honey-bg)] text-[var(--color-honey-ink)] text-sm leading-snug'
            "
          >
            Note: {{ item.notes }}
          </p>
        </li>
      </ul>

      <div v-if="!kds && hiddenCount > 0" class="px-5 pb-3">
        <button
          type="button"
          class="touch-extend-44 text-sm font-bold text-[var(--color-accent)] hover:underline cursor-pointer"
          @click="showAllItems = !showAllItems"
        >
          {{ showAllItems ? 'Show fewer dishes' : `Show ${hiddenCount} more ${hiddenCount === 1 ? 'dish' : 'dishes'}` }}
        </button>
      </div>
    </div>

    <footer
      class="px-5 py-4 border-t space-y-3"
      :class="kds ? 'border-[var(--color-kds-line)] bg-[var(--color-kds-bg)]/40' : 'border-[var(--color-line)] bg-[var(--color-bg)]/60'"
    >
      <div v-if="!kds" class="space-y-1">
        <div v-if="order.discount_amount > 0" class="flex items-baseline justify-between gap-2 text-sm text-[var(--color-leaf-ink)]">
          <span>{{ discountLabel }}</span>
          <span class="tabular-nums font-semibold">−{{ formatCurrency(order.discount_amount) }}</span>
        </div>
        <div class="flex items-baseline justify-between gap-2">
          <span class="text-sm text-[var(--color-muted)]">
            Order total ({{ totalUnits }} {{ totalUnits === 1 ? 'item' : 'items' }})
          </span>
          <span class="servio-total-numeral text-lg font-bold text-[var(--color-ink)] text-right">
            {{ formatCurrency(order.total) }}
          </span>
        </div>
      </div>

      <div v-if="$slots.actions" class="flex flex-wrap items-center gap-2">
        <slot name="actions" />
      </div>
    </footer>
  </article>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import type { Order } from '@/types'
import { useBranchStore } from '@/stores/branch'
import { useTicker } from '@/composables/useTicker'
import { formatCurrency, formatDiscreetStaffName, formatElapsedClock, formatOrderTarget, getElapsedMinutes } from '@/utils/format'
import { formatDiscountLabel } from '@/utils/pricing'
import StatusBadge from '@/components/base/StatusBadge.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

const props = withDefaults(
  defineProps<{
    order: Order
    kds?: boolean
    highlight?: boolean
  }>(),
  {
    kds: false,
    highlight: false,
  },
)

const branchStore = useBranchStore()
const { now, start, stop } = useTicker()
const showAllItems = ref(false)
const showBranchTag = computed(
  () =>
    branchStore.hasMultipleBranches &&
    branchStore.activeBranchId === null &&
    Boolean(props.order.branch?.code),
)

onMounted(start)
onUnmounted(stop)

const friendlyTable = computed(() => formatOrderTarget(props.order))

const discountLabel = computed(() => formatDiscountLabel(props.order.discount_type))

const discreetServerName = computed(() => formatDiscreetStaffName(props.order.server_name))

const timerAnchor = computed(() => props.order.paid_at || props.order.created_at)

const elapsedClock = computed(() => formatElapsedClock(timerAnchor.value, now.value))

const isOverdue = computed(
  () =>
    props.order.payment_status === 'paid' &&
    ['pending', 'preparing'].includes(props.order.status) &&
    getElapsedMinutes(timerAnchor.value, now.value) >= 10,
)

const totalUnits = computed(() =>
  props.order.items.reduce((sum, item) => sum + item.quantity, 0),
)

const visibleItems = computed(() => {
  if (props.kds || showAllItems.value || props.order.items.length <= 4) {
    return props.order.items
  }
  return props.order.items.slice(0, 4)
})

const hiddenCount = computed(() => Math.max(0, props.order.items.length - 4))

const cardClasses = computed(() => {
  if (props.kds) {
    if (props.highlight) {
      return 'bg-[var(--color-kds-surface)] border-[var(--color-kds-honey)] ring-2 ring-[var(--color-kds-honey)]/55 shadow-[0_0_24px_-6px_rgba(251,191,36,0.45)]'
    }
    return isOverdue.value
      ? 'bg-[var(--color-kds-surface)] border-[var(--color-kds-berry)]'
      : 'bg-[var(--color-kds-surface)] border-[var(--color-kds-line)]'
  }
  if (props.order.status === 'ready') {
    return 'bg-[var(--color-surface)] border-[var(--color-leaf)] shadow-[var(--shadow-card)]'
  }
  if (isOverdue.value) {
    return 'bg-[var(--color-surface)] border-[var(--color-berry)]/70 shadow-[var(--shadow-card)]'
  }
  return 'bg-[var(--color-surface)] border-[var(--color-line)] shadow-[var(--shadow-card)]'
})
</script>
