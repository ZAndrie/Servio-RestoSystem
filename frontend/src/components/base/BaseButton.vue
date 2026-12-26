<template>
  <Button.Root
    :disabled="disabled || loading"
    :loading="loading"
    :grace="0"
    :aria-label="ariaLabel"
    renderless
    v-slot="{ attrs, isLoading, isDisabled }"
  >
    <button
      v-bind="attrs"
      :type="type"
      :form="form"
      :title="title"
      :class="[
        'inline-flex items-center justify-center font-semibold select-none transition-all duration-150 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]/35',
        shapeClass,
        sizeClass,
        variantClass,
        isDisabled ? 'opacity-50 cursor-not-allowed' : 'cursor-pointer active:scale-[0.985]',
        customClass,
      ]"
      @click="handleClick"
    >
      <!-- Processing spinner (fixed dimensions to prevent layout shift) -->
      <svg
        v-if="isLoading"
        class="w-4 h-4 animate-spin shrink-0"
        fill="none"
        viewBox="0 0 24 24"
        aria-hidden="true"
      >
        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="3" />
        <path
          class="opacity-85"
          fill="currentColor"
          d="M4 12a8 8 0 0 1 8-8V0C5.37 0 0 5.37 0 12h4Z"
        />
      </svg>

      <!-- Leading icon with Term 2 optical centre nudge -->
      <span
        v-else-if="$slots.icon || icon"
        class="inline-flex items-center justify-center optical-nav-icon shrink-0"
        aria-hidden="true"
      >
        <slot name="icon">
          <BaseIcon v-if="icon" :name="icon" :size="iconSize" />
        </slot>
      </span>

      <span v-if="$slots.default" class="inline-flex items-center leading-none">
        <slot />
      </span>

      <!-- Trailing icon with Term 2 optical nudge -->
      <span
        v-if="$slots.trailing || trailingIcon"
        class="inline-flex items-center justify-center optical-chevron shrink-0"
        aria-hidden="true"
      >
        <slot name="trailing">
          <BaseIcon v-if="trailingIcon" :name="trailingIcon" :size="iconSize" />
        </slot>
      </span>
    </button>
  </Button.Root>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { Button } from '@vuetify/v0'
import BaseIcon from '@/components/icons/BaseIcon.vue'

type ButtonVariant =
  | 'primary'
  | 'secondary'
  | 'outline'
  | 'subtle'
  | 'ghost'
  | 'danger'
  | 'danger-soft'
  | 'dark'
  | 'kds-primary'
  | 'kds-ready'

const VARIANT_CLASSES: Record<ButtonVariant, string> = {
  primary:
    'bg-[var(--color-accent)] hover:bg-[var(--color-accent-hover)] text-white border border-black/10 shadow-[0_1px_2px_rgba(12,13,18,0.12),inset_0_1px_0_rgba(255,255,255,0.18)]',
  dark:
    'bg-[var(--color-ink)] hover:bg-[#232630] text-white border border-black/15 shadow-[0_1px_2px_rgba(12,13,18,0.14),inset_0_1px_0_rgba(255,255,255,0.08)]',
  secondary:
    'bg-[var(--color-surface-alt)] hover:bg-[var(--color-surface-hover)] text-[var(--color-ink)] border border-[var(--color-line)]',
  outline:
    'bg-[var(--color-surface)] hover:bg-[var(--color-bg)] text-[var(--color-ink)] border border-[var(--color-line-strong)]/80 hover:border-[var(--color-ink)]/30 shadow-[0_1px_2px_rgba(12,13,18,0.04)]',
  subtle:
    'bg-[var(--color-bg)] hover:bg-[var(--color-surface-alt)] text-[var(--color-ink)] border border-[var(--color-line)] hover:border-[var(--color-line-strong)] shadow-[0_1px_1px_rgba(12,13,18,0.03)]',
  ghost:
    'bg-transparent hover:bg-[var(--color-surface-alt)] text-[var(--color-muted)] hover:text-[var(--color-ink)] border border-transparent',
  danger:
    'bg-[var(--color-berry-ink)] hover:opacity-90 text-white border border-transparent shadow-[0_1px_2px_rgba(12,13,18,0.14)]',
  'danger-soft':
    'bg-[var(--color-bg)] hover:bg-[var(--color-berry-bg)] text-[var(--color-muted)] hover:text-[var(--color-berry-ink)] border border-[var(--color-line)] hover:border-[var(--color-berry)]/45 shadow-[0_1px_1px_rgba(12,13,18,0.03)]',
  'kds-primary':
    'bg-[var(--color-kds-pot)] hover:brightness-105 text-[var(--color-kds-bg)] font-bold border border-transparent',
  'kds-ready':
    'bg-[var(--color-kds-leaf)] hover:brightness-105 text-[var(--color-kds-bg)] font-bold border border-transparent',
}

const props = withDefaults(
  defineProps<{
    type?: 'button' | 'submit' | 'reset'
    form?: string
    variant?: ButtonVariant
    size?: 'xs' | 'sm' | 'md' | 'lg'
    pill?: boolean
    iconOnly?: boolean
    disabled?: boolean
    loading?: boolean
    icon?: string
    trailingIcon?: string
    title?: string
    ariaLabel?: string
    customClass?: string
  }>(),
  {
    type: 'button',
    form: undefined,
    variant: 'primary',
    size: 'md',
    pill: false,
    iconOnly: false,
    disabled: false,
    loading: false,
    icon: '',
    trailingIcon: '',
    title: undefined,
    ariaLabel: undefined,
    customClass: '',
  },
)

const emit = defineEmits<{
  (e: 'click', event: MouseEvent): void
}>()

const handleClick = (event: MouseEvent) => {
  if (props.disabled || props.loading) return
  emit('click', event)
}

const iconSize = computed(() => {
  if (props.size === 'xs') return 14
  if (props.size === 'sm') return 15
  if (props.size === 'lg') return 20
  return 18
})

const shapeClass = computed(() =>
  props.pill ? 'rounded-[var(--radius-pill)]' : 'rounded-[var(--radius-input)]',
)

const sizeClass = computed(() => {
  switch (props.size) {
    case 'xs':
      return props.iconOnly
        ? 'h-[34px] w-9 px-0 whitespace-nowrap shrink-0 touch-extend-44'
        : 'h-[34px] px-2.5 text-[13px] gap-1.5 whitespace-nowrap shrink-0 touch-extend-44'
    case 'sm':
      return props.iconOnly
        ? 'h-[38px] w-[38px] px-0 whitespace-nowrap shrink-0 touch-extend-44'
        : 'min-h-[38px] px-3.5 text-sm gap-1.5 whitespace-nowrap shrink-0 touch-extend-44'
    case 'lg':
      return 'min-h-[48px] px-6 text-base gap-2'
    case 'md':
    default:
      return 'min-h-[44px] px-5 text-base gap-2'
  }
})

const variantClass = computed(() => VARIANT_CLASSES[props.variant] ?? VARIANT_CLASSES.primary)
</script>
