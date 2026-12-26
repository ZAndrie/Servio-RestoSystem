<template>
  <main class="min-h-[100dvh] grid grid-cols-1 lg:grid-cols-12 bg-[var(--color-bg)]">
    <!-- Left Restaurant Interior Showcase (Desktop 50/50 Split, full-height sticky) -->
    <aside class="hidden lg:flex lg:col-span-6 lg:sticky lg:top-0 lg:h-[100dvh] flex-col justify-between bg-[#0C0D0F] text-white border-r border-[var(--color-line)] p-6 xl:p-10 2xl:p-14 relative overflow-hidden">
      <!-- Self-Hosted Dining Room Photo Focused on Warm Bar & Dining Lounge -->
      <img
        src="/dining-room-bg.jpg"
        alt=""
        aria-hidden="true"
        class="absolute inset-0 w-full h-full object-cover object-[36%_45%] select-none pointer-events-none"
        loading="eager"
        decoding="async"
      />
      <div
        class="absolute inset-0 pointer-events-none"
        aria-hidden="true"
        style="background: linear-gradient(180deg, rgba(12, 13, 15, 0.56) 0%, rgba(12, 13, 15, 0.30) 45%, rgba(12, 13, 15, 0.88) 100%);"
      />

      <div class="relative z-10 flex items-center justify-between gap-4">
        <router-link to="/" aria-label="Servio home" class="inline-flex items-center">
          <ServioLogo dark size="md" alt="Servio" />
        </router-link>
        <span class="inline-flex items-center gap-2 px-3 py-1 rounded-[var(--radius-pill)] bg-black/45 backdrop-blur-md border border-white/15 text-xs font-semibold text-white">
          <span class="w-1.5 h-1.5 rounded-full bg-[var(--color-accent-bright)]" aria-hidden="true" />
          <span>Open for Service</span>
        </span>
      </div>

      <div class="relative z-10 space-y-4 mt-auto pt-4 xl:pt-8">
        <div class="space-y-2">
          <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent-bright)]">
            Welcome to Servio
          </p>
          <h2 class="font-display text-[1.75rem] xl:text-[2.15rem] font-bold text-white leading-tight tracking-tight max-w-[19ch]">
            Every table, bill, and kitchen order working together.
          </h2>
          <p class="text-sm text-white/85 leading-relaxed max-w-[44ch]">
            Sign in to welcome guests, take orders, settle bills at the counter, keep dishes moving in the kitchen, or review daily sales.
          </p>
        </div>

        <dl class="pt-4 border-t border-white/15 grid grid-cols-2 sm:grid-cols-4 gap-3">
          <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-accent-bright)]">Server</dt>
            <dd class="mt-0.5 text-xs font-semibold text-white">Tables &amp; Orders</dd>
          </div>
          <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-accent-bright)]">Cashier</dt>
            <dd class="mt-0.5 text-xs font-semibold text-white">Bills &amp; Receipts</dd>
          </div>
          <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-accent-bright)]">Kitchen</dt>
            <dd class="mt-0.5 text-xs font-semibold text-white">Cooking Board</dd>
          </div>
          <div>
            <dt class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-accent-bright)]">Owner</dt>
            <dd class="mt-0.5 text-xs font-semibold text-white">Managers &amp; Sales</dd>
          </div>
        </dl>
      </div>
    </aside>

    <!-- Right Full-Span Studio White Auth Panel (No cramped floating box or dead margins) -->
    <div class="lg:col-span-6 min-h-[100dvh] lg:h-[100dvh] lg:overflow-y-auto flex flex-col justify-between bg-[var(--color-surface)] lg:border-l border-[var(--color-line)] px-4 py-2.5 sm:px-8 sm:py-3 lg:px-10 xl:px-14 2xl:px-20 safe-pb">
      <!-- Top Bar Anchoring Full Column Width -->
      <header class="w-full flex items-center justify-between gap-3 pb-2 border-b border-[var(--color-line)] shrink-0">
        <router-link
          to="/"
          class="min-h-[32px] -ml-2 px-2.5 inline-flex items-center gap-1.5 rounded-[var(--radius-input)] text-sm font-medium text-[var(--color-muted)] hover:text-[var(--color-accent)] hover:bg-[var(--color-accent-subtle)]/70 transition-ui"
        >
          <BaseIcon name="arrow-left" :size="15" />
          <span>Back to home</span>
        </router-link>

        <div class="flex items-center gap-2 shrink-0">
          <ServioLogo size="sm" alt="Servio" />
          <span class="hidden sm:inline-flex items-center px-2 py-0.5 rounded-[var(--radius-pill)] bg-[var(--color-bg)] border border-[var(--color-line)] text-[11px] font-medium text-[var(--color-muted)]">
            Staff Sign In
          </span>
        </div>
      </header>

      <!-- Dynamically Bounded Centered Auth Form (Fluid on small screens, cleanly balanced on wide monitors) -->
      <section
        class="w-full max-w-[460px] 2xl:max-w-[500px] mx-auto my-auto py-2 space-y-2.5"
        :aria-labelledby="headingId"
      >
        <slot />
      </section>

      <!-- Bottom Station Help & Legal Anchor -->
      <footer class="w-full pt-2 border-t border-[var(--color-line)] flex flex-wrap items-center justify-between gap-2 text-xs text-[var(--color-muted)] shrink-0">
        <span>Need an account? Ask your Store Owner or Manager.</span>
        <nav aria-label="Legal links" class="inline-flex items-center gap-2 font-medium">
          <router-link to="/privacy" class="hover:text-[var(--color-ink)] hover:underline">
            Privacy
          </router-link>
          <span class="text-[var(--color-line-strong)]" aria-hidden="true">·</span>
          <router-link to="/terms" class="hover:text-[var(--color-ink)] hover:underline">
            Terms
          </router-link>
          <span class="text-[var(--color-line-strong)]" aria-hidden="true">·</span>
          <router-link to="/refund-policy" class="hover:text-[var(--color-ink)] hover:underline">
            Refunds
          </router-link>
        </nav>
      </footer>
    </div>
  </main>
</template>

<script setup lang="ts">
import BaseIcon from '@/components/icons/BaseIcon.vue'
import ServioLogo from '@/components/icons/ServioLogo.vue'

withDefaults(
  defineProps<{
    headingId?: string
  }>(),
  {
    headingId: 'auth-heading',
  },
)
</script>
