<template>
  <!-- Entire available card adds 1 directly to the order on tap — crisp, instant response -->
  <button
    type="button"
    :disabled="!item.is_available"
    :aria-label="item.is_available ? `Add ${item.name} to order` : `${item.name} is sold out`"
    class="group text-left flex flex-col rounded-[var(--radius-card)] bg-[var(--color-surface)] border overflow-hidden transition-colors duration-100 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)]"
    :class="[
      !item.is_available
        ? 'border-[var(--color-line)] opacity-60 cursor-not-allowed'
        : cartQty > 0
          ? 'border-[var(--color-accent)] ring-1 ring-[var(--color-accent)]/25 shadow-[var(--shadow-card)] cursor-pointer active:translate-y-px'
          : 'border-[var(--color-line)] shadow-[var(--shadow-card)] hover:border-[var(--color-line-strong)] hover:-translate-y-px cursor-pointer active:translate-y-px',
    ]"
    @click="onTapAdd"
  >
    <div class="relative w-full overflow-hidden">
      <DishArtwork
        :name="item.name"
        :image="item.image"
        :artwork="item.artwork"
        :desaturated="!item.is_available"
      />

      <!-- Clean Architectural Tag (Reserve photo overlays strictly for Sold out & qty) -->
      <span
        v-if="!item.is_available"
        class="absolute top-2.5 left-2.5 px-2.5 py-1 rounded-[var(--radius-input)] bg-[var(--color-ink)] text-[var(--color-surface)] text-sm font-semibold"
      >
        Sold out
      </span>

      <!-- Live Quantity in Order Counter -->
      <span
        v-if="cartQty > 0"
        class="absolute top-2.5 right-2.5 min-w-[28px] h-[28px] px-2 rounded-[var(--radius-input)] bg-[var(--color-accent)] text-[var(--color-surface)] font-mono text-sm font-bold tabular-nums inline-flex items-center justify-center"
      >
        {{ cartQty }}
      </span>
    </div>

    <!-- Clean, Scannable Footer: Dish Name + Description + Price + Tactile "+" -->
    <div class="p-4 flex-1 flex flex-col justify-between gap-3 w-full">
      <div class="space-y-1">
        <div class="flex flex-wrap items-center gap-1.5">
          <span
            v-if="item.is_popular && item.is_available"
            class="inline-flex items-center gap-1 px-2 py-0.5 rounded-[6px] bg-[var(--color-accent-subtle)] text-[11px] font-semibold text-[var(--color-accent)]"
          >
            <BaseIcon name="star" :size="11" />
            <span>Popular</span>
          </span>
          <span
            v-if="item.is_available && item.daily_stock != null && item.daily_stock <= (item.low_stock_threshold ?? 5)"
            class="inline-flex items-center px-2 py-0.5 rounded-[6px] bg-[var(--color-honey-bg)] text-[11px] font-semibold text-[var(--color-honey-ink)] tabular-nums"
          >
            {{ item.daily_stock }} left
          </span>
        </div>
        <h3
          class="font-display text-base font-bold text-[var(--color-ink)] leading-snug tracking-tight"
          :class="{ 'text-[var(--color-muted)]': !item.is_available }"
        >
          {{ item.name }}
        </h3>
        <p
          v-if="item.description"
          class="text-sm text-[var(--color-muted)] leading-card-desc line-clamp-2"
        >
          {{ item.description }}
        </p>
      </div>

      <div class="flex items-center justify-between gap-2 w-full">
        <span
          class="text-base font-bold tabular-nums"
          :class="item.is_available ? 'text-[var(--color-ink)]' : 'text-[var(--color-muted)] line-through'"
        >
          {{ formatCurrency(item.price) }}
        </span>

        <span
          class="w-9 h-9 rounded-[var(--radius-input)] flex items-center justify-center transition-ui shrink-0 border"
          :class="
            item.is_available
              ? cartQty > 0
                ? 'bg-[var(--color-accent)] border-[var(--color-accent)] text-[var(--color-surface)]'
                : 'bg-[var(--color-surface-alt)] border-[var(--color-line)] text-[var(--color-ink)] group-hover:bg-[var(--color-accent)] group-hover:border-[var(--color-accent)] group-hover:text-[var(--color-surface)]'
              : 'bg-[var(--color-surface-alt)] text-[var(--color-muted)] border-[var(--color-line)]'
          "
          aria-hidden="true"
        >
          <BaseIcon name="plus" :size="17" custom-class="optical-plus" />
        </span>
      </div>
    </div>
  </button>
</template>

<script setup lang="ts">
import type { MenuItem } from '@/types'
import { formatCurrency } from '@/utils/format'
import DishArtwork from '@/components/base/DishArtwork.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

const props = withDefaults(
  defineProps<{
    item: MenuItem
    cartQty?: number
  }>(),
  {
    cartQty: 0,
  },
)

const emit = defineEmits<{
  (e: 'add', item: MenuItem): void
}>()

const onTapAdd = () => {
  if (!props.item.is_available) return
  emit('add', props.item)
}
</script>
