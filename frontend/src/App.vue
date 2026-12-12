<template>
  <AppShell>
    <router-view />
  </AppShell>
  <BaseToast />
</template>

<script setup lang="ts">
import { onMounted } from 'vue'
import AppShell from '@/components/AppShell.vue'
import BaseToast from '@/components/base/BaseToast.vue'
import { useSettingsStore } from '@/stores/settings'

const settingsStore = useSettingsStore()

onMounted(() => {
  settingsStore.fetchSettings().catch(() => {})
})
</script>
