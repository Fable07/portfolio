import { withField } from '@/config/fields'
import { ApiError, http, upload, uploadExternal } from './client'

/**
 * Standard endpoints for a Laravel resource controller.
 *   list({ field, drafts })  one portfolio field's items (default developer);
 *                            drafts: true = admin only, include unpublished items
 *   create({ field, … })     the item's field travels in the body
 *   update(id, partial)      partial updates are fine, e.g. { is_featured: true }
 *   reorder([3, 1, 2], { field })  save display order (every id must be in that field)
 * Shared resources (hobbies) simply ignore `field`.
 */
function resource(name) {
  return {
    list: ({ drafts = false, field } = {}) =>
      http.get(withField(`/${name}`, field, drafts ? { drafts: 1 } : {})),
    create: (data) => http.post(`/${name}`, data),
    update: (id, data) => http.put(`/${name}/${id}`, data),
    remove: (id, { keepalive = false } = {}) =>
      http.delete(`/${name}/${id}`, undefined, { keepalive }),
    reorder: (ids, { field } = {}) =>
      http.put(`/${name}/reorder`, field ? { order: ids, field } : { order: ids }),
  }
}

export const authApi = {
  login: (email, password) => http.post('/auth/login', { email, password }),
  me: () => http.get('/auth/me'),
  logout: () => http.post('/auth/logout'),
}

export const projectsApi = {
  ...resource('projects'),
  get: (id) => http.get(`/projects/${id}`),
}

/**
 * Site owner's profile, one per field. get() returns {} until that field's profile is saved.
 * The field is chosen by the URL only: a `field` key in the data (e.g. a profile copied from
 * Developer) is dropped, because the API would let it override ?field= and save to the wrong row.
 */
export const profileApi = {
  get: (field) => http.get(withField('/profile', field)),
  update: (data, field) => http.put(withField('/profile', field), withoutField(data)),
}

/** Live portfolio fields, e.g. ['developer', 'network'] (see stores/fields.js). */
export const fieldsApi = {
  list: () => http.get('/fields'),
  /** Admin: show or hide a field (its profile must be saved; Developer can't be hidden). */
  setPublished: (field, isPublished) => http.put(`/fields/${field}`, { is_published: isPublished }),
}
export const certificationsApi = resource('certifications')
export const hobbiesApi = resource('hobbies')
export const timelineApi = resource('timeline')

/** Resume, one per field. */
export const resumeApi = {
  get: (field) => http.get(withField('/resume', field)),
  /** @param {{ pdf_url?: string, pdf?: object|null }} data */
  update: (data, field) => http.put(withField('/resume', field), withoutField(data)),
}

/**
 * Media — files are uploaded first, then the returned JSON item is saved with the content.
 * collection: 'projects' | 'certifications' | 'hobbies' | 'resume'
 */
export const mediaApi = {
  /**
   * Upload a file and get its media item back.
   * With Cloudinary the file goes straight from the browser to Cloudinary (the API only
   * signs the upload, then verifies it), so large videos never pass through the API server.
   * Otherwise (local driver) the file is posted to the API.
   */
  async upload(file, collection, { onProgress, signal } = {}) {
    const ticket = await http.post('/media/sign', { collection, name: file.name, size: file.size })
    throwIfCancelled(signal)

    if (!ticket.direct) {
      const form = new FormData()
      form.append('file', file)
      form.append('collection', collection)
      return upload('/media', form, { onProgress, signal })
    }

    const form = new FormData()
    Object.entries(ticket.fields).forEach(([name, value]) => form.append(name, value))
    form.append('file', file)
    const stored = await uploadExternal(ticket.upload_url, form, {
      // Keep the bar short of 100% until the API has verified the upload
      onProgress: (percent) => onProgress?.(Math.min(percent, 99)),
      signal,
    })

    return http.post('/media/register', {
      collection,
      kind: ticket.kind,
      public_id: stored.public_id,
      name: file.name,
    })
  },
  /** YouTube / Vimeo link → embed item (nothing is stored) */
  embed: (url) => http.post('/media/embed', { url }),
  /** Delete an uploaded file that was never saved to content */
  discard: (item) =>
    http.delete('/media', {
      provider: item.provider,
      key: item.key,
      resource_type: item.resource_type ?? null,
    }),
}

/** Copy of `data` without its `field` key (see profileApi). */
function withoutField(data) {
  return Object.fromEntries(Object.entries(data ?? {}).filter(([key]) => key !== 'field'))
}

function throwIfCancelled(signal) {
  if (signal?.aborted) throw new ApiError('Upload cancelled.', { status: 0 })
}

/**
 * Contact messages. send() is public; the rest need an admin token.
 * list() returns { data: [...], unread: n }.
 */
export const messagesApi = {
  send: (message) => http.post('/messages', message),
  list: () => http.get('/messages'),
  setRead: (id, read) => http.put(`/messages/${id}`, { read }),
  remove: (id, { keepalive = false } = {}) =>
    http.delete(`/messages/${id}`, undefined, { keepalive }),
}

export const visitorsApi = {
  increment: (visitorId) => http.post('/visitors/increment', { visitor_id: visitorId }),
}

export { ApiError } from './client'
