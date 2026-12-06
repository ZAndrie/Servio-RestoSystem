/**
 * Typed GSAP + ScrollTrigger runtime bridge.
 * Uses the official GSAP 3.12.7 + ScrollTrigger loaded in index.html
 * (or injects them dynamically if navigated before defer scripts finish)
 * and fails gracefully if offline so page content always stays visible.
 */

export interface GsapContext {
  add: (fn: () => void) => void
  revert: () => void
}

export interface GsapMatchMedia {
  add: (conditions: string | Record<string, string>, fn: (ctx: { conditions?: Record<string, boolean> }) => void) => GsapMatchMedia
  revert: () => void
}

export interface ScrollTriggerInstance {
  progress: number
  getVelocity: () => number
  kill: () => void
}

export interface ScrollTriggerStatic {
  create: (vars: Record<string, unknown>) => ScrollTriggerInstance
  refresh: (safe?: boolean) => void
  getAll: () => ScrollTriggerInstance[]
}

export interface GsapTimeline {
  to: (target: unknown, vars: Record<string, unknown>, position?: string | number) => GsapTimeline
  from: (target: unknown, vars: Record<string, unknown>, position?: string | number) => GsapTimeline
  fromTo: (
    target: unknown,
    fromVars: Record<string, unknown>,
    toVars: Record<string, unknown>,
    position?: string | number,
  ) => GsapTimeline
  add: (child: unknown, position?: string | number) => GsapTimeline
  kill: () => void
}

export interface GsapInstance {
  registerPlugin: (...plugins: unknown[]) => void
  context: (fn: () => void, scope?: Element | string | object) => GsapContext
  matchMedia: () => GsapMatchMedia
  timeline: (vars?: Record<string, unknown>) => GsapTimeline
  to: (target: unknown, vars: Record<string, unknown>) => unknown
  from: (target: unknown, vars: Record<string, unknown>) => unknown
  fromTo: (target: unknown, fromVars: Record<string, unknown>, toVars: Record<string, unknown>) => unknown
  set: (target: unknown, vars: Record<string, unknown>) => unknown
  quickSetter: (target: unknown, property: string, unit?: string) => (value: number | string) => void
  quickTo: (target: unknown, property: string, vars?: Record<string, unknown>) => (value: number) => void
  utils: {
    toArray: <T = HTMLElement>(target: unknown, scope?: Element | null) => T[]
    clamp: (min: number, max: number) => (value: number) => number
  }
}

declare global {
  interface Window {
    gsap?: GsapInstance
    ScrollTrigger?: ScrollTriggerStatic
  }
}

const GSAP_CDN = 'https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/gsap.min.js'
const ST_CDN = 'https://cdn.jsdelivr.net/npm/gsap@3.12.7/dist/ScrollTrigger.min.js'

let registered = false
let loaderPromise: Promise<{ gsap: GsapInstance; ScrollTrigger: ScrollTriggerStatic } | null> | null = null

const ensureScript = (src: string): Promise<void> =>
  new Promise((resolve, reject) => {
    const existing = document.querySelector<HTMLScriptElement>(`script[src="${src}"]`)
    if (existing) {
      if (existing.dataset.loaded === 'true') {
        resolve()
        return
      }
      existing.addEventListener('load', () => {
        existing.dataset.loaded = 'true'
        resolve()
      }, { once: true })
      existing.addEventListener('error', () => reject(new Error(`Failed to load ${src}`)), { once: true })
      return
    }
    const script = document.createElement('script')
    script.src = src
    script.async = true
    script.onload = () => {
      script.dataset.loaded = 'true'
      resolve()
    }
    script.onerror = () => reject(new Error(`Failed to load ${src}`))
    document.head.appendChild(script)
  })

export async function loadGsap(): Promise<{
  gsap: GsapInstance
  ScrollTrigger: ScrollTriggerStatic
} | null> {
  if (typeof window === 'undefined') return null

  if (window.gsap && window.ScrollTrigger) {
    if (!registered) {
      window.gsap.registerPlugin(window.ScrollTrigger)
      registered = true
    }
    return { gsap: window.gsap, ScrollTrigger: window.ScrollTrigger }
  }

  if (loaderPromise) return loaderPromise

  loaderPromise = (async () => {
    try {
      // Wait briefly if index.html defer scripts are already mid-load
      for (let i = 0; i < 15; i += 1) {
        if (window.gsap && window.ScrollTrigger) break
        await new Promise((r) => setTimeout(r, 80))
      }

      if (!window.gsap) {
        await ensureScript(GSAP_CDN)
      }
      if (!window.ScrollTrigger) {
        await ensureScript(ST_CDN)
      }

      if (window.gsap && window.ScrollTrigger) {
        if (!registered) {
          window.gsap.registerPlugin(window.ScrollTrigger)
          registered = true
        }
        return { gsap: window.gsap, ScrollTrigger: window.ScrollTrigger }
      }
      return null
    } catch {
      return null
    }
  })()

  return loaderPromise
}
