<template>
  <section
    id="guide"
    class="scroll-mt-20 py-16 sm:py-22 lg:py-24 bg-[var(--color-bg)]"
  >
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-16">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-12 items-start">
        <!-- Left Sticky Column: Heading + Reliability Guarantee Cards -->
        <div
          data-reveal
          class="lg:col-span-5 lg:sticky lg:top-24 space-y-6"
        >
          <div class="space-y-3">
            <div
              class="inline-flex items-center gap-2 px-3 py-1 rounded-[var(--radius-pill)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-2xs"
            >
              <BaseIcon name="book-open" :size="13" custom-class="text-[var(--color-accent)]" />
              <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-ink)]">
                Questions &amp; Answers
              </span>
            </div>
            <h2 class="site-display-xl text-[var(--color-ink)]">
              Made for steady service during rush hour.
            </h2>
            <p class="text-sm sm:text-[15px] text-[var(--color-muted)] leading-relaxed">
              Everything is kept straightforward so servers, cashiers, cooks, and managers spend
              time caring for guests instead of troubleshooting screens.
            </p>
          </div>

          <!-- 2x2 Store Guarantee Cards -->
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div
              v-for="item in reliabilitySummary"
              :key="item.label"
              class="rounded-[14px] bg-[var(--color-surface)] border border-[var(--color-line)] p-4 space-y-2 shadow-[0_1px_2px_rgba(12,13,18,0.03)]"
            >
              <div class="flex items-center gap-2">
                <span
                  class="w-7 h-7 rounded-[8px] bg-[var(--color-accent-subtle)] text-[var(--color-accent)] inline-flex items-center justify-center shrink-0"
                >
                  <BaseIcon :name="item.icon" :size="14" />
                </span>
                <span class="text-xs font-medium text-[var(--color-muted)] leading-tight">
                  {{ item.label }}
                </span>
              </div>
              <p class="text-sm font-bold text-[var(--color-ink)] leading-snug">
                {{ item.value }}
              </p>
            </div>
          </div>
        </div>

        <!-- Right Column: Modern SaaS FAQ Accordion -->
        <div
          data-reveal
          data-reveal-delay="1"
          class="lg:col-span-7"
        >
          <HomeAccordion :items="commonQuestions" />
        </div>
      </div>

      <!-- Pre-Footer Conversion Callout Card -->
      <div
        data-reveal
        data-reveal-delay="2"
        class="relative overflow-hidden rounded-[22px] bg-[var(--color-surface)] border border-[var(--color-line)] p-7 sm:p-10 lg:p-12 shadow-[0_24px_48px_-28px_rgba(12,13,18,0.14)]"
      >
        <div
          class="absolute -right-20 -bottom-24 w-80 h-80 rounded-full bg-[var(--color-accent)]/10 blur-3xl pointer-events-none"
          aria-hidden="true"
        />

        <div class="relative z-10 flex flex-col lg:flex-row lg:items-center justify-between gap-6">
          <div class="space-y-2 max-w-2xl">
            <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
              Ready for Service
            </p>
            <h2 class="site-display-xl text-[var(--color-ink)]">
              Open your station and run your next rush hour with calm precision.
            </h2>
            <p class="text-sm sm:text-[15px] text-[var(--color-muted)] leading-relaxed max-w-[56ch]">
              Sign in with your staff account to jump straight into Dining Tables, Counter Pay,
              Kitchen Board, or the Owner Dashboard.
            </p>
          </div>

          <div class="flex flex-wrap items-center gap-3 shrink-0">
            <router-link
              :to="authStore.isAuthenticated ? workspacePath : '/login'"
              class="site-btn-primary group min-h-[48px] px-6 rounded-[12px] text-white text-sm sm:text-[15px] font-semibold inline-flex items-center gap-2"
            >
              <span>{{ authStore.isAuthenticated ? `Open ${workspaceLabel}` : 'Staff Sign In' }}</span>
              <BaseIcon
                name="arrow-right"
                :size="16"
                custom-class="transition-transform duration-200 group-hover:translate-x-0.5"
              />
            </router-link>

            <a
              href="#functions"
              class="min-h-[48px] px-5 rounded-[12px] bg-[var(--color-bg)] hover:bg-[var(--color-surface-alt)] border border-[var(--color-line)] text-[var(--color-ink)] text-sm sm:text-[15px] font-semibold inline-flex items-center gap-1.5 transition-colors"
            >
              <span>Review Workflow</span>
            </a>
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
import HomeAccordion, { type AccordionItem } from './HomeAccordion.vue'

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

const reliabilitySummary = [
  { icon: 'clock', label: 'Live shift updates', value: 'Dining, counter & kitchen' },
  { icon: 'users', label: 'Separate staff views', value: 'Tailored per job role' },
  { icon: 'shield', label: 'Accidental double-taps', value: 'Blocked automatically' },
  { icon: 'printer', label: 'Customer receipts', value: 'Standard receipt printers' },
]

const commonQuestions: AccordionItem[] = [
  {
    id: 'faq-updates',
    question: 'How do dining tables, the counter, and the kitchen stay updated together?',
    answer:
      'As soon as a server saves an order or a cashier settles a bill, tables and the kitchen board update automatically so everyone sees the latest status without paper slips or shouting across the room.',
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
      'Selecting Senior Citizen or PWD automatically removes 12% VAT and applies the 20% discount to the order total (stores issuing BIR Sales Invoices or prorating shared group meals should verify final figures against their accredited tax invoice). Guests can also split a bill across Cash, GCash, and Card with confirmation reference numbers logged for each leg.',
  },
  {
    id: 'faq-extra-food',
    question: 'Can seated guests order extra drinks or dishes after already paying?',
    answer:
      'Yes. Staff can tap any seated table to start an Extra Food add-on order, collect payment for those added items, and send a fresh ticket to the kitchen without holding up dishes already cooking.',
  },
]
</script>
