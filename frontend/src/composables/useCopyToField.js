import { ref } from 'vue'
import { apiErrorMessage } from '@/composables/useCrudEditor'
import { fieldInfo } from '@/config/fields'
import { useToastStore } from '@/stores/toast'
import { cloneMedia } from '@/utils/media'

/** Keys that belong to the original row, not to its content. */
const NOT_COPIED = [
  'id',
  'field',
  'order',
  'created_at',
  'updated_at',
  'is_published',
  'is_featured',
]

/**
 * The data for a copy of `item` in another field: the same content and media, saved as a
 * draft (not featured) so it can be adjusted before visitors see it. The media files are
 * shared, not re-uploaded; the API keeps a file while any row still uses it.
 */
export function copyPayload(item, targetField) {
  const content = Object.fromEntries(
    Object.entries(item).filter(([key]) => !NOT_COPIED.includes(key)),
  )
  return { ...cloneMedia(content), field: targetField, is_published: false }
}

/**
 * useCopyToField — "Copy to field…" for admin lists (projects, certifications).
 *
 *   const { copyingId, copyTo } = useCopyToField(useAdminProjectsStore, 'Project')
 *   copyTo(project, 'network')   // creates the copy in Network's list, as a draft
 *
 * @param useStore  per-field admin store factory, e.g. useAdminProjectsStore
 * @param label     singular name for messages, e.g. 'Project'
 */
export function useCopyToField(useStore, label) {
  const toast = useToastStore()
  const copyingId = ref(null)

  async function copyTo(item, targetField) {
    copyingId.value = item.id
    try {
      await useStore(targetField).create(copyPayload(item, targetField))
      toast.success(`${label} copied to ${fieldInfo(targetField).label} as a draft`)
    } catch (err) {
      toast.error(apiErrorMessage(err))
    } finally {
      copyingId.value = null
    }
  }

  return { copyingId, copyTo }
}
