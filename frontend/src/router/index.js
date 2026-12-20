import { createRouter, createWebHistory } from 'vue-router'
import { useAuthStore } from '@/stores/auth'
import { routes } from './routes'
import { fieldGuard } from './fieldGuard'

// Old links used "#section" (e.g. yoursite.com/#projects) — send them to the real page
const LEGACY_HASHES = ['about', 'certifications', 'resume', 'projects', 'hobbies']

const router = createRouter({
  history: createWebHistory(import.meta.env.BASE_URL),
  routes,
  scrollBehavior(to, from, savedPosition) {
    if (savedPosition) return savedPosition // browser back/forward → restore position
    if (to.path === from.path) return false // only the query changed (e.g. ?tag=Vue) → stay put
    return { top: 0 } // new page → start at the top
  },
})

/* ── Navigation guard: runs before every page change ── */
router.beforeEach(async (to) => {
  const legacyHash = to.path === '/' && to.hash.slice(1)
  if (legacyHash && LEGACY_HASHES.includes(legacyHash)) {
    return { name: legacyHash, replace: true }
  }

  const fieldResult = await fieldGuard(to)
  if (fieldResult !== true) return fieldResult

  const needsAuth = to.matched.some((record) => record.meta.requiresAuth)
  const guestOnly = to.matched.some((record) => record.meta.guestOnly)
  if (!needsAuth && !guestOnly) return true

  const auth = useAuthStore()
  // A token in storage isn't proof of login — confirm it with the API once per visit
  const signedIn = await auth.ensureVerified()

  if (needsAuth && !signedIn) {
    return { name: 'admin-login', query: { redirect: to.fullPath } }
  }
  if (guestOnly && signedIn) {
    return { name: 'admin-dashboard' }
  }
  return true
})

export default router
