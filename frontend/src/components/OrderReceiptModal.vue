<template>
  <BaseDialog
    :model-value="Boolean(order)"
    title="Order Receipt"
    :subtitle="order ? `${order.order_ref} · ${formatOrderTarget(order)}` : ''"
    max-width="sm"
    @update:model-value="handleModelUpdate"
  >
    <ReceiptView
      v-if="order"
      :order="order"
      hide-actions
      @close="emit('close')"
    />
    <template v-if="order" #footer>
      <BaseButton variant="outline" size="md" @click="emit('close')">
        Done
      </BaseButton>
      <BaseButton variant="primary" size="md" icon="printer" @click="printVisibleReceipt">
        Print receipt
      </BaseButton>
    </template>
  </BaseDialog>
</template>

<script setup lang="ts">
import type { Order } from '@/types'
import { useSettingsStore } from '@/stores/settings'
import { useToastStore } from '@/stores/toast'
import { formatOrderTarget } from '@/utils/format'
import { printReceiptFast } from '@/utils/thermalPrinter'
import ReceiptView from '@/components/ReceiptView.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'

const props = defineProps<{
  order: Order | null
}>()

const emit = defineEmits<{
  (e: 'close'): void
}>()

const settingsStore = useSettingsStore()
const toastStore = useToastStore()

const handleModelUpdate = (open: boolean) => {
  if (!open) emit('close')
}

const printVisibleReceipt = async () => {
  if (!props.order) return
  const mode = await printReceiptFast(props.order, settingsStore.settings)
  if (mode === 'thermal') {
    toastStore.success('Receipt printed', `${props.order.order_ref} sent to 80mm receipt printer.`)
  }
}
</script>
