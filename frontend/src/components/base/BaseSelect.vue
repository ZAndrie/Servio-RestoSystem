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
      class="w-full min-h-[40px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-base text-left flex items-center justify-between gap-2 transition-ui focus:border-[var(--color-accent)] focus:outline-none"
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

    <Teleport to="body">
      <div
        v-if="isOpen"
        :id="listboxId"
        ref="listboxRef"
        role="listbox"
        :aria-label="ariaLabel || placeholder"
        :style="dropdownStyle"
        class="fixed z-[80] rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-float)] overflow-hidden"
      >
        <ul class="max-h-52 overflow-y-auto p-1.5 space-y-0.5">
          <li
            v-for="(option, idx) in options"
            :key="option.value"
            role="option"
            :aria-selected="option.value === modelValue"
            class="min-h-[40px] px-3 py-1.5 rounded-[var(--radius-input)] flex items-center justify-between gap-2 cursor-pointer transition-ui select-none"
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
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, nextTick, onMounted, onUnmounted } from 'vue'
import { useId } from '@vuetify/v0'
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
const listboxRef = ref<HTMLElement | null>(null)
const isOpen = ref(false)
const activeIndex = ref(0)
const dropdownStyle = ref<Record<string, string>>({})

const selectedOption = computed(() => props.options.find((o) => o.value === props.modelValue))

const updateDropdownPosition = () => {
  if (!containerRef.value) return
  const rect = containerRef.value.getBoundingClientRect()
  const spaceBelow = window.innerHeight - rect.bottom - 12
  const spaceAbove = rect.top - 12
  const openUpward = spaceBelow < 180 && spaceAbove > spaceBelow

  dropdownStyle.value = openUpward
    ? {
        left: `${rect.left}px`,
        width: `${rect.width}px`,
        bottom: `${window.innerHeight - rect.top + 6}px`,
      }
    : {
        left: `${rect.left}px`,
        width: `${rect.width}px`,
        top: `${rect.bottom + 6}px`,
      }
}

const handleDocumentPointerDown = (e: PointerEvent) => {
  if (!isOpen.value) return
  const target = e.target as Node | null
  if (!target) return
  if (containerRef.value?.contains(target) || listboxRef.value?.contains(target)) {
    return
  }
  isOpen.value = false
}

const handleViewportChange = (e: Event) => {
  if (!isOpen.value) return
  if (e.type === 'scroll' && e.target instanceof Node && listboxRef.value?.contains(e.target)) {
    return
  }
  updateDropdownPosition()
}

watch(isOpen, async (open) => {
  if (open) {
    updateDropdownPosition()
    await nextTick()
    updateDropdownPosition()
  }
})

onMounted(() => {
  window.addEventListener('pointerdown', handleDocumentPointerDown, true)
  window.addEventListener('resize', handleViewportChange)
  window.addEventListener('scroll', handleViewportChange, true)
})

onUnmounted(() => {
  window.removeEventListener('pointerdown', handleDocumentPointerDown, true)
  window.removeEventListener('resize', handleViewportChange)
  window.removeEventListener('scroll', handleViewportChange, true)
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
    e.stopPropagation()
    isOpen.value = false
  }
}
</script>
