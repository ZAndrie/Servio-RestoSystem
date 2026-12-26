<template>
  <AuthShowcaseShell heading-id="setup-heading">
    <header class="space-y-0.5">
      <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
        First-Time Setup
      </p>
      <h1
        id="setup-heading"
        class="font-display text-2xl font-bold text-[var(--color-ink)] tracking-tight"
      >
        Create Store Owner Account
      </h1>
      <p class="text-sm text-[var(--color-muted)] leading-snug text-pretty">
        Create the main owner account. Only the Store Owner can create Manager, Server, Cashier, and Kitchen accounts.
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
          Store Owner (Main Account)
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
            minlength="8"
            autocomplete="new-password"
            placeholder="At least 8 characters (letters & numbers)"
            :aria-invalid="Boolean(setupErrors.password)"
            :aria-describedby="setupErrors.password ? 'setup-password-error' : undefined"
            :class="authInputClass(Boolean(setupErrors.password), true)"
            @input="setupErrors.password = ''; if (setupForm.confirmPassword) setupErrors.confirmPassword = ''; authStore.error = null"
          />
          <button
            type="button"
            class="absolute right-1.5 inline-flex items-center justify-center w-9 h-9 rounded-[7px] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer"
            :aria-pressed="revealPassword"
            :aria-label="revealPassword ? 'Hide password' : 'Show password'"
            :title="revealPassword ? 'Hide password' : 'Show password'"
            @click="revealPassword = !revealPassword"
          >
            <BaseIcon :name="revealPassword ? 'eye-off' : 'eye'" :size="18" />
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

      <div class="space-y-1">
        <label for="setup-password-confirm" class="block text-sm font-semibold text-[var(--color-ink)]">
          Confirm password
        </label>
        <div class="relative flex items-center group">
          <BaseIcon
            name="lock"
            :size="16"
            custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
          />
          <input
            id="setup-password-confirm"
            v-model="setupForm.confirmPassword"
            :type="revealConfirmPassword ? 'text' : 'password'"
            required
            minlength="8"
            autocomplete="new-password"
            placeholder="Re-enter your password"
            :aria-invalid="Boolean(setupErrors.confirmPassword)"
            :aria-describedby="setupErrors.confirmPassword ? 'setup-password-confirm-error' : undefined"
            :class="authInputClass(Boolean(setupErrors.confirmPassword), true)"
            @input="setupErrors.confirmPassword = ''; authStore.error = null"
          />
          <button
            type="button"
            class="absolute right-1.5 inline-flex items-center justify-center w-9 h-9 rounded-[7px] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer"
            :aria-pressed="revealConfirmPassword"
            :aria-label="revealConfirmPassword ? 'Hide confirm password' : 'Show confirm password'"
            :title="revealConfirmPassword ? 'Hide confirm password' : 'Show confirm password'"
            @click="revealConfirmPassword = !revealConfirmPassword"
          >
            <BaseIcon :name="revealConfirmPassword ? 'eye-off' : 'eye'" :size="18" />
          </button>
        </div>
        <p
          v-if="setupErrors.confirmPassword"
          id="setup-password-confirm-error"
          role="alert"
          class="text-xs font-semibold text-[var(--color-berry-ink)]"
        >
          {{ setupErrors.confirmPassword }}
        </p>
      </div>

      <div class="pt-0.5 space-y-2">
        <BaseButton
          type="submit"
          variant="primary"
          size="md"
          :loading="authStore.isLoading"
          custom-class="w-full"
        >
          {{ authStore.isLoading ? 'Creating Store Owner account...' : 'Create Store Owner Account' }}
        </BaseButton>
        <p class="text-[11px] text-center text-[var(--color-muted)] leading-snug">
          By creating this account, you acknowledge the
          <router-link to="/terms" class="font-semibold text-[var(--color-accent)] hover:underline">Terms of Service</router-link>
          and
          <router-link to="/privacy" class="font-semibold text-[var(--color-accent)] hover:underline">Privacy Policy</router-link>.
        </p>
      </div>
    </form>

    <p class="pt-0.5 text-center text-xs text-[var(--color-muted)]">
      Only the Store Owner can create Manager and staff accounts inside Staff &amp; Access.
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
const revealConfirmPassword = ref(false)
const setupLocked = ref(false)

const setupForm = reactive({
  name: '',
  email: '',
  password: '',
  confirmPassword: '',
})

const setupErrors = reactive({
  name: '',
  email: '',
  password: '',
  confirmPassword: '',
})

const handleSetup = async () => {
  setupErrors.name = ''
  setupErrors.email = ''
  setupErrors.password = ''
  setupErrors.confirmPassword = ''
  setupLocked.value = false
  authStore.error = null

  const cleanName = setupForm.name.trim()
  const cleanEmail = setupForm.email.trim().toLowerCase()
  const cleanPassword = setupForm.password
  const cleanConfirmPassword = setupForm.confirmPassword

  if (cleanName.length < 2) {
    setupErrors.name = 'Please enter your full name.'
  }
  if (!cleanEmail) {
    setupErrors.email = 'Please enter your email address.'
  } else if (!EMAIL_PATTERN.test(cleanEmail)) {
    setupErrors.email = 'Please enter a valid email address.'
  }
  if (cleanPassword.length < 8 || !/[A-Za-z]/.test(cleanPassword) || !/\d/.test(cleanPassword)) {
    setupErrors.password = 'Password must be at least 8 characters and include letters and numbers.'
  }
  if (!cleanConfirmPassword) {
    setupErrors.confirmPassword = 'Please confirm your password.'
  } else if (cleanPassword !== cleanConfirmPassword) {
    setupErrors.confirmPassword = 'Passwords do not match.'
  }
  if (setupErrors.name || setupErrors.email || setupErrors.password || setupErrors.confirmPassword) {
    return
  }

  const res = await authStore.setupAdmin({
    name: cleanName,
    email: cleanEmail,
    password: cleanPassword,
    password_confirmation: cleanConfirmPassword,
  })

  if (res.success) {
    toastStore.success('Welcome to Servio', 'Your Store Owner account is ready.')
    await router.replace('/admin/dashboard')
    return
  }

  if (res.locked) {
    setupLocked.value = true
  }
}
</script>
