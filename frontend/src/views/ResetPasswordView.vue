<template>
  <AuthShowcaseShell
    :badge="hasResetToken ? 'Password Recovery' : 'Account Access'"
    footer-hint="Need immediate help? Ask your Store Owner or Manager in Staff & Access."
    @back="authStore.error = null"
  >
    <template v-if="hasResetToken">
      <header class="space-y-0.5">
        <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
          Choose New Password
        </p>
        <h1
          id="auth-heading"
          class="font-display text-2xl font-bold text-[var(--color-ink)] tracking-tight"
        >
          {{ resetDone ? 'Password updated' : 'Set your new password' }}
        </h1>
        <p class="text-sm text-[var(--color-muted)] leading-snug text-pretty">
          {{
            resetDone
              ? 'Your account is ready with your new password.'
              : 'Enter a strong new password you will remember on your next shift.'
          }}
        </p>
      </header>

      <div
        v-if="resetDone"
        class="space-y-3"
      >
        <div
          role="status"
          class="px-3.5 py-3 rounded-[var(--radius-input)] bg-[var(--color-leaf-bg)] border border-[var(--color-leaf)]/35 text-sm font-medium text-[var(--color-leaf-ink)]"
        >
          {{ statusMessage }}
        </div>
        <BaseButton
          variant="primary"
          size="md"
          custom-class="w-full"
          @click="goToSignIn"
        >
          Sign in with new password
        </BaseButton>
      </div>

      <form
        v-else
        class="space-y-3"
        novalidate
        @submit.prevent="handleConfirmReset"
      >
        <div
          v-if="formError"
          role="alert"
          class="px-3 py-2 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/35 text-[var(--color-berry-ink)] text-xs sm:text-sm font-medium leading-snug"
        >
          {{ formError }}
        </div>

        <div class="space-y-1">
          <label for="reset-email" class="block text-sm font-semibold text-[var(--color-ink)]">
            Email address
          </label>
          <div class="relative flex items-center group">
            <BaseIcon
              name="mail"
              :size="16"
              custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
            />
            <input
              id="reset-email"
              v-model="emailInput"
              type="email"
              required
              autocomplete="email"
              placeholder="e.g. name@yourrestaurant.com"
              :aria-invalid="Boolean(fieldErrors.email)"
              :aria-describedby="fieldErrors.email ? 'reset-email-error' : undefined"
              :class="authInputClass(Boolean(fieldErrors.email))"
              @input="fieldErrors.email = ''; formError = ''"
            />
          </div>
          <p v-if="fieldErrors.email" id="reset-email-error" role="alert" class="text-xs font-semibold text-[var(--color-berry-ink)]">
            {{ fieldErrors.email }}
          </p>
        </div>

        <div class="space-y-1">
          <label for="reset-new-password" class="block text-sm font-semibold text-[var(--color-ink)]">
            New password
          </label>
          <div class="relative flex items-center group">
            <BaseIcon
              name="lock"
              :size="16"
              custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
            />
            <input
              id="reset-new-password"
              v-model="passwordInput"
              :type="revealPassword ? 'text' : 'password'"
              required
              minlength="8"
              autocomplete="new-password"
              placeholder="At least 8 characters (letters & numbers)"
              :aria-invalid="Boolean(fieldErrors.password)"
              :aria-describedby="fieldErrors.password ? 'reset-new-password-error' : undefined"
              :class="authInputClass(Boolean(fieldErrors.password), true)"
              @input="fieldErrors.password = ''; if (confirmInput) fieldErrors.confirm = ''; formError = ''"
            />
            <button
              type="button"
              class="absolute right-1.5 inline-flex items-center justify-center w-9 h-9 rounded-[7px] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer"
              :aria-pressed="revealPassword"
              :aria-label="revealPassword ? 'Hide password' : 'Show password'"
              @click="revealPassword = !revealPassword"
            >
              <BaseIcon :name="revealPassword ? 'eye-off' : 'eye'" :size="18" />
            </button>
          </div>
          <p v-if="fieldErrors.password" id="reset-new-password-error" role="alert" class="text-xs font-semibold text-[var(--color-berry-ink)]">
            {{ fieldErrors.password }}
          </p>
        </div>

        <div class="space-y-1">
          <label for="reset-confirm-password" class="block text-sm font-semibold text-[var(--color-ink)]">
            Confirm new password
          </label>
          <div class="relative flex items-center group">
            <BaseIcon
              name="lock"
              :size="16"
              custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
            />
            <input
              id="reset-confirm-password"
              v-model="confirmInput"
              :type="revealConfirm ? 'text' : 'password'"
              required
              minlength="8"
              autocomplete="new-password"
              placeholder="Re-enter your new password"
              :aria-invalid="Boolean(fieldErrors.confirm)"
              :aria-describedby="fieldErrors.confirm ? 'reset-confirm-password-error' : undefined"
              :class="authInputClass(Boolean(fieldErrors.confirm), true)"
              @input="fieldErrors.confirm = ''; formError = ''"
            />
            <button
              type="button"
              class="absolute right-1.5 inline-flex items-center justify-center w-9 h-9 rounded-[7px] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer"
              :aria-pressed="revealConfirm"
              :aria-label="revealConfirm ? 'Hide confirm password' : 'Show confirm password'"
              @click="revealConfirm = !revealConfirm"
            >
              <BaseIcon :name="revealConfirm ? 'eye-off' : 'eye'" :size="18" />
            </button>
          </div>
          <p v-if="fieldErrors.confirm" id="reset-confirm-password-error" role="alert" class="text-xs font-semibold text-[var(--color-berry-ink)]">
            {{ fieldErrors.confirm }}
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
            {{ authStore.isLoading ? 'Updating password...' : 'Update password' }}
          </BaseButton>
          <p class="text-center text-xs text-[var(--color-muted)]">
            Remembered it?
            <router-link to="/login" class="font-semibold text-[var(--color-accent)] hover:underline ml-0.5">
              Back to sign in
            </router-link>
          </p>
        </div>
      </form>
    </template>

    <!-- Step 1: Request Password Reset Email -->
    <template v-else>
      <header class="space-y-0.5">
        <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
          Account Recovery
        </p>
        <h1
          id="auth-heading"
          class="font-display text-2xl font-bold text-[var(--color-ink)] tracking-tight"
        >
          Forgot password?
        </h1>
        <p class="text-sm text-[var(--color-muted)] leading-snug text-pretty">
          Enter your work email and we’ll send a reset link if your account is active.
        </p>
      </header>

      <div v-if="requestSent" class="space-y-3">
        <div
          role="status"
          class="px-3.5 py-3 rounded-[var(--radius-input)] bg-[var(--color-leaf-bg)] border border-[var(--color-leaf)]/35 text-sm font-medium text-[var(--color-leaf-ink)]"
        >
          {{ statusMessage }}
        </div>
        <p class="text-xs text-[var(--color-muted)] leading-relaxed">
          Didn’t see it after a minute? Check your spam folder, or ask your Store Owner or Manager to issue a temporary password inside Staff &amp; Access.
        </p>
        <BaseButton variant="primary" size="md" custom-class="w-full" @click="goToSignIn">
          Back to sign in
        </BaseButton>
      </div>

      <form
        v-else
        class="space-y-3"
        novalidate
        @submit.prevent="handleRequestReset"
      >
        <div
          v-if="formError"
          role="alert"
          class="px-3 py-2 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/35 text-[var(--color-berry-ink)] text-xs sm:text-sm font-medium leading-snug"
        >
          {{ formError }}
        </div>

        <div class="space-y-1">
          <label for="forgot-email" class="block text-sm font-semibold text-[var(--color-ink)]">
            Email address
          </label>
          <div class="relative flex items-center group">
            <BaseIcon
              name="mail"
              :size="16"
              custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
            />
            <input
              id="forgot-email"
              v-model="emailInput"
              type="email"
              required
              autocomplete="email"
              placeholder="e.g. name@yourrestaurant.com"
              :aria-invalid="Boolean(fieldErrors.email)"
              :aria-describedby="fieldErrors.email ? 'forgot-email-error' : undefined"
              :class="authInputClass(Boolean(fieldErrors.email))"
              @input="fieldErrors.email = ''; formError = ''"
            />
          </div>
          <p v-if="fieldErrors.email" id="forgot-email-error" role="alert" class="text-xs font-semibold text-[var(--color-berry-ink)]">
            {{ fieldErrors.email }}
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
            {{ authStore.isLoading ? 'Sending link...' : 'Send reset link' }}
          </BaseButton>
          <p class="text-center text-xs text-[var(--color-muted)]">
            <router-link to="/login" class="font-semibold text-[var(--color-accent)] hover:underline">
              Back to sign in
            </router-link>
          </p>
        </div>
      </form>
    </template>
  </AuthShowcaseShell>
</template>

<script setup lang="ts">
import { ref, reactive, computed } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AuthShowcaseShell from '@/components/auth/AuthShowcaseShell.vue'
import { EMAIL_PATTERN, authInputClass } from '@/components/auth/authStyles'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

const route = useRoute()
const router = useRouter()
const authStore = useAuthStore()

const resetToken = computed(() =>
  typeof route.query.token === 'string' ? route.query.token.trim() : '',
)
const hasResetToken = computed(() => resetToken.value.length > 0)

const emailInput = ref(typeof route.query.email === 'string' ? route.query.email : '')
const passwordInput = ref('')
const confirmInput = ref('')
const revealPassword = ref(false)
const revealConfirm = ref(false)

const formError = ref('')
const statusMessage = ref('')
const requestSent = ref(false)
const resetDone = ref(false)

const fieldErrors = reactive({
  email: '',
  password: '',
  confirm: '',
})

const goToSignIn = () => {
  const cleanEmail = emailInput.value.trim().toLowerCase()
  void router.push(cleanEmail ? { path: '/login', query: { email: cleanEmail } } : '/login')
}

const handleRequestReset = async () => {
  formError.value = ''
  const cleanEmail = emailInput.value.trim().toLowerCase()
  if (!cleanEmail) {
    fieldErrors.email = 'Please enter your email address.'
    return
  }
  if (!EMAIL_PATTERN.test(cleanEmail)) {
    fieldErrors.email = 'Please enter a valid email address.'
    return
  }
  fieldErrors.email = ''

  const result = await authStore.requestPasswordReset(cleanEmail)
  if (result.ok) {
    statusMessage.value = result.message
    requestSent.value = true
  } else {
    formError.value = result.message
  }
}

const handleConfirmReset = async () => {
  formError.value = ''
  const cleanEmail = emailInput.value.trim().toLowerCase()
  fieldErrors.email = !cleanEmail
    ? 'Please enter your email address.'
    : !EMAIL_PATTERN.test(cleanEmail)
      ? 'Please enter a valid email address.'
      : ''

  const nextPass = passwordInput.value
  const nextConfirm = confirmInput.value

  fieldErrors.password =
    nextPass.length >= 8 && /[A-Za-z]/.test(nextPass) && /\d/.test(nextPass)
      ? ''
      : 'Password must be at least 8 characters and include letters and numbers.'

  fieldErrors.confirm = !nextConfirm
    ? 'Please confirm your new password.'
    : nextPass !== nextConfirm
      ? 'Passwords do not match.'
      : ''

  if (fieldErrors.email || fieldErrors.password || fieldErrors.confirm) return

  const result = await authStore.confirmPasswordReset({
    token: resetToken.value,
    email: cleanEmail,
    password: nextPass,
    password_confirmation: nextConfirm,
  })
  if (result.ok) {
    statusMessage.value = result.message
    resetDone.value = true
  } else {
    formError.value = result.message
  }
}
</script>
