<template>
  <AuthShowcaseShell heading-id="setup-heading">
    <header class="space-y-0.5">
      <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
        First-Time System Setup
      </p>
      <h1
        id="setup-heading"
        class="font-display text-2xl font-bold text-[var(--color-ink)] tracking-tight"
      >
        Create System Admin Account
      </h1>
      <p class="text-sm text-[var(--color-muted)] leading-snug text-pretty">
        Create the owner's System Admin (Super Admin) account. Only the System Admin can create Manager (Admin), Hostess, Cashier, and Kitchen accounts.
      </p>
    </header>

    <form
      class="space-y-2"
      novalidate
      @submit.prevent="handleSetup"
    >
      <div
        v-if="authStore.error"
        role="alert"
        class="px-3 py-2 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/35 text-[var(--color-berry-ink)] text-xs sm:text-sm font-medium leading-snug space-y-1.5"
      >
        <p>{{ authStore.error }}</p>
        <router-link
          v-if="setupLocked"
          to="/login"
          class="inline-flex items-center gap-1 text-xs font-semibold text-[var(--color-accent)] hover:underline"
          @click="authStore.error = null"
        >
          <span>Go to Sign in</span>
          <BaseIcon name="chevron-right" :size="13" />
        </router-link>
      </div>

      <div class="flex items-center justify-between gap-2 px-3 py-2 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)]">
        <span class="text-xs sm:text-sm font-medium text-[var(--color-muted)]">
          Account role
        </span>
        <span class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-[var(--radius-pill)] bg-[var(--color-accent-subtle)] text-[var(--color-accent)] text-xs font-semibold">
          <span class="w-1.5 h-1.5 rounded-full bg-[var(--color-accent)]" aria-hidden="true" />
          System Admin (Super Admin)
        </span>
      </div>

      <div class="space-y-1">
        <label for="setup-name" class="block text-sm font-semibold text-[var(--color-ink)]">
          Full name
        </label>
        <div class="relative flex items-center group">
          <BaseIcon
            name="user"
            :size="16"
            custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
          />
          <input
            id="setup-name"
            v-model="setupForm.name"
            type="text"
            required
            autocomplete="name"
            placeholder="e.g. Elena Reyes"
            :aria-invalid="Boolean(setupErrors.name)"
            :aria-describedby="setupErrors.name ? 'setup-name-error' : undefined"
            :class="authInputClass(Boolean(setupErrors.name))"
            @input="setupErrors.name = ''; authStore.error = null"
          />
        </div>
        <p
          v-if="setupErrors.name"
          id="setup-name-error"
          role="alert"
          class="text-xs font-semibold text-[var(--color-berry-ink)]"
        >
          {{ setupErrors.name }}
        </p>
      </div>

      <div class="space-y-1">
        <label for="setup-email" class="block text-sm font-semibold text-[var(--color-ink)]">
          Email address
        </label>
        <div class="relative flex items-center group">
          <BaseIcon
            name="mail"
            :size="16"
            custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
          />
          <input
            id="setup-email"
            v-model="setupForm.email"
            type="email"
            required
            autocomplete="email"
            placeholder="e.g. owner@yourrestaurant.com"
            :aria-invalid="Boolean(setupErrors.email)"
            :aria-describedby="setupErrors.email ? 'setup-email-error' : undefined"
            :class="authInputClass(Boolean(setupErrors.email))"
            @input="setupErrors.email = ''; authStore.error = null"
          />
        </div>
        <p
          v-if="setupErrors.email"
          id="setup-email-error"
          role="alert"
          class="text-xs font-semibold text-[var(--color-berry-ink)]"
        >
          {{ setupErrors.email }}
        </p>
      </div>

      <div class="space-y-1">
        <label for="setup-password" class="block text-sm font-semibold text-[var(--color-ink)]">
          Password
        </label>
        <div class="relative flex items-center group">
          <BaseIcon
            name="lock"
            :size="16"
            custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
          />
          <input
            id="setup-password"
            v-model="setupForm.password"
            :type="revealPassword ? 'text' : 'password'"
            required
            minlength="6"
            autocomplete="new-password"
            placeholder="At least 6 characters"
            :aria-invalid="Boolean(setupErrors.password)"
            :aria-describedby="setupErrors.password ? 'setup-password-error' : undefined"
            :class="authInputClass(Boolean(setupErrors.password), true)"
            @input="setupErrors.password = ''; authStore.error = null"
          />
          <button
            type="button"
            class="absolute right-1.5 min-h-[34px] px-2.5 rounded-[7px] text-xs font-semibold text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer"
            :aria-pressed="revealPassword"
            :aria-label="revealPassword ? 'Hide password' : 'Show password'"
            @click="revealPassword = !revealPassword"
          >
            {{ revealPassword ? 'Hide' : 'Show' }}
          </button>
        </div>
        <p
          v-if="setupErrors.password"
          id="setup-password-error"
          role="alert"
          class="text-xs font-semibold text-[var(--color-berry-ink)]"
        >
          {{ setupErrors.password }}
        </p>
      </div>

      <div class="pt-0.5">
        <BaseButton
          type="submit"
          variant="primary"
          size="md"
          :loading="authStore.isLoading"
          custom-class="w-full"
        >
          {{ authStore.isLoading ? 'Setting up System Admin...' : 'Create System Admin Account' }}
        </BaseButton>
      </div>
    </form>

    <p class="pt-0.5 text-center text-xs text-[var(--color-muted)]">
      Only the System Admin (Super Admin) can create Manager (Admin) and staff accounts inside Staff &amp; Access.
    </p>
  </AuthShowcaseShell>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useToastStore } from '@/stores/toast'
import AuthShowcaseShell from '@/components/auth/AuthShowcaseShell.vue'
import { EMAIL_PATTERN, authInputClass } from '@/components/auth/authStyles'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

const router = useRouter()
const authStore = useAuthStore()
const toastStore = useToastStore()

const revealPassword = ref(false)
const setupLocked = ref(false)

const setupForm = reactive({
  name: '',
  email: '',
  password: '',
})

const setupErrors = reactive({
  name: '',
  email: '',
  password: '',
})

const handleSetup = async () => {
  setupErrors.name = ''
  setupErrors.email = ''
  setupErrors.password = ''
  setupLocked.value = false
  authStore.error = null

  const cleanName = setupForm.name.trim()
  const cleanEmail = setupForm.email.trim().toLowerCase()
  const cleanPassword = setupForm.password

  if (cleanName.length < 2) {
    setupErrors.name = 'Please enter your full name.'
  }
  if (!cleanEmail) {
    setupErrors.email = 'Please enter your email address.'
  } else if (!EMAIL_PATTERN.test(cleanEmail)) {
    setupErrors.email = 'Please enter a valid email address.'
  }
  if (cleanPassword.length < 6) {
    setupErrors.password = 'Password must be at least 6 characters.'
  }
  if (setupErrors.name || setupErrors.email || setupErrors.password) return

  const res = await authStore.setupAdmin({
    name: cleanName,
    email: cleanEmail,
    password: cleanPassword,
  })

  if (res.success) {
    toastStore.success('Welcome to Servio', 'Your System Admin (Super Admin) account is ready.')
    await router.replace('/admin/dashboard')
    return
  }

  if (res.locked) {
    setupLocked.value = true
  }
}
</script>
