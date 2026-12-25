import { defineStore } from 'pinia'
import type { Category, MenuItem } from '@/types'
import { extractApiErrorMessage } from '@/services/api'
import { menuService } from '@/services/menuService'
import { useToastStore } from './toast'

interface MenuState {
  categories: Category[]
  items: MenuItem[]
  activeCategoryId: number | null
  isLoading: boolean
  error: string | null
  staggerKey: number
}

export const useMenuStore = defineStore('menu', {
  state: (): MenuState => ({
    categories: [],
    items: [],
    activeCategoryId: null,
    isLoading: false,
    error: null,
    staggerKey: 0,
  }),

  getters: {
    filteredItems: (state) => {
      if (!state.activeCategoryId) return state.items
      return state.items.filter((item) => item.category_id === state.activeCategoryId)
    },
    availableItems: (state) => state.items.filter((item) => item.is_available),
    lowStockItems: (state) =>
      state.items.filter(
        (item) =>
          item.daily_stock !== null &&
          item.daily_stock !== undefined &&
          item.daily_stock <= (item.low_stock_threshold ?? 5),
      ),
    getItemById: (state) => (id: number) => state.items.find((item) => item.id === id),
    getCategoryName: (state) => (categoryId: number) =>
      state.categories.find((c) => c.id === categoryId)?.name ?? 'Menu',
  },

  actions: {
    async fetchMenu() {
      this.isLoading = true
      this.error = null
      try {
        const [cats, items] = await Promise.all([
          menuService.getCategories(),
          menuService.getMenuItems(),
        ])
        this.categories = cats
        this.items = items
        this.staggerKey += 1
      } catch (err: unknown) {
        this.error = extractApiErrorMessage(err, 'Unable to load menu catalog.')
      } finally {
        this.isLoading = false
      }
    },

    // Term 6: Optimistic sold-out toggle with rollback and clear toast on failure
    async toggleAvailability(itemId: number, simulateFailure: boolean = false) {
      const item = this.items.find((i) => i.id === itemId)
      if (!item) return

      const toastStore = useToastStore()
      const previousState = item.is_available
      item.is_available = !previousState

      try {
        await menuService.toggleAvailability(itemId, item.is_available, simulateFailure)
        toastStore.success(
          item.name,
          item.is_available ? 'Back on the menu for staff.' : 'Marked sold out on ordering screens.',
        )
      } catch (err: unknown) {
        item.is_available = previousState
        toastStore.error(
          `Could not update ${item.name}`,
          extractApiErrorMessage(err, 'Availability was restored to its previous state.'),
        )
      }
    },

    setCategory(categoryId: number | null) {
      if (this.activeCategoryId === categoryId) return
      this.activeCategoryId = categoryId
      // Term 14: Trigger stagger only on category switch (never on polling refresh)
      this.staggerKey += 1
    },

    async saveItem(item: Partial<MenuItem>, imageFile?: File | null): Promise<boolean> {
      const toastStore = useToastStore()
      try {
        const saved = await menuService.saveMenuItem(item, imageFile)
        const idx = this.items.findIndex((i) => i.id === saved.id)
        if (idx !== -1) {
          this.items[idx] = saved
        } else {
          this.items.unshift(saved)
        }
        toastStore.success('Dish saved', `${saved.name} is now on the menu.`)
        return true
      } catch (err: unknown) {
        toastStore.error('Save failed', extractApiErrorMessage(err, 'Unable to save dish.'))
        return false
      }
    },

    async updateStock(
      itemId: number,
      dailyStock: number | null,
      lowStockThreshold?: number,
      defaultDailyStock?: number | null,
      priceOverride?: number | null,
    ): Promise<boolean> {
      const toastStore = useToastStore()
      try {
        const updated = await menuService.updateStock(
          itemId,
          dailyStock,
          lowStockThreshold,
          defaultDailyStock,
          priceOverride,
        )
        const idx = this.items.findIndex((i) => i.id === updated.id)
        if (idx !== -1) {
          this.items[idx] = updated
        }
        const priceNote =
          priceOverride !== undefined && priceOverride !== null
            ? ` (${updated.name} price: ₱${updated.price.toFixed(2)})`
            : ''
        toastStore.success(
          'Stock updated',
          (updated.daily_stock === null
            ? `${updated.name} set to unlimited portions.`
            : `${updated.name} stock set to ${updated.daily_stock} left.`) + priceNote,
        )
        return true
      } catch (err: unknown) {
        toastStore.error('Stock update failed', extractApiErrorMessage(err, 'Unable to update stock.'))
        return false
      }
    },

    async resetDailyStock(): Promise<boolean> {
      const toastStore = useToastStore()
      try {
        const res = await menuService.resetDailyStock()
        if (res.items.length > 0) {
          this.items = res.items
        }
        toastStore.success('Opening stock reset', res.message)
        return true
      } catch (err: unknown) {
        toastStore.error(
          'Reset failed',
          extractApiErrorMessage(err, 'Could not reset daily portion stock.'),
        )
        return false
      }
    },

    async deleteItem(itemId: number): Promise<boolean> {
      const toastStore = useToastStore()
      const target = this.items.find((i) => i.id === itemId)
      try {
        await menuService.deleteMenuItem(itemId)
        this.items = this.items.filter((i) => i.id !== itemId)
        toastStore.info('Dish removed', target ? `${target.name} was deleted from the menu.` : undefined)
        return true
      } catch (err: unknown) {
        toastStore.error('Cannot delete dish', extractApiErrorMessage(err, 'Mark it sold out instead.'))
        return false
      }
    },

    async saveCategory(name: string, categoryId?: number): Promise<boolean> {
      const toastStore = useToastStore()
      try {
        if (categoryId) {
          const updated = await menuService.updateCategory(categoryId, name)
          const idx = this.categories.findIndex((c) => c.id === categoryId)
          if (idx !== -1) this.categories[idx] = updated
          toastStore.success('Category updated', `${updated.name} saved.`)
        } else {
          const created = await menuService.createCategory(name)
          this.categories.push(created)
          toastStore.success('Category added', `${created.name} is now available.`)
        }
        return true
      } catch (err: unknown) {
        toastStore.error('Category failed', extractApiErrorMessage(err, 'Could not save category.'))
        return false
      }
    },

    async deleteCategory(categoryId: number): Promise<boolean> {
      const toastStore = useToastStore()
      try {
        await menuService.deleteCategory(categoryId)
        this.categories = this.categories.filter((c) => c.id !== categoryId)
        if (this.activeCategoryId === categoryId) {
          this.activeCategoryId = null
        }
        toastStore.info('Category removed')
        return true
      } catch (err: unknown) {
        toastStore.error('Cannot delete category', extractApiErrorMessage(err, 'Reassign its dishes first.'))
        return false
      }
    },
  },
})
