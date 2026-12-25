<template>
  <main class="servio-page servio-stack">
    <!-- Unified Header & Underline Tabs -->
    <header class="border-b border-[var(--color-line)]">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3">
        <div class="min-w-0">
          <h1 class="servio-page-title text-[var(--color-ink)]">
            {{ authStore.isCashier ? 'Daily Records & Cash Count' : 'Shift & Records' }}
          </h1>
          <p class="text-sm text-[var(--color-muted)]">
            {{ authStore.isCashier ? 'Completed orders, cash drawer count, and daily activity · Today' : 'Completed orders, cash drawer count, and daily activity' }}
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <div
            v-if="branchStore.canSwitchBranches && branchStore.hasMultipleBranches"
            class="flex items-center gap-1.5"
          >
            <label for="audit-branch-filter" class="sr-only">Filter branch</label>
            <select
              id="audit-branch-filter"
              :value="String(branchStore.selectedScope)"
              aria-label="Filter operations branch"
              class="min-h-[36px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-xs sm:text-sm font-semibold text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none cursor-pointer"
              @change="onBranchFilterChange"
            >
              <option value="all">All Branches</option>
              <option v-for="b in branchStore.branches" :key="b.id" :value="String(b.id)">
                {{ b.name }} ({{ b.code }})
              </option>
            </select>
          </div>
          <div v-if="activeTab === 'closeout' && authStore.isAdmin" class="flex items-center gap-1.5">
            <label for="closeout-shift-date" class="text-xs font-medium text-[var(--color-muted)]">
              Shift date
            </label>
            <input
              id="closeout-shift-date"
              v-model="shiftDate"
              type="date"
              class="min-h-[36px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-xs sm:text-sm font-medium tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              @change="loadCloseoutData(true)"
            />
          </div>
          <span
            v-else-if="authStore.isCashier"
            class="px-2.5 py-1.5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-xs font-semibold tabular-nums text-[var(--color-muted)]"
          >
            Today · {{ todayIso }}
          </span>
          <BaseButton
            variant="outline"
            size="sm"
            icon="refresh"
            :loading="activeTab === 'closeout' ? isLoadingCloseout : isLoadingAudit"
            @click="activeTab === 'closeout' ? loadCloseoutData() : loadAuditData()"
          >
            Refresh
          </BaseButton>
        </div>
      </div>

      <nav aria-label="Daily record sections" class="-mb-px flex items-center gap-6 overflow-x-auto" role="tablist">
        <button
          type="button"
          role="tab"
          :aria-selected="activeTab === 'done'"
          class="py-2.5 text-sm font-semibold border-b-2 transition-ui cursor-pointer inline-flex items-center gap-2 whitespace-nowrap"
          :class="
            activeTab === 'done'
              ? 'border-[var(--color-accent)] text-[var(--color-ink)]'
              : 'border-transparent text-[var(--color-muted)] hover:text-[var(--color-ink)]'
          "
          @click="switchToDoneTab"
        >
          <span>Completed Orders</span>
          <span class="text-xs tabular-nums px-1.5 py-0.5 rounded bg-[var(--color-surface-alt)] text-[var(--color-muted)]">
            {{ auditReport?.summary.completed_orders_count ?? 0 }}
          </span>
        </button>

        <button
          type="button"
          role="tab"
          :aria-selected="activeTab === 'closeout'"
          class="py-2.5 text-sm font-semibold border-b-2 transition-ui cursor-pointer inline-flex items-center gap-2 whitespace-nowrap"
          :class="
            activeTab === 'closeout'
              ? 'border-[var(--color-accent)] text-[var(--color-ink)]'
              : 'border-transparent text-[var(--color-muted)] hover:text-[var(--color-ink)]'
          "
          @click="activeTab = 'closeout'"
        >
          <span>Cash Count</span>
          <span class="text-xs tabular-nums px-1.5 py-0.5 rounded bg-[var(--color-surface-alt)] text-[var(--color-muted)]">
            {{ closeouts.length }}
          </span>
        </button>

        <button
          type="button"
          role="tab"
          :aria-selected="activeTab === 'audit'"
          class="py-2.5 text-sm font-semibold border-b-2 transition-ui cursor-pointer inline-flex items-center gap-2 whitespace-nowrap"
          :class="
            activeTab === 'audit'
              ? 'border-[var(--color-accent)] text-[var(--color-ink)]'
              : 'border-transparent text-[var(--color-muted)] hover:text-[var(--color-ink)]'
          "
          @click="switchToAuditTab"
        >
          <span>Refunds &amp; Cancelled</span>
        </button>
      </nav>
    </header>

    <!-- TAB 0: COMPLETED ORDERS -->
    <section v-if="activeTab === 'done'" aria-label="Completed orders" class="space-y-4">
      <div v-if="authStore.isAdmin" class="flex flex-wrap items-center justify-end gap-2">
        <label for="done-start" class="text-xs font-medium text-[var(--color-muted)]">From</label>
        <input
          id="done-start"
          v-model="auditStartDate"
          type="date"
          class="min-h-[36px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-xs sm:text-sm tabular-nums text-[var(--color-ink)]"
          @change="loadAuditData"
        />
        <label for="done-end" class="text-xs font-medium text-[var(--color-muted)]">To</label>
        <input
          id="done-end"
          v-model="auditEndDate"
          type="date"
          class="min-h-[36px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-xs sm:text-sm tabular-nums text-[var(--color-ink)]"
          @change="loadAuditData"
        />
      </div>

      <div class="rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] overflow-hidden">
        <div class="grid grid-cols-2 divide-x divide-[var(--color-line)] border-b border-[var(--color-line)] bg-[var(--color-bg)]/50">
          <div class="px-4 py-3">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-muted)]">
              Marked as Done Orders
            </p>
            <p class="text-lg font-bold tabular-nums text-[var(--color-ink)]">
              {{ auditReport?.summary.completed_orders_count ?? 0 }}
            </p>
          </div>
          <div class="px-4 py-3">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-muted)]">
              Completed Orders Total
            </p>
            <p class="text-lg font-bold tabular-nums text-[var(--color-accent)]">
              {{ formatCurrency(auditReport?.summary.completed_orders_total ?? 0) }}
            </p>
          </div>
        </div>

        <div v-if="(auditReport?.completed_orders?.length ?? 0) === 0" class="px-6 py-10 text-center space-y-1">
          <p class="text-sm font-semibold text-[var(--color-ink)]">No completed orders yet</p>
          <p class="text-xs text-[var(--color-muted)]">
            Once kitchen orders are cooked, served, and finished, they appear here for review.
          </p>
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm text-left">
            <thead>
              <tr class="border-b border-[var(--color-line)] text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
                <th class="py-2.5 px-4">Reference No.</th>
                <th class="py-2.5 px-3">Table / Guest</th>
                <th class="py-2.5 px-3 text-right">Items</th>
                <th class="py-2.5 px-3">Payment</th>
                <th class="py-2.5 px-3 text-right">Total</th>
                <th class="py-2.5 px-3">Marked Done By</th>
                <th class="py-2.5 px-4">Completed At</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--color-line)]">
              <tr
                v-for="done in auditReport?.completed_orders"
                :key="`done-${done.id}`"
                class="hover:bg-[var(--color-bg)]/40 transition-ui"
              >
                <td class="py-2.5 px-4 font-mono font-bold text-[var(--color-ink)] whitespace-nowrap">
                  {{ done.order_ref }}
                </td>
                <td class="py-2.5 px-3 text-[var(--color-ink)] whitespace-nowrap">
                  <span class="font-medium">{{ done.table_label }}</span>
                  <span
                    v-if="done.order_type === 'takeout'"
                    class="ml-1.5 px-1.5 py-0.5 rounded bg-[var(--color-accent-subtle)] text-[var(--color-accent)] text-[11px] font-semibold"
                  >
                    Takeout
                  </span>
                </td>
                <td class="py-2.5 px-3 text-right tabular-nums text-[var(--color-muted)]">
                  {{ done.item_count }}
                </td>
                <td class="py-2.5 px-3 uppercase text-xs font-semibold text-[var(--color-muted)] whitespace-nowrap">
                  {{ done.payment_method || 'Paid' }}
                </td>
                <td class="py-2.5 px-3 text-right tabular-nums font-semibold text-[var(--color-ink)] whitespace-nowrap">
                  {{ formatCurrency(done.total) }}
                </td>
                <td class="py-2.5 px-3 whitespace-nowrap">
                  <span class="font-medium text-[var(--color-ink)]">{{ done.completed_by_name }}</span>
                  <span class="text-xs capitalize text-[var(--color-muted)] ml-1">({{ done.completed_by_role }})</span>
                </td>
                <td class="py-2.5 px-4 tabular-nums text-[var(--color-muted)] whitespace-nowrap">
                  {{ done.completed_at ? formatDateTimePH(done.completed_at) : '—' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>

    <!-- TAB 1: CASH DRAWER CLOSEOUT -->
    <section v-else-if="activeTab === 'closeout'" aria-label="Cash drawer closeout" class="space-y-4">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 items-stretch">
        <!-- Left: Hairline Tender Strip + Ledger Breakdown -->
        <div class="lg:col-span-7 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] overflow-hidden flex flex-col">
          <div class="px-4 py-2.5 border-b border-[var(--color-line)] bg-[var(--color-bg)]/60 flex items-center justify-between gap-2">
            <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
              Register Totals · {{ todaySummary.shift_date }}
            </h2>
            <span class="text-xs font-medium tabular-nums text-[var(--color-muted)]">
              {{ todaySummary.order_count }} settled {{ todaySummary.order_count === 1 ? 'order' : 'orders' }}
            </span>
          </div>

          <!-- Hairline 3-column Tender Summary (Zero dark gimmicky boxes) -->
          <div class="grid grid-cols-3 divide-x divide-[var(--color-line)] border-b border-[var(--color-line)]">
            <div class="px-4 py-3">
              <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-muted)]">
                Expected Cash
              </p>
              <p class="mt-0.5 text-lg sm:text-xl font-bold tabular-nums text-[var(--color-accent)]">
                {{ formatCurrency(todaySummary.expected_cash) }}
              </p>
            </div>
            <div class="px-4 py-3">
              <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-muted)]">
                GCash
              </p>
              <p class="mt-0.5 text-lg sm:text-xl font-bold tabular-nums text-[var(--color-ink)]">
                {{ formatCurrency(todaySummary.expected_gcash) }}
              </p>
            </div>
            <div class="px-4 py-3">
              <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-muted)]">
                Card
              </p>
              <p class="mt-0.5 text-lg sm:text-xl font-bold tabular-nums text-[var(--color-ink)]">
                {{ formatCurrency(todaySummary.expected_card) }}
              </p>
            </div>
          </div>

          <dl class="divide-y divide-[var(--color-line)] text-sm flex-1">
            <div class="px-4 py-2 flex items-center justify-between">
              <dt class="text-[var(--color-muted)]">Gross billing before discounts</dt>
              <dd class="font-medium tabular-nums text-[var(--color-ink)]">{{ formatCurrency(todaySummary.gross_sales) }}</dd>
            </div>
            <div class="px-4 py-2 flex items-center justify-between">
              <dt class="text-[var(--color-muted)]">Senior / PWD / Promo discounts</dt>
              <dd class="font-medium tabular-nums text-[var(--color-ink)]">-{{ formatCurrency(todaySummary.discounts_total) }}</dd>
            </div>
            <div class="px-4 py-2 flex items-center justify-between">
              <dt class="text-[var(--color-muted)]">Refunds issued</dt>
              <dd
                class="font-medium tabular-nums"
                :class="todaySummary.refunds_total > 0 ? 'text-[var(--color-berry-ink)]' : 'text-[var(--color-ink)]'"
              >
                -{{ formatCurrency(todaySummary.refunds_total) }}
              </dd>
            </div>
            <div class="px-4 py-2.5 flex items-center justify-between bg-[var(--color-bg)]/40 font-semibold">
              <dt class="text-[var(--color-ink)]">Net collected sales</dt>
              <dd class="tabular-nums text-[var(--color-ink)]">{{ formatCurrency(todaySummary.net_sales) }}</dd>
            </div>
          </dl>
        </div>

        <!-- Right: Compact Drawer Count Form -->
        <form
          class="lg:col-span-5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] p-4 space-y-3 flex flex-col justify-between"
          @submit.prevent="submitCloseout"
        >
          <div class="space-y-3">
            <div class="flex items-baseline justify-between gap-2">
              <h2 class="text-sm font-semibold text-[var(--color-ink)]">Record drawer count</h2>
              <span class="text-xs tabular-nums text-[var(--color-muted)]">
                Expected drawer: <strong class="text-[var(--color-ink)]">{{ formatCurrency(expectedDrawerTotal) }}</strong>
              </span>
            </div>

            <div class="grid grid-cols-2 gap-3">
              <div class="space-y-1">
                <label for="closeout-float" class="block text-xs font-medium text-[var(--color-muted)]">
                  Opening float (₱)
                </label>
                <input
                  id="closeout-float"
                  v-model.number="openingFloat"
                  type="number"
                  min="0"
                  step="0.01"
                  required
                  class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm font-semibold tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
                />
              </div>

              <div class="space-y-1">
                <label for="closeout-actual" class="block text-xs font-medium text-[var(--color-muted)]">
                  Counted cash (₱)
                </label>
                <input
                  id="closeout-actual"
                  v-model.number="actualCash"
                  type="number"
                  min="0"
                  step="0.01"
                  required
                  class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm font-semibold tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
                />
              </div>
            </div>

            <!-- Quiet Hairline Variance Indicator -->
            <div
              class="px-3 py-2 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] border-l-2 flex items-center justify-between gap-2"
              :class="varianceAccentClass"
            >
              <span class="text-xs font-semibold text-[var(--color-ink)]">{{ varianceLabel }}</span>
              <span class="text-sm font-bold tabular-nums" :class="varianceTextClass">
                {{
                  cashVariance > 0
                    ? `+${formatCurrency(cashVariance)}`
                    : cashVariance < 0
                      ? `-${formatCurrency(Math.abs(cashVariance))}`
                      : formatCurrency(0)
                }}
              </span>
            </div>

            <div class="space-y-1">
              <label for="closeout-notes" class="block text-xs font-medium text-[var(--color-muted)]">
                Handover note
              </label>
              <input
                id="closeout-notes"
                v-model="closeoutNotes"
                type="text"
                maxlength="1000"
                placeholder="Optional note (e.g. Verified GCash batch)"
                class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>
          </div>

          <BaseButton
            type="submit"
            variant="primary"
            size="md"
            icon="check"
            :loading="isSavingCloseout"
            custom-class="w-full"
          >
            Save Cash Count
          </BaseButton>
        </form>
      </div>

      <!-- Closeout Log History (Immediately scannable below) -->
      <section class="rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] overflow-hidden">
        <div class="px-4 py-2.5 border-b border-[var(--color-line)] bg-[var(--color-bg)]/60 flex items-center justify-between gap-2">
          <h2 class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
            Cash Count History
          </h2>
          <span class="text-xs text-[var(--color-muted)] tabular-nums">
            {{ closeouts.length }} {{ closeouts.length === 1 ? 'record' : 'records' }}
          </span>
        </div>

        <div v-if="closeouts.length === 0" class="px-4 py-8 text-center text-sm text-[var(--color-muted)]">
          No cash counts recorded yet. Save today's drawer count above to start your list.
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm text-left">
            <thead>
              <tr class="border-b border-[var(--color-line)] text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
                <th class="py-2.5 px-4">Shift Date</th>
                <th class="py-2.5 px-3">Closed By</th>
                <th class="py-2.5 px-3 text-right">Net Sales</th>
                <th class="py-2.5 px-3 text-right">Expected Drawer</th>
                <th class="py-2.5 px-3 text-right">Counted Cash</th>
                <th class="py-2.5 px-3 text-right">Difference</th>
                <th class="py-2.5 px-4">Notes</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--color-line)]">
              <tr v-for="entry in closeouts" :key="entry.id" class="hover:bg-[var(--color-bg)]/40 transition-ui">
                <td class="py-2.5 px-4 tabular-nums text-[var(--color-ink)] whitespace-nowrap">
                  <span class="font-semibold">{{ entry.shift_date }}</span>
                  <span class="text-xs text-[var(--color-muted)] ml-1.5">{{ formatDateTimePH(entry.closed_at) }}</span>
                </td>
                <td class="py-2.5 px-3 text-[var(--color-ink)] whitespace-nowrap">
                  {{ entry.closed_by_user?.name || 'Manager' }}
                </td>
                <td class="py-2.5 px-3 text-right tabular-nums text-[var(--color-ink)]">
                  {{ formatCurrency(entry.net_sales) }}
                </td>
                <td class="py-2.5 px-3 text-right tabular-nums text-[var(--color-muted)]">
                  {{ formatCurrency(entry.opening_float + entry.expected_cash) }}
                </td>
                <td class="py-2.5 px-3 text-right tabular-nums font-semibold text-[var(--color-ink)]">
                  {{ formatCurrency(entry.actual_cash) }}
                </td>
                <td
                  class="py-2.5 px-3 text-right tabular-nums font-semibold"
                  :class="
                    Math.abs(entry.cash_variance) < 0.01
                      ? 'text-[var(--color-accent)]'
                      : entry.cash_variance > 0
                        ? 'text-[var(--color-ink)]'
                        : 'text-[var(--color-berry-ink)]'
                  "
                >
                  {{
                    entry.cash_variance > 0
                      ? `+${formatCurrency(entry.cash_variance)}`
                      : entry.cash_variance < 0
                        ? `-${formatCurrency(Math.abs(entry.cash_variance))}`
                        : 'Balanced'
                  }}
                </td>
                <td class="py-2.5 px-4 text-[var(--color-muted)] max-w-[28ch] truncate">
                  {{ entry.notes || '—' }}
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </section>

    <!-- TAB 2: REFUNDS, VOIDS & OVERRIDES AUDIT LOG -->
    <section v-else aria-label="Refunds, voids, and overrides log" class="space-y-4">
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
        <div
          class="inline-flex flex-wrap items-center rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] p-0.5"
          role="group"
          aria-label="Filter audit events"
        >
          <button
            v-for="pill in [
              { label: 'All Events', value: 'all' },
              { label: 'Refunds', value: 'refunds' },
              { label: 'Cancellations', value: 'cancellations' },
              { label: 'Table Overrides', value: 'force_clears' },
            ]"
            :key="pill.value"
            type="button"
            class="min-h-[34px] px-3 rounded-[4px] text-xs font-semibold transition-ui cursor-pointer"
            :class="
              auditType === pill.value
                ? 'bg-[#111827] text-white'
                : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'
            "
            @click="() => { auditType = pill.value as AuditFilterType; loadAuditData() }"
          >
            {{ pill.label }}
          </button>
        </div>

        <div v-if="authStore.isAdmin" class="flex flex-wrap items-center gap-2">
          <label for="audit-start" class="text-xs font-medium text-[var(--color-muted)]">From</label>
          <input
            id="audit-start"
            v-model="auditStartDate"
            type="date"
            class="min-h-[36px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-xs sm:text-sm tabular-nums text-[var(--color-ink)]"
            @change="loadAuditData"
          />
          <label for="audit-end" class="text-xs font-medium text-[var(--color-muted)]">To</label>
          <input
            id="audit-end"
            v-model="auditEndDate"
            type="date"
            class="min-h-[36px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-xs sm:text-sm tabular-nums text-[var(--color-ink)]"
            @change="loadAuditData"
          />
        </div>
      </div>

      <!-- Hairline Summary Bar + Table -->
      <div class="rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] overflow-hidden">
        <div class="grid grid-cols-2 sm:grid-cols-4 divide-y sm:divide-y-0 sm:divide-x divide-[var(--color-line)] border-b border-[var(--color-line)] bg-[var(--color-bg)]/50">
          <div class="px-4 py-2.5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-muted)]">Records</p>
            <p class="text-lg font-bold tabular-nums text-[var(--color-ink)]">{{ auditReport?.summary.total_events ?? 0 }}</p>
          </div>
          <div class="px-4 py-2.5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-muted)]">Refunds ({{ auditReport?.summary.refund_count ?? 0 }})</p>
            <p class="text-lg font-bold tabular-nums text-[var(--color-berry-ink)]">
              {{ formatCurrency(auditReport?.summary.refund_amount ?? 0) }}
            </p>
          </div>
          <div class="px-4 py-2.5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-muted)]">Cancellations</p>
            <p class="text-lg font-bold tabular-nums text-[var(--color-honey-ink)]">{{ auditReport?.summary.cancellation_count ?? 0 }}</p>
          </div>
          <div class="px-4 py-2.5">
            <p class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-muted)]">Manual Table Clears</p>
            <p class="text-lg font-bold tabular-nums text-[var(--color-ink)]">{{ auditReport?.summary.force_clear_count ?? 0 }}</p>
          </div>
        </div>

        <div v-if="(auditReport?.events.length ?? 0) === 0" class="px-6 py-10 text-center space-y-1">
          <p class="text-sm font-semibold text-[var(--color-ink)]">No activity recorded</p>
          <p class="text-xs text-[var(--color-muted)]">
            No refunds, cancellations, or manual table clears occurred between {{ auditStartDate }} and {{ auditEndDate }}.
          </p>
        </div>

        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm text-left">
            <thead>
              <tr class="border-b border-[var(--color-line)] text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
                <th class="py-2.5 px-4">Date &amp; Time</th>
                <th class="py-2.5 px-3">Action</th>
                <th class="py-2.5 px-3">Order / Table</th>
                <th class="py-2.5 px-3">Staff Member</th>
                <th class="py-2.5 px-3 text-right">Amount</th>
                <th class="py-2.5 px-4">Reason</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--color-line)]">
              <tr v-for="evt in auditReport?.events" :key="evt.id" class="hover:bg-[var(--color-bg)]/40 transition-ui">
                <td class="py-2.5 px-4 tabular-nums text-[var(--color-muted)] whitespace-nowrap">
                  {{ evt.timestamp ? formatDateTimePH(evt.timestamp) : '—' }}
                </td>
                <td class="py-2.5 px-3 whitespace-nowrap">
                  <span
                    class="inline-flex items-center px-2 py-0.5 rounded text-xs font-semibold"
                    :class="
                      evt.type === 'refund'
                        ? 'bg-[var(--color-berry-bg)] text-[var(--color-berry-ink)]'
                        : evt.type === 'cancellation'
                          ? 'bg-[var(--color-honey-bg)] text-[var(--color-honey-ink)]'
                          : 'bg-[var(--color-bg)] border border-[var(--color-line)] text-[var(--color-ink)]'
                    "
                  >
                    {{ evt.type === 'refund' ? 'Refund' : evt.type === 'cancellation' ? 'Cancellation' : 'Table Cleared' }}
                  </span>
                </td>
                <td class="py-2.5 px-3 whitespace-nowrap">
                  <span class="font-semibold text-[var(--color-ink)] tabular-nums">{{ evt.order_ref || '—' }}</span>
                  <span v-if="evt.table_label" class="text-[var(--color-muted)] ml-1.5">· {{ evt.table_label }}</span>
                </td>
                <td class="py-2.5 px-3 whitespace-nowrap">
                  <span class="font-medium text-[var(--color-ink)]">{{ evt.actor_name }}</span>
                  <span class="text-xs capitalize text-[var(--color-muted)] ml-1">({{ evt.actor_role }})</span>
                </td>
                <td class="py-2.5 px-3 text-right tabular-nums font-semibold text-[var(--color-ink)] whitespace-nowrap">
                  <template v-if="evt.amount !== null">
                    {{ formatCurrency(evt.amount) }}
                    <span v-if="evt.payment_method" class="text-xs uppercase font-normal text-[var(--color-muted)] ml-1">
                      {{ evt.payment_method }}
                    </span>
                  </template>
                  <template v-else>—</template>
                </td>
                <td class="py-2.5 px-4 text-[var(--color-muted)] max-w-[34ch]">{{ evt.reason }}</td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>
    </section>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, watch, onMounted } from 'vue'
import { extractApiErrorMessage } from '@/services/api'
import { reportService } from '@/services/reportService'
import { createShiftCloseout, getShiftCloseouts } from '@/services/shiftService'
import { useAuthStore } from '@/stores/auth'
import { useBranchStore } from '@/stores/branch'
import { useToastStore } from '@/stores/toast'
import type { AuditReport, ShiftCloseout, ShiftCloseoutSummary } from '@/types'
import { formatCurrency, formatDateTimePH, getManilaDateISO } from '@/utils/format'
import BaseButton from '@/components/base/BaseButton.vue'

type AuditFilterType = 'all' | 'refunds' | 'cancellations' | 'force_clears'

const authStore = useAuthStore()
const branchStore = useBranchStore()
const toastStore = useToastStore()

const onBranchFilterChange = (event: Event) => {
  const raw = (event.target as HTMLSelectElement).value
  void branchStore.setBranchScope(raw === 'all' ? 'all' : Number(raw))
}

watch(
  () => branchStore.scopeVersion,
  () => {
    void Promise.all([loadCloseoutData(true), loadAuditData()])
  },
)
const todayIso = getManilaDateISO()
const sevenDaysAgoIso = (() => {
  const d = new Date(`${todayIso}T00:00:00+08:00`)
  d.setDate(d.getDate() - 6)
  return getManilaDateISO(d)
})()

const activeTab = ref<'done' | 'closeout' | 'audit'>('done')

const shiftDate = ref(todayIso)
const isLoadingCloseout = ref(false)
const isSavingCloseout = ref(false)
const openingFloat = ref(0)
const actualCash = ref(0)
const closeoutNotes = ref('')

const createCloseoutKey = () =>
  typeof crypto !== 'undefined' && crypto.randomUUID
    ? crypto.randomUUID()
    : `shift-${Date.now()}-${Math.random().toString(36).slice(2, 10)}`

const closeoutIdempotencyKey = ref(createCloseoutKey())
watch([shiftDate, openingFloat, actualCash, closeoutNotes], () => {
  closeoutIdempotencyKey.value = createCloseoutKey()
})

const todaySummary = ref<ShiftCloseoutSummary>({
  shift_date: todayIso,
  expected_cash: 0,
  expected_gcash: 0,
  expected_card: 0,
  gross_sales: 0,
  discounts_total: 0,
  refunds_total: 0,
  net_sales: 0,
  order_count: 0,
})
const closeouts = ref<ShiftCloseout[]>([])

const expectedDrawerTotal = computed(() =>
  Number((Number(openingFloat.value || 0) + Number(todaySummary.value.expected_cash || 0)).toFixed(2)),
)

const cashVariance = computed(() =>
  Number((Number(actualCash.value || 0) - expectedDrawerTotal.value).toFixed(2)),
)

const varianceLabel = computed(() => {
  if (Math.abs(cashVariance.value) < 0.01) return 'Drawer balanced'
  return cashVariance.value > 0 ? 'Cash over' : 'Cash short'
})

const varianceAccentClass = computed(() => {
  if (Math.abs(cashVariance.value) < 0.01) return 'border-l-[var(--color-accent)]'
  return cashVariance.value > 0 ? 'border-l-[#111827]' : 'border-l-[var(--color-berry)]'
})

const varianceTextClass = computed(() => {
  if (Math.abs(cashVariance.value) < 0.01) return 'text-[var(--color-accent)]'
  return cashVariance.value > 0 ? 'text-[var(--color-ink)]' : 'text-[var(--color-berry-ink)]'
})

const auditStartDate = ref(authStore.isCashier ? todayIso : sevenDaysAgoIso)
const auditEndDate = ref(todayIso)
const auditType = ref<AuditFilterType>('all')
const isLoadingAudit = ref(false)
const auditReport = ref<AuditReport | null>(null)

const loadCloseoutData = async (resetCash: boolean = false) => {
  isLoadingCloseout.value = true
  try {
    const res = await getShiftCloseouts(shiftDate.value)
    todaySummary.value = res.today_summary
    closeouts.value = res.closeouts
    if (resetCash || actualCash.value === 0) {
      actualCash.value = Number((Number(openingFloat.value || 0) + res.today_summary.expected_cash).toFixed(2))
    }
  } catch (err: unknown) {
    toastStore.error('Cash count', extractApiErrorMessage(err, 'Could not load cash count summary.'))
  } finally {
    isLoadingCloseout.value = false
  }
}

const submitCloseout = async () => {
  isSavingCloseout.value = true
  try {
    const saved = await createShiftCloseout({
      shift_date: shiftDate.value,
      opening_float: Number(openingFloat.value || 0),
      actual_cash: Number(actualCash.value || 0),
      notes: closeoutNotes.value.trim() || null,
      idempotencyKey: closeoutIdempotencyKey.value,
    })
    const existingIdx = closeouts.value.findIndex((c) => c.id === saved.id)
    if (existingIdx !== -1) {
      closeouts.value[existingIdx] = saved
    } else {
      closeouts.value.unshift(saved)
    }
    closeoutNotes.value = ''
    closeoutIdempotencyKey.value = createCloseoutKey()
    toastStore.success('Cash count saved', `Recorded drawer count for ${saved.shift_date}.`)
  } catch (err: unknown) {
    toastStore.error('Save failed', extractApiErrorMessage(err, 'Could not save cash count.'))
  } finally {
    isSavingCloseout.value = false
  }
}

const loadAuditData = async () => {
  isLoadingAudit.value = true
  try {
    auditReport.value = await reportService.getAuditLogs(
      auditStartDate.value,
      auditEndDate.value,
      auditType.value,
    )
  } catch (err: unknown) {
    toastStore.error('Activity records', extractApiErrorMessage(err, 'Could not load activity records.'))
  } finally {
    isLoadingAudit.value = false
  }
}

const switchToDoneTab = () => {
  activeTab.value = 'done'
  if (!auditReport.value) {
    void loadAuditData()
  }
}

const switchToAuditTab = () => {
  activeTab.value = 'audit'
  if (!auditReport.value) {
    void loadAuditData()
  }
}

onMounted(() => {
  void Promise.all([loadCloseoutData(), loadAuditData()])
})
</script>
