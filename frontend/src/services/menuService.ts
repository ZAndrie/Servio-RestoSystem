import api, { USE_MOCK, getActiveBranchHeader } from './api'
import { getMockBranchesSnapshot } from './branchService'
import { MOCK_CATEGORIES, MOCK_MENU_ITEMS } from './mockData'
import type { Category, MenuItem } from '@/types'

let memoryCategories: Category[] = JSON.parse(JSON.stringify(MOCK_CATEGORIES))
let memoryItems: MenuItem[] = JSON.parse(JSON.stringify(MOCK_MENU_ITEMS))

interface MockBranchMenuOverride {
  price?: number | null
  is_available?: boolean
  daily_stock?: number | null
  default_daily_stock?: number | null
  low_stock_threshold?: number
}

const mockBranchOverrides: Record<number, Record<number, MockBranchMenuOverride>> = {}

function getMockSecondaryBranchId(): number | null {
  const header = getActiveBranchHeader()
  if (!header || header === 'all') return null
  const branchId = Number(header)
  if (!Number.isInteger(branchId) || branchId <= 0) return null
  const branches = getMockBranchesSnapshot()
  const branch = branches.find((b) => b.id === branchId)
  if (!branch || branch.is_default) return null
  return branch.id
}

function applyMockBranchOverride(item: MenuItem, branchId: number | null): MenuItem {
  const copy: MenuItem = JSON.parse(JSON.stringify(item))
  if (branchId === null) return copy
  const override = mockBranchOverrides[branchId]?.[copy.id]
  if (!override) {
    if (copy.default_daily_stock != null) {
      copy.daily_stock = Number(copy.default_daily_stock)
      copy.is_available = copy.daily_stock > 0
    }
    return copy
  }
  if (override.price !== undefined && override.price !== null) {
    copy.price = Number(override.price)
  }
  if (override.is_available !== undefined) {
    copy.is_available = override.is_available
  }
  if (override.daily_stock !== undefined) {
    copy.daily_stock = override.daily_stock
  }
  if (override.default_daily_stock !== undefined) {
    copy.default_daily_stock = override.default_daily_stock
  }
  if (override.low_stock_threshold !== undefined) {
    copy.low_stock_threshold = override.low_stock_threshold
  }
  return copy
}

const readFileAsDataUrl = (file: File): Promise<string> =>
  new Promise((resolve, reject) => {
    const reader = new FileReader()
    reader.onload = () => resolve(String(reader.result || ''))
    reader.onerror = () => reject(new Error('Could not read the selected image file.'))
    reader.readAsDataURL(file)
  })

const normalizeMenuItem = (raw: Record<string, unknown>): MenuItem => {
  const categoryId = Number(raw.category_id ?? 1)
  const defaultArtwork = categoryId === 3 ? 'glass' : categoryId === 2 ? 'dessert' : 'bowl'
  return {
    id: Number(raw.id),
    category_id: categoryId,
    name: String(raw.name ?? ''),
    description: raw.description ? String(raw.description) : '',
    price: Number(raw.price ?? 0),
    is_available: Boolean(raw.is_available),
    is_popular: Boolean(raw.is_popular),
    daily_stock:
      raw.daily_stock !== null && raw.daily_stock !== undefined && raw.daily_stock !== ''
        ? Number(raw.daily_stock)
        : null,
    default_daily_stock:
      raw.default_daily_stock !== null &&
      raw.default_daily_stock !== undefined &&
      raw.default_daily_stock !== ''
        ? Number(raw.default_daily_stock)
        : null,
    low_stock_threshold:
      raw.low_stock_threshold != null ? Number(raw.low_stock_threshold) : 5,
    image: raw.image ? String(raw.image) : undefined,
    artwork: (raw.artwork as MenuItem['artwork']) || defaultArtwork,
  }
}

export const menuService = {
  async getCategories(): Promise<Category[]> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 40))
      return JSON.parse(JSON.stringify(memoryCategories))
    }
    const res = await api.get('/categories')
    return Array.isArray(res.data) ? res.data : []
  },

  async getMenuItems(): Promise<MenuItem[]> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 60))
      const branchId = getMockSecondaryBranchId()
      return memoryItems.map((item) => applyMockBranchOverride(item, branchId))
    }
    const res = await api.get('/menu-items')
    return Array.isArray(res.data) ? res.data.map(normalizeMenuItem) : []
  },

  async toggleAvailability(
    itemId: number,
    nextAvailable: boolean,
    shouldFail: boolean = false,
  ): Promise<boolean> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 110))
      if (shouldFail) {
        throw new Error('Could not save right now. Availability was restored.')
      }
      const branchId = getMockSecondaryBranchId()
      const baseItem = memoryItems.find((i) => i.id === itemId)
      if (!baseItem) return false
      if (branchId !== null) {
        mockBranchOverrides[branchId] ??= {}
        mockBranchOverrides[branchId][itemId] = {
          ...(mockBranchOverrides[branchId][itemId] ?? {}),
          is_available: nextAvailable,
        }
        return nextAvailable
      }
      baseItem.is_available = nextAvailable
      return baseItem.is_available
    }

    const res = await api.patch(`/menu-items/${itemId}/availability`, {
      is_available: nextAvailable,
    })
    return Boolean(res.data.is_available)
  },

  async saveMenuItem(item: Partial<MenuItem>, imageFile?: File | null): Promise<MenuItem> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 120))
      let resolvedImage = item.image
      if (imageFile) {
        resolvedImage = await readFileAsDataUrl(imageFile)
      }

      if (item.id) {
        const idx = memoryItems.findIndex((i) => i.id === item.id)
        if (idx !== -1) {
          memoryItems[idx] = {
            ...memoryItems[idx],
            ...item,
            price: Number(item.price ?? memoryItems[idx].price),
            image: resolvedImage,
          } as MenuItem
          return JSON.parse(JSON.stringify(memoryItems[idx]))
        }
      }

      const id = Math.max(...memoryItems.map((i) => i.id), 0) + 1
      const categoryId = item.category_id || 1
      const defaultArtwork = categoryId === 3 ? 'glass' : categoryId === 2 ? 'dessert' : 'bowl'
      const created: MenuItem = {
        id,
        category_id: categoryId,
        name: item.name?.trim() || 'Untitled Dish',
        description: item.description?.trim() || '',
        price: Number(item.price) || 0,
        is_available: item.is_available ?? true,
        is_popular: item.is_popular ?? false,
        daily_stock: item.daily_stock ?? null,
        default_daily_stock: item.default_daily_stock ?? null,
        low_stock_threshold: item.low_stock_threshold ?? 5,
        image: resolvedImage || undefined,
        artwork: item.artwork || defaultArtwork,
      }
      memoryItems.unshift(created)
      return JSON.parse(JSON.stringify(created))
    }

    // Live Laravel API: send multipart/form-data whenever a real image file is uploaded
    if (imageFile) {
      const formData = new FormData()
      if (item.name) formData.append('name', item.name.trim())
      if (item.category_id !== undefined) formData.append('category_id', String(item.category_id))
      if (item.price !== undefined) formData.append('price', String(item.price))
      if (item.description !== undefined) formData.append('description', item.description)
      if (item.is_popular !== undefined) formData.append('is_popular', item.is_popular ? '1' : '0')
      if (item.daily_stock !== undefined) {
        formData.append('daily_stock', item.daily_stock === null ? '' : String(item.daily_stock))
      }
      if (item.default_daily_stock !== undefined) {
        formData.append(
          'default_daily_stock',
          item.default_daily_stock === null ? '' : String(item.default_daily_stock),
        )
      }
      if (item.low_stock_threshold !== undefined) {
        formData.append('low_stock_threshold', String(item.low_stock_threshold))
      }
      formData.append('image', imageFile)

      if (item.id) {
        formData.append('_method', 'PUT')
        const res = await api.post(`/menu-items/${item.id}`, formData, {
          headers: { 'Content-Type': 'multipart/form-data' },
        })
        return normalizeMenuItem(res.data)
      }

      const res = await api.post('/menu-items', formData, {
        headers: { 'Content-Type': 'multipart/form-data' },
      })
      return normalizeMenuItem(res.data)
    }

    if (item.id) {
      const res = await api.put(`/menu-items/${item.id}`, {
        ...item,
        remove_image: item.image === undefined,
      })
      return normalizeMenuItem(res.data)
    }
    const res = await api.post('/menu-items', item)
    return normalizeMenuItem(res.data)
  },

  async updateStock(
    itemId: number,
    dailyStock: number | null,
    lowStockThreshold?: number,
    defaultDailyStock?: number | null,
    priceOverride?: number | null,
  ): Promise<MenuItem> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 80))
      const found = memoryItems.find((i) => i.id === itemId)
      if (!found) throw new Error('Dish not found')
      const branchId = getMockSecondaryBranchId()
      if (branchId !== null) {
        mockBranchOverrides[branchId] ??= {}
        const current = mockBranchOverrides[branchId][itemId] ?? {}
        const nextOverride: MockBranchMenuOverride = {
          ...current,
          daily_stock: dailyStock,
          ...(defaultDailyStock !== undefined ? { default_daily_stock: defaultDailyStock } : {}),
          ...(lowStockThreshold !== undefined ? { low_stock_threshold: lowStockThreshold } : {}),
          ...(priceOverride !== undefined ? { price: priceOverride } : {}),
        }
        if (dailyStock !== null && dailyStock <= 0) nextOverride.is_available = false
        else if (dailyStock === null || dailyStock > 0) nextOverride.is_available = true
        mockBranchOverrides[branchId][itemId] = nextOverride
        return applyMockBranchOverride(found, branchId)
      }
      found.daily_stock = dailyStock
      if (defaultDailyStock !== undefined) found.default_daily_stock = defaultDailyStock
      if (lowStockThreshold !== undefined) found.low_stock_threshold = lowStockThreshold
      if (priceOverride !== undefined && priceOverride !== null) found.price = priceOverride
      if (dailyStock !== null && dailyStock <= 0) found.is_available = false
      else if (dailyStock === null || dailyStock > 0) found.is_available = true
      return JSON.parse(JSON.stringify(found))
    }

    const payload: Record<string, unknown> = { daily_stock: dailyStock }
    if (lowStockThreshold !== undefined) {
      payload.low_stock_threshold = lowStockThreshold
    }
    if (defaultDailyStock !== undefined) {
      payload.default_daily_stock = defaultDailyStock
    }
    if (priceOverride !== undefined) {
      payload.price_override = priceOverride
    }
    const res = await api.patch(`/menu-items/${itemId}/stock`, payload)
    return normalizeMenuItem(res.data)
  },

  async resetDailyStock(): Promise<{ message: string; updated_count: number; items: MenuItem[] }> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 90))
      const branchId = getMockSecondaryBranchId()
      let updatedCount = 0
      if (branchId !== null) {
        mockBranchOverrides[branchId] ??= {}
        memoryItems.forEach((baseItem) => {
          const cur = mockBranchOverrides[branchId]?.[baseItem.id]
          const targetDefault = cur ? cur.default_daily_stock : baseItem.default_daily_stock
          if (targetDefault != null) {
            const target = Number(targetDefault)
            const avail = target > 0
            const currentStock = cur?.daily_stock !== undefined ? cur.daily_stock : baseItem.daily_stock
            const currentAvail = cur?.is_available !== undefined ? cur.is_available : baseItem.is_available
            if (currentStock !== target || currentAvail !== avail) {
              mockBranchOverrides[branchId]![baseItem.id] = {
                ...(cur ?? {}),
                daily_stock: target,
                default_daily_stock: target,
                is_available: avail,
              }
              updatedCount += 1
            }
          }
        })
        return {
          message:
            updatedCount > 0
              ? `Opening portion stock reset for ${updatedCount} dish(es).`
              : 'All tracked dishes are already at their opening portion stock.',
          updated_count: updatedCount,
          items: memoryItems.map((item) => applyMockBranchOverride(item, branchId)),
        }
      }
      memoryItems.forEach((item) => {
        if (item.default_daily_stock != null) {
          const target = Number(item.default_daily_stock)
          const avail = target > 0
          if (item.daily_stock !== target || item.is_available !== avail) {
            item.daily_stock = target
            item.is_available = avail
            updatedCount += 1
          }
        }
      })
      return {
        message:
          updatedCount > 0
            ? `Opening portion stock reset for ${updatedCount} dish(es).`
            : 'All tracked dishes are already at their opening portion stock.',
        updated_count: updatedCount,
        items: JSON.parse(JSON.stringify(memoryItems)),
      }
    }

    const res = await api.post('/menu-items/reset-daily-stock')
    const rawItems = Array.isArray(res.data?.items) ? res.data.items : []
    return {
      message: String(res.data?.message || 'Opening stock reset complete.'),
      updated_count: Number(res.data?.updated_count ?? 0),
      items: rawItems.map(normalizeMenuItem),
    }
  },

  async deleteMenuItem(itemId: number): Promise<void> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 90))
      memoryItems = memoryItems.filter((i) => i.id !== itemId)
      return
    }
    await api.delete(`/menu-items/${itemId}`)
  },

  async createCategory(name: string): Promise<Category> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 80))
      const slug = name.trim().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')
      if (memoryCategories.some((c) => c.slug === slug)) {
        throw new Error('A category with that name already exists.')
      }
      const created: Category = {
        id: Math.max(...memoryCategories.map((c) => c.id), 0) + 1,
        name: name.trim(),
        slug,
        menu_items_count: 0,
      }
      memoryCategories.push(created)
      return JSON.parse(JSON.stringify(created))
    }
    const res = await api.post('/categories', { name: name.trim() })
    return res.data
  },

  async updateCategory(categoryId: number, name: string): Promise<Category> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 80))
      const cat = memoryCategories.find((c) => c.id === categoryId)
      if (!cat) throw new Error('Category not found.')
      const slug = name.trim().toLowerCase().replace(/[^a-z0-9]+/g, '-').replace(/^-|-$/g, '')
      if (memoryCategories.some((c) => c.id !== categoryId && c.slug === slug)) {
        throw new Error('A category with that name already exists.')
      }
      cat.name = name.trim()
      cat.slug = slug
      return JSON.parse(JSON.stringify(cat))
    }
    const res = await api.put(`/categories/${categoryId}`, { name: name.trim() })
    return res.data
  },

  async deleteCategory(categoryId: number): Promise<void> {
    if (USE_MOCK) {
      await new Promise((r) => setTimeout(r, 80))
      if (memoryItems.some((i) => i.category_id === categoryId)) {
        throw new Error('Cannot delete category that still has menu items.')
      }
      memoryCategories = memoryCategories.filter((c) => c.id !== categoryId)
      return
    }
    await api.delete(`/categories/${categoryId}`)
  },
}
