<template>
  <!-- Sleek Obsidian Colophon Over Black-Tinted Official Banner -->
  <footer class="relative overflow-hidden bg-[#0C0D0F] text-white border-t border-[var(--color-sidebar-line)]">
    <!-- Official Restaurant Banner Background -->
    <img
      src="/servio-banner.jpg"
      alt=""
      aria-hidden="true"
      class="absolute inset-0 w-full h-full object-cover object-center select-none pointer-events-none"
      loading="lazy"
      decoding="async"
    />
    <!-- Deep Obsidian Black Contrast Tint Overlay So Text Pops Clearly -->
    <div
      class="absolute inset-0 pointer-events-none"
      aria-hidden="true"
      style="background: linear-gradient(180deg, rgba(8, 9, 11, 0.91) 0%, rgba(8, 9, 11, 0.88) 50%, rgba(8, 9, 11, 0.94) 100%);"
    />

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-12 space-y-10">
      <div class="grid grid-cols-1 md:grid-cols-12 gap-8 items-start">
        <div class="md:col-span-5 space-y-3.5">
          <div>
            <ServioLogo dark size="lg" alt="Servio" />
          </div>

          <p class="text-sm text-white/90 leading-relaxed max-w-[38ch] drop-shadow-xs">
            Restaurant ordering, counter checkout, and kitchen display designed for Philippine dining rooms and cafés.
          </p>
        </div>

        <div class="md:col-span-3 space-y-2">
          <p class="text-xs font-bold uppercase tracking-wider text-[var(--color-accent-bright)] pb-1">
            Platform
          </p>
          <ul class="text-sm font-medium space-y-1">
            <li v-for="link in sectionLinks" :key="link.href">
              <a
                :href="link.href"
                class="min-h-[36px] inline-flex items-center text-white/95 hover:text-[var(--color-accent-bright)] transition-ui"
              >
                {{ link.label }}
              </a>
            </li>
          </ul>
        </div>

        <div class="md:col-span-4 space-y-2">
          <p class="text-xs font-bold uppercase tracking-wider text-[var(--color-accent-bright)] pb-1">
            {{ authStore.isAuthenticated ? 'Workspace' : 'Stations' }}
          </p>
          <ul class="text-sm font-medium space-y-1">
            <li v-for="term in visibleTerminalLinks" :key="term.label">
              <router-link
                :to="term.to"
                class="min-h-[36px] inline-flex items-center text-white/95 hover:text-[var(--color-accent-bright)] transition-ui"
              >
                {{ term.label }}
              </router-link>
            </li>
          </ul>
        </div>
      </div>

      <div class="pt-6 border-t border-white/15 flex flex-col sm:flex-row sm:items-center justify-between gap-2 text-xs text-white/80">
        <p>© {{ currentYear }} Servio Restaurant System</p>
        <p class="font-mono text-white/75">Store Wi-Fi Ready · Manila Time</p>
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
