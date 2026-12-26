<template>
  <div ref="containerRef" class="relative inline-block w-full sm:w-auto">
    <button
      :id="buttonId"
      ref="triggerRef"
      type="button"
      :disabled="disabled"
      :aria-expanded="isOpen"
      :aria-haspopup="'dialog'"
      :aria-label="ariaLabel || 'Choose date'"
      :aria-invalid="invalid || undefined"
      :aria-describedby="ariaDescribedby"
      class="w-full px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-left flex items-center justify-between gap-2.5 transition-all duration-150 focus:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]/30 tabular-nums"
      :class="[
        size === 'md' ? 'min-h-[40px] text-sm sm:text-base' : 'h-[38px] text-sm',
        invalid
          ? 'border-[var(--color-berry)]'
          : isOpen
            ? 'border-[var(--color-accent)] ring-2 ring-[var(--color-accent)]/20'
            : 'border-[var(--color-line)] hover:border-[var(--color-line-strong)]',
        disabled ? 'opacity-55 cursor-not-allowed' : 'cursor-pointer',
      ]"
      @click="toggleOpen"
      @keydown="onTriggerKeydown"
    >
      <span
        class="truncate font-medium"
        :class="modelValue ? 'text-[var(--color-ink)]' : 'text-[var(--color-muted)]'"
      >
        {{ displayLabel }}
      </span>
      <BaseIcon
        name="calendar"
        :size="15"
        :custom-class="isOpen ? 'text-[var(--color-accent)] shrink-0' : 'text-[var(--color-muted)] shrink-0'"
      />
    </button>

    <Teleport to="body">
      <div
        v-if="isOpen"
        ref="popoverRef"
        role="dialog"
        aria-modal="false"
        :aria-label="ariaLabel || 'Calendar date picker'"
        :style="popoverStyle"
        class="fixed z-[85] w-[288px] p-3 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-float)] select-none"
        @keydown="onPopoverKeydown"
      >
        <!-- Calendar Header -->
        <div class="flex items-center justify-between gap-1.5 pb-2.5 border-b border-[var(--color-line)]">
          <button
            type="button"
            class="w-8 h-8 rounded-[8px] border border-[var(--color-line)] bg-[var(--color-bg)] hover:bg-[var(--color-surface-alt)] text-[var(--color-ink)] inline-flex items-center justify-center transition-ui cursor-pointer"
            :aria-label="mode === 'days' ? 'Previous month' : 'Previous year'"
            @click="stepHeader(-1)"
          >
            <BaseIcon name="chevron-left" :size="15" />
          </button>

          <button
            type="button"
            class="flex-1 min-h-[32px] px-2 rounded-[8px] hover:bg-[var(--color-surface-alt)] text-sm font-display font-bold text-[var(--color-ink)] inline-flex items-center justify-center gap-1 transition-ui cursor-pointer"
            @click="mode = mode === 'days' ? 'months' : 'days'"
          >
            <span>{{ mode === 'days' ? `${MONTH_NAMES[viewMonth]} ${viewYear}` : String(viewYear) }}</span>
            <BaseIcon
              name="chevron-down"
              :size="14"
              :custom-class="['text-[var(--color-muted)] transition-transform duration-150', mode === 'months' ? 'rotate-180' : ''].join(' ')"
            />
          </button>

          <button
            type="button"
            class="w-8 h-8 rounded-[8px] border border-[var(--color-line)] bg-[var(--color-bg)] hover:bg-[var(--color-surface-alt)] text-[var(--color-ink)] inline-flex items-center justify-center transition-ui cursor-pointer"
            :aria-label="mode === 'days' ? 'Next month' : 'Next year'"
            @click="stepHeader(1)"
          >
            <BaseIcon name="chevron-right" :size="15" />
          </button>
        </div>

        <!-- Quick Month / Year View -->
        <div v-if="mode === 'months'" class="py-3 space-y-3">
          <div class="grid grid-cols-3 gap-1.5">
            <button
              v-for="(shortMonth, idx) in SHORT_MONTHS"
              :key="shortMonth"
              type="button"
              class="min-h-[34px] rounded-[8px] text-xs font-semibold transition-ui cursor-pointer"
              :class="
                idx === viewMonth
                  ? 'bg-[var(--color-accent)] text-white font-bold shadow-2xs'
                  : 'bg-[var(--color-bg)] text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] border border-[var(--color-line)]'
              "
              @click="pickMonth(idx)"
            >
              {{ shortMonth }}
            </button>
          </div>
        </div>

        <!-- 7-Column Days View -->
        <div v-else class="pt-2.5 pb-1">
          <div class="grid grid-cols-7 gap-0.5 mb-1">
            <span
              v-for="wd in WEEKDAYS"
              :key="wd"
              class="text-center text-[11px] font-semibold text-[var(--color-muted)] py-1"
            >
              {{ wd }}
            </span>
          </div>

          <div class="grid grid-cols-7 gap-0.5" role="grid" aria-label="Calendar dates">
            <button
              v-for="cell in calendarCells"
              :key="cell.iso"
              type="button"
              :data-date="cell.iso"
              :tabindex="cell.iso === focusedIso ? 0 : -1"
              :aria-selected="cell.iso === modelValue"
              :aria-label="formatAccessibleDate(cell.iso)"
              :disabled="isOutOfBounds(cell.iso)"
              class="h-[34px] w-full rounded-[8px] text-[13px] tabular-nums inline-flex items-center justify-center transition-all duration-100 focus-visible:outline-2 focus-visible:outline-offset-1 focus-visible:outline-[var(--color-accent)]"
              :class="dayCellClasses(cell)"
              @focus="focusedIso = cell.iso"
              @click="selectDate(cell.iso)"
              @keydown="onDayKeydown($event, cell.iso)"
            >
              {{ cell.day }}
            </button>
          </div>
        </div>

        <!-- Footer Shortcuts -->
        <div class="pt-2.5 mt-1 border-t border-[var(--color-line)] flex items-center justify-between gap-2">
          <div class="flex items-center gap-1.5">
            <button
              type="button"
              class="px-2.5 py-1 rounded-[6px] text-xs font-semibold text-[var(--color-accent)] bg-[var(--color-accent-subtle)] hover:bg-[var(--color-accent-soft)] transition-ui cursor-pointer"
              @click="pickPreset('today')"
            >
              Today
            </button>
            <button
              type="button"
              class="px-2.5 py-1 rounded-[6px] text-xs font-medium text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer"
              @click="pickPreset('yesterday')"
            >
              Yesterday
            </button>
          </div>
          <button
            type="button"
            class="px-2 py-1 rounded-[6px] text-xs font-medium text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer"
            @click="closePopover(true)"
          >
            Close
          </button>
        </div>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, nextTick, onUnmounted } from 'vue'
import { useId } from '@vuetify/v0'
import { getManilaDateISO } from '@/utils/format'
import BaseIcon from '@/components/icons/BaseIcon.vue'

interface CalendarCell {
  iso: string
  day: number
  inCurrentMonth: boolean
}

const MONTH_NAMES = [
  'January', 'February', 'March', 'April', 'May', 'June',
  'July', 'August', 'September', 'October', 'November', 'December',
]
const SHORT_MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec']
const WEEKDAYS = ['Su', 'Mo', 'Tu', 'We', 'Th', 'Fr', 'Sa']

let activeDateCloser: (() => void) | null = null

const props = withDefaults(
  defineProps<{
    modelValue: string
    id?: string
    ariaLabel?: string
    ariaDescribedby?: string
    placeholder?: string
    min?: string
    max?: string
    disabled?: boolean
    invalid?: boolean
    size?: 'sm' | 'md'
  }>(),
  {
    id: undefined,
    ariaLabel: undefined,
    ariaDescribedby: undefined,
    placeholder: 'Select date',
    min: undefined,
    max: undefined,
    disabled: false,
    invalid: false,
    size: 'sm',
  },
)

const emit = defineEmits<{
  (e: 'update:modelValue', value: string): void
  (e: 'change', value: string): void
}>()

const uid = useId()
const buttonId = computed(() => props.id || `servio-date-${uid}`)

const containerRef = ref<HTMLElement | null>(null)
const triggerRef = ref<HTMLButtonElement | null>(null)
const popoverRef = ref<HTMLDivElement | null>(null)

const isOpen = ref(false)
const mode = ref<'days' | 'months'>('days')
const coords = ref({ top: 0, left: 0 })

const parseIsoParts = (iso: string): { year: number; month: number; day: number } | null => {
  const m = /^(\d{4})-(\d{2})-(\d{2})$/.exec(iso.trim())
  if (!m) return null
  return { year: Number(m[1]), month: Number(m[2]) - 1, day: Number(m[3]) }
}

const formatIsoParts = (year: number, monthIndex: number, day: number): string => {
  const d = new Date(Date.UTC(year, monthIndex, day))
  const y = d.getUTCFullYear()
  const m = String(d.getUTCMonth() + 1).padStart(2, '0')
  const dt = String(d.getUTCDate()).padStart(2, '0')
  return `${y}-${m}-${dt}`
}

const todayIso = computed(() => getManilaDateISO())

const initialParts = parseIsoParts(props.modelValue) ?? parseIsoParts(todayIso.value)!
const viewYear = ref(initialParts.year)
const viewMonth = ref(initialParts.month)
const focusedIso = ref(props.modelValue || todayIso.value)

const formatAccessibleDate = (iso: string): string => {
  const parts = parseIsoParts(iso)
  if (!parts) return iso
  return `${MONTH_NAMES[parts.month]} ${parts.day}, ${parts.year}`
}

const displayLabel = computed(() => {
  const parts = parseIsoParts(props.modelValue)
  if (!parts) return props.placeholder
  return `${SHORT_MONTHS[parts.month]} ${String(parts.day).padStart(2, '0')}, ${parts.year}`
})

const calendarCells = computed<CalendarCell[]>(() => {
  const firstDow = new Date(Date.UTC(viewYear.value, viewMonth.value, 1)).getUTCDay()
  const daysInMonth = new Date(Date.UTC(viewYear.value, viewMonth.value + 1, 0)).getUTCDate()
  const cells: CalendarCell[] = []

  // Leading days from previous month
  const prevMonthDays = new Date(Date.UTC(viewYear.value, viewMonth.value, 0)).getUTCDate()
  for (let i = firstDow - 1; i >= 0; i--) {
    const day = prevMonthDays - i
    cells.push({
      iso: formatIsoParts(viewYear.value, viewMonth.value - 1, day),
      day,
      inCurrentMonth: false,
    })
  }

  // Days in active month
  for (let day = 1; day <= daysInMonth; day++) {
    cells.push({
      iso: formatIsoParts(viewYear.value, viewMonth.value, day),
      day,
      inCurrentMonth: true,
    })
  }

  // Trailing days to keep a fixed 6-row grid
  let trailing = 1
  while (cells.length < 42) {
    cells.push({
      iso: formatIsoParts(viewYear.value, viewMonth.value + 1, trailing),
      day: trailing,
      inCurrentMonth: false,
    })
    trailing++
  }

  return cells
})

const popoverStyle = computed(() => ({
  top: `${coords.value.top}px`,
  left: `${coords.value.left}px`,
}))

const isOutOfBounds = (iso: string): boolean => {
  if (props.min && iso < props.min) return true
  if (props.max && iso > props.max) return true
  return false
}

const dayCellClasses = (cell: CalendarCell): string => {
  if (isOutOfBounds(cell.iso)) {
    return 'opacity-30 cursor-not-allowed text-[var(--color-muted)]'
  }
  if (cell.iso === props.modelValue) {
    return 'bg-[var(--color-accent)] text-white font-bold shadow-[0_1px_2px_rgba(12,13,18,0.12)] cursor-pointer'
  }
  if (cell.iso === todayIso.value) {
    return 'border border-[var(--color-accent)]/60 bg-[var(--color-accent-subtle)]/55 text-[var(--color-accent)] font-bold hover:bg-[var(--color-accent-subtle)] cursor-pointer'
  }
  if (!cell.inCurrentMonth) {
    return 'text-[var(--color-muted)]/45 hover:bg-[var(--color-surface-alt)]/70 cursor-pointer'
  }
  return 'text-[var(--color-ink)] font-medium hover:bg-[var(--color-surface-alt)] cursor-pointer'
}

const updatePosition = () => {
  const trigger = triggerRef.value
  const popover = popoverRef.value
  if (!trigger || !popover) return

  const rect = trigger.getBoundingClientRect()
  const popW = popover.offsetWidth || 288
  const popH = popover.offsetHeight || 336
  const pad = 10

  const left = Math.max(pad, Math.min(rect.left, window.innerWidth - popW - pad))
  const spaceBelow = window.innerHeight - rect.bottom - pad
  const spaceAbove = rect.top - pad
  const openUpward = spaceBelow < popH + 6 && spaceAbove > spaceBelow
  const rawTop = openUpward ? rect.top - popH - 6 : rect.bottom + 6
  const top = Math.max(pad, Math.min(rawTop, window.innerHeight - popH - pad))

  coords.value = { top, left }
}

const onPointerDownOutside = (event: PointerEvent) => {
  const target = event.target as Node | null
  if (!target) return
  if (triggerRef.value?.contains(target) || popoverRef.value?.contains(target)) return
  closePopover()
}

const onViewportChange = (event: Event) => {
  if (event.type === 'scroll' && popoverRef.value?.contains(event.target as Node | null)) return
  updatePosition()
}

const attachListeners = () => {
  document.addEventListener('pointerdown', onPointerDownOutside, true)
  window.addEventListener('resize', onViewportChange)
  window.addEventListener('scroll', onViewportChange, true)
}

const detachListeners = () => {
  document.removeEventListener('pointerdown', onPointerDownOutside, true)
  window.removeEventListener('resize', onViewportChange)
  window.removeEventListener('scroll', onViewportChange, true)
}

const closePopover = (restoreFocus = false) => {
  if (!isOpen.value) return
  isOpen.value = false
  mode.value = 'days'
  detachListeners()
  if (activeDateCloser === closeThis) {
    activeDateCloser = null
  }
  if (restoreFocus) {
    void nextTick(() => triggerRef.value?.focus())
  }
}

const closeThis = () => closePopover(false)

const openPopover = async () => {
  if (props.disabled) return
  if (activeDateCloser && activeDateCloser !== closeThis) {
    activeDateCloser()
  }
  activeDateCloser = closeThis

  const parsed = parseIsoParts(props.modelValue) ?? parseIsoParts(todayIso.value)!
  viewYear.value = parsed.year
  viewMonth.value = parsed.month
  focusedIso.value = props.modelValue || todayIso.value
  mode.value = 'days'

  isOpen.value = true
  attachListeners()
  await nextTick()
  updatePosition()
  focusDayCell(focusedIso.value)
}

const focusDayCell = (iso: string) => {
  const btn = popoverRef.value?.querySelector<HTMLButtonElement>(`button[data-date="${iso}"]`)
  btn?.focus()
}

const moveFocusByDays = async (fromIso: string, deltaDays: number) => {
  const parts = parseIsoParts(fromIso) ?? parseIsoParts(todayIso.value)!
  const nextIso = formatIsoParts(parts.year, parts.month, parts.day + deltaDays)
  const nextParts = parseIsoParts(nextIso)!
  viewYear.value = nextParts.year
  viewMonth.value = nextParts.month
  focusedIso.value = nextIso
  await nextTick()
  focusDayCell(nextIso)
}

const onDayKeydown = (e: KeyboardEvent, iso: string) => {
  const parts = parseIsoParts(iso)
  if (!parts) return
  if (e.key === 'ArrowRight') {
    e.preventDefault()
    void moveFocusByDays(iso, 1)
  } else if (e.key === 'ArrowLeft') {
    e.preventDefault()
    void moveFocusByDays(iso, -1)
  } else if (e.key === 'ArrowDown') {
    e.preventDefault()
    void moveFocusByDays(iso, 7)
  } else if (e.key === 'ArrowUp') {
    e.preventDefault()
    void moveFocusByDays(iso, -7)
  } else if (e.key === 'Home') {
    e.preventDefault()
    const dow = new Date(Date.UTC(parts.year, parts.month, parts.day)).getUTCDay()
    void moveFocusByDays(iso, -dow)
  } else if (e.key === 'End') {
    e.preventDefault()
    const dow = new Date(Date.UTC(parts.year, parts.month, parts.day)).getUTCDay()
    void moveFocusByDays(iso, 6 - dow)
  } else if (e.key === 'PageUp') {
    e.preventDefault()
    const target = formatIsoParts(parts.year, parts.month - 1, Math.min(parts.day, 28))
    const nextParts = parseIsoParts(target)!
    viewYear.value = nextParts.year
    viewMonth.value = nextParts.month
    focusedIso.value = target
    void nextTick(() => focusDayCell(target))
  } else if (e.key === 'PageDown') {
    e.preventDefault()
    const target = formatIsoParts(parts.year, parts.month + 1, Math.min(parts.day, 28))
    const nextParts = parseIsoParts(target)!
    viewYear.value = nextParts.year
    viewMonth.value = nextParts.month
    focusedIso.value = target
    void nextTick(() => focusDayCell(target))
  }
}

const toggleOpen = () => {
  if (isOpen.value) closePopover()
  else void openPopover()
}

const stepHeader = (delta: number) => {
  if (mode.value === 'months') {
    viewYear.value += delta
    return
  }
  const d = new Date(Date.UTC(viewYear.value, viewMonth.value + delta, 1))
  viewYear.value = d.getUTCFullYear()
  viewMonth.value = d.getUTCMonth()
}

const pickMonth = (monthIndex: number) => {
  viewMonth.value = monthIndex
  mode.value = 'days'
}

const selectDate = (iso: string) => {
  if (isOutOfBounds(iso)) return
  emit('update:modelValue', iso)
  emit('change', iso)
  closePopover(true)
}

const pickPreset = (preset: 'today' | 'yesterday') => {
  const base = todayIso.value
  if (preset === 'today') {
    selectDate(base)
    return
  }
  const parts = parseIsoParts(base)!
  selectDate(formatIsoParts(parts.year, parts.month, parts.day - 1))
}

const onTriggerKeydown = (e: KeyboardEvent) => {
  if (e.key === 'ArrowDown' || e.key === 'Enter' || e.key === ' ') {
    e.preventDefault()
    toggleOpen()
  } else if (e.key === 'Escape' && isOpen.value) {
    e.preventDefault()
    closePopover(true)
  }
}

const onPopoverKeydown = (e: KeyboardEvent) => {
  if (e.key === 'Escape') {
    e.preventDefault()
    e.stopPropagation()
    closePopover(true)
  }
}

onUnmounted(() => {
  detachListeners()
  if (activeDateCloser === closeThis) {
    activeDateCloser = null
  }
})
</script>
