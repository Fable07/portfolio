<!--
  CopyToFieldMenu — "⧉" button with a small menu of the other portfolio fields.

  <CopyToFieldMenu :current="field" :label="project.title" :busy="copyingId === project.id"
                   @copy="(target) => copyTo(project, target)" />

  Emits `copy` with the chosen field key; the page does the copying (useCopyToField).
-->
<template>
  <div class="relative">
    <button
      ref="trigger"
      type="button"
      class="btn-ghost px-2.5!"
      :aria-label="`Copy ${label} to another field`"
      :aria-expanded="open"
      :disabled="busy"
      title="Copy to another field"
      @click="open = !open"
    >
      {{ busy ? '…' : '⧉' }}
    </button>
    <div
      v-if="open"
      ref="menu"
      class="absolute top-full right-0 z-20 mt-1 grid w-44 gap-0.5 rounded-xl border border-line bg-card p-1.5 shadow-2xl"
      role="menu"
    >
      <p class="m-0 px-2 py-1 text-xs font-semibold text-muted">Copy as a draft to…</p>
      <button
        v-for="field in targets"
        :key="field.key"
        type="button"
        role="menuitem"
        class="flex items-center gap-2 rounded-lg px-2 py-1.5 text-left text-sm font-semibold text-heading hover:bg-accent/10"
        @click="choose(field.key)"
      >
        <span aria-hidden="true">{{ field.icon }}</span> {{ field.label }}
      </button>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { onClickOutside, onKeyStroke } from '@vueuse/core'
import { FIELDS } from '@/config/fields'

const props = defineProps({
  current: { type: String, required: true }, // the field being edited (not offered)
  label: { type: String, default: 'item' }, // item title, for screen readers
  busy: { type: Boolean, default: false },
})
const emit = defineEmits(['copy'])

const open = ref(false)
const trigger = ref(null)
const menu = ref(null)

const targets = computed(() => FIELDS.filter((field) => field.key !== props.current))

function choose(key) {
  open.value = false
  emit('copy', key)
}

onClickOutside(menu, () => (open.value = false), { ignore: [trigger] })
onKeyStroke('Escape', () => {
  if (!open.value) return
  open.value = false
  trigger.value?.focus()
})
</script>
