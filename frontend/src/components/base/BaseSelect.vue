<template>
  <div ref="containerRef" class="relative w-full">
    <button
      :id="buttonId"
      type="button"
      role="combobox"
      :disabled="disabled"
      :aria-expanded="isOpen"
      :aria-controls="listboxId"
      :aria-activedescendant="isOpen ? `${listboxId}-opt-${activeIndex}` : undefined"
      :aria-labelledby="ariaLabelledby"
      :aria-label="!ariaLabelledby ? ariaLabel || placeholder : undefined"
      :aria-invalid="invalid || undefined"
      class="w-full rounded-[var(--radius-input)] border text-left flex items-center justify-between gap-2 transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]/30"
      :class="[
        size === 'sm' ? 'min-h-[36px] h-[36px] px-2.5 text-xs sm:text-sm' : 'min-h-[40px] px-3.5 text-base',
        tone === 'dark'
          ? invalid
            ? 'bg-white/[0.06] border-[var(--color-kds-berry)] text-white'
            : 'bg-white/[0.06] border-white/15 hover:border-white/30 text-white'
          : invalid
            ? 'bg-[var(--color-bg)] border-[var(--color-berry)]'
            : 'bg-[var(--color-bg)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]',
        disabled ? 'opacity-55 cursor-not-allowed' : 'cursor-pointer',
      ]"
      @click="toggleOpen"
      @keydown="handleKeyDown"
    >
      <span
        class="truncate"
        :class="
          tone === 'dark'
            ? selectedOption ? 'text-white font-semibold' : 'text-[var(--color-sidebar-muted)]'
            : selectedOption ? 'text-[var(--color-ink)] font-medium' : 'text-[var(--color-muted)]'
        "
      >
        {{ selectedOption ? selectedOption.label : placeholder }}
      </span>
      <BaseIcon
        name="chevron-down"
        :size="size === 'sm' ? 14 : 16"
        :custom-class="[
          tone === 'dark' ? 'text-[var(--color-sidebar-muted)] shrink-0 optical-chevron transition-transform duration-150' : 'text-[var(--color-muted)] shrink-0 optical-chevron transition-transform duration-150',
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
        class="fixed z-[85] rounded-[var(--radius-card)] border shadow-[var(--shadow-float)] overflow-hidden"
        :class="
          tone === 'dark'
            ? 'bg-[#1a1816] border-white/15 text-white'
            : 'bg-[var(--color-surface)] border-[var(--color-line)] text-[var(--color-ink)]'
        "
      >
        <ul class="max-h-56 overflow-y-auto p-1.5 space-y-0.5">
          <li
            v-for="(option, idx) in options"
            :id="`${listboxId}-opt-${idx}`"
            :key="option.value"
            role="option"
            :aria-selected="option.value === modelValue"
            class="rounded-[var(--radius-input)] px-3 flex items-center justify-between gap-2 cursor-pointer transition-ui select-none"
            :class="[
              size === 'sm' ? 'min-h-[34px] py-1 text-xs sm:text-sm' : 'min-h-[40px] py-1.5 text-base',
              tone === 'dark'
                ? idx === activeIndex
                  ? 'bg-white/12 text-white'
                  : 'text-white/90 hover:bg-white/8'
                : idx === activeIndex
                  ? 'bg-[var(--color-accent-subtle)] text-[var(--color-ink)]'
                  : 'text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)]',
            ]"
            @mouseenter="activeIndex = idx"
            @mousedown.prevent="selectOption(option)"
          >
            <span class="truncate font-medium">{{ option.label }}</span>
            <BaseIcon
              v-if="option.value === modelValue"
              name="check"
              :size="size === 'sm' ? 14 : 16"
              :custom-class="tone === 'dark' ? 'text-[var(--color-accent-bright)] shrink-0' : 'text-[var(--color-accent)] shrink-0'"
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
    size?: 'sm' | 'md'
    tone?: 'light' | 'dark'
  }>(),
  {
    placeholder: 'Select option...',
    ariaLabel: undefined,
    ariaLabelledby: undefined,
    disabled: false,
    invalid: false,
    id: undefined,
    size: 'md',
    tone: 'light',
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
  const dropdownWidth = Math.max(rect.width, props.size === 'sm' ? 190 : rect.width)
  const left = Math.max(10, Math.min(rect.left, window.innerWidth - dropdownWidth - 10))

  dropdownStyle.value = openUpward
    ? {
        left: `${left}px`,
        width: `${dropdownWidth}px`,
        bottom: `${window.innerHeight - rect.top + 6}px`,
      }
    : {
        left: `${left}px`,
        width: `${dropdownWidth}px`,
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
