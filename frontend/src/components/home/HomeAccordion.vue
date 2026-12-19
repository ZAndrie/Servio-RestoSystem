<template>
  <!-- Modern SaaS Card Accordion with Smooth Grid-Row Reveal & Active Warm Accent -->
  <div class="space-y-3">
    <div
      v-for="(item, idx) in items"
      :key="item.id"
      class="rounded-[16px] border transition-all duration-200 overflow-hidden"
      :class="cardClasses(item.id)"
    >
      <h3>
        <button
          type="button"
          :id="`faq-btn-${item.id}`"
          :aria-expanded="openId === item.id"
          :aria-controls="`faq-panel-${item.id}`"
          class="w-full min-h-[62px] px-5 sm:px-6 py-4 flex items-center justify-between gap-4 text-left group cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-[var(--color-accent)]"
          @click="toggle(item.id)"
        >
          <span class="flex items-start gap-3.5 min-w-0">
            <span
              class="font-mono text-xs font-bold mt-1 shrink-0 transition-colors"
              :class="
                openId === item.id
                  ? 'text-[var(--color-accent)]'
                  : dark
                    ? 'text-white/40 group-hover:text-[var(--color-accent-bright)]'
                    : 'text-[var(--color-muted)]/70 group-hover:text-[var(--color-accent)]'
              "
            >
              0{{ idx + 1 }}
            </span>
            <span
              class="font-display text-[15.5px] sm:text-[1.0625rem] font-semibold leading-snug transition-colors"
              :class="
                dark
                  ? 'text-[var(--color-sidebar-ink)] group-hover:text-[var(--color-kds-honey)]'
                  : openId === item.id
                    ? 'text-[var(--color-ink)]'
                    : 'text-[var(--color-ink)] group-hover:text-[var(--color-accent)]'
              "
            >
              {{ item.question }}
            </span>
          </span>

          <span
            class="w-8 h-8 rounded-[10px] border flex items-center justify-center shrink-0 transition-all duration-200"
            :class="iconBadgeClasses(item.id)"
            aria-hidden="true"
          >
            <BaseIcon name="plus" :size="15" />
          </span>
        </button>
      </h3>

      <div
        :id="`faq-panel-${item.id}`"
        role="region"
        :aria-labelledby="`faq-btn-${item.id}`"
        class="grid transition-[grid-template-rows,opacity] duration-220 ease-out"
        :class="openId === item.id ? 'grid-rows-[1fr] opacity-100' : 'grid-rows-[0fr] opacity-0'"
      >
        <div class="overflow-hidden">
          <div class="px-5 sm:px-6 pb-5 sm:pb-6 pl-[3.25rem] sm:pl-[3.6rem]">
            <p
              class="text-sm sm:text-[15px] leading-relaxed max-w-[60ch] text-pretty"
              :class="dark ? 'text-[var(--color-sidebar-muted)]' : 'text-[var(--color-muted)]'"
            >
              {{ item.answer }}
            </p>
          </div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

export interface AccordionItem {
  id: string
  question: string
  answer: string
}

const props = withDefaults(
  defineProps<{
    items: AccordionItem[]
    dark?: boolean
    defaultOpenFirst?: boolean
  }>(),
  {
    dark: false,
    defaultOpenFirst: true,
  },
)

const openId = ref<string | null>(
  props.defaultOpenFirst && props.items.length > 0 ? props.items[0]!.id : null,
)

const toggle = (id: string) => {
  openId.value = openId.value === id ? null : id
}

const cardClasses = (id: string): string => {
  const isOpen = openId.value === id
  if (props.dark) {
    return isOpen
      ? 'bg-white/[0.06] border-[var(--color-accent-bright)]/45'
      : 'bg-white/[0.03] border-[var(--color-sidebar-line)] hover:border-white/20'
  }
  return isOpen
    ? 'bg-[var(--color-surface)] border-[var(--color-accent)]/45 shadow-[0_14px_30px_-18px_rgba(12,13,18,0.16)] ring-2 ring-[var(--color-accent)]/10'
    : 'bg-[var(--color-surface)] border-[var(--color-line)] hover:border-[var(--color-line-strong)] shadow-[0_1px_2px_rgba(12,13,18,0.03)]'
}

const iconBadgeClasses = (id: string): string => {
  const isOpen = openId.value === id
  if (props.dark) {
    return isOpen
      ? 'rotate-45 bg-[var(--color-accent)] border-[var(--color-accent)] text-white'
      : 'border-[var(--color-sidebar-line)] text-[var(--color-sidebar-muted)] group-hover:text-white'
  }
  return isOpen
    ? 'rotate-45 bg-[var(--color-accent)] border-[var(--color-accent)] text-white'
    : 'bg-[var(--color-bg)] border-[var(--color-line)] text-[var(--color-muted)] group-hover:border-[var(--color-accent)]/40 group-hover:text-[var(--color-accent)]'
}
</script>
