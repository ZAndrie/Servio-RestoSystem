<template>
  <AuthShowcaseShell heading-id="register-heading">
    <!-- Pending Approval Confirmation -->
    <template v-if="registerSuccessMessage">
      <header class="space-y-0.5">
        <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
          New Team Member
        </p>
        <h1
          id="register-heading"
          class="font-display text-2xl font-bold text-[var(--color-ink)] tracking-tight"
        >
          Account request sent
        </h1>
      </header>

      <div
        role="status"
        class="p-3.5 rounded-[var(--radius-input)] bg-[var(--color-accent-subtle)] border border-[var(--color-accent)]/35 space-y-2"
      >
        <div class="flex items-center gap-2 text-[var(--color-accent)] font-semibold text-sm">
          <BaseIcon name="check" :size="16" />
          <span>Waiting for Admin approval</span>
        </div>
        <p class="text-sm text-[var(--color-ink)] leading-relaxed">
          {{ registerSuccessMessage }}
        </p>
      </div>

      <BaseButton
        type="button"
        variant="primary"
        size="md"
        custom-class="w-full"
        @click="goToSignIn"
      >
        Back to Sign in
      </BaseButton>
    </template>

    <!-- Dedicated Registration Form (/register) -->
    <template v-else>
      <header class="space-y-0.5">
        <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
          New Team Member
        </p>
        <h1
          id="register-heading"
          class="font-display text-xl sm:text-2xl font-bold text-[var(--color-ink)] tracking-tight"
        >
          Create your account
        </h1>
        <p class="text-xs sm:text-sm text-[var(--color-muted)] leading-snug text-pretty">
          Pick Hostess, Cashier, or Kitchen. An Admin activates access before your shift.
        </p>
      </header>

      <form
        class="space-y-1.5"
        novalidate
        @submit.prevent="handleRegister"
      >
        <div
          v-if="authStore.error"
          role="alert"
          class="px-3 py-2 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/35 text-[var(--color-berry-ink)] text-xs sm:text-sm font-medium leading-snug"
        >
          {{ authStore.error }}
        </div>

        <div class="space-y-1">
          <label for="register-name" class="block text-sm font-semibold text-[var(--color-ink)]">
            Full name
          </label>
          <div class="relative flex items-center group">
            <BaseIcon
              name="user"
              :size="16"
              custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
            />
            <input
              id="register-name"
              v-model="registerForm.name"
              type="text"
              required
              autocomplete="name"
              placeholder="e.g. Marco Villanueva"
              :aria-invalid="Boolean(registerErrors.name)"
              :aria-describedby="registerErrors.name ? 'register-name-error' : undefined"
              :class="authInputClass(Boolean(registerErrors.name))"
              @input="registerErrors.name = ''; authStore.error = null"
            />
          </div>
          <p
            v-if="registerErrors.name"
            id="register-name-error"
            role="alert"
            class="text-xs font-semibold text-[var(--color-berry-ink)]"
          >
            {{ registerErrors.name }}
          </p>
        </div>

        <div class="space-y-1">
          <div class="flex items-baseline justify-between gap-2">
            <span id="register-role-label" class="text-sm font-semibold text-[var(--color-ink)]">
              Role
            </span>
            <span class="text-xs text-[var(--color-muted)]">
              Added by Admin inside Staff
            </span>
          </div>
          <div
            role="radiogroup"
            aria-labelledby="register-role-label"
            class="grid grid-cols-3 gap-1 p-1 min-h-[40px] rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line-strong)]/80"
          >
            <button
              v-for="option in registrationRoles"
              :key="option.value"
              type="button"
              role="radio"
              :aria-checked="registerForm.role === option.value"
              :title="option.title"
              class="rounded-[6px] px-2 text-xs sm:text-sm transition-ui cursor-pointer flex items-center justify-center"
              :class="
                registerForm.role === option.value
                  ? 'bg-[var(--color-accent)] text-white font-semibold shadow-2xs'
                  : 'text-[var(--color-muted)] hover:text-[var(--color-ink)] font-medium'
              "
              @click="registerForm.role = option.value; authStore.error = null"
            >
              {{ option.label }}
            </button>
          </div>
        </div>

        <div class="space-y-1">
          <label for="register-email" class="block text-sm font-semibold text-[var(--color-ink)]">
            Email address
          </label>
          <div class="relative flex items-center group">
            <BaseIcon
              name="mail"
              :size="16"
              custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
            />
            <input
              id="register-email"
              v-model="registerForm.email"
              type="email"
              required
              autocomplete="email"
              placeholder="e.g. marco@yourrestaurant.com"
              :aria-invalid="Boolean(registerErrors.email)"
              :aria-describedby="registerErrors.email ? 'register-email-error' : undefined"
              :class="authInputClass(Boolean(registerErrors.email))"
              @input="registerErrors.email = ''; authStore.error = null"
            />
          </div>
          <p
            v-if="registerErrors.email"
            id="register-email-error"
            role="alert"
            class="text-xs font-semibold text-[var(--color-berry-ink)]"
          >
            {{ registerErrors.email }}
          </p>
        </div>

        <div class="space-y-1">
          <label for="register-password" class="block text-sm font-semibold text-[var(--color-ink)]">
            Password
          </label>
          <div class="relative flex items-center group">
            <BaseIcon
              name="lock"
              :size="16"
              custom-class="absolute left-3.5 text-[var(--color-muted)] group-focus-within:text-[var(--color-accent)] transition-ui pointer-events-none"
            />
            <input
              id="register-password"
              v-model="registerForm.password"
              :type="revealPassword ? 'text' : 'password'"
              required
              minlength="6"
              autocomplete="new-password"
              placeholder="At least 6 characters"
              :aria-invalid="Boolean(registerErrors.password)"
              :aria-describedby="registerErrors.password ? 'register-password-error' : undefined"
              :class="authInputClass(Boolean(registerErrors.password), true)"
              @input="registerErrors.password = ''; authStore.error = null"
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
            v-if="registerErrors.password"
            id="register-password-error"
            role="alert"
            class="text-xs font-semibold text-[var(--color-berry-ink)]"
          >
            {{ registerErrors.password }}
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
            {{ authStore.isLoading ? 'Creating account...' : 'Create account' }}
          </BaseButton>
        </div>
      </form>

      <p class="pt-0.5 text-center text-sm text-[var(--color-muted)]">
        Already have an account?
        <router-link
          to="/login"
          class="font-semibold text-[var(--color-accent)] hover:underline ml-1"
          @click="authStore.error = null"
        >
          Sign in
        </router-link>
      </p>
    </template>
  </AuthShowcaseShell>
</template>

<script setup lang="ts">
import { ref, reactive } from 'vue'
import { useRouter } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import AuthShowcaseShell from '@/components/auth/AuthShowcaseShell.vue'
import { EMAIL_PATTERN, authInputClass } from '@/components/auth/authStyles'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

const router = useRouter()
const authStore = useAuthStore()

const registrationRoles: ReadonlyArray<{
  value: 'hostess' | 'cashier' | 'kitchen'
  label: string
  title: string
}> = [
  { value: 'hostess', label: 'Hostess', title: 'Dining room seating and orders' },
  { value: 'cashier', label: 'Cashier', title: 'Counter payments and receipts' },
  { value: 'kitchen', label: 'Kitchen', title: 'Kitchen cooking board' },
]

const revealPassword = ref(false)
const registerSuccessMessage = ref('')
const lastRegisteredEmail = ref('')

const registerForm = reactive({
  name: '',
  email: '',
  password: '',
  role: 'hostess' as 'hostess' | 'cashier' | 'kitchen',
})

const registerErrors = reactive({
  name: '',
  email: '',
  password: '',
})

const handleRegister = async () => {
  registerErrors.name = ''
  registerErrors.email = ''
  registerErrors.password = ''
  authStore.error = null

  const cleanName = registerForm.name.trim()
  const cleanEmail = registerForm.email.trim().toLowerCase()
  const cleanPassword = registerForm.password

  if (cleanName.length < 2) {
    registerErrors.name = 'Please enter your full name.'
  }
  if (!cleanEmail) {
    registerErrors.email = 'Please enter your email address.'
  } else if (!EMAIL_PATTERN.test(cleanEmail)) {
    registerErrors.email = 'Please enter a valid email address.'
  }
  if (cleanPassword.length < 6) {
    registerErrors.password = 'Password must be at least 6 characters.'
  }
  if (registerErrors.name || registerErrors.email || registerErrors.password) return

  const res = await authStore.register({
    name: cleanName,
    email: cleanEmail,
    password: cleanPassword,
    role: registerForm.role,
  })

  if (res.success) {
    lastRegisteredEmail.value = cleanEmail
    registerSuccessMessage.value = res.message
    registerForm.name = ''
    registerForm.email = ''
    registerForm.password = ''
    registerForm.role = 'hostess'
    revealPassword.value = false
  }
}

const goToSignIn = () => {
  authStore.error = null
  router.push(
    lastRegisteredEmail.value
      ? { path: '/login', query: { email: lastRegisteredEmail.value } }
      : '/login',
  )
}
</script>
