<template>
  <BaseDialog
    :model-value="Boolean(order)"
    title="Order timeline"
    :subtitle="order ? `${order.order_ref} · ${formatOrderTarget(order)}` : ''"
    max-width="md"
    @update:model-value="(open) => { if (!open) $emit('close') }"
  >
    <div v-if="isLoading" class="py-8 text-center text-base text-[var(--color-muted)]">
      Loading order history...
    </div>

    <div
      v-else-if="loadError"
      role="alert"
      class="rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/40 p-4 text-sm font-semibold text-[var(--color-berry-ink)]"
    >
      {{ loadError }}
    </div>

    <div v-else-if="data" class="space-y-3.5">
      <!-- KDS Timing Metrics -->
      <div class="grid grid-cols-3 gap-2">
        <div class="rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] p-2.5 text-center">
          <p class="text-xs text-[var(--color-muted)]">Wait</p>
          <p class="mt-0.5 text-sm sm:text-base font-bold tabular-nums text-[var(--color-ink)]">
            {{ formatDuration(data.metrics.kitchen_wait_seconds) }}
          </p>
        </div>
        <div class="rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] p-2.5 text-center">
          <p class="text-xs text-[var(--color-muted)]">Cook time</p>
          <p class="mt-0.5 text-sm sm:text-base font-bold tabular-nums text-[var(--color-ink)]">
            {{ formatDuration(data.metrics.prep_seconds) }}
          </p>
        </div>
        <div class="rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] p-2.5 text-center">
          <p class="text-xs text-[var(--color-muted)]">Total cycle</p>
          <p class="mt-0.5 text-sm sm:text-base font-bold tabular-nums text-[var(--color-ink)]">
            {{ formatDuration(data.metrics.total_cycle_seconds) }}
          </p>
        </div>
      </div>

      <!-- Status Log Entries -->
      <ol v-if="data.logs.length > 0" class="divide-y divide-[var(--color-line)] border-t border-[var(--color-line)]">
        <li
          v-for="log in data.logs"
          :key="log.id"
          class="py-2 flex items-start justify-between gap-3"
        >
          <div class="min-w-0 space-y-0.5">
            <p class="text-base font-semibold text-[var(--color-ink)] capitalize">
              {{ log.from_status ? `${log.from_status} → ${log.to_status}` : `Created (${log.to_status})` }}
            </p>
            <p v-if="log.notes" class="text-sm text-[var(--color-muted)]">
              {{ log.notes }}
            </p>
            <p v-if="log.changed_by_user" class="text-sm text-[var(--color-muted)]">
              By {{ formatDiscreetStaffName(log.changed_by_user.name) }}
            </p>
          </div>
          <span class="text-sm tabular-nums text-[var(--color-muted)] shrink-0">
            {{ formatTimePH(log.changed_at) }}
          </span>
        </li>
      </ol>
    </div>

    <template #footer>
      <BaseButton variant="primary" size="md" @click="$emit('close')">
        Done
      </BaseButton>
    </template>
  </BaseDialog>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import type { Order, OrderLogsResponse } from '@/types'
import { extractApiErrorMessage } from '@/services/api'
import { orderService } from '@/services/orderService'
import { formatDiscreetStaffName, formatOrderTarget, formatTimePH } from '@/utils/format'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'

const props = defineProps<{
  order: Order | null
}>()

defineEmits<{
  (e: 'close'): void
}>()

const isLoading = ref(false)
const loadError = ref<string | null>(null)
const data = ref<OrderLogsResponse | null>(null)

const formatDuration = (seconds: number | null): string => {
  if (seconds == null || seconds < 0) return '—'
  const mins = Math.floor(seconds / 60)
  const secs = seconds % 60
  if (mins === 0) return `${secs}s`
  return `${mins}m ${secs}s`
}

watch(
  () => props.order?.id,
  async (orderId) => {
    if (!orderId) {
      data.value = null
      loadError.value = null
      return
    }
    isLoading.value = true
    loadError.value = null
    try {
      data.value = await orderService.getOrderLogs(orderId)
    } catch (err: unknown) {
      loadError.value = extractApiErrorMessage(err, 'Could not load order timeline.')
    } finally {
      isLoading.value = false
    }
  },
  { immediate: true },
)
</script>
