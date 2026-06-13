<template>
  <div class="grid-element w-full" :style="gridStyle">
    <div
      v-for="(col, colIdx) in children"
      :key="colIdx"
      class="grid-col flex flex-col gap-2"
    >
      <!-- Column label -->
      <div class="text-xs text-gray-400 text-center select-none pb-1 border-b border-dashed border-gray-200">
        ستون {{ colIdx + 1 }}
      </div>

      <!-- Draggable child elements -->
      <draggable
        v-model="children[colIdx]"
        group="grid-children"
        item-key="id"
        ghost-class="opacity-40"
        class="flex flex-col gap-2 flex-1"
        @end="persistChildren"
        @dragover.native.prevent
      >
        <template #item="{ element: child }">
          <GridChildElement
            :child="child"
            :grid-id="gridId"
            :col-idx="colIdx"
            @update="(data) => onChildUpdate(colIdx, child.id, data)"
            @remove="onChildRemove(colIdx, child.id)"
          />
        </template>

        <!-- Empty drop zone (always visible so columns accept sidebar drags) -->
        <template #footer>
          <div
            class="drop-zone min-h-14 border-2 border-dashed rounded flex items-center justify-center transition-colors"
            :class="dragOverCol === colIdx ? 'border-blue-400 bg-blue-50' : 'border-gray-200 bg-gray-50'"
            @dragover.prevent="dragOverCol = colIdx"
            @dragleave="dragOverCol = null"
            @drop.prevent="onDrop($event, colIdx)"
          >
            <span class="text-xs text-gray-400 select-none">
              {{ col.length === 0 ? '+ بکشید اینجا' : '+' }}
            </span>
          </div>
        </template>
      </draggable>

      <!-- Quick-add buttons -->
      <div class="flex justify-center gap-1 pt-1">
        <button
          v-for="type in allowedTypes"
          :key="type.key"
          @click.stop="addChild(colIdx, type.key)"
          class="px-2 py-0.5 text-xs bg-white border border-gray-200 rounded hover:border-blue-400 hover:text-blue-600 transition-colors"
          :title="'افزودن ' + type.label"
        >
          {{ type.icon }} {{ type.label }}
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { computed, ref, watch } from 'vue'
import draggable from 'vuedraggable'
import { useBuilderStore } from '../../stores/builderStore'
import GridChildElement from './GridChildElement.vue'

const props = defineProps({
  element: { type: Object, required: true },
})

const builder = useBuilderStore()
const dragOverCol = ref(null)

const gridId = computed(() => props.element.id)
const content  = computed(() => props.element.content  ?? {})
const settings = computed(() => props.element.settings ?? {})
const colCount = computed(() => content.value.columns ?? 2)

const gridStyle = computed(() => ({
  display: 'grid',
  gridTemplateColumns: `repeat(${colCount.value}, 1fr)`,
  gap: settings.value.gap ?? '16px',
}))

const allowedTypes = [
  { key: 'text',   icon: '📝', label: 'متن'    },
  { key: 'image',  icon: '🖼️', label: 'تصویر'  },
  { key: 'button', icon: '🔘', label: 'دکمه'   },
]

// -----------------------------------------------------------------------
// children: 2-D array  [[col0 items], [col1 items], ...]
// -----------------------------------------------------------------------
function initChildren() {
  const existing = content.value.children
  const arr = []
  for (let i = 0; i < colCount.value; i++) {
    arr.push(Array.isArray(existing?.[i]) ? [...existing[i]] : [])
  }
  return arr
}

const children = ref(initChildren())

// Keep local state in sync when the store updates (e.g., after save round-trip)
watch(
  () => props.element.content,
  () => { children.value = initChildren() },
  { deep: true }
)

// -----------------------------------------------------------------------
// Helpers
// -----------------------------------------------------------------------
const TYPE_DEFAULTS = {
  text:   { content: { html: '<p>متن خود را اینجا بنویسید</p>', tag: 'p' },
            settings: { fontSize: '14px', color: '#333', textAlign: 'right', fontWeight: 'normal', lineHeight: '1.6' } },
  image:  { content: { src: '', alt: '', caption: '' },
            settings: { width: '100%', height: 'auto', borderRadius: '0', objectFit: 'cover' } },
  button: { content: { label: 'کلیک کنید', url: '#', target: '_self' },
            settings: { backgroundColor: '#3B82F6', color: '#fff', padding: '8px 16px', borderRadius: '6px', fontSize: '14px' } },
}

function makeChild(type) {
  return { id: crypto.randomUUID(), type, ...TYPE_DEFAULTS[type] }
}

async function addChild(colIdx, type) {
  if (!children.value[colIdx]) children.value[colIdx] = []
  children.value[colIdx].push(makeChild(type))
  await persistChildren()
}

async function onChildUpdate(colIdx, childId, data) {
  const child = children.value[colIdx]?.find(c => c.id === childId)
  if (!child) return
  if (data.content)  child.content  = { ...child.content,  ...data.content }
  if (data.settings) child.settings = { ...child.settings, ...data.settings }
  await persistChildren()
}

async function onChildRemove(colIdx, childId) {
  children.value[colIdx] = children.value[colIdx].filter(c => c.id !== childId)
  await persistChildren()
}

async function onDrop(event, colIdx) {
  dragOverCol.value = null
  const type = event.dataTransfer.getData('elementType')
  if (type && allowedTypes.some(t => t.key === type)) {
    await addChild(colIdx, type)
  }
}

async function persistChildren() {
  // Deep-clone to break reactive proxy reference; send only grid-relevant fields
  const childrenSnapshot = JSON.parse(JSON.stringify(children.value))
  await builder.updateElement(props.element.id, {
    content: {
      columns: content.value.columns ?? 2,
      children: childrenSnapshot,
    },
  })
}
</script>

<style scoped>
.drop-zone { min-height: 3.5rem; }
</style>
