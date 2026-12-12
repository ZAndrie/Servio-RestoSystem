<template>
  <div class="servio-site min-h-[100dvh] flex flex-col bg-[var(--color-bg)] text-[var(--color-ink)]">
    <HomeHeader :section-links="sectionLinks" />

    <!-- Fixed Masthead Offset -->
    <div class="h-[64px] shrink-0" aria-hidden="true" />

    <main id="main-content" tabindex="-1" class="flex-1 focus:outline-none">
      <!-- 1. HERO — CENTERED RESTAURANT OVERVIEW OVER NATURAL DINING ROOM PHOTO -->
      <section class="relative overflow-hidden bg-[#0C0D0F] border-b border-[var(--color-line)] pt-12 sm:pt-16 lg:pt-20 pb-12 sm:pb-16">
        <!-- Self-Hosted Restaurant Dining Room Photo (Natural Color Kept As-Is) -->
        <img
          src="/dining-room-bg.jpg"
          alt=""
          aria-hidden="true"
          class="absolute inset-0 w-full h-full object-cover object-center scale-[1.01] select-none pointer-events-none"
          loading="eager"
          decoding="async"
        />
        <div class="site-hero-scrim absolute inset-0 pointer-events-none" aria-hidden="true" />

        <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-6">
          <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-[var(--radius-pill)] bg-black/45 backdrop-blur-md border border-white/15 text-xs font-semibold text-white">
            <span class="w-1.5 h-1.5 rounded-full bg-[var(--color-accent-bright)]" aria-hidden="true" />
            <span>For Restaurants &amp; Cafés · <span class="text-[var(--color-accent-bright)]">Works on Store Wi-Fi</span></span>
          </div>

          <h1 class="site-display-hero text-white max-w-3xl mx-auto drop-shadow-xs">
            Complete dining floor, counter pay, and kitchen coordination.
          </h1>

          <p class="text-base sm:text-[1.125rem] text-white/85 leading-relaxed max-w-[56ch] mx-auto text-pretty">
            Servio keeps servers, cashiers, cooks, and store owners on the same page during busy hours — taking orders, settling bills, and sending food to the line even without internet.
          </p>

          <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
            <a
              href="#functions"
              class="min-h-[46px] px-5 rounded-[var(--radius-input)] bg-[var(--color-accent)] hover:bg-[var(--color-accent-hover)] text-white text-sm sm:text-base font-semibold inline-flex items-center gap-2 shadow-lg transition-ui"
            >
              <span>See How It Works</span>
              <BaseIcon name="chevron-down" :size="16" />
            </a>

            <a
              href="#roles"
              class="min-h-[46px] px-5 rounded-[var(--radius-input)] bg-black/40 hover:bg-black/60 backdrop-blur-md border border-white/25 text-white text-sm sm:text-base font-semibold inline-flex items-center transition-ui"
            >
              For Every Staff Role
            </a>
          </div>

          <!-- Concise Centered Summary Bar -->
          <dl class="pt-6 border-t border-white/15 max-w-2xl mx-auto grid grid-cols-1 sm:grid-cols-3 gap-5 sm:gap-6">
            <div>
              <dt class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-accent-bright)]">Order Flow</dt>
              <dd class="mt-1 text-sm font-semibold text-white">Pay Before Cooking</dd>
            </div>
            <div>
              <dt class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-accent-bright)]">Team Access</dt>
              <dd class="mt-1 text-sm font-semibold text-white">Servers · Kitchen · Owners</dd>
            </div>
            <div>
              <dt class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-accent-bright)]">Reliability</dt>
              <dd class="mt-1 text-sm font-semibold text-white">Runs on Store Wi-Fi</dd>
            </div>
          </dl>
        </div>

        <!-- Self-Hosted Editorial Dining Gallery Row -->
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-10 sm:mt-12">
          <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <figure
              v-for="dish in restaurantHighlights"
              :key="dish.title"
              class="group relative aspect-[16/10] rounded-[10px] overflow-hidden bg-[#121417] border border-white/15 shadow-[0_14px_30px_rgba(0,0,0,0.45)]"
            >
              <img
                :src="dish.image"
                :alt="dish.alt"
                :class="['w-full h-full object-cover saturate-[0.90] brightness-[0.95] transition-transform duration-500 ease-out group-hover:scale-[1.03]', dish.position || 'object-center']"
                loading="eager"
              />
              <div
                class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#0b0d0f]/90 via-[#0b0d0f]/20 to-transparent"
              />
              <figcaption class="absolute inset-x-0 bottom-0 px-2.5 sm:px-3.5 py-2 sm:py-2.5 flex items-baseline justify-between gap-2">
                <span class="text-xs sm:text-[13px] font-semibold text-white tracking-[-0.01em] truncate drop-shadow-sm">
                  {{ dish.title }}
                </span>
                <span class="hidden sm:inline text-[11px] font-medium text-orange-300/95 shrink-0">
                  {{ dish.category }}
                </span>
              </figcaption>
            </figure>
          </div>
        </div>
      </section>

      <!-- 2. HOW IT WORKS & CORE FEATURES -->
      <section id="functions" class="scroll-mt-24 py-12 sm:py-16 bg-[var(--color-surface)] border-b border-[var(--color-line)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-8">
          <div class="flex flex-col md:flex-row md:items-end justify-between gap-4 border-b border-[var(--color-line)] pb-6">
            <div class="space-y-1.5 max-w-2xl">
              <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
                How Servio Works
              </p>
              <h2 class="site-display-xl text-[var(--color-ink)]">
                Four simple steps from table greeting to warm plates.
              </h2>
            </div>
            <p class="text-sm sm:text-base text-[var(--color-muted)] max-w-[44ch] leading-relaxed">
              Every tablet, counter computer, and kitchen screen updates together automatically—no paper slips or shouted orders needed.
            </p>
          </div>

          <!-- Horizontal 4-Step Dining Service Flow -->
          <ol class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 border border-[var(--color-line)] rounded-[var(--radius-card)] overflow-hidden bg-[var(--color-line)] gap-px">
            <li
              v-for="stage in serviceSteps"
              :key="stage.step"
              class="bg-[var(--color-bg)] p-5 flex flex-col justify-between gap-3"
            >
              <div class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                  <span class="w-6 h-6 rounded-[6px] bg-[var(--color-accent-subtle)] border border-[var(--color-accent)]/25 font-mono text-[11px] font-bold text-[var(--color-accent)] flex items-center justify-center">
                    {{ stage.step }}
                  </span>
                  <span class="text-[11px] font-semibold text-[var(--color-muted)]">
                    {{ stage.place }}
                  </span>
                </div>
                <h3 class="text-sm font-bold text-[var(--color-ink)] leading-snug">
                  {{ stage.title }}
                </h3>
                <p class="text-xs text-[var(--color-muted)] leading-relaxed">
                  {{ stage.detail }}
                </p>
              </div>
            </li>
          </ol>

          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 border border-[var(--color-line)] rounded-[var(--radius-card)] overflow-hidden bg-[var(--color-line)] gap-px">
            <article
              v-for="feature in restaurantFeatures"
              :key="feature.tag"
              class="bg-[var(--color-surface)] p-6 flex flex-col justify-between gap-5 hover:bg-[var(--color-bg)]/45 transition-colors"
            >
              <div class="space-y-3">
                <div class="flex items-center justify-between gap-3">
                  <div class="w-9 h-9 rounded-[8px] bg-[var(--color-accent-subtle)] border border-[var(--color-accent)]/20 flex items-center justify-center text-[var(--color-accent)]">
                    <BaseIcon :name="feature.icon" :size="18" />
                  </div>
                  <span class="text-xs font-semibold px-2.5 py-0.5 rounded-[5px] bg-[var(--color-bg)] border border-[var(--color-line)] text-[var(--color-muted)]">
                    {{ feature.tag }}
                  </span>
                </div>

                <div class="space-y-1.5">
                  <h3 class="site-display-md text-[var(--color-ink)]">
                    {{ feature.title }}
                  </h3>
                  <p class="text-sm text-[var(--color-muted)] leading-relaxed">
                    {{ feature.description }}
                  </p>
                </div>
              </div>

              <ul class="space-y-1.5 pt-3 border-t border-[var(--color-line)] text-xs text-[var(--color-ink)]">
                <li
                  v-for="item in feature.highlights"
                  :key="item"
                  class="flex items-start gap-2"
                >
                  <BaseIcon name="check" :size="14" custom-class="text-[var(--color-accent)] shrink-0 mt-0.5" />
                  <span>{{ item }}</span>
                </li>
              </ul>
            </article>
          </div>
        </div>
      </section>

      <!-- 3. STAFF GUIDE BY ROLE -->
      <section id="roles" class="scroll-mt-24 py-12 sm:py-16 bg-[var(--color-bg)] border-b border-[var(--color-line)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-7">
          <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="space-y-1.5 max-w-2xl">
              <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
                Staff Guide
              </p>
              <h2 class="site-display-xl text-[var(--color-ink)]">
                Clear tools built for everyone on shift.
              </h2>
            </div>

            <div
              role="tablist"
              aria-label="Staff role stations"
              class="inline-flex flex-wrap p-1 rounded-[10px] bg-[var(--color-surface-alt)] border border-[var(--color-line)] gap-1 self-start md:self-auto"
            >
              <button
                v-for="station in roleWorkspaces"
                :key="station.id"
                type="button"
                role="tab"
                :aria-selected="activeRoleId === station.id"
                class="min-h-[38px] px-3.5 rounded-[7px] text-sm font-semibold transition-ui cursor-pointer"
                :class="
                  activeRoleId === station.id
                    ? 'bg-[var(--color-accent)] text-white shadow-[var(--shadow-card)]'
                    : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'
                "
                @click="activeRoleId = station.id"
              >
                {{ station.tabLabel }}
              </button>
            </div>
          </div>

          <div class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <!-- Left: Daily Hospitality Tasks -->
            <div class="lg:col-span-7 p-6 sm:p-8 space-y-5">
              <div class="flex flex-wrap items-center gap-2.5">
                <span class="px-2.5 py-1 rounded-[6px] bg-[var(--color-accent-subtle)] text-[var(--color-accent)] text-xs font-bold">
                  {{ activeRole.areaLabel }}
                </span>
                <span class="text-xs font-medium text-[var(--color-muted)]">
                  {{ activeRole.deviceNote }}
                </span>
              </div>

              <div class="space-y-2">
                <h3 class="site-display-xl text-[var(--color-ink)]">
                  {{ activeRole.headline }}
                </h3>
                <p class="text-sm sm:text-base text-[var(--color-muted)] leading-relaxed max-w-[58ch]">
                  {{ activeRole.summary }}
                </p>
              </div>

              <div class="space-y-2.5 pt-2">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
                  What They Handle On Shift
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div
                    v-for="task in activeRole.tasks"
                    :key="task.title"
                    class="rounded-[8px] bg-[var(--color-bg)] border border-[var(--color-line)] p-3.5 space-y-1"
                  >
                    <p class="text-sm font-semibold text-[var(--color-ink)]">{{ task.title }}</p>
                    <p class="text-xs text-[var(--color-muted)] leading-relaxed">{{ task.detail }}</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Right: Helpful Protections, Busy-Hour Benefits & Shift Entry -->
            <div class="lg:col-span-5 bg-[var(--color-bg)] border-t lg:border-t-0 lg:border-l border-[var(--color-line)] p-6 sm:p-8 flex flex-col justify-between gap-5">
              <div class="space-y-4">
                <div class="flex items-center justify-between border-b border-[var(--color-line)] pb-3">
                  <h4 class="text-sm font-bold text-[var(--color-ink)]">Helpful Protections</h4>
                  <span class="text-xs font-medium text-[var(--color-muted)]">Built-in safety</span>
                </div>

                <dl class="divide-y divide-[var(--color-line)] text-sm">
                  <div
                    v-for="rule in activeRole.protections"
                    :key="rule.label"
                    class="py-2.5 flex items-start justify-between gap-4"
                  >
                    <dt class="text-[var(--color-muted)]">{{ rule.label }}</dt>
                    <dd class="text-xs sm:text-[13px] font-semibold text-right text-[var(--color-ink)]">
                      {{ rule.value }}
                    </dd>
                  </div>
                </dl>
              </div>

              <!-- Human-Friendly Shift Benefits -->
              <div class="rounded-[10px] bg-[var(--color-surface)] border border-[var(--color-line)] p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                  <p class="text-xs font-bold text-[var(--color-ink)]">On a busy shift, this gives your team:</p>
                  <span class="text-[11px] font-semibold text-[var(--color-accent)] shrink-0">{{ activeRole.deviceBadge }}</span>
                </div>

                <ul class="space-y-2 pt-2 border-t border-[var(--color-line)] text-xs text-[var(--color-muted)]">
                  <li
                    v-for="benefit in activeRole.benefits"
                    :key="benefit"
                    class="flex items-start gap-2"
                  >
                    <BaseIcon name="check" :size="14" custom-class="text-[var(--color-accent)] shrink-0 mt-0.5" />
                    <span class="text-[var(--color-ink)]">{{ benefit }}</span>
                  </li>
                </ul>
              </div>

              <div class="rounded-[8px] bg-[var(--color-surface)] border border-[var(--color-line)] p-4 flex items-center justify-between gap-3">
                <div class="min-w-0">
                  <p class="text-xs font-semibold text-[var(--color-ink)]">Ready to start a shift?</p>
                  <p class="text-xs text-[var(--color-muted)]">
                    Sign in to open the {{ activeRole.tabLabel }} view.
                  </p>
                </div>
                <router-link
                  :to="authStore.isAuthenticated ? workspacePath : '/login'"
                  class="min-h-[40px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-accent)] hover:bg-[var(--color-accent-hover)] text-white text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 transition-ui"
                >
                  <span>{{ authStore.isAuthenticated ? `Open ${workspaceLabel}` : 'Open Shift Login' }}</span>
                  <BaseIcon name="chevron-right" :size="14" />
                </router-link>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- 4. EVERYDAY RELIABILITY & COMMON QUESTIONS -->
      <section id="guide" class="scroll-mt-24 py-12 sm:py-16 bg-[var(--color-surface)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
          <!-- Reassuring Store Guarantees -->
          <div class="lg:col-span-5 space-y-5">
            <div class="space-y-1.5">
              <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
                Questions &amp; Answers
              </p>
              <h2 class="site-display-xl text-[var(--color-ink)]">
                Made for steady service during rush hour.
              </h2>
              <p class="text-sm sm:text-base text-[var(--color-muted)] leading-relaxed">
                Everything is kept straightforward so servers, cooks, and managers spend time caring for guests instead of troubleshooting screens.
              </p>
            </div>

            <div class="rounded-[var(--radius-card)] bg-[var(--color-bg)] border border-[var(--color-line)] divide-y divide-[var(--color-line)]">
              <div
                v-for="item in reliabilitySummary"
                :key="item.label"
                class="px-4 py-3 flex items-center justify-between gap-4 text-xs sm:text-sm"
              >
                <span class="text-[var(--color-muted)]">{{ item.label }}</span>
                <span class="font-semibold text-[var(--color-ink)] text-right">{{ item.value }}</span>
              </div>
            </div>
          </div>

          <!-- Interactive Operational FAQ -->
          <div class="lg:col-span-7">
            <HomeAccordion :items="commonQuestions" />
          </div>
        </div>
      </section>

      <!-- 5. CLOSING STAFF PORTAL CALLOUT WITH OFFICIAL RESTAURANT BANNER -->
      <section class="py-10 sm:py-12 bg-[var(--color-bg)] border-t border-[var(--color-line)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
          <div class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] overflow-hidden grid grid-cols-1 lg:grid-cols-12 items-center">
            <div class="lg:col-span-6 bg-white p-4 sm:p-6 flex items-center justify-center border-b lg:border-b-0 lg:border-r border-[var(--color-line)]">
              <img
                src="/servio-banner.jpg"
                alt="Servio Restaurant banner"
                class="w-full max-w-[500px] h-auto object-contain rounded-[6px] select-none"
                loading="lazy"
                decoding="async"
              />
            </div>

            <div class="lg:col-span-6 p-6 sm:p-8 flex flex-col sm:flex-row lg:flex-col xl:flex-row sm:items-center lg:items-start xl:items-center justify-between gap-5">
              <div class="space-y-1.5 max-w-md">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
                  Ready for Service
                </p>
                <h2 class="site-display-md text-[var(--color-ink)]">
                  Open your station for today’s shift.
                </h2>
                <p class="text-sm text-[var(--color-muted)] leading-relaxed">
                  Sign in with your assigned Hostess, Cashier, Kitchen, or Admin account to keep tables, orders, and receipts moving together.
                </p>
              </div>

              <router-link
                :to="authStore.isAuthenticated ? workspacePath : '/login'"
                class="min-h-[44px] px-5 rounded-[var(--radius-input)] bg-[var(--color-accent)] hover:bg-[var(--color-accent-hover)] text-white text-sm font-semibold inline-flex items-center justify-center gap-2 shrink-0 shadow-[var(--shadow-card)] transition-ui"
              >
                <span>{{ authStore.isAuthenticated ? `Open ${workspaceLabel}` : 'Staff Sign In' }}</span>
                <BaseIcon name="chevron-right" :size="15" />
              </router-link>
            </div>
          </div>
        </div>
      </section>
    </main>

    <HomeFooter :section-links="sectionLinks" />
  </div>
</template>

<script setup lang="ts">
import '@/styles/publicSite.css'
import { ref, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import HomeAccordion, { type AccordionItem } from '@/components/home/HomeAccordion.vue'
import HomeHeader, { type HomeSectionLink } from '@/components/home/HomeHeader.vue'
import HomeFooter from '@/components/home/HomeFooter.vue'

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
  position?: string
}

const restaurantHighlights: RestaurantHighlight[] = [
  {
    title: 'Pork Kare-Kare',
    category: 'Mains',
    image: '/Dishes/Pork Belly Kare-Kare.jpg',
    alt: 'Plated crispy pork belly kare-kare with peanut sauce and fresh greens on the kitchen pass',
    position: 'object-[center_65%]',
  },
  {
    title: 'Chicken Inasal',
    category: 'Grill',
    image: '/Dishes/Chicken Inasal.jpg',
    alt: 'Charcoal-grilled chicken inasal served over banana leaf with calamansi',
    position: 'object-center',
  },
  {
    title: 'Pancit Canton',
    category: 'Noodles',
    image: '/Dishes/Pancit Canton.jpg',
    alt: 'Stir-fried pancit canton noodles with shrimp and vegetables on a dark wood table',
    position: 'object-[center_65%]',
  },
  {
    title: 'Halo-Halo',
    category: 'Desserts',
    image: '/Drinks/HaloHalo.jpg',
    alt: 'Layered Filipino halo-halo dessert with ube ice cream and leche flan',
    position: 'object-[center_35%]',
  },
]

const sectionLinks: HomeSectionLink[] = [
  { href: '#functions', label: 'How It Works' },
  { href: '#roles', label: 'Staff Guide' },
  { href: '#guide', label: 'Questions' },
]

interface ServiceStep {
  step: string
  place: string
  title: string
  detail: string
}

const serviceSteps: ServiceStep[] = [
  {
    step: '01',
    place: 'Floor & Counter',
    title: 'Take dine-in or takeout orders',
    detail:
      'Tap an open table or start a takeout bag, choose dishes from live availability, and add notes like less spicy or no ice.',
  },
  {
    step: '02',
    place: 'Checkout Desk',
    title: 'Verify bills & collect payment',
    detail:
      'Apply Senior Citizen, PWD, or store discounts in one tap, accept Cash, GCash, or Card (even split bills), and print a guest receipt.',
  },
  {
    step: '03',
    place: 'Kitchen Screen',
    title: 'Prepare paid orders in sequence',
    detail:
      'Confirmed orders appear on the kitchen board oldest-first with clear dish counts and prep notes—without any price clutter.',
  },
  {
    step: '04',
    place: 'Service & Close',
    title: 'Serve hot & review daily totals',
    detail:
      'Servers spot ready dishes for pickup, clear tables when guests finish, and owners see daily earnings by payment method.',
  },
]

interface RestaurantFeature {
  tag: string
  icon: 'table' | 'dish' | 'receipt' | 'credit-card' | 'cooking' | 'bar-chart'
  title: string
  description: string
  highlights: string[]
}

const restaurantFeatures: RestaurantFeature[] = [
  {
    tag: 'Tables',
    icon: 'table',
    title: 'Dining Room & Takeout View',
    description:
      'See open and occupied tables at a glance so hosts and servers seat guests faster.',
    highlights: [
      'Visual floor map showing open vs. occupied tables',
      'Stops two servers from accidentally booking the same table',
      'Direct Takeout ticket option with optional guest name',
    ],
  },
  {
    tag: 'Menu',
    icon: 'dish',
    title: 'Fast Menu & Sold-Out Updates',
    description:
      'Browse Dishes, Desserts, and Drinks comfortably from tablets or counter screens.',
    highlights: [
      'Quick category tabs and instant dish search bar',
      'Marking a dish sold out hides it from ordering right away',
      'Add kitchen notes or extra food orders for seated tables',
    ],
  },
  {
    tag: 'Discounts',
    icon: 'receipt',
    title: 'Senior, PWD & Promo Savings',
    description:
      'Clean Philippine tax and statutory discount calculations built right into checkout.',
    highlights: [
      'Clear 12% VAT breakdown shown on standard guest bills',
      'One-tap 20% Senior Citizen & PWD discount with VAT removed',
      'Optional flat or percentage promos applied before payment',
    ],
  },
  {
    tag: 'Payments',
    icon: 'credit-card',
    title: 'Cash, GCash, Card & Split Bills',
    description:
      'Flexible counter payments designed for fast change calculation and neat receipts.',
    highlights: [
      'Quick Philippine bill buttons with instant change shown',
      'Split one bill across Cash, GCash, and Card with reference notes',
      'One-click printing formatted for standard 80mm thermal paper',
    ],
  },
  {
    tag: 'Kitchen',
    icon: 'cooking',
    title: 'Focused, Easy-to-Read Kitchen Board',
    description:
      'A dark, glare-free kitchen screen designed to stay legible from across the pass.',
    highlights: [
      'Shows paid orders only so unpaid drafts never waste ingredients',
      'Displays dish quantities and notes cleanly with zero prices',
      'Simple step buttons move dishes smoothly from cooking to ready',
    ],
  },
  {
    tag: 'Reports',
    icon: 'bar-chart',
    title: 'Daily Sales, Refunds & Team Controls',
    description:
      'Clear daily totals, menu editing, and staff access controls for owners and managers.',
    highlights: [
      'Sales summaries split cleanly by Dine-in, Takeout, and payment type',
      'Track top-selling dishes and process noted refunds carefully',
      'Update prices, upload dish photos, and deactivate old staff logins',
    ],
  },
]

interface RoleWorkspace {
  id: 'hostess' | 'cashier' | 'kitchen' | 'admin'
  tabLabel: string
  areaLabel: string
  deviceNote: string
  deviceBadge: string
  benefits: string[]
  headline: string
  summary: string
  tasks: { title: string; detail: string }[]
  protections: { label: string; value: string }[]
}

const roleWorkspaces: RoleWorkspace[] = [
  {
    id: 'hostess',
    tabLabel: 'Hostess',
    areaLabel: 'Dining Room Floor',
    deviceNote: 'Used on floor tablets and host stands',
    deviceBadge: 'Dining Floor',
    benefits: [
      'See open and seated tables at a glance without checking the counter',
      'Send dine-in or add-on orders straight from the table with dish notes',
      'Spot ready-to-serve meals and clear tables cleanly once guests leave',
    ],
    headline: 'Seat guests, take orders, and keep tables moving.',
    summary:
      'Hostesses manage dining-room seating, take table orders with custom guest notes, track ready meals from the kitchen pass, and free tables once parties finish.',
    tasks: [
      {
        title: 'Seat Open Tables',
        detail: 'Pick any open table on the floor plan to welcome new guests.',
      },
      {
        title: 'Take Table Orders',
        detail: 'Tap menu items and add kitchen notes before handing off to the cashier.',
      },
      {
        title: 'Serve Ready Plates',
        detail: 'See finished meals and mark table orders as served right away.',
      },
      {
        title: 'Add Extras & Clear',
        detail: 'Add extra dishes mid-meal and clear tables once guests finish.',
      },
    ],
    protections: [
      { label: 'Payment totals', value: 'Handled by Cashier' },
      { label: 'Sold-out dishes', value: 'Locked automatically' },
      { label: 'Double-seating', value: 'Protected per table' },
      { label: 'Table release', value: 'Blocks active cooking' },
    ],
  },
  {
    id: 'cashier',
    tabLabel: 'Cashier',
    areaLabel: 'Counter & Billing',
    deviceNote: 'Used on counter computers and payment terminals',
    deviceBadge: 'Counter Pay',
    benefits: [
      'One-tap Philippine bill buttons (₱1,000, ₱500, Exact) for fast change',
      'Automatic VAT & 20% Senior/PWD discount calculation with zero manual math',
      'Tidy printed counter receipts for Cash, GCash, Card, and split bills',
    ],
    headline: 'Collect counter payments cleanly before dishes cook.',
    summary:
      'Cashiers handle takeout orders, apply Senior Citizen, PWD, or promo discounts, settle Cash, GCash, Card, or split bills, and print tidy 80mm counter receipts.',
    tasks: [
      {
        title: 'Review Unpaid Bills',
        detail: 'See table and takeout orders waiting at the counter for payment.',
      },
      {
        title: 'Settle Payment Upfront',
        detail: 'Accept Cash, GCash, Card, or split payments before firing to cooks.',
      },
      {
        title: 'Take Counter Takeout',
        detail: 'Ring up walk-in takeout orders and apply approved discounts fast.',
      },
      {
        title: 'Print Neat Receipts',
        detail: 'Issue itemized 80mm customer slips with exact change calculations.',
      },
    ],
    protections: [
      { label: 'Double-tap safety', value: 'Prevents duplicate bills' },
      { label: 'Paid refunds', value: 'Restricted to Admin' },
      { label: 'Kitchen dispatch', value: 'Fires only after payment' },
      { label: 'Order changes', value: 'Locked once settled' },
    ],
  },
  {
    id: 'kitchen',
    tabLabel: 'Kitchen Team',
    areaLabel: 'Kitchen Pass',
    deviceNote: 'Used on kitchen display screens and tablets',
    deviceBadge: 'Kitchen Line',
    benefits: [
      'High-contrast dark display built to read comfortably near warm kitchen lighting',
      'Special guest requests (like “less spicy” or “no peanuts”) stand out clearly',
      'Wait timers let cooks prioritize the oldest tickets first during rush hours',
    ],
    headline: 'Focus strictly on cooking queues and dish notes.',
    summary:
      'Kitchen screens refresh automatically every few seconds, arranging confirmed paid tickets from oldest to newest so dishes leave the kitchen in steady rhythm.',
    tasks: [
      {
        title: 'See Confirmed Orders Only',
        detail: 'Only orders with completed payment reach the screen—zero wasted prep on drafts.',
      },
      {
        title: 'Check Cooking Notes Fast',
        detail: 'Dish counts and custom instructions sit neatly under each plate.',
      },
      {
        title: 'Tap Forward to Ready',
        detail: 'Move tickets clearly from New to Cooking to Ready without accidental mix-ups.',
      },
      {
        title: 'Keep Pickup Pass Tidy',
        detail: 'Finished plates stay visible in Ready until floor staff pick them up.',
      },
    ],
    protections: [
      { label: 'Price clutter', value: 'Hidden from kitchen screens' },
      { label: 'Unpaid orders', value: 'Held back until settled' },
      { label: 'Other screens', value: 'Focused on kitchen tasks' },
      { label: 'Live updates', value: 'Refreshes hands-free' },
    ],
  },
  {
    id: 'admin',
    tabLabel: 'Store Owners',
    areaLabel: 'Owner & Manager',
    deviceNote: 'Used on office laptops, desktops, or tablets',
    deviceBadge: 'Back Office',
    benefits: [
      'Compare Dine-in vs. Takeout sales and see best-selling dishes in seconds',
      'Adjust menu prices, swap food photos, or mark dishes sold out mid-shift',
      'Keep clear notes on every discount, order edit, and refund handled on shift',
    ],
    headline: 'Keep track of daily earnings, menu stock, and staff accounts.',
    summary:
      'Owners and managers get clear daily reports following Philippine store hours, update dishes on the fly, handle customer refunds safely, and manage team logins.',
    tasks: [
      {
        title: 'Check Daily Sales',
        detail: 'View sales across any date range broken down by Cash, GCash, and Card.',
      },
      {
        title: 'Update Menu & Stock',
        detail: 'Add categories, change prices, upload dish photos, or mark items sold out.',
      },
      {
        title: 'Handle Refunds Safely',
        detail: 'Process full or partial refunds while saving a clear note on why it happened.',
      },
      {
        title: 'Manage Team Logins',
        detail: 'Create staff accounts or turn off old logins without losing past sales records.',
      },
    ],
    protections: [
      { label: 'Store calendar', value: 'Philippine daily time' },
      { label: 'Past sales safety', value: 'Preserved when staff leave' },
      { label: 'Full store access', value: 'Dining, Kitchen & Reports' },
      { label: 'Activity record', value: 'Notes saved on refunds' },
    ],
  },
]

const activeRoleId = ref<RoleWorkspace['id']>('hostess')
const activeRole = computed(
  () => roleWorkspaces.find((r) => r.id === activeRoleId.value) ?? roleWorkspaces[0]!,
)

const reliabilitySummary = [
  { label: 'If store internet drops', value: 'Keeps working on Wi-Fi' },
  { label: 'Separate staff views', value: 'Tailored per job role' },
  { label: 'Accidental double-taps', value: 'Blocked automatically' },
  { label: 'Counter paper support', value: '80mm thermal receipts' },
]

const commonQuestions: AccordionItem[] = [
  {
    id: 'faq-offline',
    question: 'Does Servio keep working if our restaurant internet goes down?',
    answer:
      'Yes. Everything needed to run Servio lives right on your local store network, so dining tablets, counter computers, and the kitchen screen keep taking orders and settling bills over store Wi-Fi even during an internet outage.',
  },
  {
    id: 'faq-pay-first',
    question: 'Why does Servio ask for payment before sending orders to the kitchen?',
    answer:
      'Collecting payment upfront stops ingredients and cooking time from being wasted on cancelled orders. Once the bill is settled, the order appears automatically on the kitchen screen right away.',
  },
  {
    id: 'faq-bir-split',
    question: 'How does it handle Senior Citizen, PWD discounts, and split payments?',
    answer:
      'Selecting Senior Citizen or PWD automatically takes off the 12% VAT and applies the 20% discount down to the exact centavo. Guests can also split a bill across Cash, GCash, and Card with reference numbers noted for each payment.',
  },
  {
    id: 'faq-extra-food',
    question: 'Can seated guests order extra drinks or dishes after already paying?',
    answer:
      'Yes. Waiters can tap any seated table to start an Extra Food add-on order, collect payment for those added items, and send a fresh ticket to the kitchen without holding up dishes already cooking.',
  },
]
</script>
