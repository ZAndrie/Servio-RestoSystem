<template>
  <div
    ref="siteRootRef"
    class="servio-site min-h-[100dvh] flex flex-col bg-[var(--color-bg)] text-[var(--color-ink)]"
  >
    <HomeHeader :section-links="sectionLinks" />

    <!-- GSAP Showcase Global Scroll Progress Ribbon -->
    <div ref="progressBarRef" class="gsap-progress-bar" aria-hidden="true" />

    <!-- Fixed Masthead Offset -->
    <div class="h-[68px] sm:h-[72px] shrink-0" aria-hidden="true" />

    <main id="main-content" tabindex="-1" class="flex-1 focus:outline-none">
      <!-- 1. HERO WITH EXAGGERATED SPLIT-WORD ENTRANCE + SCRUBBED 3D PORTAL DISSOLUTION -->
      <section
        ref="heroSectionRef"
        class="relative pt-12 sm:pt-16 lg:pt-24 pb-20 sm:pb-28 lg:pb-32 overflow-x-clip"
      >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-10 lg:gap-14 items-center">
          <!-- Left Editorial Column -->
          <div class="lg:col-span-7 space-y-7 gsap-perspective">
            <p class="js-hero-eyebrow site-section-label text-[var(--color-accent)]">
              For restaurants and eateries
            </p>

            <h1 class="site-display-hero text-[var(--color-ink)]">
              <span
                v-for="(word, idx) in heroTitleWords"
                :key="`hw-${idx}`"
                class="gsap-word-mask mr-[0.24em] last:mr-0"
              >
                <span class="js-hero-word gsap-word">{{ word }}</span>
              </span>
            </h1>

            <p class="js-hero-copy site-body-lg text-[var(--color-muted)] max-w-[46ch] text-pretty">
              Servio helps your team take food orders, accept payment at the counter, and let
              the kitchen know what to cook next — all without messy paper slips.
            </p>

            <div class="js-hero-actions flex flex-wrap items-center gap-3.5 pt-2">
              <router-link
                :to="authStore.isAuthenticated ? workspacePath : '/login'"
                class="min-h-[48px] px-6 rounded-[var(--radius-input)] bg-[var(--color-accent)] hover:bg-[var(--color-accent-hover)] text-[var(--color-surface)] text-base font-semibold inline-flex items-center gap-2 transition-colors"
              >
                <span>{{ authStore.isAuthenticated ? `Continue to ${workspaceLabel}` : 'Staff sign in' }}</span>
                <BaseIcon name="chevron-right" :size="17" />
              </router-link>

              <a
                href="#how-it-works"
                class="min-h-[48px] px-5 rounded-[var(--radius-input)] border border-[var(--color-line-strong)] bg-[var(--color-surface)] hover:bg-[var(--color-surface-alt)] text-[var(--color-ink)] text-base font-semibold inline-flex items-center transition-colors"
              >
                See how it works
              </a>
            </div>
          </div>

          <!-- Right Column: Clean Framed Hospitality Photo (No tilting) -->
          <div class="lg:col-span-5">
            <div ref="heroFrameRef" class="site-frame aspect-[4/3] shadow-[var(--shadow-float)] will-change-transform">
              <img
                ref="heroImgRef"
                src="/Dishes/Sinigang na Baboy.jpg"
                alt="A warm home-style Filipino meal served on a sunlit wooden dining table"
                width="640"
                height="480"
                class="w-full h-full object-cover will-change-transform"
                loading="eager"
              />
            </div>
          </div>
        </div>
      </section>

      <!-- 2. MINIMIZED CONTINUOUS SIDEWAYS MARQUEE RIBBON (3x per half so even 4K screens never show an empty tail) -->
      <section
        aria-hidden="true"
        class="py-3.5 sm:py-4 border-y border-[var(--color-line)] bg-[var(--color-surface-alt)] overflow-hidden select-none"
      >
        <div ref="marqueeTrackRef" class="gsap-marquee-ribbon flex w-max text-[var(--color-ink)]/85">
          <div
            v-for="half in 2"
            :key="`mq-${half}`"
            class="flex shrink-0 items-center gap-7 pr-7"
          >
            <template v-for="rep in 3" :key="`rep-${half}-${rep}`">
              <template v-for="(phrase, pIdx) in marqueePhrases" :key="`p-${half}-${rep}-${pIdx}`">
                <span>{{ phrase }}</span>
                <span class="text-[var(--color-accent)]">·</span>
              </template>
            </template>
          </div>
        </div>
      </section>

      <!-- 3. PINNED HORIZONTAL STORYBOOK — HOW IT WORKS (Smooth level glide, zero tilt) -->
      <section
        id="how-it-works"
        ref="stepsPinSectionRef"
        class="scroll-mt-24 py-16 sm:py-24 lg:min-h-[calc(100dvh-72px)] lg:py-16 lg:flex lg:flex-col lg:justify-center bg-[var(--color-surface)] border-b border-[var(--color-line)] overflow-x-clip"
      >
        <div class="max-w-7xl w-full mx-auto px-4 sm:px-6 lg:px-8 space-y-10 lg:space-y-12">
          <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-end">
            <div class="lg:col-span-7 space-y-2.5">
              <p class="js-steps-head site-section-label text-[var(--color-accent)]">
                How it works
              </p>
              <h2 class="js-steps-head site-display-xl text-[var(--color-ink)]">
                Four simple steps from table to kitchen.
              </h2>
            </div>
            <div class="lg:col-span-5 space-y-4">
              <p class="js-steps-head site-body-lg text-[var(--color-muted)] leading-relaxed">
                Everything moves in one clear order, so guests are served smoothly and nothing
                gets forgotten during busy hours.
              </p>
              <!-- Scrubbed Step Progress Meter -->
              <div class="hidden lg:flex items-center gap-3" aria-hidden="true">
                <span class="font-mono text-sm font-semibold text-[var(--color-muted)] tabular-nums">01</span>
                <div class="flex-1 h-1.5 rounded-full bg-[var(--color-line)] overflow-hidden">
                  <div
                    ref="stepsMeterRef"
                    class="h-full bg-[var(--color-accent)] origin-left scale-x-0"
                  />
                </div>
                <span class="font-mono text-sm font-semibold text-[var(--color-muted)] tabular-nums">04</span>
              </div>
            </div>
          </div>

          <!-- Horizontal Scrub Track on Desktop, Vertical Stack on Mobile -->
          <div class="overflow-visible pt-4 lg:pt-6">
            <ol
              ref="stepsTrackRef"
              class="grid grid-cols-1 sm:grid-cols-2 lg:flex lg:flex-nowrap gap-6 lg:gap-8"
            >
              <li
                v-for="step in serviceSteps"
                :key="step.num"
                class="js-step-card gsap-step-card lg:w-[44vw] lg:max-w-[560px] lg:shrink-0 rounded-[var(--radius-card)] bg-[var(--color-bg)] border border-[var(--color-line)] p-7 sm:p-9 lg:p-11 flex flex-col justify-between gap-8 min-h-[260px] lg:min-h-[340px]"
              >
                <div class="flex items-start justify-between gap-4">
                  <span class="js-step-num gsap-ghost-num text-[var(--color-accent)]/25 tabular-nums">
                    {{ step.num }}
                  </span>
                  <span class="font-mono text-sm font-bold text-[var(--color-accent)] px-3 py-1 rounded-[var(--radius-input)] bg-[var(--color-accent-subtle)] tabular-nums">
                    Step {{ step.num }}
                  </span>
                </div>

                <div class="space-y-3">
                  <h3 class="site-display-xl text-[var(--color-ink)]">
                    {{ step.title }}
                  </h3>
                  <p class="site-body-lg text-[var(--color-muted)] leading-relaxed max-w-[38ch]">
                    {{ step.desc }}
                  </p>
                </div>
              </li>
            </ol>
          </div>
        </div>
      </section>

      <!-- 4. FULL-BLEED DARK ESPRESSO CURTAIN BURST — WHAT IT HELPS WITH -->
      <section
        id="benefits"
        ref="benefitsWrapRef"
        class="scroll-mt-24 py-6 sm:py-10 bg-[var(--color-bg)] overflow-x-clip"
      >
        <div
          ref="benefitsCurtainRef"
          class="relative py-20 sm:py-28 lg:py-32 bg-[var(--color-sidebar)] text-[var(--color-sidebar-ink)] overflow-hidden will-change-transform"
        >
          <!-- Exaggerated Drifting Parallax Ghost Word Behind Section -->
          <div
            ref="benefitsGhostRef"
            aria-hidden="true"
            class="pointer-events-none select-none absolute -right-12 top-1/2 -translate-y-1/2 font-display font-bold text-[clamp(8rem,22vw,20rem)] leading-none text-[var(--color-sidebar-ink)]/[0.035] tracking-tighter will-change-transform"
          >
            Servio
          </div>

          <div class="relative z-10 max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 space-y-14">
            <div class="max-w-2xl space-y-2.5">
              <p class="js-benefits-eyebrow site-section-label text-[var(--color-kds-honey)]">
                What it helps with
              </p>
              <h2 class="site-display-xl text-[var(--color-sidebar-ink)]">
                <span
                  v-for="(word, idx) in benefitsTitleWords"
                  :key="`bw-${idx}`"
                  class="gsap-word-mask mr-[0.25em] last:mr-0"
                >
                  <span class="js-benefits-word gsap-word">{{ word }}</span>
                </span>
              </h2>
            </div>

            <div>
              <article
                v-for="(item, idx) in everydayBenefits"
                :key="item.title"
                class="js-benefit-row relative py-9 sm:py-11 grid grid-cols-1 lg:grid-cols-12 gap-4 lg:gap-8 items-baseline"
              >
                <!-- Scrub-drawn bronze hairline -->
                <div
                  class="js-benefit-rule absolute top-0 inset-x-0 h-px bg-[var(--color-kds-honey)]/45 origin-left"
                  aria-hidden="true"
                />

                <div class="js-benefit-left lg:col-span-5 flex items-baseline gap-4 will-change-transform">
                  <span class="font-mono text-lg font-bold text-[var(--color-kds-honey)] tabular-nums shrink-0">
                    0{{ idx + 1 }}
                  </span>
                  <h3 class="site-display-md text-[var(--color-sidebar-ink)]">
                    {{ item.title }}
                  </h3>
                </div>

                <p class="js-benefit-right lg:col-span-7 site-body-lg text-[var(--color-sidebar-muted)] leading-relaxed max-w-[54ch] will-change-transform">
                  {{ item.desc }}
                </p>
              </article>
            </div>
          </div>
        </div>
      </section>

      <!-- 5. COMMON QUESTIONS — 3D PERSPECTIVE ELASTIC CASCADE -->
      <section
        id="questions"
        ref="questionsSectionRef"
        class="scroll-mt-24 py-20 sm:py-28 bg-[var(--color-bg)] overflow-x-clip"
      >
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 lg:grid-cols-12 gap-8 lg:gap-12 items-start gsap-perspective">
          <div class="js-faq-intro lg:col-span-4 space-y-3 will-change-transform">
            <p class="site-section-label text-[var(--color-accent)]">
              Common questions
            </p>
            <h2 class="site-display-xl text-[var(--color-ink)]">
              Simple answers before you start.
            </h2>
            <p class="text-base text-[var(--color-muted)] leading-relaxed">
              Works on phones, tablets, and counter screens with large, easy-to-read text.
            </p>
            <div class="js-faq-cta pt-3">
              <router-link
                :to="authStore.isAuthenticated ? workspacePath : '/login'"
                class="min-h-[48px] px-5 rounded-[var(--radius-input)] bg-[var(--color-ink)] hover:bg-[var(--color-sidebar-surface)] text-[var(--color-surface)] text-base font-semibold inline-flex items-center gap-2 transition-colors"
              >
                <span>{{ authStore.isAuthenticated ? `Open ${workspaceLabel}` : 'Staff sign in' }}</span>
                <BaseIcon name="chevron-right" :size="16" />
              </router-link>
            </div>
          </div>

          <div ref="faqListRef" class="lg:col-span-8 gsap-perspective">
            <SiteAccordion :items="commonQuestions" />
          </div>
        </div>
      </section>
    </main>

    <HomeFooter :section-links="sectionLinks" />
  </div>
</template>

<script setup lang="ts">
import '@/styles/publicSite.css'
import { ref, computed, onMounted, onUnmounted, nextTick } from 'vue'
import { useAuthStore } from '@/stores/auth'
import { loadGsap, type GsapContext, type GsapMatchMedia } from '@/utils/gsap'
import BaseIcon from '@/components/icons/BaseIcon.vue'
import SiteAccordion, { type AccordionItem } from '@/components/site/SiteAccordion.vue'
import HomeHeader, { type HomeSectionLink } from '@/components/home/HomeHeader.vue'
import HomeFooter from '@/components/home/HomeFooter.vue'

const authStore = useAuthStore()

const siteRootRef = ref<HTMLElement | null>(null)
const progressBarRef = ref<HTMLElement | null>(null)
const heroSectionRef = ref<HTMLElement | null>(null)
const heroFrameRef = ref<HTMLElement | null>(null)
const heroImgRef = ref<HTMLImageElement | null>(null)
const marqueeTrackRef = ref<HTMLElement | null>(null)
const stepsPinSectionRef = ref<HTMLElement | null>(null)
const stepsTrackRef = ref<HTMLElement | null>(null)
const stepsMeterRef = ref<HTMLElement | null>(null)
const benefitsWrapRef = ref<HTMLElement | null>(null)
const benefitsCurtainRef = ref<HTMLElement | null>(null)
const benefitsGhostRef = ref<HTMLElement | null>(null)
const questionsSectionRef = ref<HTMLElement | null>(null)
const faqListRef = ref<HTMLElement | null>(null)

let gsapCtx: GsapContext | null = null
let gsapMM: GsapMatchMedia | null = null
let prevScrollBehavior = ''

const heroTitleWords = 'A calmer way to take orders and serve every table.'.split(' ')
const benefitsTitleWords = 'Less rushing. Fewer mistakes. Happier tables.'.split(' ')
const marqueePhrases = [
  'Seat',
  'Order',
  'Pay',
  'Serve',
  'Warm',
  'Clear',
  'No paper slips',
  'Happy tables',
  'Right on time',
]

const workspaceLabel = computed(() => {
  if (authStore.isAdmin) return 'Dashboard'
  if (authStore.isKitchen) return 'Kitchen Board'
  return 'Dining Room'
})

const workspacePath = computed(() => {
  if (authStore.isAdmin) return '/admin/dashboard'
  if (authStore.isKitchen) return '/kitchen'
  return '/tables'
})

const sectionLinks: HomeSectionLink[] = [
  { href: '#how-it-works', label: 'How it works' },
  { href: '#benefits', label: 'What it helps with' },
  { href: '#questions', label: 'Questions' },
]

const serviceSteps = [
  {
    num: '01',
    title: 'Seat your guests',
    desc: 'See which tables are open and which ones are taken at a single glance.',
  },
  {
    num: '02',
    title: 'Take the order',
    desc: 'Tap the dishes your guests want and add simple notes like "no onions" or "less ice."',
  },
  {
    num: '03',
    title: 'Accept payment',
    desc: 'Take cash, GCash, or card at the counter and hand the guest a neat printed receipt.',
  },
  {
    num: '04',
    title: 'Cook and serve',
    desc: 'Paid orders go straight to the kitchen right away so food comes out warm and on time.',
  },
]

const everydayBenefits = [
  {
    title: 'No lost paper slips',
    desc: 'Orders are written clearly on screen instead of hurried handwriting, so the kitchen always gets the right dish and every special request.',
  },
  {
    title: 'Faster, clearer checkout',
    desc: 'Totals and change are counted for you automatically, whether guests pay with cash, GCash, or card.',
  },
  {
    title: 'Easy to learn in minutes',
    desc: 'Large, clear buttons and plain words mean anyone on your team can pick it up quickly on a phone, tablet, or counter screen.',
  },
]

const commonQuestions: AccordionItem[] = [
  {
    id: 'faq-what-is-servio',
    question: 'What is Servio?',
    answer:
      'Servio is a simple restaurant tool that helps your team seat tables, take food orders, handle payments, and keep the kitchen in step — all in one clear place.',
  },
  {
    id: 'faq-easy-to-learn',
    question: 'Do I need technical training to use it?',
    answer:
      'No. Everything uses plain everyday words, large buttons, and clear steps so anyone can feel comfortable using it in just a few minutes.',
  },
  {
    id: 'faq-payment-methods',
    question: 'What ways can guests pay?',
    answer:
      'Guests can pay with cash, GCash, or card. For cash payments, Servio counts the exact change for you and prepares a neat printed receipt.',
  },
  {
    id: 'faq-special-requests',
    question: 'How do special food requests reach the kitchen?',
    answer:
      'When taking an order, you can type a short note next to any dish — like "less spicy" or "extra rice" — and it shows up clearly when the food is being prepared.',
  },
]

onMounted(async () => {
  await nextTick()
  const loaded = await loadGsap()
  if (!loaded || !siteRootRef.value) return

  const { gsap, ScrollTrigger } = loaded

  // Prevent CSS smooth-scroll from fighting ScrollTrigger pin/scrub math
  prevScrollBehavior = document.documentElement.style.scrollBehavior
  document.documentElement.style.scrollBehavior = 'auto'

  gsapMM = gsap.matchMedia()
  gsapMM.add(
    {
      isDesktop: '(min-width: 1024px)',
      isMobile: '(max-width: 1023px)',
      reduceMotion: '(prefers-reduced-motion: reduce)',
    },
    (context) => {
      const { isDesktop, reduceMotion } = context.conditions ?? {}
      if (reduceMotion) return

      gsapCtx = gsap.context(() => {
        // 1. GLOBAL SCROLL PROGRESS RIBBON
        if (progressBarRef.value) {
          gsap.to(progressBarRef.value, {
            scaleX: 1,
            ease: 'none',
            scrollTrigger: {
              trigger: siteRootRef.value,
              start: 'top top',
              end: 'bottom bottom',
              scrub: 0.25,
            },
          })
        }

        // 2. MINIMIZED CONTINUOUS SIDEWAYS MARQUEE (Seamless infinite loop across any viewport width)
        if (marqueeTrackRef.value) {
          gsap.fromTo(
            marqueeTrackRef.value,
            { xPercent: 0 },
            {
              xPercent: -50,
              duration: 54,
              ease: 'none',
              repeat: -1,
            },
          )
        }

        // 3. HERO ENTRANCE TIMELINE (Clean word rise + level clip-path wipe, zero tilt)
        const heroEntrance = gsap.timeline({ defaults: { ease: 'power4.out' } })
        heroEntrance
          .from('.js-hero-eyebrow', { y: 30, opacity: 0, duration: 0.7 })
          .from(
            '.js-hero-word',
            {
              yPercent: 120,
              opacity: 0,
              duration: 0.95,
              stagger: 0.05,
            },
            '-=0.45',
          )
          .from('.js-hero-copy', { y: 36, opacity: 0, duration: 0.8 }, '-=0.6')
          .from(
            '.js-hero-actions > *',
            {
              y: 28,
              scale: 0.9,
              opacity: 0,
              stagger: 0.12,
              duration: 0.7,
              ease: 'back.out(1.7)',
            },
            '-=0.5',
          )

        if (heroFrameRef.value && heroImgRef.value) {
          heroEntrance
            .fromTo(
              heroFrameRef.value,
              {
                clipPath: 'inset(100% 0% 0% 0% round 16px)',
                scale: 1.06,
              },
              {
                clipPath: 'inset(0% 0% 0% 0% round 8px)',
                scale: 1,
                duration: 1.15,
                ease: 'expo.out',
              },
              0.15,
            )
            .from(
              heroImgRef.value,
              { scale: 1.28, duration: 1.3, ease: 'expo.out' },
              0.15,
            )
        }

        // 4. HERO SCRUBBED SCROLL-OUT (Clean vertical parallax + zoom, zero tilting/rotation)
        if (heroSectionRef.value && heroFrameRef.value && heroImgRef.value) {
          const heroScrollTl = gsap.timeline({
            scrollTrigger: {
              trigger: heroSectionRef.value,
              start: 'top top',
              end: 'bottom top',
              scrub: 0.85,
            },
          })

          heroScrollTl
            .to(
              '.js-hero-word',
              {
                y: (idx: number) => (idx % 2 === 0 ? -80 : -40),
                opacity: 0.15,
                ease: 'none',
              },
              0,
            )
            .to(
              '.js-hero-copy, .js-hero-actions',
              {
                y: -60,
                opacity: 0,
                ease: 'none',
              },
              0,
            )
            .to(
              heroFrameRef.value,
              {
                y: -70,
                scale: 1.08,
                ease: 'none',
              },
              0,
            )
            .to(
              heroImgRef.value,
              {
                scale: 1.24,
                yPercent: 8,
                ease: 'none',
              },
              0,
            )
        }

        // 5. HOW IT WORKS — PINNED HORIZONTAL STORYBOOK ON DESKTOP / SMOOTH STACK ON MOBILE (Zero tilt)
        const stepCards = gsap.utils.toArray<HTMLElement>('.js-step-card', siteRootRef.value)

        gsap.from('.js-steps-head', {
          y: 32,
          opacity: 0,
          stagger: 0.1,
          duration: 0.8,
          ease: 'power3.out',
          scrollTrigger: {
            trigger: stepsPinSectionRef.value,
            start: 'top 86%',
            toggleActions: 'play none none reverse',
          },
        })

        if (isDesktop && stepsPinSectionRef.value && stepsTrackRef.value && stepCards.length > 0) {
          const getScrollDistance = () => {
            const track = stepsTrackRef.value
            if (!track) return 1400
            return Math.max(track.scrollWidth - track.parentElement!.clientWidth + 80, 900)
          }

          const horizontalTween = gsap.to(stepsTrackRef.value, {
            x: () => -getScrollDistance(),
            ease: 'none',
            scrollTrigger: {
              trigger: stepsPinSectionRef.value,
              pin: true,
              pinSpacing: true,
              scrub: 0.9,
              start: 'top top+=72',
              end: () => `+=${Math.round(getScrollDistance() * 1.45)}`,
              invalidateOnRefresh: true,
              onUpdate: (self) => {
                if (stepsMeterRef.value) {
                  gsap.set(stepsMeterRef.value, { scaleX: self.progress })
                }
              },
            },
          })

          // Clean level scale & lift entrance linked to horizontal track (zero rotation/tilt)
          stepCards.forEach((card, idx) => {
            if (idx === 0) return
            gsap.fromTo(
              card,
              {
                y: 55,
                scale: 0.88,
                opacity: 0.35,
              },
              {
                y: 0,
                scale: 1,
                opacity: 1,
                ease: 'power2.out',
                scrollTrigger: {
                  trigger: card,
                  containerAnimation: horizontalTween,
                  start: 'left 96%',
                  end: 'left 45%',
                  scrub: 0.6,
                },
              },
            )
          })
        } else {
          // Mobile/tablet smooth vertical lift-in per card (zero tilt)
          stepCards.forEach((card) => {
            gsap.from(card, {
              y: 75,
              scale: 0.92,
              opacity: 0,
              duration: 0.85,
              ease: 'back.out(1.25)',
              scrollTrigger: {
                trigger: card,
                start: 'top 88%',
                toggleActions: 'play none none reverse',
              },
            })
          })
        }

        // 6. FULL-BLEED DARK ESPRESSO CURTAIN BURST + OPPOSING ROW SLIDE-INS (Zero skew/tilt)
        if (benefitsWrapRef.value && benefitsCurtainRef.value) {
          gsap.fromTo(
            benefitsCurtainRef.value,
            {
              clipPath: isDesktop
                ? 'inset(0% 11% 0% 11% round 36px)'
                : 'inset(0% 4% 0% 4% round 22px)',
              scale: 0.94,
            },
            {
              clipPath: 'inset(0% 0% 0% 0% round 0px)',
              scale: 1,
              ease: 'none',
              scrollTrigger: {
                trigger: benefitsWrapRef.value,
                start: 'top 92%',
                end: 'top 18%',
                scrub: 0.8,
              },
            },
          )

          if (benefitsGhostRef.value) {
            gsap.fromTo(
              benefitsGhostRef.value,
              { y: -130, x: 70 },
              {
                y: 130,
                x: -70,
                ease: 'none',
                scrollTrigger: {
                  trigger: benefitsCurtainRef.value,
                  start: 'top bottom',
                  end: 'bottom top',
                  scrub: 1.1,
                },
              },
            )
          }

          gsap.from('.js-benefits-eyebrow', {
            y: 32,
            opacity: 0,
            duration: 0.7,
            scrollTrigger: {
              trigger: benefitsCurtainRef.value,
              start: 'top 76%',
              toggleActions: 'play none none reverse',
            },
          })

          gsap.from('.js-benefits-word', {
            yPercent: 125,
            opacity: 0,
            stagger: 0.06,
            duration: 0.95,
            ease: 'power4.out',
            scrollTrigger: {
              trigger: benefitsCurtainRef.value,
              start: 'top 74%',
              toggleActions: 'play none none reverse',
            },
          })

          const benefitRows = gsap.utils.toArray<HTMLElement>('.js-benefit-row', benefitsCurtainRef.value)
          benefitRows.forEach((row) => {
            const rule = row.querySelector('.js-benefit-rule')
            const left = row.querySelector('.js-benefit-left')
            const right = row.querySelector('.js-benefit-right')

            const rowTl = gsap.timeline({
              scrollTrigger: {
                trigger: row,
                start: 'top 92%',
                end: 'top 42%',
                scrub: 0.75,
              },
            })

            if (rule) {
              rowTl.fromTo(rule, { scaleX: 0 }, { scaleX: 1, ease: 'none' }, 0)
            }
            if (left) {
              rowTl.fromTo(
                left,
                { x: isDesktop ? -130 : -45, opacity: 0.15 },
                { x: 0, opacity: 1, ease: 'power2.out' },
                0,
              )
            }
            if (right) {
              rowTl.fromTo(
                right,
                { x: isDesktop ? 130 : 45, opacity: 0.15 },
                { x: 0, opacity: 1, ease: 'power2.out' },
                0,
              )
            }
          })
        }

        // 7. COMMON QUESTIONS — SMOOTH ELASTIC CASCADE (Zero 3D pitch tilt)
        if (questionsSectionRef.value) {
          gsap.from('.js-faq-intro', {
            y: 75,
            x: isDesktop ? -45 : 0,
            opacity: 0,
            duration: 0.95,
            ease: 'power3.out',
            scrollTrigger: {
              trigger: questionsSectionRef.value,
              start: 'top 82%',
              toggleActions: 'play none none reverse',
            },
          })

          gsap.from('.js-faq-cta', {
            scale: 0.8,
            y: 32,
            opacity: 0,
            duration: 0.85,
            ease: 'elastic.out(1, 0.55)',
            scrollTrigger: {
              trigger: questionsSectionRef.value,
              start: 'top 72%',
              toggleActions: 'play none none reverse',
            },
          })

          if (faqListRef.value) {
            const faqItems = Array.from(faqListRef.value.querySelectorAll(':scope > div > div'))
            if (faqItems.length > 0) {
              gsap.from(faqItems, {
                y: 75,
                scale: 0.94,
                opacity: 0,
                stagger: 0.12,
                duration: 0.9,
                ease: 'back.out(1.35)',
                scrollTrigger: {
                  trigger: faqListRef.value,
                  start: 'top 85%',
                  toggleActions: 'play none none reverse',
                },
              })
            }
          }
        }
      }, siteRootRef.value!)

      ScrollTrigger.refresh()
    },
  )
})

onUnmounted(() => {
  gsapCtx?.revert()
  gsapMM?.revert()
  gsapCtx = null
  gsapMM = null
  if (typeof document !== 'undefined') {
    document.documentElement.style.scrollBehavior = prevScrollBehavior
  }
})
</script>
