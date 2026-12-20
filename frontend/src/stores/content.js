import { ref, computed } from 'vue'
import { certificationsApi, hobbiesApi, projectsApi, resumeApi, timelineApi } from '@/api'
import { defineCollectionStore } from './defineCollectionStore'
import { perFieldStore } from './perFieldStore'

/**
 * Content stores — the portfolio data.
 *
 * Public stores (useProjectsStore…) hold only PUBLISHED items for visitor pages.
 * Admin stores (useAdminProjectsStore…) also include drafts; whenever the admin changes
 * something, the matching public store is marked stale so visitor pages refetch.
 *
 * Each store exists once per portfolio field: useProjectsStore('network'). With no argument
 * it is the Developer field, as before fields existed.
 *
 * Usage in a component:
 *   const projects = useProjectsStore(useField().value)
 *   onMounted(() => projects.load())
 *   projects.items / projects.isLoading / projects.status === 'error'
 */

export const useProjectsStore = defineCollectionStore('projects', projectsApi)
export const useCertificationsStore = defineCollectionStore('certifications', certificationsApi)
// Shared by every field: the timeline (education/work) and hobbies
export const useTimelineStore = defineCollectionStore('timeline', timelineApi, { perField: false })
export const useHobbiesStore = defineCollectionStore('hobbies', hobbiesApi, { perField: false })

export const useAdminProjectsStore = defineCollectionStore('admin-projects', projectsApi, {
  drafts: true,
  onChange: (field) => useProjectsStore(field).markStale(),
})
export const useAdminCertificationsStore = defineCollectionStore(
  'admin-certifications',
  certificationsApi,
  {
    drafts: true,
    onChange: (field) => useCertificationsStore(field).markStale(),
  },
)
export const useAdminHobbiesStore = defineCollectionStore('admin-hobbies', hobbiesApi, {
  perField: false,
  onChange: () => useHobbiesStore().markStale(),
})
export const useAdminTimelineStore = defineCollectionStore('admin-timeline', timelineApi, {
  perField: false,
  onChange: () => useTimelineStore().markStale(),
})

/**
 * Resume — a single record per field rather than a list, so it has its own store.
 *   useResumeStore(field = 'developer')
 *   pdfUrl  URL shown on /resume (a pasted URL, or the uploaded PDF's URL)
 *   pdf     uploaded PDF media item, or null when a URL was pasted instead
 */
export const useResumeStore = perFieldStore('resume', (field) => () => {
  const pdfUrl = ref('')
  const pdf = ref(null)
  const status = ref('idle')
  const error = ref(null)

  const isLoading = computed(() => status.value === 'idle' || status.value === 'loading')

  function apply(data) {
    pdfUrl.value = data?.pdf_url || data?.pdf?.url || ''
    pdf.value = data?.pdf ?? null
  }

  async function load({ force = false } = {}) {
    if (status.value === 'ready' && !force) return
    status.value = 'loading'
    error.value = null
    try {
      apply(await resumeApi.get(field))
      status.value = 'ready'
    } catch (err) {
      error.value = err
      status.value = 'error'
    }
  }

  /** @param {{ pdf_url?: string, pdf?: object|null }} data */
  async function save(data) {
    apply(await resumeApi.update(data, field))
  }

  return { pdfUrl, pdf, status, error, isLoading, load, save }
})
