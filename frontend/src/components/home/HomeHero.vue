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

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12 lg:space-y-16">
      <!-- Split Editorial Hero Composition -->
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-center">
        <!-- Left Column: Narrative, Prominent Display Headline & Dual CTAs -->
        <div class="lg:col-span-7 space-y-6 sm:space-y-7 text-left">
          <!-- Subtle Status Pill -->
          <div
            class="inline-flex items-center gap-2.5 px-3.5 py-1.5 rounded-[var(--radius-pill)] bg-white/[0.07] backdrop-blur-md border border-white/15 text-xs font-semibold text-white/95 shadow-xs"
          >
            <span class="relative flex h-2 w-2" aria-hidden="true">
              <span
                class="animate-ping absolute inline-flex h-full w-full rounded-full bg-[var(--color-accent-bright)] opacity-75"
              />
              <span
                class="relative inline-flex rounded-full h-2 w-2 bg-[var(--color-accent-bright)]"
              />
            </span>
            <span>Restaurant POS &amp; KDS</span>
            <span class="text-white/35" aria-hidden="true">·</span>
            <span class="text-[var(--color-accent-bright)]">Runs on Store Wi-Fi</span>
          </div>

          <!-- Display Headline -->
          <h1 class="site-display-hero text-white max-w-[16ch] sm:max-w-[18ch]">
            Dining floor, counter pay, and
            <span
              class="text-transparent bg-clip-text bg-gradient-to-r from-[#FF9F5A] via-[var(--color-accent-bright)] to-[#FDE68A]"
            >
              kitchen tickets
            </span>
            in one rhythm.
          </h1>

          <!-- Supporting Description -->
          <p
            class="text-base sm:text-[1.125rem] text-white/78 leading-relaxed max-w-[54ch] text-pretty"
          >
            Servio keeps hostesses, cashiers, cooks, and store owners aligned through every rush
            hour — taking table or takeout orders, settling bills upfront, and firing paid tickets
            straight to the kitchen even without internet.
          </p>

          <!-- Primary & Secondary Actions -->
          <div class="flex flex-wrap items-center gap-3.5 pt-1">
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
              class="min-h-[44px] px-2 text-sm font-medium text-white/72 hover:text-white inline-flex items-center gap-1.5 transition-colors"
            >
              <span>For Every Staff Role</span>
              <BaseIcon name="chevron-down" :size="14" />
            </a>
          </div>

          <!-- Operational Proof Strip -->
          <dl
            class="pt-6 border-t border-white/12 grid grid-cols-2 sm:grid-cols-3 gap-x-6 gap-y-4 max-w-xl"
          >
            <div class="space-y-1">
              <dt class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-white/55">
                <BaseIcon name="zap" :size="12" custom-class="text-[var(--color-accent-bright)]" />
                <span>Order Flow</span>
              </dt>
              <dd class="text-sm font-semibold text-white">Pay First, Dine After</dd>
            </div>
            <div class="space-y-1">
              <dt class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-white/55">
                <BaseIcon name="users" :size="12" custom-class="text-[var(--color-accent-bright)]" />
                <span>Team Access</span>
              </dt>
              <dd class="text-sm font-semibold text-white">4 Dedicated Stations</dd>
            </div>
            <div class="col-span-2 sm:col-span-1 space-y-1">
              <dt class="inline-flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wider text-white/55">
                <BaseIcon name="wifi" :size="12" custom-class="text-[var(--color-accent-bright)]" />
                <span>Reliability</span>
              </dt>
              <dd class="text-sm font-semibold text-white">Offline Store Wi-Fi</dd>
            </div>
          </dl>
        </div>

        <!-- Right Column: Editorial Culinary + Live Service Preview Frame -->
        <div class="lg:col-span-5">
          <div
            class="relative rounded-[20px] p-2.5 bg-white/[0.06] backdrop-blur-xl border border-white/15 shadow-[0_32px_70px_-20px_rgba(0,0,0,0.75)]"
          >
            <!-- Top Window Chrome Bar -->
            <div
              class="flex items-center justify-between gap-3 px-3 pb-2.5 text-[11px] font-medium text-white/70"
            >
              <div class="inline-flex items-center gap-2 min-w-0">
                <span class="inline-flex items-center gap-1" aria-hidden="true">
                  <span class="w-2 h-2 rounded-full bg-white/25" />
                  <span class="w-2 h-2 rounded-full bg-white/25" />
                  <span class="w-2 h-2 rounded-full bg-[var(--color-accent-bright)]" />
                </span>
                <span class="font-mono text-white/80 truncate">Live Service Preview</span>
              </div>
              <span
                class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded-[var(--radius-pill)] bg-emerald-400/12 border border-emerald-400/25 text-emerald-300 font-semibold shrink-0"
              >
                <span class="w-1.5 h-1.5 rounded-full bg-emerald-400" aria-hidden="true" />
                Synced on LAN
              </span>
            </div>

            <!-- Spotlight Dish Photography Frame -->
            <div class="relative aspect-[4/3] rounded-[14px] overflow-hidden bg-[#121418]">
              <img
                :key="activeDish.image"
                :src="activeDish.image"
                :alt="activeDish.alt"
                :class="[
                  'w-full h-full object-cover transition-all duration-500 ease-out',
                  activeDish.spotlightClass || 'object-center',
                ]"
                loading="eager"
                decoding="async"
              />
              <div
                class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#090A0D]/92 via-[#090A0D]/25 to-transparent"
              />

              <!-- Top-left Culinary Tag -->
              <div
                class="absolute top-3 left-3 inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[var(--radius-pill)] bg-[#090A0D]/70 backdrop-blur-md border border-white/15 text-[11px] font-semibold text-white"
              >
                <span class="text-[var(--color-accent-bright)]">{{ activeDish.category }}</span>
                <span class="text-white/35" aria-hidden="true">·</span>
                <span>{{ activeDish.title }}</span>
              </div>

              <!-- Docked Service Ticket Overlay -->
              <div class="absolute inset-x-3 bottom-3">
                <div
                  class="rounded-[12px] bg-[#0B0D11]/86 backdrop-blur-xl border border-white/15 p-3.5 space-y-2.5 shadow-lg"
                >
                  <div class="flex items-center justify-between gap-2">
                    <div class="flex items-center gap-2 min-w-0">
                      <span
                        class="px-2 py-0.5 rounded-[6px] bg-[var(--color-accent)]/20 border border-[var(--color-accent-bright)]/35 font-mono text-[11px] font-bold text-[var(--color-accent-bright)] shrink-0"
                      >
                        {{ activeDish.ticketRef }}
                      </span>
                      <span class="text-xs font-semibold text-white truncate">
                        {{ activeDish.stationTag }}
                      </span>
                    </div>
                    <span
                      class="font-mono text-[11px] font-semibold text-emerald-300 bg-emerald-400/10 border border-emerald-400/25 px-2 py-0.5 rounded-[var(--radius-pill)] shrink-0"
                    >
                      {{ activeDish.ticketStatus }}
                    </span>
                  </div>

                  <div class="flex items-center justify-between gap-3 text-xs text-white/75">
                    <span class="truncate">{{ activeDish.ticketNote }}</span>
                    <span class="font-mono text-white/95 font-semibold shrink-0">
                      {{ activeDish.paymentBadge }}
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Interactive Curated Culinary Strip -->
      <div class="space-y-3">
        <div class="flex items-center justify-between gap-4">
          <p class="text-[11px] font-semibold uppercase tracking-[0.12em] text-white/55">
            Featured Kitchen Dishes
          </p>
          <p class="hidden sm:block text-xs text-white/55">
            Select a dish to preview its live service ticket
          </p>
        </div>

        <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
          <button
            v-for="(dish, index) in restaurantHighlights"
            :key="dish.title"
            type="button"
            :aria-pressed="activeDishIndex === index"
            class="group relative aspect-[16/10] rounded-[12px] overflow-hidden bg-[#121417] text-left border transition-all duration-300 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent-bright)]"
            :class="
              activeDishIndex === index
                ? 'border-[var(--color-accent-bright)] ring-2 ring-[var(--color-accent-bright)]/30 shadow-[0_18px_36px_-14px_rgba(0,0,0,0.65)] -translate-y-0.5'
                : 'border-white/14 hover:border-white/35 shadow-[0_14px_30px_rgba(0,0,0,0.4)] hover:-translate-y-0.5'
            "
            @click="activeDishIndex = index"
          >
            <img
              :src="dish.image"
              :alt="dish.alt"
              :class="[
                'w-full h-full object-cover transition-transform duration-500 ease-out',
                dish.imgClass || 'object-center group-hover:scale-[1.04]',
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
              <span
                class="hidden sm:inline text-[11px] font-semibold shrink-0 transition-colors"
                :class="
                  activeDishIndex === index
                    ? 'text-[var(--color-accent-bright)]'
                    : 'text-orange-200/80'
                "
              >
                {{ dish.category }}
              </span>
            </div>
          </button>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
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
  spotlightClass?: string
  ticketRef: string
  stationTag: string
  ticketStatus: string
  ticketNote: string
  paymentBadge: string
}

const restaurantHighlights: RestaurantHighlight[] = [
  {
    title: 'Sinigang na Baboy',
    category: 'Mains',
    image: '/Dishes/Sinigang na Baboy.jpg',
    alt: 'Tender pork ribs simmered in tamarind broth with kangkong, radish, and okra',
    imgClass: 'object-center group-hover:scale-[1.04]',
    spotlightClass: 'object-center',
    ticketRef: 'ORD-1042',
    stationTag: 'Table T-04 · Dine-In',
    ticketStatus: 'Cooking',
    ticketNote: '2× Sinigang na Baboy · Extra tamarind broth',
    paymentBadge: 'Paid · GCash',
  },
  {
    title: 'Chicken Adobo',
    category: 'Mains',
    image: '/Dishes/Chicken Adobo.jpg',
    alt: 'Braised chicken adobo glazed in soy sauce, vinegar, garlic, and bay leaves',
    imgClass: 'object-center group-hover:scale-[1.04]',
    spotlightClass: 'object-center',
    ticketRef: 'ORD-1045',
    stationTag: 'Table T-02 · Dine-In',
    ticketStatus: 'Ready at Pass',
    ticketNote: '1× Chicken Adobo · Less garlic, steamed rice',
    paymentBadge: 'Paid · Cash',
  },
  {
    title: 'Chicken Inasal',
    category: 'Grill',
    image: '/Dishes/Chicken Inasal.jpg',
    alt: 'Charcoal-grilled chicken inasal served over banana leaf with calamansi and chili',
    imgClass: 'object-[46%_46%] scale-[1.16] group-hover:scale-[1.20]',
    spotlightClass: 'object-[46%_46%] scale-[1.12]',
    ticketRef: 'ORD-1048',
    stationTag: 'Takeout · Counter #3',
    ticketStatus: 'Firing on Grill',
    ticketNote: '3× Chicken Inasal · Extra chicken oil & chili',
    paymentBadge: 'Split · Cash+Card',
  },
  {
    title: 'Flan de Queso',
    category: 'Desserts',
    image: '/Desserts/Flan de Queso.jpg',
    alt: 'Creamy baked custard flan topped with glossy golden caramel syrup',
    imgClass: 'object-[center_62%] group-hover:scale-[1.04]',
    spotlightClass: 'object-[center_58%]',
    ticketRef: 'ORD-1051',
    stationTag: 'Table T-07 · Add-On',
    ticketStatus: 'Served',
    ticketNote: '2× Flan de Queso · Senior 20% VAT-exempt',
    paymentBadge: 'Paid · Card',
  },
]

const activeDishIndex = ref(0)
const activeDish = computed(
  () => restaurantHighlights[activeDishIndex.value] ?? restaurantHighlights[0]!,
)
</script>
