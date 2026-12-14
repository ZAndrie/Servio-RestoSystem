<template>
  <div class="relative flex-1 flex min-h-[100dvh] bg-[var(--color-bg)]">
    <!-- Main Ordering Area -->
    <main class="relative flex-1 min-w-0 max-w-[1440px] mx-auto flex flex-col px-[clamp(0.875rem,2vw,2rem)] pt-[clamp(0.75rem,1.9dvh,1.5rem)] pb-28 md:pb-6 gap-[clamp(0.75rem,1.6dvh,1.25rem)]">
      <!-- Top Flow Bar: Clean Typographic Step Rail + Quick Table Switcher -->
      <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div class="space-y-2 min-w-0">
          <div class="flex flex-wrap items-center gap-1.5 text-sm">
            <button
              type="button"
              class="min-h-[44px] -ml-2 px-2.5 rounded-[var(--radius-input)] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] font-semibold inline-flex items-center gap-1.5 transition-ui cursor-pointer"
              @click="backToTables"
            >
              <BaseIcon name="arrow-left" :size="14" />
              <span>{{ authStore.canManageTables ? '1. Tables' : 'Orders' }}</span>
            </button>

            <span class="text-[var(--color-line-strong)] font-mono" aria-hidden="true">/</span>

            <span
              v-if="cartStore.isTakeout"
              class="px-2.5 py-1 rounded-[var(--radius-input)] bg-[var(--color-accent-subtle)] text-[var(--color-accent)] font-bold"
            >
              Takeout{{ cartStore.customerName ? ` · ${cartStore.customerName}` : '' }}
            </span>
            <span
              v-else-if="selectedTable"
              class="px-2.5 py-1 rounded-[var(--radius-input)] bg-[var(--color-accent-subtle)] text-[var(--color-accent)] font-bold"
            >
              {{ authStore.canManageTables ? '2. Take Order' : 'Order' }} · {{ friendlyTableName(selectedTable.table_number) }}
            </span>
            <span
              v-else
              class="px-2.5 py-1 rounded-[var(--radius-input)] bg-[var(--color-honey-bg)] text-[var(--color-honey-ink)] font-bold"
            >
              Choose Table or Takeout
            </span>

            <span class="text-[var(--color-line-strong)] font-mono" aria-hidden="true">/</span>

            <span class="px-1 text-[var(--color-muted)] font-medium">
              {{ authStore.canCollectPayment ? '3. Pay & Send to Kitchen' : '3. Send to Cashier' }}
            </span>
          </div>

          <h1 class="servio-page-title text-[var(--color-ink)]">
            {{ greeting }}
          </h1>
          <p class="text-sm sm:text-base text-[var(--color-muted)] text-pretty">
            <template v-if="cartStore.isTakeout">
              Tap any dish below to build a takeout order.
            </template>
            <template v-else-if="selectedTable">
              Tap any dish below to add it straight to {{ friendlyTableName(selectedTable.table_number) }}.
            </template>
            <template v-else>
              Select a dining table or switch to Takeout, then tap dishes below.
            </template>
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <!-- Order Type Switcher: Dine-in vs Takeout -->
          <div
            role="group"
            aria-label="Order service type"
            class="inline-flex items-center p-1 rounded-[var(--radius-input)] bg-[var(--color-surface-alt)] border border-[var(--color-line)]"
          >
            <button
              type="button"
              :aria-pressed="!cartStore.isTakeout"
              class="min-h-[38px] px-3 rounded-[calc(var(--radius-input)-2px)] text-sm font-semibold transition-ui cursor-pointer"
              :class="
                !cartStore.isTakeout
                  ? 'bg-[var(--color-surface)] text-[var(--color-ink)] shadow-xs'
                  : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'
              "
              @click="switchToDineIn"
            >
              Dine-in
            </button>
            <button
              type="button"
              :aria-pressed="cartStore.isTakeout"
              class="min-h-[38px] px-3 rounded-[calc(var(--radius-input)-2px)] text-sm font-semibold transition-ui cursor-pointer"
              :class="
                cartStore.isTakeout
                  ? 'bg-[var(--color-accent)] text-[var(--color-surface)] shadow-xs'
                  : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'
              "
              @click="switchToTakeout"
            >
              Takeout
            </button>
          </div>

          <!-- Quick Table Switcher Combobox (also supports typing "07" -> T-07) -->
          <BaseCombobox
            v-if="!cartStore.isTakeout"
            :model-value="cartStore.selectedTableId"
            :options="tableOptions"
            variant="pill"
            icon="table"
            :allow-clear="false"
            placeholder="Choose table..."
            aria-label="Select dining table"
            view-transition-name="table-selector-pill"
            input-class="tabular-nums font-semibold"
            @select="onSelectTable"
          />
        </div>
      </header>

      <!-- Search Bar + Crisp Rectangular Category Tabs -->
      <section aria-label="Menu search and filters" class="space-y-3">
        <BaseCombobox
          v-model="searchQuery"
          :options="dishSearchOptions"
          variant="search"
          icon="search"
          filter-only
          clear-on-select
          placeholder="Find a dish, dessert, or drink..."
          aria-label="Search menu items"
          empty-text="No matching dishes found."
          @select="onSelectSearchDish"
        />

        <div
          class="flex items-center gap-1.5 overflow-x-auto pb-1 -mx-1 px-1"
          role="group"
          aria-label="Menu categories"
        >
          <button
            type="button"
            :aria-pressed="menuStore.activeCategoryId === null"
            class="min-h-[44px] px-4 rounded-[var(--radius-input)] text-sm font-semibold transition-ui whitespace-nowrap cursor-pointer shrink-0 border"
            :class="
              menuStore.activeCategoryId === null
                ? 'bg-[var(--color-ink)] text-[var(--color-surface)] border-[var(--color-ink)]'
                : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
            "
            @click="menuStore.setCategory(null)"
          >
            All Menu
          </button>

          <button
            v-for="cat in menuStore.categories"
            :key="cat.id"
            type="button"
            :aria-pressed="menuStore.activeCategoryId === cat.id"
            class="min-h-[44px] px-4 rounded-[var(--radius-input)] text-sm font-semibold transition-ui whitespace-nowrap cursor-pointer shrink-0 border"
            :class="
              menuStore.activeCategoryId === cat.id
                ? 'bg-[var(--color-ink)] text-[var(--color-surface)] border-[var(--color-ink)]'
                : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
            "
            @click="menuStore.setCategory(cat.id)"
          >
            {{ cat.name }}
          </button>
        </div>
      </section>

      <!-- Menu Catalog Grid (One-tap add — zero popups) -->
      <section aria-labelledby="pos-menu-heading" class="flex-1 min-w-0">
        <div class="flex items-baseline justify-between gap-2 mb-3">
          <h2 id="pos-menu-heading" class="label-tracked text-[var(--color-muted)]">
            Menu dishes
          </h2>
          <span class="text-sm text-[var(--color-muted)] tabular-nums">
            {{ displayedItems.length }} {{ displayedItems.length === 1 ? 'dish' : 'dishes' }}
          </span>
        </div>
        <div
          v-if="menuStore.isLoading && menuStore.items.length === 0"
          class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-3.5 sm:gap-4"
          aria-busy="true"
        >
          <div
            v-for="n in 6"
            :key="n"
            class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] overflow-hidden"
          >
            <div class="aspect-[4/3] bg-[var(--color-surface-alt)]" />
            <div class="p-4 space-y-3">
              <div class="h-5 w-2/3 rounded bg-[var(--color-surface-alt)]" />
              <div class="flex items-center justify-between">
                <div class="h-5 w-20 rounded bg-[var(--color-surface-alt)]" />
                <div class="w-9 h-9 rounded-full bg-[var(--color-surface-alt)]" />
              </div>
            </div>
          </div>
        </div>

        <div
          v-else-if="menuStore.error"
          role="alert"
          class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-berry)]/35 p-6 text-center space-y-3"
        >
          <p class="font-display text-lg font-bold text-[var(--color-ink)]">
            Could not load the menu
          </p>
          <p class="text-sm text-[var(--color-muted)] prose-measure mx-auto">
            {{ menuStore.error }}
          </p>
          <BaseButton variant="primary" size="md" @click="menuStore.fetchMenu()">
            Try again
          </BaseButton>
        </div>

        <div
          v-else-if="displayedItems.length === 0"
          class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] p-8 text-center space-y-2"
        >
          <p class="font-display text-lg font-bold text-[var(--color-ink)]">
            No dishes found
          </p>
          <p class="text-sm text-[var(--color-muted)] prose-measure mx-auto">
            Try searching another name or show the full menu.
          </p>
          <div class="pt-2">
            <BaseButton variant="secondary" size="sm" @click="resetFilters">
              Show all menu
            </BaseButton>
          </div>
        </div>

        <div
          v-else
          class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-2 xl:grid-cols-3 2xl:grid-cols-4 gap-3.5 sm:gap-4"
        >
          <MenuCard
            v-for="item in displayedItems"
            :key="item.id"
            :item="item"
            :cart-qty="getCartQty(item.id)"
            @add="handleQuickAdd"
          />
        </div>
      </section>

      <!-- Bottom Live Status Strip for Selected Table (Only when an active dine-in order exists) -->
      <TableStatusStrip
        v-if="!cartStore.isTakeout && selectedTable && selectedTableActiveOrder"
        :table-number="selectedTable.table_number"
        :active-order="selectedTableActiveOrder"
      />
    </main>

    <!-- Desktop Right Order Panel -->
    <aside
      ref="orderPanelRef"
      aria-label="Current order draft"
      class="hidden lg:flex flex-col w-[300px] xl:w-[348px] 2xl:w-[392px] shrink-0 bg-[var(--color-surface)] border-l border-[var(--color-line)] shadow-[var(--shadow-card)] sticky top-0 h-[100dvh]"
    >
      <OrderPanel
        :table-number="selectedTable?.table_number"
        @place-order="handlePlaceOrder"
        @cancel-edit="handleCancelEdit"
      />
    </aside>

    <!-- Phone & Compact Tablet Sticky Order Bar -->
    <div
      class="lg:hidden fixed inset-x-0 md:left-[72px] bottom-[calc(64px+env(safe-area-inset-bottom))] md:bottom-0 z-30 px-4 pb-3 md:pb-4 safe-pb-bar pointer-events-none"
    >
      <button
        type="button"
        class="pointer-events-auto w-full max-w-xl mx-auto min-h-[54px] px-4 py-3 rounded-[var(--radius-card)] bg-[var(--color-sidebar)] text-[var(--color-sidebar-ink)] shadow-[var(--shadow-float)] border border-[var(--color-sidebar-line)] flex items-center justify-between gap-3 active:translate-y-px transition-ui cursor-pointer"
        @click="isMobileSheetOpen = true"
      >
        <span class="flex items-center gap-2.5 text-base font-semibold min-w-0">
          <span class="min-w-[28px] h-[28px] px-2 rounded-[var(--radius-input)] bg-[var(--color-accent)] text-[var(--color-surface)] font-mono text-sm font-bold tabular-nums inline-flex items-center justify-center">
            {{ cartStore.itemCount }}
          </span>
          <span class="truncate">
            {{ cartStore.itemCount === 1 ? '1 item' : `${cartStore.itemCount} items` }}
            · <strong class="tabular-nums">{{ formatCurrency(cartStore.pricing.total) }}</strong>
          </span>
        </span>
        <span class="text-sm font-bold text-[var(--color-accent-soft)] shrink-0">
          View order
        </span>
      </button>
    </div>

    <!-- Mobile Order Sheet -->
    <BaseSheet
      v-model="isMobileSheetOpen"
      title="Your Order"
      :subtitle="
        cartStore.isTakeout
          ? (cartStore.customerName ? `Takeout · ${cartStore.customerName}` : 'Takeout')
          : (selectedTable ? friendlyTableName(selectedTable.table_number) : 'Select a table')
      "
      side="bottom"
    >
      <template #header-action>
        <button
          v-if="cartStore.items.length > 0"
          type="button"
          class="touch-extend-44 px-2 py-1 text-sm font-semibold text-[var(--color-muted)] hover:text-[var(--color-berry-ink)] cursor-pointer"
          @click="cartStore.clearCartWithUndo()"
        >
          Clear list
        </button>
      </template>

      <OrderPanel
        hide-header
        :table-number="selectedTable?.table_number"
        @place-order="handlePlaceOrder"
        @cancel-edit="handleCancelEdit"
      />
    </BaseSheet>

    <!-- Hostess Order Reference Slip (Printable 80mm Ticket for Cashier & Kitchen) -->
    <OrderReferenceSlipModal
      :order="referenceSlipOrder"
      done-label="View Orders"
      @close="closeReferenceSlip"
    />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useMenuStore } from '@/stores/menu'
import { useTablesStore } from '@/stores/tables'
import { useCartStore } from '@/stores/cart'
import { useOrdersStore } from '@/stores/orders'
import { useToastStore } from '@/stores/toast'
import type { MenuItem, Order } from '@/types'
import { formatCurrency, formatTableLabel, getManilaGreeting } from '@/utils/format'
import { executeViewTransition } from '@/utils/transition'
import BaseCombobox from '@/components/base/BaseCombobox.vue'
import type { ComboboxOption } from '@/components/base/BaseCombobox.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseSheet from '@/components/base/BaseSheet.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import MenuCard from '@/components/MenuCard.vue'
import OrderPanel from '@/components/OrderPanel.vue'
import OrderReferenceSlipModal from '@/components/OrderReferenceSlipModal.vue'
import TableStatusStrip from '@/components/TableStatusStrip.vue'

const router = useRouter()
const authStore = useAuthStore()
const menuStore = useMenuStore()
const tablesStore = useTablesStore()
const cartStore = useCartStore()
const ordersStore = useOrdersStore()
const toastStore = useToastStore()

const searchQuery = ref<string | number | null>('')
const isMobileSheetOpen = ref(false)
const orderPanelRef = ref<HTMLElement | null>(null)
const referenceSlipOrder = ref<Order | null>(null)

onMounted(async () => {
  await Promise.all([menuStore.fetchMenu(), tablesStore.fetchTables()])
  ordersStore.startPolling(3500, 'active')
})

onUnmounted(() => {
  ordersStore.stopPolling()
})

const greeting = computed(() => getManilaGreeting(authStore.user?.name))

const selectedTable = computed(() => cartStore.selectedTable)

const selectedTableActiveOrder = computed(() => {
  if (cartStore.isTakeout || !cartStore.selectedTableId) return null
  return ordersStore.getOrderByTableId(cartStore.selectedTableId) ?? null
})

const friendlyTableName = formatTableLabel

const tableOptions = computed<ComboboxOption[]>(() =>
  tablesStore.tables.map((t) => {
    const active = ordersStore.getOrderByTableId(t.id)
    const numericPart = t.table_number.replace(/\D/g, '')
    return {
      label: friendlyTableName(t.table_number),
      value: t.id,
      sublabel: active
        ? `Occupied · ${formatCurrency(active.total)}`
        : `Available · ${t.capacity} seats`,
      keywords: `${t.table_number} ${numericPart} table ${Number(numericPart)}`,
      dotClass: active ? 'bg-[var(--color-pot)]' : 'bg-[var(--color-leaf)]',
    }
  }),
)

const dishSearchOptions = computed<ComboboxOption[]>(() =>
  menuStore.items.map((item) => ({
    label: item.name,
    value: item.id,
    sublabel: item.is_available
      ? menuStore.getCategoryName(item.category_id)
      : 'Sold out',
    meta: formatCurrency(item.price),
    keywords: `${item.description ?? ''} ${menuStore.getCategoryName(item.category_id)}`,
    disabled: !item.is_available,
  })),
)

const displayedItems = computed(() => {
  const q = String(searchQuery.value ?? '').trim().toLowerCase()
  return menuStore.filteredItems.filter((item) => {
    if (!q) return true
    return (
      item.name.toLowerCase().includes(q) ||
      (item.description && item.description.toLowerCase().includes(q))
    )
  })
})

const getCartQty = (menuItemId: number) =>
  cartStore.items
    .filter((i) => i.menu_item_id === menuItemId)
    .reduce((sum, i) => sum + i.quantity, 0)

const backToTables = () => {
  executeViewTransition(() => {
    router.push(authStore.canManageTables ? '/tables' : '/orders')
  })
}

const switchToDineIn = () => {
  if (!cartStore.isTakeout) return
  if (cartStore.isEditingUnpaid) {
    cartStore.orderType = 'dine_in'
    return
  }
  cartStore.setTable(null, null, null)
}

const switchToTakeout = () => {
  if (cartStore.isTakeout) return
  if (cartStore.isEditingUnpaid) {
    cartStore.orderType = 'takeout'
    cartStore.selectedTableId = null
    return
  }
  if (cartStore.items.length > 0 && cartStore.isAddonMode) {
    cartStore.clearCart()
    toastStore.info('Order tray reset', 'Started a fresh tray for Takeout.')
  }
  cartStore.setTakeout(cartStore.customerName)
}

const onSelectTable = (opt: ComboboxOption) => {
  const tableId = Number(opt.value)
  if (!cartStore.isTakeout && tableId === cartStore.selectedTableId) return

  if (cartStore.isEditingUnpaid) {
    cartStore.orderType = 'dine_in'
    cartStore.selectedTableId = tableId
    return
  }

  const hadTableSpecificDraft =
    cartStore.items.length > 0 &&
    (cartStore.selectedTableId !== null || cartStore.isAddonMode)
  const existing = ordersStore.getOrderByTableId(tableId)

  // Prevent dishes drafted for one table from accidentally leaking onto another table
  if (hadTableSpecificDraft) {
    cartStore.clearCart()
    toastStore.info('Order tray reset', 'Started a fresh tray for the selected table.')
  }

  // If the chosen table already has an unpaid bill, take cashiers/admins to payment or hostess to orders
  if (existing && existing.payment_status === 'unpaid') {
    cartStore.setTable(tableId, existing.id, existing.order_ref)
    executeViewTransition(() => {
      router.push(authStore.canCollectPayment ? `/payment/${existing.id}` : '/orders')
    })
    return
  }

  executeViewTransition(() => {
    if (existing) {
      cartStore.loadForAddon(tableId, existing.id, existing.order_ref)
    } else {
      cartStore.setTable(tableId, null, null)
    }
  })
}

const onSelectSearchDish = (opt: ComboboxOption) => {
  const dish = menuStore.getItemById(Number(opt.value))
  if (dish && dish.is_available) {
    cartStore.addItem(dish)
    searchQuery.value = ''
  }
}

const resetFilters = () => {
  searchQuery.value = ''
  menuStore.setCategory(null)
}

const handleQuickAdd = (item: MenuItem) => {
  cartStore.addItem(item)
}

const handleCancelEdit = () => {
  const editId = cartStore.editingOrderId
  cartStore.clearCart()
  isMobileSheetOpen.value = false
  executeViewTransition(() => {
    router.push(authStore.canCollectPayment ? (editId ? `/payment/${editId}` : '/payment') : '/orders')
  })
}

// Pay-First, Dine-After: handles (1) editing an unpaid order, (2) Extra Food pay-first add-on, (3) new Dine-in or Takeout order
const handlePlaceOrder = async () => {
  if (!cartStore.hasValidTarget || cartStore.items.length === 0 || cartStore.hasSoldOutItems) {
    if (!cartStore.hasValidTarget) {
      toastStore.info('Select Table or Takeout', 'Choose a table or switch to Takeout first.')
    }
    return
  }

  const currentUser = authStore.user
  if (!currentUser) {
    toastStore.error('Session expired', 'Please sign in again before placing an order.')
    router.push('/login')
    return
  }

  try {
    let targetOrderId: number
    let createdOrderForSlip: Order | null = null

    if (cartStore.isEditingUnpaid && cartStore.editingOrderId) {
      const updated = await ordersStore.updateUnpaidOrderItems(
        cartStore.editingOrderId,
        cartStore.items,
        cartStore.discountType,
        cartStore.promoDiscount,
        {
          orderType: cartStore.orderType,
          tableId: cartStore.isTakeout ? null : cartStore.selectedTableId,
          customerName: cartStore.isTakeout ? cartStore.customerName : null,
          overrideReason: 'Overridden by cashier at counter',
        },
      )
      targetOrderId = updated.id
      cartStore.clearCart()
      if (updated.order_type === 'takeout') {
        cartStore.setTakeout(updated.customer_name ?? '')
      } else if (updated.table_id != null) {
        cartStore.setTable(updated.table_id, updated.id, updated.order_ref)
      }
    } else {
      const isTakeout = cartStore.isTakeout
      const table = selectedTable.value
      if (!isTakeout && !table) {
        toastStore.info('Choose a table first', 'Select a table from the switcher above.')
        return
      }

      const created = await ordersStore.createOrderForPayment({
        orderType: isTakeout ? 'takeout' : 'dine_in',
        tableId: isTakeout ? null : table!.id,
        tableNumber: isTakeout ? 'Takeout' : table!.table_number,
        customerName: isTakeout ? cartStore.customerName : null,
        items: cartStore.items,
        serverName: currentUser.name,
        userId: currentUser.id,
        allowOccupied: !isTakeout && cartStore.isAddonMode,
        discountType: cartStore.discountType,
        discountAmount: cartStore.promoDiscount,
        idempotencyKey: cartStore.draftIdempotencyKey,
      })
      targetOrderId = created.id
      createdOrderForSlip = created
      cartStore.clearCart()
      if (isTakeout) {
        cartStore.setTakeout('')
      } else if (table) {
        cartStore.setTable(table.id, created.id, created.order_ref)
      }
    }

    isMobileSheetOpen.value = false
    if (!authStore.canCollectPayment && createdOrderForSlip) {
      toastStore.success(
        `Reference ${createdOrderForSlip.order_ref} ready`,
        'Print this reference slip for the Cashier & Kitchen.',
      )
      referenceSlipOrder.value = createdOrderForSlip
      return
    }
    executeViewTransition(() => {
      router.push(authStore.canCollectPayment ? `/payment/${targetOrderId}` : '/orders')
    })
  } catch {
    // Error toast already shown by store
  }
}

const closeReferenceSlip = () => {
  referenceSlipOrder.value = null
  executeViewTransition(() => {
    router.push('/orders')
  })
}
</script>
