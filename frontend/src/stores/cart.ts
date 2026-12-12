import { defineStore } from 'pinia'
import type { DiscountType, MenuItem, Order, OrderItem, OrderType } from '@/types'
import { computeBirPricing } from '@/utils/pricing'
import { useTablesStore } from './tables'
import { useMenuStore } from './menu'
import { useSettingsStore } from './settings'
import { useToastStore } from './toast'

interface CartState {
  orderType: OrderType
  selectedTableId: number | null
  customerName: string
  discountType: DiscountType
  promoDiscount: number | null
  activeOrderId: number | null
  activeOrderRef: string | null
  editingOrderId: number | null
  draftIdempotencyKey: string
  items: OrderItem[]
}

const CART_STORAGE_KEY = 'servio_cart_draft'
let clientKeySeq = 0
const nextClientKey = (menuItemId: number) => `ci-${menuItemId}-${++clientKeySeq}`

const createIdempotencyKey = () =>
  typeof crypto !== 'undefined' && crypto.randomUUID
    ? crypto.randomUUID()
    : `draft-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`

const loadPersistedCart = (): CartState => {
  const empty: CartState = {
    orderType: 'dine_in',
    selectedTableId: null,
    customerName: '',
    discountType: 'none',
    promoDiscount: null,
    activeOrderId: null,
    activeOrderRef: null,
    editingOrderId: null,
    draftIdempotencyKey: createIdempotencyKey(),
    items: [],
  }
  if (typeof window === 'undefined') return empty
  try {
    const raw = window.sessionStorage.getItem(CART_STORAGE_KEY)
    if (!raw) return empty
    const parsed = JSON.parse(raw) as Partial<CartState>
    const items = Array.isArray(parsed.items)
      ? parsed.items.map((it) => ({
          ...it,
          client_key: it.client_key || nextClientKey(Number(it.menu_item_id || 0)),
          unit_price: Number(it.unit_price || 0),
          quantity: Number(it.quantity || 1),
        }))
      : []
    return {
      orderType: parsed.orderType === 'takeout' ? 'takeout' : 'dine_in',
      selectedTableId: parsed.selectedTableId != null ? Number(parsed.selectedTableId) : null,
      customerName: typeof parsed.customerName === 'string' ? parsed.customerName : '',
      discountType: (parsed.discountType as DiscountType) || 'none',
      promoDiscount: parsed.promoDiscount != null ? Number(parsed.promoDiscount) : null,
      activeOrderId: parsed.activeOrderId != null ? Number(parsed.activeOrderId) : null,
      activeOrderRef: parsed.activeOrderRef ? String(parsed.activeOrderRef) : null,
      editingOrderId: parsed.editingOrderId != null ? Number(parsed.editingOrderId) : null,
      draftIdempotencyKey:
        typeof parsed.draftIdempotencyKey === 'string' && parsed.draftIdempotencyKey
          ? parsed.draftIdempotencyKey
          : createIdempotencyKey(),
      items,
    }
  } catch {
    return empty
  }
}

const persistCart = (state: CartState) => {
  if (typeof window === 'undefined') return
  try {
    if (
      state.orderType === 'dine_in' &&
      state.selectedTableId === null &&
      !state.customerName &&
      state.discountType === 'none' &&
      state.items.length === 0 &&
      state.activeOrderId === null &&
      state.editingOrderId === null
    ) {
      window.sessionStorage.removeItem(CART_STORAGE_KEY)
      return
    }
    window.sessionStorage.setItem(
      CART_STORAGE_KEY,
      JSON.stringify({
        orderType: state.orderType,
        selectedTableId: state.selectedTableId,
        customerName: state.customerName,
        discountType: state.discountType,
        promoDiscount: state.promoDiscount,
        activeOrderId: state.activeOrderId,
        activeOrderRef: state.activeOrderRef,
        editingOrderId: state.editingOrderId,
        draftIdempotencyKey: state.draftIdempotencyKey,
        items: state.items,
      }),
    )
  } catch {
    // Ignore storage quota / private mode failures gracefully
  }
}

export const useCartStore = defineStore('cart', {
  state: (): CartState => loadPersistedCart(),

  getters: {
    selectedTable: (state) => {
      if (state.orderType === 'takeout' || !state.selectedTableId) return null
      const tablesStore = useTablesStore()
      return tablesStore.getTableById(state.selectedTableId) ?? null
    },
    itemCount: (state) => state.items.reduce((sum, item) => sum + item.quantity, 0),
    estimatedSubtotal: (state) =>
      state.items.reduce((sum, item) => sum + item.unit_price * item.quantity, 0),
    pricing(): ReturnType<typeof computeBirPricing> {
      const settingsStore = useSettingsStore()
      return computeBirPricing(this.estimatedSubtotal, this.discountType, this.promoDiscount, {
        vatEnabled: settingsStore.vatEnabled,
        serviceChargeRate: settingsStore.serviceChargeRate,
        isDineIn: this.orderType === 'dine_in',
      })
    },
    isTakeout: (state) => state.orderType === 'takeout',
    isAddonMode: (state) => state.activeOrderId !== null && state.editingOrderId === null,
    isEditingUnpaid: (state) => state.editingOrderId !== null,
    hasValidTarget: (state) => state.orderType === 'takeout' || state.selectedTableId !== null,
    isItemSoldOut: () => (menuItemId: number) => {
      const menuStore = useMenuStore()
      if (menuStore.items.length === 0) return false
      const live = menuStore.getItemById(menuItemId)
      return live ? !live.is_available : false
    },
    hasSoldOutItems(state): boolean {
      const menuStore = useMenuStore()
      if (menuStore.items.length === 0) return false
      return state.items.some((i) => {
        const live = menuStore.getItemById(i.menu_item_id)
        return live ? !live.is_available : false
      })
    },
  },

  actions: {
    setTable(
      tableId: number | null,
      orderId: number | null = null,
      orderRef: string | null = null,
    ) {
      this.orderType = 'dine_in'
      this.selectedTableId = tableId
      this.activeOrderId = orderId
      this.activeOrderRef = orderRef
      this.editingOrderId = null
      this.draftIdempotencyKey = createIdempotencyKey()
      persistCart(this.$state)
    },

    setTakeout(customerName: string = '') {
      this.orderType = 'takeout'
      this.selectedTableId = null
      this.customerName = customerName
      this.activeOrderId = null
      this.activeOrderRef = null
      this.editingOrderId = null
      this.draftIdempotencyKey = createIdempotencyKey()
      persistCart(this.$state)
    },

    setCustomerName(name: string) {
      this.customerName = name
      persistCart(this.$state)
    },

    setDiscount(discountType: DiscountType, promoDiscount: number | null = null) {
      this.discountType = discountType
      this.promoDiscount = discountType === 'promo' ? promoDiscount : null
      persistCart(this.$state)
    },

    addItem(menuItem: MenuItem, quantity: number = 1, notes: string = '') {
      if (!menuItem.is_available || quantity <= 0) return

      if (menuItem.daily_stock != null) {
        const currentQty = this.items
          .filter((i) => i.menu_item_id === menuItem.id)
          .reduce((sum, i) => sum + i.quantity, 0)
        if (currentQty + quantity > menuItem.daily_stock) {
          const toastStore = useToastStore()
          toastStore.error('Limited stock', `Only ${menuItem.daily_stock} left for ${menuItem.name}.`)
          return
        }
      }

      const cleanNote = notes.trim()
      const existing = this.items.find(
        (i) => i.menu_item_id === menuItem.id && (i.notes || '') === cleanNote,
      )
      if (existing) {
        existing.quantity += quantity
      } else {
        this.items.push({
          client_key: nextClientKey(menuItem.id),
          menu_item_id: menuItem.id,
          name: menuItem.name,
          unit_price: Number(menuItem.price),
          quantity,
          notes: cleanNote,
          image: menuItem.image,
          artwork: menuItem.artwork,
          menu_item: menuItem,
        })
      }
      persistCart(this.$state)
    },

    updateQuantity(index: number, delta: number) {
      const item = this.items[index]
      if (!item) return
      if (delta > 0 && this.isItemSoldOut(item.menu_item_id)) {
        const toastStore = useToastStore()
        toastStore.error('Dish sold out', `${item.name} is no longer available.`)
        return
      }
      const nextQty = item.quantity + delta
      if (nextQty <= 0) {
        this.removeItemAt(index)
      } else {
        if (delta > 0) {
          const live = useMenuStore().getItemById(item.menu_item_id)
          if (live && live.daily_stock != null) {
            const totalForDish = this.items
              .filter((i) => i.menu_item_id === item.menu_item_id)
              .reduce((sum, i) => sum + i.quantity, 0)
            if (totalForDish + delta > live.daily_stock) {
              const toastStore = useToastStore()
              toastStore.error('Limited stock', `Only ${live.daily_stock} left for ${item.name}.`)
              return
            }
          }
        }
        item.quantity = nextQty
        persistCart(this.$state)
      }
    },

    updateNotes(index: number, notes: string) {
      const item = this.items[index]
      if (item) {
        item.notes = notes
        persistCart(this.$state)
      }
    },

    removeItemAt(index: number) {
      if (index < 0 || index >= this.items.length) return
      const removed = this.items[index]
      this.items.splice(index, 1)
      persistCart(this.$state)
      if (removed) {
        const toastStore = useToastStore()
        toastStore.undo(
          `Removed ${removed.name}`,
          'Tap Undo to restore this line item.',
          () => {
            this.items.splice(Math.min(index, this.items.length), 0, removed)
            persistCart(this.$state)
          },
        )
      }
    },

    // Optimistic "Clear All" with an Undo toast instead of a confirm dialog
    clearCartWithUndo() {
      if (this.items.length === 0) return
      const snapshot = this.items.map((item) => ({ ...item }))
      const count = this.itemCount
      this.items = []
      persistCart(this.$state)

      const toastStore = useToastStore()
      toastStore.undo(
        'Order tray cleared',
        `${count} ${count === 1 ? 'item' : 'items'} removed from draft.`,
        () => {
          this.items = snapshot
          persistCart(this.$state)
        },
      )
    },

    clearCart() {
      this.items = []
      this.activeOrderId = null
      this.activeOrderRef = null
      this.editingOrderId = null
      this.discountType = 'none'
      this.promoDiscount = null
      this.draftIdempotencyKey = createIdempotencyKey()
      persistCart(this.$state)
    },

    resetAll() {
      this.orderType = 'dine_in'
      this.selectedTableId = null
      this.customerName = ''
      this.clearCart()
    },

    loadForAddon(tableId: number, orderId: number, orderRef: string) {
      this.orderType = 'dine_in'
      this.selectedTableId = tableId
      this.customerName = ''
      this.activeOrderId = orderId
      this.activeOrderRef = orderRef
      this.editingOrderId = null
      this.discountType = 'none'
      this.promoDiscount = null
      this.items = []
      this.draftIdempotencyKey = createIdempotencyKey()
      persistCart(this.$state)
    },

    // Allows stepping back from Step 3 (Pay Bill) to Step 2 (Take Order) to adjust an unpaid ticket
    loadUnpaidForEdit(order: Order) {
      this.orderType = order.order_type ?? 'dine_in'
      this.selectedTableId = order.order_type === 'takeout' ? null : order.table_id
      this.customerName = order.customer_name ?? ''
      this.discountType = order.discount_type ?? 'none'
      this.promoDiscount =
        order.discount_type === 'promo' ? Number(order.discount_amount || 0) : null
      this.activeOrderId = null
      this.activeOrderRef = order.order_ref
      this.editingOrderId = order.id
      this.items = order.items.map((item) => ({
        ...item,
        client_key: item.client_key || nextClientKey(item.menu_item_id),
        unit_price: Number(item.unit_price),
      }))
      persistCart(this.$state)
    },
  },
})
