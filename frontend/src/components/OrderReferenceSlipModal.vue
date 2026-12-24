<template>
  <BaseDialog
    :model-value="Boolean(order)"
    title="Order Reference Slip"
    :subtitle="order ? `Reference ${order.order_ref} — Present to Cashier for payment` : ''"
    max-width="sm"
    @update:model-value="(open) => { if (!open) $emit('close') }"
  >
    <div v-if="order">
      <OrderReferenceSlip :order="order" />

      <!-- Dedicated Body-Level 80mm Print Portal -->
      <Teleport to="body">
        <div class="receipt-print-portal" aria-hidden="true">
          <OrderReferenceSlip :order="order" for-print />
        </div>
      </Teleport>
    </div>

    <template v-if="order" #footer>
      <BaseButton variant="outline" size="md" @click="$emit('close')">
        {{ doneLabel }}
      </BaseButton>
      <BaseButton variant="primary" size="md" icon="printer" @click="printSlip">
        Print Reference Slip
      </BaseButton>
    </template>
  </BaseDialog>
</template>

<script setup lang="ts">
import { watch, onUnmounted } from 'vue'
import type { Order } from '@/types'
import { useSettingsStore } from '@/stores/settings'
import { useToastStore } from '@/stores/toast'
import { printReferenceSlipFast } from '@/utils/thermalPrinter'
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

const settingsStore = useSettingsStore()
const toastStore = useToastStore()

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

const printSlip = async () => {
  if (!props.order) return
  const mode = await printReferenceSlipFast(props.order, settingsStore.settings)
  if (mode === 'thermal') {
    toastStore.success('Reference slip printed', `${props.order.order_ref} sent to 80mm receipt printer.`)
  }
}
</script>
