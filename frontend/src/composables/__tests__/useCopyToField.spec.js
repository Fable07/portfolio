import { beforeEach, describe, expect, it, vi } from 'vitest'
import { createPinia, setActivePinia } from 'pinia'

// The real API client needs VITE_API_URL at import time (pulled in via useCrudEditor)
vi.mock('@/api/client', () => ({
  ApiError: class ApiError extends Error {},
  http: { post: vi.fn(), get: vi.fn(), put: vi.fn(), delete: vi.fn() },
  upload: vi.fn(),
  uploadExternal: vi.fn(),
}))

const { copyPayload, useCopyToField } = await import('../useCopyToField')

const project = {
  id: 12,
  field: 'developer',
  order: 3,
  created_at: '2026-12-20T00:00:00Z',
  updated_at: '2026-12-20T00:00:00Z',
  is_published: true,
  is_featured: true,
  title: 'Home lab',
  description: 'VLANs and a firewall',
  media: [
    {
      id: 'm1',
      type: 'image',
      provider: 'cloudinary',
      key: 'portfolio/projects/a',
      url: 'https://x/a.webp',
    },
  ],
  case_study: { problem: 'Flat network' },
}

describe('copy to another field', () => {
  beforeEach(() => setActivePinia(createPinia()))

  it('copies the content and media as a draft in the target field', () => {
    const copy = copyPayload(project, 'network')

    expect(copy).toEqual({
      title: 'Home lab',
      description: 'VLANs and a firewall',
      media: project.media,
      case_study: { problem: 'Flat network' },
      field: 'network',
      is_published: false,
    })
    // A deep copy: editing the copy later never changes the original in the list
    expect(copy.media).not.toBe(project.media)
    expect(copy.media[0].key).toBe('portfolio/projects/a') // same file, not re-uploaded
  })

  it('creates the copy through the target field store', async () => {
    const create = vi.fn(async () => ({ id: 13 }))
    const useStore = vi.fn(() => ({ create }))
    const { copyTo, copyingId } = useCopyToField(useStore, 'Project')

    const pending = copyTo(project, 'iot')
    expect(copyingId.value).toBe(12)
    await pending

    expect(useStore).toHaveBeenCalledWith('iot')
    expect(create).toHaveBeenCalledWith(
      expect.objectContaining({ field: 'iot', is_published: false }),
    )
    expect(copyingId.value).toBeNull()
  })
})
