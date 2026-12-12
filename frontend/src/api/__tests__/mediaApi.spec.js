import { beforeEach, describe, expect, it, vi } from 'vitest'

// Full mock: the real client needs VITE_API_URL at import time
vi.mock('../client', () => ({
  ApiError: class ApiError extends Error {},
  http: { post: vi.fn(), get: vi.fn(), put: vi.fn(), delete: vi.fn() },
  upload: vi.fn(),
  uploadExternal: vi.fn(),
}))

const { http, upload, uploadExternal } = await import('../client')
const { mediaApi } = await import('../index')

const file = new File(['x'], 'clip.mov', { type: 'video/quicktime' })

describe('mediaApi.upload', () => {
  beforeEach(() => vi.clearAllMocks())

  it('uploads straight to Cloudinary with the signed ticket, then registers', async () => {
    const item = { id: '1', type: 'video' }
    http.post
      .mockResolvedValueOnce({
        direct: true,
        kind: 'video',
        upload_url: 'https://api.cloudinary.com/v1_1/demo/video/upload',
        fields: { folder: 'portfolio/hobbies', signature: 'abc', api_key: 'key' },
      })
      .mockResolvedValueOnce(item)
    uploadExternal.mockImplementation(async (url, form, { onProgress }) => {
      onProgress(100)
      return { public_id: 'portfolio/hobbies/u1' }
    })
    const progress = []

    const result = await mediaApi.upload(file, 'hobbies', { onProgress: (p) => progress.push(p) })

    expect(result).toBe(item)
    expect(http.post).toHaveBeenNthCalledWith(1, '/media/sign', {
      collection: 'hobbies',
      name: 'clip.mov',
      size: 1,
    })
    const [url, form] = uploadExternal.mock.calls[0]
    expect(url).toBe('https://api.cloudinary.com/v1_1/demo/video/upload')
    expect(form.get('signature')).toBe('abc')
    expect(form.get('file')).toBeInstanceOf(File)
    expect(http.post).toHaveBeenNthCalledWith(2, '/media/register', {
      collection: 'hobbies',
      kind: 'video',
      public_id: 'portfolio/hobbies/u1',
      name: 'clip.mov',
    })
    expect(progress).toEqual([99]) // 100% only once the API has verified it
    expect(upload).not.toHaveBeenCalled()
  })

  it('falls back to uploading through the API when direct upload is off', async () => {
    http.post.mockResolvedValueOnce({ direct: false })
    upload.mockResolvedValueOnce({ id: '2' })

    await expect(mediaApi.upload(file, 'projects')).resolves.toEqual({ id: '2' })

    const [path, form] = upload.mock.calls[0]
    expect(path).toBe('/media')
    expect(form.get('collection')).toBe('projects')
    expect(uploadExternal).not.toHaveBeenCalled()
  })

  it('stops after signing when the upload was cancelled', async () => {
    const controller = new AbortController()
    http.post.mockImplementationOnce(async () => {
      controller.abort()
      return { direct: true, fields: {} }
    })

    await expect(mediaApi.upload(file, 'hobbies', { signal: controller.signal })).rejects.toThrow(
      'Upload cancelled.',
    )
    expect(uploadExternal).not.toHaveBeenCalled()
  })
})
