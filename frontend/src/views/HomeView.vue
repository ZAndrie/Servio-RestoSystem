<template>
  <div class="servio-site min-h-[100dvh] flex flex-col bg-[var(--color-bg)] text-[var(--color-ink)]">
    <HomeHeader :section-links="sectionLinks" />

    <!-- Fixed Masthead Offset -->
    <div class="h-[64px] shrink-0" aria-hidden="true" />

    <main id="main-content" tabindex="-1" class="flex-1 focus:outline-none">
      <!-- 1. HERO — CENTERED RESTAURANT OVERVIEW OVER NATURAL DINING ROOM PHOTO -->
      <section class="relative overflow-hidden bg-[#0C0D0F] border-b border-[var(--color-line)] pt-[clamp(2rem,5dvh,4.75rem)] pb-[clamp(2rem,5dvh,4rem)]">
        <!-- Self-Hosted Restaurant Dining Room Photo (Natural Color Kept As-Is) -->
        <img
          src="/dining-room-bg.jpg"
          alt=""
          aria-hidden="true"
          class="absolute inset-0 w-full h-full object-cover object-[35%_48%] select-none pointer-events-none"
          loading="eager"
          decoding="async"
        />
        <div class="site-hero-scrim absolute inset-0 pointer-events-none" aria-hidden="true" />

        <div class="relative z-10 max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 text-center space-y-6">
          <div class="inline-flex items-center gap-2 px-3 py-1.5 rounded-[var(--radius-pill)] bg-black/45 backdrop-blur-md border border-white/15 text-xs font-semibold text-white">
            <span class="w-1.5 h-1.5 rounded-full bg-[var(--color-accent-bright)]" aria-hidden="true" />
            <span>For Restaurants &amp; Cafés · <span class="text-[var(--color-accent-bright)]">Works on Store Wi-Fi</span></span>
          </div>

          <h1 class="site-display-hero text-white max-w-3xl mx-auto drop-shadow-xs">
            Complete dining floor, counter pay, and kitchen coordination.
          </h1>

          <p class="text-base sm:text-[1.125rem] text-white/85 leading-relaxed max-w-[56ch] mx-auto text-pretty">
            Servio keeps servers, cashiers, cooks, and store owners on the same page during busy hours — taking orders, settling bills, and sending food to the line even without internet.
          </p>

          <div class="flex flex-wrap items-center justify-center gap-3 pt-1">
            <a
              href="#functions"
              class="min-h-[46px] px-5 rounded-[var(--radius-input)] bg-[var(--color-accent)] hover:bg-[var(--color-accent-hover)] text-white text-sm sm:text-base font-semibold inline-flex items-center gap-2 shadow-lg transition-ui"
            >
              <span>See How It Works</span>
              <BaseIcon name="chevron-down" :size="16" />
            </a>

            <a
              href="#roles"
              class="min-h-[46px] px-5 rounded-[var(--radius-input)] bg-black/40 hover:bg-black/60 backdrop-blur-md border border-white/25 text-white text-sm sm:text-base font-semibold inline-flex items-center transition-ui"
            >
              For Every Staff Role
            </a>
          </div>

          <!-- Concise Centered Summary Bar -->
          <dl class="pt-6 border-t border-white/15 max-w-2xl mx-auto grid grid-cols-1 sm:grid-cols-3 gap-5 sm:gap-6">
            <div>
              <dt class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-accent-bright)]">Order Flow</dt>
              <dd class="mt-1 text-sm font-semibold text-white">Pay Before Cooking</dd>
            </div>
            <div>
              <dt class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-accent-bright)]">Team Access</dt>
              <dd class="mt-1 text-sm font-semibold text-white">Servers · Kitchen · Owners</dd>
            </div>
            <div>
              <dt class="text-[11px] font-semibold uppercase tracking-wider text-[var(--color-accent-bright)]">Reliability</dt>
              <dd class="mt-1 text-sm font-semibold text-white">Runs on Store Wi-Fi</dd>
            </div>
          </dl>
        </div>

        <!-- Self-Hosted Editorial Dining Gallery Row -->
        <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-10 sm:mt-12">
          <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
            <figure
              v-for="dish in restaurantHighlights"
              :key="dish.title"
              class="group relative aspect-[16/10] rounded-[10px] overflow-hidden bg-[#121417] border border-white/15 shadow-[0_14px_30px_rgba(0,0,0,0.45)]"
            >
              <img
                :src="dish.image"
                :alt="dish.alt"
                :class="[
                  'w-full h-full object-cover transition-transform duration-500 ease-out',
                  dish.imgClass || 'object-center group-hover:scale-[1.03]',
                ]"
                loading="eager"
              />
              <div
                class="pointer-events-none absolute inset-0 bg-gradient-to-t from-[#0b0d0f]/90 via-[#0b0d0f]/20 to-transparent"
              />
              <figcaption class="absolute inset-x-0 bottom-0 px-2.5 sm:px-3.5 py-2 sm:py-2.5 flex items-baseline justify-between gap-2">
                <span class="text-xs sm:text-[13px] font-semibold text-white tracking-[-0.01em] truncate drop-shadow-sm">
                  {{ dish.title }}
                </span>
                <span class="hidden sm:inline text-[11px] font-medium text-orange-300/95 shrink-0">
                  {{ dish.category }}
                </span>
              </figcaption>
            </figure>
          </div>
        </div>
      </section>

      <!-- 2. HOW IT WORKS & CORE FEATURES -->
      <section id="functions" class="scroll-mt-24 py-14 sm:py-20 bg-[var(--color-surface)] border-b border-[var(--color-line)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-12">
          <!-- Section Header -->
          <div class="flex flex-col lg:flex-row lg:items-end justify-between gap-6">
            <div class="space-y-2.5 max-w-2xl">
              <div class="inline-flex items-center gap-2 px-3 py-1 rounded-[var(--radius-pill)] bg-[var(--color-accent-subtle)] border border-[var(--color-accent)]/20">
                <span class="w-1.5 h-1.5 rounded-full bg-[var(--color-accent)]" aria-hidden="true" />
                <span class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
                  How Servio Works
                </span>
              </div>
              <h2 class="site-display-xl text-[var(--color-ink)]">
                Four simple steps from table greeting to warm plates.
              </h2>
            </div>

            <div class="space-y-2.5 max-w-[44ch]">
              <p class="text-sm sm:text-[15px] text-[var(--color-muted)] leading-relaxed">
                Every tablet, counter computer, and kitchen screen updates together automatically—no paper slips or shouted orders needed.
              </p>
              <div class="inline-flex items-center gap-2 text-xs font-semibold text-[var(--color-ink)]">
                <span class="px-2 py-0.5 rounded-[6px] bg-[var(--color-ink)] text-[var(--color-surface)]">
                  Pay First, Dine After
                </span>
                <span class="text-[var(--color-muted)]">
                  Kitchen cooks only confirmed, paid tickets
                </span>
              </div>
            </div>
          </div>

          <!-- Connected 4-Step Service Timeline Band -->
          <div class="relative rounded-[16px] bg-[var(--color-bg)] border border-[var(--color-line)] p-4 sm:p-6 lg:p-7">
            <!-- Horizontal Connector Rail (Desktop) -->
            <div
              class="hidden lg:block absolute left-14 right-14 top-[58px] h-px bg-gradient-to-r from-[var(--color-accent)]/25 via-[var(--color-accent)]/55 to-[var(--color-accent)]/25 pointer-events-none"
              aria-hidden="true"
            />

            <ol class="relative grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4 lg:gap-5">
              <li
                v-for="(stage, idx) in serviceSteps"
                :key="stage.step"
                class="relative flex"
              >
                <button
                  type="button"
                  :aria-pressed="selectedServiceStep === stage.step"
                  class="group relative w-full text-left rounded-[var(--radius-card)] p-5 flex flex-col justify-between gap-4 border transition-all duration-200 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-[var(--color-accent)]"
                  :class="
                    selectedServiceStep === stage.step
                      ? 'bg-[var(--color-surface)] border-[var(--color-accent)] ring-2 ring-[var(--color-accent)]/15 shadow-[0_14px_30px_-14px_rgb(12_13_18_/_0.16)] -translate-y-0.5'
                      : 'bg-[var(--color-surface)] border-[var(--color-line)] shadow-[var(--shadow-card)] hover:border-[var(--color-accent)]/45 hover:shadow-[0_12px_26px_-14px_rgb(12_13_18_/_0.14)] hover:-translate-y-0.5'
                  "
                  @click="toggleServiceStep(stage.step)"
                >
                  <!-- Active Top Accent Strip -->
                  <span
                    class="absolute inset-x-4 top-0 h-[2.5px] rounded-b-full transition-opacity duration-200"
                    :class="
                      selectedServiceStep === stage.step
                        ? 'bg-[var(--color-accent)] opacity-100'
                        : 'bg-[var(--color-accent)]/70 opacity-0 group-hover:opacity-100'
                    "
                    aria-hidden="true"
                  />

                  <div class="space-y-3.5">
                    <!-- Step Number + Icon + Station Label -->
                    <div class="flex items-center justify-between gap-2">
                      <div class="flex items-center gap-2.5">
                        <span
                          class="w-9 h-9 rounded-[9px] border flex items-center justify-center transition-colors"
                          :class="
                            selectedServiceStep === stage.step
                              ? 'bg-[var(--color-accent)] border-[var(--color-accent)] text-[var(--color-surface)]'
                              : 'bg-[var(--color-accent-subtle)] border-[var(--color-accent)]/20 text-[var(--color-accent)] group-hover:bg-[var(--color-accent)] group-hover:border-[var(--color-accent)] group-hover:text-[var(--color-surface)]'
                          "
                        >
                          <BaseIcon :name="stage.icon" :size="17" />
                        </span>
                        <span class="font-mono text-xs font-bold tracking-tight text-[var(--color-accent)]">
                          STEP {{ stage.step }}
                        </span>
                      </div>
                      <span class="text-[11px] font-semibold px-2 py-0.5 rounded-[var(--radius-pill)] bg-[var(--color-bg)] border border-[var(--color-line)] text-[var(--color-muted)]">
                        {{ stage.place }}
                      </span>
                    </div>

                    <div class="space-y-1.5">
                      <h3 class="text-[15px] font-bold text-[var(--color-ink)] leading-snug">
                        {{ stage.title }}
                      </h3>
                      <p class="text-[13.5px] text-[var(--color-muted)] leading-relaxed">
                        {{ stage.detail }}
                      </p>
                    </div>
                  </div>

                  <!-- Status Handoff Footer -->
                  <div class="pt-3 border-t border-[var(--color-line)]/80 flex items-center justify-between gap-2">
                    <span class="inline-flex items-center gap-1.5 text-[11px] font-semibold text-[var(--color-ink)]">
                      <span
                        class="w-1.5 h-1.5 rounded-full"
                        :class="stage.step === '02' ? 'bg-[var(--color-accent)]' : 'bg-[var(--color-ink)]/45'"
                        aria-hidden="true"
                      />
                      {{ stage.handoff }}
                    </span>
                    <span
                      class="text-[11px] font-semibold transition-colors"
                      :class="
                        selectedServiceStep === stage.step
                          ? 'text-[var(--color-accent)]'
                          : 'text-[var(--color-muted)] group-hover:text-[var(--color-accent)]'
                      "
                    >
                      {{ selectedServiceStep === stage.step ? 'Highlighted' : 'See tools' }}
                    </span>
                  </div>
                </button>

                <!-- Directional Step Arrow Between Cards (Desktop) -->
                <span
                  v-if="idx < serviceSteps.length - 1"
                  class="hidden lg:inline-flex items-center justify-center w-6 h-6 rounded-full bg-[var(--color-surface)] border border-[var(--color-line-strong)] text-[var(--color-accent)] shadow-xs absolute -right-[22px] top-[32px] z-10 pointer-events-none"
                  aria-hidden="true"
                >
                  <BaseIcon name="chevron-right" :size="13" />
                </span>
              </li>
            </ol>
          </div>

          <!-- Core Capabilities Bento Grid -->
          <div class="space-y-5">
            <div class="flex flex-wrap items-center justify-between gap-3">
              <div class="space-y-0.5">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
                  Core Capabilities
                </p>
                <h3 class="text-lg sm:text-xl font-bold text-[var(--color-ink)] tracking-tight">
                  Everything your dining floor, counter, and kitchen need
                </h3>
              </div>

              <div class="flex items-center gap-2">
                <span
                  v-if="activeServiceStepObj"
                  class="text-xs font-semibold text-[var(--color-accent)] bg-[var(--color-accent-subtle)] border border-[var(--color-accent)]/25 px-3 py-1 rounded-[var(--radius-pill)]"
                >
                  Highlighting Step {{ activeServiceStepObj.step }} · {{ activeServiceStepObj.place }}
                </span>
                <button
                  v-if="selectedServiceStep"
                  type="button"
                  class="text-xs font-semibold text-[var(--color-ink)] hover:text-[var(--color-accent)] px-2.5 py-1 rounded-[var(--radius-pill)] border border-[var(--color-line)] hover:border-[var(--color-accent)]/40 transition-ui cursor-pointer"
                  @click="selectedServiceStep = null"
                >
                  Show all
                </button>
                <span
                  v-else
                  class="hidden sm:inline text-xs text-[var(--color-muted)]"
                >
                  Click any step above to spotlight its tools
                </span>
              </div>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4 sm:gap-5">
              <article
                v-for="feature in restaurantFeatures"
                :key="feature.tag"
                class="group relative rounded-[var(--radius-card)] bg-[var(--color-surface)] border p-6 flex flex-col justify-between gap-5 transition-all duration-200"
                :class="
                  isFeatureHighlighted(feature.tag)
                    ? 'border-[var(--color-accent)] ring-2 ring-[var(--color-accent)]/12 shadow-[0_14px_30px_-16px_rgb(12_13_18_/_0.16)] -translate-y-0.5'
                    : selectedServiceStep
                      ? 'border-[var(--color-line)] opacity-55 hover:opacity-100 hover:border-[var(--color-line-strong)]'
                      : 'border-[var(--color-line)] shadow-[var(--shadow-card)] hover:border-[var(--color-accent)]/40 hover:shadow-[0_12px_28px_-14px_rgb(12_13_18_/_0.12)] hover:-translate-y-0.5'
                "
              >
                <div class="space-y-4">
                  <div class="flex items-center justify-between gap-3">
                    <div
                      class="w-10 h-10 rounded-[10px] border flex items-center justify-center transition-colors"
                      :class="
                        isFeatureHighlighted(feature.tag)
                          ? 'bg-[var(--color-accent)] border-[var(--color-accent)] text-[var(--color-surface)]'
                          : 'bg-[var(--color-accent-subtle)] border-[var(--color-accent)]/20 text-[var(--color-accent)] group-hover:bg-[var(--color-accent)] group-hover:border-[var(--color-accent)] group-hover:text-[var(--color-surface)]'
                      "
                    >
                      <BaseIcon :name="feature.icon" :size="19" />
                    </div>
                    <span
                      class="text-xs font-semibold px-2.5 py-0.5 rounded-[var(--radius-pill)] border transition-colors"
                      :class="
                        isFeatureHighlighted(feature.tag)
                          ? 'bg-[var(--color-accent-subtle)] border-[var(--color-accent)]/30 text-[var(--color-accent)]'
                          : 'bg-[var(--color-bg)] border-[var(--color-line)] text-[var(--color-muted)]'
                      "
                    >
                      {{ feature.tag }}
                    </span>
                  </div>

                  <div class="space-y-1.5">
                    <h4 class="site-display-md text-[var(--color-ink)]">
                      {{ feature.title }}
                    </h4>
                    <p class="text-sm text-[var(--color-muted)] leading-relaxed">
                      {{ feature.description }}
                    </p>
                  </div>
                </div>

                <ul class="space-y-2 pt-4 border-t border-[var(--color-line)] text-[13px] text-[var(--color-ink)]">
                  <li
                    v-for="item in feature.highlights"
                    :key="item"
                    class="flex items-start gap-2.5"
                  >
                    <span
                      class="w-4 h-4 rounded-full bg-[var(--color-accent-subtle)] text-[var(--color-accent)] inline-flex items-center justify-center shrink-0 mt-0.5"
                      aria-hidden="true"
                    >
                      <BaseIcon name="check" :size="11" :stroke-width="2.4" />
                    </span>
                    <span class="leading-snug">{{ item }}</span>
                  </li>
                </ul>
              </article>
            </div>
          </div>
        </div>
      </section>

      <!-- 3. STAFF GUIDE BY ROLE -->
      <section id="roles" class="scroll-mt-24 py-12 sm:py-16 bg-[var(--color-bg)] border-b border-[var(--color-line)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-7">
          <div class="flex flex-col md:flex-row md:items-end justify-between gap-4">
            <div class="space-y-1.5 max-w-2xl">
              <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
                Staff Guide
              </p>
              <h2 class="site-display-xl text-[var(--color-ink)]">
                Clear tools built for everyone on shift.
              </h2>
            </div>

            <div
              role="tablist"
              aria-label="Staff role stations"
              class="inline-flex flex-wrap p-1 rounded-[10px] bg-[var(--color-surface-alt)] border border-[var(--color-line)] gap-1 self-start md:self-auto"
            >
              <button
                v-for="station in roleWorkspaces"
                :key="station.id"
                type="button"
                role="tab"
                :aria-selected="activeRoleId === station.id"
                class="min-h-[38px] px-3.5 rounded-[7px] text-sm font-semibold transition-ui cursor-pointer"
                :class="
                  activeRoleId === station.id
                    ? 'bg-[var(--color-accent)] text-white shadow-[var(--shadow-card)]'
                    : 'text-[var(--color-muted)] hover:text-[var(--color-ink)]'
                "
                @click="activeRoleId = station.id"
              >
                {{ station.tabLabel }}
              </button>
            </div>
          </div>

          <div class="rounded-[var(--radius-card)] bg-[var(--color-surface)] border border-[var(--color-line)] shadow-[var(--shadow-card)] overflow-hidden grid grid-cols-1 lg:grid-cols-12">
            <!-- Left: Daily Hospitality Tasks -->
            <div class="lg:col-span-7 p-6 sm:p-8 space-y-5">
              <div class="flex flex-wrap items-center gap-2.5">
                <span class="px-2.5 py-1 rounded-[6px] bg-[var(--color-accent-subtle)] text-[var(--color-accent)] text-xs font-bold">
                  {{ activeRole.areaLabel }}
                </span>
                <span class="text-xs font-medium text-[var(--color-muted)]">
                  {{ activeRole.deviceNote }}
                </span>
              </div>

              <div class="space-y-2">
                <h3 class="site-display-xl text-[var(--color-ink)]">
                  {{ activeRole.headline }}
                </h3>
                <p class="text-sm sm:text-base text-[var(--color-muted)] leading-relaxed max-w-[58ch]">
                  {{ activeRole.summary }}
                </p>
              </div>

              <div class="space-y-2.5 pt-2">
                <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-muted)]">
                  What They Handle On Shift
                </p>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                  <div
                    v-for="task in activeRole.tasks"
                    :key="task.title"
                    class="rounded-[8px] bg-[var(--color-bg)] border border-[var(--color-line)] p-3.5 space-y-1"
                  >
                    <p class="text-sm font-semibold text-[var(--color-ink)]">{{ task.title }}</p>
                    <p class="text-xs text-[var(--color-muted)] leading-relaxed">{{ task.detail }}</p>
                  </div>
                </div>
              </div>
            </div>

            <!-- Right: Helpful Protections, Busy-Hour Benefits & Shift Entry -->
            <div class="lg:col-span-5 bg-[var(--color-bg)] border-t lg:border-t-0 lg:border-l border-[var(--color-line)] p-6 sm:p-8 flex flex-col justify-between gap-5">
              <div class="space-y-4">
                <div class="flex items-center justify-between border-b border-[var(--color-line)] pb-3">
                  <h4 class="text-sm font-bold text-[var(--color-ink)]">Helpful Protections</h4>
                  <span class="text-xs font-medium text-[var(--color-muted)]">Built-in safety</span>
                </div>

                <dl class="divide-y divide-[var(--color-line)] text-sm">
                  <div
                    v-for="rule in activeRole.protections"
                    :key="rule.label"
                    class="py-2.5 flex items-start justify-between gap-4"
                  >
                    <dt class="text-[var(--color-muted)]">{{ rule.label }}</dt>
                    <dd class="text-xs sm:text-[13px] font-semibold text-right text-[var(--color-ink)]">
                      {{ rule.value }}
                    </dd>
                  </div>
                </dl>
              </div>

              <!-- Human-Friendly Shift Benefits -->
              <div class="rounded-[10px] bg-[var(--color-surface)] border border-[var(--color-line)] p-4 space-y-2.5">
                <div class="flex items-center justify-between gap-2">
                  <p class="text-xs font-bold text-[var(--color-ink)]">On a busy shift, this gives your team:</p>
                  <span class="text-[11px] font-semibold text-[var(--color-accent)] shrink-0">{{ activeRole.deviceBadge }}</span>
                </div>

                <ul class="space-y-2 pt-2 border-t border-[var(--color-line)] text-xs text-[var(--color-muted)]">
                  <li
                    v-for="benefit in activeRole.benefits"
                    :key="benefit"
                    class="flex items-start gap-2"
                  >
                    <BaseIcon name="check" :size="14" custom-class="text-[var(--color-accent)] shrink-0 mt-0.5" />
                    <span class="text-[var(--color-ink)]">{{ benefit }}</span>
                  </li>
                </ul>
              </div>

              <div class="rounded-[8px] bg-[var(--color-surface)] border border-[var(--color-line)] p-4 flex items-center justify-between gap-3">
                <div class="min-w-0">
                  <p class="text-xs font-semibold text-[var(--color-ink)]">Ready to start a shift?</p>
                  <p class="text-xs text-[var(--color-muted)]">
                    Sign in to open the {{ activeRole.tabLabel }} view.
                  </p>
                </div>
                <router-link
                  :to="authStore.isAuthenticated ? workspacePath : '/login'"
                  class="min-h-[40px] px-3.5 rounded-[var(--radius-input)] bg-[var(--color-accent)] hover:bg-[var(--color-accent-hover)] text-white text-xs font-semibold inline-flex items-center gap-1.5 shrink-0 transition-ui"
                >
                  <span>{{ authStore.isAuthenticated ? `Open ${workspaceLabel}` : 'Open Shift Login' }}</span>
                  <BaseIcon name="chevron-right" :size="14" />
                </router-link>
              </div>
            </div>
          </div>
        </div>
      </section>

      <!-- 4. EVERYDAY RELIABILITY & COMMON QUESTIONS -->
      <section id="guide" class="scroll-mt-24 py-12 sm:py-16 bg-[var(--color-surface)]">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start">
          <!-- Reassuring Store Guarantees -->
          <div class="lg:col-span-5 space-y-5">
            <div class="space-y-1.5">
              <p class="text-xs font-semibold uppercase tracking-wider text-[var(--color-accent)]">
                Questions &amp; Answers
              </p>
              <h2 class="site-display-xl text-[var(--color-ink)]">
                Made for steady service during rush hour.
              </h2>
              <p class="text-sm sm:text-base text-[var(--color-muted)] leading-relaxed">
                Everything is kept straightforward so servers, cooks, and managers spend time caring for guests instead of troubleshooting screens.
              </p>
            </div>

            <div class="rounded-[var(--radius-card)] bg-[var(--color-bg)] border border-[var(--color-line)] divide-y divide-[var(--color-line)]">
              <div
                v-for="item in reliabilitySummary"
                :key="item.label"
                class="px-4 py-3 flex items-center justify-between gap-4 text-xs sm:text-sm"
              >
                <span class="text-[var(--color-muted)]">{{ item.label }}</span>
                <span class="font-semibold text-[var(--color-ink)] text-right">{{ item.value }}</span>
              </div>
            </div>
          </div>

          <!-- Interactive Operational FAQ -->
          <div class="lg:col-span-7">
            <HomeAccordion :items="commonQuestions" />
          </div>
        </div>
      </section>
    </main>

    <HomeFooter :section-links="sectionLinks" />
  </div>
</template>

<script setup lang="ts">
import '@/styles/publicSite.css'
import { ref, computed } from 'vue'
import { useAuthStore } from '@/stores/auth'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import HomeAccordion, { type AccordionItem } from '@/components/home/HomeAccordion.vue'
import HomeHeader, { type HomeSectionLink } from '@/components/home/HomeHeader.vue'
import HomeFooter from '@/components/home/HomeFooter.vue'

const authStore = useAuthStore()

const workspaceLabel = computed(() => {
  if (authStore.isAdmin) return 'Dashboard'
  if (authStore.isKitchen) return 'Kitchen Board'
  if (authStore.isCashier) return 'Pay Bill'
  return 'Dining Room'
})

const workspacePath = computed(() => {
  if (authStore.isAdmin) return '/admin/dashboard'
  if (authStore.isKitchen) return '/kitchen'
  if (authStore.isCashier) return '/payment'
  return '/tables'
})

interface RestaurantHighlight {
  title: string
  category: string
  image: string
  alt: string
  imgClass?: string
}

// Curated from the sharpest, highest-resolution authentic photos in public/ so the hero stays crisp on large displays
const restaurantHighlights: RestaurantHighlight[] = [
  {
    title: 'Sinigang na Baboy',
    category: 'Mains',
    image: '/Dishes/Sinigang na Baboy.jpg',
    alt: 'Tender pork ribs simmered in tamarind broth with kangkong, radish, and okra',
    imgClass: 'object-center group-hover:scale-[1.03]',
  },
  {
    title: 'Chicken Adobo',
    category: 'Mains',
    image: '/Dishes/Chicken Adobo.jpg',
    alt: 'Braised chicken adobo glazed in soy sauce, vinegar, garlic, and bay leaves',
    imgClass: 'object-center group-hover:scale-[1.03]',
  },
  {
    title: 'Chicken Inasal',
    category: 'Grill',
    image: '/Dishes/Chicken Inasal.jpg',
    alt: 'Charcoal-grilled chicken inasal served over banana leaf with calamansi and chili',
    imgClass: 'object-[46%_46%] scale-[1.16] group-hover:scale-[1.20]',
  },
  {
    title: 'Flan de Queso',
    category: 'Desserts',
    image: '/Desserts/Flan de Queso.jpg',
    alt: 'Creamy baked custard flan topped with glossy golden caramel syrup',
    imgClass: 'object-[center_62%] group-hover:scale-[1.03]',
  },
]

const sectionLinks: HomeSectionLink[] = [
  { href: '#functions', label: 'How It Works' },
  { href: '#roles', label: 'Staff Guide' },
  { href: '#guide', label: 'Questions' },
]

interface ServiceStep {
  step: string
  icon: 'table' | 'credit-card' | 'cooking' | 'cloche'
  place: string
  title: string
  detail: string
  handoff: string
  relatedTags: string[]
}

const serviceSteps: ServiceStep[] = [
  {
    step: '01',
    icon: 'table',
    place: 'Floor & Counter',
    title: 'Take dine-in or takeout orders',
    detail:
      'Tap an open table or start a takeout bag, choose dishes from live availability, and add notes like less spicy or no ice.',
    handoff: 'Draft Order',
    relatedTags: ['Tables', 'Menu'],
  },
  {
    step: '02',
    icon: 'credit-card',
    place: 'Checkout Desk',
    title: 'Verify bills & collect payment',
    detail:
      'Apply Senior Citizen, PWD, or store discounts in one tap, accept Cash, GCash, or Card (even split bills), and print a guest receipt.',
    handoff: 'Payment Confirmed',
    relatedTags: ['Discounts', 'Payments'],
  },
  {
    step: '03',
    icon: 'cooking',
    place: 'Kitchen Screen',
    title: 'Prepare paid orders in sequence',
    detail:
      'Confirmed orders appear on the kitchen board oldest-first with clear dish counts and prep notes—without any price clutter.',
    handoff: 'Kitchen Queue',
    relatedTags: ['Kitchen'],
  },
  {
    step: '04',
    icon: 'cloche',
    place: 'Service & Close',
    title: 'Serve hot & review daily totals',
    detail:
      'Servers spot ready dishes for pickup, clear tables when guests finish, and owners see daily earnings by payment method.',
    handoff: 'Served & Closed',
    relatedTags: ['Reports', 'Tables'],
  },
]

const selectedServiceStep = ref<string | null>(null)

const activeServiceStepObj = computed(
  () => serviceSteps.find((s) => s.step === selectedServiceStep.value) ?? null,
)

const toggleServiceStep = (step: string) => {
  selectedServiceStep.value = selectedServiceStep.value === step ? null : step
}

const isFeatureHighlighted = (tag: string): boolean => {
  if (!activeServiceStepObj.value) return false
  return activeServiceStepObj.value.relatedTags.includes(tag)
}

interface RestaurantFeature {
  tag: string
  icon: 'table' | 'dish' | 'receipt' | 'credit-card' | 'cooking' | 'bar-chart'
  title: string
  description: string
  highlights: string[]
}

const restaurantFeatures: RestaurantFeature[] = [
  {
    tag: 'Tables',
    icon: 'table',
    title: 'Dining Room & Takeout View',
    description:
      'See open and occupied tables at a glance so hosts and servers seat guests faster.',
    highlights: [
      'Visual floor map showing open vs. occupied tables',
      'Stops two servers from accidentally booking the same table',
      'Direct Takeout ticket option with optional guest name',
    ],
  },
  {
    tag: 'Menu',
    icon: 'dish',
    title: 'Fast Menu & Sold-Out Updates',
    description:
      'Browse Dishes, Desserts, and Drinks comfortably from tablets or counter screens.',
    highlights: [
      'Quick category tabs and instant dish search bar',
      'Marking a dish sold out hides it from ordering right away',
      'Add kitchen notes or extra food orders for seated tables',
    ],
  },
  {
    tag: 'Discounts',
    icon: 'receipt',
    title: 'Senior, PWD & Promo Savings',
    description:
      'Clean Philippine tax and statutory discount calculations built right into checkout.',
    highlights: [
      'Clear 12% VAT breakdown shown on standard guest bills',
      'One-tap 20% Senior Citizen & PWD discount with VAT removed',
      'Optional flat or percentage promos applied before payment',
    ],
  },
  {
    tag: 'Payments',
    icon: 'credit-card',
    title: 'Cash, GCash, Card & Split Bills',
    description:
      'Flexible counter payments designed for fast change calculation and neat receipts.',
    highlights: [
      'Quick Philippine bill buttons with instant change shown',
      'Split one bill across Cash, GCash, and Card with reference notes',
      'One-click printing formatted for standard 80mm thermal paper',
    ],
  },
  {
    tag: 'Kitchen',
    icon: 'cooking',
    title: 'Focused, Easy-to-Read Kitchen Board',
    description:
      'A dark, glare-free kitchen screen designed to stay legible from across the pass.',
    highlights: [
      'Shows paid orders only so unpaid drafts never waste ingredients',
      'Displays dish quantities and notes cleanly with zero prices',
      'Simple step buttons move dishes smoothly from cooking to ready',
    ],
  },
  {
    tag: 'Reports',
    icon: 'bar-chart',
    title: 'Daily Sales, Refunds & Team Controls',
    description:
      'Clear daily totals, menu editing, and staff access controls for owners and managers.',
    highlights: [
      'Sales summaries split cleanly by Dine-in, Takeout, and payment type',
      'Track top-selling dishes and process noted refunds carefully',
      'Update prices, upload dish photos, and deactivate old staff logins',
    ],
  },
]

interface RoleWorkspace {
  id: 'hostess' | 'cashier' | 'kitchen' | 'admin'
  tabLabel: string
  areaLabel: string
  deviceNote: string
  deviceBadge: string
  benefits: string[]
  headline: string
  summary: string
  tasks: { title: string; detail: string }[]
  protections: { label: string; value: string }[]
}

const roleWorkspaces: RoleWorkspace[] = [
  {
    id: 'hostess',
    tabLabel: 'Hostess',
    areaLabel: 'Dining Room Floor',
    deviceNote: 'Used on floor tablets and host stands',
    deviceBadge: 'Dining Floor',
    benefits: [
      'See open and seated tables at a glance without checking the counter',
      'Send dine-in or add-on orders straight from the table with dish notes',
      'Spot ready-to-serve meals and clear tables cleanly once guests leave',
    ],
    headline: 'Seat guests, take orders, and keep tables moving.',
    summary:
      'Hostesses manage dining-room seating, take table orders with custom guest notes, track ready meals from the kitchen pass, and free tables once parties finish.',
    tasks: [
      {
        title: 'Seat Open Tables',
        detail: 'Pick any open table on the floor plan to welcome new guests.',
      },
      {
        title: 'Take Table Orders',
        detail: 'Tap menu items and add kitchen notes before handing off to the cashier.',
      },
      {
        title: 'Serve Ready Plates',
        detail: 'See finished meals and mark table orders as served right away.',
      },
      {
        title: 'Add Extras & Clear',
        detail: 'Add extra dishes mid-meal and clear tables once guests finish.',
      },
    ],
    protections: [
      { label: 'Payment totals', value: 'Handled by Cashier' },
      { label: 'Sold-out dishes', value: 'Locked automatically' },
      { label: 'Double-seating', value: 'Protected per table' },
      { label: 'Table release', value: 'Blocks active cooking' },
    ],
  },
  {
    id: 'cashier',
    tabLabel: 'Cashier',
    areaLabel: 'Counter & Billing',
    deviceNote: 'Used on counter computers and payment terminals',
    deviceBadge: 'Counter Pay',
    benefits: [
      'One-tap Philippine bill buttons (₱1,000, ₱500, Exact) for fast change',
      'Automatic VAT & 20% Senior/PWD discount calculation with zero manual math',
      'Tidy printed counter receipts for Cash, GCash, Card, and split bills',
    ],
    headline: 'Collect counter payments cleanly before dishes cook.',
    summary:
      'Cashiers handle takeout orders, apply Senior Citizen, PWD, or promo discounts, settle Cash, GCash, Card, or split bills, and print tidy 80mm counter receipts.',
    tasks: [
      {
        title: 'Review Unpaid Bills',
        detail: 'See table and takeout orders waiting at the counter for payment.',
      },
      {
        title: 'Settle Payment Upfront',
        detail: 'Accept Cash, GCash, Card, or split payments before firing to cooks.',
      },
      {
        title: 'Take Counter Takeout',
        detail: 'Ring up walk-in takeout orders and apply approved discounts fast.',
      },
      {
        title: 'Print Neat Receipts',
        detail: 'Issue itemized 80mm customer slips with exact change calculations.',
      },
    ],
    protections: [
      { label: 'Double-tap safety', value: 'Prevents duplicate bills' },
      { label: 'Paid refunds', value: 'Restricted to Admin' },
      { label: 'Kitchen dispatch', value: 'Fires only after payment' },
      { label: 'Order changes', value: 'Locked once settled' },
    ],
  },
  {
    id: 'kitchen',
    tabLabel: 'Kitchen Team',
    areaLabel: 'Kitchen Pass',
    deviceNote: 'Used on kitchen display screens and tablets',
    deviceBadge: 'Kitchen Line',
    benefits: [
      'High-contrast dark display built to read comfortably near warm kitchen lighting',
      'Special guest requests (like “less spicy” or “no peanuts”) stand out clearly',
      'Wait timers let cooks prioritize the oldest tickets first during rush hours',
    ],
    headline: 'Focus strictly on cooking queues and dish notes.',
    summary:
      'Kitchen screens refresh automatically every few seconds, arranging confirmed paid tickets from oldest to newest so dishes leave the kitchen in steady rhythm.',
    tasks: [
      {
        title: 'See Confirmed Orders Only',
        detail: 'Only orders with completed payment reach the screen—zero wasted prep on drafts.',
      },
      {
        title: 'Check Cooking Notes Fast',
        detail: 'Dish counts and custom instructions sit neatly under each plate.',
      },
      {
        title: 'Tap Forward to Ready',
        detail: 'Move tickets clearly from New to Cooking to Ready without accidental mix-ups.',
      },
      {
        title: 'Keep Pickup Pass Tidy',
        detail: 'Finished plates stay visible in Ready until floor staff pick them up.',
      },
    ],
    protections: [
      { label: 'Price clutter', value: 'Hidden from kitchen screens' },
      { label: 'Unpaid orders', value: 'Held back until settled' },
      { label: 'Other screens', value: 'Focused on kitchen tasks' },
      { label: 'Live updates', value: 'Refreshes hands-free' },
    ],
  },
  {
    id: 'admin',
    tabLabel: 'Store Owners',
    areaLabel: 'Owner & Manager',
    deviceNote: 'Used on office laptops, desktops, or tablets',
    deviceBadge: 'Back Office',
    benefits: [
      'Compare Dine-in vs. Takeout sales and see best-selling dishes in seconds',
      'Adjust menu prices, swap food photos, or mark dishes sold out mid-shift',
      'Keep clear notes on every discount, order edit, and refund handled on shift',
    ],
    headline: 'Keep track of daily earnings, menu stock, and staff accounts.',
    summary:
      'Owners and managers get clear daily reports following Philippine store hours, update dishes on the fly, handle customer refunds safely, and manage team logins.',
    tasks: [
      {
        title: 'Check Daily Sales',
        detail: 'View sales across any date range broken down by Cash, GCash, and Card.',
      },
      {
        title: 'Update Menu & Stock',
        detail: 'Add categories, change prices, upload dish photos, or mark items sold out.',
      },
      {
        title: 'Handle Refunds Safely',
        detail: 'Process full or partial refunds while saving a clear note on why it happened.',
      },
      {
        title: 'Manage Team Logins',
        detail: 'Create staff accounts or turn off old logins without losing past sales records.',
      },
    ],
    protections: [
      { label: 'Store calendar', value: 'Philippine daily time' },
      { label: 'Past sales safety', value: 'Preserved when staff leave' },
      { label: 'Full store access', value: 'Dining, Kitchen & Reports' },
      { label: 'Activity record', value: 'Notes saved on refunds' },
    ],
  },
]

const activeRoleId = ref<RoleWorkspace['id']>('hostess')
const activeRole = computed(
  () => roleWorkspaces.find((r) => r.id === activeRoleId.value) ?? roleWorkspaces[0]!,
)

const reliabilitySummary = [
  { label: 'If store internet drops', value: 'Keeps working on Wi-Fi' },
  { label: 'Separate staff views', value: 'Tailored per job role' },
  { label: 'Accidental double-taps', value: 'Blocked automatically' },
  { label: 'Counter paper support', value: '80mm thermal receipts' },
]

const commonQuestions: AccordionItem[] = [
  {
    id: 'faq-offline',
    question: 'Does Servio keep working if our restaurant internet goes down?',
    answer:
      'Yes. Everything needed to run Servio lives right on your local store network, so dining tablets, counter computers, and the kitchen screen keep taking orders and settling bills over store Wi-Fi even during an internet outage.',
  },
  {
    id: 'faq-pay-first',
    question: 'Why does Servio ask for payment before sending orders to the kitchen?',
    answer:
      'Collecting payment upfront stops ingredients and cooking time from being wasted on cancelled orders. Once the bill is settled, the order appears automatically on the kitchen screen right away.',
  },
  {
    id: 'faq-bir-split',
    question: 'How does it handle Senior Citizen, PWD discounts, and split payments?',
    answer:
      'Selecting Senior Citizen or PWD automatically takes off the 12% VAT and applies the 20% discount down to the exact centavo. Guests can also split a bill across Cash, GCash, and Card with reference numbers noted for each payment.',
  },
  {
    id: 'faq-extra-food',
    question: 'Can seated guests order extra drinks or dishes after already paying?',
    answer:
      'Yes. Waiters can tap any seated table to start an Extra Food add-on order, collect payment for those added items, and send a fresh ticket to the kitchen without holding up dishes already cooking.',
  },
]
</script>
