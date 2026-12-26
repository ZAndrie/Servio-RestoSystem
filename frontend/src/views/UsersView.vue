<template>
  <main class="servio-page servio-stack">
    <!-- Compact Architectural Header -->
    <header class="border-b border-[var(--color-line)] pb-3.5 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
      <div class="min-w-0">
        <h1 class="servio-page-title text-[var(--color-ink)]">
          Staff &amp; Access
        </h1>
        <p class="text-sm text-[var(--color-muted)]">
          {{ authStore.isSuperAdmin ? 'Create Manager and staff accounts, update roles, or turn off inactive accounts.' : 'Create and manage Hostess, Cashier, and Kitchen accounts. Only the Store Owner can create or manage Manager accounts.' }}
        </p>
      </div>

      <BaseButton
        v-if="authStore.isAdmin"
        variant="primary"
        size="sm"
        icon="plus"
        @click="openAddModal"
      >
        {{ authStore.isSuperAdmin ? 'Add Account' : 'Add Staff' }}
      </BaseButton>
    </header>

    <!-- Waiting for Approval Queue Banner -->
    <section
      v-if="!isLoading && pendingStaffList.length > 0"
      aria-label="Staff waiting for approval"
      class="rounded-[var(--radius-card)] bg-[var(--color-honey-bg)] border border-[var(--color-honey)]/45 p-4 sm:p-5 space-y-3"
    >
      <div class="flex flex-wrap items-center justify-between gap-2">
        <div class="flex items-center gap-2.5">
          <span class="w-8 h-8 rounded-[8px] bg-[var(--color-surface)] border border-[var(--color-honey)]/45 text-[var(--color-honey-ink)] inline-flex items-center justify-center shrink-0">
            <BaseIcon name="users" :size="16" />
          </span>
          <div>
            <h2 class="text-sm sm:text-base font-bold text-[var(--color-ink)]">
              Waiting for approval ({{ pendingStaffList.length }})
            </h2>
            <p class="text-xs sm:text-sm text-[var(--color-muted)]">
              Verify each person below before turning on shift access.
            </p>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        <div
          v-for="applicant in pendingStaffList"
          :key="`pend-${applicant.id}`"
          class="rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] px-3.5 py-2.5 flex items-center justify-between gap-3"
        >
          <div class="min-w-0">
            <p class="text-sm font-semibold text-[var(--color-ink)] truncate">
              {{ applicant.name }}
            </p>
            <p class="text-xs text-[var(--color-muted)] truncate">
              {{ formatUserRoleLabel(applicant) }} · {{ maskEmail(applicant.email) }}
            </p>
          </div>
          <BaseButton
            variant="primary"
            size="sm"
            icon="check"
            @click="handleToggleActive(applicant)"
          >
            Approve
          </BaseButton>
        </div>
      </div>
    </section>

    <!-- Role & Status Filter Strip -->
    <div
      v-if="!isLoading && !loadError"
      class="flex items-center gap-1.5 overflow-x-auto pb-1"
      role="group"
      aria-label="Filter staff accounts"
    >
      <button
        v-for="tab in filterTabs"
        :key="tab.value"
        type="button"
        :aria-pressed="staffFilter === tab.value"
        class="min-h-[40px] px-3.5 rounded-[var(--radius-input)] text-xs sm:text-sm font-semibold transition-ui inline-flex items-center gap-2 whitespace-nowrap cursor-pointer shrink-0 border"
        :class="
          staffFilter === tab.value
            ? 'bg-[var(--color-ink)] text-[var(--color-surface)] border-[var(--color-ink)]'
            : 'bg-[var(--color-surface)] text-[var(--color-ink)] border-[var(--color-line)] hover:border-[var(--color-line-strong)]'
        "
        @click="staffFilter = tab.value"
      >
        <span>{{ tab.label }}</span>
        <span
          class="text-xs tabular-nums px-1.5 py-0.5 rounded-[6px]"
          :class="
            staffFilter === tab.value
              ? 'bg-[var(--color-surface)]/20 text-[var(--color-surface)]'
              : 'bg-[var(--color-surface-alt)] text-[var(--color-muted)]'
          "
        >
          {{ tab.count }}
        </span>
      </button>
    </div>

    <!-- Loading State -->
    <div
      v-if="isLoading && staffList.length === 0"
      class="h-64 rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)]"
    />

    <!-- Error State -->
    <div
      v-else-if="loadError"
      role="alert"
      class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-berry)]/40 p-6 text-center space-y-3"
    >
      <p class="text-base font-semibold text-[var(--color-berry-ink)]">
        {{ loadError }}
      </p>
      <BaseButton variant="primary" size="md" @click="fetchStaff">
        Try again
      </BaseButton>
    </div>

    <!-- Staff Directory (Stacked list on phones, Table on tablet/desktop) -->
    <section
      v-else
      class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] overflow-hidden"
    >
      <!-- Mobile (< 768px) stacked cards — zero horizontal table scrolling -->
      <ul class="md:hidden divide-y divide-[var(--color-line)]">
        <li
          v-for="staff in filteredStaffList"
          :key="`mob-${staff.id}`"
          class="p-4 space-y-3"
          :class="!staff.is_active ? 'bg-[var(--color-surface-alt)]/50 opacity-75' : ''"
        >
          <div class="flex items-start justify-between gap-2">
            <div class="min-w-0">
              <p class="font-semibold text-base text-[var(--color-ink)]">{{ staff.name }}</p>
              <div class="flex items-center gap-2 mt-0.5 flex-wrap">
                <span class="text-sm text-[var(--color-muted)] break-all">
                  {{ revealedUserIds[staff.id] ? staff.email : maskEmail(staff.email) }}
                </span>
                <button
                  type="button"
                  class="inline-flex items-center gap-1 h-7 touch-extend-44 px-2.5 rounded-full bg-[var(--color-bg)] border border-[var(--color-line)] hover:border-[var(--color-line-strong)] hover:bg-[var(--color-surface-alt)] text-xs font-medium text-[var(--color-muted)] hover:text-[var(--color-ink)] whitespace-nowrap shrink-0 transition-all duration-150 cursor-pointer"
                  :aria-pressed="Boolean(revealedUserIds[staff.id])"
                  :aria-label="revealedUserIds[staff.id] ? `Hide email for ${staff.name}` : `Show email for ${staff.name}`"
                  @click="toggleRevealEmail(staff.id)"
                >
                  <BaseIcon :name="revealedUserIds[staff.id] ? 'eye-off' : 'eye'" :size="13" />
                  <span>{{ revealedUserIds[staff.id] ? 'Hide' : 'Show' }}</span>
                </button>
              </div>
            </div>
            <div class="flex flex-wrap items-center gap-1.5 shrink-0">
              <span
                class="inline-flex items-center px-2.5 py-1 rounded-[var(--radius-input)] text-sm font-medium border"
                :class="staff.is_owner ? 'bg-[var(--color-accent-subtle)] text-[var(--color-accent)] border-[var(--color-accent)]/30 font-semibold' : 'bg-[var(--color-surface-alt)] text-[var(--color-ink)] border-[var(--color-line)]'"
              >
                {{ formatUserRoleLabel(staff) }}
              </span>
              <span
                v-if="branchStore.hasMultipleBranches"
                class="inline-flex items-center px-2 py-1 rounded-[var(--radius-input)] text-xs font-medium bg-[var(--color-bg)] border border-[var(--color-line)] text-[var(--color-muted)]"
              >
                {{ formatStaffBranchLabel(staff) }}
              </span>
            </div>
          </div>
          <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
            <BaseSwitch
              :model-value="staff.is_active"
              :label="staff.is_active ? 'Active' : 'Inactive'"
              :disabled="staff.id === authStore.user?.id || !canManageUser(staff)"
              @update:model-value="handleToggleActive(staff)"
            />
            <ActionMenu
              v-if="getStaffActions(staff).length > 0"
              :items="getStaffActions(staff)"
              :label="`Actions for ${staff.name}`"
              @select="handleStaffAction(staff, $event)"
            />
          </div>
        </li>
      </ul>

      <!-- Tablet / Desktop Table -->
      <div class="hidden md:block overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="border-b border-[var(--color-line)] bg-[var(--color-bg)]/60 text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
              <th class="py-3 px-5 font-semibold">Staff member</th>
              <th class="py-3 px-4 font-semibold">Sign-in email</th>
              <th class="py-3 px-4 font-semibold">Role</th>
              <th class="py-3 px-4 font-semibold">Status</th>
              <th class="py-3 px-5 font-semibold text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--color-line)]">
            <tr
              v-for="staff in filteredStaffList"
              :key="staff.id"
              class="transition-ui"
              :class="!staff.is_active ? 'bg-[var(--color-surface-alt)]/50 opacity-75' : 'hover:bg-[var(--color-bg)]/50'"
            >
              <td class="py-3.5 px-5 text-sm sm:text-[15px] font-semibold text-[var(--color-ink)]">
                {{ staff.name }}
              </td>
              <td class="py-3.5 px-4">
                <div class="flex items-center gap-2">
                  <span class="text-sm text-[var(--color-muted)] tabular-nums">
                    {{ revealedUserIds[staff.id] ? staff.email : maskEmail(staff.email) }}
                  </span>
                  <button
                    type="button"
                    class="inline-flex items-center gap-1 h-7 touch-extend-44 px-2.5 rounded-full bg-[var(--color-bg)] border border-[var(--color-line)] hover:border-[var(--color-line-strong)] hover:bg-[var(--color-surface-alt)] text-xs font-medium text-[var(--color-muted)] hover:text-[var(--color-ink)] whitespace-nowrap shrink-0 transition-all duration-150 cursor-pointer"
                    :aria-pressed="Boolean(revealedUserIds[staff.id])"
                    :aria-label="revealedUserIds[staff.id] ? `Hide email for ${staff.name}` : `Show email for ${staff.name}`"
                    @click="toggleRevealEmail(staff.id)"
                  >
                    <BaseIcon :name="revealedUserIds[staff.id] ? 'eye-off' : 'eye'" :size="13" />
                    <span>{{ revealedUserIds[staff.id] ? 'Hide' : 'Show' }}</span>
                  </button>
                </div>
              </td>
              <td class="py-3.5 px-4">
                <div class="flex flex-wrap items-center gap-1.5">
                  <span
                    class="inline-flex items-center px-2.5 py-0.5 rounded-[6px] text-xs sm:text-[13px] font-medium border whitespace-nowrap"
                    :class="staff.is_owner ? 'bg-[var(--color-accent-subtle)] text-[var(--color-accent)] border-[var(--color-accent)]/30 font-semibold' : 'bg-[var(--color-surface-alt)] text-[var(--color-ink)] border-[var(--color-line)]'"
                  >
                    {{ formatUserRoleLabel(staff) }}
                  </span>
                  <span
                    v-if="branchStore.hasMultipleBranches"
                    class="inline-flex items-center px-2 py-0.5 rounded-[6px] text-xs font-medium bg-[var(--color-bg)] border border-[var(--color-line)] text-[var(--color-muted)] whitespace-nowrap"
                  >
                    {{ formatStaffBranchLabel(staff) }}
                  </span>
                </div>
              </td>
              <td class="py-3.5 px-4 whitespace-nowrap">
                <BaseSwitch
                  :model-value="staff.is_active"
                  :label="staff.is_active ? 'Active' : 'Inactive'"
                  :disabled="staff.id === authStore.user?.id || !canManageUser(staff)"
                  @update:model-value="handleToggleActive(staff)"
                />
              </td>
              <td class="py-3.5 px-5 text-right whitespace-nowrap">
                <ActionMenu
                  v-if="getStaffActions(staff).length > 0"
                  :items="getStaffActions(staff)"
                  :label="`Actions for ${staff.name}`"
                  @select="handleStaffAction(staff, $event)"
                />
                <span v-else class="text-xs text-[var(--color-muted)]">—</span>
              </td>
            </tr>
            <tr v-if="filteredStaffList.length === 0">
              <td colspan="5" class="py-10 px-5 text-center text-sm text-[var(--color-muted)]">
                No staff accounts match this filter yet.
              </td>
            </tr>
          </tbody>
        </table>
      </div>

      <div v-if="filteredStaffList.length === 0" class="md:hidden py-10 px-4 text-center text-sm text-[var(--color-muted)]">
        No staff accounts match this filter yet.
      </div>
    </section>

    <!-- Register Staff Dialog -->
    <BaseDialog
      v-model="isAddModalOpen"
      title="Register staff member"
      subtitle="New accounts prompt for a password change on first sign-in."
    >
      <form id="staff-create-form" novalidate class="space-y-2.5" @submit.prevent="handleCreateUser">
        <div
          v-if="createErrors.server"
          role="alert"
          class="px-3.5 py-2 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/45 text-sm font-semibold text-[var(--color-berry-ink)]"
        >
          {{ createErrors.server }}
        </div>

        <div class="space-y-1">
          <label for="staff-name" class="block text-sm font-medium text-[var(--color-ink)]">
            Full name
          </label>
          <input
            id="staff-name"
            v-model="newStaff.name"
            type="text"
            required
            placeholder="e.g. Marco Villanueva"
            :aria-invalid="createErrors.name ? 'true' : undefined"
            :aria-describedby="createErrors.name ? 'staff-name-error' : undefined"
            class="w-full min-h-[40px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-base text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            :class="createErrors.name ? 'border-[var(--color-berry)]' : 'border-[var(--color-line)]'"
            @input="createErrors.name = ''; createErrors.server = ''"
          />
          <p
            v-if="createErrors.name"
            id="staff-name-error"
            role="alert"
            class="text-sm font-semibold text-[var(--color-berry-ink)]"
          >
            {{ createErrors.name }}
          </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1">
            <label for="staff-email" class="block text-sm font-medium text-[var(--color-ink)]">
              Email address
            </label>
            <input
              id="staff-email"
              v-model="newStaff.email"
              type="email"
              required
              autocomplete="off"
              placeholder="e.g. marco@yourrestaurant.com"
              :aria-invalid="createErrors.email ? 'true' : undefined"
              :aria-describedby="createErrors.email ? 'staff-email-error' : undefined"
              class="w-full min-h-[40px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-base text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              :class="createErrors.email ? 'border-[var(--color-berry)]' : 'border-[var(--color-line)]'"
              @input="createErrors.email = ''; createErrors.server = ''"
            />
            <p
              v-if="createErrors.email"
              id="staff-email-error"
              role="alert"
              class="text-sm font-semibold text-[var(--color-berry-ink)]"
            >
              {{ createErrors.email }}
            </p>
          </div>

          <div class="space-y-1">
            <label for="staff-role" class="block text-sm font-medium text-[var(--color-ink)]">
              Role
            </label>
            <BaseSelect
              id="staff-role"
              v-model="newStaff.role"
              :options="createRoleOptions"
              aria-label="Role"
            />
          </div>
        </div>

        <div v-if="branchStore.canSwitchBranches && branchStore.hasMultipleBranches" class="space-y-1">
          <label for="staff-branch" class="block text-sm font-medium text-[var(--color-ink)]">
            Assigned branch
          </label>
          <select
            id="staff-branch"
            v-model="newStaffBranchValue"
            aria-label="Assigned branch"
            class="w-full min-h-[40px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
          >
            <option v-if="newStaff.role === 'admin' && authStore.isSuperAdmin" value="all">
              All Branches (Multi-Store Manager)
            </option>
            <option v-for="b in branchStore.branches" :key="b.id" :value="String(b.id)">
              {{ b.name }} ({{ b.code }})
            </option>
          </select>
        </div>

        <div class="space-y-1.5">
          <div class="flex items-center justify-between gap-2">
            <span class="block text-sm font-medium text-[var(--color-ink)]">
              Temporary password
            </span>
            <button
              type="button"
              class="min-h-[30px] px-2.5 rounded-[var(--radius-input)] text-sm font-semibold text-[var(--color-accent)] hover:bg-[var(--color-accent-subtle)] transition-ui cursor-pointer"
              @click="fillGeneratedCreatePassword"
            >
              Generate strong password
            </button>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1">
              <label for="staff-pass" class="block text-xs font-medium text-[var(--color-muted)]">
                Enter password
              </label>
              <div class="flex items-center gap-1.5">
                <input
                  id="staff-pass"
                  v-model="newStaff.password"
                  :type="showCreatePassword ? 'text' : 'password'"
                  required
                  minlength="8"
                  autocomplete="new-password"
                  placeholder="8+ letters & numbers"
                  :aria-invalid="createErrors.password ? 'true' : undefined"
                  :aria-describedby="createErrors.password ? 'staff-pass-error' : undefined"
                  class="flex-1 min-w-0 min-h-[40px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-sm sm:text-base font-mono text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
                  :class="createErrors.password ? 'border-[var(--color-berry)]' : 'border-[var(--color-line)]'"
                  @input="createErrors.password = ''; if (newStaff.confirmPassword) createErrors.confirmPassword = ''; createErrors.server = ''"
                />
                <button
                  type="button"
                  class="inline-flex items-center justify-center w-10 min-h-[40px] rounded-[var(--radius-input)] border border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer shrink-0"
                  :aria-pressed="showCreatePassword"
                  :aria-label="showCreatePassword ? 'Hide password' : 'Show password'"
                  :title="showCreatePassword ? 'Hide password' : 'Show password'"
                  @click="showCreatePassword = !showCreatePassword"
                >
                  <BaseIcon :name="showCreatePassword ? 'eye-off' : 'eye'" :size="18" />
                </button>
              </div>
              <p
                v-if="createErrors.password"
                id="staff-pass-error"
                role="alert"
                class="text-xs font-semibold text-[var(--color-berry-ink)]"
              >
                {{ createErrors.password }}
              </p>
            </div>

            <div class="space-y-1">
              <label for="staff-pass-confirm" class="block text-xs font-medium text-[var(--color-muted)]">
                Confirm password
              </label>
              <div class="flex items-center gap-1.5">
                <input
                  id="staff-pass-confirm"
                  v-model="newStaff.confirmPassword"
                  :type="showCreateConfirmPassword ? 'text' : 'password'"
                  required
                  minlength="8"
                  autocomplete="new-password"
                  placeholder="Re-enter password"
                  :aria-invalid="createErrors.confirmPassword ? 'true' : undefined"
                  :aria-describedby="createErrors.confirmPassword ? 'staff-pass-confirm-error' : undefined"
                  class="flex-1 min-w-0 min-h-[40px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-sm sm:text-base font-mono text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
                  :class="createErrors.confirmPassword ? 'border-[var(--color-berry)]' : 'border-[var(--color-line)]'"
                  @input="createErrors.confirmPassword = ''; createErrors.server = ''"
                />
                <button
                  type="button"
                  class="inline-flex items-center justify-center w-10 min-h-[40px] rounded-[var(--radius-input)] border border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer shrink-0"
                  :aria-pressed="showCreateConfirmPassword"
                  :aria-label="showCreateConfirmPassword ? 'Hide confirm password' : 'Show confirm password'"
                  :title="showCreateConfirmPassword ? 'Hide confirm password' : 'Show confirm password'"
                  @click="showCreateConfirmPassword = !showCreateConfirmPassword"
                >
                  <BaseIcon :name="showCreateConfirmPassword ? 'eye-off' : 'eye'" :size="18" />
                </button>
              </div>
              <p
                v-if="createErrors.confirmPassword"
                id="staff-pass-confirm-error"
                role="alert"
                class="text-xs font-semibold text-[var(--color-berry-ink)]"
              >
                {{ createErrors.confirmPassword }}
              </p>
            </div>
          </div>
        </div>
      </form>

      <template #footer>
        <BaseButton variant="ghost" size="md" @click="isAddModalOpen = false">
          Cancel
        </BaseButton>
        <BaseButton
          type="submit"
          form="staff-create-form"
          variant="primary"
          size="md"
          :loading="isSubmitting"
        >
          Create account
        </BaseButton>
      </template>
    </BaseDialog>

    <!-- Reset Password Dialog -->
    <BaseDialog
      :model-value="Boolean(resetTarget)"
      title="Reset staff password"
      :subtitle="resetTarget ? `Issue a temporary sign-in password for ${resetTarget.name}.` : ''"
      max-width="sm"
      @update:model-value="(open) => { if (!open) resetTarget = null }"
    >
      <form id="staff-reset-form" novalidate class="space-y-2.5" @submit.prevent="confirmResetPassword">
        <div
          v-if="resetErrors.server"
          role="alert"
          class="px-3.5 py-2.5 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/45 text-sm font-semibold text-[var(--color-berry-ink)]"
        >
          {{ resetErrors.server }}
        </div>

        <div class="space-y-1">
          <div class="flex items-center justify-between gap-2">
            <label for="temp-reset-pass" class="block text-sm font-medium text-[var(--color-ink)]">
              Temporary password
            </label>
            <button
              type="button"
              class="min-h-[30px] px-2.5 rounded-[var(--radius-input)] text-sm font-semibold text-[var(--color-accent)] hover:bg-[var(--color-accent-subtle)] transition-ui cursor-pointer"
              @click="fillGeneratedResetPassword"
            >
              Generate
            </button>
          </div>
          <div class="flex items-center gap-2">
            <input
              id="temp-reset-pass"
              v-model="resetPasswordValue"
              :type="showResetPassword ? 'text' : 'password'"
              required
              minlength="8"
              autocomplete="new-password"
              placeholder="8+ chars (letters & numbers)"
              :aria-invalid="resetErrors.password ? 'true' : undefined"
              :aria-describedby="resetErrors.password ? 'temp-reset-pass-error' : undefined"
              class="flex-1 min-w-0 min-h-[40px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-base font-mono text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              :class="resetErrors.password ? 'border-[var(--color-berry)]' : 'border-[var(--color-line)]'"
              @input="resetErrors.password = ''; if (resetConfirmPasswordValue) resetErrors.confirmPassword = ''; resetErrors.server = ''"
            />
            <button
              type="button"
              class="inline-flex items-center justify-center w-10 min-h-[40px] rounded-[var(--radius-input)] border border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer shrink-0"
              :aria-pressed="showResetPassword"
              :aria-label="showResetPassword ? 'Hide temporary password' : 'Show temporary password'"
              :title="showResetPassword ? 'Hide temporary password' : 'Show temporary password'"
              @click="showResetPassword = !showResetPassword"
            >
              <BaseIcon :name="showResetPassword ? 'eye-off' : 'eye'" :size="18" />
            </button>
          </div>
          <p
            v-if="resetErrors.password"
            id="temp-reset-pass-error"
            role="alert"
            class="text-xs font-semibold text-[var(--color-berry-ink)]"
          >
            {{ resetErrors.password }}
          </p>
        </div>

        <div class="space-y-1">
          <label for="temp-reset-pass-confirm" class="block text-sm font-medium text-[var(--color-ink)]">
            Confirm temporary password
          </label>
          <div class="flex items-center gap-2">
            <input
              id="temp-reset-pass-confirm"
              v-model="resetConfirmPasswordValue"
              :type="showResetConfirmPassword ? 'text' : 'password'"
              required
              minlength="8"
              autocomplete="new-password"
              placeholder="Re-enter temporary password"
              :aria-invalid="resetErrors.confirmPassword ? 'true' : undefined"
              :aria-describedby="resetErrors.confirmPassword ? 'temp-reset-pass-confirm-error' : undefined"
              class="flex-1 min-w-0 min-h-[40px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-base font-mono text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              :class="resetErrors.confirmPassword ? 'border-[var(--color-berry)]' : 'border-[var(--color-line)]'"
              @input="resetErrors.confirmPassword = ''; resetErrors.server = ''"
            />
            <button
              type="button"
              class="inline-flex items-center justify-center w-10 min-h-[40px] rounded-[var(--radius-input)] border border-[var(--color-line)] bg-[var(--color-surface)] text-[var(--color-muted)] hover:text-[var(--color-ink)] hover:bg-[var(--color-surface-alt)] transition-ui cursor-pointer shrink-0"
              :aria-pressed="showResetConfirmPassword"
              :aria-label="showResetConfirmPassword ? 'Hide confirm temporary password' : 'Show confirm temporary password'"
              :title="showResetConfirmPassword ? 'Hide confirm temporary password' : 'Show confirm temporary password'"
              @click="showResetConfirmPassword = !showResetConfirmPassword"
            >
              <BaseIcon :name="showResetConfirmPassword ? 'eye-off' : 'eye'" :size="18" />
            </button>
          </div>
          <p
            v-if="resetErrors.confirmPassword"
            id="temp-reset-pass-confirm-error"
            role="alert"
            class="text-xs font-semibold text-[var(--color-berry-ink)]"
          >
            {{ resetErrors.confirmPassword }}
          </p>
        </div>
      </form>

      <template #footer>
        <BaseButton variant="ghost" size="md" @click="resetTarget = null">
          Cancel
        </BaseButton>
        <BaseButton
          type="submit"
          form="staff-reset-form"
          variant="primary"
          size="md"
          :loading="isSubmitting"
        >
          Reset password
        </BaseButton>
      </template>
    </BaseDialog>

    <!-- Edit Staff Dialog -->
    <BaseDialog
      :model-value="Boolean(editTarget)"
      title="Edit staff member"
      :subtitle="editTarget ? `Update profile or role for ${editTarget.name}` : ''"
      max-width="md"
      @update:model-value="(open) => { if (!open) editTarget = null }"
    >
      <form id="staff-edit-form" novalidate class="space-y-2.5" @submit.prevent="handleUpdateUser">
        <div
          v-if="editErrors.server"
          role="alert"
          class="px-3.5 py-2 rounded-[var(--radius-input)] bg-[var(--color-berry-bg)] border border-[var(--color-berry)]/45 text-sm font-semibold text-[var(--color-berry-ink)]"
        >
          {{ editErrors.server }}
        </div>

        <div class="space-y-1">
          <label for="edit-staff-name" class="block text-sm font-medium text-[var(--color-ink)]">
            Full name
          </label>
          <input
            id="edit-staff-name"
            v-model="editForm.name"
            type="text"
            required
            class="w-full min-h-[40px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-base text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            @input="editErrors.name = ''; editErrors.server = ''"
          />
          <p v-if="editErrors.name" role="alert" class="text-sm font-semibold text-[var(--color-berry-ink)]">
            {{ editErrors.name }}
          </p>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1">
            <label for="edit-staff-email" class="block text-sm font-medium text-[var(--color-ink)]">
              Email address
            </label>
            <input
              id="edit-staff-email"
              v-model="editForm.email"
              type="email"
              required
              autocomplete="off"
              class="w-full min-h-[40px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-base text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              @input="editErrors.email = ''; editErrors.server = ''"
            />
            <p v-if="editErrors.email" role="alert" class="text-sm font-semibold text-[var(--color-berry-ink)]">
              {{ editErrors.email }}
            </p>
          </div>

          <div class="space-y-1">
            <label for="edit-staff-role" class="block text-sm font-medium text-[var(--color-ink)]">
              Role
            </label>
            <BaseSelect
              id="edit-staff-role"
              v-model="editForm.role"
              :options="editRoleOptions"
              :disabled="editTarget?.id === authStore.user?.id"
              aria-label="Staff role"
            />
            <p v-if="editTarget?.id === authStore.user?.id" class="text-xs text-[var(--color-muted)]">
              You cannot change your own admin role while signed in.
            </p>
          </div>
        </div>

        <div
          v-if="branchStore.canSwitchBranches && branchStore.hasMultipleBranches && !editTarget?.is_owner"
          class="space-y-1"
        >
          <label for="edit-staff-branch" class="block text-sm font-medium text-[var(--color-ink)]">
            Assigned branch
          </label>
          <select
            id="edit-staff-branch"
            v-model="editFormBranchValue"
            aria-label="Edit assigned branch"
            class="w-full min-h-[40px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
          >
            <option v-if="editForm.role === 'admin' && authStore.isSuperAdmin" value="all">
              All Branches (Multi-Store Manager)
            </option>
            <option v-for="b in branchStore.branches" :key="b.id" :value="String(b.id)">
              {{ b.name }} ({{ b.code }})
            </option>
          </select>
        </div>
      </form>

      <template #footer>
        <BaseButton variant="ghost" size="md" @click="editTarget = null">
          Cancel
        </BaseButton>
        <BaseButton
          type="submit"
          form="staff-edit-form"
          variant="primary"
          size="md"
          :loading="isSubmitting"
        >
          Save changes
        </BaseButton>
      </template>
    </BaseDialog>

    <!-- Delete Staff Confirmation Dialog -->
    <BaseDialog
      :model-value="Boolean(deleteTarget)"
      title="Delete staff account"
      :subtitle="deleteTarget ? `Remove ${deleteTarget.name} (${deleteTarget.email})?` : ''"
      max-width="sm"
      @update:model-value="(open) => { if (!open) deleteTarget = null }"
    >
      <p class="text-sm text-[var(--color-muted)] text-pretty">
        Only unused staff accounts with no recorded orders can be permanently deleted. If they have handled orders, turn their access switch off instead so sales records stay intact.
      </p>

      <template #footer>
        <BaseButton variant="ghost" size="md" @click="deleteTarget = null">
          Cancel
        </BaseButton>
        <BaseButton
          variant="danger"
          size="md"
          :loading="isSubmitting"
          @click="confirmDeleteUser"
        >
          Delete permanently
        </BaseButton>
      </template>
    </BaseDialog>
  </main>
</template>

<script setup lang="ts">
import { ref, reactive, computed, watch, onMounted } from 'vue'
import type { Role, User } from '@/types'
import { extractApiErrorMessage } from '@/services/api'
import { updatePendingCount, userService } from '@/services/userService'
import { useAuthStore } from '@/stores/auth'
import { useBranchStore } from '@/stores/branch'
import { useToastStore } from '@/stores/toast'
import { maskEmail } from '@/utils/format'
import ActionMenu from '@/components/base/ActionMenu.vue'
import type { ActionMenuItem } from '@/components/base/ActionMenu.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import BaseSelect from '@/components/base/BaseSelect.vue'
import type { SelectOption } from '@/components/base/BaseSelect.vue'
import BaseSwitch from '@/components/base/BaseSwitch.vue'

const authStore = useAuthStore()
const branchStore = useBranchStore()
const toastStore = useToastStore()

const getStaffActions = (staff: User): ActionMenuItem[] => {
  if (!canManageUser(staff)) return []
  const items: ActionMenuItem[] = [
    { key: 'edit', label: 'Edit account', icon: 'pencil' },
    { key: 'reset', label: 'Reset password', icon: 'key' },
  ]
  if (staff.id !== authStore.user?.id) {
    items.push({
      key: 'delete',
      label: 'Delete account',
      icon: 'trash',
      tone: 'danger',
      dividerBefore: true,
    })
  }
  return items
}

const handleStaffAction = (staff: User, key: string) => {
  if (key === 'edit') openEditModal(staff)
  else if (key === 'reset') openResetModal(staff)
  else if (key === 'delete') deleteTarget.value = staff
}

const roleOptions: SelectOption<Role>[] = [
  { label: 'Hostess', value: 'hostess' },
  { label: 'Cashier', value: 'cashier' },
  { label: 'Kitchen', value: 'kitchen' },
  { label: 'Manager', value: 'admin' },
]

const createRoleOptions = computed<SelectOption<Role>[]>(() => {
  if (authStore.isSuperAdmin) {
    return roleOptions
  }
  return roleOptions.filter((opt) => opt.value !== 'admin')
})

const editRoleOptions = computed<SelectOption<Role>[]>(() => {
  if (authStore.isSuperAdmin || editTarget.value?.role === 'admin') {
    return roleOptions
  }
  return roleOptions.filter((opt) => opt.value !== 'admin')
})

type StaffFilter = 'all' | 'pending' | 'active' | Role
const staffFilter = ref<StaffFilter>('all')

const staffList = ref<User[]>([])
const pendingStaffList = computed(() => staffList.value.filter((u) => !u.is_active))
const getRoleRank = (user: User): number => {
  if (user.role === 'admin' && user.is_owner) return 1
  if (user.role === 'admin') return 2
  if (user.role === 'cashier') return 3
  if (user.role === 'hostess') return 4
  if (user.role === 'kitchen') return 5
  return 6
}

const filterTabs = computed<{ label: string; value: StaffFilter; count: number }[]>(() => [
  { label: 'All Staff', value: 'all', count: staffList.value.length },
  { label: 'Pending Approval', value: 'pending', count: pendingStaffList.value.length },
  { label: 'Active', value: 'active', count: staffList.value.filter((u) => u.is_active).length },
  { label: 'Manager', value: 'admin', count: staffList.value.filter((u) => u.role === 'admin').length },
  { label: 'Cashier', value: 'cashier', count: staffList.value.filter((u) => u.role === 'cashier').length },
  { label: 'Hostess', value: 'hostess', count: staffList.value.filter((u) => u.role === 'hostess').length },
  { label: 'Kitchen', value: 'kitchen', count: staffList.value.filter((u) => u.role === 'kitchen').length },
])
const filteredStaffList = computed(() => {
  let list: User[]
  if (staffFilter.value === 'all') list = staffList.value
  else if (staffFilter.value === 'pending') list = pendingStaffList.value
  else if (staffFilter.value === 'active') list = staffList.value.filter((u) => u.is_active)
  else list = staffList.value.filter((u) => u.role === staffFilter.value)

  return [...list].sort((a, b) => getRoleRank(a) - getRoleRank(b))
})
const revealedUserIds = reactive<Record<number, boolean>>({})
const isLoading = ref(false)
const loadError = ref<string | null>(null)
const isSubmitting = ref(false)

const isAddModalOpen = ref(false)
const showCreatePassword = ref(false)
const showCreateConfirmPassword = ref(false)
const newStaff = reactive({
  name: '',
  email: '',
  role: 'hostess' as Role,
  password: '',
  confirmPassword: '',
})
const newStaffBranchValue = ref<string>('1')
const createErrors = reactive({
  name: '',
  email: '',
  password: '',
  confirmPassword: '',
  server: '',
})

const editTarget = ref<User | null>(null)
const editForm = reactive({
  name: '',
  email: '',
  role: 'hostess' as Role,
})
const editFormBranchValue = ref<string>('1')
const editErrors = reactive({
  name: '',
  email: '',
  server: '',
})

const deleteTarget = ref<User | null>(null)

const resetTarget = ref<User | null>(null)
const resetPasswordValue = ref('')
const resetConfirmPasswordValue = ref('')
const showResetPassword = ref(false)
const showResetConfirmPassword = ref(false)
const resetErrors = reactive({
  password: '',
  confirmPassword: '',
  server: '',
})

const generateTempPassword = (length = 12): string => {
  const upper = 'ABCDEFGHJKLMNPQRSTUVWXYZ'
  const lower = 'abcdefghijkmnopqrstuvwxyz'
  const digits = '23456789'
  const symbols = '!@#$%&*'
  const all = upper + lower + digits + symbols

  const pickRandom = (pool: string): string => {
    if (typeof window !== 'undefined' && window.crypto?.getRandomValues) {
      const buf = new Uint32Array(1)
      window.crypto.getRandomValues(buf)
      return pool[buf[0]! % pool.length]!
    }
    return pool[Math.floor(Math.random() * pool.length)]!
  }

  // Guarantee backend policy compliance (min 8 chars with letters + numbers)
  const chars = [pickRandom(upper), pickRandom(lower), pickRandom(digits), pickRandom(symbols)]
  while (chars.length < Math.max(8, length)) {
    chars.push(pickRandom(all))
  }

  for (let i = chars.length - 1; i > 0; i -= 1) {
    let j: number
    if (typeof window !== 'undefined' && window.crypto?.getRandomValues) {
      const buf = new Uint32Array(1)
      window.crypto.getRandomValues(buf)
      j = buf[0]! % (i + 1)
    } else {
      j = Math.floor(Math.random() * (i + 1))
    }
    ;[chars[i], chars[j]] = [chars[j]!, chars[i]!]
  }

  return chars.join('')
}

const openAddModal = () => {
  newStaff.name = ''
  newStaff.email = ''
  newStaff.role = 'hostess'
  newStaff.password = ''
  newStaff.confirmPassword = ''
  newStaffBranchValue.value = String(branchStore.writeBranchId)
  showCreatePassword.value = false
  showCreateConfirmPassword.value = false
  createErrors.name = ''
  createErrors.email = ''
  createErrors.password = ''
  createErrors.confirmPassword = ''
  createErrors.server = ''
  isAddModalOpen.value = true
}

const fillGeneratedCreatePassword = () => {
  const generated = generateTempPassword()
  newStaff.password = generated
  newStaff.confirmPassword = generated
  showCreatePassword.value = true
  showCreateConfirmPassword.value = true
  createErrors.password = ''
  createErrors.confirmPassword = ''
  createErrors.server = ''
}

const fillGeneratedResetPassword = () => {
  const generated = generateTempPassword()
  resetPasswordValue.value = generated
  resetConfirmPasswordValue.value = generated
  showResetPassword.value = true
  showResetConfirmPassword.value = true
  resetErrors.password = ''
  resetErrors.confirmPassword = ''
  resetErrors.server = ''
}

const fetchStaff = async () => {
  isLoading.value = true
  loadError.value = null
  try {
    staffList.value = await userService.getUsers()
  } catch (err: unknown) {
    loadError.value = extractApiErrorMessage(err, 'Unable to load staff accounts.')
  } finally {
    isLoading.value = false
  }
}

onMounted(() => {
  void branchStore.fetchBranches()
  void fetchStaff()
})

watch(
  () => branchStore.scopeVersion,
  () => {
    void fetchStaff()
  },
)

watch(
  () => newStaff.role,
  (nextRole) => {
    if (nextRole !== 'admin' && newStaffBranchValue.value === 'all') {
      newStaffBranchValue.value = String(branchStore.writeBranchId)
    }
  },
)

watch(
  () => editForm.role,
  (nextRole) => {
    if (nextRole !== 'admin' && editFormBranchValue.value === 'all') {
      editFormBranchValue.value = String(branchStore.writeBranchId)
    }
  },
)

const EMAIL_PATTERN = /^[^\s@]+@[^\s@]+\.[^\s@]+$/

const toggleRevealEmail = (id: number) => {
  revealedUserIds[id] = !revealedUserIds[id]
}

const formatRoleLabel = (role: Role): string => {
  if (role === 'admin') return 'Manager'
  if (role === 'kitchen') return 'Kitchen'
  if (role === 'cashier') return 'Cashier'
  return 'Hostess'
}

const formatUserRoleLabel = (user: User): string => {
  if (user.role === 'admin' && user.is_owner) return 'Store Owner'
  return formatRoleLabel(user.role)
}

const formatStaffBranchLabel = (staff: User): string => {
  if (staff.is_owner || (staff.role === 'admin' && staff.branch_id == null)) {
    return 'All Branches'
  }
  if (staff.branch?.name) {
    return staff.branch.code ? `${staff.branch.name} (${staff.branch.code})` : staff.branch.name
  }
  if (staff.branch_id != null) {
    const match = branchStore.branches.find((b) => b.id === staff.branch_id)
    return match ? `${match.name} (${match.code})` : `Branch #${staff.branch_id}`
  }
  return branchStore.defaultBranch?.name ?? 'Main Branch'
}

const canManageUser = (target: User): boolean => {
  if (authStore.isSuperAdmin) return true
  if (target.id === authStore.user?.id) return true
  if (target.is_owner || target.role === 'admin') return false
  return true
}

const handleToggleActive = async (staff: User) => {
  const prev = staff.is_active
  staff.is_active = !prev
  updatePendingCount(staffList.value)
  try {
    await userService.toggleActive(staff.id)
    updatePendingCount(staffList.value)
    toastStore.success(
      staff.name,
      staff.is_active ? 'Account approved and active.' : 'Account turned off. Past order records remain intact.',
    )
  } catch (err: unknown) {
    staff.is_active = prev
    updatePendingCount(staffList.value)
    toastStore.error('Update failed', extractApiErrorMessage(err, 'Restored previous account state.'))
  }
}

const validateTempPasswordPair = (
  password: string,
  confirmPassword: string,
): { passwordError: string; confirmError: string } => {
  const passwordError =
    password.length >= 8 && /[A-Za-z]/.test(password) && /\d/.test(password)
      ? ''
      : 'Temporary password must be at least 8 characters and include letters and numbers.'
  let confirmError = ''
  if (!confirmPassword) {
    confirmError = 'Please confirm the temporary password.'
  } else if (password !== confirmPassword) {
    confirmError = 'Passwords do not match.'
  }
  return { passwordError, confirmError }
}

const handleCreateUser = async () => {
  const cleanName = newStaff.name.trim()
  const cleanEmail = newStaff.email.trim().toLowerCase()
  const rawPassword = newStaff.password
  const rawConfirmPassword = newStaff.confirmPassword

  createErrors.name = cleanName ? '' : 'Please enter the staff member’s full name.'
  if (!cleanEmail) {
    createErrors.email = 'Please enter an email address.'
  } else if (!EMAIL_PATTERN.test(cleanEmail)) {
    createErrors.email = 'Please enter a valid email address.'
  } else {
    createErrors.email = ''
  }

  const { passwordError, confirmError } = validateTempPasswordPair(rawPassword, rawConfirmPassword)
  createErrors.password = passwordError
  createErrors.confirmPassword = confirmError
  createErrors.server = ''

  if (createErrors.name || createErrors.email || createErrors.password || createErrors.confirmPassword) {
    return
  }

  isSubmitting.value = true
  try {
    const branchPayload =
      branchStore.canSwitchBranches && branchStore.branches.length > 0
        ? newStaffBranchValue.value === 'all' && newStaff.role === 'admin' && authStore.isSuperAdmin
          ? null
          : Number(newStaffBranchValue.value) || branchStore.writeBranchId
        : undefined

    const created = await userService.createUser({
      name: cleanName,
      email: cleanEmail,
      role: newStaff.role,
      ...(branchPayload !== undefined ? { branch_id: branchPayload } : {}),
      password: rawPassword,
      password_confirmation: rawConfirmPassword,
    })
    staffList.value.unshift(created)
    toastStore.success('Staff added', `${created.name} can now sign in.`)
    newStaff.name = ''
    newStaff.email = ''
    newStaff.role = 'hostess'
    newStaff.password = ''
    newStaff.confirmPassword = ''
    showCreatePassword.value = false
    showCreateConfirmPassword.value = false
    isAddModalOpen.value = false
  } catch (err: unknown) {
    createErrors.server = extractApiErrorMessage(err, 'Could not create account. Please try again.')
  } finally {
    isSubmitting.value = false
  }
}

const openResetModal = (staff: User) => {
  resetTarget.value = staff
  resetPasswordValue.value = ''
  resetConfirmPasswordValue.value = ''
  showResetPassword.value = false
  showResetConfirmPassword.value = false
  resetErrors.password = ''
  resetErrors.confirmPassword = ''
  resetErrors.server = ''
}

const openEditModal = (staff: User) => {
  editTarget.value = staff
  editForm.name = staff.name
  editForm.email = staff.email
  editForm.role = staff.role
  editFormBranchValue.value =
    staff.branch_id != null
      ? String(staff.branch_id)
      : staff.role === 'admin'
        ? 'all'
        : String(branchStore.writeBranchId)
  editErrors.name = ''
  editErrors.email = ''
  editErrors.server = ''
}

const handleUpdateUser = async () => {
  if (!editTarget.value) return
  const cleanName = editForm.name.trim()
  const cleanEmail = editForm.email.trim().toLowerCase()
  editErrors.name = cleanName ? '' : 'Please enter the staff member’s full name.'
  if (!cleanEmail) {
    editErrors.email = 'Please enter an email address.'
  } else if (!EMAIL_PATTERN.test(cleanEmail)) {
    editErrors.email = 'Please enter a valid email address.'
  } else {
    editErrors.email = ''
  }
  editErrors.server = ''
  if (editErrors.name || editErrors.email) return

  isSubmitting.value = true
  try {
    const branchPayload =
      branchStore.canSwitchBranches && branchStore.branches.length > 0 && !editTarget.value.is_owner
        ? editFormBranchValue.value === 'all' && editForm.role === 'admin' && authStore.isSuperAdmin
          ? null
          : Number(editFormBranchValue.value) || branchStore.writeBranchId
        : undefined

    const updated = await userService.updateUser(editTarget.value.id, {
      name: cleanName,
      email: cleanEmail,
      role: editForm.role,
      ...(branchPayload !== undefined ? { branch_id: branchPayload } : {}),
    })
    const idx = staffList.value.findIndex((u) => u.id === updated.id)
    if (idx !== -1) {
      staffList.value[idx] = updated
    }
    if (authStore.user?.id === updated.id) {
      authStore.syncCurrentUserProfile(updated)
    }
    toastStore.success('Staff updated', `${updated.name} profile saved.`)
    editTarget.value = null
  } catch (err: unknown) {
    editErrors.server = extractApiErrorMessage(err, 'Could not update staff account.')
  } finally {
    isSubmitting.value = false
  }
}

const confirmDeleteUser = async () => {
  if (!deleteTarget.value) return
  const target = deleteTarget.value
  isSubmitting.value = true
  try {
    await userService.deleteUser(target.id)
    staffList.value = staffList.value.filter((u) => u.id !== target.id)
    updatePendingCount(staffList.value)
    toastStore.info('Staff account removed', `${target.name} was deleted.`)
    deleteTarget.value = null
  } catch (err: unknown) {
    toastStore.error(
      'Cannot delete staff account',
      extractApiErrorMessage(err, 'Deactivate this account instead to preserve past order records.'),
    )
    deleteTarget.value = null
  } finally {
    isSubmitting.value = false
  }
}

const confirmResetPassword = async () => {
  if (!resetTarget.value) return
  const rawPass = resetPasswordValue.value
  const rawConfirm = resetConfirmPasswordValue.value
  const { passwordError, confirmError } = validateTempPasswordPair(rawPass, rawConfirm)
  resetErrors.password = passwordError
  resetErrors.confirmPassword = confirmError
  resetErrors.server = ''

  if (resetErrors.password || resetErrors.confirmPassword) return

  isSubmitting.value = true
  try {
    await userService.resetPassword(resetTarget.value.id, rawPass, rawConfirm)
    toastStore.success('Password reset', `${resetTarget.value.name} will update it on next login.`)
    resetTarget.value = null
    resetPasswordValue.value = ''
    resetConfirmPasswordValue.value = ''
    showResetPassword.value = false
    showResetConfirmPassword.value = false
  } catch (err: unknown) {
    resetErrors.server = extractApiErrorMessage(err, 'Could not reset password. Please try again.')
  } finally {
    isSubmitting.value = false
  }
}
</script>
