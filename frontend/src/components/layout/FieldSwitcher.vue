<!--
  FieldSwitcher — switch the portfolio field: 💻 Developer · 🌐 Network · 🛡️ Security · 📡 IoT.

  Shows only public fields (stores/fields.js) and hides itself while only Developer is
  public, so the site looks exactly like a single portfolio until a second field launches.

  variant="rail"  desktop: vertical menu fixed to the right edge of the window
  variant="list"  mobile: rows inside the navigation drawer (emits "navigate" to close it)

  Switching keeps the visitor on the same kind of page (/projects → /network/projects).
  From a project's page it goes to the other field's project list (the project belongs
  to one field only); from the 404 page it goes to that field's home. Filters in the query
  string (?tag=…) are dropped.
-->
<template>
  <nav
    v-if="options.length > 1"
    aria-label="Portfolio field"
    :class="
      variant === 'rail'
        ? 'fixed top-1/2 right-3 z-50 -translate-y-1/2 rounded-2xl border border-line bg-card p-1.5 shadow-[0_6px_30px_rgba(2,6,12,0.35)] max-nav:hidden'
        : ''
    "
  >
    <ul
      class="m-0 list-none p-0"
      :class="variant === 'rail' ? 'flex flex-col gap-1' : 'grid grid-cols-2 gap-1.5'"
    >
      <li v-for="option in options" :key="option.key">
        <RouterLink
          :to="option.to"
          :aria-current="option.key === current ? 'page' : undefined"
          class="flex items-center rounded-xl font-semibold no-underline transition-colors"
          :class="[
            variant === 'rail'
              ? 'w-[68px] flex-col gap-0.5 px-1 py-2 text-[0.7rem]'
              : 'gap-2 px-3 py-2 text-sm',
            option.key === current
              ? 'bg-linear-to-r from-accent to-accent-2 text-ink shadow-[0_6px_16px_var(--glow)]'
              : 'text-muted hover:bg-accent/10 hover:text-heading',
          ]"
          @click="emit('navigate')"
        >
          <span :class="variant === 'rail' ? 'text-lg leading-none' : ''" aria-hidden="true">{{
            option.icon
          }}</span>
          {{ option.label }}
        </RouterLink>
      </li>
    </ul>
  </nav>
</template>

<script setup>
import { computed, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { useField } from '@/composables/useField'
import { FIELDS, fieldParam, switchTargetPage } from '@/config/fields'
import { useFieldsStore } from '@/stores/fields'

defineProps({
  variant: { type: String, default: 'rail' }, // 'rail' | 'list'
})
const emit = defineEmits(['navigate'])

const route = useRoute()
const current = useField()
const fields = useFieldsStore()

onMounted(() => fields.load())

const targetPage = computed(() => switchTargetPage(route.name))

const options = computed(() =>
  FIELDS.filter((field) => fields.status === 'ready' && fields.live.includes(field.key)).map(
    (field) => ({
      ...field,
      // No query: filters like ?tag=Vue or ?skill=Java belong to the field being left
      to: { name: targetPage.value, params: { field: fieldParam(field.key) } },
    }),
  ),
)
</script>
