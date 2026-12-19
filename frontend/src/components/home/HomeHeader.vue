<template>
  <!-- WCAG 2.4.1 Skip to Main Content -->
  <a
    href="#main-content"
    class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-[200] focus:px-4 focus:py-2.5 focus:rounded-[var(--radius-input)] focus:bg-[var(--color-ink)] focus:text-white focus:font-semibold focus:text-sm"
  >
    Skip to main content
  </a>

  <!-- Scroll-Adaptive Sticky Glass Navigation -->
  <header
    class="fixed top-0 inset-x-0 z-50 transition-all duration-300"
    :class="
      useLightHeader
        ? 'bg-[var(--color-surface)]/92 backdrop-blur-xl border-b border-[var(--color-line)]/90 shadow-[0_8px_28px_-18px_rgba(12,13,18,0.18)]'
        : 'bg-[#090A0D]/55 backdrop-blur-xl border-b border-white/10'
    "
  >
    <div
      class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 h-[68px] flex items-center justify-between gap-4 min-w-0"
    >
      <!-- Brand Lockup -->
      <router-link
        to="/"
        class="inline-flex items-center gap-2.5 py-1 rounded-[var(--radius-input)] shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)] transition-opacity hover:opacity-95"
        aria-label="Servio home"
        @click="closeMenus"
      >
        <ServioLogo :dark="!useLightHeader" size="md" alt="Servio" />
      </router-link>

      <!-- Desktop Navigation Links with Scroll-Spy Active State -->
      <nav
        class="hidden lg:flex items-center gap-1 text-sm font-medium min-w-0"
        aria-label="Main navigation"
      >
        <a
          v-for="link in sectionLinks"
          :key="link.href"
          :href="link.href"
          class="relative min-h-[38px] px-3.5 rounded-[var(--radius-pill)] inline-flex items-center whitespace-nowrap transition-all duration-200"
          :class="navLinkClasses(link.href)"
          :aria-current="isLinkActive(link.href) ? 'location' : undefined"
          @click="closeMenus"
        >
          <span>{{ link.label }}</span>
        </a>
      </nav>

      <!-- Right Controls: Auth-Aware Actions -->
      <div class="flex items-center gap-2.5 shrink-0">
        <template v-if="authStore.isAuthenticated">
          <div
            class="hidden xl:flex items-center gap-2 px-3 min-h-[38px] rounded-[var(--radius-pill)] border text-xs font-semibold max-w-[180px] transition-colors"
            :class="
              useLightHeader
                ? 'bg-[var(--color-bg)] border-[var(--color-line)] text-[var(--color-ink)]'
                : 'bg-white/8 border-white/15 text-white/90'
            "
          >
            <span
              class="w-1.5 h-1.5 rounded-full bg-[var(--color-accent-bright)] shrink-0"
              aria-hidden="true"
            />
            <span class="truncate">{{ formatDiscreetStaffName(authStore.user?.name) }}</span>
          </div>

          <button
            type="button"
            class="group inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 rounded-[10px] text-sm font-semibold transition-all duration-200 whitespace-nowrap cursor-pointer shrink-0"
            :class="
              useLightHeader
                ? 'bg-[var(--color-ink)] hover:bg-[#22252F] text-white shadow-[var(--shadow-card)]'
                : 'site-btn-primary text-white'
            "
            @click="goToWorkspace"
          >
            <span class="hidden sm:inline">{{ workspaceLabel }}</span>
            <span class="sm:hidden">{{ workspaceShortLabel }}</span>
            <BaseIcon
              name="arrow-right"
              :size="15"
              custom-class="transition-transform duration-200 group-hover:translate-x-0.5"
            />
          </button>

          <button
            type="button"
            class="w-10 h-10 rounded-[10px] inline-flex items-center justify-center border transition-all duration-200 cursor-pointer shrink-0"
            :class="
              useLightHeader
                ? 'border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)]'
                : 'border-white/15 bg-white/8 text-white/80 hover:text-white hover:bg-white/15'
            "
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
            class="group inline-flex items-center justify-center gap-1.5 min-h-[40px] px-4 sm:px-5 rounded-[10px] text-sm font-semibold transition-all duration-200 whitespace-nowrap shrink-0"
            :class="
              useLightHeader
                ? 'bg-[var(--color-ink)] hover:bg-[#22252F] text-white shadow-[0_4px_14px_-6px_rgba(12,13,18,0.45)]'
                : 'site-btn-primary text-white'
            "
            @click="closeMenus"
          >
            <span>Staff Sign In</span>
            <BaseIcon
              name="arrow-right"
              :size="14"
              custom-class="transition-transform duration-200 group-hover:translate-x-0.5"
            />
          </router-link>
        </template>

        <!-- Mobile & Tablet Drawer Toggle (< 1024px) -->
        <button
          type="button"
          class="lg:hidden inline-flex items-center justify-center w-10 h-10 rounded-[10px] border transition-all duration-200 cursor-pointer shrink-0"
          :class="
            isMobileOpen
              ? 'bg-[var(--color-ink)] text-white border-[var(--color-ink)]'
              : useLightHeader
                ? 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:bg-[var(--color-bg)]'
                : 'bg-white/10 text-white border-white/18 hover:bg-white/18'
          "
          :aria-expanded="isMobileOpen"
          aria-controls="servio-mobile-menu"
          aria-label="Toggle navigation menu"
          @click="toggleMobile"
        >
          <BaseIcon :name="isMobileOpen ? 'x' : 'menu'" :size="18" />
        </button>
      </div>
    </div>
  </header>

  <!-- Mobile & Tablet Backdrop Scrim -->
  <div
    class="lg:hidden fixed inset-0 top-[68px] z-40 bg-[#090A0D]/50 backdrop-blur-xs transition-opacity duration-200"
    :class="isMobileOpen ? 'opacity-100 pointer-events-auto' : 'opacity-0 pointer-events-none'"
    aria-hidden="true"
    @click="closeMenus"
  />

  <!-- Mobile & Tablet Slide-Down Navigation Sheet (< 1024px) -->
  <div
    id="servio-mobile-menu"
    class="lg:hidden fixed inset-x-0 top-[68px] z-40 bg-[var(--color-surface)] text-[var(--color-ink)] border-b border-[var(--color-line)] shadow-[0_24px_48px_-16px_rgba(12,13,18,0.28)] max-h-[calc(100dvh-68px)] overflow-y-auto transition-all duration-200 ease-out"
    :class="
      isMobileOpen
        ? 'opacity-100 translate-y-0 pointer-events-auto visible'
        : 'opacity-0 -translate-y-2 pointer-events-none invisible'
    "
    :inert="!isMobileOpen || undefined"
    :aria-hidden="!isMobileOpen"
  >
    <div class="px-5 py-6 space-y-5 max-w-lg mx-auto">
      <nav aria-label="Mobile navigation" class="space-y-1">
        <a
          v-for="link in sectionLinks"
          :key="link.href"
          :href="link.href"
          class="w-full min-h-[48px] px-3.5 rounded-[12px] flex items-center justify-between font-display text-[15px] font-semibold transition-colors"
          :class="
            isLinkActive(link.href)
              ? 'bg-[var(--color-accent-subtle)] text-[var(--color-accent)]'
              : 'text-[var(--color-ink)] hover:bg-[var(--color-bg)] hover:text-[var(--color-accent)]'
          "
          @click="closeMenus"
        >
          <span>{{ link.label }}</span>
          <BaseIcon
            name="chevron-right"
            :size="16"
            :custom-class="isLinkActive(link.href) ? 'text-[var(--color-accent)]' : 'text-[var(--color-muted)]'"
          />
        </a>
      </nav>

      <div class="pt-4 border-t border-[var(--color-line)] space-y-2.5">
        <template v-if="authStore.isAuthenticated">
          <button
            type="button"
            class="w-full min-h-[46px] px-5 rounded-[12px] bg-[var(--color-ink)] hover:bg-[#22252F] text-white font-semibold text-sm inline-flex items-center justify-center gap-2 transition-colors cursor-pointer"
            @click="goToWorkspace"
          >
            <span>Open {{ workspaceLabel }}</span>
            <BaseIcon name="arrow-right" :size="16" />
          </button>
          <button
            type="button"
            class="w-full min-h-[44px] px-5 rounded-[12px] border border-[var(--color-line-strong)] text-[var(--color-ink)] hover:bg-[var(--color-bg)] font-semibold text-sm inline-flex items-center justify-center gap-2 transition-colors cursor-pointer"
            @click="handleLogout"
          >
            <BaseIcon name="logout" :size="16" />
            <span>Sign out ({{ formatDiscreetStaffName(authStore.user?.name) }})</span>
          </button>
        </template>
        <router-link
          v-else
          to="/login"
          class="site-btn-primary w-full min-h-[46px] px-5 rounded-[12px] text-white font-semibold text-sm inline-flex items-center justify-center gap-2"
          @click="closeMenus"
        >
          <span>Staff Sign In</span>
          <BaseIcon name="arrow-right" :size="16" />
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

const props = withDefaults(
  defineProps<{
    sectionLinks: HomeSectionLink[]
    activeSection?: string
  }>(),
  {
    activeSection: '',
  },
)

const router = useRouter()
const authStore = useAuthStore()
const ordersStore = useOrdersStore()
const cartStore = useCartStore()

const isMobileOpen = ref(false)
const isScrolled = ref(false)

const useLightHeader = computed(() => isScrolled.value || isMobileOpen.value)

const isLinkActive = (href: string): boolean => {
  if (!props.activeSection) return false
  return href.replace(/^#/, '') === props.activeSection
}

const navLinkClasses = (href: string): string => {
  const active = isLinkActive(href)
  if (useLightHeader.value) {
    return active
      ? 'text-[var(--color-accent)] bg-[var(--color-accent-subtle)] font-semibold'
      : 'text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-bg)]'
  }
  return active
    ? 'text-white bg-white/14 font-semibold'
    : 'text-white/78 hover:text-white hover:bg-white/10'
}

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

const handleLogout = () => {
  closeMenus()
  ordersStore.clearSessionData()
  cartStore.resetAll()
  void authStore.logout()
}

const onScroll = () => {
  if (typeof window === 'undefined') return
  isScrolled.value = window.scrollY > 36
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
  onScroll()
  window.addEventListener('scroll', onScroll, { passive: true })
  window.addEventListener('keydown', onKeyDown)
})

onUnmounted(() => {
  window.removeEventListener('scroll', onScroll)
  window.removeEventListener('keydown', onKeyDown)
  if (typeof document !== 'undefined') {
    document.body.style.overflow = ''
  }
})
</script>
