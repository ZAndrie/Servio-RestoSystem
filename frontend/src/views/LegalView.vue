<template>
  <div class="min-h-[100dvh] flex flex-col bg-[var(--color-bg)] text-[var(--color-ink)]">
    <!-- Top Bar -->
    <header class="sticky top-0 z-40 bg-[var(--color-surface)]/95 backdrop-blur-md border-b border-[var(--color-line)]">
      <div class="max-w-4xl mx-auto px-4 sm:px-6 h-16 flex items-center justify-between gap-4">
        <router-link
          to="/"
          class="inline-flex items-center gap-2 rounded-[var(--radius-input)] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)]"
          aria-label="Servio home"
        >
          <ServioLogo size="sm" alt="Servio" />
        </router-link>

        <div class="flex items-center gap-2">
          <router-link
            to="/"
            class="min-h-[36px] px-3 rounded-[var(--radius-input)] text-xs sm:text-sm font-semibold text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] inline-flex items-center gap-1.5 transition-ui"
          >
            <BaseIcon name="arrow-left" :size="14" />
            <span>Back to home</span>
          </router-link>
          <router-link
            to="/login"
            class="min-h-[36px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-ink)] hover:bg-[#232630] text-white text-xs sm:text-sm font-semibold inline-flex items-center transition-ui"
          >
            Staff Sign In
          </router-link>
        </div>
      </div>
    </header>

    <main id="main-content" class="flex-1 max-w-4xl w-full mx-auto px-4 sm:px-6 py-8 sm:py-12 space-y-6">
      <!-- Page Heading & Section Tabs -->
      <div class="space-y-4 border-b border-[var(--color-line)] pb-5">
        <div class="space-y-1.5">
          <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
            Store Policies
          </p>
          <h1 class="font-display text-2xl sm:text-3xl font-bold text-[var(--color-ink)] tracking-tight">
            {{ activeSectionMeta.title }}
          </h1>
          <p class="text-sm text-[var(--color-muted)]">
            Applies to <strong class="text-[var(--color-ink)]">{{ businessName }}</strong> · Last updated December 2026
          </p>
        </div>

        <nav aria-label="Policy sections" class="flex flex-wrap items-center gap-2">
          <router-link
            v-for="tab in policyTabs"
            :key="tab.to"
            :to="tab.to"
            class="min-h-[36px] px-3.5 rounded-[var(--radius-input)] text-xs sm:text-sm font-semibold inline-flex items-center border transition-ui"
            :class="
              activePolicy === tab.key
                ? 'bg-[var(--color-ink)] text-white border-[var(--color-ink)]'
                : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
            "
          >
            {{ tab.label }}
          </router-link>
        </nav>
      </div>

      <!-- 1. PRIVACY POLICY -->
      <article
        v-if="activePolicy === 'privacy'"
        class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] p-6 sm:p-8 space-y-6 text-sm sm:text-[15px] leading-relaxed text-[var(--color-ink)]"
      >
        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">1. What Information We Collect</h2>
          <p class="text-[var(--color-muted)]">
            In line with the Philippine Data Privacy Act (RA 10173), {{ businessName }} only collects the basic details needed to take orders, serve guests, and manage daily shifts:
          </p>
          <ul class="list-disc pl-5 space-y-1.5 text-[var(--color-muted)]">
            <li><strong class="text-[var(--color-ink)]">Staff accounts:</strong> Full name, work email address, protected password, job role, and assigned branch.</li>
            <li><strong class="text-[var(--color-ink)]">Guest orders:</strong> Table number or optional guest name, ordered food and drinks, special kitchen notes (such as allergies or preferences), and payment reference numbers for GCash or card payments. We never ask for or store credit card numbers, security codes, or guest birthdates.</li>
            <li><strong class="text-[var(--color-ink)]">Daily store records:</strong> Order times, shift cash counts, and manager-approved refund or cancellation notes.</li>
          </ul>
        </section>

        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">2. Cookies &amp; Saved Preferences</h2>
          <p class="text-[var(--color-muted)]">
            We do <strong class="text-[var(--color-ink)]">not</strong> use advertising cookies or third-party tracking tools. Your device only remembers essential preferences needed for daily service:
          </p>
          <ul class="list-disc pl-5 space-y-1.5 text-[var(--color-muted)]">
            <li>Keeping staff members signed in during their shift.</li>
            <li>Remembering the selected branch for multi-branch owners and managers.</li>
            <li>Keeping an unfinished order on screen while switching tabs.</li>
            <li>Saving local kitchen alert sound and counter receipt printer settings.</li>
          </ul>
        </section>

        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">3. Protecting &amp; Keeping Records</h2>
          <p class="text-[var(--color-muted)]">
            Store records are kept on protected cloud services using secure connections. When a staff member leaves, their account is turned off rather than deleted so past sales and shift records stay accurate. Staff can sign out of all devices anytime from <strong class="text-[var(--color-ink)]">Account &amp; Active Devices</strong>, or contact the Store Owner to update their account details.
          </p>
        </section>
      </article>

      <!-- 2. TERMS OF SERVICE -->
      <article
        v-else-if="activePolicy === 'terms'"
        class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] p-6 sm:p-8 space-y-6 text-sm sm:text-[15px] leading-relaxed text-[var(--color-ink)]"
      >
        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">1. Authorized Staff Use</h2>
          <p class="text-[var(--color-muted)]">
            Servio workspaces (Floor Tables, Take Order, Pay Bill, Kitchen Board, and Management pages) are only for authorized team members of {{ businessName }}. Staff should keep passwords private, set a personal password on first sign-in, and sign out when stepping away from a shared tablet or counter screen.
          </p>
        </section>

        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">2. Customer Order Slips &amp; Tax Invoices</h2>
          <p class="text-[var(--color-muted)]">
            Slips printed from Servio are customer order copies and internal store records—they are <strong class="text-[var(--color-ink)]">not official BIR Sales Invoices</strong> unless the restaurant has registered this system with the Bureau of Internal Revenue (BIR). Stores should continue issuing their registered BIR Sales Invoice and checking Senior Citizen / PWD ID cards alongside Servio.
          </p>
        </section>

        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">3. Payments</h2>
          <p class="text-[var(--color-muted)]">
            Servio helps staff record Cash, GCash, Card, and split payments for daily cash counts. Servio does not hold funds or directly process bank or wallet transfers—GCash and card payments are processed by their own payment providers.
          </p>
        </section>
      </article>

      <!-- 3. REFUND & CANCELLATION POLICY -->
      <article
        v-else
        class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] p-6 sm:p-8 space-y-6 text-sm sm:text-[15px] leading-relaxed text-[var(--color-ink)]"
      >
        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">1. Pay-First Ordering</h2>
          <p class="text-[var(--color-muted)]">
            {{ businessName }} collects payment at the counter before sending orders to the kitchen. Unpaid orders can be changed or cancelled at the counter anytime before payment is settled.
          </p>
        </section>

        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">2. Refunds &amp; Order Corrections</h2>
          <p class="text-[var(--color-muted)]">
            In line with Philippine consumer protection rules, guests are entitled to a replacement or refund for wrong, missing, or unsatisfactory food items, or billing errors:
          </p>
          <ul class="list-disc pl-5 space-y-1.5 text-[var(--color-muted)]">
            <li><strong class="text-[var(--color-ink)]">Manager approval:</strong> Paid refunds and post-payment cancellations are handled by the Store Owner or on-duty Manager with a clear reason noted on the order.</li>
            <li><strong class="text-[var(--color-ink)]">How refunds are returned:</strong> Cash payments are refunded at the counter; GCash or card refunds are returned through the original payment method or a mutually agreed counter settlement.</li>
            <li><strong class="text-[var(--color-ink)]">Order slip:</strong> Please present your order slip or reference number at the counter so our team can assist you right away.</li>
          </ul>
        </section>
      </article>

      <!-- Configured Business Contact Card -->
      <section class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-sm">
        <div class="space-y-0.5">
          <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
            Store Contact
          </p>
          <p class="font-semibold text-[var(--color-ink)]">{{ businessName }}</p>
          <p class="text-xs sm:text-sm text-[var(--color-muted)]">
            {{ businessDetailsLine }}
          </p>
        </div>
        <router-link
          to="/"
          class="min-h-[38px] px-4 rounded-[var(--radius-input)] border border-[var(--color-line)] bg-[var(--color-bg)] hover:bg-[var(--color-surface-alt)] text-xs sm:text-sm font-semibold text-[var(--color-ink)] inline-flex items-center justify-center shrink-0 transition-ui"
        >
          Return to Servio
        </router-link>
      </section>
    </main>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useSettingsStore } from '@/stores/settings'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import ServioLogo from '@/components/icons/ServioLogo.vue'

type PolicyKey = 'privacy' | 'terms' | 'refund'

const route = useRoute()
const settingsStore = useSettingsStore()

const policyTabs: { key: PolicyKey; label: string; to: string; title: string }[] = [
  { key: 'privacy', label: 'Privacy Policy', to: '/privacy', title: 'Privacy Policy' },
  { key: 'terms', label: 'Terms of Service', to: '/terms', title: 'Terms of Service' },
  { key: 'refund', label: 'Refund Policy', to: '/refund-policy', title: 'Refund Policy' },
]

const activePolicy = computed<PolicyKey>(() => {
  if (route.path === '/terms') return 'terms'
  if (route.path === '/refund-policy') return 'refund'
  return 'privacy'
})

const activeSectionMeta = computed(
  () => policyTabs.find((t) => t.key === activePolicy.value) ?? policyTabs[0]!,
)

const businessName = computed(
  () => settingsStore.settings.restaurant_name?.trim() || 'Servio Restaurant System',
)

const businessDetailsLine = computed(() => {
  const parts = [
    settingsStore.settings.branch_address?.trim(),
    settingsStore.settings.contact_phone?.trim(),
  ].filter(Boolean)
  if (parts.length > 0) return parts.join(' · ')
  return 'Philippines · For questions about your order or privacy, please speak with the store counter or Store Owner.'
})
</script>
