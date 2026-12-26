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
            Legal &amp; Store Policies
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

      <!-- 1. PRIVACY & BROWSER STORAGE POLICY -->
      <article
        v-if="activePolicy === 'privacy'"
        class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] p-6 sm:p-8 space-y-6 text-sm sm:text-[15px] leading-relaxed text-[var(--color-ink)]"
      >
        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">1. Data We Collect (Data Minimization)</h2>
          <p class="text-[var(--color-muted)]">
            In line with the Philippine Data Privacy Act of 2012 (Republic Act No. 10173), {{ businessName }} collects only the minimum operational information required to run restaurant service and shift accountability:
          </p>
          <ul class="list-disc pl-5 space-y-1.5 text-[var(--color-muted)]">
            <li><strong class="text-[var(--color-ink)]">Staff accounts:</strong> Full name, work email address, encrypted password hash, assigned job role, branch assignment, and active shift tokens.</li>
            <li><strong class="text-[var(--color-ink)]">Guest orders:</strong> Optional guest name or table number, ordered dishes, special dietary/kitchen notes, and payment confirmation reference numbers (such as external GCash or card terminal approval references). Servio does <strong class="text-[var(--color-ink)]">not</strong> collect or store full credit/debit card numbers, CVVs, or guest birthdates.</li>
            <li><strong class="text-[var(--color-ink)]">Audit &amp; security records:</strong> Order status timestamps, manager-approved refund/cancellation notes, shift cash closeouts, and sign-in/role-change logs.</li>
          </ul>
        </section>

        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">2. Cookies &amp; Browser Storage</h2>
          <p class="text-[var(--color-muted)]">
            Servio does <strong class="text-[var(--color-ink)]">not</strong> load advertising trackers, third-party analytics scripts, or cross-site marketing cookies. Only strictly necessary browser storage is used on staff terminals:
          </p>
          <div class="overflow-x-auto rounded-[var(--radius-input)] border border-[var(--color-line)]">
            <table class="w-full text-left text-xs sm:text-sm">
              <thead class="bg-[var(--color-bg)] border-b border-[var(--color-line)] text-[var(--color-muted)]">
                <tr>
                  <th class="py-2.5 px-3.5 font-semibold">Storage Key</th>
                  <th class="py-2.5 px-3.5 font-semibold">Location</th>
                  <th class="py-2.5 px-3.5 font-semibold">Purpose</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-[var(--color-line)] text-[var(--color-muted)]">
                <tr>
                  <td class="py-2 px-3.5 font-mono text-[var(--color-ink)]">servio_token, servio_user, servio_expires_at</td>
                  <td class="py-2 px-3.5">localStorage</td>
                  <td class="py-2 px-3.5">Keeps authenticated staff signed in and enforces session expiry (staff emails are stripped from browser storage).</td>
                </tr>
                <tr>
                  <td class="py-2 px-3.5 font-mono text-[var(--color-ink)]">servio_active_branch</td>
                  <td class="py-2 px-3.5">localStorage</td>
                  <td class="py-2 px-3.5">Remembers selected branch view for multi-branch owners and managers.</td>
                </tr>
                <tr>
                  <td class="py-2 px-3.5 font-mono text-[var(--color-ink)]">servio_kds_sound_muted, servio_thermal_transport</td>
                  <td class="py-2 px-3.5">localStorage</td>
                  <td class="py-2 px-3.5">Saves local kitchen chime mute preference and 80 mm printer connection preference.</td>
                </tr>
                <tr>
                  <td class="py-2 px-3.5 font-mono text-[var(--color-ink)]">servio_cart, servio_settings_cache</td>
                  <td class="py-2 px-3.5">sessionStorage</td>
                  <td class="py-2 px-3.5">Preserves the active draft order and store settings within the current browser tab only.</td>
                </tr>
              </tbody>
            </table>
          </div>
        </section>

        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">3. Cloud Hosting, Retention &amp; Your Rights</h2>
          <p class="text-[var(--color-muted)]">
            Application hosting and database infrastructure may run on cloud providers (such as Vercel, Microsoft Azure, and Neon PostgreSQL) with TLS encryption in transit. Staff accounts tied to historical orders are deactivated rather than permanently erased so sales, tax, and audit trails remain intact under applicable accounting and tax record-keeping duties. Staff members may request profile corrections, password resets, or session revocation (via <strong class="text-[var(--color-ink)]">Account &amp; Active Devices</strong> or by contacting the Store Owner).
          </p>
        </section>
      </article>

      <!-- 2. TERMS OF SERVICE -->
      <article
        v-else-if="activePolicy === 'terms'"
        class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] p-6 sm:p-8 space-y-6 text-sm sm:text-[15px] leading-relaxed text-[var(--color-ink)]"
      >
        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">1. Authorized Staff Access</h2>
          <p class="text-[var(--color-muted)]">
            Servio workspaces (Floor Tables, Take Order, Pay Bill, Kitchen Board, and Admin reports) are strictly for authorized staff of {{ businessName }}. Staff must keep sign-in credentials confidential, change temporary passwords on first sign-in, and sign out or revoke sessions when leaving a shared tablet unattended.
          </p>
        </section>

        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">2. Operational Slips &amp; Philippine Tax Compliance</h2>
          <p class="text-[var(--color-muted)]">
            Order slips and summaries printed by Servio are internal restaurant order records and customer copies—they are <strong class="text-[var(--color-ink)]">not BIR-accredited Official Receipts or Sales Invoices</strong> unless the operating restaurant has obtained formal Bureau of Internal Revenue (BIR) Permit to Use (PTU) / POS accreditation. Stores must issue their registered BIR Sales Invoice and verify Senior Citizen (RA 9994) / PWD (RA 10754) ID documentation and group proration rules alongside Servio.
          </p>
        </section>

        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">3. External Payment Channels</h2>
          <p class="text-[var(--color-muted)]">
            Servio records payment methods (Cash, GCash, Card, and split tenders) and optional external reference numbers for shift reconciliation. Servio does not directly hold funds, process bank settlements, or operate as a payment gateway; GCash and card terminals are operated by their respective licensed providers.
          </p>
        </section>
      </article>

      <!-- 3. REFUND & CANCELLATION POLICY -->
      <article
        v-else
        class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] p-6 sm:p-8 space-y-6 text-sm sm:text-[15px] leading-relaxed text-[var(--color-ink)]"
      >
        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">1. Pay-First, Dine-After Orders</h2>
          <p class="text-[var(--color-muted)]">
            {{ businessName }} follows a Pay-First workflow: orders are confirmed and sent to the kitchen once payment is settled at the counter. Unpaid orders may be modified or cancelled at the counter anytime before payment is collected.
          </p>
        </section>

        <section class="space-y-2">
          <h2 class="font-display text-lg font-bold">2. Refunds, Corrections &amp; Consumer Rights</h2>
          <p class="text-[var(--color-muted)]">
            In compliance with the Philippine Consumer Act (RA 7394) and DTI guidelines, guests remain entitled to a replacement or refund for wrong, missing, spoiled, or defective food items, or verified billing errors:
          </p>
          <ul class="list-disc pl-5 space-y-1.5 text-[var(--color-muted)]">
            <li><strong class="text-[var(--color-ink)]">Manager verification:</strong> Paid refunds and post-payment cancellations are processed by an on-duty Store Owner or Manager with a logged reason for transparency.</li>
            <li><strong class="text-[var(--color-ink)]">Method of refund:</strong> Cash payments are refunded at the counter; GCash or card refunds follow the original payment channel or store-agreed settlement with reference notes logged on the updated order slip.</li>
            <li><strong class="text-[var(--color-ink)]">Order slip:</strong> Please present your Order Reference Number (<span class="font-mono text-[var(--color-ink)]">ORD-#</span>) or customer order slip at the counter so staff can locate your transaction immediately.</li>
          </ul>
        </section>
      </article>

      <!-- Configured Business Contact Card -->
      <section class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] p-5 flex flex-col sm:flex-row sm:items-center justify-between gap-4 text-sm">
        <div class="space-y-0.5">
          <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
            Store &amp; Privacy Contact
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
  { key: 'privacy', label: 'Privacy & Storage', to: '/privacy', title: 'Privacy & Browser Storage Policy' },
  { key: 'terms', label: 'Terms of Service', to: '/terms', title: 'Terms of Service' },
  { key: 'refund', label: 'Refund Policy', to: '/refund-policy', title: 'Refund & Cancellation Policy' },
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
  return 'Philippines · Contact your store counter or Store Owner via Store Settings for privacy or order inquiries.'
})
</script>
