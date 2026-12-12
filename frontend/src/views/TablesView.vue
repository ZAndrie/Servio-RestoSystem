<template>
  <main class="flex-1 px-4 sm:px-6 lg:px-8 py-6 max-w-6xl w-full mx-auto space-y-6">
    <!-- Clean Typographic Step Rail + Greeting -->
    <header class="flex flex-col md:flex-row md:items-end justify-between gap-4">
      <div class="space-y-1.5">
        <p class="text-sm font-medium text-[var(--color-muted)]">
          Dining Room Floor
        </p>

        <h1 class="font-display text-[1.65rem] sm:text-[2.125rem] font-bold text-[var(--color-ink)] leading-tight">
          {{ greeting }}
        </h1>
        <p class="text-base text-[var(--color-muted)] text-pretty prose-measure">
          Tap an open table to start an order, or select an occupied table to add dishes or clear.
        </p>
      </div>

      <!-- Quiet Hairline Floor Summary + Takeout Shortcut -->
      <div class="flex flex-wrap items-center gap-2.5 shrink-0">
        <div class="inline-flex items-center rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] divide-x divide-[var(--color-line)]">
          <div class="px-4 py-2.5 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[var(--color-line-strong)]" aria-hidden="true" />
            <span class="text-sm sm:text-base font-semibold tabular-nums text-[var(--color-ink)]">
              {{ availableCount }} Open
            </span>
          </div>
          <div class="px-4 py-2.5 flex items-center gap-2">
            <span class="w-2 h-2 rounded-full bg-[var(--color-accent)]" aria-hidden="true" />
            <span class="text-sm sm:text-base font-semibold tabular-nums text-[var(--color-ink)]">
              {{ occupiedCount }} Occupied
            </span>
          </div>
        </div>

        <BaseButton variant="outline" size="md" icon="cart" @click="startTakeout">
          New Takeout
        </BaseButton>
        <BaseButton
          v-if="authStore.isAdmin"
          variant="primary"
          size="md"
          icon="plus"
          @click="openTableEditor()"
        >
          Add Table
        </BaseButton>
      </div>
    </header>

    <!-- Ready Pickup Reminder (only shown when a table's food is ready at the counter) -->
    <section
      v-if="readyOrders.length > 0"
      aria-label="Food ready for pickup"
      class="rounded-[var(--radius-card)] bg-[var(--color-leaf-bg)] border border-[var(--color-leaf)]/50 px-5 py-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3"
    >
      <div class="flex items-center gap-3">
        <span class="w-10 h-10 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-leaf)]/30 text-[var(--color-leaf-ink)] flex items-center justify-center shrink-0">
          <BaseIcon name="cloche" :size="20" custom-class="optical-cloche" />
        </span>
        <div>
          <p class="font-display text-lg font-bold text-[var(--color-leaf-ink)]">
            {{ readyBannerText }}
          </p>
          <p class="text-sm text-[var(--color-leaf-ink)]/90">
            Food is ready at the kitchen counter to bring out.
          </p>
        </div>
      </div>

      <BaseButton variant="dark" size="sm" @click="router.push('/orders')">
        View ready orders
      </BaseButton>
    </section>

    <!-- Quick Rectangular Filter Tabs -->
    <div class="flex items-center gap-1.5 overflow-x-auto pb-1" role="group" aria-label="Filter tables">
      <button
        v-for="tab in filterTabs"
        :key="tab.value"
        type="button"
        :aria-pressed="statusFilter === tab.value"
        class="min-h-[44px] px-4 rounded-[var(--radius-input)] text-sm font-semibold transition-ui whitespace-nowrap cursor-pointer shrink-0 border"
        :class="
          statusFilter === tab.value
            ? 'bg-[var(--color-ink)] text-[var(--color-surface)] border-[var(--color-ink)]'
            : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
        "
        @click="statusFilter = tab.value"
      >
        {{ tab.label }} ({{ tab.count }})
      </button>
    </div>

    <!-- Loading Skeleton -->
    <div
      v-if="tablesStore.isLoading && tablesStore.tables.length === 0"
      class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4"
    >
      <div
        v-for="n in 8"
        :key="n"
        class="h-56 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)]"
      />
    </div>

    <!-- Error State -->
    <div
      v-else-if="tablesStore.error"
      role="alert"
      class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-berry)]/40 p-6 text-center space-y-3"
    >
      <p class="font-display text-lg font-bold text-[var(--color-ink)]">
        Could not load the dining room
      </p>
      <p class="text-sm text-[var(--color-muted)]">{{ tablesStore.error }}</p>
      <BaseButton variant="primary" size="md" @click="tablesStore.fetchTables()">
        Try again
      </BaseButton>
    </div>

    <!-- Visual Dining Room Floor Map -->
    <section
      v-else
      aria-label="Dining room floor plan"
      class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-4"
    >
      <article
        v-for="entry in filteredTables"
        :key="entry.table.id"
        class="group rounded-[var(--radius-card)] border p-5 flex flex-col justify-between gap-4 transition-ui"
        :class="tableCardClasses(entry)"
      >
        <button
          type="button"
          class="flex-1 flex flex-col justify-between gap-4 text-left w-full cursor-pointer active:translate-y-px focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)] rounded-[6px]"
          @click="handleTableTap(entry)"
        >
          <!-- Top: Table Name + Consistent Status Pill -->
          <div class="flex items-start justify-between gap-2 w-full">
            <div class="shrink-0">
              <h2 class="font-display text-[1.1875rem] font-bold text-[var(--color-ink)] whitespace-nowrap">
                {{ friendlyTableName(entry.table.table_number) }}
              </h2>
              <p class="text-sm text-[var(--color-muted)]">
                {{ entry.table.capacity }} seats
              </p>
            </div>

            <span
              class="inline-flex items-center gap-1 px-2.5 py-1 rounded-[var(--radius-input)] text-sm font-semibold border whitespace-nowrap shrink-0"
              :class="tableBadgeClasses(entry)"
            >
              <BaseIcon :name="tableBadgeIcon(entry)" :size="14" custom-class="optical-dot" />
              <span>{{ tableBadgeText(entry) }}</span>
            </span>
          </div>

          <!-- Center: Quiet Tabletop & Chairs Outline -->
          <div class="py-2 flex items-center justify-center w-full" aria-hidden="true">
            <!-- 2-Seat Table -->
            <div v-if="entry.table.capacity <= 2" class="flex items-center gap-2.5">
              <span class="w-2 h-8 rounded-[2px]" :class="chairColor(entry)" />
              <div
                class="w-20 h-20 rounded-full border-2 flex flex-col items-center justify-center"
                :class="tabletopClasses(entry)"
              >
                <span class="text-base font-bold tabular-nums">{{ entry.table.table_number }}</span>
              </div>
              <span class="w-2 h-8 rounded-[2px]" :class="chairColor(entry)" />
            </div>

            <!-- 4-Seat Square Table -->
            <div v-else-if="entry.table.capacity <= 4" class="flex flex-col items-center gap-1.5">
              <div class="flex items-center gap-4">
                <span class="w-7 h-2 rounded-[2px]" :class="chairColor(entry)" />
                <span class="w-7 h-2 rounded-[2px]" :class="chairColor(entry)" />
              </div>
              <div
                class="w-28 h-16 rounded-[var(--radius-input)] border-2 flex flex-col items-center justify-center"
                :class="tabletopClasses(entry)"
              >
                <span class="text-base font-bold tabular-nums">{{ entry.table.table_number }}</span>
              </div>
              <div class="flex items-center gap-4">
                <span class="w-7 h-2 rounded-[2px]" :class="chairColor(entry)" />
                <span class="w-7 h-2 rounded-[2px]" :class="chairColor(entry)" />
              </div>
            </div>

            <!-- 6- or 8-Seat Family Table -->
            <div v-else class="flex flex-col items-center gap-1.5">
              <div class="flex items-center gap-2.5">
                <span
                  v-for="c in Math.ceil(entry.table.capacity / 2)"
                  :key="`top-${c}`"
                  class="w-6 h-2 rounded-[2px]"
                  :class="chairColor(entry)"
                />
              </div>
              <div
                class="w-36 h-16 rounded-[var(--radius-input)] border-2 flex flex-col items-center justify-center"
                :class="tabletopClasses(entry)"
              >
                <span class="text-base font-bold tabular-nums">{{ entry.table.table_number }}</span>
              </div>
              <div class="flex items-center gap-2.5">
                <span
                  v-for="c in Math.floor(entry.table.capacity / 2)"
                  :key="`bot-${c}`"
                  class="w-6 h-2 rounded-[2px]"
                  :class="chairColor(entry)"
                />
              </div>
            </div>
          </div>
        </button>

        <!-- Bottom: Clear Action Prompt / Live Bill Info + Admin Edit Control -->
        <div class="pt-3 border-t border-[var(--color-line)]/80 w-full flex items-center justify-between gap-2">
          <button
            type="button"
            class="flex-1 min-w-0 flex items-center justify-between gap-2 text-left cursor-pointer focus-visible:outline-2 focus-visible:outline-[var(--color-accent)] rounded-[6px]"
            @click="handleTableTap(entry)"
          >
            <template v-if="entry.order">
              <div class="min-w-0">
                <p class="text-sm font-semibold text-[var(--color-ink)] truncate">
                  {{ friendlyOrderStatus(entry.order) }}
                </p>
                <p class="text-sm text-[var(--color-muted)] tabular-nums truncate">
                  {{ entry.order.items.reduce((s, i) => s + i.quantity, 0) }} items · {{ formatCurrency(entry.order.total) }} · {{ formatElapsedClock(entry.order.paid_at || entry.order.created_at, now) }}
                </p>
              </div>
              <span class="text-sm font-bold text-[var(--color-accent)] shrink-0">
                {{
                  entry.order.payment_status === 'unpaid'
                    ? (authStore.canCollectPayment ? 'Pay now →' : 'View bill →')
                    : 'Manage →'
                }}
              </span>
            </template>

            <template v-else>
              <span class="text-base font-semibold text-[var(--color-accent)] group-hover:translate-x-0.5 transition-ui">
                Seat &amp; Order →
              </span>
            </template>
          </button>

          <button
            v-if="authStore.isAdmin"
            type="button"
            class="min-h-[32px] px-2.5 rounded-[var(--radius-input)] border border-[var(--color-line)] bg-[var(--color-bg)] hover:border-[var(--color-line-strong)] hover:bg-[var(--color-surface-alt)] text-xs font-semibold text-[var(--color-muted)] hover:text-[var(--color-ink)] transition-ui cursor-pointer shrink-0"
            :aria-label="`Edit ${friendlyTableName(entry.table.table_number)}`"
            @click="openTableEditor(entry.table)"
          >
            Edit
          </button>
        </div>
      </article>
    </section>

    <!-- Admin Add / Edit Table Modal -->
    <BaseDialog
      v-model="isTableModalOpen"
      :title="tableForm.id ? `Edit ${friendlyTableName(tableForm.originalNumber)}` : 'Add new table'"
      subtitle="Configure the table label and seat count shown on the floor plan."
      max-width="sm"
    >
      <form id="table-editor-form" novalidate class="space-y-4" @submit.prevent="saveTable">
        <div
          v-if="tableErrors.server"
          role="alert"
          class="px-3.5 py-2.5 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/45 text-sm font-semibold text-[var(--color-berry-ink)]"
        >
          {{ tableErrors.server }}
        </div>

        <div class="space-y-1.5">
          <label for="table-number-input" class="block text-sm font-semibold text-[var(--color-ink)]">
            Table label
          </label>
          <input
            id="table-number-input"
            v-model="tableForm.table_number"
            type="text"
            maxlength="10"
            required
            placeholder="e.g. T-11 or VIP-1"
            :aria-invalid="Boolean(tableErrors.table_number)"
            :aria-describedby="tableErrors.table_number ? 'table-number-error' : undefined"
            class="w-full min-h-[44px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-base text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            :class="tableErrors.table_number ? 'border-[var(--color-berry)]' : 'border-[var(--color-line)]'"
            @input="tableErrors.table_number = ''; tableErrors.server = ''"
          />
          <p class="text-xs text-[var(--color-muted)]">
            Short label shown inside the floor circle/table (max 10 characters).
          </p>
          <p
            v-if="tableErrors.table_number"
            id="table-number-error"
            role="alert"
            class="text-sm font-semibold text-[var(--color-berry-ink)]"
          >
            {{ tableErrors.table_number }}
          </p>
        </div>

        <div class="space-y-2">
          <div class="flex items-center justify-between gap-2">
            <label for="table-capacity-input" class="block text-sm font-semibold text-[var(--color-ink)]">
              Seats
            </label>
            <div class="flex items-center gap-1.5">
              <button
                v-for="preset in [2, 4, 6, 8]"
                :key="preset"
                type="button"
                class="min-h-[30px] px-2.5 rounded-[6px] border text-xs font-semibold tabular-nums transition-ui cursor-pointer"
                :class="
                  tableForm.capacity === preset
                    ? 'bg-[var(--color-ink)] text-[var(--color-surface)] border-[var(--color-ink)]'
                    : 'bg-[var(--color-bg)] text-[var(--color-muted)] border-[var(--color-line)] hover:text-[var(--color-ink)]'
                "
                @click="tableForm.capacity = preset; tableErrors.capacity = ''"
              >
                {{ preset }}
              </button>
            </div>
          </div>

          <input
            id="table-capacity-input"
            v-model.number="tableForm.capacity"
            type="number"
            min="1"
            max="20"
            required
            :aria-invalid="Boolean(tableErrors.capacity)"
            :aria-describedby="tableErrors.capacity ? 'table-capacity-error' : undefined"
            class="w-full min-h-[44px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-base tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            :class="tableErrors.capacity ? 'border-[var(--color-berry)]' : 'border-[var(--color-line)]'"
            @input="tableErrors.capacity = ''; tableErrors.server = ''"
          />
          <p
            v-if="tableErrors.capacity"
            id="table-capacity-error"
            role="alert"
            class="text-sm font-semibold text-[var(--color-berry-ink)]"
          >
            {{ tableErrors.capacity }}
          </p>
        </div>
      </form>

      <template #footer>
        <div class="flex flex-wrap items-center justify-between gap-2 w-full">
          <div v-if="tableForm.id">
            <BaseButton
              v-if="!confirmDeleteTable"
              variant="ghost"
              size="md"
              icon="trash"
              @click="confirmDeleteTable = true"
            >
              Delete table
            </BaseButton>
            <BaseButton
              v-else
              variant="danger"
              size="md"
              :loading="isSavingTable"
              @click="handleDeleteTable"
            >
              Confirm delete
            </BaseButton>
          </div>
          <span v-else />

          <div class="flex items-center gap-2">
            <BaseButton variant="ghost" size="md" @click="isTableModalOpen = false">
              Cancel
            </BaseButton>
            <BaseButton
              type="submit"
              form="table-editor-form"
              variant="primary"
              size="md"
              :loading="isSavingTable"
            >
              {{ tableForm.id ? 'Save table' : 'Create table' }}
            </BaseButton>
          </div>
        </div>
      </template>
    </BaseDialog>

    <!-- Occupied Table Quick Action Modal (Pay-First, Dine-After choices) -->
    <BaseDialog
      :model-value="Boolean(selectedOccupied)"
      :title="selectedOccupied ? `${friendlyTableName(selectedOccupied.table.table_number)} · ${selectedOccupied.order?.payment_status === 'unpaid' ? 'Awaiting Payment' : 'Dining'}` : ''"
      :subtitle="selectedOccupied?.order ? `${friendlyOrderStatus(selectedOccupied.order)} · ${selectedTableOrders.reduce((s, o) => s + o.items.reduce((q, i) => q + i.quantity, 0), 0)} items · ${formatCurrency(selectedTableOrders.reduce((s, o) => s + o.total, 0))}` : ''"
      max-width="sm"
      @update:model-value="(open) => { if (!open) closeOccupiedModal() }"
    >
      <div v-if="selectedOccupied?.order" class="space-y-4">
        <div
          v-for="ord in selectedTableOrders"
          :key="ord.id"
          class="rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] p-3.5 space-y-2"
        >
          <div class="flex items-center justify-between gap-2">
            <p class="text-sm font-medium text-[var(--color-muted)]">
              Order #{{ ord.order_ref.replace(/^#?ORD-?/i, '') }}
            </p>
            <span
              class="px-2.5 py-0.5 rounded-[var(--radius-input)] text-sm font-semibold"
              :class="
                ord.payment_status === 'unpaid'
                  ? 'bg-[var(--color-honey-bg)] text-[var(--color-honey-ink)]'
                  : 'bg-[var(--color-leaf-bg)] text-[var(--color-leaf-ink)]'
              "
            >
              {{ ord.payment_status === 'unpaid' ? 'Unpaid' : friendlyOrderStatus(ord) }}
            </span>
          </div>
          <ul class="space-y-1.5 text-base text-[var(--color-ink)]">
            <li
              v-for="(item, idx) in ord.items"
              :key="`${item.menu_item_id}-${idx}`"
              class="space-y-1"
            >
              <div class="flex justify-between gap-2">
                <span class="truncate">{{ item.quantity }}× {{ item.name }}</span>
                <span class="tabular-nums font-semibold shrink-0">{{ formatCurrency(item.unit_price * item.quantity) }}</span>
              </div>
              <p v-if="item.notes" class="text-sm text-[var(--color-honey-ink)] bg-[var(--color-honey-bg)] px-2.5 py-0.5 rounded-[6px] inline-block">
                Note: {{ item.notes }}
              </p>
            </li>
          </ul>
        </div>

        <div class="space-y-2.5">
          <!-- If unpaid, cashiers/admins collect payment while hostesses view waiting notice -->
          <template v-if="selectedOccupied.order.payment_status === 'unpaid'">
            <BaseButton
              v-if="authStore.canCollectPayment"
              variant="primary"
              size="lg"
              icon="receipt"
              custom-class="w-full"
              @click="payOccupiedBill"
            >
              Collect Payment &amp; Send to Kitchen
            </BaseButton>
            <div
              v-else
              class="rounded-[var(--radius-input)] bg-[var(--color-honey-bg)] border border-[var(--color-honey)]/50 p-3.5 text-sm font-semibold text-[var(--color-honey-ink)]"
            >
              Waiting at Cashier counter for payment before cooking begins.
            </div>
          </template>

          <!-- If already paid, guests are dining: can order extra food or clear table when done -->
          <template v-else>
            <BaseButton
              variant="primary"
              size="lg"
              icon="plus"
              custom-class="w-full"
              @click="addFoodToOccupied"
            >
              Order Extra Food (Pay First)
            </BaseButton>

            <!-- Guard: Prevent clearing a table while food is still cooking or waiting at counter; force-clear is Admin-only -->
            <template v-if="selectedHasUnservedFood">
              <div
                v-if="!authStore.isAdmin"
                class="rounded-[var(--radius-input)] bg-[var(--color-honey-bg)] border border-[var(--color-honey)]/50 p-3.5 space-y-1"
              >
                <p class="text-sm font-semibold text-[var(--color-honey-ink)]">
                  Food is still active in the kitchen or at the pickup counter.
                </p>
                <p class="text-sm text-[var(--color-honey-ink)]/90">
                  Mark dishes as served in Orders before clearing, or ask an Admin to clear early.
                </p>
              </div>

              <div
                v-else-if="!confirmForceClear"
                class="rounded-[var(--radius-input)] bg-[var(--color-honey-bg)] border border-[var(--color-honey)]/50 p-3 space-y-2"
              >
                <p class="text-sm font-semibold text-[var(--color-honey-ink)]">
                  Food is still active in the kitchen or at the pickup counter.
                </p>
                <BaseButton
                  variant="ghost"
                  size="sm"
                  custom-class="w-full"
                  @click="confirmForceClear = true"
                >
                  Guests already left? Force-clear table...
                </BaseButton>
              </div>

              <div
                v-else
                class="rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/45 p-3 space-y-2.5"
              >
                <p class="text-sm font-bold text-[var(--color-berry-ink)]">
                  Confirm clearing {{ friendlyTableName(selectedOccupied.table.table_number) }}? Active kitchen tickets will be closed.
                </p>
                <div class="flex items-center gap-2">
                  <BaseButton
                    variant="ghost"
                    size="sm"
                    custom-class="flex-1"
                    @click="confirmForceClear = false"
                  >
                    Keep open
                  </BaseButton>
                  <BaseButton
                    variant="danger"
                    size="sm"
                    :loading="ordersStore.isSubmitting"
                    custom-class="flex-1"
                    @click="clearOccupiedTable(true)"
                  >
                    Yes, clear table
                  </BaseButton>
                </div>
              </div>
            </template>

            <BaseButton
              v-else
              variant="dark"
              size="lg"
              icon="check"
              :loading="ordersStore.isSubmitting"
              custom-class="w-full"
              @click="clearOccupiedTable(false)"
            >
              Clear Table (Guests Left)
            </BaseButton>
          </template>

          <BaseButton
            variant="outline"
            size="lg"
            icon="clock"
            custom-class="w-full"
            @click="viewOccupiedOrder"
          >
            View Kitchen Progress
          </BaseButton>
        </div>
      </div>
    </BaseDialog>
  </main>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import type { DiningTable, Order } from '@/types'
import { extractApiErrorMessage } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useTablesStore } from '@/stores/tables'
import { useOrdersStore } from '@/stores/orders'
import { useCartStore } from '@/stores/cart'
import { useToastStore } from '@/stores/toast'
import { formatCurrency, formatElapsedClock, formatOrderTarget, formatTableLabel, getManilaGreeting } from '@/utils/format'
import { useTicker } from '@/composables/useTicker'
import { executeViewTransition } from '@/utils/transition'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

interface TableEntry {
  table: DiningTable
  order: Order | null
  isOccupied: boolean
}

const router = useRouter()
const authStore = useAuthStore()
const tablesStore = useTablesStore()
const ordersStore = useOrdersStore()
const cartStore = useCartStore()
const toastStore = useToastStore()

const statusFilter = ref<'all' | 'available' | 'occupied'>('all')
const selectedOccupied = ref<TableEntry | null>(null)
const confirmForceClear = ref(false)
const { now, start: startTicker, stop: stopTicker } = useTicker()

const isTableModalOpen = ref(false)
const isSavingTable = ref(false)
const confirmDeleteTable = ref(false)
const tableForm = reactive({
  id: undefined as number | undefined,
  originalNumber: '',
  table_number: '',
  capacity: 4,
})
const tableErrors = reactive({
  table_number: '',
  capacity: '',
  server: '',
})

const suggestNextTableNumber = (): string => {
  const existingNumbers = tablesStore.tables.map((t) => {
    const m = /^T-(\d+)$/i.exec(t.table_number.trim())
    return m ? Number(m[1]) : 0
  })
  const next = Math.max(0, ...existingNumbers) + 1
  return `T-${String(next).padStart(2, '0')}`
}

const openTableEditor = (table?: DiningTable) => {
  tableErrors.table_number = ''
  tableErrors.capacity = ''
  tableErrors.server = ''
  confirmDeleteTable.value = false
  if (table) {
    tableForm.id = table.id
    tableForm.originalNumber = table.table_number
    tableForm.table_number = table.table_number
    tableForm.capacity = table.capacity
  } else {
    tableForm.id = undefined
    tableForm.originalNumber = ''
    tableForm.table_number = suggestNextTableNumber()
    tableForm.capacity = 4
  }
  isTableModalOpen.value = true
}

const saveTable = async () => {
  const cleanNumber = tableForm.table_number.replace(/\s+/g, ' ').trim()
  const cleanCapacity = Number(tableForm.capacity)

  tableErrors.table_number = cleanNumber
    ? cleanNumber.length > 10
      ? 'Table label must be 10 characters or fewer.'
      : ''
    : 'Please enter a table label.'
  tableErrors.capacity =
    Number.isInteger(cleanCapacity) && cleanCapacity >= 1 && cleanCapacity <= 20
      ? ''
      : 'Seats must be a whole number from 1 to 20.'
  tableErrors.server = ''

  if (tableErrors.table_number || tableErrors.capacity) return

  isSavingTable.value = true
  try {
    if (tableForm.id) {
      const updated = await tablesStore.updateTable(tableForm.id, {
        table_number: cleanNumber,
        capacity: cleanCapacity,
      })
      toastStore.success('Table updated', `${friendlyTableName(updated.table_number)} (${updated.capacity} seats) saved.`)
    } else {
      const created = await tablesStore.createTable({
        table_number: cleanNumber,
        capacity: cleanCapacity,
      })
      toastStore.success('Table added', `${friendlyTableName(created.table_number)} added to floor plan.`)
    }
    isTableModalOpen.value = false
  } catch (err: unknown) {
    tableErrors.server = extractApiErrorMessage(err, 'Could not save table. Please try again.')
  } finally {
    isSavingTable.value = false
  }
}

const handleDeleteTable = async () => {
  if (!tableForm.id) return
  isSavingTable.value = true
  tableErrors.server = ''
  try {
    await tablesStore.deleteTable(tableForm.id)
    toastStore.info('Table removed', `${friendlyTableName(tableForm.originalNumber)} removed from floor plan.`)
    isTableModalOpen.value = false
  } catch (err: unknown) {
    confirmDeleteTable.value = false
    tableErrors.server = extractApiErrorMessage(err, 'Could not delete this table.')
  } finally {
    isSavingTable.value = false
  }
}

const startTakeout = () => {
  cartStore.setTakeout('')
  executeViewTransition(() => {
    router.push('/pos')
  })
}

const selectedTableOrders = computed(() =>
  selectedOccupied.value ? ordersStore.getActiveOrdersForTable(selectedOccupied.value.table.id) : [],
)

const selectedHasUnservedFood = computed(() =>
  selectedOccupied.value
    ? ordersStore.hasUnservedKitchenOrdersForTable(selectedOccupied.value.table.id)
    : false,
)

const closeOccupiedModal = () => {
  selectedOccupied.value = null
  confirmForceClear.value = false
}

onMounted(async () => {
  startTicker()
  await tablesStore.fetchTables()
  ordersStore.startPolling(3500, 'active')
})

onUnmounted(() => {
  stopTicker()
  ordersStore.stopPolling()
})

const greeting = computed(() => getManilaGreeting(authStore.user?.name))

const tableEntries = computed<TableEntry[]>(() =>
  tablesStore.tables.map((table) => {
    const order = ordersStore.getOrderByTableId(table.id) ?? null
    return {
      table,
      order,
      isOccupied: Boolean(order) || table.status === 'occupied',
    }
  }),
)

const availableCount = computed(() => tableEntries.value.filter((e) => !e.isOccupied).length)
const occupiedCount = computed(() => tableEntries.value.filter((e) => e.isOccupied).length)

const filterTabs = computed(() => [
  { label: 'All Tables', value: 'all' as const, count: tableEntries.value.length },
  { label: 'Available', value: 'available' as const, count: availableCount.value },
  { label: 'Occupied', value: 'occupied' as const, count: occupiedCount.value },
])

const filteredTables = computed(() => {
  if (statusFilter.value === 'available') return tableEntries.value.filter((e) => !e.isOccupied)
  if (statusFilter.value === 'occupied') return tableEntries.value.filter((e) => e.isOccupied)
  return tableEntries.value
})

const readyOrders = computed(() => ordersStore.kdsReadyOrders)

const friendlyTableName = formatTableLabel

const readyBannerText = computed(() => {
  if (readyOrders.value.length === 1) {
    return `${formatOrderTarget(readyOrders.value[0])} food is ready!`
  }
  return `${readyOrders.value.length} orders have food ready!`
})

const friendlyOrderStatus = (order: Order) => {
  if (order.payment_status === 'unpaid') return 'Waiting for payment'
  switch (order.status) {
    case 'pending':
      return 'Paid · Sent to kitchen'
    case 'preparing':
      return 'Paid · Cooking now'
    case 'ready':
      return 'Paid · Food ready!'
    case 'served':
      return 'Paid · Dining now'
    default:
      return order.status
  }
}

const tableCardClasses = (entry: TableEntry) => {
  if (entry.order?.payment_status === 'unpaid') {
    return 'bg-[var(--color-surface)] border-[var(--color-honey)] shadow-[var(--shadow-card)] hover:border-[var(--color-accent)]'
  }
  if (entry.order?.status === 'ready') {
    return 'bg-[var(--color-surface)] border-[var(--color-leaf)] shadow-[var(--shadow-card)] hover:bg-[var(--color-leaf-bg)]/35'
  }
  if (entry.isOccupied) {
    return 'bg-[var(--color-surface)] border-[var(--color-pot)]/55 shadow-[var(--shadow-card)] hover:border-[var(--color-pot)]'
  }
  return 'bg-[var(--color-surface)] border-[var(--color-line)] shadow-[var(--shadow-card)] hover:border-[var(--color-accent)] hover:bg-[var(--color-accent-subtle)]/25'
}

const tableBadgeClasses = (entry: TableEntry) => {
  if (entry.order?.payment_status === 'unpaid') {
    return 'bg-[var(--color-honey-bg)] text-[var(--color-honey-ink)] border-[var(--color-honey)]/55'
  }
  if (entry.order?.status === 'ready') {
    return 'bg-[var(--color-leaf-bg)] text-[var(--color-leaf-ink)] border-[var(--color-leaf)]/50'
  }
  if (entry.isOccupied) {
    return 'bg-[var(--color-pot-bg)] text-[var(--color-pot-ink)] border-[var(--color-pot)]/45'
  }
  return 'bg-[var(--color-surface-alt)] text-[var(--color-ink)] border-[var(--color-line)]'
}

const tableBadgeIcon = (entry: TableEntry) => {
  if (entry.order?.payment_status === 'unpaid') return 'receipt'
  if (entry.order?.status === 'ready') return 'cloche'
  if (entry.isOccupied) return 'users'
  return 'check'
}

const tableBadgeText = (entry: TableEntry) => {
  if (entry.order?.payment_status === 'unpaid') return 'Unpaid'
  if (entry.order?.status === 'ready') return 'Food Ready'
  if (entry.isOccupied) return 'Occupied'
  return 'Available'
}

const tabletopClasses = (entry: TableEntry) => {
  if (entry.order?.status === 'ready') {
    return 'bg-[var(--color-leaf-bg)] border-[var(--color-leaf)] text-[var(--color-leaf-ink)]'
  }
  if (entry.isOccupied) {
    return 'bg-[var(--color-pot-bg)] border-[var(--color-pot)]/60 text-[var(--color-pot-ink)]'
  }
  return 'bg-[var(--color-bg)] border-[var(--color-line-strong)] text-[var(--color-ink)] group-hover:border-[var(--color-accent)] group-hover:bg-[var(--color-accent-subtle)]/60'
}

const chairColor = (entry: TableEntry) => {
  if (entry.order?.status === 'ready') return 'bg-[var(--color-leaf)]/60'
  if (entry.isOccupied) return 'bg-[var(--color-pot)]/55'
  return 'bg-[var(--color-line-strong)] group-hover:bg-[var(--color-accent)]/60'
}

// Step 1 -> Step 2 flow: Available table jumps straight to Take Order; Unpaid opens checkout for cashiers or modal for hostesses
const handleTableTap = (entry: TableEntry) => {
  if (!entry.isOccupied) {
    cartStore.clearCart()
    cartStore.setTable(entry.table.id, null, null)
    executeViewTransition(() => {
      router.push('/pos')
    })
  } else if (entry.order?.payment_status === 'unpaid' && authStore.canCollectPayment) {
    executeViewTransition(() => {
      router.push(`/payment/${entry.order!.id}`)
    })
  } else {
    confirmForceClear.value = false
    selectedOccupied.value = entry
  }
}

const addFoodToOccupied = () => {
  if (!selectedOccupied.value?.order) return
  const { table, order } = selectedOccupied.value
  cartStore.loadForAddon(table.id, order.id, order.order_ref)
  closeOccupiedModal()
  executeViewTransition(() => {
    router.push('/pos')
  })
}

const payOccupiedBill = () => {
  if (!selectedOccupied.value?.order) return
  const id = selectedOccupied.value.order.id
  closeOccupiedModal()
  executeViewTransition(() => {
    router.push(`/payment/${id}`)
  })
}

const clearOccupiedTable = async (force: boolean = false) => {
  if (!selectedOccupied.value) return
  const clearedTableId = selectedOccupied.value.table.id
  const ok = await ordersStore.clearTableAfterDining(clearedTableId, force)
  if (ok) {
    if (cartStore.selectedTableId === clearedTableId) {
      cartStore.resetAll()
    }
    closeOccupiedModal()
  }
}

const viewOccupiedOrder = () => {
  closeOccupiedModal()
  executeViewTransition(() => {
    router.push('/orders')
  })
}
</script>
