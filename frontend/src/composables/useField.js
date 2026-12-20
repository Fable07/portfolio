import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { DEFAULT_FIELD } from '@/config/fields'

/**
 * useField — the portfolio field of the current page: 'developer' (no URL prefix),
 * 'network', 'security' or 'iot' (from /network/…, /security/…, /iot/…).
 *
 *   const field = useField()
 *   const projects = useProjectsStore(field.value)
 *
 * Pages are re-created when the URL changes (PublicLayout keys them by path), so a page
 * can read field.value once in setup. Long-lived components (the command palette) should
 * keep using the computed.
 */
export function useField() {
  const route = useRoute()
  return computed(() => route.params.field || DEFAULT_FIELD)
}
