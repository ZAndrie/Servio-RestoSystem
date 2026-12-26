import { createRouter, createWebHistory } from 'vue-router'
import type { RouteRecordRaw } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { useSettingsStore } from '@/stores/settings'
import { useToastStore } from '@/stores/toast'

import HomeView from '@/views/HomeView.vue'
import LoginView from '@/views/LoginView.vue'

const DEFAULT_TITLE = 'Servio — Simple Restaurant Ordering & Service'
const DEFAULT_DESCRIPTION =
  'Servio helps restaurants take food orders, accept cash, GCash, or card payments, and keep the dining room and kitchen working smoothly together.'

const routes: RouteRecordRaw[] = [
  {
    path: '/',
    name: 'home',
    component: HomeView,
    meta: {
      fullScreen: true,
      title: DEFAULT_TITLE,
      description: DEFAULT_DESCRIPTION,
      noindex: false,
    },
  },
  {
    path: '/setup',
    name: 'setup',
    component: () => import('@/views/SetupView.vue'),
    meta: {
      guestOnly: true,
      fullScreen: true,
      title: 'Store Owner Setup | Servio',
      description: 'Create the main Store Owner account for Servio.',
      noindex: true,
    },
  },
  {
    path: '/login',
    name: 'login',
    component: LoginView,
    meta: {
      guestOnly: true,
      fullScreen: true,
      title: 'Staff Sign In | Servio',
      description: 'Sign in to your Servio restaurant account.',
      noindex: true,
    },
  },
  {
    path: '/register',
    redirect: '/login',
  },
  {
    path: '/forgot-password',
    name: 'forgot-password',
    component: () => import('@/views/ResetPasswordView.vue'),
    meta: {
      guestOnly: true,
      fullScreen: true,
      title: 'Reset Password | Servio',
      description: 'Request a password recovery link for your Servio restaurant account.',
      noindex: true,
    },
  },
  {
    path: '/reset-password',
    name: 'reset-password',
    component: () => import('@/views/ResetPasswordView.vue'),
    meta: {
      guestOnly: true,
      fullScreen: true,
      title: 'Set New Password | Servio',
      description: 'Choose a new password for your Servio restaurant account.',
      noindex: true,
    },
  },
  {
    path: '/tables',
    name: 'tables',
    component: () => import('@/views/TablesView.vue'),
    meta: {
      requiresAuth: true,
      roles: ['hostess', 'admin'],
      title: 'Dining Tables | Servio',
      description: 'Live dining room table floor monitor and quick seating controls.',
      noindex: true,
    },
  },
  {
    path: '/pos',
    name: 'pos',
    component: () => import('@/views/PosView.vue'),
    meta: {
      requiresAuth: true,
      roles: ['hostess', 'cashier', 'admin'],
      title: 'Take Order | Servio',
      description: 'Fast ordering for tables and takeout with live menu availability and kitchen notes.',
      noindex: true,
    },
  },
  {
    path: '/orders',
    name: 'orders',
    component: () => import('@/views/ActiveOrdersView.vue'),
    meta: {
      requiresAuth: true,
      roles: ['hostess', 'cashier', 'admin'],
      title: 'Orders & Serving | Servio',
      description: 'Track unpaid, cooking, and ready-to-serve orders across dining tables.',
      noindex: true,
    },
  },
  {
    path: '/orders/archive',
    name: 'orders-archive',
    component: () => import('@/views/OrderArchiveView.vue'),
    meta: {
      requiresAuth: true,
      roles: ['hostess', 'cashier', 'admin'],
      title: 'Order Archive | Servio',
      description: 'Search past paid and cancelled orders, reprint receipts, and review order timelines.',
      noindex: true,
    },
  },
  {
    path: '/kitchen',
    name: 'kitchen',
    component: () => import('@/views/KitchenView.vue'),
    meta: {
      requiresAuth: true,
      roles: ['kitchen', 'admin'],
      fullScreen: true,
      title: 'Kitchen Board | Servio',
      description: 'Clear kitchen cooking board for paid incoming orders.',
      noindex: true,
    },
  },
  {
    path: '/payment/:id?',
    name: 'payment',
    component: () => import('@/views/PaymentView.vue'),
    meta: {
      requiresAuth: true,
      roles: ['cashier', 'admin'],
      title: 'Pay Bill | Servio',
      description: 'Counter payment settlement for Cash, GCash, and Card with printable receipts.',
      noindex: true,
    },
  },
  {
    path: '/admin/dashboard',
    name: 'admin-dashboard',
    component: () => import('@/views/DashboardView.vue'),
    meta: {
      requiresAuth: true,
      roles: ['admin'],
      reportFocus: false,
      title: 'Owner Dashboard | Servio',
      description: 'Live sales totals, payment breakdown, top-selling dishes, and dining floor status.',
      noindex: true,
    },
  },
  {
    path: '/admin/reports',
    name: 'admin-reports',
    component: () => import('@/views/DashboardView.vue'),
    meta: {
      requiresAuth: true,
      roles: ['admin'],
      reportFocus: true,
      title: 'Sales Reports | Servio',
      description: 'Daily and date-range sales reports by payment method and dish.',
      noindex: true,
    },
  },
  {
    path: '/admin/menu',
    name: 'admin-menu',
    component: () => import('@/views/MenuManagementView.vue'),
    meta: {
      requiresAuth: true,
      roles: ['admin'],
      title: 'Menu Management | Servio',
      description: 'Manage dishes, prices, photos, and instant sold-out availability.',
      noindex: true,
    },
  },
  {
    path: '/admin/users',
    name: 'admin-users',
    component: () => import('@/views/UsersView.vue'),
    meta: {
      requiresAuth: true,
      roles: ['admin'],
      title: 'Staff Management | Servio',
      description: 'Register staff accounts, reset temporary passwords, and manage station access.',
      noindex: true,
    },
  },
  {
    path: '/admin/operations',
    name: 'admin-operations',
    component: () => import('@/views/OperationsAuditView.vue'),
    meta: {
      requiresAuth: true,
      roles: ['cashier', 'admin'],
      title: 'Shift & Daily Records | Servio',
      description: 'Completed orders, cash drawer counts, and daily activity records.',
      noindex: true,
    },
  },
  {
    path: '/admin/settings',
    name: 'admin-settings',
    component: () => import('@/views/StoreSettingsView.vue'),
    meta: {
      requiresAuth: true,
      roles: ['admin'],
      title: 'Store Settings | Servio',
      description: 'Configure restaurant branding, receipt info, VAT, and dine-in service charge.',
      noindex: true,
    },
  },
  {
    path: '/privacy',
    name: 'privacy',
    component: () => import('@/views/LegalView.vue'),
    meta: {
      fullScreen: true,
      title: 'Privacy Policy | Servio',
      description: 'How Servio handles restaurant staff and order information and browser storage.',
      noindex: false,
    },
  },
  {
    path: '/terms',
    name: 'terms',
    component: () => import('@/views/LegalView.vue'),
    meta: {
      fullScreen: true,
      title: 'Terms of Service | Servio',
      description: 'Terms of use for Servio restaurant operations software.',
      noindex: false,
    },
  },
  {
    path: '/refund-policy',
    name: 'refund-policy',
    component: () => import('@/views/LegalView.vue'),
    meta: {
      fullScreen: true,
      title: 'Refund & Cancellation Policy | Servio',
      description: 'Pay-first cancellation and manager-verified refund terms.',
      noindex: false,
    },
  },
  {
    path: '/:pathMatch(.*)*',
    name: 'not-found',
    component: () => import('@/views/NotFoundView.vue'),
    meta: {
      fullScreen: true,
      title: 'Page Not Found | Servio',
      description: 'The requested Servio page could not be found.',
      noindex: true,
    },
  },
]

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior(to, _from, savedPosition) {
    if (savedPosition) return savedPosition
    if (to.hash) {
      return { el: to.hash, top: 90, behavior: 'smooth' }
    }
    return { top: 0, behavior: 'auto' }
  },
})

router.beforeEach(async (to) => {
  const authStore = useAuthStore()

  // Enforce temporary password change across refreshes & direct navigation
  const PUBLIC_POLICY_PATHS = new Set(['/', '/login', '/privacy', '/terms', '/refund-policy'])
  if (authStore.isAuthenticated && authStore.mustChangePassword && !authStore.loggingOut) {
    if (!PUBLIC_POLICY_PATHS.has(to.path)) {
      return { path: '/login', query: { redirect: to.fullPath } }
    }
    return true
  }

  if (to.meta.guestOnly && authStore.isAuthenticated && !authStore.loggingOut) {
    if (authStore.isAdmin) return '/admin/dashboard'
    if (authStore.isKitchen) return '/kitchen'
    if (authStore.isCashier) return '/payment'
    return '/tables'
  }

  if (
    !authStore.isAuthenticated &&
    (to.path === '/login' ||
      to.path === '/register' ||
      to.path === '/setup' ||
      to.path === '/forgot-password' ||
      to.path === '/reset-password' ||
      to.meta.requiresAuth)
  ) {
    if (to.path === '/setup') {
      const needsSetup = await authStore.checkSetupStatus()
      if (needsSetup === false) {
        return '/login'
      }
      return true
    }

    if (authStore.setupChecked && authStore.setupNeeded === true) {
      return '/setup'
    }

    // Never block navigating to /login while idle/offline/waking database; LoginView checks setup status asynchronously.
    if (!authStore.setupChecked) {
      void authStore.checkSetupStatus()
    }

    if (to.meta.requiresAuth) {
      return { path: '/login', query: { redirect: to.fullPath } }
    }
    return true
  }

  if (to.meta.requiresAuth && !authStore.isAuthenticated) {
    return { path: '/login', query: { redirect: to.fullPath } }
  }

  if (to.meta.roles && Array.isArray(to.meta.roles)) {
    const userRole = authStore.role
    if (!userRole || !to.meta.roles.includes(userRole)) {
      const toastStore = useToastStore()
      toastStore.info(
        'Restricted station',
        'That screen requires a different staff role. Redirected to your workspace.',
      )
      if (authStore.isAdmin) return '/admin/dashboard'
      if (authStore.isKitchen) return '/kitchen'
      if (authStore.isCashier) return '/payment'
      return '/tables'
    }
  }

  return true
})

const upsertMeta = (name: string, content: string) => {
  let tag = document.querySelector<HTMLMetaElement>(`meta[name="${name}"]`)
  if (!tag) {
    tag = document.createElement('meta')
    tag.name = name
    document.head.appendChild(tag)
  }
  tag.content = content
}

let prefetchedForRole: string | null = null

export function prefetchWorkspaceRoutes(role: string | null | undefined): void {
  if (!role || prefetchedForRole === role || typeof window === 'undefined') return
  prefetchedForRole = role

  const schedulePrefetch = () => {
    for (const route of routes) {
      if (!('component' in route) || typeof route.component !== 'function') continue
      const roles = route.meta?.roles as string[] | undefined
      if (!roles || !roles.includes(role)) continue
      void (route.component as () => Promise<unknown>)().catch(() => {})
    }
  }

  if (typeof window.requestIdleCallback === 'function') {
    window.requestIdleCallback(schedulePrefetch, { timeout: 1000 })
  } else {
    window.setTimeout(schedulePrefetch, 150)
  }
}

router.afterEach((to) => {
  if (to.meta.requiresAuth) {
    const authStore = useAuthStore()
    void useSettingsStore().refreshIfStale()
    prefetchWorkspaceRoutes(authStore.role)
  }
  if (typeof document === 'undefined') return
  document.title = typeof to.meta.title === 'string' ? to.meta.title : DEFAULT_TITLE
  upsertMeta(
    'description',
    typeof to.meta.description === 'string' ? to.meta.description : DEFAULT_DESCRIPTION,
  )
  upsertMeta('robots', to.meta.noindex ? 'noindex, nofollow' : 'index, follow')
})

export default router
