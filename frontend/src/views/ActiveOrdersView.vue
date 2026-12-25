<template>
  <main class="servio-page servio-stack">
    <!-- Header -->
    <header class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
      <div class="space-y-1 min-w-0">
        <h1 class="servio-page-title text-[var(--color-ink)]">
          Orders &amp; Serving
        </h1>
        <p class="servio-compact-hide-sub text-sm sm:text-base text-[var(--color-muted)] text-pretty">
          Serve ready dishes to tables, track kitchen cooking status, and manage unpaid counter bills separately.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <BaseButton
          v-if="authStore.canCollectPayment"
          variant="outline"
          size="md"
          icon="receipt"
          @click="router.push('/payment')"
        >
          Pay Bill Counter
        </BaseButton>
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

    <!-- Separated Operational Workspace Tabs -->
    <div
      v-if="!authStore.isKitchen"
      role="tablist"
      aria-label="Order workspace tabs"
      class="inline-flex flex-wrap p-1 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] gap-1"
    >
      <button
        type="button"
        role="tab"
        :aria-selected="viewMode === 'serving'"
        class="min-h-[38px] px-3.5 sm:px-4 rounded-[var(--radius-input)] text-sm font-semibold transition-ui cursor-pointer inline-flex items-center gap-1.5"
        :class="
          viewMode === 'serving'
            ? 'bg-[#0F1115] text-white'
            : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'
        "
        @click="switchViewMode('serving')"
      >
        <BaseIcon name="cloche" :size="14" />
        <span>Ready &amp; Serving ({{ servingCount }})</span>
      </button>

      <button
        type="button"
        role="tab"
        :aria-selected="viewMode === 'kitchen'"
        class="min-h-[38px] px-3.5 sm:px-4 rounded-[var(--radius-input)] text-sm font-semibold transition-ui cursor-pointer inline-flex items-center gap-1.5"
        :class="
          viewMode === 'kitchen'
            ? 'bg-[#0F1115] text-white'
            : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'
        "
        @click="switchViewMode('kitchen')"
      >
        <BaseIcon name="cooking" :size="14" />
        <span>In Kitchen ({{ kitchenCount }})</span>
      </button>

      <button
        type="button"
        role="tab"
        :aria-selected="viewMode === 'payment'"
        class="min-h-[38px] px-3.5 sm:px-4 rounded-[var(--radius-input)] text-sm font-semibold transition-ui cursor-pointer inline-flex items-center gap-1.5"
        :class="
          viewMode === 'payment'
            ? 'bg-[#0F1115] text-white'
            : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'
        "
        @click="switchViewMode('payment')"
      >
        <BaseIcon name="cash" :size="14" />
        <span>Payment Queue</span>
        <span
          class="px-1.5 py-0.5 rounded text-xs font-bold tabular-nums"
          :class="
            viewMode === 'payment'
              ? 'bg-white/20 text-white'
              : ordersStore.unpaidOrders.length > 0
                ? 'bg-[var(--color-honey-bg)] text-[var(--color-honey-ink)]'
                : 'bg-[var(--color-surface-alt)] text-[var(--color-muted)]'
          "
        >
          {{ ordersStore.unpaidOrders.length }}
        </span>
      </button>

      <button
        type="button"
        role="tab"
        :aria-selected="viewMode === 'archive'"
        class="min-h-[38px] px-3.5 sm:px-4 rounded-[var(--radius-input)] text-sm font-semibold transition-ui cursor-pointer inline-flex items-center gap-1.5"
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

    <template v-if="viewMode !== 'archive'">
    <!-- Ready-for-Pickup Callout Banner (calm, high signal, one dominant alert) -->
    <section
      v-if="ordersStore.kdsReadyOrders.length > 0 && !(viewMode === 'serving' && servingFilter === 'ready')"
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
        @click="showReadyForServing"
      >
        Show ready ({{ ordersStore.kdsReadyOrders.length }})
      </button>
    </section>

    <!-- Sub-filters / Context Header per Active Workspace Tab -->
    <div
      v-if="viewMode === 'serving' || viewMode === 'kitchen'"
      class="flex items-center gap-1.5 overflow-x-auto pb-1"
      role="group"
      :aria-label="viewMode === 'serving' ? 'Filter serving orders' : 'Filter kitchen orders'"
    >
      <button
        v-for="tab in subFilterTabs"
        :key="tab.value"
        type="button"
        :aria-pressed="currentSubFilter === tab.value"
        class="min-h-[40px] px-3.5 rounded-[var(--radius-input)] text-sm font-semibold transition-ui inline-flex items-center gap-2 whitespace-nowrap cursor-pointer shrink-0 border"
        :class="
          currentSubFilter === tab.value
            ? 'bg-[var(--color-ink)] text-[var(--color-surface)] border-[var(--color-ink)]'
            : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
        "
        @click="setSubFilter(tab.value)"
      >
        <span>{{ tab.label }}</span>
        <span
          class="text-xs tabular-nums px-1.5 py-0.5 rounded-[var(--radius-input)]"
          :class="
            currentSubFilter === tab.value
              ? 'bg-[var(--color-surface)]/20 text-[var(--color-surface)]'
              : 'bg-[var(--color-surface-alt)] text-[var(--color-muted)]'
          "
        >
          {{ tab.count }}
        </span>
      </button>
    </div>

    <div
      v-else-if="viewMode === 'payment'"
      class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
    >
      <div class="space-y-0.5">
        <p class="text-sm font-semibold text-[var(--color-ink)]">
          Orders awaiting payment at the counter
        </p>
        <p class="text-xs sm:text-sm text-[var(--color-muted)]">
          Paid orders go straight to Kitchen &amp; Serving — unpaid slips stay isolated here until settled.
        </p>
      </div>
      <BaseButton
        v-if="authStore.canCollectPayment"
        variant="primary"
        size="sm"
        icon="receipt"
        @click="router.push('/payment')"
      >
        Open Pay Bill Screen
      </BaseButton>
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
      class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] px-6 py-12 text-center space-y-3"
    >
      <div class="w-12 h-12 mx-auto rounded-[var(--radius-input)] bg-[var(--color-surface-alt)] text-[var(--color-muted)] flex items-center justify-center">
        <BaseIcon :name="emptyStateCopy.icon" :size="22" :custom-class="emptyStateCopy.icon === 'cloche' ? 'optical-cloche' : ''" />
      </div>
      <div class="space-y-1">
        <p class="font-display text-xl font-semibold text-[var(--color-ink)]">
          {{ emptyStateCopy.title }}
        </p>
        <p class="text-base text-[var(--color-muted)] prose-measure mx-auto text-pretty">
          {{ emptyStateCopy.subtitle }}
        </p>
      </div>
      <div v-if="quickJumpTabs.length > 0" class="flex flex-wrap items-center justify-center gap-2 pt-1">
        <BaseButton
          v-for="jump in quickJumpTabs"
          :key="jump.mode"
          variant="outline"
          size="sm"
          @click="switchViewMode(jump.mode)"
        >
          {{ jump.label }}
        </BaseButton>
      </div>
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
              custom-class="w-full whitespace-nowrap"
              @click="goToCheckout(order.id)"
            >
              Collect Payment
            </BaseButton>
            <div
              v-else
              class="w-full min-h-[42px] px-3 rounded-[var(--radius-input)] bg-[var(--color-honey-bg)] border border-[var(--color-honey)]/40 text-[var(--color-honey-ink)] text-sm font-semibold inline-flex items-center justify-center text-center"
            >
              Waiting at Cashier
            </div>

            <div class="grid grid-cols-2 gap-2">
              <BaseButton
                variant="outline"
                size="sm"
                icon="printer"
                custom-class="w-full !px-3 !text-sm whitespace-nowrap"
                @click="referenceSlipOrder = order"
              >
                Ref Slip
              </BaseButton>
              <BaseButton
                variant="secondary"
                size="sm"
                icon="clock"
                custom-class="w-full !px-3 !text-sm whitespace-nowrap"
                @click="timelineOrder = order"
              >
                Timeline
              </BaseButton>
            </div>

            <div
              v-if="authStore.canCollectPayment"
              class="flex justify-end pt-1.5 border-t border-[var(--color-line)]/70"
            >
              <BaseButton
                variant="ghost"
                size="sm"
                icon="x"
                custom-class="!min-h-[34px] !px-2.5 !text-xs whitespace-nowrap text-[var(--color-berry-ink)] hover:bg-[var(--color-berry-bg)]"
                @click="orderToCancel = order"
              >
                Cancel Order
              </BaseButton>
            </div>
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
              custom-class="w-full whitespace-nowrap"
              @click="ordersStore.updateStatus(order.id, 'served')"
            >
              {{ order.order_type === 'takeout' ? 'Handed to Guest' : 'Served to Table' }}
            </BaseButton>

            <BaseButton
              v-else-if="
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
              custom-class="w-full whitespace-nowrap"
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
              custom-class="w-full whitespace-nowrap"
              @click="completeTakeout(order)"
            >
              Mark as Done
            </BaseButton>

            <div
              class="grid gap-2"
              :class="canAddExtraFood(order) ? 'grid-cols-2' : 'grid-cols-1'"
            >
              <BaseButton
                v-if="canAddExtraFood(order)"
                variant="secondary"
                size="sm"
                icon="plus"
                custom-class="w-full !px-3 !text-sm whitespace-nowrap"
                @click="addMoreItems(order)"
              >
                Extra Food
              </BaseButton>

              <BaseButton
                variant="outline"
                size="sm"
                icon="printer"
                custom-class="w-full !px-3 !text-sm whitespace-nowrap"
                @click="receiptOrder = order"
              >
                Receipt
              </BaseButton>
            </div>

            <div class="flex items-center justify-between gap-2 pt-1.5 border-t border-[var(--color-line)]/70">
              <BaseButton
                variant="ghost"
                size="sm"
                icon="clock"
                custom-class="!min-h-[34px] !px-2 !text-xs whitespace-nowrap"
                @click="timelineOrder = order"
              >
                Timeline
              </BaseButton>

              <div v-if="authStore.isAdmin" class="flex items-center gap-1">
                <BaseButton
                  v-if="['pending', 'preparing'].includes(order.status)"
                  variant="ghost"
                  size="sm"
                  custom-class="!min-h-[34px] !px-2.5 !text-xs whitespace-nowrap hover:text-[var(--color-berry-ink)]"
                  @click="orderToCancel = order"
                >
                  Cancel
                </BaseButton>
                <BaseButton
                  variant="ghost"
                  size="sm"
                  icon="undo"
                  custom-class="!min-h-[34px] !px-2.5 !text-xs whitespace-nowrap hover:text-[var(--color-berry-ink)]"
                  @click="refundTarget = order"
                >
                  Refund
                </BaseButton>
              </div>
            </div>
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
              <div
                class="grid gap-2"
                :class="order.payment_status === 'paid' ? 'grid-cols-2' : 'grid-cols-1'"
              >
                <BaseButton
                  v-if="order.payment_status === 'paid'"
                  variant="outline"
                  size="sm"
                  icon="printer"
                  custom-class="w-full !px-3 !text-sm whitespace-nowrap"
                  @click="receiptOrder = order"
                >
                  Receipt
                </BaseButton>
                <BaseButton
                  variant="secondary"
                  size="sm"
                  icon="clock"
                  custom-class="w-full !px-3 !text-sm whitespace-nowrap"
                  @click="timelineOrder = order"
                >
                  Timeline
                </BaseButton>
              </div>
              <div
                v-if="authStore.isAdmin && order.payment_status === 'paid' && order.status !== 'cancelled'"
                class="flex justify-end pt-1.5 border-t border-[var(--color-line)]/70"
              >
                <BaseButton
                  variant="ghost"
                  size="sm"
                  icon="undo"
                  custom-class="!min-h-[34px] !px-2.5 !text-xs whitespace-nowrap hover:text-[var(--color-berry-ink)]"
                  @click="refundTarget = order"
                >
                  Refund
                </BaseButton>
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

type OrderWorkspaceMode = 'serving' | 'kitchen' | 'payment' | 'archive'
type ServingFilterKey = 'all' | 'ready' | 'served'
type KitchenFilterKey = 'all' | 'preparing' | 'pending'

const router = useRouter()
const ordersStore = useOrdersStore()
const cartStore = useCartStore()
const authStore = useAuthStore()
const settingsStore = useSettingsStore()
const toastStore = useToastStore()

const servingFilter = ref<ServingFilterKey>('all')
const kitchenFilter = ref<KitchenFilterKey>('all')
const viewMode = ref<OrderWorkspaceMode>('serving')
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

const switchViewMode = (mode: OrderWorkspaceMode) => {
  viewMode.value = mode
  if (mode === 'archive' && archiveOrders.value.length === 0) {
    void loadArchiveOrders()
  }
}

const showReadyForServing = () => {
  viewMode.value = 'serving'
  servingFilter.value = 'ready'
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

const servingCount = computed(
  () => ordersStore.kdsReadyOrders.length + ordersStore.servedOrders.length,
)

const kitchenCount = computed(
  () => ordersStore.kdsPreparingOrders.length + ordersStore.kdsPendingOrders.length,
)

const subFilterTabs = computed<{ label: string; value: string; count: number }[]>(() => {
  if (viewMode.value === 'kitchen') {
    return [
      { label: 'All In Kitchen', value: 'all', count: kitchenCount.value },
      { label: 'Cooking Now', value: 'preparing', count: ordersStore.kdsPreparingOrders.length },
      { label: 'Queued', value: 'pending', count: ordersStore.kdsPendingOrders.length },
    ]
  }
  return [
    { label: 'All Serving', value: 'all', count: servingCount.value },
    { label: 'Ready at Counter', value: 'ready', count: ordersStore.kdsReadyOrders.length },
    { label: 'Served / Dining', value: 'served', count: ordersStore.servedOrders.length },
  ]
})

const currentSubFilter = computed(() =>
  viewMode.value === 'kitchen' ? kitchenFilter.value : servingFilter.value,
)

const setSubFilter = (value: string) => {
  if (viewMode.value === 'kitchen') {
    kitchenFilter.value = value as KitchenFilterKey
  } else {
    servingFilter.value = value as ServingFilterKey
  }
}

const filteredOrders = computed(() => {
  if (viewMode.value === 'payment') {
    return ordersStore.unpaidOrders
  }
  if (viewMode.value === 'kitchen') {
    if (kitchenFilter.value === 'preparing') return ordersStore.kdsPreparingOrders
    if (kitchenFilter.value === 'pending') return ordersStore.kdsPendingOrders
    return [...ordersStore.kdsPreparingOrders, ...ordersStore.kdsPendingOrders]
  }
  // Serving tab: Ready plates at top, then Served tables waiting to be cleared
  if (servingFilter.value === 'ready') return ordersStore.kdsReadyOrders
  if (servingFilter.value === 'served') return ordersStore.servedOrders
  return [...ordersStore.kdsReadyOrders, ...ordersStore.servedOrders]
})

const emptyStateCopy = computed<{ icon: 'cloche' | 'cooking' | 'cash'; title: string; subtitle: string }>(() => {
  if (viewMode.value === 'payment') {
    return {
      icon: 'cash',
      title: 'No unpaid bills right now',
      subtitle: 'Once a table order is placed without checkout yet, it queues here for payment.',
    }
  }
  if (viewMode.value === 'kitchen') {
    return {
      icon: 'cooking',
      title: 'Nothing cooking yet',
      subtitle: 'Paid orders waiting on or being prepared by the kitchen appear here automatically.',
    }
  }
  return {
    icon: 'cloche',
    title: 'No plates waiting or dining',
    subtitle: 'When the kitchen marks an order ready to serve, it lands here for pickup and table delivery.',
  }
})

const quickJumpTabs = computed<{ mode: OrderWorkspaceMode; label: string }[]>(() => {
  const jumps: { mode: OrderWorkspaceMode; label: string }[] = []
  if (viewMode.value !== 'serving' && servingCount.value > 0) {
    jumps.push({ mode: 'serving', label: `View ${servingCount.value} in Ready & Serving` })
  }
  if (viewMode.value !== 'kitchen' && kitchenCount.value > 0) {
    jumps.push({ mode: 'kitchen', label: `View ${kitchenCount.value} in In Kitchen` })
  }
  if (viewMode.value !== 'payment' && ordersStore.unpaidOrders.length > 0) {
    jumps.push({ mode: 'payment', label: `View ${ordersStore.unpaidOrders.length} in Payment Queue` })
  }
  return jumps
})

const canAddExtraFood = (order: Order) =>
  order.order_type !== 'takeout' &&
  order.table_id != null &&
  ['pending', 'preparing', 'ready', 'served'].includes(order.status)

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
