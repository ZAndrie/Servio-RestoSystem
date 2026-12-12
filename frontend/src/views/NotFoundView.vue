<template>
  <main class="min-h-[100dvh] bg-[var(--color-bg)] text-[var(--color-ink)] flex flex-col items-center justify-center px-5 py-12">
    <div class="w-full max-w-md rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] p-8 text-center space-y-6 shadow-[var(--shadow-float)]">
      <div class="mx-auto w-12 h-12 rounded-[var(--radius-input)] bg-[var(--color-accent-subtle)] border border-[var(--color-accent)]/25 flex items-center justify-center text-[var(--color-accent)]">
        <BaseIcon name="alert" :size="22" />
      </div>

      <div class="space-y-2">
        <p class="font-mono text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">404 · Not Found</p>
        <h1 class="font-display text-2xl font-bold text-[var(--color-ink)] tracking-tight">
          Page not found
        </h1>
        <p class="text-sm sm:text-base text-[var(--color-muted)] text-pretty">
          This route does not exist. Check the address or return to your workspace.
        </p>
      </div>

      <div class="flex flex-col sm:flex-row items-stretch sm:items-center justify-center gap-2.5 pt-1">
        <BaseButton variant="dark" size="md" @click="goPrimary">
          {{ primaryLabel }}
        </BaseButton>
        <BaseButton variant="outline" size="md" @click="router.push('/')">
          Back to overview
        </BaseButton>
      </div>
    </div>
  </main>
</template>

<script setup lang="ts">
import { computed } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

const router = useRouter()
const authStore = useAuthStore()

const primaryRoute = computed(() => {
  if (!authStore.isAuthenticated) return '/login'
  if (authStore.isAdmin) return '/admin/dashboard'
  if (authStore.isKitchen) return '/kitchen'
  return '/tables'
})

const primaryLabel = computed(() => {
  if (!authStore.isAuthenticated) return 'Staff Sign In'
  if (authStore.isAdmin) return 'Open Dashboard'
  if (authStore.isKitchen) return 'Open Kitchen Board'
  return 'Open Dining Room'
})

const goPrimary = () => {
  router.push(primaryRoute.value)
}
</script>
