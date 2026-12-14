<template>
  <BaseDialog
    :model-value="Boolean(order)"
    title="Issue refund"
    :subtitle="order ? `${order.order_ref} · ${formatOrderTarget(order)}` : ''"
    max-width="sm"
    @update:model-value="(open) => { if (!open) $emit('close') }"
  >
    <div v-if="isLoading" class="py-8 text-center text-base text-[var(--color-muted)]">
      Loading payment ledger...
    </div>

    <div
      v-else-if="loadError"
      role="alert"
      class="rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/40 p-4 text-sm font-semibold text-[var(--color-berry-ink)]"
    >
      {{ loadError }}
    </div>

    <form v-else id="refund-order-form" novalidate class="space-y-3" @submit.prevent="submitRefund">
      <div
        v-if="summary"
        class="rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] p-3 space-y-1 text-xs sm:text-sm"
      >
        <div class="flex justify-between">
          <span class="text-[var(--color-muted)]">Total charged</span>
          <span class="font-semibold tabular-nums text-[var(--color-ink)]">
            {{ formatCurrency(summary.charged_total) }}
          </span>
        </div>
        <div class="flex justify-between">
          <span class="text-[var(--color-muted)]">Already refunded</span>
          <span class="font-semibold tabular-nums text-[var(--color-ink)]">
            {{ formatCurrency(summary.refunded_total) }}
          </span>
        </div>
        <div class="pt-1.5 border-t border-[var(--color-line)] flex justify-between font-bold">
          <span class="text-[var(--color-ink)]">Remaining refundable</span>
          <span class="tabular-nums text-[var(--color-accent)]">
            {{ formatCurrency(summary.net_paid) }}
          </span>
        </div>
      </div>

      <div v-if="summary && summary.net_paid <= 0" class="p-3.5 rounded-[var(--radius-input)] bg-[var(--color-surface-alt)] text-sm text-[var(--color-muted)] text-center">
        This order has already been fully refunded.
      </div>

      <template v-else>
        <div class="grid grid-cols-2 gap-3">
          <div class="space-y-1.5">
            <label for="refund-method" class="block text-sm font-semibold text-[var(--color-ink)]">
              Refund method
            </label>
            <BaseSelect
              id="refund-method"
              v-model="method"
              :options="methodOptions"
              aria-label="Refund method"
            />
          </div>

          <div class="space-y-1.5">
            <label for="refund-amount" class="block text-sm font-semibold text-[var(--color-ink)]">
              Amount (PHP)
            </label>
            <input
              id="refund-amount"
              v-model.number="amount"
              type="number"
              min="0.01"
              :max="summary?.net_paid ?? undefined"
              step="0.01"
              required
              class="w-full min-h-[44px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-base font-bold tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            />
          </div>
        </div>

        <div v-if="method !== 'cash'" class="space-y-1.5">
          <label for="refund-ref" class="block text-sm font-semibold text-[var(--color-ink)]">
            Reference number (optional)
          </label>
          <input
            id="refund-ref"
            v-model="referenceNo"
            type="text"
            placeholder="e.g. GCASH-REF-01"
            class="w-full min-h-[44px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-base text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
          />
        </div>

        <div class="space-y-1.5">
          <label for="refund-reason" class="block text-sm font-semibold text-[var(--color-ink)]">
            Reason for refund
          </label>
          <textarea
            id="refund-reason"
            v-model="reason"
            rows="2"
            required
            placeholder="e.g. Missing item or kitchen error"
            class="w-full px-3.5 py-2.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-base text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
          />
        </div>

        <p v-if="formError" role="alert" class="text-sm font-semibold text-[var(--color-berry-ink)]">
          {{ formError }}
        </p>
      </template>
    </form>

    <template #footer>
      <BaseButton variant="ghost" size="md" @click="$emit('close')">
        Cancel
      </BaseButton>
      <BaseButton
        v-if="!summary || summary.net_paid > 0"
        type="submit"
        form="refund-order-form"
        variant="danger"
        size="md"
        :loading="ordersStore.isSubmitting"
        :disabled="isLoading || ordersStore.isSubmitting"
      >
        Confirm refund
      </BaseButton>
    </template>
  </BaseDialog>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import type { Order, OrderPaymentsSummary, PaymentMethod } from '@/types'
import { extractApiErrorMessage } from '@/services/api'
import { orderService } from '@/services/orderService'
import { useOrdersStore } from '@/stores/orders'
import { formatCurrency, formatOrderTarget } from '@/utils/format'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'
import BaseSelect, { type SelectOption } from '@/components/base/BaseSelect.vue'

const props = defineProps<{
  order: Order | null
}>()

const emit = defineEmits<{
  (e: 'close'): void
  (e: 'refunded'): void
}>()

const ordersStore = useOrdersStore()

const isLoading = ref(false)
const loadError = ref<string | null>(null)
const summary = ref<OrderPaymentsSummary | null>(null)
const method = ref<PaymentMethod>('cash')
const amount = ref<number>(0)
const referenceNo = ref('')
const reason = ref('')
const formError = ref('')

const methodOptions: SelectOption<PaymentMethod>[] = [
  { label: 'Cash', value: 'cash' },
  { label: 'GCash', value: 'gcash' },
  { label: 'Card', value: 'card' },
]

watch(
  () => props.order?.id,
  async (orderId) => {
    formError.value = ''
    reason.value = ''
    referenceNo.value = ''
    if (!orderId) {
      summary.value = null
      loadError.value = null
      return
    }
    isLoading.value = true
    loadError.value = null
    try {
      const res = await orderService.getOrderPayments(orderId)
      summary.value = res
      method.value = props.order?.payment_method || 'cash'
      amount.value = res.net_paid
    } catch (err: unknown) {
      loadError.value = extractApiErrorMessage(err, 'Could not load order payment ledger.')
    } finally {
      isLoading.value = false
    }
  },
  { immediate: true },
)

const submitRefund = async () => {
  if (!props.order || !summary.value) return
  formError.value = ''
  const numAmount = Number(amount.value)
  if (!Number.isFinite(numAmount) || numAmount <= 0) {
    formError.value = 'Enter a valid refund amount greater than ₱0.'
    return
  }
  if (numAmount > summary.value.net_paid) {
    formError.value = `Refund cannot exceed ${formatCurrency(summary.value.net_paid)}.`
    return
  }
  if (reason.value.trim().length < 3) {
    formError.value = 'Please enter a short reason (at least 3 characters).'
    return
  }

  const ok = await ordersStore.refundOrder(props.order.id, {
    payment_method: method.value,
    amount: numAmount,
    reason: reason.value.trim(),
    reference_no: referenceNo.value.trim() || undefined,
  })
  if (ok) {
    emit('refunded')
    emit('close')
  }
}
</script>
