import { defineStore } from 'pinia'
import { ref } from 'vue'
import { fieldsApi } from '@/api'
import { DEFAULT_FIELD } from '@/config/fields'

/**
 * Live fields — which portfolio fields visitors can open (GET /api/fields).
 * Developer is always live; Network/Security/IoT once their profile is saved in the admin.
 *
 * If the list can't be loaded (API asleep or down), every field is treated as live: the page
 * then shows its own loading/error state instead of a misleading "page not found".
 */
export const useFieldsStore = defineStore('fields', () => {
  const live = ref([DEFAULT_FIELD])
  const status = ref('idle') // 'idle' → 'loading' → 'ready' | 'error'
  let inFlight = null

  async function load({ force = false } = {}) {
    if (status.value === 'ready' && !force) return
    if (inFlight) return inFlight
    status.value = 'loading'

    inFlight = fieldsApi
      .list()
      .then((keys) => {
        live.value = Array.isArray(keys) && keys.length ? keys : [DEFAULT_FIELD]
        status.value = 'ready'
      })
      .catch(() => {
        status.value = 'error'
      })
      .finally(() => (inFlight = null))
    return inFlight
  }

  function isLive(key) {
    return status.value === 'error' || key === DEFAULT_FIELD || live.value.includes(key)
  }

  return { live, status, load, isLive }
})
