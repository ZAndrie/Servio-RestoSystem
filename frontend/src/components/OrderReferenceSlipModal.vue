<template>
  <BaseDialog
    :model-value="Boolean(order)"
    title="Order Reference Slip"
    :subtitle="order ? `Reference ${order.order_ref} — Present to Cashier for payment` : ''"
    max-width="sm"
    @update:model-value="(open) => { if (!open) $emit('close') }"
  >
    <div v-if="order" class="space-y-4">
      <OrderReferenceSlip :order="order" />

      <div class="flex flex-wrap items-center justify-end gap-2 no-print">
        <BaseButton variant="outline" size="md" @click="$emit('close')">
          {{ doneLabel }}
        </BaseButton>
        <BaseButton variant="primary" size="md" icon="printer" @click="printSlip">
          Print Reference Slip
        </BaseButton>
      </div>

      <!-- Dedicated Body-Level 80mm Print Portal -->
      <Teleport to="body">
        <div class="receipt-print-portal" aria-hidden="true">
          <OrderReferenceSlip :order="order" for-print />
        </div>
      </Teleport>
    </div>
  </BaseDialog>
</template>

<script setup lang="ts">
import { watch, onUnmounted } from 'vue'
import type { Order } from '@/types'
import BaseDialog from '@/components/base/BaseDialog.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import OrderReferenceSlip from '@/components/OrderReferenceSlip.vue'

const props = withDefaults(
  defineProps<{
    order: Order | null
    doneLabel?: string
  }>(),
  {
    doneLabel: 'Done',
  },
)

defineEmits<{
  (e: 'close'): void
}>()

watch(
  () => Boolean(props.order),
  (isOpen) => {
    if (typeof document === 'undefined') return
    if (isOpen) {
      document.body.classList.add('printing-receipt')
    } else {
      document.body.classList.remove('printing-receipt')
    }
  },
  { immediate: true },
)

onUnmounted(() => {
  if (typeof document !== 'undefined') {
    document.body.classList.remove('printing-receipt')
  }
})

const printSlip = () => {
  window.print()
}
</script>
