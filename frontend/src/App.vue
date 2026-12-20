<!--
  App — root component.
   • renders the matched route (the page frame comes from each route's layout)
   • sets the default page title/description from route meta (views can override with useHead)
   • mounts the command palette and global keyboard shortcuts for the public site
  See src/router/index.js for the route → layout → view mapping.
-->
<template>
  <RouterView />
  <CommandPalette v-if="!isAdmin" />
</template>

<script setup>
import { computed } from 'vue'
import { useRoute } from 'vue-router'
import { useHead } from '@unhead/vue'
import CommandPalette from '@/components/palette/CommandPalette.vue'
import { useGlobalShortcuts } from '@/composables/useCommandPalette'
import { useField } from '@/composables/useField'
import { DEFAULT_FIELD, fieldInfo } from '@/config/fields'

const route = useRoute()
const isAdmin = computed(() => route.path.startsWith('/admin'))
const field = useField()

useGlobalShortcuts()

// canonical + og:url point at the clean URL (no ?query or #hash) so search engines index one copy.
// Network/Security/IoT pages get the field in the title ("Projects · Network") and description,
// and <html data-field> switches the accent colour (main.css). Developer pages are unchanged.
useHead(() => {
  const isDeveloper = field.value === DEFAULT_FIELD
  const info = fieldInfo(field.value)
  const pageTitle = route.meta.title
  const description = isDeveloper
    ? (route.meta.description ?? 'Portfolio of Jefferson S. Caragay.')
    : `${info.description} portfolio of Jefferson S. Caragay${pageTitle ? ` — ${pageTitle}` : ''}.`
  const url = window.location.origin + route.path
  return {
    title:
      isDeveloper || route.name === 'not-found'
        ? pageTitle
        : [pageTitle, info.label].filter(Boolean).join(' · '),
    htmlAttrs: { 'data-field': isDeveloper ? undefined : field.value },
    link: [{ rel: 'canonical', href: url }],
    meta: [
      { name: 'description', content: description },
      { property: 'og:description', content: description },
      { property: 'og:url', content: url },
      // keep the admin panel and 404 pages out of search results
      ...(isAdmin.value || route.name === 'not-found'
        ? [{ name: 'robots', content: 'noindex, nofollow' }]
        : []),
    ],
  }
})
</script>
