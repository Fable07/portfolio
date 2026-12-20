import { computed, ref } from 'vue'
import { fieldsApi, profileApi } from '@/api'
import { DEFAULT_AVATAR, defaultProfile } from '@/config/profile'
import { resolveIcon } from '@/utils/icons'
import { cloneMedia, previewUrl } from '@/utils/media'
import { perFieldStore } from './perFieldStore'
import { FIELDS } from '@/config/fields'

/** Basics + social links: one copy shared by every field (the API saves it to all of them). */
export const SHARED_PROFILE_KEYS = [
  'name',
  'handle',
  'email',
  'location',
  'availability',
  'avatar',
  'social_links',
]

/** The shared part of a profile. */
export const pickShared = (data) =>
  Object.fromEntries(
    SHARED_PROFILE_KEYS.filter((key) => key in data).map((key) => [key, data[key]]),
  )

/**
 * Profile store — "about the owner" content (name, roles, skills, socials…).
 *
 *   raw      data in API shape (saved profile, or defaults from config/profile.js)
 *   profile  display-ready version for components (camelCase, icon URLs resolved)
 *
 * Public pages call load() and read `profile`; /admin/profile edits a copy of `raw`
 * and calls save().
 *
 * One store per portfolio field: useProfileStore('network'). No argument = Developer.
 * Until a field's profile is saved, `raw` shows the defaults (for Developer that is what
 * the live site shows; other fields aren't public until saved — see stores/fields.js).
 * Basics and social links are shared (SHARED_PROFILE_KEYS): saving one field updates them in
 * the other fields' stores too; roles, about and skills belong to one field.
 */
export const useProfileStore = perFieldStore('profile', (field) => () => {
  const saved = ref(null) // null until the API returns a saved profile
  const status = ref('idle')
  const error = ref(null)
  let inFlight = null

  const isLoading = computed(() => status.value === 'idle' || status.value === 'loading')
  const isCustomized = computed(() => !!saved.value)
  /** Visitors can open this field (a hidden field keeps its content; admin only sees it). */
  const isPublished = computed(() => saved.value?.is_published !== false)

  /** API-shaped data: saved values over defaults (a field saved empty stays empty). */
  const raw = computed(() => ({ ...defaultProfile, ...saved.value }))

  const profile = computed(() => {
    const data = raw.value
    return {
      name: data.name,
      handle: data.handle || 'guest',
      email: data.email || '',
      location: data.location || '',
      availability: data.availability || '',
      roles: data.roles?.length ? data.roles : [''],
      about: data.about ?? [],
      // A video avatar is a "moving portrait": its first frame is the still photo
      avatarVideo: data.avatar?.type === 'video' ? data.avatar : null,
      avatarUrl: previewUrl(data.avatar) || DEFAULT_AVATAR,
      avatarAlt: data.avatar?.alt || `Photo of ${data.name}`,
      skillGroups: (data.skill_groups ?? []).map((group) => ({
        title: group.title,
        skills: (group.skills ?? []).map((item) => ({
          name: item.name,
          iconUrl: resolveIcon(item.icon, item.icon_media, 'skill'),
        })),
      })),
      socialLinks: (data.social_links ?? []).map((link) => ({
        label: link.label,
        href: link.href,
        iconUrl: resolveIcon(link.icon, null, 'social'),
      })),
    }
  })

  async function load({ force = false } = {}) {
    if (status.value === 'ready' && !force) return
    if (inFlight) return inFlight
    if (status.value !== 'ready') status.value = 'loading'
    error.value = null

    inFlight = profileApi
      .get(field)
      .then((data) => {
        saved.value = data?.name ? data : null // GET returns {} before the first save
        status.value = 'ready'
      })
      .catch((err) => {
        error.value = err // defaults stay visible, so the site still works offline
        status.value = 'error'
      })
      .finally(() => (inFlight = null))
    return inFlight
  }

  async function save(data) {
    saved.value = await profileApi.update(data, field)
    status.value = 'ready'
    for (const { key } of FIELDS) {
      if (key !== field) useProfileStore(key).applyShared(saved.value)
    }
  }

  /** Another field saved the shared Basics / links: show them here too (no refetch needed). */
  function applyShared(data) {
    if (saved.value) saved.value = { ...saved.value, ...pickShared(data) }
  }

  /** Editable deep copy for the admin form */
  const editableCopy = () => cloneMedia(raw.value)

  /** Admin: show or hide this field on the public site (needs a saved profile). */
  async function setPublished(isPublished) {
    saved.value = await fieldsApi.setPublished(field, isPublished)
  }

  return {
    raw,
    profile,
    status,
    error,
    isLoading,
    isCustomized,
    isPublished,
    load,
    save,
    applyShared,
    setPublished,
    editableCopy,
  }
})
