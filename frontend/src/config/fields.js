/**
 * Portfolio fields — the 3-in-1 portfolio (docs/DESIGN-3IN1.md).
 *
 * Every field has the same pages with its own content (profile: skills, tools, about;
 * projects, certifications, resume). Developer lives at the root (/projects); the others under
 * a prefix (/network/projects). Timeline, hobbies, contact and the visitor counter are shared;
 * Journey shows the shared timeline with the current field's projects and certifications.
 *
 * Keep the keys in sync with the backend's App\Enums\Field (a test checks the list).
 * A field other than Developer is public only once its profile is saved (GET /api/fields).
 */
export const FIELDS = [
  { key: 'developer', label: 'Developer', icon: '💻', description: 'Software development' },
  { key: 'network', label: 'Network', icon: '🌐', description: 'Networking' },
  { key: 'security', label: 'Security', icon: '🛡️', description: 'Cybersecurity' },
  { key: 'iot', label: 'IoT', icon: '📡', description: 'Internet of Things' },
]
// Each field also has an accent colour: [data-field] in src/styles/main.css

export const DEFAULT_FIELD = 'developer'

/** Fields that live under a URL prefix — used by the router's `:field` pattern. */
export const PREFIXED_FIELDS = FIELDS.map((field) => field.key).filter(
  (key) => key !== DEFAULT_FIELD,
)

export function isField(key) {
  return FIELDS.some((field) => field.key === key)
}

export function fieldInfo(key) {
  return FIELDS.find((field) => field.key === key) ?? FIELDS[0]
}

/** Route param for a field: Developer has no prefix, so its param is empty. */
export function fieldParam(key) {
  return key === DEFAULT_FIELD ? '' : key
}

/**
 * Add `field` to an API path. Developer is left out, so its requests stay exactly as they
 * were before fields existed (and share the API's cache entry).
 */
export function withField(path, field, params = {}) {
  const query = new URLSearchParams(params)
  if (field && field !== DEFAULT_FIELD) query.set('field', field)
  const text = query.toString()
  return text ? `${path}?${text}` : path
}

/**
 * The page to open when switching field from `routeName`: the same kind of page, except a
 * project's page (it belongs to one field) → the project list, and 404 → the field's home.
 */
export function switchTargetPage(routeName) {
  if (routeName === 'project-detail') return 'projects'
  if (!routeName || routeName === 'not-found') return 'profile'
  return routeName
}
