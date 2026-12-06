<template>
  <!-- Quiet Architectural Espresso Colophon (Plain language, zero unauthenticated role exposure) -->
  <footer class="bg-[var(--color-sidebar)] text-[var(--color-sidebar-ink)] border-t border-[var(--color-sidebar-line)]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 sm:py-14 space-y-10">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-10 items-start">
        <!-- Brand & Everyday Purpose -->
        <div class="md:col-span-5 space-y-4">
          <div class="flex items-center gap-2.5">
            <img
              src="/servio-logo-icon.jpg"
              alt="Servio"
              width="32"
              height="32"
              class="w-8 h-8 rounded-[var(--radius-input)] object-cover border border-[var(--color-sidebar-line)]"
            />
            <span class="servio-wordmark text-xl text-[var(--color-sidebar-ink)]">
              Servio
            </span>
          </div>

          <p class="text-base text-[var(--color-sidebar-muted)] leading-relaxed max-w-[38ch]">
            Simple, calm tools for taking food orders, handling payments, and serving guests well.
          </p>
        </div>

        <!-- Page Sections -->
        <div class="md:col-span-3 space-y-2.5">
          <p class="site-section-label text-[var(--color-sidebar-muted)] pb-1">
            On this page
          </p>
          <ul class="text-base font-medium">
            <li v-for="link in sectionLinks" :key="link.href">
              <a
                :href="link.href"
                class="min-h-[44px] inline-flex items-center text-[var(--color-sidebar-ink)]/85 hover:text-[var(--color-surface)] transition-colors"
              >
                {{ link.label }}
              </a>
            </li>
          </ul>
        </div>

        <!-- Discreet Staff Access -->
        <div class="md:col-span-4 space-y-2.5">
          <p class="site-section-label text-[var(--color-sidebar-muted)] pb-1">
            {{ authStore.isAuthenticated ? 'Your workspace' : 'Team' }}
          </p>
          <ul class="text-base font-medium">
            <li v-for="term in visibleTerminalLinks" :key="term.label">
              <router-link
                :to="term.to"
                class="min-h-[44px] inline-flex items-center text-[var(--color-sidebar-ink)]/85 hover:text-[var(--color-surface)] transition-colors"
              >
                {{ term.label }}
              </router-link>
            </li>
          </ul>
        </div>
      </div>

      <!-- Quiet Bottom Colophon -->
      <div class="pt-6 border-t border-[var(--color-sidebar-line)] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-sm text-[var(--color-sidebar-muted)]">
        <p>© {{ currentYear }} Servio.</p>
        <p>Simple restaurant service</p>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import type { HomeSectionLink } from './HomeHeader.vue'

defineProps<{
  sectionLinks: HomeSectionLink[]
}>()

const authStore = useAuthStore()
const currentYear = new Date().getFullYear()

const visibleTerminalLinks = computed(() => {
  if (!authStore.isAuthenticated) {
    return [{ label: 'Staff sign in', to: '/login' }]
  }
  if (authStore.isAdmin) {
    return [
      { label: 'Dashboard', to: '/admin/dashboard' },
      { label: 'Dining Tables', to: '/tables' },
      { label: 'Kitchen Board', to: '/kitchen' },
      { label: 'Menu & Team', to: '/admin/menu' },
    ]
  }
  if (authStore.isKitchen) {
    return [{ label: 'Kitchen Board', to: '/kitchen' }]
  }
  return [
    { label: 'Dining Tables', to: '/tables' },
    { label: 'Pay Bill & Receipts', to: '/payment' },
    { label: 'Active Orders', to: '/orders' },
  ]
})
</script>
