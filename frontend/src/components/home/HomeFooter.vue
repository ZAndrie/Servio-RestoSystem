<template>
  <!-- Premium Obsidian Dark Footer Over Subtle Official Restaurant Banner -->
  <footer class="relative overflow-hidden bg-[#090A0D] text-white border-t border-white/10">
    <!-- Subtle Restaurant Banner Backdrop -->
    <img
      src="/servio-banner.jpg"
      alt=""
      aria-hidden="true"
      class="absolute inset-0 w-full h-full object-cover object-center opacity-25 select-none pointer-events-none"
      loading="lazy"
      decoding="async"
    />
    <div
      class="absolute inset-0 pointer-events-none"
      aria-hidden="true"
      style="background: linear-gradient(180deg, rgba(9, 10, 13, 0.90) 0%, rgba(9, 10, 13, 0.93) 55%, rgba(9, 10, 13, 0.98) 100%);"
    />

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 pt-14 sm:pt-16 pb-10 space-y-12">
      <!-- Structured 4-Column Navigation Grid -->
      <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-12 gap-10 lg:gap-8 items-start">
        <!-- Column 1: Brand Identity & Status -->
        <div class="sm:col-span-2 lg:col-span-4 space-y-4">
          <router-link
            to="/"
            class="inline-flex items-center rounded-[var(--radius-input)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-bright)]"
            aria-label="Servio home"
          >
            <ServioLogo dark size="lg" alt="Servio" />
          </router-link>

          <p class="text-sm text-white/75 leading-relaxed max-w-[36ch]">
            Restaurant ordering, counter checkout, and kitchen board designed for modern
            Philippine dining rooms and cafés.
          </p>

          <div class="space-y-1 text-xs text-white/70">
            <p class="font-semibold text-white/90">{{ businessName }}</p>
            <p v-if="businessContactLine">{{ businessContactLine }}</p>
            <p v-else>Philippines · Configure address &amp; contact in Store Settings</p>
          </div>

          <div
            class="inline-flex items-center gap-2 px-3 py-1.5 rounded-[var(--radius-pill)] bg-white/[0.06] border border-white/12 text-xs font-medium text-white/85"
          >
            <span class="w-1.5 h-1.5 rounded-full bg-emerald-400" aria-hidden="true" />
            <span>Ready for Service · Philippines</span>
          </div>
        </div>

        <!-- Column 2: Platform Links -->
        <div class="lg:col-span-2 space-y-3">
          <p class="text-xs font-bold uppercase tracking-wider text-[var(--color-accent-bright)]">
            Platform
          </p>
          <ul class="text-sm font-medium space-y-1.5">
            <li v-for="link in sectionLinks" :key="link.href">
              <a
                :href="link.href"
                class="min-h-[34px] inline-flex items-center text-white/80 hover:text-white hover:translate-x-0.5 transition-all duration-150"
              >
                {{ link.label }}
              </a>
            </li>
          </ul>
        </div>

        <!-- Column 3: Staff Stations / Authenticated Workspace Links -->
        <div class="lg:col-span-3 space-y-3">
          <p class="text-xs font-bold uppercase tracking-wider text-[var(--color-accent-bright)]">
            {{ authStore.isAuthenticated ? 'Your Workspace' : 'Staff Sign In' }}
          </p>
          <ul class="text-sm font-medium space-y-1.5">
            <li v-for="term in visibleTerminalLinks" :key="term.label">
              <router-link
                :to="term.to"
                class="min-h-[34px] inline-flex items-center gap-1.5 text-white/80 hover:text-[var(--color-accent-bright)] hover:translate-x-0.5 transition-all duration-150"
              >
                <span>{{ term.label }}</span>
                <BaseIcon name="chevron-right" :size="13" custom-class="opacity-65" />
              </router-link>
            </li>
          </ul>
        </div>

        <!-- Column 4: Restaurant Operations Specs -->
        <div class="lg:col-span-3 space-y-3">
          <p class="text-xs font-bold uppercase tracking-wider text-[var(--color-accent-bright)]">
            Restaurant Operations
          </p>
          <ul class="space-y-2.5 text-xs sm:text-[13px] text-white/75">
            <li class="flex items-center gap-2.5">
              <BaseIcon name="check" :size="14" custom-class="text-[var(--color-accent-bright)] shrink-0" />
              <span>Pay-First, Dine-After workflow</span>
            </li>
            <li class="flex items-center gap-2.5">
              <BaseIcon name="check" :size="14" custom-class="text-[var(--color-accent-bright)] shrink-0" />
              <span>Cash, GCash, Card &amp; split payments</span>
            </li>
            <li class="flex items-center gap-2.5">
              <BaseIcon name="check" :size="14" custom-class="text-[var(--color-accent-bright)] shrink-0" />
              <span>12% VAT &amp; 20% Senior / PWD discounts</span>
            </li>
            <li class="flex items-center gap-2.5">
              <BaseIcon name="check" :size="14" custom-class="text-[var(--color-accent-bright)] shrink-0" />
              <span>Counter receipts &amp; cash drawer count</span>
            </li>
          </ul>
        </div>
      </div>

      <!-- Bottom Copyright & Legal Links Bar -->
      <div
        class="pt-6 border-t border-white/12 flex flex-col sm:flex-row sm:items-center justify-between gap-3 text-xs text-white/70"
      >
        <p>© {{ currentYear }} {{ businessName }}. All rights reserved.</p>
        <nav aria-label="Legal policies" class="flex flex-wrap items-center gap-x-4 gap-y-1.5 text-white/75">
          <router-link to="/privacy" class="hover:text-white hover:underline transition-ui">
            Privacy Policy
          </router-link>
          <span class="text-white/25" aria-hidden="true">·</span>
          <router-link to="/terms" class="hover:text-white hover:underline transition-ui">
            Terms of Service
          </router-link>
          <span class="text-white/25" aria-hidden="true">·</span>
          <router-link to="/refund-policy" class="hover:text-white hover:underline transition-ui">
            Refund Policy
          </router-link>
        </nav>
      </div>
    </div>
  </footer>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { useSettingsStore } from '@/stores/settings'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import ServioLogo from '@/components/icons/ServioLogo.vue'
import type { HomeSectionLink } from './HomeHeader.vue'

defineProps<{
  sectionLinks: HomeSectionLink[]
}>()

const authStore = useAuthStore()
const settingsStore = useSettingsStore()
const currentYear = new Date().getFullYear()

const businessName = computed(
  () => settingsStore.settings.restaurant_name?.trim() || 'Servio Restaurant System',
)

const businessContactLine = computed(() =>
  [settingsStore.settings.branch_address?.trim(), settingsStore.settings.contact_phone?.trim()]
    .filter(Boolean)
    .join(' · '),
)

const visibleTerminalLinks = computed(() => {
  if (!authStore.isAuthenticated) {
    return [
      { label: 'Staff Sign In', to: '/login' },
      { label: 'Staff Roles', to: '/#roles' },
      { label: 'What It Does', to: '/#capabilities' },
      { label: 'Common Questions', to: '/#guide' },
    ]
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
  if (authStore.isCashier) {
    return [
      { label: 'Pay Bill & Receipts', to: '/payment' },
      { label: 'Take Order', to: '/pos' },
      { label: 'Active Orders', to: '/orders' },
      { label: 'Shift & Daily Records', to: '/admin/operations' },
    ]
  }
  return [
    { label: 'Dining Tables', to: '/tables' },
    { label: 'Take Order', to: '/pos' },
    { label: 'Active Orders', to: '/orders' },
  ]
})
</script>
