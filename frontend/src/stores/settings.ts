import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import {
  DEFAULT_SETTINGS,
  getStoreSettings,
  updateStoreSettings,
  type UpdateStoreSettingPayload,
} from '@/services/settingsService'
import type { StoreSetting } from '@/types'

const SETTINGS_CACHE_KEY = 'servio_store_settings_v1'
const SETTINGS_REFRESH_TTL_MS = 45_000

function loadCachedSettings(): StoreSetting {
  if (typeof window === 'undefined') return { ...DEFAULT_SETTINGS }
  try {
    const raw = window.sessionStorage.getItem(SETTINGS_CACHE_KEY)
    if (!raw) return { ...DEFAULT_SETTINGS }
    const parsed = JSON.parse(raw) as Partial<StoreSetting>
    return {
      ...DEFAULT_SETTINGS,
      ...parsed,
      id: Number(parsed.id || 1),
      vat_enabled: parsed.vat_enabled !== undefined ? Boolean(parsed.vat_enabled) : DEFAULT_SETTINGS.vat_enabled,
      service_charge_rate: Number(parsed.service_charge_rate ?? DEFAULT_SETTINGS.service_charge_rate),
    }
  } catch {
    return { ...DEFAULT_SETTINGS }
  }
}

function saveCachedSettings(value: StoreSetting): void {
  if (typeof window === 'undefined') return
  try {
    window.sessionStorage.setItem(SETTINGS_CACHE_KEY, JSON.stringify(value))
  } catch {
    // Ignore storage errors in private mode
  }
}

export const useSettingsStore = defineStore('settings', () => {
  const settings = ref<StoreSetting>(loadCachedSettings())
  const isLoaded = ref(false)
  const isLoading = ref(false)
  const isSaving = ref(false)
  let lastFetchedAt = 0
  let activeFetchPromise: Promise<StoreSetting> | null = null

  const restaurantName = computed(() => settings.value.restaurant_name || DEFAULT_SETTINGS.restaurant_name)
  const tagline = computed(() => settings.value.tagline || '')
  const vatEnabled = computed(() => Boolean(settings.value.vat_enabled))
  const serviceChargeRate = computed(() => Number(settings.value.service_charge_rate ?? 0))

  async function fetchSettings(force = false): Promise<StoreSetting> {
    const isFresh = isLoaded.value && Date.now() - lastFetchedAt < SETTINGS_REFRESH_TTL_MS
    if (!force && isFresh) {
      return settings.value
    }
    if (activeFetchPromise) {
      return activeFetchPromise
    }

    isLoading.value = true
    activeFetchPromise = (async () => {
      try {
        const fresh = await getStoreSettings()
        settings.value = fresh
        saveCachedSettings(fresh)
        isLoaded.value = true
        lastFetchedAt = Date.now()
        return fresh
      } catch {
        // Retry once cleanly if single-threaded local dev server reset an initial concurrent request
        const fresh = await getStoreSettings()
        settings.value = fresh
        saveCachedSettings(fresh)
        isLoaded.value = true
        lastFetchedAt = Date.now()
        return fresh
      } finally {
        isLoading.value = false
        activeFetchPromise = null
      }
    })()

    return activeFetchPromise
  }

  async function refreshIfStale(): Promise<void> {
    if (isLoaded.value && Date.now() - lastFetchedAt < SETTINGS_REFRESH_TTL_MS) {
      return
    }
    try {
      await fetchSettings(true)
    } catch {
      // Preserve last known settings cleanly if backend is temporarily unreachable
    }
  }

  async function saveSettings(payload: UpdateStoreSettingPayload): Promise<StoreSetting> {
    isSaving.value = true
    try {
      const updated = await updateStoreSettings(payload)
      settings.value = updated
      saveCachedSettings(updated)
      isLoaded.value = true
      lastFetchedAt = Date.now()
      return updated
    } finally {
      isSaving.value = false
    }
  }

  return {
    settings,
    isLoaded,
    isLoading,
    isSaving,
    restaurantName,
    tagline,
    vatEnabled,
    serviceChargeRate,
    fetchSettings,
    refreshIfStale,
    saveSettings,
  }
})
