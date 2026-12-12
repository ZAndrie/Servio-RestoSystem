<template>
  <span
    :class="wrapperClass"
    class="inline-flex items-center justify-center shrink-0 select-none overflow-hidden"
  >
    <img
      :src="imgSrc"
      :alt="altText"
      :class="imgClass"
      class="object-contain select-none"
      decoding="async"
    />
  </span>
</template>

<script setup lang="ts">
import { computed } from 'vue'

const props = withDefaults(
  defineProps<{
    size?: 'sm' | 'md' | 'lg'
    variant?: 'lockup' | 'icon'
    dark?: boolean
    alt?: string
  }>(),
  {
    size: 'md',
    variant: 'lockup',
    dark: false,
    alt: 'Servio Restaurant System',
  },
)

const altText = computed(() => props.alt)

const imgSrc = computed(() =>
  props.variant === 'icon' ? '/servio-logo-icon.jpg' : '/servio-logo.jpg',
)

const wrapperClass = computed(() => {
  if (props.variant === 'icon') {
    const dim =
      props.size === 'sm'
        ? 'w-8 h-8 rounded-[8px] p-0.5'
        : props.size === 'lg'
          ? 'w-12 h-12 rounded-[10px] p-1'
          : 'w-10 h-10 rounded-[9px] p-0.5'
    return `${dim} bg-white ${props.dark ? 'border border-white/15 shadow-xs' : 'border border-[var(--color-line)] shadow-xs'}`
  }

  if (props.dark) {
    const pad =
      props.size === 'sm'
        ? 'px-2 py-1 rounded-[8px]'
        : props.size === 'lg'
          ? 'px-3.5 py-1.5 rounded-[10px]'
          : 'px-2.5 py-1 rounded-[9px]'
    return `${pad} bg-white/95 border border-white/20 shadow-xs`
  }

  return 'px-1 py-0.5 rounded-[8px] bg-white'
})

const imgClass = computed(() => {
  if (props.variant === 'icon') {
    return 'w-full h-full'
  }
  if (props.size === 'sm') return 'h-7 sm:h-8 w-auto'
  if (props.size === 'lg') return 'h-11 sm:h-12 w-auto'
  return 'h-10 sm:h-11 w-auto'
})
</script>
