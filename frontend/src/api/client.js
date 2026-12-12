const BASE_URL = import.meta.env.VITE_API_URL?.replace(/\/+$/, '')

if (!BASE_URL) {
  throw new Error('VITE_API_URL is not set. Copy .env.example to .env.local and set it.')
}

export class ApiError extends Error {
  constructor(message, { status = 0, errors = {} } = {}) {
    super(message)
    this.name = 'ApiError'
    this.status = status
    this.errors = errors // Laravel validation errors: { field: [messages] }
  }
}

let getToken = () => null
let onUnauthorized = () => {}

/** Wire auth into the client without importing the store (avoids circular imports). */
export function configureAuth({ tokenGetter, unauthorizedHandler }) {
  getToken = tokenGetter
  onUnauthorized = unauthorizedHandler
}

/**
 * @param {string} method
 * @param {string} path
 * @param {object} [body]
 * @param {{ keepalive?: boolean }} [extra]  keepalive lets the request finish even if the
 *        page is closing (used to complete an "Undo"-able delete on tab close)
 */
export async function request(method, path, body, { keepalive = false } = {}) {
  const options = { method, keepalive, headers: { Accept: 'application/json' } }
  const token = getToken()
  if (token) options.headers.Authorization = `Bearer ${token}`
  if (body !== undefined) {
    options.headers['Content-Type'] = 'application/json'
    options.body = JSON.stringify(body)
  }

  let res
  try {
    res = await fetch(`${BASE_URL}${path}`, options)
  } catch {
    throw new ApiError('Cannot reach the server. Check your connection and try again.')
  }

  const data = res.status === 204 ? null : await res.json().catch(() => null)

  if (!res.ok) {
    if (res.status === 401 && token) onUnauthorized()
    const message =
      res.status === 429
        ? 'Too many attempts. Please wait a minute and try again.'
        : data?.message || `Request failed (${res.status})`
    throw new ApiError(message, { status: res.status, errors: data?.errors })
  }

  return data
}

/**
 * POST multipart/form-data with progress reporting.
 * Uses XMLHttpRequest because fetch() can't report upload progress.
 * Resolves with { status, data } for any response; rejects only on network error / abort.
 */
function postForm(url, formData, { onProgress, signal, headers = {} } = {}) {
  return new Promise((resolve, reject) => {
    if (signal?.aborted) return reject(new ApiError('Upload cancelled.', { status: 0 }))
    const xhr = new XMLHttpRequest()
    xhr.open('POST', url)
    Object.entries(headers).forEach(([name, value]) => xhr.setRequestHeader(name, value))

    xhr.upload.onprogress = (event) => {
      if (event.lengthComputable) onProgress?.(Math.round((event.loaded / event.total) * 100))
    }
    xhr.onload = () => {
      let data = null
      try {
        data = JSON.parse(xhr.responseText)
      } catch {
        // non-JSON error page (e.g. PHP upload limit exceeded)
      }
      resolve({ status: xhr.status, data })
    }
    xhr.onerror = () => reject(new ApiError('Upload failed — cannot reach the server.'))
    xhr.onabort = () => reject(new ApiError('Upload cancelled.', { status: 0 }))
    signal?.addEventListener('abort', () => xhr.abort())

    xhr.send(formData)
  })
}

/**
 * Upload a file to this API (multipart/form-data) with progress reporting.
 *
 * @param {string} path
 * @param {FormData} formData
 * @param {{ onProgress?: (percent: number) => void, signal?: AbortSignal }} options
 */
export async function upload(path, formData, { onProgress, signal } = {}) {
  const headers = { Accept: 'application/json' }
  const token = getToken()
  if (token) headers.Authorization = `Bearer ${token}`

  const { status, data } = await postForm(`${BASE_URL}${path}`, formData, {
    onProgress,
    signal,
    headers,
  })
  if (status >= 200 && status < 300) return data
  if (status === 401 && token) onUnauthorized()
  const message =
    status === 413
      ? 'File is too large for the server.'
      : data?.errors?.file?.[0] || data?.message || `Upload failed (${status})`
  throw new ApiError(message, { status, errors: data?.errors })
}

/**
 * Upload a file straight to a storage provider (e.g. Cloudinary) using a signed
 * ticket from the API. No API token is sent — the signature is the authorization.
 *
 * @param {string} url       ticket.upload_url
 * @param {FormData} formData  ticket.fields + the file
 */
export async function uploadExternal(url, formData, { onProgress, signal } = {}) {
  const { status, data } = await postForm(url, formData, { onProgress, signal })
  if (status >= 200 && status < 300) return data
  throw new ApiError(data?.error?.message || `Upload failed (${status})`, { status })
}

export const http = {
  get: (path) => request('GET', path),
  post: (path, body) => request('POST', path, body ?? {}),
  put: (path, body) => request('PUT', path, body ?? {}),
  delete: (path, body, extra) => request('DELETE', path, body, extra),
}
