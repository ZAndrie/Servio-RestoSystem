<template>
  <div class="min-h-[100dvh] flex bg-[var(--color-bg)] text-[var(--color-ink)]">
    <!-- WCAG 2.4.1 Skip to Main Content -->
    <a
      v-if="showNavigation"
      href="#app-main-content"
      class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[200] focus:px-4 focus:py-2.5 focus:rounded-[var(--radius-input)] focus:bg-[var(--color-accent)] focus:text-[var(--color-surface)] focus:font-bold focus:text-sm focus:shadow-lg"
    >
      Skip to main content
    </a>

    <!-- Desktop (244px-260px) & Tablet (72px icon rail) Midnight Obsidian Sidebar -->
    <aside
      v-if="showNavigation"
      aria-label="Primary navigation"
      class="hidden md:flex flex-col justify-between shrink-0 w-[72px] xl:w-[244px] 2xl:w-[260px] bg-[var(--color-sidebar)] text-[var(--color-sidebar-ink)] border-r border-[var(--color-sidebar-line)] sticky top-0 h-[100dvh] py-2.5 px-2 xl:px-3.5 no-print transition-ui"
    >
      <div class="space-y-2.5 min-h-0 flex-1 overflow-y-auto pr-0.5">
        <router-link
          :to="homeRoute"
          class="flex items-center justify-center xl:justify-start gap-2.5 px-1 py-0.5 rounded-[var(--radius-input)] focus-visible:outline-2 focus-visible:outline-[var(--color-accent-soft)]"
          aria-label="Servio home"
        >
          <span class="xl:hidden inline-flex">
            <ServioLogo dark variant="icon" size="md" alt="Servio" />
          </span>
          <span class="hidden xl:inline-flex">
            <ServioLogo dark size="sm" alt="Servio" />
          </span>
          <div class="hidden xl:block min-w-0">
            <p class="text-[11px] font-semibold uppercase tracking-[0.08em] text-[var(--color-accent-bright)] leading-tight">
              Restaurant
            </p>
            <p class="text-xs font-medium text-[var(--color-sidebar-muted)] truncate leading-tight">
              {{ authStore.isSuperAdmin ? 'Store Owner' : authStore.isAdmin ? 'Manager' : 'Staff Menu' }}
            </p>
          </div>
        </router-link>

        <!-- Branch Context Switcher (Owner / Multi-Branch Managers) or Assigned Branch Label -->
        <div v-if="branchStore.branches.length > 0" class="hidden xl:block px-1">
          <div v-if="branchStore.canSwitchBranches && branchStore.hasMultipleBranches" class="space-y-1">
            <label for="sidebar-branch-select" class="sr-only">Active Branch</label>
            <select
              id="sidebar-branch-select"
              :value="String(branchStore.selectedScope)"
              aria-label="Active Branch"
              class="w-full min-h-[32px] px-2.5 rounded-[var(--radius-input)] bg-white/[0.06] border border-white/12 text-xs font-semibold text-white focus:border-[var(--color-accent-bright)] focus:outline-none cursor-pointer"
              @change="onBranchSelectChange"
            >
              <option value="all" class="bg-[#181615] text-white">All Branches</option>
              <option
                v-for="b in branchStore.branches"
                :key="b.id"
                :value="String(b.id)"
                class="bg-[#181615] text-white"
              >
                {{ b.name }} ({{ b.code }})
              </option>
            </select>
          </div>
          <div
            v-else
            class="flex items-center justify-between gap-2 px-2.5 py-1 rounded-[var(--radius-input)] bg-white/[0.04] border border-white/[0.07] text-[11px]"
          >
            <span class="text-[var(--color-sidebar-muted)] truncate">{{ branchStore.activeBranchLabel }}</span>
            <router-link
              v-if="authStore.isSuperAdmin"
              to="/admin/settings"
              class="text-[var(--color-accent-bright)] font-semibold hover:underline shrink-0"
            >
              Branches
            </router-link>
          </div>
        </div>

        <nav class="space-y-2" aria-label="Workspace screens">
          <div
            v-for="(group, groupIdx) in navGroups"
            :key="group.heading || `g-${groupIdx}`"
            :class="groupIdx > 0 ? 'pt-2 border-t border-white/[0.08]' : ''"
          >
            <p
              v-if="group.heading"
              class="hidden xl:block px-3 pb-1 text-[10px] font-semibold uppercase tracking-[0.08em] text-[var(--color-sidebar-muted)]/75"
            >
              {{ group.heading }}
            </p>
            <div class="flex flex-col gap-0.5">
              <router-link
                v-for="item in group.items"
                :key="item.to"
                :to="item.to"
                :title="item.label"
                :aria-label="item.badge && item.badge > 0 ? `${item.label} (${item.badge})` : item.label"
                class="group relative flex items-center justify-center xl:justify-start gap-2.5 min-h-[35px] px-2.5 xl:px-3 rounded-[var(--radius-input)] text-sm font-medium border transition-ui"
                :class="
                  isNavActive(item)
                    ? 'bg-white/[0.09] text-white border-white/10 shadow-xs font-semibold'
                    : 'border-transparent text-[var(--color-sidebar-muted)] hover:text-white hover:bg-white/[0.04]'
                "
                :aria-current="isNavActive(item) ? 'page' : undefined"
              >
                <span
                  class="inline-flex items-center justify-center optical-nav-icon shrink-0 transition-ui"
                  :class="isNavActive(item) ? 'text-[var(--color-accent-bright)]' : 'text-[var(--color-sidebar-muted)] group-hover:text-white'"
                  aria-hidden="true"
                >
                  <BaseIcon :name="item.icon" :size="17" />
                </span>
                <span class="hidden xl:inline truncate text-[14px]">{{ item.label }}</span>
                <span
                  v-if="item.badge && item.badge > 0"
                  aria-hidden="true"
                  class="hidden xl:inline-flex ml-auto min-w-[20px] h-[20px] px-1.5 items-center justify-center rounded-[6px] font-mono text-[11px] font-bold tabular-nums"
                  :class="
                    isNavActive(item)
                      ? 'bg-[var(--color-accent-bright)]/20 text-[var(--color-accent-bright)]'
                      : item.badgeTone === 'amber'
                        ? 'bg-[var(--color-honey)]/20 text-[var(--color-honey)]'
                        : 'bg-[var(--color-sidebar-surface)] text-[var(--color-kds-leaf)]'
                  "
                >
                  {{ item.badge }}
                </span>
                <span
                  v-if="item.badge && item.badge > 0"
                  aria-hidden="true"
                  class="xl:hidden absolute top-1 right-1 min-w-[16px] h-[16px] px-1 inline-flex items-center justify-center rounded-[var(--radius-pill)] text-[10px] font-bold tabular-nums bg-[var(--color-kds-leaf)] text-[var(--color-kds-bg)]"
                >
                  {{ item.badge }}
                </span>
              </router-link>
            </div>
          </div>
        </nav>
      </div>

      <!-- Staff Shift Card + Sign Out -->
      <div class="pt-2 border-t border-[var(--color-sidebar-line)] space-y-1 shrink-0">
        <button
          id="sidebar-account-button"
          type="button"
          class="w-full min-h-[36px] flex items-center justify-center xl:justify-start gap-2.5 px-2.5 py-1.5 rounded-[var(--radius-input)] bg-white/[0.03] hover:bg-white/[0.08] border border-white/[0.06] hover:border-white/15 transition-ui cursor-pointer text-left"
          title="Account & active devices"
          aria-label="Account and active devices"
          @click="isAccountModalOpen = true"
        >
          <span
            class="w-2 h-2 rounded-full shrink-0"
            :class="authStore.isSessionExpiringSoon ? 'bg-[var(--color-honey)] animate-pulse' : 'bg-[var(--color-kds-leaf)]'"
            aria-hidden="true"
          />
          <div class="hidden xl:block min-w-0 flex-1">
            <p class="text-sm font-semibold text-white truncate leading-tight">
              {{ discreetStaffName }}
            </p>
            <p class="text-xs text-[var(--color-sidebar-muted)] truncate">
              {{ authStore.isSessionExpiringSoon ? 'Session expiring soon' : authStore.roleLabel }}
            </p>
          </div>
          <BaseIcon name="shield" :size="15" custom-class="xl:hidden text-[var(--color-sidebar-muted)] shrink-0" />
        </button>

        <button
          type="button"
          class="w-full min-h-[36px] px-2.5 xl:px-3 rounded-[var(--radius-input)] flex items-center justify-center xl:justify-start gap-2.5 text-sm font-medium text-[var(--color-sidebar-muted)] hover:text-white hover:bg-white/[0.05] transition-ui cursor-pointer"
          aria-label="Sign out"
          title="Sign out"
          @click="handleLogout"
        >
          <BaseIcon name="logout" :size="17" custom-class="optical-nav-icon shrink-0" />
          <span class="hidden xl:inline">Sign out</span>
        </button>
      </div>
    </aside>

    <!-- Main Content Outlet -->
    <div
      id="app-main-content"
      tabindex="-1"
      class="flex-1 min-w-0 flex flex-col focus:outline-none"
      :class="showNavigation ? 'pb-[72px] md:pb-0' : ''"
    >
      <slot />
    </div>

    <!-- Phone (< 768px): Admin More Popover Menu -->
    <div
      v-if="showNavigation && mobileOverflowItems.length > 0 && isMobileMoreOpen"
      class="md:hidden fixed inset-0 z-30 bg-black/45 backdrop-blur-xs no-print"
      aria-hidden="true"
      @click="isMobileMoreOpen = false"
    />
    <div
      v-if="showNavigation && mobileOverflowItems.length > 0 && isMobileMoreOpen"
      id="mobile-more-nav"
      role="dialog"
      aria-label="More navigation"
      class="md:hidden fixed bottom-[calc(68px+env(safe-area-inset-bottom))] inset-x-3 z-40 rounded-[var(--radius-card)] bg-[var(--color-sidebar)] text-[var(--color-sidebar-ink)] border border-[var(--color-sidebar-line)] shadow-[var(--shadow-float)] p-2 space-y-1 no-print"
    >
      <router-link
        v-for="item in mobileOverflowItems"
        :key="`more-${item.to}`"
        :to="item.to"
        class="min-h-[44px] px-3 rounded-[var(--radius-input)] flex items-center gap-3 text-sm font-semibold transition-ui"
        :class="
          isNavActive(item)
            ? 'bg-white/10 text-white'
            : 'text-[var(--color-sidebar-muted)] hover:text-white hover:bg-white/[0.05]'
        "
        :aria-current="isNavActive(item) ? 'page' : undefined"
        @click="isMobileMoreOpen = false"
      >
        <BaseIcon
          :name="item.icon"
          :size="17"
          :custom-class="isNavActive(item) ? 'text-[var(--color-accent-bright)]' : ''"
        />
        <span>{{ item.label }}</span>
      </router-link>
      <div class="pt-1 border-t border-[var(--color-sidebar-line)] space-y-1">
        <button
          type="button"
          class="w-full min-h-[44px] px-3 rounded-[var(--radius-input)] flex items-center gap-3 text-sm font-semibold text-[var(--color-sidebar-muted)] hover:text-white hover:bg-white/[0.05] transition-ui cursor-pointer"
          @click="() => { isMobileMoreOpen = false; isAccountModalOpen = true }"
        >
          <BaseIcon name="shield" :size="17" />
          <span>Account &amp; Devices</span>
        </button>
        <button
          type="button"
          class="w-full min-h-[44px] px-3 rounded-[var(--radius-input)] flex items-center gap-3 text-sm font-semibold text-[var(--color-sidebar-muted)] hover:text-white hover:bg-white/[0.05] transition-ui cursor-pointer"
          @click="handleLogout"
        >
          <BaseIcon name="logout" :size="17" />
          <span>Sign out</span>
        </button>
      </div>
    </div>

    <!-- Phone (< 768px): Bottom Tab Bar -->
    <nav
      v-if="showNavigation"
      aria-label="Mobile navigation"
      class="md:hidden fixed bottom-0 inset-x-0 z-40 bg-[var(--color-sidebar)]/95 backdrop-blur-lg text-[var(--color-sidebar-ink)] border-t border-[var(--color-sidebar-line)] safe-pb-bar px-2 pt-1.5 no-print"
    >
      <div class="flex items-center justify-around gap-1">
        <router-link
          v-for="item in mobileNavItems"
          :key="item.to"
          :to="item.to"
          class="relative flex-1 min-h-[48px] px-1.5 py-1.5 rounded-[var(--radius-input)] flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold transition-ui"
          :class="
            isNavActive(item)
              ? 'bg-white/10 text-white'
              : 'text-[var(--color-sidebar-muted)] hover:text-white'
          "
          :aria-current="isNavActive(item) ? 'page' : undefined"
          @click="isMobileMoreOpen = false"
        >
          <BaseIcon
            :name="item.icon"
            :size="17"
            :custom-class="['optical-nav-icon', isNavActive(item) ? 'text-[var(--color-accent-bright)]' : ''].join(' ')"
          />
          <span class="truncate max-w-full">{{ item.shortLabel || item.label }}</span>
          <span
            v-if="item.badge && item.badge > 0"
            class="absolute top-1 right-1.5 min-w-[18px] h-[18px] px-1 inline-flex items-center justify-center rounded-[var(--radius-pill)] text-[10px] font-bold tabular-nums bg-[var(--color-kds-leaf)] text-[var(--color-kds-bg)]"
          >
            {{ item.badge }}
          </span>
        </router-link>

        <button
          v-if="mobileOverflowItems.length > 0"
          type="button"
          class="min-w-[52px] min-h-[48px] px-1.5 py-1.5 rounded-[var(--radius-input)] flex flex-col items-center justify-center gap-0.5 text-[11px] font-semibold transition-ui cursor-pointer"
          :class="
            isMobileMoreOpen || isOverflowActive
              ? 'bg-white/10 text-white'
              : 'text-[var(--color-sidebar-muted)] hover:text-[var(--color-sidebar-ink)]'
          "
          :aria-expanded="isMobileMoreOpen"
          aria-controls="mobile-more-nav"
          aria-label="More navigation"
          @click="isMobileMoreOpen = !isMobileMoreOpen"
        >
          <BaseIcon
            :name="isMobileMoreOpen ? 'x' : 'menu'"
            :size="18"
            :custom-class="['optical-nav-icon', isOverflowActive ? 'text-[var(--color-accent-bright)]' : ''].join(' ')"
          />
          <span>More</span>
        </button>

        <button
          v-else
          type="button"
          class="min-w-[48px] min-h-[48px] px-1.5 py-1.5 rounded-[var(--radius-input)] flex flex-col items-center justify-center gap-0.5 text-xs font-semibold text-[var(--color-sidebar-muted)] hover:text-[var(--color-sidebar-ink)] transition-ui cursor-pointer"
          aria-label="Sign out"
          @click="handleLogout"
        >
          <BaseIcon name="logout" :size="18" custom-class="optical-nav-icon" />
          <span>Exit</span>
        </button>
      </div>
    </nav>

    <AccountSecurityModal v-model="isAccountModalOpen" />
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useBranchStore } from '@/stores/branch'
import { useOrdersStore } from '@/stores/orders'
import { useCartStore } from '@/stores/cart'
import { pendingStaffCount, userService } from '@/services/userService'
import { formatDiscreetStaffName } from '@/utils/format'
import AccountSecurityModal from '@/components/AccountSecurityModal.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import ServioLogo from '@/components/icons/ServioLogo.vue'

interface NavItem {
  label: string
  shortLabel?: string
  to: string
  matchPrefix: string
  icon: string
  badge?: number
  badgeTone?: 'accent' | 'amber'
}

interface NavGroup {
  heading?: string
  items: NavItem[]
}

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const branchStore = useBranchStore()
const ordersStore = useOrdersStore()
const cartStore = useCartStore()

const discreetStaffName = computed(() => formatDiscreetStaffName(authStore.user?.name))

const showNavigation = computed(() => {
  if (!authStore.isAuthenticated) return false
  if (authStore.isKitchen) return false
  if (route.meta.fullScreen) return false
  return true
})

watch(
  () => authStore.isAuthenticated && !authStore.mustChangePassword,
  (isReady) => {
    if (isReady) {
      void branchStore.fetchBranches()
    }
  },
  { immediate: true },
)

const onBranchSelectChange = (event: Event) => {
  const val = (event.target as HTMLSelectElement).value
  const nextScope = val === 'all' ? 'all' : Number(val)
  void branchStore.setBranchScope(nextScope)
}

watch(
  () => authStore.isAdmin && authStore.isAuthenticated && !authStore.mustChangePassword,
  (activeAdmin) => {
    if (activeAdmin) {
      void userService.getUsers().catch(() => {})
    }
  },
  { immediate: true },
)

const homeRoute = computed(() => {
  if (authStore.isAdmin) return '/admin/dashboard'
  if (authStore.isKitchen) return '/kitchen'
  if (authStore.isCashier) return '/payment'
  return '/tables'
})

const navGroups = computed<NavGroup[]>(() => {
  if (authStore.isAdmin) {
    const unpaidCount = ordersStore.unpaidOrders.length
    const paidServiceCount = Math.max(0, ordersStore.activeOrders.length - unpaidCount)

    return [
      {
        heading: 'Management',
        items: [
          { label: 'Overview', shortLabel: 'Home', to: '/admin/dashboard', matchPrefix: '/admin/dashboard', icon: 'bar-chart' },
          { label: 'Sales Report', shortLabel: 'Sales', to: '/admin/reports', matchPrefix: '/admin/reports', icon: 'file-text' },
          { label: 'Menu & Promos', shortLabel: 'Menu', to: '/admin/menu', matchPrefix: '/admin/menu', icon: 'book-open' },
          {
            label: 'Staff & Access',
            shortLabel: 'Staff',
            to: '/admin/users',
            matchPrefix: '/admin/users',
            icon: 'users',
            badge: pendingStaffCount.value,
            badgeTone: 'amber',
          },
          { label: 'Shift & Records', shortLabel: 'Records', to: '/admin/operations', matchPrefix: '/admin/operations', icon: 'shield' },
          { label: 'Order Archive', shortLabel: 'Archive', to: '/orders/archive', matchPrefix: '/orders/archive', icon: 'layers' },
          { label: 'Store Settings', shortLabel: 'Store', to: '/admin/settings', matchPrefix: '/admin/settings', icon: 'settings' },
        ],
      },
      {
        heading: 'Operations',
        items: [
          {
            label: 'Pay Bill',
            shortLabel: 'Pay',
            to: '/payment',
            matchPrefix: '/payment',
            icon: 'receipt',
            badge: unpaidCount,
            badgeTone: 'amber',
          },
          {
            label: 'Orders & Serving',
            shortLabel: 'Orders',
            to: '/orders',
            matchPrefix: '/orders',
            icon: 'clock',
            badge: paidServiceCount,
          },
          { label: 'Floor Tables', shortLabel: 'Tables', to: '/tables', matchPrefix: '/tables', icon: 'table' },
          { label: 'Kitchen Board', shortLabel: 'Kitchen', to: '/kitchen', matchPrefix: '/kitchen', icon: 'cooking' },
        ],
      },
    ]
  }

  const readyCount = ordersStore.kdsReadyOrders.length
  const unpaidCount = ordersStore.unpaidOrders.length

  if (authStore.isCashier) {
    return [
      {
        items: [
          {
            label: 'Pay Bill',
            shortLabel: 'Pay',
            to: '/payment',
            matchPrefix: '/payment',
            icon: 'receipt',
            badge: unpaidCount,
          },
          { label: 'Take Order', shortLabel: 'Order', to: '/pos', matchPrefix: '/pos', icon: 'dish' },
          {
            label: 'Orders & Serving',
            shortLabel: 'Orders',
            to: '/orders',
            matchPrefix: '/orders',
            icon: 'clock',
            badge: readyCount,
          },
          {
            label: 'Order Archive',
            shortLabel: 'Archive',
            to: '/orders/archive',
            matchPrefix: '/orders/archive',
            icon: 'layers',
          },
          {
            label: 'Daily Records',
            shortLabel: 'Records',
            to: '/admin/operations',
            matchPrefix: '/admin/operations',
            icon: 'shield',
          },
        ],
      },
    ]
  }

  // Hostess flow: 1. Tables -> 2. Take Order -> 3. Orders -> 4. Archive
  return [
    {
      items: [
        { label: 'Tables', to: '/tables', matchPrefix: '/tables', icon: 'table' },
        { label: 'Take Order', shortLabel: 'Order', to: '/pos', matchPrefix: '/pos', icon: 'dish' },
        {
          label: 'Orders & Serving',
          shortLabel: 'Orders',
          to: '/orders',
          matchPrefix: '/orders',
          icon: 'clock',
          badge: readyCount,
        },
        {
          label: 'Order Archive',
          shortLabel: 'Archive',
          to: '/orders/archive',
          matchPrefix: '/orders/archive',
          icon: 'layers',
        },
      ],
    },
  ]
})

const isMobileMoreOpen = ref(false)
const isAccountModalOpen = ref(false)

watch(() => route.fullPath, () => {
  isMobileMoreOpen.value = false
})

const mobileNavItems = computed<NavItem[]>(() => {
  if (authStore.isAdmin) {
    const management = navGroups.value[0]?.items ?? []
    const orders = navGroups.value[1]?.items.find((i) => i.to === '/orders')
    return orders ? [management[0]!, orders, management[2]!, management[3]!] : management.slice(0, 4)
  }
  return navGroups.value[0]?.items ?? []
})

const mobileOverflowItems = computed<NavItem[]>(() => {
  if (!authStore.isAdmin) return []
  const primarySet = new Set(mobileNavItems.value.map((i) => i.to))
  return navGroups.value.flatMap((g) => g.items).filter((i) => !primarySet.has(i.to))
})

const isOverflowActive = computed(() =>
  mobileOverflowItems.value.some((item) => isNavActive(item)),
)

const isNavActive = (item: NavItem) => {
  if (item.matchPrefix === '/payment') {
    return route.path.startsWith('/payment')
  }
  if (item.matchPrefix === '/orders/archive') {
    return route.path.startsWith('/orders/archive')
  }
  if (item.matchPrefix === '/orders') {
    return route.path === '/orders' || (authStore.isAdmin && route.path.startsWith('/pos'))
  }
  return route.path === item.to
}

const handleLogout = async () => {
  ordersStore.clearSessionData()
  cartStore.resetAll()
  authStore.loggingOut = true
  try {
    await router.replace('/login')
  } finally {
    void authStore.logout()
  }
}
</script>
