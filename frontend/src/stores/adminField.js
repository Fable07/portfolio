import { defineStore } from 'pinia'
import { ref } from 'vue'
import { DEFAULT_FIELD, isField } from '@/config/fields'

const STORAGE_KEY = 'admin.field'

/**
 * Admin field — which portfolio field the admin is editing (selector in the admin header).
 * Every list and editor (projects, certifications, timeline, profile, resume) shows that
 * field's content; hobbies and the inbox are shared. Remembered in localStorage.
 */
export const useAdminFieldStore = defineStore('admin-field', () => {
  const stored = readStored()
  const field = ref(isField(stored) ? stored : DEFAULT_FIELD)

  function select(key) {
    if (!isField(key)) return
    field.value = key
    try {
      localStorage.setItem(STORAGE_KEY, key)
    } catch {
      // private mode / storage full — the choice just won't survive a reload
    }
  }

  return { field, select }
})

function readStored() {
  try {
    return localStorage.getItem(STORAGE_KEY)
  } catch {
    return null
  }
}
