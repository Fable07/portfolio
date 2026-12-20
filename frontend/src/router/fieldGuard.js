import { useFieldsStore } from '@/stores/fields'

/**
 * Field guard — a field that isn't live yet (no saved profile, see stores/fields.js) shows
 * the 404 page, keeping the URL the visitor typed. Developer pages (no prefix) never wait
 * for the field list.
 *
 * @returns true to continue, or the not-found location
 */
export async function fieldGuard(to) {
  const field = to.params.field
  if (!field || to.name === 'not-found') return true

  const fields = useFieldsStore()
  await fields.load()
  if (fields.isLive(field)) return true

  return {
    name: 'not-found',
    // The catch-all rebuilds the same path, so the address bar doesn't change
    params: { field: '', pathMatch: to.path.slice(1).split('/') },
    query: to.query,
    hash: to.hash,
    replace: true,
  }
}
