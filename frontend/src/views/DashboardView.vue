<template>
  <main class="servio-page servio-stack">
    <!-- Compact Architectural Header -->
    <header class="border-b border-[var(--color-line)] pb-3.5 flex flex-col md:flex-row md:items-center justify-between gap-3">
      <div class="space-y-0.5 min-w-0 md:shrink-0">
        <div class="flex items-center gap-2">
          <h1 class="servio-page-title text-[var(--color-ink)]">
            {{ isReportRoute ? 'Sales Report' : greeting }}
          </h1>
          <span
            v-if="!isReportRoute"
            class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-[var(--color-accent-subtle)] text-[11px] font-semibold text-[var(--color-accent)]"
          >
            <span class="w-1.5 h-1.5 rounded-full bg-[var(--color-accent)] animate-pulse" aria-hidden="true" />
            Live
          </span>
        </div>
        <p class="text-sm text-[var(--color-muted)]">
          {{
            isReportRoute
              ? 'Completed sales, discounts, refunds, busy hours, and staff summary'
              : `${todayLabel} · Daily sales, tables, and kitchen orders`
          }}
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2 md:justify-end no-print">
        <div
          v-if="branchStore.canSwitchBranches && branchStore.hasMultipleBranches"
          class="flex items-center gap-1.5"
        >
          <label for="dashboard-branch-filter" class="sr-only">Filter branch</label>
          <select
            id="dashboard-branch-filter"
            :value="String(branchStore.selectedScope)"
            aria-label="Filter dashboard branch"
            class="min-h-[34px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-xs sm:text-sm font-semibold text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none cursor-pointer"
            @change="onHeaderBranchChange"
          >
            <option value="all">All Branches</option>
            <option v-for="b in branchStore.branches" :key="b.id" :value="String(b.id)">
              {{ b.name }} ({{ b.code }})
            </option>
          </select>
        </div>
        <BaseButton
          variant="subtle"
          size="sm"
          icon="refresh"
          :loading="isLoadingReport"
          @click="loadReports(false)"
        >
          Refresh
        </BaseButton>
        <template v-if="isReportRoute">
          <BaseButton
            variant="outline"
            size="sm"
            icon="download"
            :disabled="isInvalidRange || !salesReport"
            @click="exportSalesCsv"
          >
            Download Spreadsheet
          </BaseButton>
          <BaseButton
            variant="dark"
            size="sm"
            icon="printer"
            :disabled="isInvalidRange || !salesReport"
            @click="printReport"
          >
            Print
          </BaseButton>
        </template>
        <template v-else>
          <BaseButton
            variant="outline"
            size="sm"
            icon="printer"
            :disabled="isInvalidRange || !salesReport"
            @click="printReport"
          >
            Print Report
          </BaseButton>
          <BaseButton variant="outline" size="sm" icon="plus" @click="router.push({ path: '/admin/menu', query: { add: 'dish' } })">
            Add Menu Dish
          </BaseButton>
          <BaseButton variant="dark" size="sm" icon="table" @click="router.push('/tables')">
            Manage Tables
          </BaseButton>
        </template>
      </div>
    </header>

    <!-- Phone Shortcut Strip for Secondary Admin Workspaces -->
    <nav
      v-if="!isReportRoute"
      aria-label="Additional admin tools"
      class="md:hidden flex flex-wrap gap-2 no-print"
    >
      <router-link
        to="/admin/operations"
        class="px-3 py-1.5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-xs font-semibold text-[var(--color-ink)] inline-flex items-center gap-1.5"
      >
        <BaseIcon name="shield" :size="13" />
        <span>Shift &amp; Records</span>
      </router-link>
      <router-link
        to="/admin/settings"
        class="px-3 py-1.5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-xs font-semibold text-[var(--color-ink)] inline-flex items-center gap-1.5"
      >
        <BaseIcon name="settings" :size="13" />
        <span>Store Settings</span>
      </router-link>
      <router-link
        to="/tables"
        class="px-3 py-1.5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-xs font-semibold text-[var(--color-ink)] inline-flex items-center gap-1.5"
      >
        <BaseIcon name="table" :size="13" />
        <span>Floor Tables</span>
      </router-link>
    </nav>

    <!-- Actionable Pending Staff Approval Callout -->
    <section
      v-if="!isReportRoute && pendingStaffCount > 0"
      aria-label="Pending staff approvals"
      class="rounded-[var(--radius-card)] bg-[var(--color-honey-bg)] border border-[var(--color-honey)]/45 px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print"
    >
      <div class="flex items-center gap-3 min-w-0">
        <span class="w-9 h-9 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-honey)]/40 text-[var(--color-honey-ink)] flex items-center justify-center shrink-0">
          <BaseIcon name="users" :size="18" />
        </span>
        <div class="min-w-0">
          <p class="text-sm sm:text-base font-semibold text-[var(--color-ink)]">
            {{ pendingStaffCount }} {{ pendingStaffCount === 1 ? 'team member is' : 'team members are' }} waiting for approval
          </p>
          <p class="text-xs sm:text-sm text-[var(--color-muted)]">
            New staff registrations stay locked until you turn on their account access.
          </p>
        </div>
      </div>

      <router-link
        to="/admin/users"
        class="min-h-[40px] px-4 rounded-[var(--radius-input)] bg-[var(--color-ink)] text-[var(--color-surface)] text-xs sm:text-sm font-semibold inline-flex items-center justify-center gap-1.5 hover:opacity-90 transition-ui shrink-0"
      >
        <span>Review in Staff</span>
        <BaseIcon name="chevron-right" :size="14" />
      </router-link>
    </section>

    <!-- Actionable Low-Stock Dish Callout -->
    <section
      v-if="!isReportRoute && lowStockCount > 0"
      aria-label="Low stock dishes"
      class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-berry)]/35 px-4 sm:px-5 py-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3 no-print"
    >
      <div class="flex items-center gap-3 min-w-0">
        <span class="w-9 h-9 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] text-[var(--color-berry-ink)] flex items-center justify-center shrink-0">
          <BaseIcon name="alert" :size="18" />
        </span>
        <div class="min-w-0">
          <p class="text-sm sm:text-base font-semibold text-[var(--color-ink)]">
            {{ lowStockCount }} {{ lowStockCount === 1 ? 'dish is' : 'dishes are' }} running low on daily stock
          </p>
          <p class="text-xs sm:text-sm text-[var(--color-muted)] truncate">
            {{ lowStockPreviewText }}
          </p>
        </div>
      </div>

      <router-link
        to="/admin/menu"
        class="min-h-[40px] px-4 rounded-[var(--radius-input)] bg-[var(--color-ink)] text-[var(--color-surface)] text-xs sm:text-sm font-semibold inline-flex items-center justify-center gap-1.5 hover:opacity-90 transition-ui shrink-0"
      >
        <span>Restock in Menu</span>
        <BaseIcon name="chevron-right" :size="14" />
      </router-link>
    </section>

    <!-- Compact Date Presets & Custom Range Toolbar -->
    <section
      aria-label="Date range"
      class="px-4 sm:px-5 py-3 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] space-y-2.5"
    >
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-3">
        <div class="flex items-center gap-1.5 overflow-x-auto pb-0.5 lg:pb-0 no-print" role="group" aria-label="Quick date presets">
          <button
            v-for="preset in datePresets"
            :key="preset.key"
            type="button"
            :aria-pressed="activePreset === preset.key"
            class="min-h-[36px] px-3 rounded-[var(--radius-input)] text-xs sm:text-sm font-semibold transition-ui cursor-pointer shrink-0 border"
            :class="
              activePreset === preset.key
                ? 'bg-[var(--color-ink)] text-[var(--color-surface)] border-[var(--color-ink)]'
                : 'bg-[var(--color-bg)] text-[var(--color-muted)] border-[var(--color-line)] hover:text-[var(--color-ink)] hover:border-[var(--color-line-strong)]'
            "
            @click="applyDatePreset(preset.key)"
          >
            {{ preset.label }}
          </button>
        </div>

        <div class="flex flex-wrap items-center gap-2.5">
          <div class="flex items-center gap-1.5">
            <label for="report-start" class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
              From
            </label>
            <input
              id="report-start"
              v-model="startDate"
              type="date"
              :aria-invalid="isInvalidRange ? 'true' : undefined"
              :aria-describedby="isInvalidRange ? 'date-range-error' : undefined"
              class="min-h-[38px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-sm font-medium tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              :class="isInvalidRange ? 'border-[var(--color-berry)]' : 'border-[var(--color-line)]'"
            />
          </div>
          <div class="flex items-center gap-1.5">
            <label for="report-end" class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
              To
            </label>
            <input
              id="report-end"
              v-model="endDate"
              type="date"
              :aria-invalid="isInvalidRange ? 'true' : undefined"
              :aria-describedby="isInvalidRange ? 'date-range-error' : undefined"
              class="min-h-[38px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-sm font-medium tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              :class="isInvalidRange ? 'border-[var(--color-berry)]' : 'border-[var(--color-line)]'"
            />
          </div>
        </div>
      </div>

      <div
        v-if="isInvalidRange"
        id="date-range-error"
        role="alert"
        class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/40 text-sm text-[var(--color-berry-ink)]"
      >
        <span class="font-semibold">
          Start date cannot be later than end date. Adjust the dates to load sales data.
        </span>
        <button
          type="button"
          class="min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-berry)]/40 text-xs sm:text-sm font-semibold text-[var(--color-berry-ink)] hover:bg-[var(--color-bg)] transition-ui cursor-pointer shrink-0"
          @click="resetDateRange"
        >
          Reset to today
        </button>
      </div>
    </section>

    <!-- Loading Skeleton -->
    <div v-if="isLoadingReport && !salesReport" class="space-y-5">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-4">
        <div class="lg:col-span-5 h-44 rounded-[var(--radius-card)] bg-[#111317]" />
        <div class="lg:col-span-7 h-44 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)]" />
      </div>
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <div class="h-64 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)]" />
        <div class="h-64 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)]" />
      </div>
    </div>

    <!-- Error State -->
    <div
      v-else-if="reportError && !salesReport"
      role="alert"
      class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-berry)]/40 p-6 text-center space-y-3"
    >
      <p class="font-display text-lg font-semibold text-[var(--color-ink)]">
        Could not load sales report
      </p>
      <p class="text-sm text-[var(--color-muted)] prose-measure mx-auto">
        {{ reportError }}
      </p>
      <BaseButton variant="primary" size="md" @click="loadReports(false)">
        Retry
      </BaseButton>
    </div>

    <template v-else>
      <!-- Multi-Branch Comparison Strip (Visible when Owner views All Branches across 2+ locations) -->
      <section
        v-if="!isReportRoute && dashboard?.branch_breakdown && dashboard.branch_breakdown.length > 1"
        aria-label="Branch comparison"
        class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-3 gap-3.5"
      >
        <button
          v-for="b in dashboard.branch_breakdown"
          :key="`dash-br-${b.branch_id}`"
          type="button"
          class="text-left rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] p-4 hover:border-[var(--color-accent)] transition-ui cursor-pointer space-y-1.5"
          @click="branchStore.setBranchScope(b.branch_id)"
        >
          <div class="flex items-center justify-between gap-2">
            <span class="font-semibold text-sm text-[var(--color-ink)] truncate">{{ b.name }}</span>
            <span class="px-2 py-0.5 rounded bg-[var(--color-bg)] border border-[var(--color-line)] font-mono text-[11px] font-semibold text-[var(--color-muted)]">
              {{ b.code }}
            </span>
          </div>
          <p class="font-display text-xl font-bold tabular-nums text-[var(--color-ink)]">
            {{ formatCurrency(b.today_sales) }}
          </p>
          <p class="text-xs text-[var(--color-muted)] tabular-nums">
            {{ b.paid_orders_today }} paid today · {{ b.active_orders_count }} active orders
          </p>
        </button>
      </section>

      <!-- Executive Hero Row: Dark Obsidian Revenue Lead Card + 4 Operational Stat Tiles -->
      <section aria-label="Key business metrics" class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        <!-- Obsidian Revenue Focal Card -->
        <div class="lg:col-span-5 rounded-[var(--radius-card)] bg-[#0F1115] text-white border border-black/80 p-5 sm:p-6 shadow-[var(--shadow-float)] flex flex-col justify-between gap-5 relative overflow-hidden">
          <div class="flex items-center justify-between gap-2">
            <span class="text-xs font-semibold uppercase tracking-wider text-white/65">
              {{ salesPeriodLabel }}
            </span>
            <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-[var(--radius-pill)] bg-white/10 border border-white/10 text-[11px] font-semibold text-orange-300">
              <span class="w-1.5 h-1.5 rounded-full bg-orange-400" aria-hidden="true" />
              {{ rangeSummaryTag }}
            </span>
          </div>

          <div class="space-y-1">
            <p class="font-display text-3xl sm:text-[2.4rem] leading-none font-bold tracking-tight tabular-nums text-[var(--color-accent-bright)]">
              {{ formatCurrency(totalRevenue) }}
            </p>
            <p class="text-sm text-white/75 tabular-nums">
              Net collected across {{ orderCount }} settled {{ orderCount === 1 ? 'order' : 'orders' }}
            </p>
          </div>

          <dl class="pt-4 border-t border-white/12 grid grid-cols-2 gap-4 text-xs sm:text-sm">
            <div>
              <dt class="text-white/60">Gross before discounts</dt>
              <dd class="mt-0.5 font-semibold tabular-nums text-white">
                {{ formatCurrency(grossBeforeDiscounts) }}
              </dd>
            </div>
            <div>
              <dt class="text-white/60">SC / PWD / Promo</dt>
              <dd class="mt-0.5 font-semibold tabular-nums text-white">
                {{ formatCurrency(discountsTotal) }}
              </dd>
            </div>
          </dl>
        </div>

        <!-- Structured 2x2 Metric Cards -->
        <div class="lg:col-span-7 grid grid-cols-2 gap-3.5 sm:gap-4">
          <div class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] p-4 sm:p-5 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
              <span class="label-tracked text-[var(--color-muted)]">Settled orders</span>
              <span class="w-8 h-8 rounded-[8px] bg-[var(--color-bg)] border border-[var(--color-line)] text-[var(--color-ink)] flex items-center justify-center shrink-0">
                <BaseIcon name="receipt" :size="15" />
              </span>
            </div>
            <div>
              <p class="text-2xl font-bold text-[var(--color-ink)] tabular-nums">
                {{ orderCount }}
              </p>
              <p class="text-xs sm:text-sm text-[var(--color-muted)] tabular-nums">
                {{ cancelledCount }} cancelled in range
              </p>
            </div>
          </div>

          <div class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] p-4 sm:p-5 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
              <span class="label-tracked text-[var(--color-muted)]">Tables occupied</span>
              <span class="w-8 h-8 rounded-[8px] bg-[var(--color-accent-subtle)] text-[var(--color-accent)] flex items-center justify-center shrink-0">
                <BaseIcon name="table" :size="15" />
              </span>
            </div>
            <div class="space-y-2">
              <div class="flex items-baseline justify-between gap-2">
                <p class="text-2xl font-bold text-[var(--color-ink)] tabular-nums">
                  {{ occupiedTablesCount }}<span class="text-base font-semibold text-[var(--color-muted)]">/{{ totalTablesCount }}</span>
                </p>
                <span class="text-xs font-semibold tabular-nums text-[var(--color-accent)]">
                  {{ tableOccupancyPercent }}%
                </span>
              </div>
              <div class="h-1.5 rounded-full bg-[var(--color-line)]/70 overflow-hidden">
                <div
                  class="h-full rounded-full bg-[var(--color-accent)] transition-ui"
                  :style="{ width: `${tableOccupancyPercent}%` }"
                />
              </div>
            </div>
          </div>

          <div class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] p-4 sm:p-5 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
              <span class="label-tracked text-[var(--color-muted)]">Average bill</span>
              <span class="w-8 h-8 rounded-[8px] bg-[var(--color-bg)] border border-[var(--color-line)] text-[var(--color-ink)] flex items-center justify-center shrink-0">
                <BaseIcon name="bar-chart" :size="15" />
              </span>
            </div>
            <div>
              <p class="text-xl sm:text-2xl font-bold text-[var(--color-ink)] tabular-nums">
                {{ formatCurrency(averageTicket) }}
              </p>
              <p class="text-xs sm:text-sm text-[var(--color-muted)]">
                Per settled order
              </p>
            </div>
          </div>

          <div class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] p-4 sm:p-5 flex flex-col justify-between gap-2">
            <div class="flex items-center justify-between gap-2">
              <span class="label-tracked text-[var(--color-muted)]">Refunds issued</span>
              <span
                class="w-8 h-8 rounded-[8px] flex items-center justify-center shrink-0"
                :class="refundsTotal > 0 ? 'bg-[var(--color-berry-bg)] text-[var(--color-berry-ink)]' : 'bg-[var(--color-bg)] border border-[var(--color-line)] text-[var(--color-muted)]'"
              >
                <BaseIcon name="undo" :size="15" />
              </span>
            </div>
            <div>
              <p
                class="text-xl sm:text-2xl font-bold tabular-nums"
                :class="refundsTotal > 0 ? 'text-[var(--color-berry-ink)]' : 'text-[var(--color-ink)]'"
              >
                {{ formatCurrency(refundsTotal) }}
              </p>
              <p class="text-xs sm:text-sm text-[var(--color-muted)]">
                Returned to guests
              </p>
            </div>
          </div>
        </div>
      </section>

      <!-- Channel Mix & Live Operations Pipeline -->
      <section aria-label="Channel mix and service pipeline" class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        <!-- Dine-in vs Takeout Split Card -->
        <div class="lg:col-span-6 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] p-5 flex flex-col justify-between gap-4">
          <div class="flex items-center justify-between gap-2">
            <div>
              <h2 class="font-display text-base sm:text-lg font-bold text-[var(--color-ink)]">
                Dine-in vs. Takeout
              </h2>
              <p class="text-xs sm:text-sm text-[var(--color-muted)]">
                Sales share by order service type
              </p>
            </div>
            <span class="text-xs font-semibold tabular-nums text-[var(--color-muted)]">
              {{ dineInPercent }}% / {{ takeoutPercent }}%
            </span>
          </div>

          <div class="h-2.5 rounded-full bg-[var(--color-line)]/65 overflow-hidden flex">
            <div
              class="h-full bg-[var(--color-ink)] transition-ui"
              :style="{ width: `${dineInPercent}%` }"
            />
            <div
              class="h-full bg-[var(--color-accent)] transition-ui"
              :style="{ width: `${takeoutPercent}%` }"
            />
          </div>

          <div class="grid grid-cols-2 gap-3">
            <div class="rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] px-3.5 py-2.5">
              <div class="flex items-center gap-1.5 text-xs font-semibold text-[var(--color-muted)]">
                <span class="w-2 h-2 rounded-full bg-[var(--color-ink)]" aria-hidden="true" />
                <span>Dine-in</span>
              </div>
              <p class="mt-1 text-lg font-bold tabular-nums text-[var(--color-ink)]">
                {{ formatCurrency(dineInStats.total) }}
              </p>
              <p class="text-xs text-[var(--color-muted)] tabular-nums">
                {{ dineInStats.count }} {{ dineInStats.count === 1 ? 'order' : 'orders' }}
              </p>
            </div>

            <div class="rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] px-3.5 py-2.5">
              <div class="flex items-center gap-1.5 text-xs font-semibold text-[var(--color-muted)]">
                <span class="w-2 h-2 rounded-full bg-[var(--color-accent)]" aria-hidden="true" />
                <span>Takeout</span>
              </div>
              <p class="mt-1 text-lg font-bold tabular-nums text-[var(--color-ink)]">
                {{ formatCurrency(takeoutStats.total) }}
              </p>
              <p class="text-xs text-[var(--color-muted)] tabular-nums">
                {{ takeoutStats.count }} {{ takeoutStats.count === 1 ? 'order' : 'orders' }}
              </p>
            </div>
          </div>
        </div>

        <!-- Right Card: Live Kitchen & Counter Pipeline (Overview) OR Net Accounting Summary (Reports) -->
        <div
          v-if="!isReportRoute"
          class="lg:col-span-6 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] p-5 flex flex-col justify-between gap-4"
        >
          <div class="flex items-center justify-between gap-2">
            <div>
              <h2 class="font-display text-base sm:text-lg font-bold text-[var(--color-ink)]">
                Live service pipeline
              </h2>
              <p class="text-xs sm:text-sm text-[var(--color-muted)]">
                Current counter &amp; kitchen workload right now
              </p>
            </div>
            <router-link
              to="/orders"
              class="text-xs sm:text-sm font-semibold text-[var(--color-accent)] hover:underline shrink-0"
            >
              Open Orders
            </router-link>
          </div>

          <div class="grid grid-cols-2 sm:grid-cols-4 gap-2.5">
            <router-link
              v-for="stage in servicePipelineStages"
              :key="stage.label"
              to="/orders"
              class="rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] hover:border-[var(--color-line-strong)] px-3 py-2.5 transition-ui"
            >
              <p class="text-xs font-medium text-[var(--color-muted)]">{{ stage.label }}</p>
              <p class="mt-1 text-xl font-bold tabular-nums" :class="stage.toneClass">
                {{ stage.count }}
              </p>
            </router-link>
          </div>
        </div>

        <div
          v-else
          class="lg:col-span-6 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] p-5 flex flex-col justify-between gap-4"
        >
          <div class="flex items-center justify-between gap-2">
            <div>
              <h2 class="font-display text-base sm:text-lg font-bold text-[var(--color-ink)]">
                Net Sales Summary
              </h2>
              <p class="text-xs sm:text-sm text-[var(--color-muted)]">
                Total sales minus discounts &amp; refunds
              </p>
            </div>
          </div>

          <dl class="divide-y divide-[var(--color-line)] text-sm">
            <div class="py-2 flex items-center justify-between gap-4">
              <dt class="text-[var(--color-muted)]">Gross dish sales (before discounts)</dt>
              <dd class="font-semibold tabular-nums text-[var(--color-ink)]">{{ formatCurrency(grossBeforeDiscounts) }}</dd>
            </div>
            <div class="py-2 flex items-center justify-between gap-4">
              <dt class="text-[var(--color-muted)]">Less Senior, PWD &amp; promo discounts</dt>
              <dd class="font-semibold tabular-nums text-[var(--color-ink)]">− {{ formatCurrency(discountsTotal) }}</dd>
            </div>
            <div class="py-2 flex items-center justify-between gap-4">
              <dt class="text-[var(--color-muted)]">Less refunds issued in period</dt>
              <dd
                class="font-semibold tabular-nums"
                :class="refundsTotal > 0 ? 'text-[var(--color-berry-ink)]' : 'text-[var(--color-ink)]'"
              >
                − {{ formatCurrency(refundsTotal) }}
              </dd>
            </div>
          </dl>
        </div>
      </section>

      <!-- Equal-Height Analytics Row: Payment Breakdown & Top-Selling Dishes -->
      <div class="grid grid-cols-1 lg:grid-cols-2 gap-5 items-stretch">
        <section class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] overflow-hidden flex flex-col">
          <div class="px-5 py-4 border-b border-[var(--color-line)] flex items-center justify-between gap-2">
            <div>
              <h2 class="font-display text-lg font-bold text-[var(--color-ink)]">
                How guests paid
              </h2>
              <p class="text-sm text-[var(--color-muted)]">
                Split-accurate Cash, GCash, and Card totals
              </p>
            </div>
            <button
              type="button"
              class="min-h-[40px] inline-flex items-center px-3 rounded-[var(--radius-input)] text-sm font-semibold text-[var(--color-accent)] hover:bg-[var(--color-accent-subtle)] transition-ui cursor-pointer shrink-0 no-print"
              :aria-expanded="showPaymentDetail"
              @click="showPaymentDetail = !showPaymentDetail"
            >
              {{ showPaymentDetail ? 'Hide ledger' : 'Show orders' }}
            </button>
          </div>

          <div class="p-5 space-y-4 flex-1">
            <!-- Combined Stacked Ratio Bar -->
            <div class="h-2 rounded-full bg-[var(--color-line)]/65 overflow-hidden flex">
              <div
                v-for="row in methodBreakdown"
                :key="`stack-${row.key}`"
                class="h-full transition-ui"
                :class="row.barClass"
                :style="{ width: `${row.percent}%` }"
              />
            </div>

            <div
              v-for="row in methodBreakdown"
              :key="row.key"
              class="space-y-1.5"
            >
              <div class="flex items-center justify-between text-base">
                <span class="inline-flex items-center gap-2 font-medium text-[var(--color-ink)]">
                  <span class="w-7 h-7 rounded-[7px] bg-[var(--color-bg)] border border-[var(--color-line)] text-[var(--color-muted)] inline-flex items-center justify-center shrink-0">
                    <BaseIcon :name="row.icon" :size="14" />
                  </span>
                  <span>
                    {{ row.label }}
                    <span class="text-sm text-[var(--color-muted)] tabular-nums ml-1">({{ row.count }})</span>
                  </span>
                </span>
                <span class="tabular-nums font-semibold text-[var(--color-ink)] text-right">
                  {{ formatCurrency(row.amount) }}
                  <span class="text-sm font-normal text-[var(--color-muted)] ml-1">({{ row.percent }}%)</span>
                </span>
              </div>
              <div class="h-1.5 rounded-[2px] bg-[var(--color-line)]/65 overflow-hidden">
                <div
                  class="h-full rounded-[2px] transition-ui"
                  :class="row.barClass"
                  :style="{ width: `${row.percent}%` }"
                />
              </div>
            </div>

            <!-- Progressive Disclosure: Expanded Paid Order Ledger -->
            <div
              v-if="showPaymentDetail"
              class="pt-4 border-t border-[var(--color-line)]"
            >
              <p v-if="reportOrders.length === 0" class="text-sm text-[var(--color-muted)] text-center py-3">
                No paid orders in this date range.
              </p>
              <table v-else class="w-full text-sm sm:text-base">
                <thead>
                  <tr class="text-left text-xs sm:text-sm text-[var(--color-muted)] border-b border-[var(--color-line)]">
                    <th class="pb-2 font-semibold">Order</th>
                    <th class="pb-2 font-semibold">Method</th>
                    <th class="pb-2 font-semibold text-right">Total</th>
                  </tr>
                </thead>
                <tbody class="divide-y divide-[var(--color-line)]/70">
                  <tr v-for="order in reportOrders" :key="order.id">
                    <td class="py-2.5 tabular-nums text-[var(--color-ink)]">
                      {{ order.order_ref }} · {{ formatOrderTarget(order) }}
                    </td>
                    <td class="py-2.5 text-[var(--color-muted)]">
                      {{ formatOrderPaymentSummary(order) }}
                    </td>
                    <td class="py-2.5 text-right font-semibold tabular-nums text-[var(--color-ink)]">
                      {{ formatCurrency(order.total) }}
                    </td>
                  </tr>
                </tbody>
              </table>
            </div>
          </div>
        </section>

        <!-- Top-Selling Dishes Summary -->
        <section class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] overflow-hidden flex flex-col">
          <div class="px-5 py-4 border-b border-[var(--color-line)] flex items-center justify-between gap-2">
            <div>
              <h2 class="font-display text-lg font-bold text-[var(--color-ink)]">
                Top-selling dishes
              </h2>
              <p class="text-sm text-[var(--color-muted)]">
                Ranked by portions served
              </p>
            </div>
            <button
              v-if="topDishes.length > 4"
              type="button"
              class="min-h-[40px] inline-flex items-center px-3 rounded-[var(--radius-input)] text-sm font-semibold text-[var(--color-accent)] hover:bg-[var(--color-accent-subtle)] transition-ui cursor-pointer shrink-0 no-print"
              :aria-expanded="showAllDishes"
              @click="showAllDishes = !showAllDishes"
            >
              {{ showAllDishes ? 'Show top 4' : `Show all (${topDishes.length})` }}
            </button>
          </div>

          <div
            v-if="topDishes.length === 0"
            class="flex-1 min-h-[210px] p-8 flex flex-col items-center justify-center text-center gap-2"
          >
            <span class="w-10 h-10 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-[var(--color-muted)] flex items-center justify-center">
              <BaseIcon name="dish" :size="18" />
            </span>
            <p class="text-base font-medium text-[var(--color-ink)]">No settled dishes yet</p>
            <p class="text-sm text-[var(--color-muted)] max-w-[30ch]">
              Once orders are paid in this date range, best-sellers appear ranked here.
            </p>
          </div>

          <ul v-else class="divide-y divide-[var(--color-line)] px-5 py-2 flex-1">
            <li
              v-for="(dish, idx) in visibleTopDishes"
              :key="dish.menu_item_id || dish.name"
              class="py-3.5 space-y-2"
            >
              <div class="flex items-center justify-between gap-3">
                <div class="flex items-center gap-3 min-w-0">
                  <span
                    class="w-6 h-6 rounded-[6px] text-xs font-bold tabular-nums flex items-center justify-center shrink-0"
                    :class="idx === 0 ? 'bg-[var(--color-accent-subtle)] text-[var(--color-accent)]' : 'bg-[var(--color-bg)] text-[var(--color-muted)]'"
                  >
                    {{ idx + 1 }}
                  </span>
                  <div class="min-w-0">
                    <p class="text-base font-semibold text-[var(--color-ink)] truncate">
                      {{ dish.name }}
                    </p>
                    <p class="text-xs sm:text-sm text-[var(--color-muted)] tabular-nums">
                      {{ dish.quantity_sold }} {{ dish.quantity_sold === 1 ? 'portion' : 'portions' }} sold
                    </p>
                  </div>
                </div>
                <span class="text-base font-semibold tabular-nums text-[var(--color-ink)] text-right shrink-0">
                  {{ formatCurrency(dish.revenue) }}
                </span>
              </div>
              <div class="h-1 rounded-full bg-[var(--color-line)]/55 overflow-hidden">
                <div
                  class="h-full rounded-full bg-[var(--color-accent)]/85 transition-ui"
                  :style="{ width: `${Math.round((dish.quantity_sold / maxTopDishQty) * 100)}%` }"
                />
              </div>
            </li>
          </ul>
        </section>
      </div>

      <!-- Daily Sales Trend & Ledger (Multi-day ranges or Report View) -->
      <section
        v-if="dailyBreakdown.length > 1 || isReportRoute"
        aria-label="Daily sales breakdown"
        class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] overflow-hidden"
      >
        <div class="px-5 py-4 border-b border-[var(--color-line)] flex items-center justify-between gap-2">
          <div>
            <h2 class="font-display text-lg font-bold text-[var(--color-ink)]">
              Daily breakdown
            </h2>
            <p class="text-sm text-[var(--color-muted)]">
              Day-by-day orders, discounts, refunds, and settled sales
            </p>
          </div>
          <span class="text-sm text-[var(--color-muted)] tabular-nums">
            {{ dailyBreakdown.length }} {{ dailyBreakdown.length === 1 ? 'day' : 'days' }}
          </span>
        </div>

        <!-- Lightweight CSS Multi-Day Revenue Bars -->
        <div
          v-if="dailyBreakdown.length > 1"
          class="px-5 pt-4 pb-3 border-b border-[var(--color-line)] bg-[var(--color-bg)]/35 overflow-x-auto"
        >
          <div class="flex items-end gap-2 min-h-[108px] min-w-max">
            <div
              v-for="day in dailyBreakdown"
              :key="`bar-${day.date}`"
              class="w-11 sm:w-14 flex flex-col items-center gap-1.5 group"
              :title="`${day.date}: ${formatCurrency(day.total_sales)} (${day.order_count} orders)`"
            >
              <div class="w-full h-16 flex items-end justify-center">
                <div
                  class="w-full max-w-[28px] rounded-t-[4px] transition-ui"
                  :class="day.total_sales > 0 ? 'bg-[var(--color-accent)] group-hover:bg-[var(--color-accent-hover)]' : 'bg-[var(--color-line)]/70'"
                  :style="{ height: day.total_sales > 0 ? `${Math.max(12, Math.round((day.total_sales / maxDailySales) * 100))}%` : '4px' }"
                />
              </div>
              <span class="text-[11px] font-mono tabular-nums text-[var(--color-muted)]">
                {{ day.date.slice(5) }}
              </span>
            </div>
          </div>
        </div>

        <div class="overflow-x-auto">
          <table class="w-full text-sm sm:text-base text-left">
            <thead>
              <tr class="border-b border-[var(--color-line)] bg-[var(--color-bg)]/60 text-sm text-[var(--color-muted)]">
                <th class="py-3 px-5 font-semibold">Date</th>
                <th class="py-3 px-5 font-semibold text-right">Orders</th>
                <th class="py-3 px-5 font-semibold text-right">Discounts</th>
                <th class="py-3 px-5 font-semibold text-right">Refunds</th>
                <th class="py-3 px-5 font-semibold text-right">Sales</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--color-line)]">
              <tr v-for="day in dailyBreakdown" :key="day.date" class="hover:bg-[var(--color-bg)]/40 transition-ui">
                <td class="py-3 px-5 font-semibold tabular-nums text-[var(--color-ink)]">
                  {{ day.date }}
                </td>
                <td class="py-3 px-5 text-right tabular-nums text-[var(--color-muted)]">
                  {{ day.order_count }}
                </td>
                <td class="py-3 px-5 text-right tabular-nums text-[var(--color-muted)]">
                  {{ formatCurrency(day.discounts_total) }}
                </td>
                <td
                  class="py-3 px-5 text-right tabular-nums"
                  :class="day.refunds_total > 0 ? 'text-[var(--color-berry-ink)] font-semibold' : 'text-[var(--color-muted)]'"
                >
                  {{ formatCurrency(day.refunds_total) }}
                </td>
                <td class="py-3 px-5 text-right font-semibold tabular-nums text-[var(--color-ink)]">
                  {{ formatCurrency(day.total_sales) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>

      <!-- Peak Hours & Kitchen Speed Insights -->
      <section
        aria-label="Peak hours and kitchen speed"
        class="grid grid-cols-1 lg:grid-cols-12 gap-5"
      >
        <!-- Peak Hours Revenue Chart -->
        <div class="lg:col-span-7 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] overflow-hidden flex flex-col">
          <div class="px-5 py-4 border-b border-[var(--color-line)] flex flex-wrap items-center justify-between gap-2">
            <div>
              <h2 class="font-display text-lg font-bold text-[var(--color-ink)]">
                Peak service hours
              </h2>
              <p class="text-sm text-[var(--color-muted)]">
                Settled revenue by Manila hour
              </p>
            </div>
            <span
              v-if="reportInsights?.peak_hour"
              class="px-2.5 py-1 rounded-[var(--radius-input)] bg-[var(--color-accent-subtle)] text-[var(--color-accent)] text-xs font-semibold tabular-nums"
            >
              Peak {{ reportInsights.peak_hour.label }} · {{ formatCurrency(reportInsights.peak_hour.total_sales) }}
            </span>
          </div>

          <div class="p-5 flex-1 flex flex-col justify-between gap-3">
            <div v-if="displayedHourBuckets.length === 0" class="py-10 text-center text-sm text-[var(--color-muted)]">
              No settled orders in this date range to plot hourly traffic.
            </div>
            <div v-else class="overflow-x-auto pb-1">
              <div class="flex items-end gap-1.5 min-h-[144px] min-w-max pt-2">
                <div
                  v-for="bucket in displayedHourBuckets"
                  :key="`hr-${bucket.hour}`"
                  class="w-9 sm:w-10 flex flex-col items-center gap-1.5 group"
                  :title="`${bucket.label}: ${formatCurrency(bucket.total_sales)} (${bucket.order_count} orders)`"
                >
                  <span class="text-[10px] font-mono tabular-nums text-[var(--color-muted)]">
                    {{ bucket.order_count > 0 ? bucket.order_count : '' }}
                  </span>
                  <div class="w-full h-24 flex items-end justify-center">
                    <div
                      class="w-full max-w-[22px] rounded-t-[4px] transition-ui"
                      :class="
                        reportInsights?.peak_hour?.hour === bucket.hour && bucket.total_sales > 0
                          ? 'bg-[var(--color-accent)]'
                          : bucket.total_sales > 0
                            ? 'bg-[var(--color-ink)] group-hover:bg-[var(--color-accent)]'
                            : 'bg-[var(--color-line)]/70'
                      "
                      :style="{
                        height:
                          bucket.total_sales > 0
                            ? `${Math.max(10, Math.round((bucket.total_sales / maxHourlySales) * 100))}%`
                            : '4px',
                      }"
                    />
                  </div>
                  <span class="text-[10px] font-mono tabular-nums text-[var(--color-muted)]">
                    {{ String(bucket.hour).padStart(2, '0') }}h
                  </span>
                </div>
              </div>
            </div>
            <p class="text-xs text-[var(--color-muted)]">
              Numbers above bars show order volume per hour; highlighted orange bar marks peak revenue hour.
            </p>
          </div>
        </div>

        <!-- Kitchen Prep Speed Metrics -->
        <div class="lg:col-span-5 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] overflow-hidden flex flex-col">
          <div class="px-5 py-4 border-b border-[var(--color-line)] flex items-center justify-between gap-2">
            <div>
              <h2 class="font-display text-lg font-bold text-[var(--color-ink)]">
                Kitchen speed
              </h2>
              <p class="text-sm text-[var(--color-muted)]">
                Average ticket turnaround
              </p>
            </div>
            <span class="text-xs font-semibold tabular-nums text-[var(--color-muted)]">
              {{ reportInsights?.kitchen_metrics.sample_count ?? 0 }} tickets
            </span>
          </div>

          <div class="p-5 grid grid-cols-1 gap-3 flex-1 content-start">
            <div class="px-4 py-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] flex items-center justify-between gap-3">
              <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">Queue wait</p>
                <p class="text-xs text-[var(--color-muted)]">Paid to start cooking</p>
              </div>
              <p class="font-display text-xl font-bold tabular-nums text-[var(--color-ink)]">
                {{ formatDurationSeconds(reportInsights?.kitchen_metrics.avg_wait_seconds ?? 0) }}
              </p>
            </div>

            <div class="px-4 py-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] flex items-center justify-between gap-3">
              <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">Kitchen prep time</p>
                <p class="text-xs text-[var(--color-muted)]">Cooking started to ready</p>
              </div>
              <p class="font-display text-xl font-bold tabular-nums text-[var(--color-accent)]">
                {{ formatDurationSeconds(reportInsights?.kitchen_metrics.avg_prep_seconds ?? 0) }}
              </p>
            </div>

            <div class="px-4 py-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] flex items-center justify-between gap-3">
              <div>
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">Total serve cycle</p>
                <p class="text-xs text-[var(--color-muted)]">Order placed to served</p>
              </div>
              <p class="font-display text-xl font-bold tabular-nums text-[var(--color-ink)]">
                {{ formatDurationSeconds(reportInsights?.kitchen_metrics.avg_total_seconds ?? 0) }}
              </p>
            </div>
          </div>
        </div>
      </section>

      <!-- Sales Breakdown by Staff Member -->
      <section
        aria-label="Staff sales breakdown"
        class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] overflow-hidden"
      >
        <div class="px-5 py-4 border-b border-[var(--color-line)] flex items-center justify-between gap-2">
          <div>
            <h2 class="font-display text-lg font-bold text-[var(--color-ink)]">
              Staff sales &amp; accountability
            </h2>
            <p class="text-sm text-[var(--color-muted)]">
              Orders handled, average bill, discounts applied, cancellations, and refunds processed
            </p>
          </div>
          <span class="text-sm text-[var(--color-muted)] tabular-nums">
            {{ staffBreakdownRows.length }} {{ staffBreakdownRows.length === 1 ? 'person' : 'people' }}
          </span>
        </div>

        <div v-if="staffBreakdownRows.length === 0" class="px-5 py-8 text-center text-sm text-[var(--color-muted)]">
          No staff order activity recorded in this date range.
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm sm:text-base text-left">
            <thead>
              <tr class="border-b border-[var(--color-line)] bg-[var(--color-bg)]/60 text-xs sm:text-sm text-[var(--color-muted)]">
                <th class="py-3 px-5 font-semibold">Team Member</th>
                <th class="py-3 px-4 font-semibold">Role</th>
                <th class="py-3 px-4 font-semibold text-right">Orders</th>
                <th class="py-3 px-4 font-semibold text-right">Avg Bill</th>
                <th class="py-3 px-4 font-semibold text-right">Discounts</th>
                <th class="py-3 px-4 font-semibold text-right">Cancelled</th>
                <th class="py-3 px-4 font-semibold text-right">Refunds Issued</th>
                <th class="py-3 px-5 font-semibold text-right">Sales Total</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--color-line)]">
              <tr v-for="row in staffBreakdownRows" :key="row.user_id" class="hover:bg-[var(--color-bg)]/40 transition-ui">
                <td class="py-3 px-5 font-semibold text-[var(--color-ink)]">{{ row.name }}</td>
                <td class="py-3 px-4">
                  <span class="px-2 py-0.5 rounded-[6px] bg-[var(--color-bg)] border border-[var(--color-line)] text-xs font-semibold capitalize text-[var(--color-muted)]">
                    {{ row.role }}
                  </span>
                </td>
                <td class="py-3 px-4 text-right tabular-nums text-[var(--color-ink)]">{{ row.order_count }}</td>
                <td class="py-3 px-4 text-right tabular-nums text-[var(--color-muted)]">{{ formatCurrency(row.average_bill) }}</td>
                <td class="py-3 px-4 text-right tabular-nums text-[var(--color-muted)]">{{ formatCurrency(row.discounts_total) }}</td>
                <td
                  class="py-3 px-4 text-right tabular-nums"
                  :class="row.cancelled_count > 0 ? 'text-[var(--color-honey-ink)] font-semibold' : 'text-[var(--color-muted)]'"
                >
                  {{ row.cancelled_count }}
                </td>
                <td
                  class="py-3 px-4 text-right tabular-nums"
                  :class="row.refunds_processed_total > 0 ? 'text-[var(--color-berry-ink)] font-semibold' : 'text-[var(--color-muted)]'"
                >
                  {{ formatCurrency(row.refunds_processed_total) }}
                </td>
                <td class="py-3 px-5 text-right font-semibold tabular-nums text-[var(--color-accent)]">
                  {{ formatCurrency(row.total_sales) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>

    <!-- Live Floor Snapshot & Active Tickets (Overview Only) -->
    <section
      v-if="!isReportRoute"
      aria-label="Live floor monitor"
      class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] overflow-hidden"
    >
      <div class="px-5 py-4 border-b border-[var(--color-line)] flex flex-wrap items-center justify-between gap-3">
        <div>
          <h2 class="font-display text-lg font-bold text-[var(--color-ink)]">
            Live floor monitor
          </h2>
          <p class="text-sm text-[var(--color-muted)]">
            Dining table availability and active shift tickets
          </p>
        </div>
        <div class="flex items-center gap-3 text-sm">
          <span class="text-[var(--color-muted)] tabular-nums">
            {{ ordersStore.activeOrders.length }} active {{ ordersStore.activeOrders.length === 1 ? 'ticket' : 'tickets' }}
          </span>
          <router-link
            to="/tables"
            class="font-semibold text-[var(--color-accent)] hover:underline no-print"
          >
            Manage tables
          </router-link>
        </div>
      </div>

      <!-- Compact Table Availability Chips -->
      <div
        v-if="tablesStore.tables.length > 0"
        class="px-5 py-3.5 border-b border-[var(--color-line)] bg-[var(--color-bg)]/45 flex flex-wrap items-center gap-2"
      >
        <router-link
          v-for="table in tablesStore.tables"
          :key="table.id"
          to="/tables"
          class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[7px] border text-xs font-semibold tabular-nums transition-ui"
          :class="
            table.status === 'occupied'
              ? 'bg-[var(--color-ink)] text-[var(--color-surface)] border-[var(--color-ink)]'
              : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
          "
        >
          <span
            class="w-1.5 h-1.5 rounded-full"
            :class="table.status === 'occupied' ? 'bg-[var(--color-accent-bright)]' : 'bg-[var(--color-line-strong)]'"
            aria-hidden="true"
          />
          <span>{{ table.table_number }}</span>
        </router-link>
      </div>

      <div
        v-if="ordersStore.activeOrders.length === 0"
        class="px-5 py-8 text-center text-sm sm:text-base text-[var(--color-muted)]"
      >
        Nothing cooking yet — dining room is quiet.
      </div>

      <div v-else>
        <!-- Mobile (< 768px) stacked cards -->
        <ul class="md:hidden divide-y divide-[var(--color-line)]">
          <li
            v-for="order in ordersStore.activeOrders"
            :key="`mob-${order.id}`"
            class="p-4 space-y-2"
          >
            <div class="flex items-start justify-between gap-2">
              <div>
                <p class="font-semibold text-base text-[var(--color-ink)] tabular-nums">
                  {{ formatOrderTarget(order) }}
                </p>
                <p class="text-sm tabular-nums text-[var(--color-muted)]">
                  {{ order.order_ref }} · {{ formatDiscreetStaffName(order.server_name) }}
                </p>
              </div>
              <span
                v-if="order.payment_status === 'unpaid'"
                class="inline-flex items-center px-2.5 py-0.5 rounded-[var(--radius-input)] bg-[var(--color-honey-bg)] text-[var(--color-honey-ink)] border border-[var(--color-honey)]/50 text-sm font-semibold shrink-0"
              >
                Unpaid
              </span>
              <StatusBadge v-else :status="order.status" compact />
            </div>
            <div class="flex items-center justify-between text-sm pt-1 border-t border-[var(--color-line)]/60">
              <span class="text-[var(--color-muted)]">
                {{ order.items.reduce((sum, i) => sum + i.quantity, 0) }} items
              </span>
              <span class="font-semibold tabular-nums text-[var(--color-ink)]">
                {{ formatCurrency(order.total) }}
              </span>
            </div>
          </li>
        </ul>

        <!-- Tablet / Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-base text-left">
            <thead>
              <tr class="border-b border-[var(--color-line)] bg-[var(--color-bg)]/60 text-sm text-[var(--color-muted)]">
                <th class="py-3 px-5 font-semibold">Table / Type</th>
                <th class="py-3 px-5 font-semibold">Order</th>
                <th class="py-3 px-5 font-semibold">Staff</th>
                <th class="py-3 px-5 font-semibold">Status</th>
                <th class="py-3 px-5 font-semibold text-right">Total</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--color-line)]">
              <tr v-for="order in ordersStore.activeOrders" :key="order.id">
                <td class="py-3.5 px-5 font-semibold tabular-nums text-[var(--color-ink)]">
                  {{ formatOrderTarget(order) }}
                </td>
                <td class="py-3.5 px-5 text-sm tabular-nums text-[var(--color-muted)]">
                  {{ order.order_ref }}
                </td>
                <td class="py-3.5 px-5 text-[var(--color-ink)]">
                  {{ formatDiscreetStaffName(order.server_name) }}
                </td>
                <td class="py-3.5 px-5">
                  <span
                    v-if="order.payment_status === 'unpaid'"
                    class="inline-flex items-center px-2.5 py-0.5 rounded-[var(--radius-input)] bg-[var(--color-honey-bg)] text-[var(--color-honey-ink)] border border-[var(--color-honey)]/50 text-sm font-semibold"
                  >
                    Unpaid
                  </span>
                  <StatusBadge v-else :status="order.status" compact />
                </td>
                <td class="py-3.5 px-5 text-right font-semibold tabular-nums text-[var(--color-ink)]">
                  {{ formatCurrency(order.total) }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>
    <!-- Print Sales Report Preview Modal (A4 / PDF or 80mm Z-Reading) -->
    <SalesReportPrintModal
      v-model="isPrintModalOpen"
      :report="salesReport"
      :start-date="startDate"
      :end-date="endDate"
      :prepared-by="authStore.user?.name || 'Admin'"
    />
  </main>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import type { DashboardSummary, Order, ReportInsights, SalesReport } from '@/types'
import { extractApiErrorMessage } from '@/services/api'
import { reportService } from '@/services/reportService'
import { pendingStaffCount } from '@/services/userService'
import { useAuthStore } from '@/stores/auth'
import { useBranchStore } from '@/stores/branch'
import { useMenuStore } from '@/stores/menu'
import { useOrdersStore } from '@/stores/orders'
import { useTablesStore } from '@/stores/tables'
import {
  formatCurrency,
  formatDiscreetStaffName,
  formatOrderTarget,
  getManilaDateISO,
  getManilaGreeting,
} from '@/utils/format'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import SalesReportPrintModal from '@/components/SalesReportPrintModal.vue'
import StatusBadge from '@/components/base/StatusBadge.vue'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()
const branchStore = useBranchStore()
const menuStore = useMenuStore()
const ordersStore = useOrdersStore()
const tablesStore = useTablesStore()

const shiftDateByDays = (isoDate: string, deltaDays: number): string => {
  const d = new Date(`${isoDate}T00:00:00+08:00`)
  d.setDate(d.getDate() + deltaDays)
  return getManilaDateISO(d)
}

const todayIso = getManilaDateISO()
const yesterdayIso = shiftDateByDays(todayIso, -1)
const weekStartIso = shiftDateByDays(todayIso, -6)
const monthStartIso = `${todayIso.slice(0, 7)}-01`

const startDate = ref(todayIso)
const endDate = ref(todayIso)

const dashboard = ref<DashboardSummary | null>(null)
const salesReport = ref<SalesReport | null>(null)
const reportInsights = ref<ReportInsights | null>(null)
const isLoadingReport = ref(false)
const reportError = ref<string | null>(null)
let reportRefreshTimer: number | null = null

type PresetKey = 'today' | 'yesterday' | '7d' | 'month'
const datePresets: { key: PresetKey; label: string }[] = [
  { key: 'today', label: 'Today' },
  { key: 'yesterday', label: 'Yesterday' },
  { key: '7d', label: 'Last 7 days' },
  { key: 'month', label: 'This month' },
]

const activePreset = computed<PresetKey | null>(() => {
  if (startDate.value === todayIso && endDate.value === todayIso) return 'today'
  if (startDate.value === yesterdayIso && endDate.value === yesterdayIso) return 'yesterday'
  if (startDate.value === weekStartIso && endDate.value === todayIso) return '7d'
  if (startDate.value === monthStartIso && endDate.value === todayIso) return 'month'
  return null
})

const applyDatePreset = (preset: PresetKey) => {
  if (preset === 'today') {
    startDate.value = todayIso
    endDate.value = todayIso
  } else if (preset === 'yesterday') {
    startDate.value = yesterdayIso
    endDate.value = yesterdayIso
  } else if (preset === '7d') {
    startDate.value = weekStartIso
    endDate.value = todayIso
  } else {
    startDate.value = monthStartIso
    endDate.value = todayIso
  }
}

const isInvalidRange = computed(() =>
  Boolean(startDate.value && endDate.value && startDate.value > endDate.value),
)

const resetDateRange = () => {
  startDate.value = todayIso
  endDate.value = todayIso
}

const isReportRoute = computed(() => Boolean(route.meta.reportFocus))
const showPaymentDetail = ref(false)
const showAllDishes = ref(false)
const isPrintModalOpen = ref(false)

const loadReports = async (silent: boolean = false) => {
  if (isInvalidRange.value) return
  if (!silent) {
    isLoadingReport.value = true
    reportError.value = null
  }
  try {
    const startStr = startDate.value || todayIso
    const endStr = endDate.value || todayIso
    const [rep, insights, dash] = await Promise.all([
      reportService.getSalesReport(startStr, endStr),
      reportService.getInsights(startStr, endStr).catch(() => reportInsights.value),
      !isReportRoute.value ? reportService.getDashboard() : Promise.resolve(dashboard.value),
    ])
    salesReport.value = rep
    reportInsights.value = insights
    dashboard.value = dash
  } catch (err: unknown) {
    if (!silent) {
      reportError.value = extractApiErrorMessage(err, 'Could not load sales report.')
    }
  } finally {
    if (!silent) {
      isLoadingReport.value = false
    }
  }
}

watch(
  isReportRoute,
  (isRep) => {
    showPaymentDetail.value = isRep
    showAllDishes.value = isRep
  },
  { immediate: true },
)

const onHeaderBranchChange = (event: Event) => {
  const raw = (event.target as HTMLSelectElement).value
  void branchStore.setBranchScope(raw === 'all' ? 'all' : Number(raw))
}

watch([startDate, endDate], () => {
  if (!isInvalidRange.value) {
    void loadReports(false)
  }
})

watch(
  () => branchStore.scopeVersion,
  () => {
    void loadReports(false)
    if (!isReportRoute.value) {
      void tablesStore.fetchTables()
    }
  },
)

onMounted(async () => {
  await loadReports(false)
  await tablesStore.fetchTables()
  if (!isReportRoute.value && menuStore.items.length === 0) {
    await menuStore.fetchMenu()
  }
  if (!isReportRoute.value) {
    ordersStore.startPolling(3500, 'active')
  }
  reportRefreshTimer = window.setInterval(() => {
    if (typeof document !== 'undefined' && document.visibilityState === 'hidden') return
    void loadReports(true)
  }, 15000)
})

onUnmounted(() => {
  ordersStore.stopPolling()
  if (reportRefreshTimer !== null) {
    clearInterval(reportRefreshTimer)
    reportRefreshTimer = null
  }
})

const greeting = computed(() => getManilaGreeting(authStore.user?.name))

const salesPeriodLabel = computed(() =>
  startDate.value === todayIso && endDate.value === todayIso
    ? "Today's sales"
    : 'Selected period sales',
)

const rangeSummaryTag = computed(() => {
  if (activePreset.value === 'today') return 'Today · Manila'
  if (activePreset.value === 'yesterday') return 'Yesterday'
  if (activePreset.value === '7d') return 'Last 7 days'
  if (activePreset.value === 'month') return 'Month to date'
  return `${startDate.value} → ${endDate.value}`
})

const todayLabel = computed(() =>
  new Date().toLocaleDateString('en-PH', {
    timeZone: 'Asia/Manila',
    month: 'short',
    day: 'numeric',
    year: 'numeric',
  }),
)

const totalRevenue = computed(() =>
  isInvalidRange.value ? 0 : (salesReport.value?.summary.total_sales ?? 0),
)
const discountsTotal = computed(() =>
  isInvalidRange.value ? 0 : (salesReport.value?.summary.discounts_total ?? 0),
)
const grossBeforeDiscounts = computed(() =>
  isInvalidRange.value
    ? 0
    : (salesReport.value?.summary.subtotal_total ??
      Number((totalRevenue.value + discountsTotal.value).toFixed(2))),
)
const refundsTotal = computed(() =>
  isInvalidRange.value ? 0 : (salesReport.value?.summary.refunds_total ?? 0),
)
const orderCount = computed(() =>
  isInvalidRange.value ? 0 : (salesReport.value?.summary.order_count ?? 0),
)
const averageTicket = computed(() =>
  isInvalidRange.value ? 0 : (salesReport.value?.summary.average_order_value ?? 0),
)
const cancelledCount = computed(() =>
  isInvalidRange.value ? 0 : (salesReport.value?.summary.cancelled_orders_count ?? 0),
)

const occupiedTablesCount = computed(() =>
  dashboard.value?.tables.occupied ?? tablesStore.occupiedTables.length,
)
const totalTablesCount = computed(() =>
  dashboard.value?.tables.total ?? (tablesStore.tables.length || 10),
)
const tableOccupancyPercent = computed(() => {
  if (totalTablesCount.value <= 0) return 0
  return Math.min(100, Math.round((occupiedTablesCount.value / totalTablesCount.value) * 100))
})

const dineInStats = computed(() =>
  salesReport.value?.summary.by_order_type.dine_in ?? { count: 0, total: 0 },
)
const takeoutStats = computed(() =>
  salesReport.value?.summary.by_order_type.takeout ?? { count: 0, total: 0 },
)
const dineInPercent = computed(() => {
  const sum = dineInStats.value.total + takeoutStats.value.total
  if (sum <= 0) return 0
  return Math.round((dineInStats.value.total / sum) * 100)
})
const takeoutPercent = computed(() => {
  const sum = dineInStats.value.total + takeoutStats.value.total
  if (sum <= 0) return 0
  return Math.max(0, 100 - dineInPercent.value)
})

const servicePipelineStages = computed(() => {
  const status = dashboard.value?.orders_by_status
  return [
    {
      label: 'Unpaid',
      count: status?.unpaid ?? ordersStore.unpaidOrders.length,
      toneClass: (status?.unpaid ?? ordersStore.unpaidOrders.length) > 0 ? 'text-[var(--color-honey-ink)]' : 'text-[var(--color-ink)]',
    },
    {
      label: 'Queued',
      count: status?.pending ?? ordersStore.kdsPendingOrders.length,
      toneClass: 'text-[var(--color-ink)]',
    },
    {
      label: 'Cooking',
      count: status?.preparing ?? ordersStore.kdsPreparingOrders.length,
      toneClass: 'text-[var(--color-ink)]',
    },
    {
      label: 'Ready',
      count: status?.ready ?? ordersStore.kdsReadyOrders.length,
      toneClass: (status?.ready ?? ordersStore.kdsReadyOrders.length) > 0 ? 'text-[var(--color-accent)]' : 'text-[var(--color-ink)]',
    },
  ]
})

const reportOrders = computed(() =>
  isInvalidRange.value ? [] : (salesReport.value?.orders ?? []),
)

const dailyBreakdown = computed(() =>
  isInvalidRange.value ? [] : (salesReport.value?.daily_breakdown ?? []),
)
const maxDailySales = computed(() =>
  Math.max(...dailyBreakdown.value.map((d) => d.total_sales), 1),
)

const formatMethodLabel = (method?: string | null): string => {
  if (method === 'gcash') return 'GCash'
  if (method === 'card') return 'Card'
  if (method === 'cash') return 'Cash'
  return method || '—'
}

const formatOrderPaymentSummary = (order: Order): string => {
  const charges = (order.payments ?? []).filter((p) => p.type === 'charge')
  if (charges.length > 1) {
    return charges.map((c) => formatMethodLabel(c.payment_method)).join(' + ')
  }
  return formatMethodLabel(charges[0]?.payment_method ?? order.payment_method)
}

const methodBreakdown = computed(() => {
  const methods = salesReport.value?.summary.by_payment_method
  const baseRows = [
    {
      key: 'cash',
      label: 'Cash',
      icon: 'cash',
      count: methods?.cash.count ?? 0,
      amount: methods?.cash.total ?? 0,
      barClass: 'bg-[var(--color-ink)]',
    },
    {
      key: 'gcash',
      label: 'GCash',
      icon: 'smartphone',
      count: methods?.gcash.count ?? 0,
      amount: methods?.gcash.total ?? 0,
      barClass: 'bg-[var(--color-accent)]',
    },
    {
      key: 'card',
      label: 'Card',
      icon: 'credit-card',
      count: methods?.card.count ?? 0,
      amount: methods?.card.total ?? 0,
      barClass: 'bg-[var(--color-pot)]',
    },
  ]

  const sumTotal = baseRows.reduce((s, r) => s + r.amount, 0)
  if (sumTotal <= 0) {
    return baseRows.map((row) => ({ ...row, percent: 0 }))
  }

  // Largest-remainder rounding guarantees Cash + GCash + Card always sum to 100%
  const raw = baseRows.map((row) => {
    const exact = (row.amount / sumTotal) * 100
    const floor = Math.floor(exact)
    return {
      ...row,
      percent: floor,
      remainder: exact - floor,
    }
  })

  let remainderPoints = 100 - raw.reduce((sum, row) => sum + row.percent, 0)
  const order = raw
    .map((row, index) => ({ index, remainder: row.remainder, amount: row.amount }))
    .sort((a, b) => b.remainder - a.remainder || b.amount - a.amount)

  for (const item of order) {
    if (remainderPoints <= 0) break
    const target = raw[item.index]
    if (target) {
      target.percent += 1
      remainderPoints -= 1
    }
  }

  return raw.map(({ remainder: _remainder, ...row }) => row)
})

const topDishes = computed(() =>
  isInvalidRange.value ? [] : (salesReport.value?.items_sold ?? []),
)
const maxTopDishQty = computed(() =>
  Math.max(...topDishes.value.map((d) => d.quantity_sold), 1),
)
const visibleTopDishes = computed(() =>
  showAllDishes.value ? topDishes.value : topDishes.value.slice(0, 4),
)

const csvCell = (val: unknown): string => {
  if (typeof val === 'number') {
    return `"${val}"`
  }
  const raw = String(val ?? '')
  const safe =
    /^[=+\-@\t\r]/.test(raw) && !/^-\d+(\.\d+)?$/.test(raw)
      ? `'${raw}`
      : raw
  return `"${safe.replace(/"/g, '""')}"`
}

const exportSalesCsv = () => {
  if (!salesReport.value) return
  const lines: string[] = [
    ['Servio Sales Report', `${startDate.value} to ${endDate.value}`, 'Philippine Time'].map(csvCell).join(','),
    ['Net Sales', totalRevenue.value.toFixed(2), 'Discounts', discountsTotal.value.toFixed(2), 'Refunds', refundsTotal.value.toFixed(2)].map(csvCell).join(','),
    '',
    ['Date', 'Orders', 'Discounts (PHP)', 'Refunds (PHP)', 'Net Sales (PHP)'].map(csvCell).join(','),
    ...dailyBreakdown.value.map((d) =>
      [d.date, d.order_count, d.discounts_total.toFixed(2), d.refunds_total.toFixed(2), d.total_sales.toFixed(2)].map(csvCell).join(','),
    ),
    '',
    ['Order Ref', 'Table / Type', 'Staff', 'Discount Type', 'Payment Method', 'Total (PHP)', 'Paid At'].map(csvCell).join(','),
    ...reportOrders.value.map((o) =>
      [
        o.order_ref,
        formatOrderTarget(o),
        o.server_name,
        o.discount_type,
        formatOrderPaymentSummary(o),
        Number(o.total).toFixed(2),
        o.paid_at ?? o.created_at,
      ].map(csvCell).join(','),
    ),
  ]

  const blob = new Blob([`\uFEFF${lines.join('\r\n')}`], { type: 'text/csv;charset=utf-8;' })
  const url = URL.createObjectURL(blob)
  const link = document.createElement('a')
  link.href = url
  link.download = `servio-sales-${startDate.value}-to-${endDate.value}.csv`
  document.body.appendChild(link)
  link.click()
  document.body.removeChild(link)
  URL.revokeObjectURL(url)
}

const printReport = () => {
  if (!salesReport.value || isInvalidRange.value) return
  isPrintModalOpen.value = true
}

const lowStockCount = computed(() => menuStore.lowStockItems.length)

const lowStockPreviewText = computed(() => {
  const top = menuStore.lowStockItems.slice(0, 3).map((item) =>
    item.daily_stock === 0 ? `${item.name} (sold out)` : `${item.name} (${item.daily_stock} left)`,
  )
  const remainder = lowStockCount.value - top.length
  return remainder > 0 ? `${top.join(', ')} +${remainder} more` : top.join(', ')
})

const displayedHourBuckets = computed(() => {
  const buckets = reportInsights.value?.hourly_breakdown ?? []
  const hasAny = buckets.some((b) => b.order_count > 0 || b.total_sales > 0)
  if (!hasAny) return []
  return buckets.filter(
    (b) => (b.hour >= 8 && b.hour <= 22) || b.order_count > 0 || b.total_sales > 0,
  )
})

const maxHourlySales = computed(() =>
  Math.max(...displayedHourBuckets.value.map((b) => b.total_sales), 1),
)

const staffBreakdownRows = computed(() => reportInsights.value?.staff_breakdown ?? [])

const formatDurationSeconds = (seconds: number): string => {
  const s = Math.max(0, Math.round(seconds))
  if (s === 0) return '—'
  if (s < 60) return `${s}s`
  const mins = Math.floor(s / 60)
  const rem = s % 60
  return rem > 0 ? `${mins}m ${rem}s` : `${mins}m`
}
</script>
