<template>
  <main
    class="builder-canvas flex-1 overflow-y-auto bg-gray-100"
    @click.self="ui.clearSelection()"
    @dragover.prevent
    @drop.self="onCanvasDrop"
  >
    <!-- Device preview wrapper -->
    <div class="mx-auto transition-all duration-300 my-6 bg-white shadow-lg min-h-screen"
         :style="canvasStyle">

      <!-- Sections -->
      <draggable
        v-model="localSections"
        group="sections"
        item-key="id"
        handle=".section-drag-handle"
        ghost-class="opacity-40"
        @end="onSectionReorder"
        class="flex flex-col"
      >
        <template #item="{ element: section, index }">
          <div class="relative">
            <div class="section-drag-handle absolute left-2 top-1/2 -translate-y-1/2 cursor-grab z-20 opacity-0 group-hover:opacity-100 text-gray-400">⠿</div>
            <SectionWrapper
              :section="section"
              @move-up="moveSectionUp(index)"
              @move-down="moveSectionDown(index)"
              @remove="removeSection(section.id)"
            />
          </div>
        </template>

        <template #footer>
          <!-- Empty state -->
          <div v-if="localSections.length === 0"
               class="flex flex-col items-center justify-center min-h-96 text-gray-400">
            <div class="text-6xl mb-4">📄</div>
            <p class="text-lg mb-6">صفحه خالی است</p>
            <button @click="addSection"
                    class="px-6 py-3 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition-colors text-sm font-medium">
              + افزودن سکشن
            </button>
          </div>
        </template>
      </draggable>

      <!-- Add section button (bottom) -->
      <div v-if="localSections.length > 0" class="flex justify-center py-6">
        <button @click="addSection"
                class="px-5 py-2 border-2 border-dashed border-gray-300 text-gray-500 rounded-lg hover:border-blue-400 hover:text-blue-600 transition-colors text-sm">
          + افزودن سکشن
        </button>
      </div>
    </div>
  </main>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import draggable from 'vuedraggable'
import { useBuilderStore } from '../stores/builderStore'
import { useUiStore } from '../stores/uiStore'
import SectionWrapper from './sections/SectionWrapper.vue'

const builder = useBuilderStore()
const ui = useUiStore()

const localSections = ref([...builder.sections])

watch(() => builder.sections, (val) => {
  localSections.value = [...val]
}, { deep: true })

const canvasStyle = computed(() => {
  const widths = { desktop: '100%', tablet: '768px', mobile: '375px' }
  return { width: widths[ui.previewMode] ?? '100%', minHeight: '100vh' }
})

async function addSection() {
  await builder.addSection()
}

async function removeSection(id) {
  await builder.removeSection(id)
}

async function onSectionReorder() {
  await builder.reorderSections(localSections.value)
}

function moveSectionUp(index) {
  if (index === 0) return
  const arr = [...localSections.value]
  ;[arr[index - 1], arr[index]] = [arr[index], arr[index - 1]]
  localSections.value = arr
  builder.reorderSections(arr)
}

function moveSectionDown(index) {
  if (index >= localSections.value.length - 1) return
  const arr = [...localSections.value]
  ;[arr[index], arr[index + 1]] = [arr[index + 1], arr[index]]
  localSections.value = arr
  builder.reorderSections(arr)
}

async function onCanvasDrop(event) {
  const type = event.dataTransfer.getData('elementType')
  if (!type) return
  // Drop on canvas with no section: create new section then add element
  const section = await builder.addSection()
  await builder.addElement(section.id, type)
}
</script>
