<template>
  <main class="servio-page servio-stack">
    <!-- Header -->
    <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
      <div class="space-y-1 min-w-0">
        <h1 class="servio-page-title text-[var(--color-ink)]">
          Order Archive
        </h1>
        <p class="servio-compact-hide-sub text-sm sm:text-base text-[var(--color-muted)] text-pretty">
          Past orders and receipts — search history, reprint receipts, inspect timelines, and issue refunds.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <BaseButton
          variant="outline"
          size="md"
          icon="refresh"
          :loading="isLoadingArchive"
          @click="loadArchiveOrders"
        >
          Refresh
        </BaseButton>
        <BaseButton
          variant="primary"
          size="md"
          icon="cloche"
          @click="router.push('/orders')"
        >
          Orders &amp; Serving
        </BaseButton>
      </div>
    </header>

    <!-- Search & Date Range Filters -->
    <section aria-label="Past orders archive" class="space-y-4">
      <form
        class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] p-4 flex flex-col lg:flex-row lg:items-end gap-3"
        @submit.prevent="loadArchiveOrders"
      >
        <div class="flex-1 min-w-0 space-y-1">
          <label for="archive-search" class="block text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
            Search orders or payment ref
          </label>
          <div class="flex items-center gap-2">
            <div class="relative flex-1 min-w-0">
              <span class="absolute left-3 top-1/2 -translate-y-1/2 text-[var(--color-muted)] pointer-events-none">
                <BaseIcon name="search" :size="15" />
              </span>
              <input
                id="archive-search"
                v-model="archiveSearch"
                type="text"
                placeholder="ORD-#, guest name, table, GCash/Card ref..."
                class="w-full h-[38px] pl-9 pr-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>
            <BaseButton type="submit" variant="primary" size="sm" icon="search" :loading="isLoadingArchive">
              Search
            </BaseButton>
          </div>
        </div>

        <div class="grid grid-cols-2 sm:flex sm:items-end gap-2.5 shrink-0">
          <div class="space-y-1">
            <label for="archive-start" class="block text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
              From
            </label>
            <input
              id="archive-start"
              v-model="archiveStartDate"
              type="date"
              class="w-full sm:w-[144px] h-[38px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              @change="loadArchiveOrders"
            />
          </div>

          <div class="space-y-1">
            <label for="archive-end" class="block text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
              To
            </label>
            <input
              id="archive-end"
              v-model="archiveEndDate"
              type="date"
              class="w-full sm:w-[144px] h-[38px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              @change="loadArchiveOrders"
            />
          </div>

          <BaseButton
            type="button"
            variant="subtle"
            size="sm"
            custom-class="col-span-2 sm:col-span-1"
            @click="resetArchiveFilters"
          >
            Reset
          </BaseButton>
        </div>
      </form>

      <!-- Status filter pills + result count -->
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-1.5" role="group" aria-label="Filter past orders">
          <button
            v-for="pill in statusPills"
            :key="pill.value"
            type="button"
            class="min-h-[36px] px-3 rounded-[var(--radius-input)] text-xs font-semibold border transition-ui cursor-pointer"
            :class="
              archiveStatusFilter === pill.value
                ? 'bg-[#0F1115] text-white border-[#0F1115]'
                : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
            "
            @click="() => { archiveStatusFilter = pill.value; archivePage = 1 }"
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
              <div class="flex items-center gap-2">
                <BaseButton
                  v-if="order.payment_status === 'paid'"
                  variant="outline"
                  size="sm"
                  icon="printer"
                  custom-class="flex-1 !px-3 !text-sm whitespace-nowrap"
                  @click="receiptOrder = order"
                >
                  Receipt
                </BaseButton>
                <BaseButton
                  v-else
                  variant="secondary"
                  size="sm"
                  icon="clock"
                  custom-class="flex-1 !px-3 !text-sm whitespace-nowrap"
                  @click="timelineOrder = order"
                >
                  Timeline
                </BaseButton>
                <ActionMenu
                  v-if="getArchiveOrderActions(order).length > 0"
                  size="sm"
                  :items="getArchiveOrderActions(order)"
                  :label="`Actions for ${order.order_ref}`"
                  @select="handleArchiveMenuAction(order, $event)"
                />
              </div>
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

    <OrderTimelineModal
      :order="timelineOrder"
      @close="timelineOrder = null"
    />

    <RefundOrderModal
      :order="refundTarget"
      @close="refundTarget = null"
      @refunded="handleAfterRefund"
    />

    <OrderReceiptModal
      :order="receiptOrder"
      @close="receiptOrder = null"
    />
  </main>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, watch } from 'vue'
import { useRouter } from 'vue-router'
import type { Order } from '@/types'
import { useAuthStore } from '@/stores/auth'
import { useBranchStore } from '@/stores/branch'
import { useOrdersStore } from '@/stores/orders'
import { useToastStore } from '@/stores/toast'
import { orderService } from '@/services/orderService'
import { extractApiErrorMessage } from '@/services/api'
import { getManilaDateISO } from '@/utils/format'
import OrderCard from '@/components/OrderCard.vue'
import OrderReceiptModal from '@/components/OrderReceiptModal.vue'
import OrderTimelineModal from '@/components/OrderTimelineModal.vue'
import RefundOrderModal from '@/components/RefundOrderModal.vue'
import ActionMenu from '@/components/base/ActionMenu.vue'
import type { ActionMenuItem } from '@/components/base/ActionMenu.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

type ArchiveStatusFilter = 'all' | 'paid' | 'cancelled'

const statusPills: { label: string; value: ArchiveStatusFilter }[] = [
  { label: 'All History', value: 'all' },
  { label: 'Paid / Completed', value: 'paid' },
  { label: 'Cancelled', value: 'cancelled' },
]

const router = useRouter()
const authStore = useAuthStore()
const branchStore = useBranchStore()
const ordersStore = useOrdersStore()
const toastStore = useToastStore()

const timelineOrder = ref<Order | null>(null)
const refundTarget = ref<Order | null>(null)

const getArchiveOrderActions = (order: Order): ActionMenuItem[] => {
  if (order.payment_status !== 'paid') return []
  const items: ActionMenuItem[] = [{ key: 'timeline', label: 'Order timeline', icon: 'clock' }]
  if (authStore.isAdmin && order.status !== 'cancelled') {
    items.push({
      key: 'refund',
      label: 'Issue refund',
      icon: 'undo',
      tone: 'danger',
      dividerBefore: true,
    })
  }
  return items
}

const handleArchiveMenuAction = (order: Order, key: string) => {
  if (key === 'timeline') timelineOrder.value = order
  else if (key === 'refund') refundTarget.value = order
}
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
const archiveStatusFilter = ref<ArchiveStatusFilter>('all')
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
  await Promise.all([ordersStore.fetchOrders(true, 'active'), loadArchiveOrders()])
}

watch(
  () => branchStore.scopeVersion,
  () => {
    void loadArchiveOrders()
  },
)

onMounted(() => {
  void loadArchiveOrders()
})
</script>
