<template>
  <div class="flex flex-col h-full">
    <!-- Panel Header -->
    <div
      v-if="!hideHeader"
      class="px-5 pt-5 pb-4 border-b border-[var(--color-line)] flex items-center justify-between gap-2 shrink-0"
    >
      <div class="flex items-center gap-2 min-w-0">
        <h2 class="font-display text-xl font-bold text-[var(--color-ink)] truncate">
          Your Order
        </h2>
        <span
          v-if="cartStore.isTakeout"
          class="px-2.5 py-0.5 rounded-[var(--radius-input)] bg-[var(--color-accent-subtle)] border border-[var(--color-accent)]/35 text-sm font-semibold text-[var(--color-accent)] shrink-0"
        >
          Takeout
        </span>
        <span
          v-else-if="tableNumber"
          class="px-2.5 py-0.5 rounded-[var(--radius-input)] bg-[var(--color-surface-alt)] border border-[var(--color-line)] text-sm font-semibold text-[var(--color-ink)] tabular-nums shrink-0"
        >
          {{ friendlyTableName }}
        </span>
      </div>

      <button
        v-if="cartStore.items.length > 0"
        type="button"
        class="touch-extend-44 px-2 py-1 rounded-[var(--radius-input)] text-sm font-semibold text-[var(--color-muted)] hover:text-[var(--color-berry-ink)] transition-ui cursor-pointer shrink-0"
        @click="cartStore.clearCartWithUndo()"
      >
        Clear list
      </button>
    </div>

    <!-- Takeout Guest Name Input (Optional) -->
    <div
      v-if="cartStore.isTakeout"
      class="mx-5 mt-3 space-y-1 shrink-0"
    >
      <label :for="takeoutInputId" class="block text-sm font-semibold text-[var(--color-muted)]">
        Guest name (optional)
      </label>
      <input
        :id="takeoutInputId"
        :value="cartStore.customerName"
        type="text"
        maxlength="100"
        placeholder="e.g. Juan Dela Cruz"
        class="w-full min-h-[40px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] placeholder:text-[var(--color-muted)] focus:border-[var(--color-accent)] focus:outline-none transition-ui"
        @input="onCustomerInput"
      />
    </div>

    <!-- Context Strip: Editing Unpaid Order OR Adding Extra Food -->
    <div
      v-if="cartStore.isEditingUnpaid"
      class="mx-5 mt-3 px-3.5 py-2.5 rounded-[var(--radius-input)] bg-[var(--color-accent-subtle)] border border-[var(--color-accent)]/40 flex items-center justify-between gap-2 text-sm text-[var(--color-ink)]"
    >
      <span class="font-semibold truncate">
        Overriding {{ cartStore.activeOrderRef || 'order' }} · {{ targetLabel }}
      </span>
      <button
        type="button"
        class="touch-extend-44 text-sm font-semibold underline cursor-pointer shrink-0"
        @click="$emit('cancel-edit')"
      >
        Back to bill
      </button>
    </div>

    <div
      v-else-if="cartStore.isAddonMode"
      class="mx-5 mt-3 px-3.5 py-2.5 rounded-[var(--radius-input)] bg-[var(--color-honey-bg)] border border-[var(--color-honey)]/50 flex items-center justify-between gap-2 text-sm text-[var(--color-honey-ink)]"
    >
      <span class="font-semibold truncate">
        Adding extra dishes to {{ friendlyTableName }}
      </span>
      <button
        type="button"
        class="touch-extend-44 text-sm font-semibold underline cursor-pointer shrink-0"
        @click="cartStore.clearCart()"
      >
        Cancel
      </button>
    </div>

    <!-- Order Items List -->
    <div class="flex-1 overflow-y-auto px-5 py-4">
      <div
        v-if="cartStore.items.length === 0"
        class="h-full min-h-[180px] flex flex-col items-center justify-center text-center px-4 py-8"
      >
        <div class="w-12 h-12 rounded-[var(--radius-input)] bg-[var(--color-surface-alt)] border border-[var(--color-line)] flex items-center justify-center text-[var(--color-muted)] mb-3">
          <BaseIcon name="cloche" :size="22" custom-class="optical-cloche" />
        </div>
        <p class="font-display text-lg font-bold text-[var(--color-ink)]">
          Kain na!
        </p>
        <p class="mt-1 text-sm text-[var(--color-muted)] text-pretty max-w-[26ch]">
          {{
            cartStore.hasValidTarget
              ? `Tap dishes on the left to add them to ${targetLabel}.`
              : 'Select a dining table or switch to Takeout above, then tap dishes.'
          }}
        </p>
      </div>

      <ul v-else class="divide-y divide-[var(--color-line)]">
        <li
          v-for="(item, index) in cartStore.items"
          :key="itemKey(item, index)"
          class="py-3.5 first:pt-0 last:pb-0 space-y-2.5"
        >
          <div class="flex items-start gap-3">
            <DishArtwork
              :name="item.name"
              :image="item.image"
              :artwork="item.artwork"
              compact
            />

            <div class="min-w-0 flex-1">
              <div class="flex items-start justify-between gap-2">
                <div class="min-w-0">
                  <p class="text-base font-bold text-[var(--color-ink)] leading-order-line truncate">
                    {{ item.name }}
                  </p>
                  <span
                    v-if="cartStore.isItemSoldOut(item.menu_item_id)"
                    class="inline-flex items-center mt-0.5 px-2.5 py-0.5 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] text-[var(--color-berry-ink)] text-sm font-semibold"
                  >
                    Sold out · remove
                  </span>
                </div>

                <button
                  type="button"
                  class="touch-extend-44 w-7 h-7 -mt-0.5 -mr-1 rounded-[var(--radius-input)] flex items-center justify-center text-[var(--color-muted)] hover:text-[var(--color-berry-ink)] hover:bg-[var(--color-berry-bg)] transition-ui cursor-pointer shrink-0"
                  :aria-label="`Remove ${item.name}`"
                  @click="cartStore.removeItemAt(index)"
                >
                  <BaseIcon name="x" :size="15" />
                </button>
              </div>

              <div class="mt-2 flex items-center justify-between gap-2">
                <!-- Quantity Stepper -->
                <div class="inline-flex items-center gap-2">
                  <button
                    type="button"
                    class="touch-extend-44 w-8 h-8 rounded-[var(--radius-input)] bg-[var(--color-surface-alt)] border border-[var(--color-line)] hover:border-[var(--color-line-strong)] flex items-center justify-center text-[var(--color-ink)] active:translate-y-px transition-ui cursor-pointer"
                    :aria-label="`Decrease quantity of ${item.name}`"
                    @click="cartStore.updateQuantity(index, -1)"
                  >
                    <BaseIcon name="minus" :size="14" />
                  </button>

                  <span
                    class="min-w-[2.25ch] text-center text-base font-bold tabular-nums text-[var(--color-ink)] select-none"
                    aria-live="polite"
                  >
                    {{ item.quantity }}
                  </span>

                  <button
                    type="button"
                    :disabled="cartStore.isItemSoldOut(item.menu_item_id)"
                    class="touch-extend-44 w-8 h-8 rounded-[var(--radius-input)] bg-[var(--color-surface-alt)] border border-[var(--color-line)] hover:border-[var(--color-line-strong)] flex items-center justify-center text-[var(--color-ink)] active:translate-y-px transition-ui cursor-pointer disabled:opacity-40 disabled:cursor-not-allowed"
                    :aria-label="`Increase quantity of ${item.name}`"
                    @click="cartStore.updateQuantity(index, 1)"
                  >
                    <BaseIcon name="plus" :size="14" custom-class="optical-plus" />
                  </button>
                </div>

                <span class="text-base font-bold tabular-nums text-[var(--color-ink)] text-right">
                  {{ formatCurrency(item.unit_price * item.quantity) }}
                </span>
              </div>
            </div>
          </div>

          <!-- Optional Kitchen Note (Progressive Disclosure) -->
          <div>
            <button
              v-if="!openNotes[itemKey(item, index)] && !item.notes"
              type="button"
              class="touch-extend-44 inline-flex items-center gap-1.5 text-sm font-semibold text-[var(--color-muted)] hover:text-[var(--color-accent)] transition-ui cursor-pointer"
              @click="openNotes[itemKey(item, index)] = true"
            >
              <BaseIcon name="note" :size="13" />
              <span>Add kitchen note</span>
            </button>

            <div v-else class="flex items-center gap-2">
              <div class="relative flex-1 flex items-center">
                <span class="absolute left-3 text-sm font-semibold text-[var(--color-accent)] pointer-events-none">
                  Note:
                </span>
                <input
                  type="text"
                  :value="item.notes"
                  placeholder="e.g. No garlic, less ice, extra rice"
                  :aria-label="`Kitchen note for ${item.name}`"
                  class="w-full min-h-[40px] pl-15 pr-3 py-1.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] placeholder:text-[var(--color-muted)] focus:border-[var(--color-accent)] focus:outline-none transition-ui"
                  @input="onNoteInput(index, $event)"
                />
              </div>
              <button
                type="button"
                class="touch-extend-44 w-9 h-9 rounded-[var(--radius-input)] flex items-center justify-center text-[var(--color-muted)] hover:text-[var(--color-berry-ink)] hover:bg-[var(--color-berry-bg)] cursor-pointer shrink-0"
                :aria-label="item.notes ? `Clear kitchen note for ${item.name}` : 'Hide note input'"
                @click="clearOrHideNote(index, item)"
              >
                <BaseIcon name="x" :size="14" />
              </button>
            </div>
          </div>
        </li>
      </ul>
    </div>

    <!-- Footer Totals, BIR Discount & Send CTA -->
    <div class="px-5 pt-3.5 safe-pb bg-[var(--color-bg)] border-t border-[var(--color-line)] space-y-3 shrink-0">
      <!-- Progressive Disclosure BIR Discount Control -->
      <div v-if="cartStore.items.length > 0" class="space-y-2">
        <button
          type="button"
          class="w-full min-h-[36px] flex items-center justify-between text-sm font-semibold text-[var(--color-muted)] hover:text-[var(--color-ink)] transition-ui cursor-pointer"
          :aria-expanded="showDiscounts"
          @click="showDiscounts = !showDiscounts"
        >
          <span>
            {{ cartStore.discountType === 'none' ? 'Apply discount (Senior / PWD / Promo)' : `Discount: ${activeDiscountText}` }}
          </span>
          <BaseIcon :name="showDiscounts ? 'chevron-up' : 'chevron-down'" :size="15" />
        </button>

        <div v-if="showDiscounts" class="space-y-2 pt-1">
          <div class="grid grid-cols-4 gap-1.5" role="group" aria-label="Discount type">
            <button
              v-for="opt in discountOptions"
              :key="opt.value"
              type="button"
              class="min-h-[40px] px-2 rounded-[var(--radius-input)] border text-xs font-semibold transition-ui cursor-pointer"
              :class="
                cartStore.discountType === opt.value
                  ? 'bg-[var(--color-ink)] text-[var(--color-surface)] border-[var(--color-ink)]'
                  : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
              "
              @click="selectDiscount(opt.value)"
            >
              {{ opt.label }}
            </button>
          </div>

          <div v-if="cartStore.discountType === 'promo'" class="relative">
            <label for="pos-promo-discount" class="sr-only">Promo discount amount in PHP</label>
            <span class="absolute left-3 top-1/2 -translate-y-1/2 text-sm font-bold text-[var(--color-muted)]">₱</span>
            <input
              id="pos-promo-discount"
              :value="cartStore.promoDiscount ?? ''"
              type="number"
              min="0"
              :max="cartStore.estimatedSubtotal"
              step="0.01"
              placeholder="Promo discount amount"
              class="w-full min-h-[40px] pl-8 pr-3 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] text-sm font-semibold tabular-nums text-right text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              @input="onPromoInput"
            />
          </div>
        </div>
      </div>

      <div class="space-y-1.5">
        <div class="flex items-center justify-between text-[15px] text-[var(--color-muted)]">
          <span>Subtotal ({{ cartStore.itemCount }} {{ cartStore.itemCount === 1 ? 'item' : 'items' }})</span>
          <span class="tabular-nums font-semibold text-[var(--color-ink)] text-right">
            {{ formatCurrency(cartStore.pricing.subtotal) }}
          </span>
        </div>

        <div
          v-if="cartStore.pricing.discount_amount > 0"
          class="flex items-center justify-between text-sm text-[var(--color-leaf-ink)]"
        >
          <span>{{ activeDiscountText }}</span>
          <span class="tabular-nums font-semibold text-right">
            −{{ formatCurrency(cartStore.pricing.discount_amount) }}
          </span>
        </div>

        <div
          v-if="cartStore.items.length > 0 && settingsStore.vatEnabled"
          class="flex items-center justify-between text-sm text-[var(--color-muted)]"
        >
          <span>{{ cartStore.discountType === 'senior' || cartStore.discountType === 'pwd' ? 'VAT (Exempt)' : '12% VAT (incl.)' }}</span>
          <span class="tabular-nums text-[var(--color-ink)] text-right">
            {{ formatCurrency(cartStore.pricing.vat_amount) }}
          </span>
        </div>

        <div
          v-if="displayedServiceCharge > 0"
          class="flex items-center justify-between text-sm text-[var(--color-muted)]"
        >
          <span>Service charge{{ settingsStore.serviceChargeRate > 0 ? ` (${settingsStore.serviceChargeRate}%)` : '' }}</span>
          <span class="tabular-nums font-semibold text-[var(--color-ink)] text-right">
            {{ formatCurrency(displayedServiceCharge) }}
          </span>
        </div>

        <div class="pt-2 border-t border-[var(--color-line)] flex items-baseline justify-between gap-2">
          <span class="text-base font-bold text-[var(--color-ink)]">
            Total to Pay
          </span>
          <span class="servio-total-numeral text-xl font-bold text-[var(--color-accent)] text-right">
            {{ formatCurrency(displayedTotal) }}
          </span>
        </div>

        <p
          v-if="cartStore.hasSoldOutItems"
          role="alert"
          class="text-sm font-semibold text-[var(--color-berry-ink)] text-pretty"
        >
          Remove sold-out dishes above before proceeding to payment.
        </p>
        <p v-else class="text-sm text-[var(--color-muted)] text-pretty">
          Pay first, dine after — order goes to the kitchen once paid.
        </p>
      </div>

      <BaseButton
        variant="primary"
        size="lg"
        trailing-icon="chevron-right"
        :disabled="cartStore.items.length === 0 || !cartStore.hasValidTarget || cartStore.hasSoldOutItems || ordersStore.isSubmitting"
        :loading="ordersStore.isSubmitting"
        custom-class="w-full"
        @click="$emit('place-order')"
      >
        {{
          ordersStore.isSubmitting
            ? (authStore.canCollectPayment ? 'Saving order...' : 'Creating reference slip...')
            : cartStore.isEditingUnpaid
              ? 'Save Override & Collect Payment'
              : cartStore.isAddonMode
                ? (authStore.canCollectPayment ? 'Pay for Extra Items' : 'Place Extra Order & Print Ref Slip')
                : (authStore.canCollectPayment ? 'Proceed to Payment' : 'Place Order & Print Ref Slip')
        }}
      </BaseButton>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, reactive, computed } from 'vue'
import { useId } from '@vuetify/v0'
import type { DiscountType, OrderItem } from '@/types'
import { useAuthStore } from '@/stores/auth'
import { useCartStore } from '@/stores/cart'
import { useOrdersStore } from '@/stores/orders'
import { useSettingsStore } from '@/stores/settings'
import { formatCurrency, formatTableLabel } from '@/utils/format'
import { formatDiscountLabel } from '@/utils/pricing'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import DishArtwork from '@/components/base/DishArtwork.vue'

const props = withDefaults(
  defineProps<{
    tableNumber?: string
    serviceCharge?: number | null
    hideHeader?: boolean
  }>(),
  {
    tableNumber: '',
    serviceCharge: null,
    hideHeader: false,
  },
)

defineEmits<{
  (e: 'place-order'): void
  (e: 'cancel-edit'): void
}>()

const authStore = useAuthStore()
const cartStore = useCartStore()
const ordersStore = useOrdersStore()
const settingsStore = useSettingsStore()

const displayedServiceCharge = computed(() =>
  props.serviceCharge !== null && props.serviceCharge !== undefined && props.serviceCharge > 0
    ? props.serviceCharge
    : cartStore.pricing.service_charge,
)

const displayedTotal = computed(() => {
  if (props.serviceCharge !== null && props.serviceCharge !== undefined && props.serviceCharge > 0) {
    return Number((cartStore.pricing.total - cartStore.pricing.service_charge + props.serviceCharge).toFixed(2))
  }
  return cartStore.pricing.total
})
const takeoutInputId = `takeout-guest-${useId()}`
const openNotes = reactive<Record<string, boolean>>({})
const showDiscounts = ref(cartStore.discountType !== 'none')

const discountOptions: { label: string; value: DiscountType }[] = [
  { label: 'None', value: 'none' },
  { label: 'Senior', value: 'senior' },
  { label: 'PWD', value: 'pwd' },
  { label: 'Promo', value: 'promo' },
]

const itemKey = (item: OrderItem, index: number) =>
  item.client_key || `${item.menu_item_id}-${index}`

const friendlyTableName = computed(() => formatTableLabel(props.tableNumber))

const targetLabel = computed(() =>
  cartStore.isTakeout ? 'Takeout' : friendlyTableName.value || 'this table',
)

const activeDiscountText = computed(() => formatDiscountLabel(cartStore.discountType))

const onCustomerInput = (e: Event) => {
  cartStore.setCustomerName((e.target as HTMLInputElement).value)
}

const selectDiscount = (type: DiscountType) => {
  cartStore.setDiscount(type, type === 'promo' ? (cartStore.promoDiscount ?? 0) : null)
}

const onPromoInput = (e: Event) => {
  const val = Number((e.target as HTMLInputElement).value)
  cartStore.setDiscount('promo', Number.isFinite(val) && val >= 0 ? val : 0)
}

const onNoteInput = (index: number, event: Event) => {
  cartStore.updateNotes(index, (event.target as HTMLInputElement).value)
}

const clearOrHideNote = (index: number, item: OrderItem) => {
  if (item.notes) {
    cartStore.updateNotes(index, '')
  }
  openNotes[itemKey(item, index)] = false
}
</script>
