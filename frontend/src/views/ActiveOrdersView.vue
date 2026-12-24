<template>
  <main class="servio-page servio-stack">
    <!-- Header -->
    <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
      <div class="space-y-1 min-w-0">
        <h1 class="servio-page-title text-[var(--color-ink)]">
          Orders
        </h1>
        <p class="servio-compact-hide-sub text-sm sm:text-base text-[var(--color-muted)] text-pretty">
          See what the kitchen is cooking and which orders are ready to serve or pick up.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <BaseButton variant="outline" size="md" icon="cart" @click="startTakeout">
          New Takeout
        </BaseButton>
        <BaseButton
          v-if="authStore.canManageTables"
          variant="primary"
          size="md"
          icon="table"
          @click="router.push('/tables')"
        >
          Choose a table
        </BaseButton>
        <BaseButton
          v-else
          variant="primary"
          size="md"
          icon="dish"
          @click="router.push('/pos')"
        >
          Take Order
        </BaseButton>
      </div>
    </header>

    <!-- Mode Switcher: Live Active Orders vs Past Orders & Receipts Archive -->
    <div
      v-if="!authStore.isKitchen"
      role="tablist"
      aria-label="Order view mode"
      class="inline-flex p-1 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] gap-1"
    >
      <button
        type="button"
        role="tab"
        :aria-selected="viewMode === 'active'"
        class="min-h-[38px] px-4 rounded-[var(--radius-input)] text-sm font-semibold transition-ui cursor-pointer"
        :class="
          viewMode === 'active'
            ? 'bg-[#0F1115] text-white'
            : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'
        "
        @click="switchViewMode('active')"
      >
        Active Orders ({{ ordersStore.activeOrders.length }})
      </button>
      <button
        type="button"
        role="tab"
        :aria-selected="viewMode === 'archive'"
        class="min-h-[38px] px-4 rounded-[var(--radius-input)] text-sm font-semibold transition-ui cursor-pointer inline-flex items-center gap-1.5"
        :class="
          viewMode === 'archive'
            ? 'bg-[#0F1115] text-white'
            : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'
        "
        @click="switchViewMode('archive')"
      >
        <BaseIcon name="receipt" :size="14" />
        <span>Past Orders &amp; Receipts</span>
      </button>
    </div>

    <template v-if="viewMode === 'active'">
    <!-- Ready-for-Pickup Callout Banner (calm, high signal, one dominant alert) -->
    <section
      v-if="ordersStore.kdsReadyOrders.length > 0"
      aria-label="Ready for pickup"
      class="rounded-[var(--radius-card)] bg-[var(--color-leaf-bg)] border border-[var(--color-leaf)]/50 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
    >
      <div class="flex items-center gap-3">
        <span class="w-10 h-10 rounded-[var(--radius-input)] bg-[var(--color-surface)] text-[var(--color-leaf-ink)] flex items-center justify-center shrink-0">
          <BaseIcon name="cloche" :size="20" custom-class="optical-cloche" />
        </span>
        <div>
          <p class="font-display text-lg font-bold text-[var(--color-leaf-ink)]">
            {{ readyBannerTitle }}
          </p>
          <p class="text-sm text-[var(--color-leaf-ink)]/90">
            Pick up at the kitchen counter and mark served or handed to guest once delivered.
          </p>
        </div>
      </div>

      <button
        type="button"
        class="min-h-[44px] px-4 rounded-[var(--radius-input)] bg-[var(--color-leaf-ink)] text-[var(--color-surface)] text-sm font-semibold transition-ui hover:opacity-90 cursor-pointer shrink-0"
        @click="activeFilter = 'ready'"
      >
        Show ready ({{ ordersStore.kdsReadyOrders.length }})
      </button>
    </section>

    <!-- Filter Tabs (Crisp 6px architectural controls) -->
    <div class="flex items-center gap-1.5 overflow-x-auto pb-1" role="group" aria-label="Filter active orders">
      <button
        v-for="tab in filterTabs"
        :key="tab.value"
        type="button"
        :aria-pressed="activeFilter === tab.value"
        class="min-h-[44px] px-4 rounded-[var(--radius-input)] text-sm font-semibold transition-ui inline-flex items-center gap-2 whitespace-nowrap cursor-pointer shrink-0 border"
        :class="
          activeFilter === tab.value
            ? 'bg-[var(--color-ink)] text-[var(--color-surface)] border-[var(--color-ink)]'
            : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
        "
        @click="activeFilter = tab.value"
      >
        <span>{{ tab.label }}</span>
        <span
          class="text-sm tabular-nums px-1.5 py-0.5 rounded-[var(--radius-input)]"
          :class="
            activeFilter === tab.value
              ? 'bg-[var(--color-surface)]/20 text-[var(--color-surface)]'
              : 'bg-[var(--color-surface-alt)] text-[var(--color-muted)]'
          "
        >
          {{ tab.count }}
        </span>
      </button>
    </div>

    <!-- Loading State -->
    <div v-if="ordersStore.isLoading && ordersStore.orders.length === 0" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-3.5 sm:gap-4">
      <div
        v-for="n in 4"
        :key="n"
        class="h-60 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)]"
      />
    </div>

    <!-- Error State -->
    <div
      v-else-if="ordersStore.error"
      role="alert"
      class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-berry)]/40 p-6 text-center space-y-3"
    >
      <p class="font-display text-lg font-semibold text-[var(--color-ink)]">
        Could not load active orders
      </p>
      <p class="text-sm text-[var(--color-muted)] prose-measure mx-auto">
        {{ ordersStore.error }}
      </p>
      <BaseButton variant="primary" size="md" @click="ordersStore.fetchOrders(false, 'active')">
        Retry
      </BaseButton>
    </div>

    <!-- Empty State -->
    <div
      v-else-if="filteredOrders.length === 0"
      class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] px-6 py-12 text-center space-y-2"
    >
      <div class="w-12 h-12 mx-auto rounded-[var(--radius-input)] bg-[var(--color-surface-alt)] text-[var(--color-muted)] flex items-center justify-center mb-3">
        <BaseIcon name="cloche" :size="22" custom-class="optical-cloche" />
      </div>
      <p class="font-display text-xl font-semibold text-[var(--color-ink)]">
        Nothing cooking yet
      </p>
      <p class="text-base text-[var(--color-muted)] prose-measure mx-auto text-pretty">
        When waiters place a table order, tickets appear here in real time.
      </p>
    </div>

    <!-- Active Orders Grid -->
    <div v-else class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-3.5 sm:gap-4">
      <OrderCard v-for="order in filteredOrders" :key="order.id" :order="order">
        <template #actions>
          <!-- Unpaid order: must pay first before kitchen starts -->
          <template v-if="order.payment_status === 'unpaid'">
            <BaseButton
              v-if="authStore.canCollectPayment"
              variant="primary"
              size="md"
              icon="receipt"
              custom-class="flex-1"
              @click="goToCheckout(order.id)"
            >
              Collect Payment
            </BaseButton>
            <span
              v-else
              class="flex-1 min-h-[44px] px-3 rounded-[var(--radius-input)] bg-[var(--color-honey-bg)] border border-[var(--color-honey)]/40 text-[var(--color-honey-ink)] text-sm font-semibold inline-flex items-center justify-center text-center"
            >
              Waiting at Cashier
            </span>
            <BaseButton
              variant="outline"
              size="md"
              icon="printer"
              @click="referenceSlipOrder = order"
            >
              Ref Slip
            </BaseButton>
            <BaseButton
              variant="ghost"
              size="md"
              icon="clock"
              @click="timelineOrder = order"
            >
              Timeline
            </BaseButton>
            <BaseButton
              v-if="authStore.canCollectPayment"
              variant="ghost"
              size="md"
              @click="orderToCancel = order"
            >
              Cancel
            </BaseButton>
          </template>

          <!-- Paid order: dining / takeout lifecycle -->
          <template v-else>
            <BaseButton
              v-if="
                order.status === 'ready' &&
                (order.order_type === 'takeout' ? authStore.canTakeOrders : authStore.canManageTables)
              "
              variant="primary"
              size="md"
              icon="check"
              custom-class="flex-1"
              @click="ordersStore.updateStatus(order.id, 'served')"
            >
              {{ order.order_type === 'takeout' ? 'Handed to Guest' : 'Served to Table' }}
            </BaseButton>

            <BaseButton
              v-if="
                authStore.canManageTables &&
                order.order_type !== 'takeout' &&
                order.table_id != null &&
                order.status === 'served' &&
                !ordersStore.hasUnservedKitchenOrdersForTable(order.table_id)
              "
              variant="dark"
              size="md"
              icon="check"
              :loading="ordersStore.isSubmitting"
              custom-class="flex-1"
              @click="ordersStore.clearTableAfterDining(order.table_id)"
            >
              Mark Done &amp; Clear Table
            </BaseButton>

            <BaseButton
              v-else-if="
                authStore.canTakeOrders &&
                order.order_type === 'takeout' &&
                order.status === 'served'
              "
              variant="dark"
              size="md"
              icon="check"
              :loading="ordersStore.isSubmitting"
              custom-class="flex-1"
              @click="completeTakeout(order)"
            >
              Mark as Done
            </BaseButton>

            <BaseButton
              v-if="
                order.order_type !== 'takeout' &&
                order.table_id != null &&
                ['pending', 'preparing', 'ready', 'served'].includes(order.status)
              "
              variant="secondary"
              size="md"
              icon="plus"
              @click="addMoreItems(order)"
            >
              Extra Food
            </BaseButton>

            <BaseButton
              variant="outline"
              size="md"
              icon="printer"
              @click="receiptOrder = order"
            >
              Receipt
            </BaseButton>

            <BaseButton
              variant="ghost"
              size="md"
              icon="clock"
              @click="timelineOrder = order"
            >
              Timeline
            </BaseButton>

            <BaseButton
              v-if="authStore.isAdmin"
              variant="ghost"
              size="md"
              @click="refundTarget = order"
            >
              Refund
            </BaseButton>

            <BaseButton
              v-if="authStore.isAdmin && ['pending', 'preparing'].includes(order.status)"
              variant="ghost"
              size="md"
              @click="orderToCancel = order"
            >
              Cancel
            </BaseButton>
          </template>
        </template>
      </OrderCard>
    </div>
    </template>

    <!-- Past Orders & Receipts Archive -->
    <section v-else aria-label="Past orders archive" class="space-y-4">
      <form
        class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] p-4 grid grid-cols-1 sm:grid-cols-12 gap-3 items-end"
        @submit.prevent="loadArchiveOrders"
      >
        <div class="sm:col-span-5 space-y-1">
          <label for="archive-search" class="block text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
            Search orders or payment ref
          </label>
          <div class="relative">
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--color-muted)] pointer-events-none">
              <BaseIcon name="search" :size="15" />
            </span>
            <input
              id="archive-search"
              v-model="archiveSearch"
              type="text"
              placeholder="ORD-#, guest name, table, GCash/Card ref..."
              class="w-full min-h-[40px] pl-9 pr-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            />
          </div>
        </div>

        <div class="sm:col-span-2 space-y-1">
          <label for="archive-start" class="block text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
            From
          </label>
          <input
            id="archive-start"
            v-model="archiveStartDate"
            type="date"
            class="w-full min-h-[40px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
          />
        </div>

        <div class="sm:col-span-2 space-y-1">
          <label for="archive-end" class="block text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
            To
          </label>
          <input
            id="archive-end"
            v-model="archiveEndDate"
            type="date"
            class="w-full min-h-[40px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
          />
        </div>

        <div class="sm:col-span-3 flex items-center gap-2">
          <BaseButton type="submit" variant="primary" size="md" custom-class="flex-1" :loading="isLoadingArchive">
            Search
          </BaseButton>
          <BaseButton type="button" variant="outline" size="md" @click="resetArchiveFilters">
            Reset
          </BaseButton>
        </div>
      </form>

      <!-- Status filter pills + pagination summary -->
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-1.5" role="group" aria-label="Filter past orders">
          <button
            v-for="pill in [
              { label: 'All History', value: 'all' },
              { label: 'Paid / Completed', value: 'paid' },
              { label: 'Cancelled', value: 'cancelled' },
            ]"
            :key="pill.value"
            type="button"
            class="min-h-[36px] px-3 rounded-[var(--radius-input)] text-xs font-semibold border transition-ui cursor-pointer"
            :class="
              archiveStatusFilter === pill.value
                ? 'bg-[#0F1115] text-white border-[#0F1115]'
                : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
            "
            @click="() => { archiveStatusFilter = pill.value as 'all' | 'paid' | 'cancelled'; archivePage = 1 }"
          >
            {{ pill.label }}
          </button>
        </div>

        <p class="text-sm text-[var(--color-muted)] tabular-nums">
          {{ filteredArchiveOrders.length }} {{ filteredArchiveOrders.length === 1 ? 'order' : 'orders' }} found
        </p>
      </div>

      <div v-if="isLoadingArchive" class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-3.5 sm:gap-4">
        <div
          v-for="n in 4"
          :key="`arch-skel-${n}`"
          class="h-48 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)]"
        />
      </div>

      <div
        v-else-if="filteredArchiveOrders.length === 0"
        class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] px-6 py-12 text-center space-y-2"
      >
        <p class="font-display text-lg font-bold text-[var(--color-ink)]">No matching past orders</p>
        <p class="text-sm text-[var(--color-muted)] max-w-[40ch] mx-auto">
          Try widening the date range or clearing the reference search term.
        </p>
      </div>

      <template v-else>
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-3.5 sm:gap-4">
          <OrderCard v-for="order in paginatedArchiveOrders" :key="`arch-${order.id}`" :order="order">
            <template #actions>
              <BaseButton
                v-if="order.payment_status === 'paid'"
                variant="outline"
                size="md"
                icon="printer"
                @click="receiptOrder = order"
              >
                Reprint Receipt
              </BaseButton>
              <BaseButton
                variant="ghost"
                size="md"
                icon="clock"
                @click="timelineOrder = order"
              >
                Timeline
              </BaseButton>
              <BaseButton
                v-if="authStore.isAdmin && order.payment_status === 'paid' && order.status !== 'cancelled'"
                variant="ghost"
                size="md"
                icon="undo"
                @click="refundTarget = order"
              >
                Refund
              </BaseButton>
            </template>
          </OrderCard>
        </div>

        <div
          v-if="archiveTotalPages > 1"
          class="flex items-center justify-between gap-3 pt-2"
        >
          <span class="text-sm text-[var(--color-muted)] tabular-nums">
            Page {{ archivePage }} of {{ archiveTotalPages }}
          </span>
          <div class="flex items-center gap-2">
            <BaseButton
              variant="outline"
              size="sm"
              :disabled="archivePage <= 1"
              @click="archivePage -= 1"
            >
              Previous
            </BaseButton>
            <BaseButton
              variant="outline"
              size="sm"
              :disabled="archivePage >= archiveTotalPages"
              @click="archivePage += 1"
            >
              Next
            </BaseButton>
          </div>
        </div>
      </template>
    </section>

    <CancelOrderModal
      :order="orderToCancel"
      @close="orderToCancel = null"
      @confirm="handleCancelOrder"
    />

    <OrderTimelineModal
      :order="timelineOrder"
      @close="timelineOrder = null"
    />

    <OrderReferenceSlipModal
      :order="referenceSlipOrder"
      @close="referenceSlipOrder = null"
    />

    <RefundOrderModal
      :order="refundTarget"
      @close="refundTarget = null"
      @refunded="handleAfterRefund"
    />

    <!-- Reprint 80mm Receipt Dialog -->
    <BaseDialog
      :model-value="Boolean(receiptOrder)"
      title="Order Receipt"
      :subtitle="receiptOrder ? `${receiptOrder.order_ref} · ${formatOrderTarget(receiptOrder)}` : ''"
      max-width="sm"
      @update:model-value="(open) => { if (!open) receiptOrder = null }"
    >
      <ReceiptView
        v-if="receiptOrder"
        :order="receiptOrder"
        hide-actions
        @close="receiptOrder = null"
      />
      <template v-if="receiptOrder" #footer>
        <BaseButton variant="outline" size="md" @click="receiptOrder = null">
          Done
        </BaseButton>
        <BaseButton variant="primary" size="md" icon="printer" @click="printVisibleReceipt">
          Print receipt
        </BaseButton>
      </template>
    </BaseDialog>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import type { Order } from '@/types'
import { useOrdersStore } from '@/stores/orders'
import { useCartStore } from '@/stores/cart'
import { useAuthStore } from '@/stores/auth'
import { useSettingsStore } from '@/stores/settings'
import { useToastStore } from '@/stores/toast'
import { orderService } from '@/services/orderService'
import { extractApiErrorMessage } from '@/services/api'
import { formatOrderTarget, getManilaDateISO } from '@/utils/format'
import { printReceiptFast } from '@/utils/thermalPrinter'
import OrderCard from '@/components/OrderCard.vue'
import CancelOrderModal from '@/components/CancelOrderModal.vue'
import OrderReferenceSlipModal from '@/components/OrderReferenceSlipModal.vue'
import OrderTimelineModal from '@/components/OrderTimelineModal.vue'
import RefundOrderModal from '@/components/RefundOrderModal.vue'
import ReceiptView from '@/components/ReceiptView.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

type FilterKey = 'all' | 'unpaid' | 'ready' | 'preparing' | 'pending' | 'served'

const router = useRouter()
const ordersStore = useOrdersStore()
const cartStore = useCartStore()
const authStore = useAuthStore()
const settingsStore = useSettingsStore()
const toastStore = useToastStore()

const activeFilter = ref<FilterKey>('all')
const viewMode = ref<'active' | 'archive'>('active')
const orderToCancel = ref<Order | null>(null)
const timelineOrder = ref<Order | null>(null)
const referenceSlipOrder = ref<Order | null>(null)
const refundTarget = ref<Order | null>(null)
const receiptOrder = ref<Order | null>(null)

const todayIso = getManilaDateISO()
const sevenDaysAgoIso = (() => {
  const d = new Date(`${todayIso}T00:00:00+08:00`)
  d.setDate(d.getDate() - 6)
  return getManilaDateISO(d)
})()

const archiveSearch = ref('')
const archiveStartDate = ref(sevenDaysAgoIso)
const archiveEndDate = ref(todayIso)
const archiveStatusFilter = ref<'all' | 'paid' | 'cancelled'>('all')
const archiveOrders = ref<Order[]>([])
const isLoadingArchive = ref(false)
const archivePage = ref(1)
const ARCHIVE_PER_PAGE = 12

const loadArchiveOrders = async () => {
  isLoadingArchive.value = true
  try {
    archivePage.value = 1
    archiveOrders.value = await orderService.getOrders({
      search: archiveSearch.value.trim() || undefined,
      startDate: archiveStartDate.value || undefined,
      endDate: archiveEndDate.value || undefined,
    })
  } catch (err: unknown) {
    toastStore.error('Archive', extractApiErrorMessage(err, 'Could not load order history.'))
  } finally {
    isLoadingArchive.value = false
  }
}

const switchViewMode = (mode: 'active' | 'archive') => {
  viewMode.value = mode
  if (mode === 'archive' && archiveOrders.value.length === 0) {
    void loadArchiveOrders()
  }
}

const resetArchiveFilters = () => {
  archiveSearch.value = ''
  archiveStartDate.value = sevenDaysAgoIso
  archiveEndDate.value = todayIso
  archiveStatusFilter.value = 'all'
  void loadArchiveOrders()
}

const filteredArchiveOrders = computed(() =>
  archiveOrders.value.filter((o) => {
    if (archiveStatusFilter.value === 'cancelled') return o.status === 'cancelled'
    if (archiveStatusFilter.value === 'paid') return o.payment_status === 'paid' && o.status !== 'cancelled'
    return true
  }),
)

const archiveTotalPages = computed(() =>
  Math.max(1, Math.ceil(filteredArchiveOrders.value.length / ARCHIVE_PER_PAGE)),
)

const paginatedArchiveOrders = computed(() => {
  const startIdx = (archivePage.value - 1) * ARCHIVE_PER_PAGE
  return filteredArchiveOrders.value.slice(startIdx, startIdx + ARCHIVE_PER_PAGE)
})

const handleAfterRefund = async () => {
  await ordersStore.fetchOrders(true, 'active')
  if (viewMode.value === 'archive') {
    await loadArchiveOrders()
  }
}

onMounted(() => {
  ordersStore.startPolling(3500, 'active')
})

onUnmounted(() => {
  ordersStore.stopPolling()
})

const readyBannerTitle = computed(() => {
  const ready = ordersStore.kdsReadyOrders
  if (ready.length === 1) {
    return `${formatOrderTarget(ready[0])} food is ready!`
  }
  return `${ready.length} orders have food ready!`
})

const filterTabs = computed<{ label: string; value: FilterKey; count: number }[]>(() => [
  { label: 'All Orders', value: 'all', count: ordersStore.activeOrders.length },
  { label: 'Unpaid', value: 'unpaid', count: ordersStore.unpaidOrders.length },
  { label: 'Ready', value: 'ready', count: ordersStore.kdsReadyOrders.length },
  { label: 'Cooking', value: 'preparing', count: ordersStore.kdsPreparingOrders.length },
  { label: 'Waiting', value: 'pending', count: ordersStore.kdsPendingOrders.length },
  { label: 'Served', value: 'served', count: ordersStore.servedOrders.length },
])

const filteredOrders = computed(() => {
  if (activeFilter.value === 'unpaid') return ordersStore.unpaidOrders
  if (activeFilter.value === 'ready') return ordersStore.kdsReadyOrders
  if (activeFilter.value === 'preparing') return ordersStore.kdsPreparingOrders
  if (activeFilter.value === 'pending') return ordersStore.kdsPendingOrders
  if (activeFilter.value === 'served') return ordersStore.servedOrders

  // Prioritize Ready (food at counter) and Unpaid (waiting at register) at the top
  const rank = (o: Order) => {
    if (o.payment_status === 'unpaid') return 1
    if (o.status === 'ready') return 0
    if (o.status === 'preparing') return 2
    if (o.status === 'pending') return 3
    if (o.status === 'served') return 4
    return 9
  }
  return [...ordersStore.activeOrders].sort((a, b) => rank(a) - rank(b))
})

const startTakeout = () => {
  cartStore.setTakeout('')
  void router.push('/pos')
}

const addMoreItems = (order: Order) => {
  if (order.order_type === 'takeout' || order.table_id == null) return
  cartStore.loadForAddon(order.table_id, order.id, order.order_ref)
  void router.push('/pos')
}

const completeTakeout = async (order: Order) => {
  const ok = await ordersStore.updateStatus(order.id, 'paid')
  if (ok) {
    toastStore.success('Takeout completed', `${formatOrderTarget(order)} marked picked up.`)
  }
}

const goToCheckout = (orderId: number) => {
  void router.push(`/payment/${orderId}`)
}

const printVisibleReceipt = async () => {
  if (!receiptOrder.value) return
  const mode = await printReceiptFast(receiptOrder.value, settingsStore.settings)
  if (mode === 'thermal') {
    toastStore.success('Receipt printed', `${receiptOrder.value.order_ref} sent to 80mm receipt printer.`)
  }
}

const handleCancelOrder = async (reason: string) => {
  if (!orderToCancel.value) return
  if (!authStore.user) {
    router.push('/login')
    return
  }
  const ok = await ordersStore.cancelOrder(
    orderToCancel.value.id,
    reason,
    authStore.user.id,
  )
  if (ok) orderToCancel.value = null
}
</script>
