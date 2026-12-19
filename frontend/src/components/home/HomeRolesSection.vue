<template>
  <section
    id="roles"
    class="scroll-mt-20 py-16 sm:py-22 lg:py-24 bg-[var(--color-surface)] border-b border-[var(--color-line)]"
  >
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-9">
      <!-- Header + Segmented Role Tab Bar -->
      <div
        data-reveal
        class="flex flex-col lg:flex-row lg:items-end justify-between gap-6"
      >
        <div class="space-y-2.5 max-w-2xl">
          <div
            class="inline-flex items-center gap-2 px-3 py-1 rounded-[var(--radius-pill)] bg-[var(--color-accent-subtle)] border border-[var(--color-accent)]/20"
          >
            <BaseIcon name="users" :size="13" custom-class="text-[var(--color-accent)]" />
            <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
              Staff Guide
            </span>
          </div>
          <h2 class="site-display-xl text-[var(--color-ink)]">
            Clear tools built for everyone on shift.
          </h2>
        </div>

        <div
          role="tablist"
          aria-label="Staff role stations"
          class="inline-flex flex-wrap p-1.5 rounded-[14px] bg-[var(--color-bg)] border border-[var(--color-line)] gap-1 self-start lg:self-auto shadow-[inset_0_1px_2px_rgba(12,13,18,0.04)]"
        >
          <button
            v-for="station in roleWorkspaces"
            :key="station.id"
            type="button"
            role="tab"
            :id="`role-tab-${station.id}`"
            :aria-selected="activeRoleId === station.id"
            :aria-controls="`role-panel-${station.id}`"
            class="min-h-[40px] px-3.5 sm:px-4 rounded-[10px] text-sm font-semibold inline-flex items-center gap-2 transition-all duration-200 cursor-pointer"
            :class="
              activeRoleId === station.id
                ? 'bg-[var(--color-ink)] text-white shadow-[0_6px_16px_-6px_rgba(12,13,18,0.45)]'
                : 'text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface)]/80'
            "
            @click="activeRoleId = station.id"
          >
            <BaseIcon
              :name="station.icon"
              :size="15"
              :custom-class="
                activeRoleId === station.id
                  ? 'text-[var(--color-accent-bright)]'
                  : 'text-[var(--color-muted)]'
              "
            />
            <span>{{ station.tabLabel }}</span>
          </button>
        </div>
      </div>

      <!-- Interactive Role Station Card (Light Tasks Left + Dark Obsidian Guardrails Right) -->
      <div
        data-reveal
        data-reveal-delay="1"
        class="rounded-[22px] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[0_24px_48px_-28px_rgba(12,13,18,0.16)] overflow-hidden"
      >
        <Transition name="station-fade" mode="out-in">
          <div
            :key="activeRole.id"
            :id="`role-panel-${activeRole.id}`"
            role="tabpanel"
            :aria-labelledby="`role-tab-${activeRole.id}`"
            class="grid grid-cols-1 lg:grid-cols-12"
          >
            <!-- Left: Daily Hospitality Tasks -->
            <div class="lg:col-span-7 p-6 sm:p-8 lg:p-10 space-y-6">
              <div class="flex flex-wrap items-center gap-2.5">
                <span
                  class="inline-flex items-center gap-1.5 px-3 py-1 rounded-[var(--radius-pill)] bg-[var(--color-accent-subtle)] border border-[var(--color-accent)]/20 text-[var(--color-accent)] text-xs font-bold"
                >
                  <BaseIcon :name="activeRole.icon" :size="13" />
                  <span>{{ activeRole.areaLabel }}</span>
                </span>
                <span class="text-xs font-medium text-[var(--color-muted)]">
                  {{ activeRole.deviceNote }}
                </span>
              </div>

              <div class="space-y-2.5">
                <h3 class="site-display-lg text-[var(--color-ink)]">
                  {{ activeRole.headline }}
                </h3>
                <p class="text-sm sm:text-[15px] text-[var(--color-muted)] leading-relaxed max-w-[58ch]">
                  {{ activeRole.summary }}
                </p>
              </div>

              <div class="space-y-3 pt-1">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
                  What They Handle On Shift
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                  <div
                    v-for="(task, index) in activeRole.tasks"
                    :key="task.title"
                    class="rounded-[14px] bg-[var(--color-bg)] border border-[var(--color-line)] hover:border-[var(--color-accent)]/35 p-4 space-y-1.5 transition-colors duration-200"
                  >
                    <div class="flex items-center gap-2">
                      <span
                        class="font-mono text-[11px] font-bold text-[var(--color-accent)] bg-[var(--color-accent-subtle)] px-1.5 py-0.5 rounded-[5px]"
                      >
                        0{{ index + 1 }}
                      </span>
                      <p class="text-sm font-bold text-[var(--color-ink)]">{{ task.title }}</p>
                    </div>
                    <p class="text-xs sm:text-[13px] text-[var(--color-muted)] leading-relaxed">
                      {{ task.detail }}
                    </p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Right: Dark Obsidian Guardrails, Busy-Shift Wins & Direct Shift Entry -->
            <div
              class="lg:col-span-5 relative bg-[#0B0C10] text-white border-t lg:border-t-0 lg:border-l border-white/10 p-6 sm:p-8 lg:p-9 flex flex-col justify-between gap-6 overflow-hidden"
            >
              <div
                class="site-grid-dark absolute inset-0 opacity-35 pointer-events-none"
                aria-hidden="true"
              />

              <div class="relative z-10 space-y-6">
                <!-- Built-in Protections -->
                <div class="space-y-3.5">
                  <div class="flex items-center justify-between border-b border-white/12 pb-3">
                    <h4 class="inline-flex items-center gap-2 text-sm font-bold text-white">
                      <BaseIcon
                        name="shield"
                        :size="15"
                        custom-class="text-[var(--color-accent-bright)]"
                      />
                      <span>Helpful Protections</span>
                    </h4>
                    <span class="text-[11px] font-semibold uppercase tracking-wider text-white/55">
                      Built-in safety
                    </span>
                  </div>

                  <dl class="divide-y divide-white/10 text-sm">
                    <div
                      v-for="rule in activeRole.protections"
                      :key="rule.label"
                      class="py-2.5 flex items-start justify-between gap-4"
                    >
                      <dt class="text-white/65 text-xs sm:text-[13px]">{{ rule.label }}</dt>
                      <dd class="text-xs sm:text-[13px] font-semibold text-right text-white">
                        {{ rule.value }}
                      </dd>
                    </div>
                  </dl>
                </div>

                <!-- Busy-Hour Team Benefits -->
                <div
                  class="rounded-[14px] bg-white/[0.05] border border-white/10 p-4 space-y-3"
                >
                  <div class="flex items-center justify-between gap-2">
                    <p class="text-xs font-bold text-white">
                      On a busy shift, this gives your team:
                    </p>
                    <span
                      class="text-[11px] font-semibold text-[var(--color-accent-bright)] shrink-0"
                    >
                      {{ activeRole.deviceBadge }}
                    </span>
                  </div>

                  <ul class="space-y-2 pt-2.5 border-t border-white/10 text-xs">
                    <li
                      v-for="benefit in activeRole.benefits"
                      :key="benefit"
                      class="flex items-start gap-2.5"
                    >
                      <BaseIcon
                        name="check"
                        :size="14"
                        custom-class="text-[var(--color-accent-bright)] shrink-0 mt-0.5"
                      />
                      <span class="text-white/85 leading-relaxed">{{ benefit }}</span>
                    </li>
                  </ul>
                </div>
              </div>

              <!-- Shift Entry CTA -->
              <div
                class="relative z-10 rounded-[14px] bg-white/[0.07] border border-white/15 p-4 flex flex-col sm:flex-row sm:items-center justify-between gap-3.5"
              >
                <div class="min-w-0">
                  <p class="text-xs font-bold text-white">Ready to start a shift?</p>
                  <p class="text-xs text-white/70">
                    Sign in to open the {{ activeRole.tabLabel }} view.
                  </p>
                </div>
                <router-link
                  :to="authStore.isAuthenticated ? workspacePath : '/login'"
                  class="site-btn-primary group min-h-[42px] px-4 rounded-[10px] text-white text-xs font-semibold inline-flex items-center justify-center gap-1.5 shrink-0"
                >
                  <span>
                    {{ authStore.isAuthenticated ? `Open ${workspaceLabel}` : 'Open Shift Login' }}
                  </span>
                  <BaseIcon
                    name="arrow-right"
                    :size="14"
                    custom-class="transition-transform duration-200 group-hover:translate-x-0.5"
                  />
                </router-link>
              </div>
            </div>
          </div>
        </Transition>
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

interface RoleWorkspace {
  id: 'hostess' | 'cashier' | 'kitchen' | 'admin'
  icon: 'table' | 'credit-card' | 'cooking' | 'bar-chart'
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
    icon: 'table',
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
    icon: 'credit-card',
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
    icon: 'cooking',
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
        detail: 'Only orders with completed payment reach the screen — zero wasted prep on drafts.',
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
    icon: 'bar-chart',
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
</script>
