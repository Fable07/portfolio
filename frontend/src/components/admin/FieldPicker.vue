<!--
  FieldPicker — choose a portfolio field (💻 Developer · 🌐 Network · 🛡️ Security · 📡 IoT).

  <FieldPicker v-model="editor.form.field" legend="Field" hint="…" />

  Used in the admin header (which field you are editing) and in item editors (which field
  an item belongs to — changing it moves the item). `compact` = smaller pills for the header.
  The parent may refuse a change (e.g. unsaved edits): the pills then snap back to v-model.
-->
<template>
  <fieldset ref="root" class="m-0 border-0 p-0">
    <legend
      class="mb-1.5 p-0 text-xs font-semibold tracking-wide text-muted uppercase"
      :class="{ 'sr-only': hideLegend }"
    >
      {{ legend }}
    </legend>
    <div class="grid gap-1.5" :class="columns === 4 ? 'grid-cols-4' : 'grid-cols-2'">
      <label
        v-for="field in FIELDS"
        :key="field.key"
        class="flex cursor-pointer items-center justify-center gap-1.5 rounded-xl border font-semibold whitespace-nowrap"
        :class="[
          compact ? 'px-2 py-1.5 text-xs' : 'px-3 py-2.5 text-sm',
          modelValue === field.key
            ? 'border-accent bg-accent/10 text-accent'
            : 'border-line text-muted hover:text-heading',
        ]"
      >
        <input
          type="radio"
          :name="name"
          :value="field.key"
          :checked="modelValue === field.key"
          class="sr-only"
          @change="onChange(field.key)"
        />
        <span aria-hidden="true">{{ field.icon }}</span>
        {{ field.label }}
        <span v-if="liveFields && !liveFields.includes(field.key)" class="sr-only">
          (not public yet)</span
        >
        <span
          v-if="liveFields && !liveFields.includes(field.key)"
          class="size-1.5 rounded-full bg-amber-300"
          title="Not public yet — save this field's profile to publish it"
          aria-hidden="true"
        />
      </label>
    </div>
    <p v-if="hint" class="m-0 mt-1.5 text-xs text-muted/80">{{ hint }}</p>
  </fieldset>
</template>

<script setup>
import { nextTick, ref, useId } from 'vue'
import { FIELDS } from '@/config/fields'

const props = defineProps({
  modelValue: { type: String, required: true },
  legend: { type: String, default: 'Field' },
  hideLegend: { type: Boolean, default: false },
  hint: { type: String, default: '' },
  compact: { type: Boolean, default: false },
  columns: { type: Number, default: 2 }, // 2 or 4
  /** Keys of public fields; others get an amber "not public yet" dot. Omit to hide dots. */
  liveFields: { type: Array, default: null },
})
const emit = defineEmits(['update:modelValue'])

const name = `field-${useId()}`
const root = ref(null)

async function onChange(key) {
  emit('update:modelValue', key)
  await nextTick()
  // The browser already moved the selection; if the parent kept the old value, move it back
  root.value?.querySelectorAll('input').forEach((input) => {
    input.checked = input.value === props.modelValue
  })
}
</script>
