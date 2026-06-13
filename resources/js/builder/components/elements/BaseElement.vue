<template>
  <div
    class="base-element relative group"
    :class="{ 'ring-2 ring-blue-500 ring-offset-1': isSelected }"
    @click.stop="select"
  >
    <!-- Element controls -->
    <div
      v-if="isSelected"
      class="absolute -top-7 left-0 flex items-center gap-1 bg-blue-600 text-white text-xs rounded-t px-2 py-0.5 z-10"
    >
      <span>{{ typeLabel }}</span>
      <button @click.stop="remove" class="ml-2 hover:text-red-300 transition-colors" title="حذف">✕</button>
    </div>

    <component
      :is="elementComponent"
      :element="element"
      :is-selected="isSelected"
      @request-upload="handleUpload"
    />

    <!-- Hidden file input for image upload -->
    <input
      v-if="element.type === 'image'"
      ref="fileInput"
      type="file"
      accept="image/*"
      class="hidden"
      @change="onFileChange"
    />
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useBuilderStore } from '../../stores/builderStore'
import { useUiStore } from '../../stores/uiStore'
import { api } from '../../utils/api'
import TextElement from './TextElement.vue'
import ImageElement from './ImageElement.vue'
import ButtonElement from './ButtonElement.vue'
import GridElement from './GridElement.vue'

const props = defineProps({
  element: { type: Object, required: true },
})

const builder = useBuilderStore()
const ui = useUiStore()
const fileInput = ref(null)

const isSelected = computed(() => ui.selectedElementId === props.element.id)

const typeLabels = { text: 'متن', image: 'تصویر', button: 'دکمه', grid: 'گرید' }
const typeLabel = computed(() => typeLabels[props.element.type] ?? props.element.type)

const elementComponents = { text: TextElement, image: ImageElement, button: ButtonElement, grid: GridElement }
const elementComponent = computed(() => elementComponents[props.element.type])

function select() {
  ui.selectElement(props.element.id)
}

async function remove() {
  ui.clearSelection()
  await builder.removeElement(props.element.id)
}

function handleUpload() {
  fileInput.value?.click()
}

async function onFileChange(event) {
  const file = event.target.files?.[0]
  if (!file) return
  const res = await api.elements.uploadImage(file)
  await builder.updateElement(props.element.id, {
    content: { ...props.element.content, src: res.data.data.url },
  })
}
</script>
