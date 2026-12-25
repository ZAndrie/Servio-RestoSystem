<template>
  <!-- Kitchen Display: Full-screen, NO sidebar, dark warm-espresso palette (>= 7:1 contrast, >= 20px text) -->
  <div class="min-h-[100dvh] bg-[var(--color-kds-bg)] text-[var(--color-kds-ink)] flex flex-col">
    <!-- Top Kitchen Status Bar -->
    <header class="px-[clamp(0.875rem,2vw,2rem)] py-3 sm:py-4 border-b border-[var(--color-kds-line)] flex flex-wrap items-center justify-between gap-3 safe-pt">
      <div class="flex items-center gap-3 min-w-0">
        <ServioLogo dark variant="icon" size="md" alt="Servio" />
        <div class="min-w-0">
          <div class="flex flex-wrap items-center gap-2">
            <h1 class="font-display text-lg sm:text-xl font-bold text-[var(--color-kds-ink)]">
              Kitchen Board
            </h1>
            <select
              v-if="branchStore.canSwitchBranches && branchStore.hasMultipleBranches"
              id="kds-branch-select"
              :value="String(branchStore.selectedScope)"
              aria-label="Filter kitchen branch"
              class="min-h-[30px] px-2.5 py-0.5 rounded-[var(--radius-input)] bg-[var(--color-kds-surface)] border border-[var(--color-kds-line)] text-xs font-semibold text-[var(--color-kds-ink)] focus:border-[var(--color-kds-honey)] focus:outline-none cursor-pointer"
              @change="onBranchChange"
            >
              <option value="all">All Branches</option>
              <option v-for="b in branchStore.branches" :key="b.id" :value="String(b.id)">
                {{ b.name }} ({{ b.code }})
              </option>
            </select>
            <span
              v-else
              class="inline-flex items-center gap-1.5 px-2.5 py-0.5 rounded-[var(--radius-input)] bg-[var(--color-kds-surface)] border border-[var(--color-kds-line)] text-xs font-semibold text-[var(--color-kds-muted)]"
            >
              <span class="w-1.5 h-1.5 rounded-full bg-[var(--color-kds-leaf)]" aria-hidden="true" />
              {{ branchStore.activeBranchLabel }}
            </span>
          </div>
          <p class="text-xs sm:text-sm text-[var(--color-kds-muted)] tabular-nums">
            {{ lastSyncedText }}
          </p>
        </div>
      </div>

      <!-- Ticket Counts + Staff Actions -->
      <div class="flex flex-wrap items-center gap-2 sm:gap-3">
        <div class="flex items-center gap-1.5 sm:gap-2 text-xs sm:text-sm font-bold tabular-nums">
          <span class="px-2.5 sm:px-3.5 py-1.5 sm:py-2 rounded-[var(--radius-input)] bg-[var(--color-kds-honey)]/15 text-[var(--color-kds-honey)] border border-[var(--color-kds-honey)]/35">
            {{ ordersStore.kdsPendingOrders.length }} New
          </span>
          <span class="px-2.5 sm:px-3.5 py-1.5 sm:py-2 rounded-[var(--radius-input)] bg-[var(--color-kds-pot)]/15 text-[var(--color-kds-pot)] border border-[var(--color-kds-pot)]/35">
            {{ ordersStore.kdsPreparingOrders.length }} Cooking
          </span>
          <span class="px-2.5 sm:px-3.5 py-1.5 sm:py-2 rounded-[var(--radius-input)] bg-[var(--color-kds-leaf)]/15 text-[var(--color-kds-leaf)] border border-[var(--color-kds-leaf)]/35">
            {{ ordersStore.kdsReadyOrders.length }} Ready
          </span>
        </div>

        <button
          type="button"
          class="min-h-[42px] sm:min-h-[48px] px-3 sm:px-4 rounded-[var(--radius-input)] bg-[var(--color-kds-surface)] hover:bg-[var(--color-kds-surface-hover)] border border-[var(--color-kds-line)] text-[var(--color-kds-ink)] text-sm sm:text-base font-medium inline-flex items-center gap-2 transition-ui cursor-pointer disabled:opacity-60"
          :disabled="isManualRefreshing"
          title="Refresh kitchen tickets"
          @click="refreshBoard"
        >
          <BaseIcon name="refresh" :size="18" :class="isManualRefreshing ? 'animate-spin' : ''" />
          <span class="hidden sm:inline">Refresh</span>
        </button>

        <button
          type="button"
          class="min-h-[42px] sm:min-h-[48px] px-3 sm:px-4 rounded-[var(--radius-input)] bg-[var(--color-kds-surface)] hover:bg-[var(--color-kds-surface-hover)] border text-sm sm:text-base font-medium inline-flex items-center gap-2 transition-ui cursor-pointer"
          :class="
            soundMuted
              ? 'border-[var(--color-kds-line)] text-[var(--color-kds-muted)]'
              : 'border-[var(--color-kds-honey)]/45 text-[var(--color-kds-honey)]'
          "
          :aria-pressed="!soundMuted"
          :title="soundMuted ? 'Turn on order alert sound' : 'Mute order alert sound'"
          @click="toggleSound"
        >
          <BaseIcon :name="soundMuted ? 'volume-x' : 'volume-2'" :size="18" />
          <span class="hidden sm:inline">{{ soundMuted ? 'Muted' : 'Sound On' }}</span>
        </button>

        <button
          v-if="authStore.isAdmin"
          type="button"
          class="min-h-[42px] sm:min-h-[48px] px-3 sm:px-4 rounded-[var(--radius-input)] bg-[var(--color-kds-surface)] hover:bg-[var(--color-kds-surface-hover)] border border-[var(--color-kds-line)] text-[var(--color-kds-ink)] text-sm sm:text-base font-medium inline-flex items-center gap-2 transition-ui cursor-pointer"
          @click="router.push('/admin/dashboard')"
        >
          <BaseIcon name="arrow-left" :size="18" />
          <span>Dashboard</span>
        </button>

        <button
          type="button"
          class="min-h-[42px] sm:min-h-[48px] px-3 sm:px-4 rounded-[var(--radius-input)] bg-[var(--color-kds-surface)] hover:bg-[var(--color-kds-surface-hover)] border border-[var(--color-kds-line)] text-[var(--color-kds-ink)] text-sm sm:text-base font-medium inline-flex items-center gap-2 transition-ui cursor-pointer"
          @click="handleLogout"
        >
          <BaseIcon name="logout" :size="18" />
          <span>Sign out</span>
        </button>
      </div>
    </header>

    <!-- Main Preparation Board (Fluid Columns Across Tablets to Wall KDS Displays) -->
    <main class="flex-1 w-full max-w-[1840px] mx-auto px-[clamp(0.875rem,2vw,2rem)] py-[clamp(0.75rem,2dvh,1.5rem)] safe-pb flex flex-col gap-5">
      <!-- Error State -->
      <div
        v-if="ordersStore.error"
        role="alert"
        class="rounded-[var(--radius-card)] bg-[var(--color-kds-surface)] border border-[var(--color-kds-berry)] p-6 flex items-center justify-between gap-4"
      >
        <p class="text-lg text-[var(--color-kds-berry)] font-semibold">
          {{ ordersStore.error }}
        </p>
        <BaseButton variant="kds-primary" size="lg" @click="refreshBoard">
          Reconnect
        </BaseButton>
      </div>

      <!-- All-Day Dish Prep Totals (shown whenever active tickets need cooking) -->
      <section
        v-if="allDayDishTotals.length > 0"
        aria-label="Active dish totals"
        class="rounded-[var(--radius-card)] bg-[var(--color-kds-surface)] border border-[var(--color-kds-line)] px-4 py-3 flex flex-wrap items-center gap-2.5"
      >
        <span class="label-tracked text-[var(--color-kds-muted)] mr-1 shrink-0">
          All-day prep:
        </span>
        <div
          v-for="item in allDayDishTotals"
          :key="item.name"
          class="inline-flex items-center gap-2 px-3 py-1 rounded-[var(--radius-input)] bg-[var(--color-kds-bg)] border border-[var(--color-kds-line)] text-sm font-semibold tabular-nums"
        >
          <span class="text-[var(--color-kds-honey)] font-bold">{{ item.totalQty }}×</span>
          <span class="text-[var(--color-kds-ink)]">{{ item.name }}</span>
        </div>
      </section>

      <div class="flex-1 grid grid-cols-1 lg:grid-cols-2 gap-6 items-stretch">
        <!-- Column 1: Incoming Pending Tickets -->
        <section aria-labelledby="kds-pending-heading" class="flex flex-col gap-4 h-full">
          <div class="flex items-center justify-between px-1">
            <h2
              id="kds-pending-heading"
              class="font-display text-xl font-bold text-[var(--color-kds-honey)] flex items-center gap-2.5"
            >
              <BaseIcon name="clock" :size="22" />
              <span>New Orders</span>
            </h2>
            <span class="text-base font-bold text-[var(--color-kds-muted)] tabular-nums">
              {{ ordersStore.kdsPendingOrders.length }}
            </span>
          </div>

          <div
            v-if="ordersStore.kdsPendingOrders.length === 0"
            class="flex-1 min-h-[260px] rounded-[var(--radius-card)] bg-[var(--color-kds-surface)] border border-[var(--color-kds-line)] px-6 py-12 flex flex-col items-center justify-center text-center"
          >
            <span class="w-12 h-12 rounded-2xl bg-[var(--color-kds-honey)]/12 border border-[var(--color-kds-honey)]/25 text-[var(--color-kds-honey)] flex items-center justify-center mb-4">
              <BaseIcon name="clock" :size="22" />
            </span>
            <p class="font-display text-xl font-semibold text-[var(--color-kds-ink)]">
              Nothing cooking yet
            </p>
            <p class="mt-1.5 max-w-sm text-base text-[var(--color-kds-muted)]">
              New dining room and takeout tickets will land here automatically.
            </p>
          </div>

          <div v-else class="grid grid-cols-1 2xl:grid-cols-2 gap-4 items-start">
            <OrderCard
              v-for="order in ordersStore.kdsPendingOrders"
              :key="order.id"
              :order="order"
              :highlight="newlyArrivedIds.has(order.id)"
              kds
            >
              <template #actions>
                <BaseButton
                  variant="kds-primary"
                  size="lg"
                  icon="cooking"
                  custom-class="w-full"
                  @click="ordersStore.updateStatus(order.id, 'preparing')"
                >
                  Start cooking
                </BaseButton>
              </template>
            </OrderCard>
          </div>
        </section>

        <!-- Column 2: Preparing on the Stove -->
        <section aria-labelledby="kds-preparing-heading" class="flex flex-col gap-4 h-full">
          <div class="flex items-center justify-between px-1">
            <h2
              id="kds-preparing-heading"
              class="font-display text-xl font-bold text-[var(--color-kds-pot)] flex items-center gap-2.5"
            >
              <BaseIcon name="cooking" :size="22" />
              <span>Cooking Now</span>
            </h2>
            <span class="text-base font-bold text-[var(--color-kds-muted)] tabular-nums">
              {{ ordersStore.kdsPreparingOrders.length }}
            </span>
          </div>

          <div
            v-if="ordersStore.kdsPreparingOrders.length === 0"
            class="flex-1 min-h-[260px] rounded-[var(--radius-card)] bg-[var(--color-kds-surface)] border border-[var(--color-kds-line)] px-6 py-12 flex flex-col items-center justify-center text-center"
          >
            <span class="w-12 h-12 rounded-2xl bg-[var(--color-kds-pot)]/12 border border-[var(--color-kds-pot)]/25 text-[var(--color-kds-pot)] flex items-center justify-center mb-4">
              <BaseIcon name="cooking" :size="22" />
            </span>
            <p class="font-display text-xl font-semibold text-[var(--color-kds-ink)]">
              All pans clear
            </p>
            <p class="mt-1.5 max-w-sm text-base text-[var(--color-kds-muted)]">
              Tap Start cooking on an incoming ticket to move it here.
            </p>
          </div>

          <div v-else class="grid grid-cols-1 2xl:grid-cols-2 gap-4 items-start">
            <OrderCard
              v-for="order in ordersStore.kdsPreparingOrders"
              :key="order.id"
              :order="order"
              kds
            >
              <template #actions>
                <BaseButton
                  variant="kds-ready"
                  size="lg"
                  icon="check"
                  custom-class="w-full"
                  @click="ordersStore.updateStatus(order.id, 'ready')"
                >
                  Ready to Serve
                </BaseButton>
              </template>
            </OrderCard>
          </div>
        </section>
      </div>

      <!-- Bottom Pass Shelf / Quiet Sync Footer -->
      <section
        v-if="ordersStore.kdsReadyOrders.length > 0"
        aria-label="Ready to serve"
        class="pt-4 border-t border-[var(--color-kds-line)] space-y-3"
      >
        <h2 class="label-tracked text-[var(--color-kds-leaf)]">
          Ready to serve · waiting for Hostess / Counter
        </h2>
        <div class="flex flex-wrap gap-3">
          <div
            v-for="order in ordersStore.kdsReadyOrders"
            :key="order.id"
            class="px-4 py-3 rounded-[var(--radius-card)] bg-[var(--color-kds-surface)] border border-[var(--color-kds-leaf)]/50 flex items-center gap-3"
          >
            <span class="font-mono text-sm font-bold px-2 py-0.5 rounded-[6px] bg-[var(--color-kds-leaf)]/15 text-[var(--color-kds-leaf)]">
              {{ order.order_ref }}
            </span>
            <span class="font-display text-lg font-bold text-[var(--color-kds-leaf)] tabular-nums">
              {{ formatOrderTarget(order) }}
            </span>
            <span
              v-if="branchStore.hasMultipleBranches && branchStore.activeBranchId === null && order.branch?.code"
              class="font-mono text-[11px] font-semibold px-1.5 py-0.5 rounded-[5px] bg-[var(--color-kds-bg)] border border-[var(--color-kds-line)] text-[var(--color-kds-muted)]"
            >
              {{ order.branch.code }}
            </span>
            <span
              v-if="order.order_type === 'takeout'"
              class="px-2 py-0.5 rounded-[var(--radius-input)] bg-[var(--color-accent)]/20 text-[var(--color-kds-ink)] text-xs font-semibold"
            >
              Takeout
            </span>
            <span class="text-base text-[var(--color-kds-ink)]">
              {{ order.items.reduce((s, i) => s + i.quantity, 0) }} items
            </span>
            <span class="text-sm font-mono tabular-nums text-[var(--color-kds-muted)]">
              · {{ formatElapsedClock(order.paid_at || order.created_at, now) }}
            </span>
          </div>
        </div>
      </section>

      <footer
        v-else
        class="pt-3 border-t border-[var(--color-kds-line)] flex flex-wrap items-center justify-between gap-2 text-xs sm:text-sm text-[var(--color-kds-muted)]"
      >
        <span class="inline-flex items-center gap-2">
          <span class="w-2 h-2 rounded-full bg-[var(--color-kds-leaf)]/70" aria-hidden="true" />
          Ready at pass: 0 waiting for Hostess / Counter
        </span>
        <span class="tabular-nums">
          Auto-sync every 3.5s · {{ branchStore.activeBranchLabel }}
        </span>
      </footer>
    </main>
  </div>
</template>

<script setup lang="ts">
import { computed, ref, watch, onMounted, onUnmounted } from 'vue'
import { useRouter } from 'vue-router'
import { useOrdersStore } from '@/stores/orders'
import { useAuthStore } from '@/stores/auth'
import { useBranchStore } from '@/stores/branch'
import { useTicker } from '@/composables/useTicker'
import { formatElapsedClock, formatOrderTarget, formatTimePH } from '@/utils/format'
import OrderCard from '@/components/OrderCard.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import ServioLogo from '@/components/icons/ServioLogo.vue'

const SOUND_MUTE_KEY = 'servio_kds_sound_muted'

const router = useRouter()
const ordersStore = useOrdersStore()
const authStore = useAuthStore()
const branchStore = useBranchStore()
const { now, start: startTicker, stop: stopTicker } = useTicker()

const isManualRefreshing = ref(false)
const soundMuted = ref(
  typeof window !== 'undefined' && window.localStorage.getItem(SOUND_MUTE_KEY) === '1',
)
const feedInitialized = ref(false)
const knownPendingIds = new Set<number>()
const newlyArrivedIds = ref<Set<number>>(new Set())
const highlightTimers = new Map<number, number>()
let audioCtx: AudioContext | null = null

const getAudioContext = (): AudioContext | null => {
  if (typeof window === 'undefined') return null
  const Ctor =
    window.AudioContext ||
    (window as unknown as { webkitAudioContext?: typeof AudioContext }).webkitAudioContext
  if (!Ctor) return null
  if (!audioCtx || audioCtx.state === 'closed') {
    audioCtx = new Ctor()
  }
  return audioCtx
}

const unlockAudio = () => {
  try {
    const ctx = getAudioContext()
    if (ctx && ctx.state === 'suspended') {
      void ctx.resume()
    }
  } catch {
    // Ignore audio context restriction errors
  }
}

const playOrderChime = () => {
  if (soundMuted.value) return
  try {
    const ctx = getAudioContext()
    if (!ctx) return
    if (ctx.state === 'suspended') {
      void ctx.resume()
    }

    const startAt = ctx.currentTime
    const notes = [523.25, 659.25] // C5 -> E5 gentle kitchen bell
    notes.forEach((freq, idx) => {
      const osc = ctx.createOscillator()
      const gain = ctx.createGain()
      const t = startAt + idx * 0.14
      osc.type = 'sine'
      osc.frequency.setValueAtTime(freq, t)
      gain.gain.setValueAtTime(0.0001, t)
      gain.gain.exponentialRampToValueAtTime(0.16, t + 0.02)
      gain.gain.exponentialRampToValueAtTime(0.0001, t + 0.24)
      osc.connect(gain)
      gain.connect(ctx.destination)
      osc.start(t)
      osc.stop(t + 0.26)
    })
  } catch {
    // Gracefully skip audio if blocked by browser autoplay policy
  }
}

const toggleSound = () => {
  soundMuted.value = !soundMuted.value
  if (typeof window !== 'undefined') {
    window.localStorage.setItem(SOUND_MUTE_KEY, soundMuted.value ? '1' : '0')
  }
  if (!soundMuted.value) {
    unlockAudio()
    playOrderChime()
  }
}

const markNewlyArrived = (orderId: number) => {
  const next = new Set(newlyArrivedIds.value)
  next.add(orderId)
  newlyArrivedIds.value = next

  const existingTimer = highlightTimers.get(orderId)
  if (existingTimer !== undefined) {
    window.clearTimeout(existingTimer)
  }
  const timer = window.setTimeout(() => {
    const updated = new Set(newlyArrivedIds.value)
    updated.delete(orderId)
    newlyArrivedIds.value = updated
    highlightTimers.delete(orderId)
  }, 8000)
  highlightTimers.set(orderId, timer)
}

watch(
  () => ordersStore.kdsPendingOrders.map((o) => o.id),
  (pendingIds) => {
    if (!feedInitialized.value) {
      pendingIds.forEach((id) => knownPendingIds.add(id))
      return
    }

    let arrivedCount = 0
    for (const id of pendingIds) {
      if (!knownPendingIds.has(id)) {
        knownPendingIds.add(id)
        markNewlyArrived(id)
        arrivedCount += 1
      }
    }

    if (arrivedCount > 0) {
      playOrderChime()
    }
  },
  { immediate: true },
)

watch(
  () => branchStore.scopeVersion,
  async () => {
    feedInitialized.value = false
    knownPendingIds.clear()
    await ordersStore.fetchOrders(false, 'active')
    ordersStore.kdsPendingOrders.forEach((o) => knownPendingIds.add(o.id))
    feedInitialized.value = true
  },
)

onMounted(async () => {
  startTicker()
  if (typeof window !== 'undefined') {
    window.addEventListener('pointerdown', unlockAudio, { once: true })
    window.addEventListener('keydown', unlockAudio, { once: true })
  }
  if (!branchStore.isLoaded && branchStore.branches.length === 0) {
    void branchStore.fetchBranches()
  }
  await ordersStore.fetchOrders(ordersStore.orders.length > 0, 'active')
  ordersStore.kdsPendingOrders.forEach((o) => knownPendingIds.add(o.id))
  feedInitialized.value = true
  ordersStore.startPolling(3500, 'active')
})

onUnmounted(() => {
  stopTicker()
  ordersStore.stopPolling()
  if (typeof window !== 'undefined') {
    window.removeEventListener('pointerdown', unlockAudio)
    window.removeEventListener('keydown', unlockAudio)
  }
  highlightTimers.forEach((timer) => window.clearTimeout(timer))
  highlightTimers.clear()
  if (audioCtx && audioCtx.state !== 'closed') {
    void audioCtx.close().catch(() => {})
    audioCtx = null
  }
})

const allDayDishTotals = computed(() => {
  const counts = new Map<string, { name: string; totalQty: number }>()
  for (const order of [...ordersStore.kdsPendingOrders, ...ordersStore.kdsPreparingOrders]) {
    for (const item of order.items) {
      const existing = counts.get(item.name)
      if (existing) {
        existing.totalQty += item.quantity
      } else {
        counts.set(item.name, { name: item.name, totalQty: item.quantity })
      }
    }
  }
  return Array.from(counts.values()).sort((a, b) => b.totalQty - a.totalQty || a.name.localeCompare(b.name))
})

const onBranchChange = (event: Event) => {
  const raw = (event.target as HTMLSelectElement).value
  void branchStore.setBranchScope(raw === 'all' ? 'all' : Number(raw))
}

const refreshBoard = async () => {
  if (isManualRefreshing.value) return
  isManualRefreshing.value = true
  try {
    await ordersStore.fetchOrders(false, 'active')
  } finally {
    isManualRefreshing.value = false
  }
}

const lastSyncedText = computed(() =>
  ordersStore.lastPolledAt ? `Updated ${formatTimePH(ordersStore.lastPolledAt)}` : 'Updating...',
)

const handleLogout = async () => {
  ordersStore.clearSessionData()
  authStore.loggingOut = true
  try {
    await router.replace('/login')
  } finally {
    void authStore.logout()
  }
}
</script>
