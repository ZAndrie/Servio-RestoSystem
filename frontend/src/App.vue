<template>
  <AppShell>
    <router-view />
  </AppShell>
  <BaseToast />
</template>

<script setup lang="ts">
import { onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import AppShell from '@/components/AppShell.vue'
import BaseToast from '@/components/base/BaseToast.vue'
import { useAuthStore } from '@/stores/auth'
import { useSettingsStore } from '@/stores/settings'

const router = useRouter()
const authStore = useAuthStore()
const settingsStore = useSettingsStore()

const syncWhenActive = () => {
  if (typeof document !== 'undefined' && document.visibilityState === 'hidden') return
  void settingsStore.refreshIfStale()

  if (!authStore.isAuthenticated && authStore.setupNeeded !== false) {
    void authStore.checkSetupStatus()
  }

  if (authStore.isAuthenticated && !authStore.sessionVerified && !authStore.loggingOut) {
    void authStore.verifySession().then((ok) => {
      if (!ok && router.currentRoute.value.meta.requiresAuth) {
        void router.replace('/login')
      }
    })
  }
}

onMounted(() => {
  settingsStore.fetchSettings(true).catch(() => {})
  if (!authStore.isAuthenticated && !authStore.setupChecked) {
    void authStore.checkSetupStatus()
  }
  if (typeof document !== 'undefined') {
    document.addEventListener('visibilitychange', syncWhenActive)
  }
  if (typeof window !== 'undefined') {
    window.addEventListener('online', syncWhenActive)
  }
})

onUnmounted(() => {
  if (typeof document !== 'undefined') {
    document.removeEventListener('visibilitychange', syncWhenActive)
  }
  if (typeof window !== 'undefined') {
    window.removeEventListener('online', syncWhenActive)
  }
})
</script>
