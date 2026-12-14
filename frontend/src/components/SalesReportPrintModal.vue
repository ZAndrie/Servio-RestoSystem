<template>
  <BaseDialog
    :model-value="modelValue"
    title="Print Sales Report"
    subtitle="Choose A4 executive statement or 80mm thermal Z-reading closeout."
    max-width="xl"
    @update:model-value="(open) => emit('update:modelValue', open)"
  >
    <div v-if="report" class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-start">
      <!-- Print Format & Section Options -->
      <aside class="md:col-span-4 space-y-3 no-print">
        <div class="space-y-1.5">
          <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-muted)]">
            Paper format
          </p>
          <div
            role="group"
            aria-label="Report print format"
            class="grid grid-cols-1 gap-1 p-1 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)]"
          >
            <button
              type="button"
              :aria-pressed="printFormat === 'a4'"
              class="min-h-[36px] px-3 rounded-[6px] text-xs sm:text-sm font-semibold text-left transition-ui cursor-pointer"
              :class="
                printFormat === 'a4'
                  ? 'bg-[var(--color-ink)] text-[var(--color-surface)] shadow-xs'
                  : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'
              "
              @click="printFormat = 'a4'"
            >
              Full Report (A4 / PDF)
            </button>
            <button
              type="button"
              :aria-pressed="printFormat === 'thermal'"
              class="min-h-[36px] px-3 rounded-[6px] text-xs sm:text-sm font-semibold text-left transition-ui cursor-pointer"
              :class="
                printFormat === 'thermal'
                  ? 'bg-[var(--color-ink)] text-[var(--color-surface)] shadow-xs'
                  : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'
              "
              @click="printFormat = 'thermal'"
            >
              80mm Z-Reading
            </button>
          </div>
        </div>

        <div class="space-y-1.5 pt-2 border-t border-[var(--color-line)]">
          <p class="text-[11px] font-bold uppercase tracking-wider text-[var(--color-muted)]">
            Include sections
          </p>
          <div class="space-y-2 text-xs sm:text-sm">
            <label class="flex items-center gap-2 cursor-pointer select-none text-[var(--color-ink)] font-medium">
              <input
                v-model="includeItems"
                type="checkbox"
                class="w-4 h-4 accent-[var(--color-accent)] rounded cursor-pointer"
              />
              <span>Dishes sold ({{ report.items_sold.length }})</span>
            </label>
            <label class="flex items-center gap-2 cursor-pointer select-none text-[var(--color-ink)] font-medium">
              <input
                v-model="includeOrders"
                type="checkbox"
                class="w-4 h-4 accent-[var(--color-accent)] rounded cursor-pointer"
              />
              <span>Order ledger ({{ report.orders.length }})</span>
            </label>
          </div>
        </div>

        <p class="text-[11px] leading-relaxed text-[var(--color-muted)] rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] p-2.5">
          Preview shows closeout totals so everything fits cleanly on screen. Printing outputs the complete report with itemized tables and signature lines.
        </p>
      </aside>

      <!-- On-Screen Paper Preview -->
      <div class="md:col-span-8 rounded-[var(--radius-input)] bg-[var(--color-surface-alt)] border border-[var(--color-line)] p-2">
        <SalesReportSheet
          :report="report"
          :start-date="startDate"
          :end-date="endDate"
          :prepared-by="preparedBy"
          :format="printFormat"
          :include-items="includeItems"
          :include-orders="includeOrders"
        />
      </div>
    </div>

    <template #footer>
      <div class="flex flex-wrap items-center justify-end gap-2 w-full no-print">
        <BaseButton variant="outline" size="md" @click="emit('update:modelValue', false)">
          Close
        </BaseButton>
        <BaseButton
          variant="primary"
          size="md"
          icon="printer"
          :disabled="!report"
          @click="triggerPrint"
        >
          {{ printFormat === 'thermal' ? 'Print 80mm Z-Reading' : 'Print Report / Save PDF' }}
        </BaseButton>
      </div>
    </template>

    <!-- Dedicated Body-Level Print Portal (Only active while preview modal is open) -->
    <Teleport to="body">
      <div
        v-if="modelValue && report"
        :class="printFormat === 'thermal' ? 'sales-zreading-print-portal' : 'sales-report-print-portal'"
        aria-hidden="true"
      >
        <SalesReportSheet
          :report="report"
          :start-date="startDate"
          :end-date="endDate"
          :prepared-by="preparedBy"
          :format="printFormat"
          :include-items="includeItems"
          :include-orders="includeOrders"
          for-print
        />
      </div>
    </Teleport>
  </BaseDialog>
</template>

<script setup lang="ts">
import { ref, watch, onUnmounted } from 'vue'
import type { SalesReport } from '@/types'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'
import SalesReportSheet from '@/components/SalesReportSheet.vue'

const props = withDefaults(
  defineProps<{
    modelValue: boolean
    report: SalesReport | null
    startDate: string
    endDate: string
    preparedBy?: string
  }>(),
  {
    preparedBy: 'Store Admin',
  },
)

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void
}>()

const printFormat = ref<'a4' | 'thermal'>('a4')
const includeItems = ref(true)
const includeOrders = ref(true)

const syncBodyPrintClass = () => {
  if (typeof document === 'undefined') return
  document.body.classList.remove('printing-sales-report', 'printing-sales-zreading')
  if (props.modelValue) {
    document.body.classList.add(
      printFormat.value === 'thermal' ? 'printing-sales-zreading' : 'printing-sales-report',
    )
  }
}

watch(
  [() => props.modelValue, printFormat],
  () => {
    syncBodyPrintClass()
  },
  { immediate: true },
)

onUnmounted(() => {
  if (typeof document !== 'undefined') {
    document.body.classList.remove('printing-sales-report', 'printing-sales-zreading')
  }
})

const triggerPrint = () => {
  syncBodyPrintClass()
  window.print()
}
</script>
