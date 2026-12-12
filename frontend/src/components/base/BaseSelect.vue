<template>
  <div ref="containerRef" class="relative w-full">
    <button
      :id="buttonId"
      type="button"
      role="combobox"
      :disabled="disabled"
      :aria-expanded="isOpen"
      :aria-controls="listboxId"
      :aria-labelledby="ariaLabelledby"
      :aria-label="!ariaLabelledby ? ariaLabel || placeholder : undefined"
      :aria-invalid="invalid || undefined"
      class="w-full min-h-[44px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-base text-left flex items-center justify-between gap-2 transition-ui focus:border-[var(--color-accent)] focus:outline-none"
      :class="[
        invalid ? 'border-[var(--color-berry)]' : 'border-[var(--color-line)] hover:border-[var(--color-line-strong)]',
        disabled ? 'opacity-55 cursor-not-allowed' : 'cursor-pointer',
      ]"
      @click="toggleOpen"
      @keydown="handleKeyDown"
    >
      <span
        class="truncate"
        :class="selectedOption ? 'text-[var(--color-ink)] font-medium' : 'text-[var(--color-muted)]'"
      >
        {{ selectedOption ? selectedOption.label : placeholder }}
      </span>
      <BaseIcon
        name="chevron-down"
        :size="16"
        :custom-class="[
          'text-[var(--color-muted)] shrink-0 optical-chevron transition-transform duration-150',
          isOpen ? 'rotate-180' : '',
        ].join(' ')"
      />
    </button>

    <div
      :id="listboxId"
      role="listbox"
      :aria-label="ariaLabel || placeholder"
      class="absolute left-0 right-0 top-full mt-1.5 z-50 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-float)] overflow-hidden transition-ui origin-top"
      :class="
        isOpen
          ? 'opacity-100 scale-100 pointer-events-auto translate-y-0'
          : 'opacity-0 scale-95 pointer-events-none -translate-y-1'
      "
      :aria-hidden="!isOpen"
    >
      <ul class="max-h-60 overflow-y-auto p-1.5 space-y-0.5">
        <li
          v-for="(option, idx) in options"
          :key="option.value"
          role="option"
          :aria-selected="option.value === modelValue"
          class="min-h-[44px] px-3 py-2 rounded-[var(--radius-input)] flex items-center justify-between gap-2 cursor-pointer transition-ui select-none"
          :class="
            idx === activeIndex
              ? 'bg-[var(--color-accent-subtle)] text-[var(--color-ink)]'
              : 'text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)]'
          "
          @mouseenter="activeIndex = idx"
          @mousedown.prevent="selectOption(option)"
        >
          <span class="truncate text-base font-medium">{{ option.label }}</span>
          <BaseIcon
            v-if="option.value === modelValue"
            name="check"
            :size="16"
            custom-class="text-[var(--color-accent)] shrink-0"
          />
        </li>
      </ul>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed } from 'vue'
import { useClickOutside, useId } from '@vuetify/v0'
import BaseIcon from '@/components/icons/BaseIcon.vue'

export interface SelectOption<T extends string | number = string | number> {
  label: string
  value: T
}

const props = withDefaults(
  defineProps<{
    modelValue: string | number
    options: SelectOption[]
    placeholder?: string
    ariaLabel?: string
    ariaLabelledby?: string
    disabled?: boolean
    invalid?: boolean
    id?: string
  }>(),
  {
    placeholder: 'Select option...',
    ariaLabel: undefined,
    ariaLabelledby: undefined,
    disabled: false,
    invalid: false,
    id: undefined,
  },
)

const emit = defineEmits<{
  (e: 'update:modelValue', val: string | number): void
}>()

const uid = useId()
const buttonId = computed(() => props.id || `servio-select-${uid}`)
const listboxId = `servio-select-list-${uid}`

const containerRef = ref<HTMLElement | null>(null)
const isOpen = ref(false)
const activeIndex = ref(0)

const selectedOption = computed(() => props.options.find((o) => o.value === props.modelValue))

useClickOutside(containerRef, () => {
  isOpen.value = false
})

const toggleOpen = () => {
  if (props.disabled) return
  if (!isOpen.value) {
    const idx = props.options.findIndex((o) => o.value === props.modelValue)
    activeIndex.value = idx >= 0 ? idx : 0
  }
  isOpen.value = !isOpen.value
}

const selectOption = (opt: SelectOption) => {
  emit('update:modelValue', opt.value)
  isOpen.value = false
}

const handleKeyDown = (e: KeyboardEvent) => {
  if (props.disabled) return
  if (e.key === 'ArrowDown') {
    e.preventDefault()
    if (!isOpen.value) {
      toggleOpen()
    } else if (props.options.length > 0) {
      activeIndex.value = (activeIndex.value + 1) % props.options.length
    }
  } else if (e.key === 'ArrowUp') {
    e.preventDefault()
    if (!isOpen.value) {
      toggleOpen()
    } else if (props.options.length > 0) {
      activeIndex.value = (activeIndex.value - 1 + props.options.length) % props.options.length
    }
  } else if (e.key === 'Enter' || e.key === ' ') {
    if (isOpen.value && props.options[activeIndex.value]) {
      e.preventDefault()
      selectOption(props.options[activeIndex.value]!)
    }
  } else if (e.key === 'Escape' && isOpen.value) {
    e.preventDefault()
    isOpen.value = false
  }
}
</script>
