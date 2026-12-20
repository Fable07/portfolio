import { defineStore } from 'pinia'
import { DEFAULT_FIELD } from '@/config/fields'

/**
 * perFieldStore — one Pinia setup store per portfolio field, created on first use.
 *
 *   export const useResumeStore = perFieldStore('resume', (field) => () => { … })
 *   useResumeStore()           Developer (store id 'resume')
 *   useResumeStore('network')  Network   (store id 'resume:network')
 *
 * `setup(field)` returns the usual Pinia setup function, with the field in scope.
 */
export function perFieldStore(id, setup) {
  const stores = new Map()

  return function usePerFieldStore(field = DEFAULT_FIELD) {
    if (!stores.has(field)) {
      stores.set(field, defineStore(field === DEFAULT_FIELD ? id : `${id}:${field}`, setup(field)))
    }
    return stores.get(field)()
  }
}
