<template>
  <div class="space-y-3">
    <!-- Wide Two-Column On-Screen Receipt Preview inside Dialog -->
    <ReceiptSlip :order="order" landscape-preview />

    <!-- Print Actions (Hidden when rendered inside BaseDialog #footer or during @media print) -->
    <div v-if="!hideActions" class="flex flex-wrap items-center justify-end gap-2 no-print">
      <BaseButton variant="outline" size="md" @click="$emit('close')">
        Done
      </BaseButton>
      <BaseButton variant="primary" size="md" icon="printer" @click="printReceipt">
        Print 80mm receipt
      </BaseButton>
    </div>

    <!-- Dedicated Body-Level Print Portal (Bypasses BaseDialog overflow/max-height & body scroll-lock) -->
    <Teleport to="body">
      <div class="receipt-print-portal" aria-hidden="true">
        <ReceiptSlip :order="order" for-print />
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'
import type { Order } from '@/types'
import BaseButton from '@/components/base/BaseButton.vue'
import ReceiptSlip from '@/components/ReceiptSlip.vue'

withDefaults(
  defineProps<{
    order: Order
    hideActions?: boolean
  }>(),
  {
    hideActions: false,
  },
)

defineEmits<{
  (e: 'close'): void
}>()

onMounted(() => {
  if (typeof document !== 'undefined') {
    document.body.classList.add('printing-receipt')
  }
})

onUnmounted(() => {
  if (typeof document !== 'undefined') {
    document.body.classList.remove('printing-receipt')
  }
})

const printReceipt = () => {
  window.print()
}

defineExpose({ printReceipt })
</script>
