<template>
  <section
    class="relative overflow-hidden bg-[#090A0D] text-white border-b border-white/10 pt-[100px] sm:pt-[116px] lg:pt-[128px] pb-14 sm:pb-20 lg:pb-24"
  >
    <!-- Authentic Restaurant Dining Room Backdrop -->
    <img
      src="/dining-room-bg.jpg"
      alt=""
      aria-hidden="true"
      class="absolute inset-0 w-full h-full object-cover object-[35%_45%] select-none pointer-events-none scale-[1.01]"
      loading="eager"
      decoding="async"
    />

    <!-- Layered Obsidian Scrim + Subtle Architectural Grid -->
    <div class="site-hero-scrim absolute inset-0 pointer-events-none" aria-hidden="true" />
    <div
      class="site-grid-dark absolute inset-0 opacity-45 pointer-events-none [mask-image:radial-gradient(ellipse_75%_65%_at_50%_30%,black,transparent)]"
      aria-hidden="true"
    />

    <div class="relative z-10 max-w-6xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12 lg:space-y-14">
      <!-- Centered Hero Composition -->
      <div class="max-w-3xl mx-auto flex flex-col items-center text-center space-y-6 sm:space-y-7">
        <!-- Understated Restaurant Category Label -->
        <p class="inline-flex items-center gap-2 px-3.5 py-1.5 rounded-[var(--radius-pill)] bg-white/[0.08] border border-white/15 text-xs font-semibold uppercase tracking-wider text-white/90">
          <span>Dining Floor</span>
          <span class="text-white/35" aria-hidden="true">·</span>
          <span>Counter</span>
          <span class="text-white/35" aria-hidden="true">·</span>
          <span class="text-[var(--color-accent-bright)]">Kitchen</span>
        </p>

        <!-- Display Headline -->
        <h1 class="site-display-hero text-white max-w-[18ch] mx-auto">
          Dining floor, counter pay, and
          <span class="text-[var(--color-accent-bright)]">
            kitchen orders
          </span>
          in one rhythm.
        </h1>

        <!-- Supporting Description -->
        <p class="text-base sm:text-[1.125rem] text-white/82 leading-relaxed max-w-[54ch] mx-auto text-pretty">
          Servio helps hostesses, cashiers, cooks, and store owners stay organized through every rush
          hour — taking table or takeout orders, settling bills upfront, and sending paid orders
          straight to the kitchen.
        </p>

        <!-- Primary & Secondary Actions -->
        <div class="flex flex-wrap items-center justify-center gap-3.5 pt-1">
          <a
            href="#functions"
            class="site-btn-primary group min-h-[48px] px-6 rounded-[12px] text-white text-sm sm:text-[15px] font-semibold inline-flex items-center gap-2"
          >
            <span>See How It Works</span>
            <BaseIcon
              name="arrow-right"
              :size="16"
              custom-class="transition-transform duration-200 group-hover:translate-x-0.5"
            />
          </a>

          <router-link
            :to="authStore.isAuthenticated ? workspacePath : '/login'"
            class="min-h-[48px] px-6 rounded-[12px] bg-white/[0.08] hover:bg-white/[0.15] backdrop-blur-md border border-white/20 hover:border-white/35 text-white text-sm sm:text-[15px] font-semibold inline-flex items-center gap-2 transition-all duration-200"
          >
            <span>{{ authStore.isAuthenticated ? `Open ${workspaceLabel}` : 'Staff Sign In' }}</span>
            <BaseIcon name="chevron-right" :size="15" custom-class="opacity-80" />
          </router-link>

          <a
            href="#roles"
            class="min-h-[44px] px-2 text-sm font-medium text-white/75 hover:text-white inline-flex items-center gap-1.5 transition-colors"
          >
            <span>For Every Staff Role</span>
            <BaseIcon name="chevron-down" :size="14" />
          </a>
        </div>

        <!-- Operational Summary Strip -->
        <dl class="pt-6 border-t border-white/14 grid grid-cols-1 sm:grid-cols-3 gap-6 max-w-2xl w-full mx-auto">
          <div class="space-y-1 flex flex-col items-center">
            <dt class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-white/60">
              <BaseIcon name="zap" :size="12" custom-class="text-[var(--color-accent-bright)]" />
              <span>Order Flow</span>
            </dt>
            <dd class="text-sm font-semibold text-white">Pay First, Dine After</dd>
          </div>
          <div class="space-y-1 flex flex-col items-center">
            <dt class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-white/60">
              <BaseIcon name="users" :size="12" custom-class="text-[var(--color-accent-bright)]" />
              <span>Team Roles</span>
            </dt>
            <dd class="text-sm font-semibold text-white">4 Clear Staff Views</dd>
          </div>
          <div class="space-y-1 flex flex-col items-center">
            <dt class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-white/60">
              <BaseIcon name="credit-card" :size="12" custom-class="text-[var(--color-accent-bright)]" />
              <span>Counter Pay</span>
            </dt>
            <dd class="text-sm font-semibold text-white">Cash, GCash &amp; Card</dd>
          </div>
        </dl>
      </div>

      <!-- Featured Kitchen Dishes Strip -->
      <div class="space-y-3">
        <div class="flex items-center justify-center">
          <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-white/60">
            Featured Kitchen Dishes
          </p>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
          <div
            v-for="dish in restaurantHighlights"
            :key="dish.title"
            class="relative aspect-[16/10] rounded-[12px] overflow-hidden bg-[#121417] text-left border border-white/14 shadow-[0_14px_30px_rgba(0,0,0,0.4)]"
          >
            <img
              :src="dish.image"
              :alt="dish.alt"
              :class="[
                'w-full h-full object-cover',
                dish.imgClass || 'object-center',
              ]"
              loading="eager"
              decoding="async"
            />
            <div
              class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#090A0D]/92 via-[#090A0D]/22 to-transparent"
            />
            <div
              class="absolute inset-x-0 bottom-0 px-3 py-2.5 flex items-baseline justify-between gap-2"
            >
              <span
                class="text-xs sm:text-[13px] font-semibold text-white tracking-[-0.01em] truncate drop-shadow-sm"
              >
                {{ dish.title }}
              </span>
              <span class="hidden sm:inline text-[11px] font-semibold shrink-0 text-orange-200/85">
                {{ dish.category }}
              </span>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import BaseIcon from '@/components/icons/BaseIcon.vue'

const authStore = useAuthStore()

const workspaceLabel = computed(() => {
  if (authStore.isAdmin) return 'Dashboard'
  if (authStore.isKitchen) return 'Kitchen Board'
  if (authStore.isCashier) return 'Pay Bill'
  return 'Dining Room'
})

const workspacePath = computed(() => {
  if (authStore.isAdmin) return '/admin/dashboard'
  if (authStore.isKitchen) return '/kitchen'
  if (authStore.isCashier) return '/payment'
  return '/tables'
})

interface RestaurantHighlight {
  title: string
  category: string
  image: string
  alt: string
  imgClass?: string
}

const restaurantHighlights: RestaurantHighlight[] = [
  {
    title: 'Sinigang na Baboy',
    category: 'Mains',
    image: '/Dishes/Sinigang na Baboy.jpg',
    alt: 'Tender pork ribs simmered in tamarind broth with kangkong, radish, and okra',
    imgClass: 'object-center',
  },
  {
    title: 'Chicken Adobo',
    category: 'Mains',
    image: '/Dishes/Chicken Adobo.jpg',
    alt: 'Braised chicken adobo glazed in soy sauce, vinegar, garlic, and bay leaves',
    imgClass: 'object-center',
  },
  {
    title: 'Chicken Inasal',
    category: 'Grill',
    image: '/Dishes/Chicken Inasal.jpg',
    alt: 'Charcoal-grilled chicken inasal served over banana leaf with calamansi and chili',
    imgClass: 'object-[46%_46%] scale-[1.16]',
  },
  {
    title: 'Flan de Queso',
    category: 'Desserts',
    image: '/Desserts/Flan de Queso.jpg',
    alt: 'Creamy baked custard flan topped with glossy golden caramel syrup',
    imgClass: 'object-[center_62%]',
  },
]
</script>
