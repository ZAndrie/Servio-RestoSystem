import { onMounted, onUnmounted, ref } from 'vue'

/**
 * Lightweight IntersectionObserver scroll-reveal helper.
 * Elements with `[data-reveal]` start subtly offset and fade/slide into view once visible.
 * Respects `prefers-reduced-motion: reduce` and falls back to visible immediately when unsupported.
 */
export function useScrollReveal(containerSelector = '.servio-site') {
  let observer: IntersectionObserver | null = null

  onMounted(() => {
    if (typeof window === 'undefined' || typeof document === 'undefined') return

    const root = document.querySelector(containerSelector) ?? document
    const targets = Array.from(root.querySelectorAll<HTMLElement>('[data-reveal]'))
    if (targets.length === 0) return

    const prefersReduced =
      typeof window.matchMedia === 'function' &&
      window.matchMedia('(prefers-reduced-motion: reduce)').matches

    if (prefersReduced || typeof IntersectionObserver === 'undefined') {
      for (const el of targets) {
        el.setAttribute('data-revealed', 'true')
      }
      return
    }

    // Arm reveal transitions only after JS hydrates so content is never stuck hidden
    document.documentElement.classList.add('reveal-ready')

    observer = new IntersectionObserver(
      (entries) => {
        for (const entry of entries) {
          if (entry.isIntersecting) {
            entry.target.setAttribute('data-revealed', 'true')
            observer?.unobserve(entry.target)
          }
        }
      },
      {
        threshold: 0.08,
        rootMargin: '0px 0px -40px 0px',
      },
    )

    for (const el of targets) {
      const rect = el.getBoundingClientRect()
      if (rect.top < window.innerHeight * 0.94) {
        el.setAttribute('data-revealed', 'true')
      } else {
        observer.observe(el)
      }
    }
  })

  onUnmounted(() => {
    observer?.disconnect()
    observer = null
  })
}

/**
 * Tracks the active homepage section ID as the user scrolls for nav link highlighting.
 */
export function useActiveSection(sectionIds: string[]) {
  const activeSection = ref<string>('')
  let observer: IntersectionObserver | null = null

  onMounted(() => {
    if (typeof window === 'undefined' || typeof IntersectionObserver === 'undefined') return

    const elements = sectionIds
      .map((id) => document.getElementById(id))
      .filter((el): el is HTMLElement => el !== null)

    if (elements.length === 0) return

    const visibility = new Map<string, number>()

    observer = new IntersectionObserver(
      (entries) => {
        for (const entry of entries) {
          visibility.set(entry.target.id, entry.isIntersecting ? entry.intersectionRatio : 0)
        }

        let bestId = ''
        let bestRatio = 0
        for (const id of sectionIds) {
          const ratio = visibility.get(id) ?? 0
          if (ratio > bestRatio) {
            bestRatio = ratio
            bestId = id
          }
        }

        if (bestId) {
          activeSection.value = bestId
        } else if (window.scrollY < 260) {
          activeSection.value = ''
        }
      },
      {
        rootMargin: '-22% 0px -45% 0px',
        threshold: [0, 0.15, 0.35, 0.6],
      },
    )

    for (const el of elements) {
      observer.observe(el)
    }
  })

  onUnmounted(() => {
    observer?.disconnect()
    observer = null
  })

  return { activeSection }
}
