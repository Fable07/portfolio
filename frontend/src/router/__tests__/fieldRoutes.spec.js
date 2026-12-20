import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'
import { createMemoryHistory, createRouter } from 'vue-router'

vi.mock('@/api', () => ({ fieldsApi: { list: vi.fn(async () => ['developer', 'network']) } }))
// Pages aren't rendered here; stub the eagerly imported ones
vi.mock('@/layouts/PublicLayout.vue', () => ({ default: { render: () => null } }))
vi.mock('@/views/public/ProfileView.vue', () => ({ default: { render: () => null } }))

const { fieldsApi } = await import('@/api')
const { routes } = await import('../routes')
const { fieldGuard } = await import('../fieldGuard')

// Same routes with stub pages, so navigating doesn't load (and run) the real views
const Stub = { render: () => null }
const stubbed = (list) =>
  list.map(({ component, children, ...route }) => ({
    ...route,
    component: component && Stub,
    ...(children ? { children: stubbed(children) } : {}),
  }))

function makeRouter() {
  const router = createRouter({ history: createMemoryHistory(), routes: stubbed(routes) })
  router.beforeEach(fieldGuard)
  return router
}

describe('field routes', () => {
  beforeEach(() => {
    setActivePinia(createPinia())
    vi.clearAllMocks()
  })

  it('keeps Developer URLs unchanged and adds a prefix for other fields', () => {
    const router = makeRouter()

    expect(router.resolve('/projects')).toMatchObject({ name: 'projects', params: { field: '' } })
    expect(router.resolve('/')).toMatchObject({ name: 'profile' })
    expect(router.resolve('/network/projects')).toMatchObject({
      name: 'projects',
      params: { field: 'network' },
    })
    expect(router.resolve('/iot')).toMatchObject({ name: 'profile', params: { field: 'iot' } })
    expect(router.resolve('/security/projects/12')).toMatchObject({
      name: 'project-detail',
      params: { field: 'security', id: '12' },
    })
    expect(router.resolve('/networking').name).toBe('not-found') // not a field
    expect(router.resolve('/terminal').name).toBe('terminal')
    expect(router.resolve('/admin/projects').name).toBe('admin-projects')
  })

  it('links by name keep the current field; an empty field goes back to Developer', async () => {
    const router = makeRouter()
    await router.push('/network/projects')

    expect(router.resolve({ name: 'resume' }).path).toBe('/network/resume')
    expect(router.resolve({ name: 'resume', params: { field: '' } }).path).toBe('/resume')
    expect(router.resolve({ name: 'resume', params: { field: 'iot' } }).path).toBe('/iot/resume')
  })

  it('Developer pages never wait for the field list', async () => {
    const router = makeRouter()
    await router.push('/projects')

    expect(router.currentRoute.value.name).toBe('projects')
    expect(fieldsApi.list).not.toHaveBeenCalled()
  })

  it('opens a live field and shows 404 for one that is not live, keeping the URL', async () => {
    const router = makeRouter()

    await router.push('/network/certifications')
    expect(router.currentRoute.value.name).toBe('certifications')

    await router.push('/iot/projects?tag=Vue')
    expect(router.currentRoute.value.name).toBe('not-found')
    expect(router.currentRoute.value.fullPath).toBe('/iot/projects?tag=Vue')
  })
})
