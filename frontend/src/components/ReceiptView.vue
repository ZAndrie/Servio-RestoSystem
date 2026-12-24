<template>
  <div class="space-y-3">
    <!-- Unified Single-Column On-Screen Receipt Preview inside Dialog -->
    <ReceiptSlip :order="order" />

    <!-- Print Actions (Hidden when rendered inside BaseDialog #footer or during @media print) -->
    <div v-if="!hideActions" class="flex flex-wrap items-center justify-end gap-2 no-print">
      <BaseButton variant="outline" size="md" @click="$emit('close')">
        Done
      </BaseButton>
      <BaseButton variant="primary" size="md" icon="printer" @click="printReceipt">
        Print receipt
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
import { useSettingsStore } from '@/stores/settings'
import { useToastStore } from '@/stores/toast'
import { printReceiptFast } from '@/utils/thermalPrinter'
import BaseButton from '@/components/base/BaseButton.vue'
import ReceiptSlip from '@/components/ReceiptSlip.vue'

const props = withDefaults(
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

const settingsStore = useSettingsStore()
const toastStore = useToastStore()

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

const printReceipt = async () => {
  const mode = await printReceiptFast(props.order, settingsStore.settings)
  if (mode === 'thermal') {
    toastStore.success('Receipt printed', `${props.order.order_ref} sent to 80mm receipt printer.`)
  }
}

defineExpose({ printReceipt })
</script>
