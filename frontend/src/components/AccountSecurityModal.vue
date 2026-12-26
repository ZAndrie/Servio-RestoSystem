<template>
  <BaseDialog
    :model-value="modelValue"
    title="Account & Active Devices"
    :subtitle="`${authStore.user?.name ?? 'Staff'} · ${authStore.roleLabel}`"
    max-width="md"
    @update:model-value="emit('update:modelValue', $event)"
  >
    <div class="space-y-4">
      <!-- Current Session Summary -->
      <div class="rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] px-3.5 py-2.5 flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm">
        <div class="space-y-0.5">
          <p class="font-semibold text-[var(--color-ink)]">
            {{ branchStore.activeBranchLabel }}
          </p>
          <p class="text-xs text-[var(--color-muted)]">
            <template v-if="authStore.sessionExpiresAt">
              Current sign-in expires {{ formatDateTimePH(authStore.sessionExpiresAt) }}
            </template>
            <template v-else>
              Signed in with active station session
            </template>
          </p>
        </div>
        <span
          v-if="authStore.isSessionExpiringSoon"
          class="px-2 py-0.5 rounded bg-[var(--color-honey-bg)] border border-[var(--color-honey)]/40 text-[var(--color-honey-ink)] text-xs font-semibold"
        >
          Expiring soon
        </span>
      </div>

      <!-- Active Devices List -->
      <section aria-label="Active sessions" class="space-y-2">
        <div class="flex items-center justify-between gap-2">
          <h3 class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
            Active Devices ({{ sessions.length }})
          </h3>
          <button
            type="button"
            class="text-xs font-semibold text-[var(--color-accent)] hover:underline cursor-pointer disabled:opacity-50"
            :disabled="isLoadingSessions"
            @click="loadSessions"
          >
            {{ isLoadingSessions ? 'Refreshing...' : 'Refresh' }}
          </button>
        </div>

        <p v-if="sessionsError" role="alert" class="text-xs font-semibold text-[var(--color-berry-ink)]">
          {{ sessionsError }}
        </p>

        <div v-else-if="isLoadingSessions && sessions.length === 0" class="py-4 text-center text-sm text-[var(--color-muted)]">
          Loading active devices...
        </div>

        <ul v-else class="divide-y divide-[var(--color-line)] rounded-[var(--radius-input)] border border-[var(--color-line)] bg-[var(--color-surface)] max-h-40 overflow-y-auto">
          <li
            v-for="session in sessions"
            :key="session.id"
            class="px-3 py-2.5 flex items-center justify-between gap-2 text-xs sm:text-sm"
          >
            <div class="min-w-0">
              <div class="flex items-center gap-2">
                <span class="font-semibold text-[var(--color-ink)] truncate">
                  {{ formatSessionLabel(session) }}
                </span>
                <span
                  v-if="session.is_current"
                  class="px-1.5 py-0.5 rounded bg-[var(--color-leaf-bg)] text-[var(--color-leaf-ink)] text-[11px] font-semibold shrink-0"
                >
                  This device
                </span>
              </div>
              <p class="text-xs text-[var(--color-muted)] tabular-nums">
                Last active: {{ session.last_used_at ? formatDateTimePH(session.last_used_at) : 'Just signed in' }}
              </p>
            </div>
            <span v-if="session.expires_at" class="text-[11px] text-[var(--color-muted)] tabular-nums shrink-0 hidden sm:inline">
              Exp {{ formatDateTimePH(session.expires_at) }}
            </span>
          </li>
        </ul>

        <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
          <p class="text-xs text-[var(--color-muted)]">
            Signs out every tablet and browser session, including this one.
          </p>
          <BaseButton
            v-if="!confirmLogoutAll"
            variant="danger-soft"
            size="xs"
            icon="logout"
            @click="confirmLogoutAll = true"
          >
            Sign out all devices
          </BaseButton>
          <div v-else class="flex items-center gap-1.5">
            <BaseButton variant="subtle" size="xs" @click="confirmLogoutAll = false">
              Cancel
            </BaseButton>
            <BaseButton
              variant="danger"
              size="xs"
              :loading="isRevokingAll"
              @click="handleLogoutAll"
            >
              Confirm sign out all
            </BaseButton>
          </div>
        </div>
      </section>

      <!-- Collapsible Password Update -->
      <section class="pt-3 border-t border-[var(--color-line)] space-y-2.5">
        <button
          type="button"
          class="w-full flex items-center justify-between text-left text-sm font-semibold text-[var(--color-ink)] hover:text-[var(--color-accent)] transition-ui cursor-pointer"
          @click="showPasswordForm = !showPasswordForm"
        >
          <span>Change my password</span>
          <BaseIcon :name="showPasswordForm ? 'chevron-up' : 'chevron-down'" :size="16" />
        </button>

        <form v-if="showPasswordForm" class="space-y-2.5 pt-1" @submit.prevent="handlePasswordSubmit">
          <div class="space-y-1">
            <label for="acct-cur-pwd" class="block text-xs font-semibold text-[var(--color-ink)]">Current password</label>
            <input
              id="acct-cur-pwd"
              v-model="currentPassword"
              type="password"
              required
              autocomplete="current-password"
              class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
            <div class="space-y-1">
              <label for="acct-new-pwd" class="block text-xs font-semibold text-[var(--color-ink)]">New password</label>
              <input
                id="acct-new-pwd"
                v-model="newPassword"
                type="password"
                minlength="8"
                required
                placeholder="8+ chars (letters & numbers)"
                autocomplete="new-password"
                class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>

            <div class="space-y-1">
              <label for="acct-confirm-pwd" class="block text-xs font-semibold text-[var(--color-ink)]">Confirm password</label>
              <input
                id="acct-confirm-pwd"
                v-model="confirmPassword"
                type="password"
                minlength="8"
                required
                placeholder="Re-enter password"
                autocomplete="new-password"
                class="w-full min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>
          </div>

          <p v-if="passwordError" role="alert" class="text-xs font-semibold text-[var(--color-berry-ink)]">
            {{ passwordError }}
          </p>

          <div class="flex justify-end">
            <BaseButton type="submit" variant="primary" size="sm" :loading="isSavingPassword">
              Update Password
            </BaseButton>
          </div>
        </form>
      </section>
    </div>

    <template #footer>
      <BaseButton variant="outline" size="md" @click="emit('update:modelValue', false)">
        Close
      </BaseButton>
    </template>
  </BaseDialog>
</template>

<script setup lang="ts">
import { ref, watch } from 'vue'
import { useRouter } from 'vue-router'
import type { ActiveSession } from '@/types'
import { extractApiErrorMessage } from '@/services/api'
import { useAuthStore } from '@/stores/auth'
import { useBranchStore } from '@/stores/branch'
import { useCartStore } from '@/stores/cart'
import { useOrdersStore } from '@/stores/orders'
import { useToastStore } from '@/stores/toast'
import { formatDateTimePH } from '@/utils/format'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'

const props = defineProps<{
  modelValue: boolean
}>()

const emit = defineEmits<{
  (e: 'update:modelValue', value: boolean): void
}>()

const router = useRouter()
const authStore = useAuthStore()
const branchStore = useBranchStore()
const cartStore = useCartStore()
const ordersStore = useOrdersStore()
const toastStore = useToastStore()

const sessions = ref<ActiveSession[]>([])
const isLoadingSessions = ref(false)
const sessionsError = ref<string | null>(null)
const confirmLogoutAll = ref(false)
const isRevokingAll = ref(false)

const showPasswordForm = ref(false)
const currentPassword = ref('')
const newPassword = ref('')
const confirmPassword = ref('')
const passwordError = ref<string | null>(null)
const isSavingPassword = ref(false)

const formatSessionLabel = (session: ActiveSession): string => {
  const clean = (session.name || '').trim()
  if (!clean || clean === 'servio-api') return 'Browser / Station Session'
  return clean
}

const loadSessions = async () => {
  isLoadingSessions.value = true
  sessionsError.value = null
  try {
    sessions.value = await authStore.getSessions()
  } catch (err: unknown) {
    sessionsError.value = extractApiErrorMessage(err, 'Could not load active sessions.')
  } finally {
    isLoadingSessions.value = false
  }
}

watch(
  () => props.modelValue,
  (open) => {
    if (open) {
      confirmLogoutAll.value = false
      showPasswordForm.value = false
      currentPassword.value = ''
      newPassword.value = ''
      confirmPassword.value = ''
      passwordError.value = null
      void loadSessions()
    }
  },
)

const handleLogoutAll = async () => {
  isRevokingAll.value = true
  try {
    ordersStore.clearSessionData()
    cartStore.resetAll()
    authStore.loggingOut = true
    const res = await authStore.logoutAllDevices()
    if (res.ok) {
      emit('update:modelValue', false)
      toastStore.success('Signed out everywhere', `${res.revokedSessions} active session(s) signed out.`)
      await router.replace('/login')
    } else {
      authStore.loggingOut = false
      toastStore.error('Sign out failed', res.message)
    }
  } finally {
    isRevokingAll.value = false
  }
}

const handlePasswordSubmit = async () => {
  passwordError.value = null
  if (newPassword.value.length < 8 || !/[a-zA-Z]/.test(newPassword.value) || !/\d/.test(newPassword.value)) {
    passwordError.value = 'New password must be at least 8 characters and include letters and numbers.'
    return
  }
  if (newPassword.value !== confirmPassword.value) {
    passwordError.value = 'New password and confirmation do not match.'
    return
  }

  isSavingPassword.value = true
  try {
    const ok = await authStore.changePassword(
      newPassword.value,
      currentPassword.value,
      confirmPassword.value,
    )
    if (ok) {
      currentPassword.value = ''
      newPassword.value = ''
      confirmPassword.value = ''
      showPasswordForm.value = false
      toastStore.success('Password updated', 'Other signed-in sessions were cleared automatically.')
      void loadSessions()
    } else {
      passwordError.value = authStore.error ?? 'Could not update password.'
    }
  } finally {
    isSavingPassword.value = false
  }
}
</script>
