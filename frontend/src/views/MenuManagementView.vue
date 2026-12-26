<template>
  <main class="servio-page servio-stack">
    <!-- Unified Header & Underline Navigation -->
    <header class="border-b border-[var(--color-line)]">
      <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-3 pb-3">
        <div class="min-w-0">
          <h1 class="servio-page-title text-[var(--color-ink)]">
            Menu &amp; Promos
          </h1>
          <p class="text-sm text-[var(--color-muted)]">
            {{ menuStore.items.length }} dishes · {{ availableCount }} available<template v-if="lowStockCount > 0"> · {{ lowStockCount }} low stock</template>
          </p>
        </div>

        <div class="flex flex-wrap items-center gap-2 shrink-0">
          <template v-if="activeTab === 'menu'">
            <BaseButton
              v-if="trackedOpeningCount > 0"
              variant="outline"
              size="sm"
              icon="refresh"
              :loading="isResettingStock"
              @click="handleResetDailyStock"
            >
              Reset Opening Stock
            </BaseButton>
            <BaseButton variant="outline" size="sm" @click="openCategoriesModal">
              Categories ({{ menuStore.categories.length }})
            </BaseButton>
            <BaseButton variant="primary" size="sm" icon="plus" @click="openEditor()">
              Add Dish
            </BaseButton>
          </template>
          <template v-else>
            <BaseButton variant="primary" size="sm" icon="plus" @click="openPromoModal()">
              Add Promo
            </BaseButton>
          </template>
        </div>
      </div>

      <!-- Underline Workspace Tabs -->
      <nav aria-label="Menu workspace sections" class="-mb-px flex items-center gap-6" role="tablist">
        <button
          type="button"
          role="tab"
          :aria-selected="activeTab === 'menu'"
          class="py-2.5 text-sm font-semibold border-b-2 transition-ui cursor-pointer inline-flex items-center gap-2"
          :class="
            activeTab === 'menu'
              ? 'border-[var(--color-accent)] text-[var(--color-ink)]'
              : 'border-transparent text-[var(--color-muted)] hover:text-[var(--color-ink)]'
          "
          @click="activeTab = 'menu'"
        >
          <span>Dishes &amp; Stock</span>
          <span class="text-xs tabular-nums px-1.5 py-0.5 rounded bg-[var(--color-surface-alt)] text-[var(--color-muted)]">
            {{ menuStore.items.length }}
          </span>
        </button>

        <button
          type="button"
          role="tab"
          :aria-selected="activeTab === 'promos'"
          class="py-2.5 text-sm font-semibold border-b-2 transition-ui cursor-pointer inline-flex items-center gap-2"
          :class="
            activeTab === 'promos'
              ? 'border-[var(--color-accent)] text-[var(--color-ink)]'
              : 'border-transparent text-[var(--color-muted)] hover:text-[var(--color-ink)]'
          "
          @click="switchToPromosTab"
        >
          <span>Preset Promos</span>
          <span class="text-xs tabular-nums px-1.5 py-0.5 rounded bg-[var(--color-surface-alt)] text-[var(--color-muted)]">
            {{ promos.length }}
          </span>
        </button>
      </nav>
    </header>

    <!-- TAB 1: DISHES & DAILY STOCK -->
    <template v-if="activeTab === 'menu'">
      <!-- Multi-Branch Menu Context Bar (shown only when 2+ branches exist) -->
      <div
        v-if="branchStore.hasMultipleBranches"
        class="rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] px-3.5 py-2.5 flex flex-col sm:flex-row sm:items-center justify-between gap-2.5"
      >
        <div class="flex flex-wrap items-center gap-2 min-w-0">
          <span class="inline-flex items-center gap-1.5 px-2 py-0.5 rounded bg-[var(--color-accent-subtle)] text-[var(--color-accent)] text-xs font-semibold shrink-0">
            {{ branchStore.activeBranch?.name ?? branchStore.branches.find((b) => b.id === branchStore.writeBranchId)?.name ?? 'Main Branch' }}
          </span>
          <span class="text-xs sm:text-sm text-[var(--color-muted)] text-pretty">
            {{
              isSecondaryBranch
                ? 'Stock, sold-out status, and optional branch price overrides update this location; dish names & photos are shared.'
                : 'Editing Main Branch stock and shared catalog. Switch branches to set branch-specific stock or prices.'
            }}
          </span>
        </div>

        <div v-if="branchStore.canSwitchBranches" class="flex items-center gap-2 shrink-0">
          <label for="menu-branch-select" class="text-xs font-semibold text-[var(--color-muted)]">
            Branch:
          </label>
          <select
            id="menu-branch-select"
            :value="String(branchStore.writeBranchId)"
            aria-label="Select branch for menu stock and pricing"
            class="min-h-[34px] px-2.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-xs font-semibold text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none cursor-pointer"
            @change="onMenuBranchChange"
          >
            <option v-for="b in branchStore.branches" :key="b.id" :value="String(b.id)">
              {{ b.name }} ({{ b.code }})
            </option>
          </select>
        </div>
      </div>

      <!-- Compact Inline Filter Toolbar (No bulky KPI boxes pushing table down) -->
      <div class="flex flex-col lg:flex-row lg:items-center justify-between gap-2.5">
        <div class="flex flex-wrap items-center gap-2 flex-1 min-w-0">
          <div class="w-full sm:w-64">
            <BaseCombobox
              v-model="searchQuery"
              :options="searchOptions"
              filter-only
              placeholder="Search dishes..."
              aria-label="Search menu catalog"
              empty-text="No matching dishes."
            />
          </div>

          <!-- Status Filter Segmented Strip -->
          <div
            role="group"
            aria-label="Filter dishes by status"
            class="inline-flex flex-wrap items-center rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] p-0.5"
          >
            <button
              v-for="tab in statusFilterOptions"
              :key="tab.value"
              type="button"
              :aria-pressed="stockFilter === tab.value"
              class="min-h-[34px] px-2.5 rounded-[4px] text-xs font-semibold transition-ui cursor-pointer inline-flex items-center gap-1"
              :class="
                stockFilter === tab.value
                  ? 'bg-[#111827] text-white'
                  : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'
              "
              @click="stockFilter = tab.value"
            >
              <span>{{ tab.label }}</span>
              <span
                class="tabular-nums text-[11px]"
                :class="stockFilter === tab.value ? 'text-white/75' : 'text-[var(--color-muted)]'"
              >
                {{ tab.count }}
              </span>
            </button>
          </div>
        </div>

        <!-- Category Filter Chips -->
        <div
          role="group"
          aria-label="Filter menu by category"
          class="flex items-center gap-1 overflow-x-auto pb-0.5 lg:pb-0 shrink-0"
        >
          <button
            type="button"
            :aria-pressed="categoryFilter === null"
            class="min-h-[34px] px-3 rounded-[var(--radius-input)] text-xs font-semibold transition-ui cursor-pointer shrink-0 border"
            :class="
              categoryFilter === null
                ? 'bg-[var(--color-accent-subtle)] text-[var(--color-accent)] border-[var(--color-accent)]/40'
                : 'bg-[var(--color-surface)] text-[var(--color-muted)] border-[var(--color-line)] hover:text-[var(--color-ink)]'
            "
            @click="categoryFilter = null"
          >
            All Categories
          </button>
          <button
            v-for="cat in menuStore.categories"
            :key="cat.id"
            type="button"
            :aria-pressed="categoryFilter === cat.id"
            class="min-h-[34px] px-3 rounded-[var(--radius-input)] text-xs font-semibold transition-ui cursor-pointer shrink-0 border"
            :class="
              categoryFilter === cat.id
                ? 'bg-[var(--color-accent-subtle)] text-[var(--color-accent)] border-[var(--color-accent)]/40'
                : 'bg-[var(--color-surface)] text-[var(--color-muted)] border-[var(--color-line)] hover:text-[var(--color-ink)]'
            "
            @click="categoryFilter = cat.id"
          >
            {{ cat.name }}
          </button>
        </div>
      </div>

      <!-- Loading State -->
      <div
        v-if="menuStore.isLoading && menuStore.items.length === 0"
        class="h-64 rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)]"
      />

      <!-- Error State -->
      <div
        v-else-if="menuStore.error"
        role="alert"
        class="rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-berry)]/40 p-6 text-center space-y-3"
      >
        <p class="text-sm font-semibold text-[var(--color-berry-ink)]">{{ menuStore.error }}</p>
        <BaseButton variant="primary" size="sm" @click="menuStore.fetchMenu()">Reload catalog</BaseButton>
      </div>

      <!-- Empty Filter Result -->
      <div
        v-else-if="filteredItems.length === 0"
        class="rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] px-6 py-10 text-center space-y-2"
      >
        <p class="text-sm font-semibold text-[var(--color-ink)]">No matching dishes</p>
        <p class="text-xs text-[var(--color-muted)]">Try clearing your search or switching category filters.</p>
      </div>

      <!-- Clean Architectural Catalog Table -->
      <section
        v-else
        class="rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] overflow-hidden"
      >
        <!-- Mobile (< 768px) list -->
        <ul class="md:hidden divide-y divide-[var(--color-line)]">
          <li
            v-for="item in filteredItems"
            :key="`mob-${item.id}`"
            class="p-3.5 space-y-2.5"
            :class="!item.is_available ? 'bg-[var(--color-surface-alt)]/45' : ''"
          >
            <div class="flex items-start gap-3">
              <DishArtwork
                :name="item.name"
                :image="item.image"
                :artwork="item.artwork"
                :desaturated="!item.is_available"
                compact
              />
              <div class="min-w-0 flex-1">
                <div class="flex items-baseline justify-between gap-2">
                  <p class="text-sm font-semibold text-[var(--color-ink)] truncate">{{ item.name }}</p>
                  <span class="font-semibold tabular-nums text-sm text-[var(--color-ink)] shrink-0">
                    {{ formatCurrency(item.price) }}
                  </span>
                </div>
                <p class="text-xs text-[var(--color-muted)]">
                  {{ menuStore.getCategoryName(item.category_id) }}<template v-if="item.is_popular"> · Popular</template>
                </p>
                <button
                  type="button"
                  class="mt-1 inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border transition-ui cursor-pointer tabular-nums"
                  :class="stockBadgeClass(item)"
                  @click="openStockModal(item)"
                >
                  {{ stockBadgeLabel(item) }}
                </button>
              </div>
            </div>
            <div class="flex items-center justify-between gap-3">
              <BaseSwitch
                :model-value="item.is_available"
                :label="item.is_available ? 'Available' : 'Sold out'"
                @update:model-value="menuStore.toggleAvailability(item.id)"
              />
              <ActionMenu
                :items="getDishActions(item)"
                :label="`Actions for ${item.name}`"
                @select="handleDishAction(item, $event)"
              />
            </div>
          </li>
        </ul>

        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
          <table class="w-full text-left text-sm">
            <thead>
              <tr class="border-b border-[var(--color-line)] bg-[var(--color-bg)]/70 text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
                <th class="py-2.5 pl-4 pr-3">Dish</th>
                <th class="py-2.5 px-3">Category</th>
                <th class="py-2.5 px-3 text-right">Price</th>
                <th class="py-2.5 px-3">Daily Stock</th>
                <th class="py-2.5 px-3">Status</th>
                <th class="py-2.5 pl-3 pr-4 text-right">Action</th>
              </tr>
            </thead>
            <tbody class="divide-y divide-[var(--color-line)]">
              <tr
                v-for="item in filteredItems"
                :key="item.id"
                class="transition-ui"
                :class="!item.is_available ? 'bg-[var(--color-surface-alt)]/40' : 'hover:bg-[var(--color-bg)]/50'"
              >
                <td class="py-2.5 pl-4 pr-3">
                  <div class="flex items-center gap-3 min-w-0">
                    <DishArtwork
                      :name="item.name"
                      :image="item.image"
                      :artwork="item.artwork"
                      :desaturated="!item.is_available"
                      compact
                    />
                    <div class="min-w-0">
                      <div class="flex items-center gap-2">
                        <span
                          class="font-semibold text-[var(--color-ink)] truncate"
                          :class="{ 'text-[var(--color-muted)]': !item.is_available }"
                        >
                          {{ item.name }}
                        </span>
                        <span
                          v-if="item.is_popular"
                          class="px-1.5 py-0.5 rounded bg-[var(--color-surface-alt)] text-[11px] font-medium text-[var(--color-muted)] shrink-0"
                        >
                          Popular
                        </span>
                      </div>
                      <p
                        v-if="item.description"
                        class="text-xs text-[var(--color-muted)] truncate max-w-[28ch] xl:max-w-[38ch]"
                      >
                        {{ item.description }}
                      </p>
                    </div>
                  </div>
                </td>

                <td class="py-2.5 px-3 text-xs font-medium text-[var(--color-muted)] whitespace-nowrap">
                  {{ menuStore.getCategoryName(item.category_id) }}
                </td>

                <td class="py-2.5 px-3 text-right font-semibold tabular-nums text-[var(--color-ink)] whitespace-nowrap">
                  {{ formatCurrency(item.price) }}
                </td>

                <td class="py-2.5 px-3 whitespace-nowrap">
                  <button
                    type="button"
                    class="inline-flex items-center px-2 py-0.5 rounded text-xs font-medium border transition-ui cursor-pointer tabular-nums"
                    :class="stockBadgeClass(item)"
                    title="Set daily portion stock"
                    @click="openStockModal(item)"
                  >
                    {{ stockBadgeLabel(item) }}
                  </button>
                </td>

                <td class="py-2.5 px-3 whitespace-nowrap">
                  <BaseSwitch
                    :model-value="item.is_available"
                    :label="item.is_available ? 'Available' : 'Sold out'"
                    @update:model-value="menuStore.toggleAvailability(item.id)"
                  />
                </td>

                <td class="py-2.5 pl-3 pr-4 text-right whitespace-nowrap">
                  <ActionMenu
                    :items="getDishActions(item)"
                    :label="`Actions for ${item.name}`"
                    @select="handleDishAction(item, $event)"
                  />
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </section>
    </template>

    <!-- TAB 2: PRESET STORE PROMOS -->
    <section
      v-else
      aria-label="Store promos"
      class="rounded-[var(--radius-input)] bg-[var(--color-surface)] border border-[var(--color-line)] overflow-hidden"
    >
      <div class="px-4 py-3 border-b border-[var(--color-line)] flex flex-wrap items-center justify-between gap-2 bg-[var(--color-bg)]/50">
        <p class="text-sm text-[var(--color-muted)]">
          Reusable checkout discounts shown on Cashier payment screens.
        </p>
        <BaseButton variant="subtle" size="xs" icon="refresh" :loading="isLoadingPromos" @click="loadPromos(false)">
          Refresh
        </BaseButton>
      </div>

      <div v-if="promoError && promos.length === 0" class="px-6 py-10 text-center space-y-2">
        <p class="text-sm font-semibold text-[var(--color-berry-ink)]">{{ promoError }}</p>
        <BaseButton variant="outline" size="sm" @click="loadPromos(false)">Try again</BaseButton>
      </div>

      <div v-else-if="promos.length === 0" class="px-6 py-12 text-center space-y-3">
        <p class="text-base font-semibold text-[var(--color-ink)]">No preset promos yet</p>
        <p class="text-sm text-[var(--color-muted)] max-w-[40ch] mx-auto">
          Add storewide promos like Senior/Barkada deals or weekday lunch discounts for one-click cashier checkout.
        </p>
        <BaseButton variant="primary" size="sm" icon="plus" @click="openPromoModal()">
          Add First Promo
        </BaseButton>
      </div>

      <div v-else class="overflow-x-auto">
        <table class="w-full text-left text-sm">
          <thead>
            <tr class="border-b border-[var(--color-line)] bg-[var(--color-bg)]/70 text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
              <th class="py-2.5 px-4">Promo Name</th>
              <th class="py-2.5 px-3">Discount</th>
              <th class="py-2.5 px-3 text-right">Min. Spend</th>
              <th class="py-2.5 px-3">Status</th>
              <th class="py-2.5 px-4 text-right">Actions</th>
            </tr>
          </thead>
          <tbody class="divide-y divide-[var(--color-line)]">
            <tr v-for="promo in promos" :key="promo.id" class="hover:bg-[var(--color-bg)]/40 transition-ui">
              <td class="py-3 px-4 font-semibold text-[var(--color-ink)]">{{ promo.name }}</td>
              <td class="py-3 px-3 tabular-nums font-medium text-[var(--color-accent)]">
                {{ promo.discount_type === 'percent' ? `${promo.value}% off` : `${formatCurrency(promo.value)} off` }}
              </td>
              <td class="py-3 px-3 text-right tabular-nums text-[var(--color-muted)]">
                {{ promo.min_order_amount > 0 ? formatCurrency(promo.min_order_amount) : '—' }}
              </td>
              <td class="py-3 px-3">
                <BaseSwitch
                  :model-value="promo.is_active"
                  :label="promo.is_active ? 'Active' : 'Paused'"
                  @update:model-value="handleTogglePromo(promo)"
                />
              </td>
              <td class="py-3 px-4 text-right whitespace-nowrap">
                <ActionMenu
                  :items="getPromoActions(promo)"
                  :label="`Actions for ${promo.name}`"
                  @select="handlePromoAction(promo, $event)"
                />
              </td>
            </tr>
          </tbody>
        </table>
      </div>
    </section>

    <!-- Add / Edit Dish Modal (Wide 2-column layout so full form fits cleanly without vertical scrollbars) -->
    <BaseDialog
      v-model="isEditorOpen"
      :title="form.id ? 'Edit dish' : 'Add new dish'"
      subtitle="Price changes only apply to new orders — past receipts stay untouched."
      max-width="lg"
    >
      <form id="dish-editor-form" class="grid grid-cols-1 md:grid-cols-12 gap-4 items-start md:items-stretch" @submit.prevent="saveDish">
        <div class="md:col-span-5 flex flex-col gap-3 min-h-0">
          <div class="flex-1 min-h-0 flex flex-col gap-1.5">
            <label class="block text-sm font-semibold text-[var(--color-ink)] shrink-0">
              Dish photo (optional)
            </label>
            <input
              ref="fileInputRef"
              type="file"
              accept="image/jpeg,image/png,image/webp"
              class="sr-only"
              @change="handleFileSelect"
            />

            <div
              v-if="imagePreviewUrl"
              class="flex-1 min-h-0 flex flex-col rounded-[var(--radius-input)] border border-[var(--color-line)] bg-[var(--color-bg)] overflow-hidden"
            >
              <div class="relative h-[180px] md:h-auto md:flex-1 min-h-[150px] bg-[var(--color-surface-alt)]/50 overflow-hidden">
                <DishArtwork
                  fill
                  :name="form.name || 'Dish preview'"
                  :image="imagePreviewUrl"
                />
              </div>
              <div class="shrink-0 px-3 py-1.5 flex items-center justify-between gap-2 border-t border-[var(--color-line)]">
                <span class="text-xs text-[var(--color-muted)] truncate">{{ selectedFileName || 'Current photo' }}</span>
                <div class="flex items-center gap-1.5 shrink-0">
                  <button
                    type="button"
                    class="min-h-[32px] px-2 rounded text-xs font-semibold text-[var(--color-accent)] hover:bg-[var(--color-accent-subtle)] cursor-pointer"
                    @click="triggerFilePicker"
                  >
                    Change
                  </button>
                  <button
                    type="button"
                    class="min-h-[32px] px-2 rounded text-xs font-semibold text-[var(--color-muted)] hover:text-[var(--color-berry-ink)] hover:bg-[var(--color-berry-bg)] cursor-pointer"
                    @click="removePhoto"
                  >
                    Remove
                  </button>
                </div>
              </div>
            </div>

            <button
              v-else
              type="button"
              class="w-full flex-1 min-h-[140px] px-4 py-4 rounded-[var(--radius-input)] border-2 border-dashed flex flex-col items-center justify-center gap-1.5 text-center transition-ui cursor-pointer"
              :class="
                isDraggingFile
                  ? 'border-[var(--color-accent)] bg-[var(--color-accent-subtle)]'
                  : 'border-[var(--color-line-strong)] bg-[var(--color-bg)] hover:border-[var(--color-accent)]'
              "
              @click="triggerFilePicker"
              @dragover.prevent="isDraggingFile = true"
              @dragleave.prevent="isDraggingFile = false"
              @drop.prevent="handleFileDrop"
            >
              <BaseIcon name="upload" :size="20" custom-class="text-[var(--color-accent)]" />
              <span class="text-sm font-semibold text-[var(--color-ink)]">Upload dish photo</span>
              <span class="text-xs text-[var(--color-muted)]">JPG, PNG, or WebP (max 5 MB)</span>
            </button>

            <p v-if="uploadError" role="alert" class="text-xs font-semibold text-[var(--color-berry-ink)] shrink-0">
              {{ uploadError }}
            </p>
          </div>

          <div class="shrink-0 flex items-center justify-between gap-2 px-3 py-2.5 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)]">
            <span id="dish-popular-label" class="text-sm font-semibold text-[var(--color-ink)]">Mark as Popular dish</span>
            <BaseSwitch v-model="form.is_popular" aria-labelledby="dish-popular-label" />
          </div>
        </div>

        <div class="md:col-span-7 space-y-3">
          <div class="space-y-1">
            <label for="dish-name" class="block text-sm font-semibold text-[var(--color-ink)]">Dish name</label>
            <input
              id="dish-name"
              v-model="form.name"
              type="text"
              required
              placeholder="e.g. Sinigang na Baboy"
              :aria-invalid="formErrors.name ? 'true' : undefined"
              class="w-full min-h-[40px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              :class="formErrors.name ? 'border-[var(--color-berry)]' : 'border-[var(--color-line)]'"
              @input="formErrors.name = ''"
            />
            <p v-if="formErrors.name" role="alert" class="text-xs font-semibold text-[var(--color-berry-ink)]">
              {{ formErrors.name }}
            </p>
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div class="space-y-1">
              <label for="dish-category" class="block text-sm font-semibold text-[var(--color-ink)]">Category</label>
              <BaseSelect id="dish-category" v-model="form.category_id" :options="categorySelectOptions" aria-label="Category" />
            </div>

            <div class="space-y-1">
              <label for="dish-price" class="block text-sm font-semibold text-[var(--color-ink)]">Price (PHP)</label>
              <input
                id="dish-price"
                v-model.number="form.price"
                type="number"
                min="1"
                step="0.01"
                required
                :aria-invalid="formErrors.price ? 'true' : undefined"
                class="w-full min-h-[40px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
                :class="formErrors.price ? 'border-[var(--color-berry)]' : 'border-[var(--color-line)]'"
                @input="formErrors.price = ''"
              />
              <p v-if="formErrors.price" role="alert" class="text-xs font-semibold text-[var(--color-berry-ink)]">
                {{ formErrors.price }}
              </p>
              <p v-else-if="branchStore.hasMultipleBranches && isSecondaryBranch" class="text-xs text-[var(--color-muted)]">
                Base catalog price. Click the stock badge on the row to set a branch price override.
              </p>
            </div>
          </div>

          <div class="space-y-1">
            <label for="dish-desc" class="block text-sm font-semibold text-[var(--color-ink)]">Description</label>
            <textarea
              id="dish-desc"
              v-model="form.description"
              rows="2"
              placeholder="Brief ingredient note if helpful"
              class="w-full px-3 py-2 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            />
          </div>

          <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
            <div class="space-y-1">
              <label for="dish-daily-stock" class="block text-sm font-semibold text-[var(--color-ink)]">Remaining today</label>
              <input
                id="dish-daily-stock"
                v-model="form.daily_stock"
                type="number"
                min="0"
                max="9999"
                step="1"
                placeholder="Unlimited"
                class="w-full min-h-[40px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>

            <div class="space-y-1">
              <label for="dish-default-stock" class="block text-sm font-semibold text-[var(--color-ink)]">Auto-refill daily to</label>
              <input
                id="dish-default-stock"
                v-model="form.default_daily_stock"
                type="number"
                min="0"
                max="9999"
                step="1"
                placeholder="Manual only"
                class="w-full min-h-[40px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>

            <div class="space-y-1">
              <label for="dish-low-threshold" class="block text-sm font-semibold text-[var(--color-ink)]">Low-stock alert at</label>
              <input
                id="dish-low-threshold"
                v-model.number="form.low_stock_threshold"
                type="number"
                min="1"
                max="100"
                step="1"
                class="w-full min-h-[40px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
            </div>
          </div>
        </div>
      </form>

      <template #footer>
        <div class="flex flex-wrap items-center justify-between gap-2 w-full">
          <div v-if="form.id">
            <BaseButton v-if="!confirmDeleteDish" variant="ghost" size="md" icon="trash" @click="confirmDeleteDish = true">
              Delete dish
            </BaseButton>
            <BaseButton v-else variant="danger" size="md" :loading="isDeletingDish" @click="handleDeleteDish">
              Confirm delete
            </BaseButton>
          </div>
          <span v-else />

          <div class="flex items-center gap-2">
            <BaseButton variant="outline" size="md" @click="isEditorOpen = false">Cancel</BaseButton>
            <BaseButton type="submit" form="dish-editor-form" variant="primary" size="md" :loading="isSaving">
              {{ isSaving ? 'Saving...' : 'Save Dish' }}
            </BaseButton>
          </div>
        </div>
      </template>
    </BaseDialog>

    <!-- Menu Categories Modal -->
    <BaseDialog
      v-model="isCategoriesOpen"
      title="Menu categories"
      subtitle="Add, rename, or remove empty categories across your catalog."
      max-width="md"
    >
      <div class="space-y-3">
        <form class="flex items-center gap-2" @submit.prevent="handleCreateCategory">
          <input
            v-model="newCategoryName"
            type="text"
            maxlength="60"
            placeholder="New category name (e.g. Breakfast)"
            class="flex-1 min-h-[40px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
          />
          <BaseButton type="submit" variant="primary" size="md" :loading="isSavingCategory" :disabled="!newCategoryName.trim()">
            Add
          </BaseButton>
        </form>

        <ul class="divide-y divide-[var(--color-line)] border-t border-[var(--color-line)]">
          <li v-for="cat in menuStore.categories" :key="cat.id" class="py-2 flex items-center justify-between gap-2">
            <template v-if="editingCategoryId === cat.id">
              <input
                v-model="editingCategoryName"
                type="text"
                maxlength="60"
                class="flex-1 min-h-[38px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
              />
              <BaseButton variant="primary" size="xs" :loading="isSavingCategory" @click="handleUpdateCategory(cat.id)">Save</BaseButton>
              <BaseButton variant="subtle" size="xs" @click="editingCategoryId = null">Cancel</BaseButton>
            </template>
            <template v-else>
              <div class="min-w-0">
                <p class="text-sm font-semibold text-[var(--color-ink)] truncate">{{ cat.name }}</p>
                <p class="text-xs text-[var(--color-muted)] tabular-nums">{{ categoryItemCount(cat.id) }} dishes</p>
              </div>
              <ActionMenu
                :items="getCategoryActions(cat)"
                :label="`Actions for ${cat.name}`"
                @select="handleCategoryAction(cat, $event)"
              />
            </template>
          </li>
        </ul>
      </div>
      <template #footer>
        <BaseButton variant="primary" size="md" @click="isCategoriesOpen = false">Done</BaseButton>
      </template>
    </BaseDialog>

    <!-- Quick Stock & Branch Override Modal -->
    <BaseDialog
      v-model="isStockModalOpen"
      :title="branchStore.hasMultipleBranches && isSecondaryBranch ? 'Branch stock & price' : 'Daily portion stock'"
      :subtitle="stockTarget ? `${stockTarget.name}${branchStore.hasMultipleBranches ? ` · ${activeBranchName}` : ''}` : ''"
      max-width="sm"
    >
      <form id="stock-update-form" class="space-y-4" @submit.prevent="saveStockModal">
        <div class="flex flex-wrap gap-1.5">
          <button
            type="button"
            class="px-2.5 py-1 rounded text-xs font-semibold border border-[var(--color-line)] bg-[var(--color-bg)] hover:border-[var(--color-line-strong)] cursor-pointer"
            @click="stockModalValue = ''"
          >
            Unlimited
          </button>
          <button
            v-for="presetQty in [10, 20, 30, 50]"
            :key="presetQty"
            type="button"
            class="px-2.5 py-1 rounded text-xs font-semibold border border-[var(--color-line)] bg-[var(--color-bg)] hover:border-[var(--color-line-strong)] cursor-pointer tabular-nums"
            @click="stockModalValue = String(presetQty)"
          >
            {{ presetQty }} portions
          </button>
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
          <div class="space-y-1">
            <label for="quick-stock-qty" class="block text-sm font-semibold text-[var(--color-ink)]">Remaining today</label>
            <input
              id="quick-stock-qty"
              v-model="stockModalValue"
              type="number"
              min="0"
              max="9999"
              step="1"
              placeholder="Unlimited"
              class="w-full min-h-[42px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            />
          </div>
          <div class="space-y-1">
            <label for="quick-stock-warn" class="block text-sm font-semibold text-[var(--color-ink)]">Low-stock alert at</label>
            <input
              id="quick-stock-warn"
              v-model.number="stockModalThreshold"
              type="number"
              min="1"
              max="100"
              step="1"
              class="w-full min-h-[42px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            />
          </div>
        </div>

        <div v-if="branchStore.hasMultipleBranches && isSecondaryBranch" class="space-y-1">
          <label for="quick-branch-price" class="block text-sm font-semibold text-[var(--color-ink)]">
            {{ activeBranchName }} price override (PHP)
          </label>
          <input
            id="quick-branch-price"
            v-model="stockModalPriceOverride"
            type="number"
            min="0"
            max="999999.99"
            step="0.01"
            placeholder="Leave blank to use base price"
            class="w-full min-h-[42px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
          />
          <p class="text-xs text-[var(--color-muted)]">
            Set a branch-specific price for this location, or clear to revert to base pricing.
          </p>
        </div>

        <label class="flex items-center gap-2 text-xs sm:text-sm text-[var(--color-ink)] cursor-pointer select-none">
          <input
            v-model="stockModalSaveAsOpening"
            type="checkbox"
            class="w-4 h-4 rounded accent-[var(--color-accent)] cursor-pointer"
          />
          <span>Auto-refill to this amount every morning</span>
        </label>
      </form>
      <template #footer>
        <BaseButton variant="outline" size="md" @click="isStockModalOpen = false">Cancel</BaseButton>
        <BaseButton type="submit" form="stock-update-form" variant="primary" size="md" :loading="isSavingStock">
          {{ branchStore.hasMultipleBranches && isSecondaryBranch ? 'Save Branch Settings' : 'Save Stock' }}
        </BaseButton>
      </template>
    </BaseDialog>

    <!-- Add / Edit Promo Modal -->
    <BaseDialog
      v-model="isPromoModalOpen"
      :title="promoForm.id ? 'Edit store promo' : 'Add store promo'"
      subtitle="Active promos appear in one click during Cashier checkout."
      max-width="sm"
    >
      <form id="promo-editor-form" class="space-y-4" @submit.prevent="savePromoModal">
        <div class="space-y-1">
          <label for="promo-name" class="block text-sm font-semibold text-[var(--color-ink)]">Promo name</label>
          <input
            id="promo-name"
            v-model="promoForm.name"
            type="text"
            required
            maxlength="100"
            placeholder="e.g. Barkada 10% Off"
            class="w-full min-h-[42px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
          />
        </div>

        <div class="grid grid-cols-2 gap-3">
          <div class="space-y-1">
            <label for="promo-type" class="block text-sm font-semibold text-[var(--color-ink)]">Discount type</label>
            <BaseSelect
              id="promo-type"
              v-model="promoForm.discount_type"
              :options="[
                { label: 'Percent (%)', value: 'percent' },
                { label: 'Fixed (₱)', value: 'fixed' },
              ]"
            />
          </div>

          <div class="space-y-1">
            <label for="promo-value" class="block text-sm font-semibold text-[var(--color-ink)]">
              {{ promoForm.discount_type === 'percent' ? 'Percent off (%)' : 'Amount off (₱)' }}
            </label>
            <input
              id="promo-value"
              v-model.number="promoForm.value"
              type="number"
              min="0.01"
              :max="promoForm.discount_type === 'percent' ? 100 : 99999"
              step="0.01"
              required
              class="w-full min-h-[42px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
            />
          </div>
        </div>

        <div class="space-y-1">
          <label for="promo-min" class="block text-sm font-semibold text-[var(--color-ink)]">Minimum order spend (₱)</label>
          <input
            id="promo-min"
            v-model.number="promoForm.min_order_amount"
            type="number"
            min="0"
            step="1"
            class="w-full min-h-[42px] px-3 rounded-[var(--radius-input)] bg-[var(--color-bg)] border border-[var(--color-line)] text-sm tabular-nums text-[var(--color-ink)] focus:border-[var(--color-accent)] focus:outline-none"
          />
        </div>

        <div class="flex items-center justify-between pt-1">
          <span id="promo-active-label" class="text-sm font-semibold text-[var(--color-ink)]">Active for Ordering &amp; Counter</span>
          <BaseSwitch v-model="promoForm.is_active" aria-labelledby="promo-active-label" />
        </div>
      </form>
      <template #footer>
        <BaseButton variant="outline" size="md" @click="isPromoModalOpen = false">Cancel</BaseButton>
        <BaseButton type="submit" form="promo-editor-form" variant="primary" size="md" :loading="isSavingPromo">
          {{ promoForm.id ? 'Save Promo' : 'Create Promo' }}
        </BaseButton>
      </template>
    </BaseDialog>
  </main>
</template>

<script setup lang="ts">
import { ref, reactive, computed, onMounted, onUnmounted } from 'vue'
import { useRoute } from 'vue-router'
import type { MenuItem, Promo, PromoType } from '@/types'
import { extractApiErrorMessage } from '@/services/api'
import {
  getPromos,
  createPromo,
  updatePromo,
  togglePromoActive,
  deletePromo,
} from '@/services/promoService'
import { useBranchStore } from '@/stores/branch'
import { useMenuStore } from '@/stores/menu'
import { useToastStore } from '@/stores/toast'
import { formatCurrency } from '@/utils/format'
import ActionMenu from '@/components/base/ActionMenu.vue'
import type { ActionMenuItem } from '@/components/base/ActionMenu.vue'
import BaseButton from '@/components/base/BaseButton.vue'
import BaseCombobox from '@/components/base/BaseCombobox.vue'
import type { ComboboxOption } from '@/components/base/BaseCombobox.vue'
import BaseDialog from '@/components/base/BaseDialog.vue'
import BaseSelect from '@/components/base/BaseSelect.vue'
import type { SelectOption } from '@/components/base/BaseSelect.vue'
import BaseSwitch from '@/components/base/BaseSwitch.vue'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import DishArtwork from '@/components/base/DishArtwork.vue'

const MAX_IMAGE_BYTES = 5 * 1024 * 1024
const ALLOWED_IMAGE_TYPES = new Set(['image/jpeg', 'image/png', 'image/webp'])

const route = useRoute()
const branchStore = useBranchStore()
const menuStore = useMenuStore()
const toastStore = useToastStore()

const getDishActions = (item: MenuItem): ActionMenuItem[] => [
  { key: 'edit', label: 'Edit dish', icon: 'pencil' },
  {
    key: 'stock',
    label: branchStore.hasMultipleBranches && isSecondaryBranch.value ? 'Branch stock & price' : 'Daily stock',
    icon: 'layers',
  },
  {
    key: 'toggle',
    label: item.is_available ? 'Mark sold out' : 'Mark available',
    icon: item.is_available ? 'eye-off' : 'check',
  },
]

const handleDishAction = (item: MenuItem, key: string) => {
  if (key === 'edit') openEditor(item)
  else if (key === 'stock') openStockModal(item)
  else if (key === 'toggle') void menuStore.toggleAvailability(item.id)
}

const getPromoActions = (promo: Promo): ActionMenuItem[] => [
  { key: 'edit', label: 'Edit promo', icon: 'pencil' },
  {
    key: 'toggle',
    label: promo.is_active ? 'Pause promo' : 'Activate promo',
    icon: promo.is_active ? 'eye-off' : 'check',
  },
  {
    key: 'delete',
    label: 'Remove promo',
    icon: 'trash',
    tone: 'danger',
    dividerBefore: true,
  },
]

const handlePromoAction = (promo: Promo, key: string) => {
  if (key === 'edit') openPromoModal(promo)
  else if (key === 'toggle') void handleTogglePromo(promo)
  else if (key === 'delete') void handleDeletePromo(promo)
}

const getCategoryActions = (cat: { id: number; name: string }): ActionMenuItem[] => [
  { key: 'rename', label: 'Rename', icon: 'pencil' },
  {
    key: 'delete',
    label: 'Delete category',
    icon: 'trash',
    tone: 'danger',
    dividerBefore: true,
    disabled: categoryItemCount(cat.id) > 0 || isSavingCategory.value,
  },
]

const handleCategoryAction = (cat: { id: number; name: string }, key: string) => {
  if (key === 'rename') startEditCategory(cat.id, cat.name)
  else if (key === 'delete') void handleDeleteCategory(cat.id)
}

const activeBranchObj = computed(
  () =>
    branchStore.branches.find((b) => b.id === branchStore.writeBranchId) ??
    branchStore.activeBranch ??
    null,
)
const activeBranchName = computed(() => activeBranchObj.value?.name ?? 'Main Branch')
const isSecondaryBranch = computed(
  () => Boolean(activeBranchObj.value && !activeBranchObj.value.is_default),
)

const onMenuBranchChange = (event: Event) => {
  const nextId = Number((event.target as HTMLSelectElement).value)
  if (Number.isInteger(nextId) && nextId > 0) {
    void branchStore.setBranchScope(nextId)
  }
}

type StockFilterKey = 'all' | 'available' | 'low_stock' | 'sold_out' | 'popular'

const activeTab = ref<'menu' | 'promos'>('menu')
const searchQuery = ref<string | number | null>('')
const categoryFilter = ref<number | null>(null)
const stockFilter = ref<StockFilterKey>('all')
const isEditorOpen = ref(false)
const isSaving = ref(false)
const confirmDeleteDish = ref(false)
const isDeletingDish = ref(false)

const promos = ref<Promo[]>([])
const promosLoaded = ref(false)
const isLoadingPromos = ref(false)
const promoError = ref<string | null>(null)
const isPromoModalOpen = ref(false)
const isSavingPromo = ref(false)
const promoForm = reactive({
  id: undefined as number | undefined,
  name: '',
  discount_type: 'percent' as PromoType,
  value: 10,
  min_order_amount: 0,
  is_active: true,
})

const isStockModalOpen = ref(false)
const isSavingStock = ref(false)
const isResettingStock = ref(false)
const stockTarget = ref<MenuItem | null>(null)
const stockModalValue = ref('')
const stockModalThreshold = ref(5)
const stockModalSaveAsOpening = ref(false)
const stockModalPriceOverride = ref('')

const isCategoriesOpen = ref(false)
const newCategoryName = ref('')
const editingCategoryId = ref<number | null>(null)
const editingCategoryName = ref('')
const isSavingCategory = ref(false)

const fileInputRef = ref<HTMLInputElement | null>(null)
const selectedImageFile = ref<File | null>(null)
const selectedFileName = ref('')
const imagePreviewUrl = ref<string | null>(null)
const uploadError = ref<string | null>(null)
const isDraggingFile = ref(false)
let activeObjectUrl: string | null = null

const formErrors = reactive({ name: '', price: '' })

const form = reactive({
  id: undefined as number | undefined,
  name: '',
  category_id: 1,
  price: 150,
  description: '',
  is_popular: false,
  daily_stock: '' as string | number,
  default_daily_stock: '' as string | number,
  low_stock_threshold: 5,
  image: undefined as string | undefined,
})

const revokePreviewObjectUrl = () => {
  if (activeObjectUrl) {
    URL.revokeObjectURL(activeObjectUrl)
    activeObjectUrl = null
  }
}

onUnmounted(revokePreviewObjectUrl)

const loadPromos = async (silent = false) => {
  isLoadingPromos.value = true
  promoError.value = null
  try {
    promos.value = await getPromos()
    promosLoaded.value = true
  } catch (err: unknown) {
    const msg = extractApiErrorMessage(err, 'Could not load promos.')
    if (!silent) {
      promoError.value = msg
      toastStore.error('Promos', msg)
    }
  } finally {
    isLoadingPromos.value = false
  }
}

const switchToPromosTab = () => {
  activeTab.value = 'promos'
  if (!promosLoaded.value) {
    void loadPromos(false)
  }
}

onMounted(async () => {
  if (menuStore.items.length === 0) {
    await menuStore.fetchMenu()
  }
  if (route.query.tab === 'promos') {
    activeTab.value = 'promos'
    await loadPromos(false)
  } else {
    void loadPromos(true)
  }

  if (route.query.add === 'dish') {
    openEditor()
  } else if (route.query.add === 'category') {
    openCategoriesModal()
  }
})

const searchOptions = computed<ComboboxOption[]>(() =>
  menuStore.items.map((item) => ({
    label: item.name,
    value: item.name,
    sublabel: menuStore.getCategoryName(item.category_id),
    meta: formatCurrency(item.price),
  })),
)

const availableCount = computed(() => menuStore.items.filter((i) => i.is_available).length)
const lowStockCount = computed(() => menuStore.lowStockItems.length)
const trackedOpeningCount = computed(
  () => menuStore.items.filter((i) => i.default_daily_stock != null).length,
)
const soldOutCount = computed(() => menuStore.items.filter((i) => !i.is_available).length)
const popularCount = computed(() => menuStore.items.filter((i) => i.is_popular).length)

const statusFilterOptions = computed<{ label: string; value: StockFilterKey; count: number }[]>(() => [
  { label: 'All', value: 'all', count: menuStore.items.length },
  { label: 'Available', value: 'available', count: availableCount.value },
  { label: 'Sold out', value: 'sold_out', count: soldOutCount.value },
  { label: 'Low stock', value: 'low_stock', count: lowStockCount.value },
  { label: 'Popular', value: 'popular', count: popularCount.value },
])

const isItemLowStock = (item: MenuItem): boolean =>
  item.daily_stock != null && item.daily_stock <= (item.low_stock_threshold ?? 5)

const filteredItems = computed(() => {
  const q = String(searchQuery.value ?? '').trim().toLowerCase()
  return menuStore.items.filter((item) => {
    if (categoryFilter.value !== null && item.category_id !== categoryFilter.value) return false
    if (stockFilter.value === 'available' && !item.is_available) return false
    if (stockFilter.value === 'low_stock' && !isItemLowStock(item)) return false
    if (stockFilter.value === 'sold_out' && item.is_available) return false
    if (stockFilter.value === 'popular' && !item.is_popular) return false
    if (!q) return true
    return (
      item.name.toLowerCase().includes(q) ||
      (item.description && item.description.toLowerCase().includes(q))
    )
  })
})

const stockBadgeLabel = (item: MenuItem): string => {
  if (item.daily_stock == null) return 'Unlimited'
  if (item.daily_stock <= 0) return '0 left (86)'
  if (item.daily_stock <= (item.low_stock_threshold ?? 5)) return `Low · ${item.daily_stock} left`
  return `${item.daily_stock} left`
}

const stockBadgeClass = (item: MenuItem): string => {
  if (item.daily_stock == null) {
    return 'bg-transparent text-[var(--color-muted)] border-[var(--color-line)] hover:border-[var(--color-line-strong)] hover:text-[var(--color-ink)]'
  }
  if (item.daily_stock <= 0) {
    return 'bg-[var(--color-berry-bg)] text-[var(--color-berry-ink)] border-[var(--color-berry)]/40'
  }
  if (item.daily_stock <= (item.low_stock_threshold ?? 5)) {
    return 'bg-[var(--color-honey-bg)] text-[var(--color-honey-ink)] border-[var(--color-honey)]/45'
  }
  return 'bg-[var(--color-leaf-bg)] text-[var(--color-leaf-ink)] border-[var(--color-leaf)]/40'
}

const openStockModal = (item: MenuItem) => {
  stockTarget.value = item
  stockModalValue.value = item.daily_stock != null ? String(item.daily_stock) : ''
  stockModalThreshold.value = item.low_stock_threshold ?? 5
  stockModalSaveAsOpening.value = item.default_daily_stock != null
  stockModalPriceOverride.value = isSecondaryBranch.value ? String(item.price) : ''
  isStockModalOpen.value = true
}

const saveStockModal = async () => {
  if (!stockTarget.value) return
  isSavingStock.value = true
  try {
    const trimmed = String(stockModalValue.value ?? '').trim()
    const parsed = trimmed === '' ? null : Math.max(0, Math.floor(Number(trimmed)))
    const nextDefault = stockModalSaveAsOpening.value ? parsed : null
    let nextPriceOverride: number | null | undefined
    if (branchStore.hasMultipleBranches && isSecondaryBranch.value) {
      const rawPrice = String(stockModalPriceOverride.value ?? '').trim()
      if (rawPrice === '') {
        nextPriceOverride = null
      } else {
        const parsedPrice = Number(rawPrice)
        if (!Number.isFinite(parsedPrice) || parsedPrice <= 0) {
          toastStore.error('Invalid branch price', 'Enter a valid price greater than ₱0 or leave blank to use base price.')
          return
        }
        nextPriceOverride = Number(parsedPrice.toFixed(2))
      }
    }
    const ok = await menuStore.updateStock(
      stockTarget.value.id,
      parsed,
      Math.max(1, Math.floor(Number(stockModalThreshold.value) || 5)),
      nextDefault,
      nextPriceOverride,
    )
    if (ok) isStockModalOpen.value = false
  } finally {
    isSavingStock.value = false
  }
}

const handleResetDailyStock = async () => {
  if (isResettingStock.value) return
  isResettingStock.value = true
  try {
    await menuStore.resetDailyStock()
  } finally {
    isResettingStock.value = false
  }
}

const openPromoModal = (promo?: Promo) => {
  if (promo) {
    promoForm.id = promo.id
    promoForm.name = promo.name
    promoForm.discount_type = promo.discount_type
    promoForm.value = promo.value
    promoForm.min_order_amount = promo.min_order_amount
    promoForm.is_active = promo.is_active
  } else {
    promoForm.id = undefined
    promoForm.name = ''
    promoForm.discount_type = 'percent'
    promoForm.value = 10
    promoForm.min_order_amount = 0
    promoForm.is_active = true
  }
  isPromoModalOpen.value = true
}

const savePromoModal = async () => {
  const cleanName = promoForm.name.trim()
  if (!cleanName) return
  isSavingPromo.value = true
  try {
    const payload = {
      name: cleanName,
      discount_type: promoForm.discount_type,
      value: Number(promoForm.value),
      min_order_amount: Number(promoForm.min_order_amount || 0),
      is_active: promoForm.is_active,
    }
    if (promoForm.id) {
      const updated = await updatePromo(promoForm.id, payload)
      promos.value = promos.value.map((p) => (p.id === updated.id ? updated : p))
      toastStore.success('Promo updated', `${updated.name} saved.`)
    } else {
      const created = await createPromo(payload)
      promos.value.unshift(created)
      promosLoaded.value = true
      toastStore.success('Promo created', `${created.name} is ready for cashiers.`)
    }
    isPromoModalOpen.value = false
  } catch (err: unknown) {
    toastStore.error('Save failed', extractApiErrorMessage(err, 'Could not save promo.'))
  } finally {
    isSavingPromo.value = false
  }
}

const handleTogglePromo = async (promo: Promo) => {
  try {
    const updated = await togglePromoActive(promo.id)
    promos.value = promos.value.map((p) => (p.id === updated.id ? updated : p))
  } catch (err: unknown) {
    toastStore.error('Failed', extractApiErrorMessage(err, 'Could not update promo status.'))
  }
}

const handleDeletePromo = async (promo: Promo) => {
  try {
    await deletePromo(promo.id)
    promos.value = promos.value.filter((p) => p.id !== promo.id)
    toastStore.info('Promo removed', `${promo.name} deleted.`)
  } catch (err: unknown) {
    toastStore.error('Failed', extractApiErrorMessage(err, 'Could not remove promo.'))
  }
}

const triggerFilePicker = () => {
  fileInputRef.value?.click()
}

const applySelectedFile = (file: File) => {
  uploadError.value = null
  if (!ALLOWED_IMAGE_TYPES.has(file.type)) {
    uploadError.value = 'Unsupported file type. Please choose JPG, PNG, or WebP.'
    return
  }
  if (file.size > MAX_IMAGE_BYTES) {
    uploadError.value = 'That photo is larger than 5 MB. Choose a smaller image.'
    return
  }
  revokePreviewObjectUrl()
  activeObjectUrl = URL.createObjectURL(file)
  selectedImageFile.value = file
  selectedFileName.value = file.name
  imagePreviewUrl.value = activeObjectUrl
}

const handleFileSelect = (event: Event) => {
  const input = event.target as HTMLInputElement
  const file = input.files?.[0]
  if (file) applySelectedFile(file)
  input.value = ''
}

const handleFileDrop = (event: DragEvent) => {
  isDraggingFile.value = false
  const file = event.dataTransfer?.files?.[0]
  if (file) applySelectedFile(file)
}

const removePhoto = () => {
  revokePreviewObjectUrl()
  selectedImageFile.value = null
  selectedFileName.value = ''
  imagePreviewUrl.value = null
  form.image = undefined
  uploadError.value = null
}

const openEditor = (item?: MenuItem) => {
  revokePreviewObjectUrl()
  selectedImageFile.value = null
  selectedFileName.value = ''
  uploadError.value = null
  formErrors.name = ''
  formErrors.price = ''
  confirmDeleteDish.value = false
  isDraggingFile.value = false

  if (item) {
    form.id = item.id
    form.name = item.name
    form.category_id = item.category_id
    form.price = item.price
    form.description = item.description ?? ''
    form.is_popular = Boolean(item.is_popular)
    form.daily_stock = item.daily_stock != null ? item.daily_stock : ''
    form.default_daily_stock = item.default_daily_stock != null ? item.default_daily_stock : ''
    form.low_stock_threshold = item.low_stock_threshold ?? 5
    form.image = item.image
    imagePreviewUrl.value = item.image ?? null
  } else {
    form.id = undefined
    form.name = ''
    form.category_id = menuStore.categories[0]?.id ?? 1
    form.price = 180
    form.description = ''
    form.is_popular = false
    form.daily_stock = ''
    form.default_daily_stock = ''
    form.low_stock_threshold = 5
    form.image = undefined
    imagePreviewUrl.value = null
  }
  isEditorOpen.value = true
}

const categorySelectOptions = computed<SelectOption<number>[]>(() =>
  menuStore.categories.map((cat) => ({ label: cat.name, value: cat.id })),
)

const categoryItemCount = (categoryId: number) =>
  menuStore.items.filter((i) => i.category_id === categoryId).length

const openCategoriesModal = () => {
  newCategoryName.value = ''
  editingCategoryId.value = null
  editingCategoryName.value = ''
  isCategoriesOpen.value = true
}

const handleCreateCategory = async () => {
  const clean = newCategoryName.value.trim()
  if (!clean) return
  isSavingCategory.value = true
  try {
    const ok = await menuStore.saveCategory(clean)
    if (ok) newCategoryName.value = ''
  } finally {
    isSavingCategory.value = false
  }
}

const startEditCategory = (id: number, name: string) => {
  editingCategoryId.value = id
  editingCategoryName.value = name
}

const handleUpdateCategory = async (categoryId: number) => {
  const clean = editingCategoryName.value.trim()
  if (!clean) return
  isSavingCategory.value = true
  try {
    const ok = await menuStore.saveCategory(clean, categoryId)
    if (ok) editingCategoryId.value = null
  } finally {
    isSavingCategory.value = false
  }
}

const handleDeleteCategory = async (categoryId: number) => {
  isSavingCategory.value = true
  try {
    const ok = await menuStore.deleteCategory(categoryId)
    if (ok && categoryFilter.value === categoryId) {
      categoryFilter.value = null
    }
  } finally {
    isSavingCategory.value = false
  }
}

const handleDeleteDish = async () => {
  if (!form.id) return
  isDeletingDish.value = true
  try {
    const ok = await menuStore.deleteItem(form.id)
    if (ok) {
      revokePreviewObjectUrl()
      isEditorOpen.value = false
    }
  } finally {
    isDeletingDish.value = false
  }
}

const saveDish = async () => {
  const cleanName = form.name.trim()
  const numericPrice = Number(form.price)
  formErrors.name = cleanName ? '' : 'Please enter a dish name.'
  formErrors.price =
    Number.isFinite(numericPrice) && numericPrice > 0
      ? ''
      : 'Please enter a valid price greater than ₱0.'

  if (formErrors.name || formErrors.price) return

  isSaving.value = true
  try {
    const rawStock = String(form.daily_stock ?? '').trim()
    const parsedStock = rawStock === '' ? null : Math.max(0, Math.floor(Number(rawStock)))
    const rawDefaultStock = String(form.default_daily_stock ?? '').trim()
    const parsedDefaultStock =
      rawDefaultStock === '' ? null : Math.max(0, Math.floor(Number(rawDefaultStock)))
    const ok = await menuStore.saveItem(
      {
        id: form.id,
        name: cleanName,
        category_id: form.category_id,
        price: numericPrice,
        description: form.description,
        is_popular: form.is_popular,
        daily_stock: parsedStock,
        default_daily_stock: parsedDefaultStock,
        low_stock_threshold: Math.max(1, Math.floor(Number(form.low_stock_threshold) || 5)),
        image: form.image,
      },
      selectedImageFile.value,
    )
    if (ok) {
      revokePreviewObjectUrl()
      isEditorOpen.value = false
    }
  } finally {
    isSaving.value = false
  }
}
</script>
