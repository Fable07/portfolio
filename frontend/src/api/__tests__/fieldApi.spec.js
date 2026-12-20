import { beforeEach, describe, expect, it, vi } from 'vitest'

vi.mock('../client', () => ({
  ApiError: class ApiError extends Error {},
  http: { post: vi.fn(), get: vi.fn(), put: vi.fn(), delete: vi.fn() },
  upload: vi.fn(),
  uploadExternal: vi.fn(),
}))

const { http } = await import('../client')
const { fieldsApi, profileApi, projectsApi, resumeApi } = await import('../index')

describe('field-aware API calls', () => {
  beforeEach(() => vi.clearAllMocks())

  it('keeps Developer requests exactly as before fields existed', () => {
    projectsApi.list()
    projectsApi.list({ drafts: true, field: 'developer' })
    profileApi.get('developer')
    expect(http.get.mock.calls.map(([path]) => path)).toEqual([
      '/projects',
      '/projects?drafts=1',
      '/profile',
    ])
  })

  it('sends other fields as ?field=', () => {
    projectsApi.list({ drafts: true, field: 'network' })
    resumeApi.get('iot')
    expect(http.get.mock.calls.map(([path]) => path)).toEqual([
      '/projects?drafts=1&field=network',
      '/resume?field=iot',
    ])
  })

  it('never sends a field in the profile/resume body (it would override ?field=)', () => {
    // e.g. a Network profile started as a copy of the Developer profile
    profileApi.update({ name: 'J', field: 'developer', roles: [] }, 'network')
    resumeApi.update({ pdf_url: '/r.pdf', field: 'developer' }, 'security')

    expect(http.put).toHaveBeenNthCalledWith(1, '/profile?field=network', { name: 'J', roles: [] })
    expect(http.put).toHaveBeenNthCalledWith(2, '/resume?field=security', { pdf_url: '/r.pdf' })
  })

  it('shows or hides a field', () => {
    fieldsApi.setPublished('security', false)
    expect(http.put).toHaveBeenCalledWith('/fields/security', { is_published: false })
  })
})
