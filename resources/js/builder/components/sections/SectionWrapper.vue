<template>
  <section
    class="section-wrapper relative group/section mb-2"
    :class="{ 'ring-2 ring-indigo-400': isSelected }"
    :style="sectionStyle"
    @click.stop="selectThisSection"
    @dragover.prevent
    @drop="onDrop"
  >
    <!-- Section controls (hover) -->
    <div class="absolute top-2 right-2 opacity-0 group-hover/section:opacity-100 transition-opacity flex gap-1 z-10">
      <button @click.stop="$emit('move-up')"  class="ctrl-btn" title="بالا">↑</button>
      <button @click.stop="$emit('move-down')" class="ctrl-btn" title="پایین">↓</button>
      <button @click.stop="selectThisSection" class="ctrl-btn" title="تنظیمات">⚙</button>
      <button @click.stop="$emit('remove')"    class="ctrl-btn ctrl-btn--danger" title="حذف">✕</button>
    </div>

    <!-- Elements list (draggable) -->
    <draggable
      v-model="localElements"
      group="elements"
      item-key="id"
      class="min-h-16 flex flex-col gap-3"
      ghost-class="opacity-40"
      @end="onElementReorder"
    >
      <template #item="{ element }">
        <BaseElement :element="element" :key="element.id" />
      </template>

      <template #footer>
        <div v-if="localElements.length === 0" class="flex items-center justify-center h-16 text-gray-400 text-sm border-2 border-dashed border-gray-200 rounded">
          المان بکشید اینجا یا انتخاب کنید
        </div>
      </template>
    </draggable>

    <!-- Add element button -->
    <div class="mt-3 flex justify-center opacity-0 group-hover/section:opacity-100 transition-opacity">
      <div class="flex gap-2">
        <button
          v-for="type in elementTypes"
          :key="type.key"
          @click.stop="addElement(type.key)"
          class="px-2 py-1 bg-white border border-gray-300 hover:border-blue-400 hover:text-blue-600 rounded text-xs transition-colors shadow-sm"
        >
          {{ type.icon }} {{ type.label }}
        </button>
      </div>
    </div>
  </section>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import draggable from 'vuedraggable'
import { useBuilderStore } from '../../stores/builderStore'
import { useUiStore } from '../../stores/uiStore'
import BaseElement from '../elements/BaseElement.vue'

const props = defineProps({
  section: { type: Object, required: true },
})
const emit = defineEmits(['move-up', 'move-down', 'remove'])

const builder = useBuilderStore()
const ui = useUiStore()

const localElements = ref([...(props.section.elements ?? [])])

watch(() => props.section.elements, (val) => {
  localElements.value = [...(val ?? [])]
}, { deep: true })

const isSelected = computed(() => ui.selectedSectionId === props.section.id)

const settings = computed(() => props.section.settings ?? {})

const sectionStyle = computed(() => ({
  backgroundColor: settings.value.backgroundColor ?? '#ffffff',
  paddingTop: settings.value.paddingTop ?? '40px',
  paddingBottom: settings.value.paddingBottom ?? '40px',
  paddingLeft: '24px',
  paddingRight: '24px',
}))

const elementTypes = [
  { key: 'text',   icon: '📝', label: 'متن' },
  { key: 'image',  icon: '🖼️', label: 'تصویر' },
  { key: 'button', icon: '🔘', label: 'دکمه' },
  { key: 'grid',   icon: '⊞',  label: 'گرید' },
]

function selectThisSection() {
  ui.selectSection(props.section.id)
}

async function addElement(type) {
  await builder.addElement(props.section.id, type)
}

async function onElementReorder() {
  await builder.reorderElements(props.section.id, localElements.value)
}

async function onDrop(event) {
  const type = event.dataTransfer.getData('elementType')
  if (type) {
    await builder.addElement(props.section.id, type)
  }
}
</script>

<style scoped>
.ctrl-btn {
  @apply w-7 h-7 bg-white border border-gray-300 rounded shadow-sm text-gray-600 hover:bg-gray-50 text-xs flex items-center justify-center transition-colors;
}
.ctrl-btn--danger {
  @apply hover:bg-red-50 hover:text-red-600 hover:border-red-300;
}
</style>
