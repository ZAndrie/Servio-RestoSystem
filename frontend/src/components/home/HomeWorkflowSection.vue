<template>
  <!-- SECTION A: HOW SERVIO WORKS (Clean Studio White Surface) -->
  <section
    id="functions"
    class="scroll-mt-20 py-16 sm:py-22 lg:py-24 bg-[var(--color-surface)] border-b border-[var(--color-line)]"
  >
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
      <!-- Editorial Split Header -->
      <div
        data-reveal
        class="flex flex-col lg:flex-row lg:items-end justify-between gap-6"
      >
        <div class="space-y-3 max-w-2xl">
          <div
            class="inline-flex items-center gap-2 px-3 py-1 rounded-[var(--radius-pill)] bg-[var(--color-accent-subtle)] border border-[var(--color-accent)]/20"
          >
            <span class="w-1.5 h-1.5 rounded-full bg-[var(--color-accent)]" aria-hidden="true" />
            <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
              How Servio Works
            </span>
          </div>
          <h2 class="site-display-xl text-[var(--color-ink)]">
            Four simple steps from table greeting to warm plates.
          </h2>
        </div>

        <div class="space-y-3 max-w-[44ch]">
          <p class="text-sm sm:text-[15px] text-[var(--color-muted)] leading-relaxed">
            Every tablet, counter computer, and kitchen screen updates together automatically — no
            paper slips or shouted orders needed.
          </p>
          <div class="inline-flex flex-wrap items-center gap-2 text-xs font-semibold">
            <span
              class="px-2.5 py-1 rounded-[8px] bg-[var(--color-ink)] text-[var(--color-surface)]"
            >
              Pay First, Dine After
            </span>
            <span class="text-[var(--color-muted)]">
              Kitchen cooks only confirmed, paid tickets
            </span>
          </div>
        </div>
      </div>

      <!-- Connected Interactive 4-Step Workflow Rail -->
      <div
        data-reveal
        data-reveal-delay="1"
        class="relative rounded-[20px] bg-[var(--color-bg)] border border-[var(--color-line)] p-4 sm:p-6 lg:p-8 shadow-[inset_0_1px_0_rgba(255,255,255,0.8)]"
      >
        <!-- Horizontal Connector Rail (Desktop) -->
        <div
          class="hidden lg:block absolute left-16 right-16 top-[64px] h-[2px] bg-[var(--color-line)] pointer-events-none overflow-hidden rounded-full"
          aria-hidden="true"
        >
          <div
            class="h-full bg-gradient-to-r from-[var(--color-accent)] via-[var(--color-accent-bright)] to-[var(--color-accent)] transition-all duration-300 ease-out"
            :style="{ width: activeStepProgressWidth }"
          />
        </div>

        <ol class="relative grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-5">
          <li
            v-for="(stage, idx) in serviceSteps"
            :key="stage.step"
            class="relative flex"
          >
            <button
              type="button"
              :aria-pressed="selectedServiceStep === stage.step"
              class="group relative w-full text-left rounded-[16px] p-5 flex flex-col justify-between gap-5 border transition-all duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)]"
              :class="
                selectedServiceStep === stage.step
                  ? 'bg-[var(--color-surface)] border-[var(--color-accent)] ring-4 ring-[var(--color-accent)]/12 shadow-[0_18px_36px_-18px_rgb(12_13_18_/_0.2)] -translate-y-1'
                  : 'bg-[var(--color-surface)] border-[var(--color-line)] shadow-[0_1px_2px_rgba(12,13,18,0.04)] hover:border-[var(--color-accent)]/45 hover:shadow-[0_14px_30px_-16px_rgb(12_13_18_/_0.14)] hover:-translate-y-0.5'
              "
              @click="toggleServiceStep(stage.step)"
            >
              <!-- Active Top Accent Bar -->
              <span
                class="absolute inset-x-5 top-0 h-[3px] rounded-b-full transition-opacity duration-200"
                :class="
                  selectedServiceStep === stage.step
                    ? 'bg-[var(--color-accent)] opacity-100'
                    : 'bg-[var(--color-accent)]/60 opacity-0 group-hover:opacity-100'
                "
                aria-hidden="true"
              />

              <div class="space-y-4">
                <!-- Step Number + Icon + Place -->
                <div class="flex items-center justify-between gap-2">
                  <div class="flex items-center gap-2.5">
                    <span
                      class="w-10 h-10 rounded-[11px] border flex items-center justify-center transition-all duration-200"
                      :class="
                        selectedServiceStep === stage.step
                          ? 'bg-[var(--color-accent)] border-[var(--color-accent)] text-white shadow-[0_6px_16px_-6px_oklch(56.5%_0.185_44.5_/_0.6)]'
                          : 'bg-[var(--color-accent-subtle)] border-[var(--color-accent)]/20 text-[var(--color-accent)] group-hover:bg-[var(--color-accent)] group-hover:border-[var(--color-accent)] group-hover:text-white'
                      "
                    >
                      <BaseIcon :name="stage.icon" :size="18" />
                    </span>
                    <span class="font-mono text-xs font-bold tracking-tight text-[var(--color-accent)]">
                      {{ stage.step }}
                    </span>
                  </div>
                  <span
                    class="text-[11px] font-semibold px-2.5 py-0.5 rounded-[var(--radius-pill)] bg-[var(--color-bg)] border border-[var(--color-line)] text-[var(--color-muted)]"
                  >
                    {{ stage.place }}
                  </span>
                </div>

                <div class="space-y-1.5">
                  <h3 class="font-display text-[15.5px] font-bold text-[var(--color-ink)] leading-snug">
                    {{ stage.title }}
                  </h3>
                  <p class="text-[13.5px] text-[var(--color-muted)] leading-relaxed">
                    {{ stage.detail }}
                  </p>
                </div>
              </div>

              <!-- Status Handoff Footer -->
              <div
                class="pt-3.5 border-t border-[var(--color-line)]/85 flex items-center justify-between gap-2"
              >
                <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[var(--color-ink)]">
                  <span
                    class="w-1.5 h-1.5 rounded-full"
                    :class="stage.step === '02' ? 'bg-[var(--color-accent)]' : 'bg-[var(--color-ink)]/45'"
                    aria-hidden="true"
                  />
                  {{ stage.handoff }}
                </span>
                <span
                  class="inline-flex items-center gap-1 text-[11px] font-semibold transition-colors"
                  :class="
                    selectedServiceStep === stage.step
                      ? 'text-[var(--color-accent)]'
                      : 'text-[var(--color-muted)] group-hover:text-[var(--color-accent)]'
                  "
                >
                  <span>{{ selectedServiceStep === stage.step ? 'Selected' : 'Spotlight' }}</span>
                  <BaseIcon name="chevron-right" :size="12" />
                </span>
              </div>
            </button>

            <!-- Directional Connector Arrow Between Cards (Desktop) -->
            <span
              v-if="idx < serviceSteps.length - 1"
              class="hidden lg:inline-flex items-center justify-center w-6 h-6 rounded-full bg-[var(--color-surface)] border border-[var(--color-line-strong)] text-[var(--color-accent)] shadow-xs absolute -right-[22px] top-[34px] z-10 pointer-events-none"
              aria-hidden="true"
            >
              <BaseIcon name="chevron-right" :size="13" />
            </span>
          </li>
        </ol>
      </div>
    </div>
  </section>

  <!-- SECTION B: CORE CAPABILITIES (Subtle Warm Dot Canvas + Elevated SaaS Cards) -->
  <section
    id="capabilities"
    class="scroll-mt-20 relative py-16 sm:py-22 lg:py-24 bg-[var(--color-bg)] border-b border-[var(--color-line)]"
  >
    <div
      class="site-dots-light absolute inset-0 opacity-65 pointer-events-none [mask-image:linear-gradient(180deg,black_0%,black_75%,transparent_100%)]"
      aria-hidden="true"
    />

    <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-10">
      <div
        data-reveal
        class="flex flex-col md:flex-row md:items-end justify-between gap-4"
      >
        <div class="space-y-2.5 max-w-2xl">
          <div
            class="inline-flex items-center gap-2 px-3 py-1 rounded-[var(--radius-pill)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-2xs"
          >
            <BaseIcon name="layers" :size="13" custom-class="text-[var(--color-accent)]" />
            <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-ink)]">
              Core Capabilities
            </span>
          </div>
          <h2 class="site-display-xl text-[var(--color-ink)]">
            Everything your dining floor, counter, and kitchen need.
          </h2>
        </div>

        <div class="flex flex-wrap items-center gap-2">
          <span
            v-if="activeServiceStepObj"
            class="text-xs font-semibold text-[var(--color-accent)] bg-[var(--color-accent-subtle)] border border-[var(--color-accent)]/25 px-3 py-1.5 rounded-[var(--radius-pill)]"
          >
            Showing Step {{ activeServiceStepObj.step }} · {{ activeServiceStepObj.place }}
          </span>
          <button
            v-if="selectedServiceStep"
            type="button"
            class="text-xs font-semibold text-[var(--color-ink)] bg-[var(--color-surface)] hover:text-[var(--color-accent)] px-3 py-1.5 rounded-[var(--radius-pill)] border border-[var(--color-line)] hover:border-[var(--color-accent)]/40 transition-ui cursor-pointer"
            @click="selectedServiceStep = null"
          >
            Show all tools
          </button>
          <span
            v-else
            class="text-xs text-[var(--color-muted)] bg-[var(--color-surface)]/80 border border-[var(--color-line)] px-3 py-1.5 rounded-[var(--radius-pill)]"
          >
            Tip: Click any workflow step above to spotlight its tools
          </span>
        </div>
      </div>

      <!-- 6 SaaS Feature Cards Grid -->
      <div
        data-reveal
        data-reveal-delay="1"
        class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-5 sm:gap-6"
      >
        <article
          v-for="feature in restaurantFeatures"
          :key="feature.tag"
          class="site-saas-card group relative p-6 sm:p-7 flex flex-col justify-between gap-6"
          :class="
            isFeatureHighlighted(feature.tag)
              ? '!border-[var(--color-accent)] ring-4 ring-[var(--color-accent)]/12 -translate-y-1'
              : selectedServiceStep
                ? 'opacity-50 hover:opacity-100'
                : 'hover:-translate-y-1'
          "
        >
          <div class="space-y-4">
            <div class="flex items-center justify-between gap-3">
              <div
                class="w-11 h-11 rounded-[12px] border flex items-center justify-center transition-all duration-200"
                :class="
                  isFeatureHighlighted(feature.tag)
                    ? 'bg-[var(--color-accent)] border-[var(--color-accent)] text-white shadow-[0_8px_18px_-8px_oklch(56.5%_0.185_44.5_/_0.65)]'
                    : 'bg-[var(--color-accent-subtle)] border-[var(--color-accent)]/20 text-[var(--color-accent)] group-hover:bg-[var(--color-accent)] group-hover:border-[var(--color-accent)] group-hover:text-white'
                "
              >
                <BaseIcon :name="feature.icon" :size="20" />
              </div>
              <span
                class="text-[11px] font-semibold uppercase tracking-wider px-2.5 py-1 rounded-[var(--radius-pill)] border transition-colors"
                :class="
                  isFeatureHighlighted(feature.tag)
                    ? 'bg-[var(--color-accent-subtle)] border-[var(--color-accent)]/30 text-[var(--color-accent)]'
                    : 'bg-[var(--color-bg)] border-[var(--color-line)] text-[var(--color-muted)]'
                "
              >
                {{ feature.tag }}
              </span>
            </div>

            <div class="space-y-2">
              <h3 class="site-display-md text-[var(--color-ink)]">
                {{ feature.title }}
              </h3>
              <p class="text-sm text-[var(--color-muted)] leading-relaxed">
                {{ feature.description }}
              </p>
            </div>
          </div>

          <ul class="space-y-2.5 pt-4 border-t border-[var(--color-line)] text-[13.5px] text-[var(--color-ink)]">
            <li
              v-for="item in feature.highlights"
              :key="item"
              class="flex items-start gap-2.5"
            >
              <span
                class="w-4 h-4 rounded-full bg-[var(--color-accent-subtle)] text-[var(--color-accent)] inline-flex items-center justify-center shrink-0 mt-0.5"
                aria-hidden="true"
              >
                <BaseIcon name="check" :size="11" :stroke-width="2.5" />
              </span>
              <span class="leading-snug">{{ item }}</span>
            </li>
          </ul>
        </article>
      </div>

      <!-- SECTION C: FEATURES & BENEFITS CONTRAST BAND (Dark Obsidian SaaS Spotlight) -->
      <div
        data-reveal
        data-reveal-delay="2"
        class="relative overflow-hidden rounded-[22px] bg-[#0B0C10] text-white border border-white/10 p-6 sm:p-8 lg:p-10 shadow-[0_28px_60px_-24px_rgba(9,10,13,0.55)]"
      >
        <div
          class="site-grid-dark absolute inset-0 opacity-45 pointer-events-none"
          aria-hidden="true"
        />
        <div
          class="absolute -top-24 -right-24 w-72 h-72 rounded-full bg-[var(--color-accent)]/16 blur-3xl pointer-events-none"
          aria-hidden="true"
        />

        <div class="relative z-10 space-y-8">
          <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-4 border-b border-white/10 pb-6">
            <div class="space-y-2 max-w-2xl">
              <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent-bright)]">
                Features &amp; Benefits
              </p>
              <h3 class="site-display-lg text-white">
                Built to protect margins, speed up service, and stay online when Wi-Fi is all you have.
              </h3>
            </div>
            <p class="text-sm text-white/70 max-w-[38ch] leading-relaxed">
              Every operational guardrail is engineered for real Philippine dining-room pressure —
              from lunch rush peaks to end-of-shift cash counts.
            </p>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 sm:gap-5">
            <div
              v-for="benefit in keyBenefits"
              :key="benefit.title"
              class="rounded-[14px] bg-white/[0.04] hover:bg-white/[0.07] border border-white/10 hover:border-white/20 p-5 space-y-3 transition-all duration-200"
            >
              <div class="flex items-center justify-between gap-2">
                <span
                  class="w-9 h-9 rounded-[10px] bg-[var(--color-accent)]/18 border border-[var(--color-accent-bright)]/30 text-[var(--color-accent-bright)] inline-flex items-center justify-center"
                >
                  <BaseIcon :name="benefit.icon" :size="17" />
                </span>
                <span class="font-mono text-xs font-bold text-[var(--color-accent-bright)]">
                  {{ benefit.metric }}
                </span>
              </div>
              <div class="space-y-1">
                <h4 class="font-display text-[15px] font-bold text-white">
                  {{ benefit.title }}
                </h4>
                <p class="text-xs sm:text-[13px] text-white/70 leading-relaxed">
                  {{ benefit.detail }}
                </p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

interface ServiceStep {
  step: string
  icon: 'table' | 'credit-card' | 'cooking' | 'cloche'
  place: string
  title: string
  detail: string
  handoff: string
  relatedTags: string[]
}

const serviceSteps: ServiceStep[] = [
  {
    step: '01',
    icon: 'table',
    place: 'Floor & Counter',
    title: 'Take dine-in or takeout orders',
    detail:
      'Tap an open table or start a takeout bag, choose dishes from live availability, and add notes like less spicy or no ice.',
    handoff: 'Draft Order',
    relatedTags: ['Tables', 'Menu'],
  },
  {
    step: '02',
    icon: 'credit-card',
    place: 'Checkout Desk',
    title: 'Verify bills & collect payment',
    detail:
      'Apply Senior Citizen, PWD, or store discounts in one tap, accept Cash, GCash, or Card (even split bills), and print a guest receipt.',
    handoff: 'Payment Confirmed',
    relatedTags: ['Discounts', 'Payments'],
  },
  {
    step: '03',
    icon: 'cooking',
    place: 'Kitchen Screen',
    title: 'Prepare paid orders in sequence',
    detail:
      'Confirmed orders appear on the kitchen board oldest-first with clear dish counts and prep notes — without any price clutter.',
    handoff: 'Kitchen Queue',
    relatedTags: ['Kitchen'],
  },
  {
    step: '04',
    icon: 'cloche',
    place: 'Service & Close',
    title: 'Serve hot & review daily totals',
    detail:
      'Servers spot ready dishes for pickup, clear tables when guests finish, and owners see daily earnings by payment method.',
    handoff: 'Served & Closed',
    relatedTags: ['Reports', 'Tables'],
  },
]

const selectedServiceStep = ref<string | null>(null)

const activeServiceStepObj = computed(
  () => serviceSteps.find((s) => s.step === selectedServiceStep.value) ?? null,
)

const activeStepProgressWidth = computed(() => {
  if (!selectedServiceStep.value) return '100%'
  const index = serviceSteps.findIndex((s) => s.step === selectedServiceStep.value)
  if (index <= 0) return '15%'
  return `${Math.min(100, Math.round((index / (serviceSteps.length - 1)) * 100))}%`
})

const toggleServiceStep = (step: string) => {
  selectedServiceStep.value = selectedServiceStep.value === step ? null : step
}

const isFeatureHighlighted = (tag: string): boolean => {
  if (!activeServiceStepObj.value) return false
  return activeServiceStepObj.value.relatedTags.includes(tag)
}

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

const keyBenefits = [
  {
    icon: 'wifi',
    metric: '100% LAN',
    title: 'Zero Internet Downtime',
    detail:
      'Runs right on your local store network so rush-hour service never stalls if ISP internet drops.',
  },
  {
    icon: 'shield',
    metric: 'PAY FIRST',
    title: 'Stop Kitchen Waste',
    detail:
      'Cooks only see settled tickets, eliminating wasted ingredients from unpaid drafts or walk-outs.',
  },
  {
    icon: 'receipt',
    metric: '12% + 20%',
    title: 'Exact Centavo BIR Math',
    detail:
      'Automatic VAT-inclusive totals and VAT-exempt Senior Citizen & PWD discounts with zero manual calculator errors.',
  },
  {
    icon: 'printer',
    metric: '80MM READY',
    title: 'Thermal Receipts & Closeouts',
    detail:
      'Cleanly formatted counter receipts, Z-reading shift closeouts, and cash-drawer variance tracking built in.',
  },
]
</script>
