import { defineStore } from 'pinia'
import { computed, ref } from 'vue'
import { ACTIVE_BRANCH_STORAGE_KEY } from '@/services/api'
import { branchService, type SaveBranchPayload } from '@/services/branchService'
import { useAuthStore } from './auth'
import { useMenuStore } from './menu'
import { useOrdersStore } from './orders'
import { useSettingsStore } from './settings'
import { useTablesStore } from './tables'
import type { Branch } from '@/types'

export type BranchScope = 'all' | number

function readStoredScope(): BranchScope {
  if (typeof window === 'undefined') return 'all'
  const raw = window.localStorage.getItem(ACTIVE_BRANCH_STORAGE_KEY)
  if (!raw || raw === 'all') return 'all'
  const n = Number(raw)
  return Number.isInteger(n) && n > 0 ? n : 'all'
}

function writeStoredScope(scope: BranchScope | null): void {
  if (typeof window === 'undefined') return
  if (scope === null) {
    window.localStorage.removeItem(ACTIVE_BRANCH_STORAGE_KEY)
  } else {
    window.localStorage.setItem(ACTIVE_BRANCH_STORAGE_KEY, String(scope))
  }
}

export const useBranchStore = defineStore('branch', () => {
  const branches = ref<Branch[]>([])
  const selectedScope = ref<BranchScope>(readStoredScope())
  const isLoading = ref(false)
  const isLoaded = ref(false)
  const isSaving = ref(false)
  const scopeVersion = ref(0)

  let inFlightFetch: Promise<Branch[]> | null = null

  const authStore = useAuthStore()

  const canSwitchBranches = computed(() => {
    if (!authStore.isAuthenticated || !authStore.user) return false
    return Boolean(authStore.user.is_owner) || (authStore.user.role === 'admin' && authStore.user.branch_id == null)
  })

  const defaultBranch = computed<Branch | null>(
    () => branches.value.find((b) => b.is_default) ?? branches.value[0] ?? null,
  )

  const hasMultipleBranches = computed(() => branches.value.length > 1)

  const branchOptions = computed(() =>
    branches.value.map((b) => ({
      label: `${b.name} (${b.code})`,
      value: String(b.id),
    })),
  )

  const scopeOptions = computed(() => [
    { label: 'All Branches', value: 'all' },
    ...branchOptions.value,
  ])

  function setScopeFromSelect(value: string | number): void {
    const raw = String(value)
    void setBranchScope(raw === 'all' ? 'all' : Number(raw))
  }

  const activeBranchId = computed<number | null>(() => {
    if (!authStore.isAuthenticated || !authStore.user) return null
    if (authStore.user.branch_id != null) {
      return Number(authStore.user.branch_id)
    }
    if (!canSwitchBranches.value) {
      return defaultBranch.value?.id ?? 1
    }
    if (selectedScope.value === 'all') {
      return hasMultipleBranches.value ? null : (defaultBranch.value?.id ?? null)
    }
    return selectedScope.value
  })

  const writeBranchId = computed<number>(() => {
    if (activeBranchId.value != null) return activeBranchId.value
    return defaultBranch.value?.id ?? 1
  })

  const activeBranch = computed<Branch | null>(() => {
    const id = activeBranchId.value
    if (id == null) return null
    return branches.value.find((b) => b.id === id) ?? null
  })

  const activeBranchLabel = computed(() => {
    if (canSwitchBranches.value && hasMultipleBranches.value && selectedScope.value === 'all') {
      return 'All Branches'
    }
    if (activeBranch.value) {
      return activeBranch.value.name
    }
    if (authStore.user?.branch?.name) {
      return authStore.user.branch.name
    }
    return defaultBranch.value?.name ?? 'Main Branch'
  })

  function syncScopeToUser(): void {
    const user = authStore.user
    if (!user) return

    if (user.branch_id != null) {
      selectedScope.value = Number(user.branch_id)
      writeStoredScope(Number(user.branch_id))
      return
    }

    if (!canSwitchBranches.value) {
      const defId = defaultBranch.value?.id ?? 1
      selectedScope.value = defId
      writeStoredScope(defId)
      return
    }

    // Validate stored numeric branch ID still exists once branches are loaded
    if (typeof selectedScope.value === 'number' && branches.value.length > 0) {
      const exists = branches.value.some((b) => b.id === selectedScope.value)
      if (!exists) {
        selectedScope.value = 'all'
        writeStoredScope('all')
      }
    }
  }

  async function fetchBranches(force = false): Promise<Branch[]> {
    if (!authStore.isAuthenticated) return []
    if (!force && isLoaded.value && branches.value.length > 0) {
      syncScopeToUser()
      return branches.value
    }
    if (inFlightFetch) return inFlightFetch

    isLoading.value = true
    inFlightFetch = branchService
      .getBranches()
      .then((list) => {
        branches.value = list
        isLoaded.value = true
        syncScopeToUser()
        return list
      })
      .catch(() => branches.value)
      .finally(() => {
        isLoading.value = false
        inFlightFetch = null
      })

    return inFlightFetch
  }

  async function refreshActiveWorkspaceData(): Promise<void> {
    if (!authStore.isAuthenticated) return
    const settingsStore = useSettingsStore()
    const tablesStore = useTablesStore()
    const menuStore = useMenuStore()
    const ordersStore = useOrdersStore()

    await Promise.allSettled([
      settingsStore.fetchSettings(true),
      menuStore.fetchMenu(),
      tablesStore.fetchTables(),
      ordersStore.fetchOrders(false),
    ])
  }

  async function setBranchScope(scope: BranchScope): Promise<void> {
    if (!canSwitchBranches.value) return
    if (selectedScope.value === scope) return

    selectedScope.value = scope
    writeStoredScope(scope)
    scopeVersion.value++
    await refreshActiveWorkspaceData()
  }

  async function createBranch(payload: SaveBranchPayload): Promise<Branch> {
    isSaving.value = true
    try {
      const created = await branchService.createBranch(payload)
      branches.value = [...branches.value, created]
      scopeVersion.value++
      return created
    } finally {
      isSaving.value = false
    }
  }

  async function updateBranch(branchId: number, payload: Partial<SaveBranchPayload>): Promise<Branch> {
    isSaving.value = true
    try {
      const updated = await branchService.updateBranch(branchId, payload)
      branches.value = branches.value.map((b) => (b.id === branchId ? updated : b))
      scopeVersion.value++
      await useSettingsStore().fetchSettings(true).catch(() => {})
      return updated
    } finally {
      isSaving.value = false
    }
  }

  async function deleteBranch(branchId: number): Promise<void> {
    isSaving.value = true
    try {
      await branchService.deleteBranch(branchId)
      branches.value = branches.value.filter((b) => b.id !== branchId)
      if (selectedScope.value === branchId) {
        selectedScope.value = 'all'
        writeStoredScope('all')
        scopeVersion.value++
        await refreshActiveWorkspaceData()
      }
    } finally {
      isSaving.value = false
    }
  }

  function resetForSession(): void {
    branches.value = []
    isLoaded.value = false
    selectedScope.value = 'all'
    writeStoredScope(null)
  }

  return {
    branches,
    selectedScope,
    scopeVersion,
    isLoading,
    isLoaded,
    isSaving,
    canSwitchBranches,
    defaultBranch,
    hasMultipleBranches,
    branchOptions,
    scopeOptions,
    setScopeFromSelect,
    activeBranchId,
    writeBranchId,
    activeBranch,
    activeBranchLabel,
    fetchBranches,
    setBranchScope,
    createBranch,
    updateBranch,
    deleteBranch,
    resetForSession,
  }
})
