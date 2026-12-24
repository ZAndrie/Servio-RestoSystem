<template>
  <AuthShowcaseShell heading-id="auth-heading">
    <!-- First-login password change view -->
    <template v-if="showPasswordUpdate">
      <header class="space-y-0.5">
        <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
          First Sign In
        </p>
        <h1
          id="auth-heading"
          class="font-display text-2xl font-bold text-[var(--color-ink)] tracking-tight"
        >
          Choose your personal password
        </h1>
        <p class="text-sm text-[var(--color-muted)] leading-snug text-pretty">
          Set a private password for your account before starting your shift.
        </p>
      </header>

      <form
        class="space-y-3"
        novalidate
        @submit.prevent="handlePasswordUpdate"
      >
        <div class="space-y-1">
          <label for="new-password" class="block text-sm font-semibold text-[var(--color-ink)]">
            New password
          </label>
          <div class="relative flex items-center group">
            <BaseIcon
              name="lock"
              :size="16"
              custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
            />
            <input
              id="new-password"
              v-model="newPassword"
              :type="revealNewPassword ? 'text' : 'password'"
              required
              minlength="8"
              autocomplete="new-password"
              placeholder="At least 8 characters (letters & numbers)"
              :aria-invalid="Boolean(newPasswordError)"
              :aria-describedby="newPasswordError ? 'new-password-error' : undefined"
              :class="authInputClass(Boolean(newPasswordError), true)"
              @input="newPasswordError = ''; if (confirmNewPassword) confirmNewPasswordError = ''"
            />
            <button
              type="button"
              class="absolute right-1.5 inline-flex items-center justify-center w-9 h-9 rounded-[7px] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer"
              :aria-pressed="revealNewPassword"
              :aria-label="revealNewPassword ? 'Hide new password' : 'Show new password'"
              :title="revealNewPassword ? 'Hide new password' : 'Show new password'"
              @click="revealNewPassword = !revealNewPassword"
            >
              <BaseIcon :name="revealNewPassword ? 'eye-off' : 'eye'" :size="18" />
            </button>
          </div>
          <p
            v-if="newPasswordError"
            id="new-password-error"
            role="alert"
            class="text-xs font-semibold text-[var(--color-berry-ink)]"
          >
            {{ newPasswordError }}
          </p>
        </div>

        <div class="space-y-1">
          <label for="confirm-new-password" class="block text-sm font-semibold text-[var(--color-ink)]">
            Confirm new password
          </label>
          <div class="relative flex items-center group">
            <BaseIcon
              name="lock"
              :size="16"
              custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
            />
            <input
              id="confirm-new-password"
              v-model="confirmNewPassword"
              :type="revealConfirmNewPassword ? 'text' : 'password'"
              required
              minlength="8"
              autocomplete="new-password"
              placeholder="Re-enter your new password"
              :aria-invalid="Boolean(confirmNewPasswordError)"
              :aria-describedby="confirmNewPasswordError ? 'confirm-new-password-error' : undefined"
              :class="authInputClass(Boolean(confirmNewPasswordError), true)"
              @input="confirmNewPasswordError = ''"
            />
            <button
              type="button"
              class="absolute right-1.5 inline-flex items-center justify-center w-9 h-9 rounded-[7px] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer"
              :aria-pressed="revealConfirmNewPassword"
              :aria-label="revealConfirmNewPassword ? 'Hide confirm password' : 'Show confirm password'"
              :title="revealConfirmNewPassword ? 'Hide confirm password' : 'Show confirm password'"
              @click="revealConfirmNewPassword = !revealConfirmNewPassword"
            >
              <BaseIcon :name="revealConfirmNewPassword ? 'eye-off' : 'eye'" :size="18" />
            </button>
          </div>
          <p
            v-if="confirmNewPasswordError"
            id="confirm-new-password-error"
            role="alert"
            class="text-xs font-semibold text-[var(--color-berry-ink)]"
          >
            {{ confirmNewPasswordError }}
          </p>
        </div>

        <div v-if="passwordUpdateError" role="alert" class="px-3 py-2 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/35 text-[var(--color-berry-ink)] text-xs sm:text-sm font-medium leading-snug">
          {{ passwordUpdateError }}
        </div>

        <BaseButton
          type="submit"
          variant="primary"
          size="md"
          :loading="authStore.isLoading"
          custom-class="w-full"
        >
          Save password and continue
        </BaseButton>

        <BaseButton
          type="button"
          variant="ghost"
          size="sm"
          :disabled="authStore.isLoading"
          custom-class="w-full"
          @click="handleSwitchAccount"
        >
          Use a different account
        </BaseButton>
      </form>
    </template>

    <!-- Dedicated Sign-In View -->
    <template v-else>
      <header class="space-y-0.5">
        <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
          Team Sign In
        </p>
        <h1
          id="auth-heading"
          class="font-display text-2xl font-bold text-[var(--color-ink)] tracking-tight"
        >
          Welcome back
        </h1>
        <p class="text-sm text-[var(--color-muted)] leading-snug text-pretty">
          Enter the email and password given by your Store Owner or Manager.
        </p>
      </header>

      <form
        class="space-y-3"
        novalidate
        @submit.prevent="handleSubmit"
      >
        <div
          v-if="authStore.error"
          role="alert"
          class="px-3 py-2 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/35 text-[var(--color-berry-ink)] text-xs sm:text-sm font-medium leading-snug"
        >
          {{ authStore.error }}
        </div>

        <div class="space-y-1">
          <label for="login-email" class="block text-sm font-semibold text-[var(--color-ink)]">
            Email address
          </label>
          <div class="relative flex items-center group">
            <BaseIcon
              name="mail"
              :size="16"
              custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
            />
            <input
              id="login-email"
              v-model="email"
              type="email"
              required
              autocomplete="email"
              placeholder="e.g. name@yourrestaurant.com"
              :aria-invalid="Boolean(fieldErrors.email)"
              :aria-describedby="fieldErrors.email ? 'login-email-error' : undefined"
              :class="authInputClass(Boolean(fieldErrors.email))"
              @input="fieldErrors.email = ''; authStore.error = null"
            />
          </div>
          <p
            v-if="fieldErrors.email"
            id="login-email-error"
            role="alert"
            class="text-xs font-semibold text-[var(--color-berry-ink)]"
          >
            {{ fieldErrors.email }}
          </p>
        </div>

        <div class="space-y-1">
          <div class="flex items-center justify-between gap-2">
            <label for="login-password" class="block text-sm font-semibold text-[var(--color-ink)]">
              Password
            </label>
            <router-link
              :to="email.trim() ? { path: '/forgot-password', query: { email: email.trim().toLowerCase() } } : '/forgot-password'"
              class="text-xs font-semibold text-[var(--color-accent)] hover:underline"
              @click="authStore.error = null"
            >
              Forgot password?
            </router-link>
          </div>
          <div class="relative flex items-center group">
            <BaseIcon
              name="lock"
              :size="16"
              custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
            />
            <input
              id="login-password"
              v-model="password"
              :type="revealPassword ? 'text' : 'password'"
              required
              autocomplete="current-password"
              placeholder="Enter your password"
              :aria-invalid="Boolean(fieldErrors.password)"
              :aria-describedby="fieldErrors.password ? 'login-password-error' : undefined"
              :class="authInputClass(Boolean(fieldErrors.password), true)"
              @input="fieldErrors.password = ''; authStore.error = null"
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
            v-if="fieldErrors.password"
            id="login-password-error"
            role="alert"
            class="text-xs font-semibold text-[var(--color-berry-ink)]"
          >
            {{ fieldErrors.password }}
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
            {{ authStore.isLoading ? 'Signing in...' : 'Sign in' }}
          </BaseButton>
        </div>
      </form>

      <!-- Progressive Disclosure Demo Access (Strictly compiled only when USE_MOCK is true) -->
      <div v-if="isMockMode" class="pt-2.5 border-t border-[var(--color-line)] space-y-2">
        <button
          type="button"
          class="w-full min-h-[38px] px-2.5 rounded-[var(--radius-input)] text-xs font-semibold text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] flex items-center justify-between transition-ui cursor-pointer"
          :aria-expanded="showDemoRoles"
          @click="showDemoRoles = !showDemoRoles"
        >
          <span>Quick practice sign-in</span>
          <BaseIcon :name="showDemoRoles ? 'chevron-up' : 'chevron-down'" :size="14" />
        </button>

        <div v-if="showDemoRoles" class="grid grid-cols-2 sm:grid-cols-4 gap-2">
          <button
            v-for="demo in demoStaff"
            :key="demo.email"
            type="button"
            :disabled="authStore.isLoading"
            class="min-h-[44px] px-2 py-1.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] hover:border-[var(--color-line-strong)] hover:bg-[var(--color-surface-alt)] active:translate-y-px transition-ui text-center cursor-pointer disabled:opacity-50"
            @click="quickLogin(demo.email)"
          >
            <span class="block text-sm font-semibold text-[var(--color-ink)] leading-tight">
              {{ demo.firstName }}
            </span>
            <span class="block text-xs text-[var(--color-muted)] mt-0.5">
              {{ demo.roleLabel }}
            </span>
          </button>
        </div>
      </div>
    </template>
  </AuthShowcaseShell>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted } from 'vue'
import { useRouter, useRoute } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { USE_MOCK } from '@/services/api'
import AuthShowcaseShell from '@/components/auth/AuthShowcaseShell.vue'
import { EMAIL_PATTERN, authInputClass } from '@/components/auth/authStyles'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

const router = useRouter()
const route = useRoute()
const authStore = useAuthStore()

onMounted(async () => {
  if (!authStore.isAuthenticated && !authStore.loggingOut && !authStore.setupChecked) {
    const needs = await authStore.checkSetupStatus()
    if (needs === true && !authStore.isAuthenticated && !authStore.loggingOut) {
      void router.replace('/setup')
    }
  }
})

const isMockMode = USE_MOCK
const email = ref(typeof route.query.email === 'string' ? route.query.email : '')
const password = ref('')
const revealPassword = ref(false)
const revealNewPassword = ref(false)
const revealConfirmNewPassword = ref(false)
const showDemoRoles = ref(false)
const showPasswordUpdate = computed(() => authStore.isAuthenticated && authStore.mustChangePassword)
const newPassword = ref('')
const confirmNewPassword = ref('')
const newPasswordError = ref('')
const confirmNewPasswordError = ref('')
const passwordUpdateError = ref('')

const fieldErrors = reactive({
  email: '',
  password: '',
})

const demoStaff = USE_MOCK
  ? [
      { email: 'hostess@servio.local', password: 'hostess123', firstName: 'Ana', roleLabel: 'Hostess' },
      { email: 'cashier@servio.local', password: 'cashier123', firstName: 'Paolo', roleLabel: 'Cashier' },
      { email: 'kitchen@servio.local', password: 'kitchen123', firstName: 'Ramon', roleLabel: 'Kitchen' },
      { email: 'admin@servio.local', password: 'admin123', firstName: 'Maria', roleLabel: 'Admin' },
    ]
  : []

const navigateToLanding = () => {
  const redirect = route.query.redirect as string | undefined
  if (
    redirect &&
    redirect.startsWith('/') &&
    !redirect.startsWith('//') &&
    redirect !== '/login' &&
    redirect !== '/register' &&
    redirect !== '/setup'
  ) {
    router.push(redirect)
    return
  }
  if (authStore.isAdmin) router.push('/admin/dashboard')
  else if (authStore.isKitchen) router.push('/kitchen')
  else if (authStore.isCashier) router.push('/payment')
  else router.push('/tables')
}

const completeSignIn = async (staffEmail: string, pass: string) => {
  const res = await authStore.login(staffEmail, pass)
  if (!res.success) return

  if (authStore.mustChangePassword) {
    newPassword.value = ''
    confirmNewPassword.value = ''
    newPasswordError.value = ''
    confirmNewPasswordError.value = ''
    passwordUpdateError.value = ''
    return
  }
  navigateToLanding()
}

const handleSwitchAccount = async () => {
  await authStore.logout()
  newPassword.value = ''
  confirmNewPassword.value = ''
  newPasswordError.value = ''
  confirmNewPasswordError.value = ''
  passwordUpdateError.value = ''
}

const handleSubmit = () => {
  fieldErrors.email = ''
  fieldErrors.password = ''
  authStore.error = null

  const cleanEmail = email.value.trim().toLowerCase()
  if (!cleanEmail) {
    fieldErrors.email = 'Please enter your email address.'
  } else if (!EMAIL_PATTERN.test(cleanEmail)) {
    fieldErrors.email = 'Please enter a valid email address.'
  }
  if (!password.value) {
    fieldErrors.password = 'Please enter your password.'
  }
  if (fieldErrors.email || fieldErrors.password) return

  void completeSignIn(cleanEmail, password.value)
}

const quickLogin = (staffEmail: string) => {
  if (!USE_MOCK) return
  fieldErrors.email = ''
  fieldErrors.password = ''
  const matched = demoStaff.find((d) => d.email === staffEmail)
  if (!matched) return
  email.value = staffEmail
  password.value = matched.password
  void completeSignIn(staffEmail, matched.password)
}

const handlePasswordUpdate = async () => {
  newPasswordError.value = ''
  confirmNewPasswordError.value = ''
  passwordUpdateError.value = ''
  const nextPassword = newPassword.value
  const nextConfirm = confirmNewPassword.value

  if (nextPassword.length < 8 || !/[A-Za-z]/.test(nextPassword) || !/\d/.test(nextPassword)) {
    newPasswordError.value = 'New password must be at least 8 characters and include letters and numbers.'
  }
  if (!nextConfirm) {
    confirmNewPasswordError.value = 'Please confirm your new password.'
  } else if (nextPassword !== nextConfirm) {
    confirmNewPasswordError.value = 'Passwords do not match.'
  }
  if (newPasswordError.value || confirmNewPasswordError.value) return

  const ok = await authStore.changePassword(nextPassword, undefined, nextConfirm)
  if (ok) {
    navigateToLanding()
  } else {
    passwordUpdateError.value = authStore.error || 'Could not update password. Please try again.'
  }
}
</script>
