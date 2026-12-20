import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

vi.mock('@/api', () => {
  const resource = () => ({
    list: vi.fn(async () => []),
    create: vi.fn(async (data) => ({ id: 1, ...data })),
    update: vi.fn(async (id, data) => ({ id, ...data })),
    remove: vi.fn(async () => ({})),
    reorder: vi.fn(async () => ({})),
  })
  return {
    projectsApi: resource(),
    certificationsApi: resource(),
    hobbiesApi: resource(),
    timelineApi: resource(),
    resumeApi: { get: vi.fn(async () => ({ pdf_url: '/r.pdf' })), update: vi.fn() },
    profileApi: { get: vi.fn(async () => ({})), update: vi.fn(async (data) => data) },
    fieldsApi: {
      list: vi.fn(async () => ['developer', 'network']),
      setPublished: vi.fn(async (field, isPublished) => ({
        name: 'J',
        field,
        is_published: isPublished,
      })),
    },
  }
})

const api = await import('@/api')
const content = await import('../content')
const { useProfileStore } = await import('../profile')
const { useFieldsStore } = await import('../fields')
const { useAdminFieldStore } = await import('../adminField')

describe('per-field stores', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('keeps one store per field; no argument is Developer', async () => {
    const developer = content.useProjectsStore()
    expect(content.useProjectsStore('developer')).toBe(developer)
    const network = content.useProjectsStore('network')
    expect(network).not.toBe(developer)

    await developer.load()
    await network.load()
    expect(api.projectsApi.list).toHaveBeenCalledWith({ drafts: false, field: 'developer' })
    expect(api.projectsApi.list).toHaveBeenCalledWith({ drafts: false, field: 'network' })
  })

  it('shares the timeline and hobbies across fields', async () => {
    expect(content.useTimelineStore('network')).toBe(content.useTimelineStore())
    expect(content.useAdminTimelineStore('iot')).toBe(content.useAdminTimelineStore())
    await content.useTimelineStore('security').load()
    expect(api.timelineApi.list).toHaveBeenCalledWith({ drafts: false })

    expect(content.useHobbiesStore('network')).toBe(content.useHobbiesStore())
    await content.useHobbiesStore('iot').load()
    expect(api.hobbiesApi.list).toHaveBeenCalledWith({ drafts: false })
  })

  it('creates and reorders in the store field', async () => {
    const admin = content.useAdminProjectsStore('security')
    await admin.create({ title: 'Pentest' })
    expect(api.projectsApi.create).toHaveBeenCalledWith({ field: 'security', title: 'Pentest' })

    await admin.reorder([2, 1])
    expect(api.projectsApi.reorder).toHaveBeenCalledWith([2, 1], { field: 'security' })
  })

  it('an admin change marks only that field public store stale', async () => {
    const publicNetwork = content.useProjectsStore('network')
    const publicDeveloper = content.useProjectsStore()
    await publicNetwork.load()
    await publicDeveloper.load()
    vi.clearAllMocks()

    await content.useAdminProjectsStore('network').create({ title: 'VLAN lab' })
    await publicNetwork.load()
    await publicDeveloper.load()

    expect(api.projectsApi.list).toHaveBeenCalledTimes(2) // admin refetch + public network
    expect(api.projectsApi.list).toHaveBeenLastCalledWith({ drafts: false, field: 'network' })
  })

  it('loads and saves the profile and resume of their field', async () => {
    await useProfileStore('iot').load()
    expect(api.profileApi.get).toHaveBeenCalledWith('iot')
    await useProfileStore('iot').save({ name: 'J' })
    expect(api.profileApi.update).toHaveBeenCalledWith({ name: 'J' }, 'iot')

    await content.useResumeStore('network').load()
    expect(api.resumeApi.get).toHaveBeenCalledWith('network')
    expect(content.useResumeStore('network').pdfUrl).toBe('/r.pdf')
  })
})

describe('hiding a field', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('shows and hides the field through its profile store', async () => {
    api.profileApi.get.mockResolvedValueOnce({ name: 'J', field: 'network', is_published: true })
    const network = useProfileStore('network')
    await network.load()
    expect(network.isPublished).toBe(true)

    await network.setPublished(false)
    expect(api.fieldsApi.setPublished).toHaveBeenCalledWith('network', false)
    expect(network.isPublished).toBe(false)
    expect(network.isCustomized).toBe(true) // content kept
  })
})

describe('shared basics and social links', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('saving one field updates the shared part in the others, not their roles', async () => {
    api.profileApi.get
      .mockResolvedValueOnce({ name: 'J', email: 'old@x.com', roles: ['Developer'] })
      .mockResolvedValueOnce({ name: 'J', email: 'old@x.com', roles: ['Network Engineer'] })
    const developer = useProfileStore()
    const network = useProfileStore('network')
    await developer.load()
    await network.load()

    await network.save({
      name: 'Jeff',
      email: 'new@x.com',
      social_links: [{ label: 'GitHub', href: 'https://github.com/x' }],
      roles: ['Network Engineer'],
    })

    expect(developer.raw).toMatchObject({ name: 'Jeff', email: 'new@x.com', roles: ['Developer'] })
    expect(developer.raw.social_links).toHaveLength(1)
    expect(useProfileStore('iot').isCustomized).toBe(false) // never saved: stays unsaved
  })
})

describe('moving an item to another field', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('refreshes the target field lists too', async () => {
    const adminNetwork = content.useAdminProjectsStore('network')
    const publicNetwork = content.useProjectsStore('network')
    await adminNetwork.load()
    await publicNetwork.load()
    vi.clearAllMocks()

    await content.useAdminProjectsStore().update(7, { field: 'network' })
    await adminNetwork.load()
    await publicNetwork.load()

    expect(api.projectsApi.list).toHaveBeenCalledWith({ drafts: true, field: 'network' })
    expect(api.projectsApi.list).toHaveBeenCalledWith({ drafts: false, field: 'network' })
  })
})

describe('admin field', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    const storage = new Map()
    vi.stubGlobal('localStorage', {
      getItem: (key) => storage.get(key) ?? null,
      setItem: (key, value) => storage.set(key, String(value)),
    })
  })

  it('defaults to Developer and remembers the choice', () => {
    expect(useAdminFieldStore().field).toBe('developer')
    useAdminFieldStore().select('security')
    useAdminFieldStore().select('marketing') // ignored

    setActivePinia(createPinia()) // like a page reload
    expect(useAdminFieldStore().field).toBe('security')
  })
})

describe('live fields', () => {
  beforeEach(() => setActivePinia(createPinia()))

  it('knows which fields are public', async () => {
    const fields = useFieldsStore()
    expect(fields.isLive('developer')).toBe(true)
    await fields.load()
    expect(fields.isLive('network')).toBe(true)
    expect(fields.isLive('iot')).toBe(false)
  })

  it('treats every field as live when the list cannot be loaded', async () => {
    api.fieldsApi.list.mockRejectedValueOnce(new Error('offline'))
    const fields = useFieldsStore()
    await fields.load()
    expect(fields.isLive('iot')).toBe(true)
  })
})
