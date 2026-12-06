<template>
  <!-- WCAG 2.4.1 Skip to Main Content -->
  <a
    href="#main-content"
    class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[200] focus:px-4 focus:py-2.5 focus:rounded-[var(--radius-input)] focus:bg-[var(--color-accent)] focus:text-[var(--color-surface)] focus:font-bold focus:text-sm"
  >
    Skip to main content
  </a>

  <!-- Solid Crisp Linen Masthead (Zero public RBAC or internal module drawer) -->
  <header class="fixed top-0 inset-x-0 z-50 bg-[var(--color-surface)] border-b border-[var(--color-line)]">
    <div class="max-w-7xl mx-auto px-3 sm:px-6 lg:px-8 h-[68px] sm:h-[72px] flex items-center justify-between gap-2 sm:gap-4 min-w-0">
      <!-- Brand Lockup -->
      <router-link
        to="/"
        class="flex items-center gap-2.5 py-1 rounded-[var(--radius-input)] shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)]"
        @click="closeMenus"
      >
        <img
          src="/servio-logo-icon.jpg"
          alt="Servio"
          width="34"
          height="34"
          class="w-8 h-8 sm:w-[34px] sm:h-[34px] rounded-[var(--radius-input)] object-cover border border-[var(--color-line)] shrink-0"
        />
        <span class="servio-wordmark text-[1.3rem] sm:text-[1.45rem] text-[var(--color-ink)]">
          Servio
        </span>
      </router-link>

      <!-- Desktop Section Links (Plain everyday labels; hidden when signed in so auth bar never crowds) -->
      <nav
        v-if="!authStore.isAuthenticated"
        class="hidden lg:flex items-center gap-2 text-base font-medium min-w-0"
        aria-label="Main navigation"
      >
        <a
          v-for="link in sectionLinks"
          :key="link.href"
          :href="link.href"
          class="site-nav-link min-h-[44px] px-3 inline-flex items-center text-[var(--color-muted)] hover:text-[var(--color-ink)] transition-colors whitespace-nowrap"
          @click="closeMenus"
        >
          {{ link.label }}
        </a>
      </nav>

      <!-- Right Controls: Auth-Aware Actions -->
      <div class="flex items-center gap-2 sm:gap-2.5 shrink-0">
        <!-- Signed-In Staff Controls (Bounded width so Sign out never clips; hides full last name & role) -->
        <template v-if="authStore.isAuthenticated">
          <div
            class="hidden xl:flex items-center gap-2 px-3 min-h-[44px] rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm font-semibold text-[var(--color-ink)] max-w-[180px]"
          >
            <span class="w-2 h-2 rounded-full bg-[var(--color-leaf)] shrink-0" aria-hidden="true" />
            <span class="truncate">{{ formatDiscreetStaffName(authStore.user?.name) }}</span>
          </div>

          <button
            type="button"
            class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 sm:px-4 rounded-[var(--radius-input)] bg-[var(--color-accent)] hover:bg-[var(--color-accent-hover)] text-[var(--color-surface)] text-base font-semibold transition-colors whitespace-nowrap cursor-pointer shrink-0"
            @click="goToWorkspace"
          >
            <span class="hidden sm:inline">{{ workspaceLabel }}</span>
            <span class="sm:hidden">{{ workspaceShortLabel }}</span>
            <BaseIcon name="chevron-right" :size="16" />
          </button>

          <button
            type="button"
            class="w-11 h-11 rounded-[var(--radius-input)] inline-flex items-center justify-center border border-[var(--color-line-strong)] bg-[var(--color-surface)] text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-colors cursor-pointer shrink-0"
            title="Sign out"
            aria-label="Sign out"
            @click="handleLogout"
          >
            <BaseIcon name="logout" :size="18" />
          </button>
        </template>

        <!-- Signed-Out Staff Sign In CTA (Fits cleanly at 320px) -->
        <template v-else>
          <router-link
            to="/login"
            class="inline-flex items-center justify-center gap-1.5 min-h-[44px] px-3.5 sm:px-4 rounded-[var(--radius-input)] bg-[var(--color-accent)] hover:bg-[var(--color-accent-hover)] text-[var(--color-surface)] text-base font-semibold transition-colors whitespace-nowrap shrink-0"
            @click="closeMenus"
          >
            <span class="hidden sm:inline">Staff sign in</span>
            <span class="sm:hidden">Sign in</span>
          </router-link>
        </template>

        <!-- Mobile & Tablet Drawer Toggle (< 1024px) -->
        <button
          type="button"
          class="lg:hidden inline-flex items-center justify-center gap-1 min-h-[44px] px-3.5 rounded-[var(--radius-input)] border text-base font-semibold transition-colors cursor-pointer shrink-0"
          :class="
            isMobileOpen
              ? 'bg-[var(--color-ink)] text-[var(--color-surface)] border-[var(--color-ink)]'
              : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line-strong)]'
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

  <!-- Mobile & Tablet Drawer (< 1024px) — Sibling of <header> for guaranteed full viewport height -->
  <div
    id="servio-mobile-menu"
    class="lg:hidden fixed inset-x-0 top-[68px] sm:top-[72px] bottom-0 z-40 bg-[var(--color-surface)] text-[var(--color-ink)] overflow-y-auto transition-opacity duration-180"
    :class="
      isMobileOpen
        ? 'opacity-100 pointer-events-auto visible'
        : 'opacity-0 pointer-events-none invisible'
    "
    :inert="!isMobileOpen || undefined"
    :aria-hidden="!isMobileOpen"
  >
    <div class="px-4 sm:px-6 py-7 space-y-8 max-w-lg mx-auto">
      <div>
        <p class="site-section-label text-[var(--color-muted)] pb-2.5 border-b border-[var(--color-line)]">
          On this page
        </p>
        <div class="divide-y divide-[var(--color-line)] border-b border-[var(--color-line)]">
          <a
            v-for="link in sectionLinks"
            :key="link.href"
            :href="link.href"
            class="w-full min-h-[48px] py-3 flex items-center justify-between font-display text-[1.125rem] font-bold text-[var(--color-ink)] hover:text-[var(--color-accent)] transition-colors"
            @click="closeMenus"
          >
            <span>{{ link.label }}</span>
            <BaseIcon name="chevron-right" :size="17" custom-class="text-[var(--color-muted)]" />
          </a>
        </div>
      </div>

      <div class="space-y-3 pt-1">
        <template v-if="authStore.isAuthenticated">
          <button
            type="button"
            class="w-full min-h-[48px] px-5 rounded-[var(--radius-input)] bg-[var(--color-accent)] hover:bg-[var(--color-accent-hover)] text-[var(--color-surface)] font-semibold text-base inline-flex items-center justify-center gap-2 cursor-pointer transition-colors"
            @click="goToWorkspace"
          >
            <span>Open {{ workspaceLabel }}</span>
            <BaseIcon name="chevron-right" :size="17" />
          </button>
          <button
            type="button"
            class="w-full min-h-[48px] px-5 rounded-[var(--radius-input)] border border-[var(--color-line-strong)] text-[var(--color-ink)] font-semibold text-base inline-flex items-center justify-center gap-2 cursor-pointer"
            @click="handleLogout"
          >
            <BaseIcon name="logout" :size="16" />
            <span>Sign out ({{ formatDiscreetStaffName(authStore.user?.name) }})</span>
          </button>
        </template>
        <router-link
          v-else
          to="/login"
          class="w-full min-h-[48px] px-5 rounded-[var(--radius-input)] bg-[var(--color-accent)] hover:bg-[var(--color-accent-hover)] text-[var(--color-surface)] font-semibold text-base inline-flex items-center justify-center gap-2 transition-colors"
          @click="closeMenus"
        >
          <span>Staff sign in</span>
          <BaseIcon name="chevron-right" :size="17" />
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
  return 'Dining Room'
})

const workspaceShortLabel = computed(() => {
  if (authStore.isAdmin) return 'Dashboard'
  if (authStore.isKitchen) return 'Kitchen'
  return 'Tables'
})

const workspacePath = computed(() => {
  if (authStore.isAdmin) return '/admin/dashboard'
  if (authStore.isKitchen) return '/kitchen'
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
