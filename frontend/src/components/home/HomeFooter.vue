<template>
  <!-- Sleek Obsidian Colophon -->
  <footer class="bg-[var(--color-sidebar)] text-[var(--color-sidebar-ink)] border-t border-[var(--color-sidebar-line)]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
        <div class="md:col-span-5 space-y-3.5">
          <div>
            <ServioLogo dark size="lg" alt="Servio" />
          </div>

          <p class="text-sm text-[var(--color-sidebar-muted)] leading-relaxed max-w-[38ch]">
            Restaurant ordering, counter checkout, and kitchen display designed for Philippine dining rooms and cafés.
          </p>
        </div>

        <div class="md:col-span-3 space-y-2">
          <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-sidebar-muted)] pb-1">
            Platform
          </p>
          <ul class="text-sm font-medium space-y-1">
            <li v-for="link in sectionLinks" :key="link.href">
              <a
                :href="link.href"
                class="min-h-[36px] inline-flex items-center text-[var(--color-sidebar-ink)]/80 hover:text-white transition-ui"
              >
                {{ link.label }}
              </a>
            </li>
          </ul>
        </div>

        <div class="md:col-span-4 space-y-2">
          <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-sidebar-muted)] pb-1">
            {{ authStore.isAuthenticated ? 'Workspace' : 'Stations' }}
          </p>
          <ul class="text-sm font-medium space-y-1">
            <li v-for="term in visibleTerminalLinks" :key="term.label">
              <router-link
                :to="term.to"
                class="min-h-[36px] inline-flex items-center text-[var(--color-sidebar-ink)]/80 hover:text-white transition-ui"
              >
                {{ term.label }}
              </router-link>
            </li>
          </ul>
        </div>
      </div>

      <div class="pt-6 border-t border-[var(--color-sidebar-line)] flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-[var(--color-sidebar-muted)]">
        <p>© {{ currentYear }} Servio Restaurant System</p>
        <p class="font-mono">Store Wi-Fi Ready · Manila Time</p>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import ServioLogo from '@/components/icons/ServioLogo.vue'
import type { HomeSectionLink } from './HomeHeader.vue'

defineProps<{
  sectionLinks: HomeSectionLink[]
}>()

const authStore = useAuthStore()
const currentYear = new Date().getFullYear()

const visibleTerminalLinks = computed(() => {
  if (!authStore.isAuthenticated) {
    return [{ label: 'Staff Sign In', to: '/login' }]
  }
  if (authStore.isAdmin) {
    return [
      { label: 'Owner Dashboard', to: '/admin/dashboard' },
      { label: 'Dining Tables', to: '/tables' },
      { label: 'Menu & Prices', to: '/admin/menu' },
      { label: 'Staff & Access', to: '/admin/users' },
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
