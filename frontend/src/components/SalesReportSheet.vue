<template>
  <!-- Horizontal 80mm Thermal Z-Reading Modal Snapshot (Zero-scroll on-screen preview) -->
  <div
    v-if="format === 'thermal' && !forPrint"
    class="mx-auto w-full bg-white border border-[var(--color-line)] rounded-[var(--radius-input)] p-3 font-mono text-[11px] leading-[1.35] text-black tabular-nums shadow-sm grid grid-cols-1 sm:grid-cols-2 gap-4 items-start"
  >
    <div class="space-y-2 sm:border-r sm:border-dashed sm:border-[#D1D5DB] sm:pr-4">
      <div class="text-center space-y-0.5 pb-2 border-b border-dashed border-black">
        <p class="text-sm font-bold tracking-wide uppercase">{{ storeSettings.restaurant_name || 'SERVIO KITCHEN' }}</p>
        <p class="font-semibold">SHIFT SUMMARY · {{ periodLabel }}</p>
        <p class="text-[10px] text-[#4B5563]">By {{ preparedByLabel }} · Philippine Time</p>
      </div>

      <div class="space-y-1">
        <div class="flex justify-between gap-2">
          <span>Settled / Cancelled</span>
          <span class="font-semibold">{{ report.summary.order_count }} / {{ report.summary.cancelled_orders_count }}</span>
        </div>
        <div class="flex justify-between gap-2">
          <span>Gross Sales</span>
          <span>{{ formatCurrency(grossBeforeDiscounts) }}</span>
        </div>
        <div class="flex justify-between gap-2">
          <span>Discounts / Refunds</span>
          <span>-{{ formatCurrency(report.summary.discounts_total + report.summary.refunds_total) }}</span>
        </div>
        <div class="flex justify-between gap-2 text-xs font-bold pt-1 border-t border-dotted border-black">
          <span>NET COLLECTED</span>
          <span>{{ formatCurrency(netAfterRefunds) }}</span>
        </div>
      </div>
    </div>

    <div class="space-y-2">
      <div class="space-y-1 pb-2 border-b border-dashed border-black">
        <p class="font-bold uppercase">Channel Split</p>
        <div class="flex justify-between gap-2">
          <span>Dine-in ({{ report.summary.by_order_type.dine_in.count }})</span>
          <span>{{ formatCurrency(report.summary.by_order_type.dine_in.total) }}</span>
        </div>
        <div class="flex justify-between gap-2">
          <span>Takeout ({{ report.summary.by_order_type.takeout.count }})</span>
          <span>{{ formatCurrency(report.summary.by_order_type.takeout.total) }}</span>
        </div>
      </div>

      <div class="space-y-1 pb-2 border-b border-dashed border-black">
        <p class="font-bold uppercase">Payment Mix</p>
        <div
          v-for="method in paymentMethodRows"
          :key="`th-prev-${method.key}`"
          class="flex justify-between gap-2"
        >
          <span>{{ method.label }} ({{ method.count }})</span>
          <span>{{ formatCurrency(method.total) }}</span>
        </div>
      </div>

      <p class="text-[10px] text-[#4B5563] text-center">
        Receipt summary includes {{ includeItems ? `${report.items_sold.length} items` : 'no item list' }} ·
        {{ includeOrders ? `${report.orders.length} orders` : 'no order list' }} &amp; manager signature.
      </p>
    </div>
  </div>

  <!-- Receipt-Size Sales Summary Print Layout -->
  <div
    v-else-if="format === 'thermal'"
    class="w-full font-mono text-[12px] leading-[1.45] text-black tabular-nums"
  >
    <div class="text-center space-y-0.5 pb-3 border-b border-dashed border-black">
      <p class="text-base font-bold tracking-wide uppercase">{{ storeSettings.restaurant_name || 'SERVIO KITCHEN' }}</p>
      <p v-if="storeSettings.branch_address" class="text-[11px]">{{ storeSettings.branch_address }}</p>
      <p v-if="storeSettings.tin" class="text-[11px]">TIN: {{ storeSettings.tin }}</p>
      <p>SHIFT SALES SUMMARY</p>
      <p>{{ periodLabel }}</p>
    </div>

    <div class="py-2.5 space-y-1 border-b border-dashed border-black">
      <div class="flex justify-between gap-2">
        <span>Printed</span>
        <span class="text-right">{{ generatedLabel }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span>Prepared by</span>
        <span class="text-right font-semibold">{{ preparedByLabel }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span>Time</span>
        <span>Philippine Time</span>
      </div>
    </div>

    <div class="py-2.5 space-y-1 border-b border-dashed border-black">
      <div class="flex justify-between gap-2">
        <span>Settled Orders</span>
        <span class="font-semibold">{{ report.summary.order_count }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span>Cancelled</span>
        <span>{{ report.summary.cancelled_orders_count }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span>Avg Bill</span>
        <span>{{ formatCurrency(report.summary.average_order_value) }}</span>
      </div>
      <div class="flex justify-between gap-2 pt-1">
        <span>Gross Sales</span>
        <span>{{ formatCurrency(grossBeforeDiscounts) }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span>SC/PWD/Promo Disc</span>
        <span>-{{ formatCurrency(report.summary.discounts_total) }}</span>
      </div>
      <div class="flex justify-between gap-2 font-semibold">
        <span>Net Sales</span>
        <span>{{ formatCurrency(report.summary.total_sales) }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span>Refunds Issued</span>
        <span>-{{ formatCurrency(report.summary.refunds_total) }}</span>
      </div>
      <div class="flex justify-between gap-2 text-sm font-bold pt-1 border-t border-dotted border-black">
        <span>NET COLLECTED</span>
        <span>{{ formatCurrency(netAfterRefunds) }}</span>
      </div>
    </div>

    <div class="py-2.5 space-y-1 border-b border-dashed border-black">
      <p class="font-bold uppercase">Channel Split</p>
      <div class="flex justify-between gap-2">
        <span>Dine-in ({{ report.summary.by_order_type.dine_in.count }})</span>
        <span>{{ formatCurrency(report.summary.by_order_type.dine_in.total) }}</span>
      </div>
      <div class="flex justify-between gap-2">
        <span>Takeout ({{ report.summary.by_order_type.takeout.count }})</span>
        <span>{{ formatCurrency(report.summary.by_order_type.takeout.total) }}</span>
      </div>
    </div>

    <div class="py-2.5 space-y-1 border-b border-dashed border-black">
      <p class="font-bold uppercase">Payment Mix</p>
      <div
        v-for="method in paymentMethodRows"
        :key="`th-${method.key}`"
        class="flex justify-between gap-2"
      >
        <span>{{ method.label }} ({{ method.count }})</span>
        <span>{{ formatCurrency(method.total) }}</span>
      </div>
    </div>

    <div
      v-if="includeItems && report.items_sold.length > 0"
      class="py-2.5 space-y-1 border-b border-dashed border-black"
    >
      <p class="font-bold uppercase">Items Sold ({{ report.items_sold.length }})</p>
      <div
        v-for="item in report.items_sold"
        :key="`th-item-${item.menu_item_id || item.name}`"
        class="flex justify-between gap-2"
      >
        <span class="break-words">{{ item.quantity_sold }}x {{ item.name }}</span>
        <span class="shrink-0">{{ formatCurrency(item.revenue) }}</span>
      </div>
    </div>

    <div
      v-if="includeOrders && report.orders.length > 0"
      class="py-2.5 space-y-1 border-b border-dashed border-black"
    >
      <p class="font-bold uppercase">Settled Orders ({{ report.orders.length }})</p>
      <div
        v-for="order in report.orders"
        :key="`th-ord-${order.id}`"
        class="flex justify-between gap-2"
      >
        <span class="truncate">{{ order.order_ref }} · {{ formatOrderPayment(order) }}</span>
        <span class="shrink-0">{{ formatCurrency(order.total) }}</span>
      </div>
    </div>

    <div class="pt-4 space-y-3 text-center">
      <div class="pt-3 border-b border-black w-4/5 mx-auto" />
      <p class="text-[11px]">Manager Signature</p>
      <p class="font-semibold pt-1">*** END OF REPORT ***</p>
    </div>
  </div>

  <!-- A4 / Letter Executive Accounting Report -->
  <div
    v-else
    :class="
      forPrint
        ? 'w-full text-[11px] leading-[1.45] text-[#111827] bg-white tabular-nums space-y-5'
        : 'mx-auto w-full bg-white border border-[var(--color-line)] rounded-[var(--radius-input)] p-2.5 sm:p-3 text-xs leading-[1.3] text-[#111827] tabular-nums shadow-sm space-y-2'
    "
  >
    <!-- Executive Brand Letterhead Banner (Full centered block when printing; sleek inline letterhead in modal preview) -->
    <div
      v-if="forPrint"
      class="mx-auto w-full max-w-[420px] rounded-[6px] overflow-hidden border border-[#E5E7EB] bg-white break-inside-avoid"
    >
      <img
        src="/servio-banner.jpg"
        alt="Servio Restaurant"
        class="w-full h-auto block object-cover"
      />
    </div>

    <!-- Header Band -->
    <header
      class="flex flex-col sm:flex-row sm:items-center justify-between gap-2.5 border-b-2 border-[#111827]"
      :class="forPrint ? 'pb-4' : 'pb-2'"
    >
      <div class="space-y-0.5 min-w-0">
        <p class="text-[10px] font-bold uppercase tracking-widest text-[#C2410C]">
          {{ storeSettings.restaurant_name || 'Servio Restaurant System' }}
        </p>
        <h2 :class="forPrint ? 'text-xl sm:text-2xl' : 'text-base sm:text-lg leading-tight'" class="font-display font-bold text-[#111827]">
          Sales &amp; Operations Report
        </h2>
        <p class="text-[11px] text-[#4B5563]">
          Period: <strong class="text-[#111827]">{{ periodLabel }}</strong> · Philippine Time
          <template v-if="forPrint && storeSettings.branch_address">
            · {{ storeSettings.branch_address }}
          </template>
          <template v-if="forPrint && storeSettings.tin">
            · TIN {{ storeSettings.tin }}
          </template>
        </p>
      </div>

      <div class="flex items-center gap-2.5 shrink-0">
        <div
          v-if="!forPrint"
          class="hidden sm:block w-[112px] rounded-[6px] overflow-hidden border border-[#E5E7EB] bg-white"
        >
          <img
            src="/servio-banner.jpg"
            alt="Servio Restaurant"
            class="w-full h-auto block object-cover"
          />
        </div>
        <div class="text-left sm:text-right text-[11px] text-[#4B5563] space-y-0.5 shrink-0">
          <p>By <strong class="text-[#111827]">{{ preparedByLabel }}</strong></p>
          <p>{{ generatedLabel }}</p>
        </div>
      </div>
    </header>

    <!-- Core Financial Totals Grid -->
    <section class="grid grid-cols-2 sm:grid-cols-4 break-inside-avoid" :class="forPrint ? 'gap-3' : 'gap-1.5'">
      <div class="border border-[#D1D5DB] rounded-[6px] bg-[#F9FAFB]" :class="forPrint ? 'p-3' : 'p-1.5 px-2'">
        <p class="text-[10px] font-semibold uppercase tracking-wide text-[#4B5563]">Net Collected</p>
        <p :class="forPrint ? 'mt-1 text-base sm:text-lg' : 'text-sm font-bold'" class="font-bold text-[#C2410C]">{{ formatCurrency(netAfterRefunds) }}</p>
        <p class="text-[10px] text-[#6B7280]">After refunds</p>
      </div>

      <div class="border border-[#D1D5DB] rounded-[6px]" :class="forPrint ? 'p-3' : 'p-1.5 px-2'">
        <p class="text-[10px] font-semibold uppercase tracking-wide text-[#4B5563]">Gross Dish Sales</p>
        <p :class="forPrint ? 'mt-1 text-base sm:text-lg' : 'text-sm font-bold'" class="font-bold text-[#111827]">{{ formatCurrency(grossBeforeDiscounts) }}</p>
        <p class="text-[10px] text-[#6B7280]">Before discounts</p>
      </div>

      <div class="border border-[#D1D5DB] rounded-[6px]" :class="forPrint ? 'p-3' : 'p-1.5 px-2'">
        <p class="text-[10px] font-semibold uppercase tracking-wide text-[#4B5563]">Discounts</p>
        <p :class="forPrint ? 'mt-1 text-base sm:text-lg' : 'text-sm font-bold'" class="font-bold text-[#111827]">{{ formatCurrency(report.summary.discounts_total) }}</p>
        <p class="text-[10px] text-[#6B7280]">Senior, PWD &amp; promo</p>
      </div>

      <div class="border border-[#D1D5DB] rounded-[6px]" :class="forPrint ? 'p-3' : 'p-1.5 px-2'">
        <p class="text-[10px] font-semibold uppercase tracking-wide text-[#4B5563]">Orders &amp; Refunds</p>
        <p :class="forPrint ? 'mt-1 text-base sm:text-lg' : 'text-sm font-bold'" class="font-bold text-[#111827]">{{ report.summary.order_count }} settled</p>
        <p class="text-[10px] text-[#6B7280] truncate">
          Avg {{ formatCurrency(report.summary.average_order_value) }} · Refunds {{ formatCurrency(report.summary.refunds_total) }}
        </p>
      </div>
    </section>

    <!-- Channel Mix & Payment Tender Summary -->
    <section class="grid grid-cols-1 sm:grid-cols-2 break-inside-avoid" :class="forPrint ? 'gap-4' : 'gap-2'">
      <div class="border border-[#D1D5DB] rounded-[6px] overflow-hidden">
        <div :class="forPrint ? 'px-3.5 py-2' : 'px-2.5 py-1'" class="bg-[#F3F4F6] border-b border-[#D1D5DB] font-bold text-[11px] uppercase tracking-wider text-[#111827]">
          Service Channels
        </div>
        <table class="w-full text-left">
          <thead>
            <tr class="border-b border-[#E5E7EB] text-[10px] text-[#4B5563]">
              <th :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="font-semibold">Channel</th>
              <th :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="font-semibold text-right">Orders</th>
              <th :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="font-semibold text-right">Total</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[#E5E7EB] text-[11px]">
            <tr>
              <td :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="font-medium">Dine-in</td>
              <td :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="text-right text-[#4B5563]">{{ report.summary.by_order_type.dine_in.count }}</td>
              <td :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="text-right font-semibold">{{ formatCurrency(report.summary.by_order_type.dine_in.total) }}</td>
            </tr>
            <tr>
              <td :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="font-medium">Takeout</td>
              <td :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="text-right text-[#4B5563]">{{ report.summary.by_order_type.takeout.count }}</td>
              <td :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="text-right font-semibold">{{ formatCurrency(report.summary.by_order_type.takeout.total) }}</td>
            </tr>
          </tbody>
        </table>
      </div>

      <div class="border border-[#D1D5DB] rounded-[6px] overflow-hidden">
        <div :class="forPrint ? 'px-3.5 py-2' : 'px-2.5 py-1'" class="bg-[#F3F4F6] border-b border-[#D1D5DB] font-bold text-[11px] uppercase tracking-wider text-[#111827]">
          Payment Method Breakdown
        </div>
        <table class="w-full text-left">
          <thead>
            <tr class="border-b border-[#E5E7EB] text-[10px] text-[#4B5563]">
              <th :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="font-semibold">Method</th>
              <th :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="font-semibold text-right">Count</th>
              <th :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="font-semibold text-right">Total</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[#E5E7EB] text-[11px]">
            <tr v-for="method in paymentMethodRows" :key="`a4-${method.key}`">
              <td :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="font-medium">{{ method.label }}</td>
              <td :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="text-right text-[#4B5563]">{{ method.count }}</td>
              <td :class="forPrint ? 'py-2 px-3.5' : 'py-1 px-2.5'" class="text-right font-semibold">{{ formatCurrency(method.total) }}</td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Compact Print Scope Strip (Modal Preview only — keeps A4 preview zero-scroll regardless of item/order volume) -->
    <section
      v-if="!forPrint"
      class="border border-[#D1D5DB] rounded-[6px] px-2.5 py-1.5 bg-[#F9FAFB] flex flex-wrap items-center justify-between gap-2 text-[11px] text-[#374151]"
    >
      <span>
        Daily rows: <strong class="text-[#111827]">{{ report.daily_breakdown.length }}d</strong>
      </span>
      <span>
        Dishes sold ({{ report.items_sold.length }}):
        <strong :class="includeItems ? 'text-[#047857]' : 'text-[#6B7280]'">
          {{ includeItems ? 'Included in print' : 'Excluded' }}
        </strong>
      </span>
      <span>
        Order ledger ({{ report.orders.length }}):
        <strong :class="includeOrders ? 'text-[#047857]' : 'text-[#6B7280]'">
          {{ includeOrders ? 'Included in print' : 'Excluded' }}
        </strong>
      </span>
    </section>

    <!-- Daily Breakdown Table (Expanded in full print) -->
    <section v-if="forPrint && report.daily_breakdown.length > 0" class="border border-[#D1D5DB] rounded-[6px] overflow-hidden break-inside-avoid">
      <div class="px-3.5 py-2 bg-[#F3F4F6] border-b border-[#D1D5DB] font-bold text-xs uppercase tracking-wider text-[#111827]">
        Daily Breakdown ({{ report.daily_breakdown.length }} {{ report.daily_breakdown.length === 1 ? 'day' : 'days' }})
      </div>
      <table class="w-full text-left">
        <thead>
          <tr class="border-b border-[#E5E7EB] text-[11px] text-[#4B5563]">
            <th class="py-2 px-3.5 font-semibold">Date</th>
            <th class="py-2 px-3.5 font-semibold text-right">Orders</th>
            <th class="py-2 px-3.5 font-semibold text-right">Discounts</th>
            <th class="py-2 px-3.5 font-semibold text-right">Refunds</th>
            <th class="py-2 px-3.5 font-semibold text-right">Settled Sales</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E5E7EB]">
          <tr v-for="day in report.daily_breakdown" :key="`a4-day-${day.date}`">
            <td class="py-2 px-3.5 font-medium">{{ day.date }}</td>
            <td class="py-2 px-3.5 text-right text-[#4B5563]">{{ day.order_count }}</td>
            <td class="py-2 px-3.5 text-right text-[#4B5563]">{{ formatCurrency(day.discounts_total) }}</td>
            <td class="py-2 px-3.5 text-right text-[#4B5563]">{{ formatCurrency(day.refunds_total) }}</td>
            <td class="py-2 px-3.5 text-right font-semibold">{{ formatCurrency(day.total_sales) }}</td>
          </tr>
        </tbody>
        <tfoot>
          <tr class="border-t-2 border-[#D1D5DB] bg-[#F9FAFB] font-bold">
            <td class="py-2 px-3.5">Period Total</td>
            <td class="py-2 px-3.5 text-right">{{ report.summary.order_count }}</td>
            <td class="py-2 px-3.5 text-right">{{ formatCurrency(report.summary.discounts_total) }}</td>
            <td class="py-2 px-3.5 text-right">{{ formatCurrency(report.summary.refunds_total) }}</td>
            <td class="py-2 px-3.5 text-right">{{ formatCurrency(report.summary.total_sales) }}</td>
          </tr>
        </tfoot>
      </table>
    </section>

    <!-- Items Sold Breakdown (Printed output only — keeps modal snapshot zero-scroll) -->
    <section v-if="forPrint && includeItems" class="border border-[#D1D5DB] rounded-[6px] overflow-hidden break-inside-avoid">
      <div class="px-3.5 py-2 bg-[#F3F4F6] border-b border-[#D1D5DB] font-bold text-xs uppercase tracking-wider text-[#111827]">
        Items Sold Breakdown ({{ report.items_sold.length }})
      </div>
      <div v-if="report.items_sold.length === 0" class="px-3.5 py-4 text-center text-[#6B7280]">
        No settled dishes recorded for this period.
      </div>
      <table v-else class="w-full text-left">
        <thead>
          <tr class="border-b border-[#E5E7EB] text-[11px] text-[#4B5563]">
            <th class="py-2 px-3.5 font-semibold w-10">#</th>
            <th class="py-2 px-3.5 font-semibold">Dish</th>
            <th class="py-2 px-3.5 font-semibold text-right">Portions</th>
            <th class="py-2 px-3.5 font-semibold text-right">Revenue</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E5E7EB]">
          <tr v-for="(item, idx) in report.items_sold" :key="`a4-item-${item.menu_item_id || item.name}`">
            <td class="py-1.5 px-3.5 text-[#4B5563]">{{ idx + 1 }}</td>
            <td class="py-1.5 px-3.5 font-medium">{{ item.name }}</td>
            <td class="py-1.5 px-3.5 text-right text-[#4B5563]">{{ item.quantity_sold }}</td>
            <td class="py-1.5 px-3.5 text-right font-semibold">{{ formatCurrency(item.revenue) }}</td>
          </tr>
        </tbody>
      </table>
    </section>

    <!-- Individual Paid Orders Ledger (Printed output only — keeps modal snapshot zero-scroll) -->
    <section v-if="forPrint && includeOrders" class="border border-[#D1D5DB] rounded-[6px] overflow-hidden">
      <div class="px-3.5 py-2 bg-[#F3F4F6] border-b border-[#D1D5DB] font-bold text-xs uppercase tracking-wider text-[#111827]">
        Paid Orders List ({{ report.orders.length }})
      </div>
      <div v-if="report.orders.length === 0" class="px-3.5 py-4 text-center text-[#6B7280]">
        No paid orders recorded for this period.
      </div>
      <table v-else class="w-full text-left">
        <thead>
          <tr class="border-b border-[#E5E7EB] text-[11px] text-[#4B5563]">
            <th class="py-2 px-3.5 font-semibold">Order</th>
            <th class="py-2 px-3.5 font-semibold">Table / Type</th>
            <th class="py-2 px-3.5 font-semibold">Staff</th>
            <th class="py-2 px-3.5 font-semibold">Method</th>
            <th class="py-2 px-3.5 font-semibold text-right">Total</th>
          </tr>
        </thead>
        <tbody class="divide-y divide-[#E5E7EB]">
          <tr v-for="order in report.orders" :key="`a4-ord-${order.id}`" class="break-inside-avoid">
            <td class="py-1.5 px-3.5 font-medium">{{ order.order_ref }}</td>
            <td class="py-1.5 px-3.5 text-[#4B5563]">{{ formatOrderTarget(order) }}</td>
            <td class="py-1.5 px-3.5 text-[#4B5563]">{{ formatDiscreetStaffName(order.server_name) }}</td>
            <td class="py-1.5 px-3.5 text-[#4B5563]">{{ formatOrderPayment(order) }}</td>
            <td class="py-1.5 px-3.5 text-right font-semibold">{{ formatCurrency(order.total) }}</td>
          </tr>
        </tbody>
      </table>
    </section>

    <!-- Manager Sign-Off Footer (Full signature lines in print) -->
    <footer
      v-if="forPrint"
      class="pt-6 border-t border-[#D1D5DB] grid grid-cols-1 sm:grid-cols-3 gap-6 text-xs text-[#4B5563] break-inside-avoid"
    >
      <div>
        <div class="h-6 border-b border-[#6B7280]" />
        <p class="mt-1">Prepared by ({{ preparedByLabel }})</p>
      </div>
      <div>
        <div class="h-6 border-b border-[#6B7280]" />
        <p class="mt-1">Checked / Approved by</p>
      </div>
      <div>
        <div class="h-6 border-b border-[#6B7280]" />
        <p class="mt-1">Date Verified</p>
      </div>
    </footer>
  </div>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import type { Order, SalesReport } from '@/types'
import { useSettingsStore } from '@/stores/settings'
import {
  formatCurrency,
  formatDateTimePH,
  formatDiscreetStaffName,
  formatOrderTarget,
} from '@/utils/format'

const props = withDefaults(
  defineProps<{
    report: SalesReport
    startDate: string
    endDate: string
    preparedBy?: string
    format: 'a4' | 'thermal'
    includeItems?: boolean
    includeOrders?: boolean
    forPrint?: boolean
  }>(),
  {
    preparedBy: 'Store Admin',
    includeItems: true,
    includeOrders: true,
    forPrint: false,
  },
)

const settingsStore = useSettingsStore()
const storeSettings = computed(() => settingsStore.settings)

const periodLabel = computed(() =>
  props.startDate === props.endDate
    ? props.startDate
    : `${props.startDate} to ${props.endDate}`,
)

const generatedLabel = computed(() => formatDateTimePH())
const preparedByLabel = computed(() => props.preparedBy.trim() || 'Store Admin')

const grossBeforeDiscounts = computed(() =>
  props.report.summary.subtotal_total ??
  Number((props.report.summary.total_sales + props.report.summary.discounts_total).toFixed(2)),
)

const netAfterRefunds = computed(() =>
  Number(Math.max(0, props.report.summary.total_sales - props.report.summary.refunds_total).toFixed(2)),
)

const paymentMethodRows = computed(() => {
  const m = props.report.summary.by_payment_method
  return [
    { key: 'cash', label: 'Cash', count: m.cash.count, total: m.cash.total },
    { key: 'gcash', label: 'GCash', count: m.gcash.count, total: m.gcash.total },
    { key: 'card', label: 'Card', count: m.card.count, total: m.card.total },
  ]
})

const formatMethodLabel = (method?: string | null): string => {
  if (method === 'gcash') return 'GCash'
  if (method === 'card') return 'Card'
  if (method === 'cash') return 'Cash'
  return method || '—'
}

const formatOrderPayment = (order: Order): string => {
  const charges = (order.payments ?? []).filter((p) => p.type === 'charge')
  if (charges.length > 1) {
    return charges.map((c) => formatMethodLabel(c.payment_method)).join(' + ')
  }
  return formatMethodLabel(charges[0]?.payment_method ?? order.payment_method)
}
</script>
