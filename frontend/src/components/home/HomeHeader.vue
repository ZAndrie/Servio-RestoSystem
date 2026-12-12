<template>
  <!-- WCAG 2.4.1 Skip to Main Content -->
  <a
    href="#main-content"
    class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[200] focus:px-4 focus:py-2.5 focus:rounded-[var(--radius-input)] focus:bg-[var(--color-ink)] focus:text-white focus:font-semibold focus:text-sm"
  >
    Skip to main content
  </a>

  <!-- Sleek Translucent Backdrop Masthead -->
  <header class="fixed top-0 inset-x-0 z-50 bg-[var(--color-surface)]/85 backdrop-blur-xl border-b border-[var(--color-line)]/80">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-[64px] flex items-center justify-between gap-4 min-w-0">
      <!-- Brand Lockup -->
      <router-link
        to="/"
        class="inline-flex items-center py-1 rounded-[var(--radius-input)] shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)]"
        aria-label="Servio home"
        @click="closeMenus"
      >
        <ServioLogo size="md" alt="Servio" />
      </router-link>

      <!-- Desktop Navigation Links -->
      <nav
        v-if="!authStore.isAuthenticated"
        class="hidden lg:flex items-center gap-1 text-sm font-medium min-w-0"
        aria-label="Main navigation"
      >
        <a
          v-for="link in sectionLinks"
          :key="link.href"
          :href="link.href"
          class="min-h-[38px] px-3.5 rounded-[var(--radius-input)] inline-flex items-center text-[var(--color-muted)] hover:text-[var(--color-accent)] hover:bg-[var(--color-accent-subtle)]/70 transition-ui whitespace-nowrap"
          @click="closeMenus"
        >
          {{ link.label }}
        </a>
      </nav>

      <!-- Right Controls: Auth-Aware Actions -->
      <div class="flex items-center gap-2 shrink-0">
        <template v-if="authStore.isAuthenticated">
          <div
            class="hidden xl:flex items-center gap-2 px-3 min-h-[38px] rounded-[var(--radius-input)] bg-[var(--color-surface-alt)]/80 border border-[var(--color-line)] text-sm font-medium text-[var(--color-ink)] max-w-[180px]"
          >
            <span class="w-1.5 h-1.5 rounded-full bg-[var(--color-leaf)] shrink-0" aria-hidden="true" />
            <span class="truncate">{{ formatDiscreetStaffName(authStore.user?.name) }}</span>
          </div>

          <button
            type="button"
            class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 rounded-[var(--radius-input)] bg-[var(--color-ink)] hover:bg-[#232630] text-white text-sm font-semibold shadow-[var(--shadow-card)] transition-ui whitespace-nowrap cursor-pointer shrink-0"
            @click="goToWorkspace"
          >
            <span class="hidden sm:inline">{{ workspaceLabel }}</span>
            <span class="sm:hidden">{{ workspaceShortLabel }}</span>
            <BaseIcon name="chevron-right" :size="15" />
          </button>

          <button
            type="button"
            class="w-10 h-10 rounded-[var(--radius-input)] inline-flex items-center justify-center border border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer shrink-0"
            title="Sign out"
            aria-label="Sign out"
            @click="handleLogout"
          >
            <BaseIcon name="logout" :size="16" />
          </button>
        </template>

        <template v-else>
          <router-link
            to="/login"
            class="inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 rounded-[var(--radius-input)] bg-[var(--color-ink)] hover:bg-[#232630] text-white text-sm font-semibold shadow-[var(--shadow-card)] transition-ui whitespace-nowrap shrink-0"
            @click="closeMenus"
          >
            <span>Staff Sign In</span>
            <BaseIcon name="chevron-right" :size="14" custom-class="opacity-75" />
          </router-link>
        </template>

        <!-- Mobile & Tablet Drawer Toggle (< 1024px) -->
        <button
          type="button"
          class="lg:hidden inline-flex items-center justify-center gap-1.5 min-h-[40px] px-3 rounded-[var(--radius-input)] border text-sm font-semibold transition-ui cursor-pointer shrink-0"
          :class="
            isMobileOpen
              ? 'bg-[var(--color-ink)] text-white border-[var(--color-ink)]'
              : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)]'
          "
          :aria-expanded="isMobileOpen"
          aria-controls="servio-mobile-menu"
          aria-label="Toggle navigation menu"
          @click="toggleMobile"
        >
          <span>{{ isMobileOpen ? 'Close' : 'Menu' }}</span>
          <BaseIcon :name="isMobileOpen ? 'x' : 'chevron-down'" :size="15" />
        </button>
      </div>
    </div>
  </header>

  <!-- Mobile & Tablet Drawer (< 1024px) -->
  <div
    id="servio-mobile-menu"
    class="lg:hidden fixed inset-x-0 top-[64px] bottom-0 z-40 bg-[var(--color-surface)] text-[var(--color-ink)] overflow-y-auto transition-opacity duration-180"
    :class="
      isMobileOpen
        ? 'opacity-100 pointer-events-auto visible'
        : 'opacity-0 pointer-events-none invisible'
    "
    :inert="!isMobileOpen || undefined"
    :aria-hidden="!isMobileOpen"
  >
    <div class="px-5 py-7 space-y-6 max-w-lg mx-auto">
      <div class="divide-y divide-[var(--color-line)] border-y border-[var(--color-line)]">
        <a
          v-for="link in sectionLinks"
          :key="link.href"
          :href="link.href"
          class="w-full min-h-[50px] py-3 flex items-center justify-between font-display text-base font-semibold text-[var(--color-ink)] hover:text-[var(--color-accent)] transition-ui"
          @click="closeMenus"
        >
          <span>{{ link.label }}</span>
          <BaseIcon name="chevron-right" :size="16" custom-class="text-[var(--color-muted)]" />
        </a>
      </div>

      <div class="space-y-3">
        <template v-if="authStore.isAuthenticated">
          <button
            type="button"
            class="w-full min-h-[46px] px-5 rounded-[var(--radius-input)] bg-[var(--color-ink)] text-white font-semibold text-base inline-flex items-center justify-center gap-2 cursor-pointer"
            @click="goToWorkspace"
          >
            <span>Open {{ workspaceLabel }}</span>
            <BaseIcon name="chevron-right" :size="16" />
          </button>
          <button
            type="button"
            class="w-full min-h-[46px] px-5 rounded-[var(--radius-input)] border border-[var(--color-line-strong)] text-[var(--color-ink)] font-semibold text-base inline-flex items-center justify-center gap-2 cursor-pointer"
            @click="handleLogout"
          >
            <BaseIcon name="logout" :size="16" />
            <span>Sign out ({{ formatDiscreetStaffName(authStore.user?.name) }})</span>
          </button>
        </template>
        <router-link
          v-else
          to="/login"
          class="w-full min-h-[46px] px-5 rounded-[var(--radius-input)] bg-[var(--color-ink)] text-white font-semibold text-base inline-flex items-center justify-center gap-2"
          @click="closeMenus"
        >
          <span>Staff Sign In</span>
          <BaseIcon name="chevron-right" :size="16" />
        </router-link>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useOrdersStore } from '@/stores/orders'
import { useCartStore } from '@/stores/cart'
import { formatDiscreetStaffName } from '@/utils/format'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import ServioLogo from '@/components/icons/ServioLogo.vue'

export interface HomeSectionLink {
  href: string
  label: string
}

defineProps<{
  sectionLinks: HomeSectionLink[]
}>()

const router = useRouter()
const authStore = useAuthStore()
const ordersStore = useOrdersStore()
const cartStore = useCartStore()

const isMobileOpen = ref(false)

const workspaceLabel = computed(() => {
  if (authStore.isAdmin) return 'Dashboard'
  if (authStore.isKitchen) return 'Kitchen Board'
  if (authStore.isCashier) return 'Pay Bill'
  return 'Dining Room'
})

const workspaceShortLabel = computed(() => {
  if (authStore.isAdmin) return 'Dashboard'
  if (authStore.isKitchen) return 'Kitchen'
  if (authStore.isCashier) return 'Pay'
  return 'Tables'
})

const workspacePath = computed(() => {
  if (authStore.isAdmin) return '/admin/dashboard'
  if (authStore.isKitchen) return '/kitchen'
  if (authStore.isCashier) return '/payment'
  return '/tables'
})

const closeMenus = () => {
  isMobileOpen.value = false
}

const toggleMobile = () => {
  isMobileOpen.value = !isMobileOpen.value
}

const goToWorkspace = () => {
  closeMenus()
  router.push(workspacePath.value)
}

const handleLogout = async () => {
  closeMenus()
  ordersStore.clearSessionData()
  cartStore.resetAll()
  await authStore.logout()
}

watch(isMobileOpen, (open) => {
  if (typeof document !== 'undefined') {
    document.body.style.overflow = open ? 'hidden' : ''
  }
})

const onKeyDown = (e: KeyboardEvent) => {
  if (e.key === 'Escape') closeMenus()
}

onMounted(() => {
  window.addEventListener('keydown', onKeyDown)
})

onUnmounted(() => {
  window.removeEventListener('keydown', onKeyDown)
  if (typeof document !== 'undefined') {
    document.body.style.overflow = ''
  }
})
</script>
