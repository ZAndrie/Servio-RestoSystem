<template>
  <div class="inline-flex items-center shrink-0">
    <button
      ref="triggerRef"
      type="button"
      aria-haspopup="menu"
      :aria-expanded="isOpen"
      :aria-label="label"
      :title="label"
      class="touch-extend-44 inline-flex items-center justify-center rounded-[var(--radius-input)] border transition-all duration-150 cursor-pointer shrink-0 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-[var(--color-accent)]/35 active:scale-[0.96]"
      :class="[sizeClasses, triggerClasses]"
      @click.stop="toggleMenu"
      @keydown="onTriggerKeydown"
    >
      <BaseIcon :name="orientation === 'vertical' ? 'more-vertical' : 'more-horizontal'" :size="16" />
    </button>

    <Teleport to="body">
      <div
        v-if="isOpen"
        ref="menuRef"
        role="menu"
        :aria-label="label"
        :style="menuStyle"
        class="fixed z-[80] min-w-[184px] max-w-[240px] p-1.5 rounded-[10px] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-float)] focus:outline-none"
        @keydown="onMenuKeydown"
      >
        <template v-for="(item, idx) in items" :key="item.key">
          <div
            v-if="item.dividerBefore && idx > 0"
            class="my-1 border-t border-[var(--color-line)]"
            role="separator"
          />
          <button
            type="button"
            role="menuitem"
            :disabled="item.disabled"
            class="w-full min-h-[36px] px-2.5 rounded-[7px] text-[13px] font-medium flex items-center gap-2.5 text-left transition-colors duration-100"
            :class="menuItemClasses(item)"
            @click.stop="selectItem(item)"
          >
            <BaseIcon v-if="item.icon" :name="item.icon" :size="15" custom-class="shrink-0" />
            <span class="truncate">{{ item.label }}</span>
          </button>
        </template>
      </div>
    </Teleport>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, nextTick, onUnmounted } from 'vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

export interface ActionMenuItem {
  key: string
  label: string
  icon?: string
  tone?: 'default' | 'accent' | 'danger'
  disabled?: boolean
  dividerBefore?: boolean
}

let activeMenuCloser: (() => void) | null = null

const props = withDefaults(
  defineProps<{
    items: ActionMenuItem[]
    label?: string
    size?: 'xs' | 'sm'
    align?: 'left' | 'right'
    orientation?: 'horizontal' | 'vertical'
  }>(),
  {
    label: 'Open actions',
    size: 'xs',
    align: 'right',
    orientation: 'horizontal',
  },
)

const emit = defineEmits<{
  (e: 'select', key: string): void
}>()

const triggerRef = ref<HTMLButtonElement | null>(null)
const menuRef = ref<HTMLDivElement | null>(null)
const isOpen = ref(false)
const menuCoords = ref({ top: 0, left: 0 })

const sizeClasses = computed(() =>
  props.size === 'sm' ? 'w-[38px] h-[38px]' : 'w-[34px] h-[34px]',
)

const triggerClasses = computed(() =>
  isOpen.value
    ? 'bg-[var(--color-surface-alt)] border-[var(--color-line-strong)] text-[var(--color-ink)] ring-2 ring-[var(--color-accent)]/20'
    : 'bg-[var(--color-bg)] border-[var(--color-line)] text-[var(--color-muted)] hover:bg-[var(--color-surface-alt)] hover:border-[var(--color-line-strong)] hover:text-[var(--color-ink)] shadow-[0_1px_1px_rgba(12,13,18,0.03)]',
)

const menuStyle = computed(() => ({
  top: `${menuCoords.value.top}px`,
  left: `${menuCoords.value.left}px`,
}))

const menuItemClasses = (item: ActionMenuItem) => {
  if (item.disabled) {
    return 'opacity-45 cursor-not-allowed text-[var(--color-muted)]'
  }
  switch (item.tone) {
    case 'danger':
      return 'cursor-pointer text-[var(--color-berry-ink)] hover:bg-[var(--color-berry-bg)]'
    case 'accent':
      return 'cursor-pointer text-[var(--color-accent)] font-semibold hover:bg-[var(--color-accent-subtle)]'
    default:
      return 'cursor-pointer text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)]'
  }
}

const updatePosition = () => {
  const trigger = triggerRef.value
  const menu = menuRef.value
  if (!trigger || !menu) return

  const rect = trigger.getBoundingClientRect()
  const menuW = menu.offsetWidth || 192
  const menuH = menu.offsetHeight || 120
  const pad = 10

  let left = props.align === 'left' ? rect.left : rect.right - menuW
  left = Math.max(pad, Math.min(left, window.innerWidth - menuW - pad))

  const spaceBelow = window.innerHeight - rect.bottom - pad
  const spaceAbove = rect.top - pad
  const openUpward = spaceBelow < menuH + 6 && spaceAbove > spaceBelow

  let top = openUpward ? rect.top - menuH - 6 : rect.bottom + 6
  top = Math.max(pad, Math.min(top, window.innerHeight - menuH - pad))

  menuCoords.value = { top, left }
}

const onPointerDownOutside = (event: PointerEvent) => {
  const target = event.target as Node | null
  if (!target) return
  if (triggerRef.value?.contains(target) || menuRef.value?.contains(target)) return
  closeMenu()
}

const onWindowScrollOrResize = (event: Event) => {
  if (event.type === 'scroll' && menuRef.value?.contains(event.target as Node | null)) return
  closeMenu()
}

const attachListeners = () => {
  document.addEventListener('pointerdown', onPointerDownOutside, true)
  window.addEventListener('resize', onWindowScrollOrResize)
  window.addEventListener('scroll', onWindowScrollOrResize, true)
}

const detachListeners = () => {
  document.removeEventListener('pointerdown', onPointerDownOutside, true)
  window.removeEventListener('resize', onWindowScrollOrResize)
  window.removeEventListener('scroll', onWindowScrollOrResize, true)
}

const closeMenu = (restoreFocus = false) => {
  if (!isOpen.value) return
  isOpen.value = false
  detachListeners()
  if (activeMenuCloser === closeThis) {
    activeMenuCloser = null
  }
  if (restoreFocus) {
    void nextTick(() => triggerRef.value?.focus())
  }
}

const closeThis = () => closeMenu(false)

const openMenu = async () => {
  if (props.items.length === 0) return
  if (activeMenuCloser && activeMenuCloser !== closeThis) {
    activeMenuCloser()
  }
  activeMenuCloser = closeThis
  isOpen.value = true
  attachListeners()
  await nextTick()
  updatePosition()
}

const toggleMenu = () => {
  if (isOpen.value) {
    closeMenu()
  } else {
    void openMenu()
  }
}

const selectItem = (item: ActionMenuItem) => {
  if (item.disabled) return
  closeMenu()
  emit('select', item.key)
}

const focusMenuItems = () =>
  Array.from(menuRef.value?.querySelectorAll<HTMLButtonElement>('[role="menuitem"]:not([disabled])') ?? [])

const onTriggerKeydown = (event: KeyboardEvent) => {
  if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
    if (!isOpen.value) {
      event.preventDefault()
      void openMenu().then(() => {
        focusMenuItems()[0]?.focus()
      })
    }
  } else if (event.key === 'Escape' && isOpen.value) {
    event.preventDefault()
    closeMenu(true)
  }
}

const onMenuKeydown = (event: KeyboardEvent) => {
  const buttons = focusMenuItems()
  const idx = buttons.indexOf(document.activeElement as HTMLButtonElement)
  if (event.key === 'Escape') {
    event.preventDefault()
    closeMenu(true)
  } else if (event.key === 'ArrowDown') {
    event.preventDefault()
    buttons[(idx + 1) % buttons.length]?.focus()
  } else if (event.key === 'ArrowUp') {
    event.preventDefault()
    buttons[(idx - 1 + buttons.length) % buttons.length]?.focus()
  } else if (event.key === 'Tab') {
    closeMenu()
  }
}

onUnmounted(() => {
  detachListeners()
  if (activeMenuCloser === closeThis) {
    activeMenuCloser = null
  }
})
</script>
