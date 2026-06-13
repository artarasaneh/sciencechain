<template>
  <div
    :style="elementStyle"
    class="text-element w-full outline-none"
    :contenteditable="isEditing"
    @dblclick="startEdit"
    @blur="stopEdit"
    v-html="content.html"
  />
</template>

<script setup>
import { computed, ref } from 'vue'
import { useBuilderStore } from '../../stores/builderStore'

const props = defineProps({
  element: { type: Object, required: true },
  isSelected: { type: Boolean, default: false },
})

const builder = useBuilderStore()
const isEditing = ref(false)

const content = computed(() => props.element.content ?? {})
const settings = computed(() => props.element.settings ?? {})

const elementStyle = computed(() => ({
  fontSize: settings.value.fontSize ?? '16px',
  color: settings.value.color ?? '#333',
  textAlign: settings.value.textAlign ?? 'right',
  fontWeight: settings.value.fontWeight ?? 'normal',
  lineHeight: settings.value.lineHeight ?? '1.8',
  cursor: isEditing.value ? 'text' : 'default',
  minHeight: '1em',
}))

function startEdit(e) {
  isEditing.value = true
  e.target.focus()
}

async function stopEdit(e) {
  isEditing.value = false
  const html = e.target.innerHTML
  if (html !== content.value.html) {
    await builder.updateElement(props.element.id, { content: { ...content.value, html } })
  }
}
</script>
