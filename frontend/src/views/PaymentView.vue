<template>
  <main class="servio-page servio-stack">
    <!-- Header with Clean Typographic Step Rail -->
    <header class="flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="space-y-1 min-w-0">
        <div class="flex flex-wrap items-center gap-1.5 text-xs sm:text-sm">
          <button
            v-if="authStore.canManageTables"
            type="button"
            class="min-h-[36px] -ml-2 px-2.5 rounded-[var(--radius-input)] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] font-semibold inline-flex items-center transition-ui cursor-pointer"
            @click="router.push('/tables')"
          >
            <span>1. Tables</span>
          </button>
          <span v-if="authStore.canManageTables" class="text-[var(--color-line-strong)] font-mono" aria-hidden="true">/</span>
          <button
            type="button"
            class="min-h-[36px] px-2.5 rounded-[var(--radius-input)] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] font-semibold inline-flex items-center transition-ui cursor-pointer"
            @click="goBackToTakeOrder"
          >
            <span>2. Take Order</span>
          </button>
          <span class="text-[var(--color-line-strong)] font-mono" aria-hidden="true">/</span>
          <span class="px-2.5 py-0.5 rounded-[var(--radius-input)] bg-[var(--color-accent-subtle)] text-[var(--color-accent)] font-bold">
            3. Pay &amp; Send to Kitchen
          </span>
        </div>

        <h1 class="servio-page-title text-[var(--color-ink)]">
          Pay Bill &amp; Receipts
        </h1>
        <p class="servio-compact-hide-sub text-sm sm:text-base text-[var(--color-muted)] text-pretty">
          Pay first, dine after — once payment is confirmed, the order goes straight to the kitchen.
        </p>
      </div>

      <div class="flex flex-wrap items-center gap-2 shrink-0">
        <BaseButton
          variant="primary"
          size="md"
          icon="plus"
          @click="startNewOrder"
        >
          New Order
        </BaseButton>
        <BaseButton
          variant="outline"
          size="md"
          :icon="authStore.canManageTables ? 'table' : 'clock'"
          @click="router.push(authStore.canManageTables ? '/tables' : '/orders')"
        >
          {{ authStore.canManageTables ? 'Back to Tables' : 'View Orders' }}
        </BaseButton>
      </div>
    </header>

    <!-- Cashier Reference Number Lookup Bar -->
    <section
      aria-label="Find order by reference number"
      class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] p-3 sm:p-4 space-y-2.5"
    >
      <form class="flex flex-col sm:flex-row sm:items-end gap-2.5 sm:gap-3" @submit.prevent="handleReferenceLookup">
        <div class="flex-1 min-w-0 space-y-1">
          <label
            for="cashier-ref-lookup"
            class="block text-xs font-semibold uppercase tracking-[0.08em] text-[var(--color-muted)]"
          >
            Enter Customer Order Reference Number
          </label>
          <div class="relative">
            <input
              id="cashier-ref-lookup"
              v-model="refSearchInput"
              type="text"
              autocomplete="off"
              placeholder="e.g. ORD-1001 or 1001"
              class="w-full min-h-[42px] pl-3.5 pr-10 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm sm:text-base font-mono font-semibold text-[var(--color-ink)] uppercase placeholder:normal-case placeholder:font-sans placeholder:font-normal focus:border-[var(--color-accent)] focus:outline-none"
              @input="refLookupFeedback = null"
            />
            <button
              v-if="refSearchInput"
              type="button"
              aria-label="Clear reference search"
              class="absolute right-2 top-1/2 -translate-y-1/2 w-8 h-8 rounded-[var(--radius-input)] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] inline-flex items-center justify-center cursor-pointer"
              @click="refSearchInput = ''; refLookupFeedback = null"
            >
              ×
            </button>
          </div>
        </div>

        <BaseButton
          type="submit"
          variant="dark"
          size="md"
          icon="search"
          :loading="isLookingUpRef"
          :disabled="!refSearchInput.trim()"
        >
          Find Order
        </BaseButton>
      </form>

      <div
        v-if="refLookupFeedback"
        role="status"
        class="px-3.5 py-2.5 rounded-[var(--radius-input)] border text-sm flex flex-wrap items-center justify-between gap-2"
        :class="
          refLookupFeedback.tone === 'error'
            ? 'bg-[var(--color-berry-bg)] border-[var(--color-berry)]/40 text-[var(--color-berry-ink)] font-semibold'
            : 'bg-[var(--color-honey-bg)] border-[var(--color-honey)]/45 text-[var(--color-honey-ink)] font-medium'
        "
      >
        <span>{{ refLookupFeedback.message }}</span>
        <BaseButton
          v-if="refLookupFeedback.paidOrder"
          variant="outline"
          size="sm"
          icon="printer"
          @click="receiptOrder = refLookupFeedback.paidOrder"
        >
          View Receipt
        </BaseButton>
      </div>
    </section>

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 xl:gap-5 items-start">
      <!-- Left Column: Unpaid Orders Awaiting Payment + Recent Paid Receipts -->
      <section aria-label="Orders waiting for payment" class="lg:col-span-4 space-y-4">
        <div class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] overflow-hidden">
          <div class="px-5 py-4 border-b border-[var(--color-line)] flex items-center justify-between">
            <h2 class="font-display text-lg font-bold text-[var(--color-ink)]">
              Waiting for Payment
            </h2>
            <span
              class="px-2.5 py-0.5 rounded-[var(--radius-input)] text-sm font-bold tabular-nums"
              :class="unpaidOrders.length > 0 ? 'bg-[var(--color-honey-bg)] text-[var(--color-honey-ink)]' : 'bg-[var(--color-surface-alt)] text-[var(--color-muted)]'"
            >
              {{ unpaidOrders.length }}
            </span>
          </div>

          <div
            v-if="ordersStore.isLoading && unpaidOrders.length === 0"
            class="px-5 py-10 text-center space-y-2"
          >
            <p class="text-sm font-medium text-[var(--color-muted)]">
              Loading unpaid orders...
            </p>
          </div>

          <div
            v-else-if="unpaidOrders.length === 0"
            class="px-5 py-10 text-center space-y-2"
          >
            <p class="font-display text-lg font-bold text-[var(--color-ink)]">
              No unpaid orders
            </p>
            <p class="text-sm text-[var(--color-muted)] text-pretty">
              Every active order has been paid and sent to the kitchen. Pick a table to start a new order.
            </p>
            <div class="pt-2">
              <BaseButton
                variant="primary"
                size="sm"
                :icon="authStore.canManageTables ? 'table' : 'dish'"
                @click="router.push(authStore.canManageTables ? '/tables' : '/pos')"
              >
                {{ authStore.canManageTables ? 'Choose a Table' : 'New Take Order' }}
              </BaseButton>
            </div>
          </div>

          <ul v-else class="divide-y divide-[var(--color-line)]">
            <li v-for="order in unpaidOrders" :key="order.id">
              <button
                type="button"
                class="w-full min-h-[72px] px-5 py-3.5 text-left flex items-center justify-between gap-3 transition-ui cursor-pointer"
                :class="
                  selectedOrder?.id === order.id
                    ? 'bg-[var(--color-accent-subtle)]'
                    : 'hover:bg-[var(--color-surface-alt)]/70'
                "
                @click="selectOrder(order.id)"
              >
                <div class="min-w-0 space-y-1">
                  <div class="flex items-center gap-2 flex-wrap">
                    <span class="font-display font-bold text-base text-[var(--color-ink)] truncate">
                      {{ formatOrderTarget(order) }}
                    </span>
                    <span
                      v-if="order.order_type === 'takeout'"
                      class="px-2 py-0.5 rounded-[var(--radius-input)] bg-[var(--color-accent-subtle)] text-[var(--color-accent)] text-xs font-bold"
                    >
                      Takeout
                    </span>
                    <span class="text-sm text-[var(--color-muted)] tabular-nums">
                      #{{ order.order_ref.replace(/^#?ORD-?/i, '') }}
                    </span>
                  </div>
                  <div class="flex items-center gap-1.5 flex-wrap">
                    <span class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded-[var(--radius-input)] bg-[var(--color-honey-bg)] text-[var(--color-honey-ink)] text-sm font-semibold">
                      <BaseIcon name="clock" :size="13" />
                      <span>Unpaid</span>
                    </span>
                    <span
                      v-if="order.discount_amount > 0"
                      class="px-2 py-0.5 rounded-[var(--radius-input)] bg-[var(--color-leaf-bg)] text-[var(--color-leaf-ink)] text-xs font-semibold"
                    >
                      {{ order.discount_type === 'senior' ? 'SC 20%' : order.discount_type === 'pwd' ? 'PWD 20%' : 'Promo' }}
                    </span>
                  </div>
                </div>

                <div class="text-right shrink-0">
                  <p class="text-base font-bold tabular-nums text-[var(--color-ink)]">
                    {{ formatCurrency(order.total) }}
                  </p>
                  <p class="text-sm text-[var(--color-muted)] tabular-nums">
                    {{
                      order.items.reduce((s, i) => s + i.quantity, 0) === 1
                        ? '1 item'
                        : `${order.items.reduce((s, i) => s + i.quantity, 0)} items`
                    }}
                  </p>
                </div>
              </button>
            </li>
          </ul>
        </div>

        <!-- Recent Paid Receipts (Progressive disclosure — collapsed by default) -->
        <div
          v-if="ordersStore.paidOrders.length > 0"
          class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] overflow-hidden"
        >
          <button
            type="button"
            class="w-full px-5 py-3.5 border-b border-[var(--color-line)] flex items-center justify-between gap-2 cursor-pointer hover:bg-[var(--color-surface-alt)] transition-ui"
            :aria-expanded="showRecentReceipts"
            @click="showRecentReceipts = !showRecentReceipts"
          >
            <h2 class="text-sm font-semibold text-[var(--color-muted)]">
              Recent receipts ({{ ordersStore.paidOrders.length }})
            </h2>
            <BaseIcon :name="showRecentReceipts ? 'chevron-up' : 'chevron-down'" :size="15" custom-class="text-[var(--color-muted)]" />
          </button>
          <ul v-if="showRecentReceipts" class="divide-y divide-[var(--color-line)]">
            <li
              v-for="paid in ordersStore.paidOrders.slice(0, 5)"
              :key="paid.id"
              class="px-5 py-3 flex items-center justify-between gap-3"
            >
              <div class="min-w-0">
                <p class="text-sm font-bold text-[var(--color-ink)] tabular-nums truncate">
                  {{ formatOrderTarget(paid) }} · #{{ paid.order_ref.replace(/^#?ORD-?/i, '') }}
                </p>
                <p class="text-sm text-[var(--color-muted)] tabular-nums">
                  {{ formatPaidSummary(paid) }} · {{ formatCurrency(paid.total) }}
                </p>
              </div>
              <BaseButton
                variant="outline"
                size="sm"
                icon="printer"
                @click="receiptOrder = paid"
              >
                Receipt
              </BaseButton>
            </li>
          </ul>
        </div>
      </section>

      <!-- Right Column: Checkout Desk (Single-column on mobile/tablet, side-by-side items + payment on xl+) -->
      <section aria-label="Checkout register" class="lg:col-span-8">
        <div
          v-if="ordersStore.isLoading && !selectedOrder"
          class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] px-6 py-16 text-center"
        >
          <p class="text-base font-medium text-[var(--color-muted)]">
            Loading bill summary...
          </p>
        </div>

        <div
          v-else-if="!selectedOrder"
          class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] px-6 py-16 text-center space-y-2"
        >
          <div class="w-12 h-12 mx-auto rounded-[var(--radius-input)] bg-[var(--color-surface-alt)] text-[var(--color-muted)] flex items-center justify-center mb-3">
            <BaseIcon name="receipt" :size="22" />
          </div>
          <p class="font-display text-xl font-bold text-[var(--color-ink)]">
            All orders are paid
          </p>
          <p class="text-base text-[var(--color-muted)] prose-measure mx-auto">
            Take a new order from Tables and you will come straight here to collect payment before cooking starts.
          </p>
        </div>

        <div
          v-else
          class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] overflow-hidden"
        >
          <!-- Dominant Amount Due Header -->
          <div class="px-4 sm:px-5 py-3.5 bg-[var(--color-bg)] border-b border-[var(--color-line)] flex flex-wrap items-center justify-between gap-2.5">
            <div>
              <span class="label-tracked text-[var(--color-muted)]">
                Amount to pay · {{ selectedOrder.order_ref }} · {{ formatOrderTarget(selectedOrder) }}
              </span>
              <p class="mt-0.5 servio-total-numeral text-xl sm:text-2xl font-bold text-[var(--color-accent)]">
                {{ formatCurrency(selectedOrder.total) }}
              </p>
            </div>

            <div class="flex items-center gap-2 flex-wrap">
              <span
                v-if="selectedOrder.order_type === 'takeout'"
                class="px-2.5 py-1 rounded-[var(--radius-input)] bg-[var(--color-accent-subtle)] text-[var(--color-accent)] text-xs sm:text-sm font-bold"
              >
                Takeout
              </span>
              <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-[var(--radius-input)] bg-[var(--color-honey-bg)] border border-[var(--color-honey)]/50 text-[var(--color-honey-ink)] text-xs sm:text-sm font-semibold">
                <BaseIcon name="clock" :size="14" />
                <span>Pay before cooking</span>
              </span>
            </div>
          </div>

          <div class="grid grid-cols-1 xl:grid-cols-12 divide-y xl:divide-y-0 xl:divide-x divide-[var(--color-line)] items-start">
          <!-- Itemized Order Review -->
          <div class="xl:col-span-6 p-4 sm:p-5">
            <div class="flex items-center justify-between gap-2 pb-1.5">
              <span class="label-tracked text-[var(--color-muted)]">Order items</span>
              <BaseButton
                variant="outline"
                size="sm"
                icon="note"
                :disabled="ordersStore.isSubmitting"
                @click="editUnpaidOrder"
              >
                Override Order
              </BaseButton>
            </div>
            <ul class="divide-y divide-[var(--color-line)]/70">
              <li
                v-for="(item, idx) in selectedOrder.items"
                :key="`${item.menu_item_id}-${idx}`"
                class="py-1.5 space-y-1 text-sm sm:text-base"
              >
                <div class="flex items-baseline justify-between gap-3">
                  <span class="min-w-0 truncate text-[var(--color-ink)]">
                    <strong class="tabular-nums text-[var(--color-accent)] mr-2">{{ item.quantity }}×</strong>
                    {{ item.name }}
                  </span>
                  <span class="tabular-nums font-semibold text-[var(--color-ink)] text-right shrink-0">
                    {{ formatCurrency(item.unit_price * item.quantity) }}
                  </span>
                </div>
                <p
                  v-if="item.notes"
                  class="ml-7 px-2.5 py-1 rounded-[var(--radius-input)] bg-[var(--color-honey-bg)] text-[var(--color-honey-ink)] text-sm font-semibold inline-block"
                >
                  Note: {{ item.notes }}
                </p>
              </li>
            </ul>

            <!-- Subtotal, Discount & VAT Breakdown + Pre-payment BIR Discount Adjuster -->
            <div class="pt-3 mt-2 border-t border-[var(--color-line)] space-y-1.5 text-sm">
              <div class="flex justify-between text-[var(--color-muted)]">
                <span>Subtotal</span>
                <span class="tabular-nums font-semibold text-[var(--color-ink)]">
                  {{ formatCurrency(selectedOrder.subtotal) }}
                </span>
              </div>
              <div
                v-if="selectedOrder.discount_amount > 0"
                class="flex justify-between text-[var(--color-leaf-ink)] font-semibold"
              >
                <span>{{ formatDiscountLabel(selectedOrder.discount_type) }}</span>
                <span class="tabular-nums">-{{ formatCurrency(selectedOrder.discount_amount) }}</span>
              </div>
              <div v-if="settingsStore.vatEnabled || selectedOrder.vat_amount > 0" class="flex justify-between text-[var(--color-muted)]">
                <span>
                  {{
                    selectedOrder.discount_type === 'senior' || selectedOrder.discount_type === 'pwd'
                      ? 'VAT (Exempt)'
                      : 'VAT (12% included)'
                  }}
                </span>
                <span class="tabular-nums">{{ formatCurrency(selectedOrder.vat_amount) }}</span>
              </div>
              <div v-else class="flex justify-between text-[var(--color-muted)]">
                <span>Tax Status</span>
                <span>Non-VAT</span>
              </div>
              <div
                v-if="selectedOrder.service_charge && selectedOrder.service_charge > 0"
                class="flex justify-between text-[var(--color-muted)]"
              >
                <span>Service charge</span>
                <span class="tabular-nums font-semibold text-[var(--color-ink)]">
                  {{ formatCurrency(selectedOrder.service_charge) }}
                </span>
              </div>

              <div class="pt-2">
                <button
                  type="button"
                  class="text-sm font-semibold text-[var(--color-accent)] hover:underline cursor-pointer"
                  :aria-expanded="showDiscountPanel"
                  @click="toggleDiscountPanel"
                >
                  {{
                    showDiscountPanel
                      ? 'Hide discount options'
                      : selectedOrder.discount_type !== 'none'
                        ? `Change discount (${formatDiscountLabel(selectedOrder.discount_type)})`
                        : '+ Apply Senior / PWD / Promo discount'
                  }}
                </button>

                <div
                  v-if="showDiscountPanel"
                  class="mt-2.5 p-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] space-y-2.5"
                >
                  <div class="grid grid-cols-2 sm:grid-cols-4 gap-1.5">
                    <button
                      v-for="opt in discountOptions"
                      :key="opt.value"
                      type="button"
                      :aria-pressed="draftDiscountType === opt.value"
                      class="min-h-[38px] px-2.5 rounded-[var(--radius-input)] border text-sm font-semibold transition-ui cursor-pointer"
                      :class="
                        draftDiscountType === opt.value
                          ? 'bg-[var(--color-ink)] text-[var(--color-surface)] border-[var(--color-ink)]'
                          : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
                      "
                      @click="draftDiscountType = opt.value"
                    >
                      {{ opt.label }}
                    </button>
                  </div>

                  <div v-if="draftDiscountType === 'promo'" class="space-y-2">
                    <div v-if="activePromos.length > 0" class="flex flex-wrap gap-1.5">
                      <button
                        v-for="promo in activePromos"
                        :key="promo.id"
                        type="button"
                        :disabled="promo.min_order_amount > 0 && selectedOrder.subtotal < promo.min_order_amount"
                        class="px-2.5 py-1.5 rounded-[var(--radius-input)] text-xs font-semibold border transition-ui cursor-pointer disabled:opacity-45 disabled:cursor-not-allowed"
                        :class="
                          selectedPromoId === promo.id
                            ? 'bg-[var(--color-accent-subtle)] text-[var(--color-accent)] border-[var(--color-accent)]'
                            : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
                        "
                        @click="applyPresetPromo(promo)"
                      >
                        {{ promo.name }}
                        ({{ promo.discount_type === 'percent' ? `${promo.value}%` : formatCurrency(promo.value) }})
                      </button>
                    </div>
                    <div class="flex items-center gap-2">
                      <label for="checkout-promo-amt" class="text-sm font-semibold text-[var(--color-muted)] shrink-0">
                        Amount (₱)
                      </label>
                      <input
                        id="checkout-promo-amt"
                        v-model.number="draftPromoAmount"
                        type="number"
                        min="0"
                        :max="selectedOrder.subtotal"
                        step="1"
                        class="flex-1 min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-sm font-bold tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
                      />
                    </div>
                  </div>

                  <div class="flex items-center justify-between gap-2 text-sm">
                    <span class="text-[var(--color-muted)]">
                      New total:
                      <strong class="tabular-nums text-[var(--color-ink)]">
                        {{ formatCurrency(previewDiscountPricing.total) }}
                      </strong>
                    </span>
                    <BaseButton
                      variant="primary"
                      size="sm"
                      :loading="ordersStore.isSubmitting"
                      :disabled="ordersStore.isSubmitting"
                      @click="applyCheckoutDiscount"
                    >
                      Apply discount
                    </BaseButton>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Step 1: Payment Method Trigger (Opens Focused Settlement Modal) -->
          <div class="xl:col-span-6 p-4 sm:p-5 flex flex-col justify-between gap-4">
            <div class="space-y-3">
              <div class="flex items-center justify-between gap-2">
                <span class="block label-tracked text-[var(--color-muted)]">
                  1. Choose payment method
                </span>
                <button
                  type="button"
                  class="min-h-[34px] px-2.5 rounded-[var(--radius-input)] border border-[var(--color-line)] bg-[var(--color-bg)] text-xs sm:text-sm font-semibold text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:border-[var(--color-line-strong)] whitespace-nowrap shrink-0 transition-ui cursor-pointer"
                  @click="openSplitModal"
                >
                  Split payment
                </button>
              </div>

              <div class="grid grid-cols-3 gap-2.5">
                <button
                  v-for="method in paymentMethods"
                  :key="method.value"
                  type="button"
                  class="min-h-[64px] px-3 py-3 rounded-[var(--radius-input)] border flex flex-col items-center justify-center gap-1.5 transition-ui cursor-pointer bg-[var(--color-bg)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-accent)] hover:bg-[var(--color-accent-subtle)]/45 font-semibold"
                  @click="openMethodModal(method.value)"
                >
                  <BaseIcon :name="method.icon" :size="20" />
                  <span class="text-sm">{{ method.label }}</span>
                </button>
              </div>

              <p class="text-xs sm:text-sm text-[var(--color-muted)] leading-relaxed">
                Tap <strong class="text-[var(--color-ink)]">Cash</strong>, <strong class="text-[var(--color-ink)]">GCash</strong>, <strong class="text-[var(--color-ink)]">Card</strong>, or <strong class="text-[var(--color-ink)]">Split payment</strong> to enter payment details in a popup window.
              </p>
            </div>

            <!-- Quiet Cancel Unpaid Order option if guest changes mind before paying -->
            <div class="pt-3 border-t border-[var(--color-line)] flex flex-wrap items-center justify-between gap-2">
              <span class="text-xs sm:text-sm text-[var(--color-muted)]">
                Guest changed their mind?
              </span>
              <BaseButton
                variant="ghost"
                size="sm"
                custom-class="whitespace-nowrap shrink-0"
                :disabled="ordersStore.isSubmitting"
                @click="handleCancelUnpaid"
              >
                Cancel unpaid order
              </BaseButton>
            </div>
          </div>
          </div>
        </div>
      </section>
    </div>

    <!-- Zero-Scroll Payment Settlement Dialog (Opens when choosing Cash / GCash / Card / Split) -->
    <BaseDialog
      :model-value="isPaymentModalOpen && Boolean(selectedOrder)"
      :title="paymentModalTitle"
      :subtitle="paymentModalSubtitle"
      :max-width="isSplitMode ? 'lg' : 'md'"
      @update:model-value="(open) => { if (!open && !ordersStore.isSubmitting) closePaymentModal() }"
    >
      <form
        v-if="selectedOrder"
        id="payment-settle-form"
        class="space-y-3"
        @submit.prevent="handleConfirmPayment"
      >
        <!-- Single Tender: Cash -->
        <template v-if="!isSplitMode && selectedMethod === 'cash'">
          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div class="px-3.5 py-2.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] flex items-baseline justify-between gap-2">
              <span class="text-xs sm:text-sm font-medium text-[var(--color-muted)]">Bill total</span>
              <span class="text-base sm:text-lg font-bold tabular-nums text-[var(--color-ink)]">
                {{ formatCurrency(selectedOrder.total) }}
              </span>
            </div>

            <div
              class="px-3.5 py-2.5 rounded-[var(--radius-input)] border flex items-baseline justify-between gap-2"
              :class="
                isCashSufficient
                  ? 'bg-[var(--color-leaf-bg)] border-[var(--color-leaf)]/45 text-[var(--color-leaf-ink)]'
                  : 'bg-[var(--color-berry-bg)] border-[var(--color-berry)]/40 text-[var(--color-berry-ink)]'
              "
            >
              <span class="text-xs sm:text-sm font-semibold">
                {{ isCashSufficient ? 'Change due' : 'Still needed' }}
              </span>
              <span class="text-base sm:text-lg font-bold tabular-nums text-right">
                {{ formatCurrency(Math.abs((cashTendered || 0) - selectedOrder.total)) }}
              </span>
            </div>
          </div>

          <div class="space-y-1.5">
            <span class="block text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
              Quick cash presets
            </span>
            <div class="grid grid-cols-2 sm:grid-cols-4 gap-2">
              <button
                v-for="preset in cashPresets"
                :key="preset.label"
                type="button"
                class="min-h-[40px] px-3 rounded-[var(--radius-input)] border text-sm font-bold tabular-nums transition-ui cursor-pointer"
                :class="
                  cashTendered === preset.amount
                    ? 'bg-[var(--color-ink)] text-[var(--color-surface)] border-[var(--color-ink)]'
                    : 'bg-[var(--color-bg)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
                "
                @click="cashTendered = preset.amount"
              >
                {{ preset.label }}
              </button>
            </div>
          </div>

          <div class="space-y-1">
            <label for="cash-input" class="block text-xs sm:text-sm font-semibold text-[var(--color-ink)]">
              Cash received (₱)
            </label>
            <div class="relative">
              <span class="absolute left-3.5 top-1/2 -translate-y-1/2 text-base font-bold text-[var(--color-muted)]">
                ₱
              </span>
              <input
                id="cash-input"
                v-model.number="cashTendered"
                type="number"
                min="0"
                step="0.01"
                inputmode="decimal"
                placeholder="0.00"
                class="w-full min-h-[44px] pl-9 pr-4 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-lg font-bold tabular-nums text-right text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>
          </div>
        </template>

        <!-- Single Tender: GCash / Card -->
        <template v-else-if="!isSplitMode && selectedMethod">
          <div class="px-4 py-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] space-y-1">
            <div class="flex items-baseline justify-between gap-2">
              <p class="text-sm sm:text-base font-bold text-[var(--color-ink)]">
                Exact {{ selectedMethod === 'gcash' ? 'GCash' : 'Card' }} payment
              </p>
              <span class="text-lg font-bold tabular-nums text-[var(--color-accent)]">
                {{ formatCurrency(selectedOrder.total) }}
              </span>
            </div>
            <p class="text-xs sm:text-sm text-[var(--color-muted)]">
              Verify the guest's {{ selectedMethod === 'gcash' ? 'GCash confirmation' : 'card approval slip' }} before confirming.
            </p>
          </div>

          <div class="space-y-1">
            <label for="single-ref-input" class="block text-xs sm:text-sm font-semibold text-[var(--color-ink)]">
              Reference / approval no. (optional)
            </label>
            <input
              id="single-ref-input"
              v-model="singleReferenceNo"
              type="text"
              maxlength="100"
              :placeholder="selectedMethod === 'gcash' ? 'e.g. GCASH-123456' : 'e.g. AUTH-9876'"
              class="w-full min-h-[42px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] placeholder:text-[var(--color-muted)] focus:border-[var(--color-accent)] focus:outline-none"
            />
          </div>
        </template>

        <!-- Split Tender Mode (2-column compact layout fits up to 4 tenders without scrollbar) -->
        <template v-else-if="isSplitMode">
          <div class="grid grid-cols-1 md:grid-cols-2 gap-2.5">
            <div
              v-for="(leg, idx) in splitLegs"
              :key="idx"
              class="p-2.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] space-y-2"
            >
              <div class="flex items-center justify-between gap-2">
                <span class="text-xs font-bold uppercase tracking-wider text-[var(--color-ink)]">
                  Payment {{ idx + 1 }}
                </span>
                <button
                  v-if="splitLegs.length > 2"
                  type="button"
                  class="text-xs font-semibold text-[var(--color-berry-ink)] hover:underline cursor-pointer"
                  @click="removeSplitLeg(idx)"
                >
                  Remove
                </button>
              </div>

              <div class="grid grid-cols-2 gap-2">
                <div>
                  <label :for="`split-method-${idx}`" class="sr-only">Payment method</label>
                  <BaseSelect
                    :id="`split-method-${idx}`"
                    :model-value="leg.payment_method"
                    :options="splitMethodSelectOptions"
                    aria-label="Split payment method"
                    @update:model-value="(val) => { leg.payment_method = val as PaymentMethod }"
                  />
                </div>

                <div class="relative">
                  <label :for="`split-amount-${idx}`" class="sr-only">Amount in PHP</label>
                  <span class="absolute left-3 top-1/2 -translate-y-1/2 text-xs font-bold text-[var(--color-muted)]">
                    ₱
                  </span>
                  <input
                    :id="`split-amount-${idx}`"
                    v-model.number="leg.amount_paid"
                    type="number"
                    min="0"
                    step="0.01"
                    inputmode="decimal"
                    placeholder="0.00"
                    class="w-full min-h-[40px] pl-7 pr-2.5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-sm font-bold tabular-nums text-right text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
                  />
                </div>
              </div>

              <input
                v-if="leg.payment_method !== 'cash'"
                v-model="leg.reference_no"
                type="text"
                maxlength="100"
                :placeholder="leg.payment_method === 'gcash' ? 'GCash ref no. (optional)' : 'Card approval no. (optional)'"
                class="w-full min-h-[36px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-xs text-[var(--color-ink)] placeholder:text-[var(--color-muted)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>
          </div>

          <div class="flex flex-wrap items-center justify-between gap-2 pt-0.5">
            <div class="flex flex-wrap items-center gap-2">
              <BaseButton
                v-if="splitLegs.length < 4"
                variant="outline"
                size="sm"
                icon="plus"
                @click="addSplitLeg"
              >
                Add payment
              </BaseButton>
              <BaseButton
                v-if="splitRemaining > 0"
                variant="ghost"
                size="sm"
                @click="fillLastLegRemaining"
              >
                Fill remaining ({{ formatCurrency(splitRemaining) }})
              </BaseButton>
            </div>

            <div
              class="px-3 py-1.5 rounded-[var(--radius-input)] border flex items-baseline gap-2.5"
              :class="
                canConfirmPayment
                  ? 'bg-[var(--color-leaf-bg)] border-[var(--color-leaf)]/45 text-[var(--color-leaf-ink)]'
                  : 'bg-[var(--color-berry-bg)] border-[var(--color-berry)]/40 text-[var(--color-berry-ink)]'
              "
            >
              <span class="text-xs sm:text-sm font-semibold">{{ splitStatusText }}</span>
              <span class="text-sm sm:text-base font-bold tabular-nums">{{ formatCurrency(splitDeltaDisplay) }}</span>
            </div>
          </div>

          <p v-if="splitValidationNote" class="text-xs font-semibold text-[var(--color-berry-ink)]">
            {{ splitValidationNote }}
          </p>
        </template>
      </form>

      <template v-if="selectedOrder" #footer>
        <BaseButton
          variant="outline"
          size="md"
          :disabled="ordersStore.isSubmitting"
          @click="closePaymentModal"
        >
          Cancel
        </BaseButton>
        <BaseButton
          type="submit"
          form="payment-settle-form"
          variant="primary"
          size="md"
          icon="check"
          :disabled="!canConfirmPayment || ordersStore.isSubmitting"
          :loading="ordersStore.isSubmitting"
        >
          {{
            ordersStore.isSubmitting
              ? 'Confirming payment...'
              : isSplitMode
                ? `Confirm Split ${formatCurrency(selectedOrder.total)} & Send to Kitchen`
                : `Confirm ${formatCurrency(selectedOrder.total)} & Send to Kitchen`
          }}
        </BaseButton>
      </template>
    </BaseDialog>

    <!-- 80mm Receipt Dialog -->
    <BaseDialog
      :model-value="Boolean(receiptOrder)"
      title="Paid & Sent to Kitchen"
      subtitle="Give this receipt to the guest — the kitchen is now preparing their order."
      max-width="sm"
      @update:model-value="(open) => { if (!open) closeReceipt() }"
    >
      <ReceiptView
        v-if="receiptOrder"
        :order="receiptOrder"
        hide-actions
        @close="closeReceipt"
      />
      <template v-if="receiptOrder" #footer>
        <BaseButton variant="outline" size="md" @click="closeReceipt">
          Done
        </BaseButton>
        <BaseButton variant="primary" size="md" icon="printer" @click="printVisibleReceipt">
          Print receipt
        </BaseButton>
      </template>
    </BaseDialog>
  </main>
</template>

<script setup lang="ts">
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import type { DiscountType, Order, OrderType, PaymentLegInput, PaymentMethod, Promo } from '@/types'
import { useOrdersStore } from '@/stores/orders'
import { useTablesStore } from '@/stores/tables'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useSettingsStore } from '@/stores/settings'
import { useToastStore } from '@/stores/toast'
import { extractApiErrorMessage } from '@/services/api'
import { getPromos } from '@/services/promoService'
import { formatCurrency, formatOrderTarget } from '@/utils/format'
import { computeBirPricing, formatDiscountLabel } from '@/utils/pricing'
import { printReceiptFast } from '@/utils/thermalPrinter'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'
import BaseSelect from '@/components/base/BaseSelect.vue'
import type { SelectOption } from '@/components/base/BaseSelect.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import ReceiptView from '@/components/ReceiptView.vue'

const route = useRoute()
const router = useRouter()
const ordersStore = useOrdersStore()
const tablesStore = useTablesStore()
const authStore = useAuthStore()
const cartStore = useCartStore()
const settingsStore = useSettingsStore()
const toastStore = useToastStore()

const activePromos = ref<Promo[]>([])
const selectedPromoId = ref<number | null>(null)
const refSearchInput = ref('')
const isLookingUpRef = ref(false)
const refLookupFeedback = ref<{ tone: 'info' | 'error'; message: string; paidOrder?: Order } | null>(null)

const selectedOrderId = ref<number | null>(null)
const selectedMethod = ref<PaymentMethod | null>(null)
const cashTendered = ref<number | null>(null)
const singleReferenceNo = ref('')
const receiptOrder = ref<Order | null>(null)
const justCompletedPayment = ref(false)
const lastSettledType = ref<OrderType | null>(null)
const showRecentReceipts = ref(false)

const showDiscountPanel = ref(false)
const draftDiscountType = ref<DiscountType>('none')
const draftPromoAmount = ref<number>(0)

const isPaymentModalOpen = ref(false)
const isSplitMode = ref(false)
const splitLegs = ref<PaymentLegInput[]>([])

const paymentModalTitle = computed(() => {
  if (isSplitMode.value) return 'Split Payment Settlement'
  if (selectedMethod.value === 'cash') return 'Collect Cash Payment'
  if (selectedMethod.value === 'gcash') return 'Collect GCash Payment'
  if (selectedMethod.value === 'card') return 'Collect Card Payment'
  return 'Collect Payment'
})

const paymentModalSubtitle = computed(() => {
  if (!selectedOrder.value) return ''
  return `${selectedOrder.value.order_ref} · ${formatOrderTarget(selectedOrder.value)} — Bill total: ${formatCurrency(selectedOrder.value.total)}`
})

const paymentMethods: { value: PaymentMethod; label: string; icon: string }[] = [
  { value: 'cash', label: 'Cash', icon: 'cash' },
  { value: 'gcash', label: 'GCash', icon: 'smartphone' },
  { value: 'card', label: 'Card', icon: 'credit-card' },
]

const splitMethodSelectOptions: SelectOption<PaymentMethod>[] = [
  { label: 'Cash', value: 'cash' },
  { label: 'GCash', value: 'gcash' },
  { label: 'Card', value: 'card' },
]

const discountOptions: { label: string; value: DiscountType }[] = [
  { label: 'None', value: 'none' },
  { label: 'Senior', value: 'senior' },
  { label: 'PWD', value: 'pwd' },
  { label: 'Promo', value: 'promo' },
]

const formatPaidSummary = (paid: Order): string => {
  const charges = (paid.payments ?? []).filter((p) => p.type === 'charge')
  if (charges.length > 1) return `Split (${charges.length})`
  const method = charges[0]?.payment_method ?? paid.payment_method
  if (method === 'gcash') return 'GCash'
  if (method === 'card') return 'Card'
  if (method === 'cash') return 'Cash'
  return 'Paid'
}

const unpaidOrders = computed(() => ordersStore.unpaidOrders)

const syncSelectionFromRoute = () => {
  const paramId = Number(route.params.id)
  if (paramId && unpaidOrders.value.some((o) => o.id === paramId)) {
    selectedOrderId.value = paramId
  } else if (
    selectedOrderId.value &&
    unpaidOrders.value.some((o) => o.id === selectedOrderId.value)
  ) {
    // Preserve current selection while polling adds/updates other orders
  } else if (unpaidOrders.value.length > 0) {
    selectedOrderId.value = unpaidOrders.value[0].id
  } else {
    selectedOrderId.value = null
  }
}

onMounted(async () => {
  await Promise.all([
    ordersStore.fetchOrders(false, 'cashier'),
    tablesStore.fetchTables(),
    getPromos()
      .then((list) => {
        activePromos.value = list.filter((p) => p.is_active)
      })
      .catch(() => {}),
  ])
  syncSelectionFromRoute()
  ordersStore.startPolling(3500, 'cashier')
})

onUnmounted(() => {
  ordersStore.stopPolling()
})

watch(() => route.params.id, syncSelectionFromRoute, { immediate: true })
watch(() => unpaidOrders.value.length, syncSelectionFromRoute)

const selectedOrder = computed(() => {
  if (!selectedOrderId.value) return null
  return unpaidOrders.value.find((o) => o.id === selectedOrderId.value) ?? null
})

watch(selectedOrderId, () => {
  isPaymentModalOpen.value = false
  selectedMethod.value = null
  cashTendered.value = null
  singleReferenceNo.value = ''
  isSplitMode.value = false
  splitLegs.value = []
  showDiscountPanel.value = false
  selectedPromoId.value = null
  if (selectedOrder.value) {
    draftDiscountType.value = selectedOrder.value.discount_type ?? 'none'
    draftPromoAmount.value =
      selectedOrder.value.discount_type === 'promo'
        ? Number(selectedOrder.value.discount_amount || 0)
        : 0
  }
})

watch(selectedOrder, (order) => {
  if (!order && isPaymentModalOpen.value) {
    closePaymentModal()
  }
})

const selectOrder = (id: number) => {
  selectedOrderId.value = id
  router.replace(`/payment/${id}`)
}

const startNewOrder = () => {
  cartStore.resetAll()
  router.push('/pos')
}

const handleReferenceLookup = async () => {
  const raw = refSearchInput.value.trim()
  if (!raw || isLookingUpRef.value) return

  isLookingUpRef.value = true
  refLookupFeedback.value = null
  try {
    const found = await ordersStore.lookupOrderByReference(raw)
    if (found.status === 'cancelled') {
      refLookupFeedback.value = {
        tone: 'info',
        message: `${found.order_ref} was cancelled and cannot be paid.`,
      }
      return
    }
    if (found.payment_status === 'paid') {
      refLookupFeedback.value = {
        tone: 'info',
        message: `${found.order_ref} is already paid (${found.status}).`,
        paidOrder: found,
      }
      return
    }
    selectOrder(found.id)
    refSearchInput.value = ''
    toastStore.success(`Loaded ${found.order_ref}`, 'Order ready for payment or override.')
  } catch (err: unknown) {
    refLookupFeedback.value = {
      tone: 'error',
      message: extractApiErrorMessage(err, `No order found with reference number ${raw}.`),
    }
  } finally {
    isLookingUpRef.value = false
  }
}

const editUnpaidOrder = () => {
  if (!selectedOrder.value) return
  cartStore.loadUnpaidForEdit(selectedOrder.value)
  router.push('/pos')
}

const goBackToTakeOrder = () => {
  if (selectedOrder.value) {
    editUnpaidOrder()
  } else if (cartStore.hasValidTarget) {
    router.push('/pos')
  } else {
    router.push(authStore.canManageTables ? '/tables' : '/pos')
  }
}

const toggleDiscountPanel = () => {
  if (!selectedOrder.value) return
  showDiscountPanel.value = !showDiscountPanel.value
  if (showDiscountPanel.value) {
    selectedPromoId.value = null
    draftDiscountType.value = selectedOrder.value.discount_type ?? 'none'
    draftPromoAmount.value =
      selectedOrder.value.discount_type === 'promo'
        ? Number(selectedOrder.value.discount_amount || 0)
        : 0
  }
}

const previewDiscountPricing = computed(() => {
  const subtotal = selectedOrder.value?.subtotal ?? 0
  return computeBirPricing(
    subtotal,
    draftDiscountType.value,
    draftDiscountType.value === 'promo' ? draftPromoAmount.value : null,
    {
      vatEnabled: settingsStore.vatEnabled,
      serviceChargeRate: settingsStore.serviceChargeRate,
      isDineIn: selectedOrder.value?.order_type === 'dine_in',
    },
  )
})

const applyPresetPromo = (promo: Promo) => {
  if (!selectedOrder.value) return
  const subtotal = selectedOrder.value.subtotal
  if (promo.min_order_amount > 0 && subtotal < promo.min_order_amount) {
    return
  }
  selectedPromoId.value = promo.id
  draftDiscountType.value = 'promo'
  const computedDiscount =
    promo.discount_type === 'percent'
      ? Number(((subtotal * promo.value) / 100).toFixed(2))
      : Math.min(subtotal, Number(promo.value))
  draftPromoAmount.value = computedDiscount
}

const applyCheckoutDiscount = async () => {
  if (!selectedOrder.value) return
  try {
    const updated = await ordersStore.updateUnpaidOrderItems(
      selectedOrder.value.id,
      selectedOrder.value.items,
      draftDiscountType.value,
      draftDiscountType.value === 'promo' ? Math.max(0, Number(draftPromoAmount.value) || 0) : null,
    )
    if (selectedMethod.value && selectedMethod.value !== 'cash') {
      cashTendered.value = updated.total
    }
    showDiscountPanel.value = false
  } catch {
    // Error toast shown by store
  }
}

const openMethodModal = (method: PaymentMethod) => {
  if (!selectedOrder.value) return
  isSplitMode.value = false
  selectedMethod.value = method
  singleReferenceNo.value = ''
  // Require cashier to tap Exact, a bill preset, or type cash received so change is never skipped accidentally
  cashTendered.value = method === 'cash' ? null : (selectedOrder.value.total ?? null)
  isPaymentModalOpen.value = true
}

const openSplitModal = () => {
  if (!selectedOrder.value) return
  selectedMethod.value = null
  singleReferenceNo.value = ''
  cashTendered.value = null
  isSplitMode.value = true
  const half = Number((selectedOrder.value.total / 2).toFixed(2))
  const remainder = Number((selectedOrder.value.total - half).toFixed(2))
  splitLegs.value = [
    { payment_method: 'gcash', amount_paid: half, reference_no: '' },
    { payment_method: 'cash', amount_paid: remainder, reference_no: '' },
  ]
  isPaymentModalOpen.value = true
}

const closePaymentModal = () => {
  isPaymentModalOpen.value = false
  isSplitMode.value = false
  selectedMethod.value = null
  cashTendered.value = null
  singleReferenceNo.value = ''
}

const addSplitLeg = () => {
  if (splitLegs.value.length >= 4) return
  const rem = Math.max(0, splitRemaining.value)
  splitLegs.value.push({
    payment_method: 'cash',
    amount_paid: rem,
    reference_no: '',
  })
}

const removeSplitLeg = (index: number) => {
  if (splitLegs.value.length <= 2) return
  splitLegs.value.splice(index, 1)
}

const fillLastLegRemaining = () => {
  const last = splitLegs.value[splitLegs.value.length - 1]
  if (!last || splitRemaining.value <= 0) return
  last.amount_paid = Number(((Number(last.amount_paid) || 0) + splitRemaining.value).toFixed(2))
}

const splitTotals = computed(() => {
  const orderTotalCents = Math.round((selectedOrder.value?.total ?? 0) * 100)
  let tenderedCents = 0
  let nonCashCents = 0
  let hasCash = false
  let hasZeroOrNegative = false

  for (const leg of splitLegs.value) {
    const legCents = Math.round((Number(leg.amount_paid) || 0) * 100)
    if (legCents <= 0) hasZeroOrNegative = true
    tenderedCents += legCents
    if (leg.payment_method === 'cash') {
      hasCash = true
    } else {
      nonCashCents += legCents
    }
  }

  return {
    orderTotalCents,
    tenderedCents,
    nonCashCents,
    hasCash,
    hasZeroOrNegative,
  }
})

const splitRemaining = computed(() => {
  const diff = (splitTotals.value.orderTotalCents - splitTotals.value.tenderedCents) / 100
  return diff > 0 ? Number(diff.toFixed(2)) : 0
})

const splitValidationNote = computed(() => {
  const t = splitTotals.value
  if (t.hasZeroOrNegative) return 'Each payment must be greater than ₱0.00.'
  if (t.nonCashCents > t.orderTotalCents) {
    return 'GCash/Card portions cannot exceed the total bill.'
  }
  if (!t.hasCash && t.tenderedCents > t.orderTotalCents) {
    return 'Non-cash split must match the exact bill total.'
  }
  return ''
})

const splitStatusText = computed(() => {
  const t = splitTotals.value
  if (t.tenderedCents < t.orderTotalCents) return 'Amount still needed'
  if (t.hasCash && t.tenderedCents > t.orderTotalCents) return 'Change to give back'
  if (t.nonCashCents > t.orderTotalCents || (!t.hasCash && t.tenderedCents !== t.orderTotalCents)) {
    return 'Non-cash total is too high'
  }
  return 'Exact total covered'
})

const splitDeltaDisplay = computed(() => {
  const t = splitTotals.value
  return Math.abs((t.tenderedCents - t.orderTotalCents) / 100)
})

const cashPresets = computed(() => {
  const total = selectedOrder.value?.total ?? 0
  const list = [{ label: 'Exact', amount: total }]
  for (const bill of [100, 200, 500, 1000, 2000, 5000]) {
    if (bill > total && list.length < 4) {
      list.push({ label: formatCurrency(bill), amount: bill })
    }
  }
  return list
})

const isCashSufficient = computed(() => {
  if (!selectedOrder.value || cashTendered.value === null || String(cashTendered.value) === '') {
    return false
  }
  const tenderedCents = Math.round(Number(cashTendered.value) * 100)
  const totalCents = Math.round(selectedOrder.value.total * 100)
  return Number.isFinite(tenderedCents) && tenderedCents >= totalCents
})

const canConfirmPayment = computed(() => {
  if (!selectedOrder.value) return false
  if (isSplitMode.value) {
    const t = splitTotals.value
    if (splitLegs.value.length < 2 || t.hasZeroOrNegative) return false
    if (t.nonCashCents > t.orderTotalCents) return false
    if (t.hasCash) return t.tenderedCents >= t.orderTotalCents
    return t.tenderedCents === t.orderTotalCents
  }
  if (!selectedMethod.value) return false
  if (selectedMethod.value === 'cash') return isCashSufficient.value
  return true
})

const handleConfirmPayment = async () => {
  if (!selectedOrder.value || !canConfirmPayment.value) return

  const legs: PaymentLegInput[] = isSplitMode.value
    ? splitLegs.value.map((l) => ({
        payment_method: l.payment_method,
        amount_paid: Number(l.amount_paid),
        reference_no:
          l.payment_method !== 'cash' && l.reference_no?.trim()
            ? l.reference_no.trim()
            : undefined,
      }))
    : [
        {
          payment_method: selectedMethod.value!,
          amount_paid:
            selectedMethod.value === 'cash'
              ? Number(cashTendered.value)
              : selectedOrder.value.total,
          reference_no:
            selectedMethod.value !== 'cash' && singleReferenceNo.value.trim()
              ? singleReferenceNo.value.trim()
              : undefined,
        },
      ]

  const paidTableId = selectedOrder.value.table_id
  const settled = await ordersStore.settlePayment(selectedOrder.value.id, legs)

  if (settled) {
    isPaymentModalOpen.value = false
    const matchesCart =
      settled.order_type === 'takeout'
        ? cartStore.isTakeout
        : paidTableId != null && cartStore.selectedTableId === paidTableId
    if (matchesCart) {
      cartStore.resetAll()
    }
    lastSettledType.value = settled.order_type
    receiptOrder.value = settled
    justCompletedPayment.value = true
    selectedMethod.value = null
    cashTendered.value = null
    singleReferenceNo.value = ''
    isSplitMode.value = false
    splitLegs.value = []
    selectedOrderId.value = unpaidOrders.value[0]?.id ?? null

    if (settingsStore.settings.auto_print_receipt) {
      await nextTick()
      void printVisibleReceipt()
    }
  }
}

const handleCancelUnpaid = async () => {
  if (!selectedOrder.value) return
  if (!authStore.user) {
    router.push('/login')
    return
  }
  const cancelledTableId = selectedOrder.value.table_id
  const cancelledType = selectedOrder.value.order_type
  const ok = await ordersStore.cancelOrder(
    selectedOrder.value.id,
    'Cancelled before payment',
    authStore.user.id,
  )
  if (ok) {
    const matchesCart =
      cancelledType === 'takeout'
        ? cartStore.isTakeout
        : cancelledTableId != null && cartStore.selectedTableId === cancelledTableId
    if (matchesCart) {
      cartStore.resetAll()
    }
    selectedOrderId.value = unpaidOrders.value[0]?.id ?? null
    if (!selectedOrderId.value) {
      router.push(authStore.canManageTables ? '/tables' : '/orders')
    }
  }
}

const printVisibleReceipt = async () => {
  if (!receiptOrder.value) return
  const mode = await printReceiptFast(receiptOrder.value, settingsStore.settings)
  if (mode === 'thermal') {
    toastStore.success('Receipt printed', `${receiptOrder.value.order_ref} sent to 80mm receipt printer.`)
  }
}

const closeReceipt = () => {
  receiptOrder.value = null
  if (justCompletedPayment.value && unpaidOrders.value.length === 0) {
    const nextRoute = lastSettledType.value === 'takeout' || !authStore.canManageTables ? '/orders' : '/tables'
    justCompletedPayment.value = false
    lastSettledType.value = null
    router.push(nextRoute)
  }
}
</script>
