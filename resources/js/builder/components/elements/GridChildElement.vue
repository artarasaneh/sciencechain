<template>
  <div
    class="grid-child relative group/gridchild rounded cursor-pointer"
    :class="isSelected ? 'ring-2 ring-blue-500 ring-offset-1' : 'hover:ring-1 hover:ring-gray-300'"
    @click.stop="select"
  >
    <!-- Selected header -->
    <div
      v-if="isSelected"
      class="absolute -top-6 right-0 z-20 flex items-center gap-1 bg-blue-600 text-white text-xs rounded-t px-2 py-0.5 whitespace-nowrap"
    >
      <span>{{ typeLabel }}</span>
      <button @click.stop="$emit('remove')" class="mr-1 hover:text-red-300 transition-colors">✕</button>
    </div>

    <!-- TEXT -->
    <div
      v-if="child.type === 'text'"
      class="outline-none w-full p-1 min-h-8"
      :contenteditable="isSelected"
      :style="textStyle"
      @dblclick="$event.target.focus()"
      @blur="onTextBlur"
      v-html="child.content?.html ?? '<p>متن</p>'"
    />

    <!-- IMAGE -->
    <div v-else-if="child.type === 'image'">
      <img
        v-if="child.content?.src"
        :src="child.content.src"
        :alt="child.content?.alt ?? ''"
        class="block max-w-full rounded"
        :style="imgStyle"
      />
      <div
        v-else
        class="flex flex-col items-center justify-center bg-gray-100 border-2 border-dashed border-gray-300 rounded cursor-pointer hover:bg-gray-50 transition-colors"
        style="min-height: 80px"
        @click.stop="fileInput?.click()"
      >
        <span class="text-xl mb-1">🖼️</span>
        <span class="text-xs text-gray-400">آپلود تصویر</span>
      </div>
      <input
        ref="fileInput"
        type="file"
        accept="image/*"
        class="hidden"
        @change="onFileChange"
      />
    </div>

    <!-- BUTTON -->
    <div v-else-if="child.type === 'button'" class="p-1">
      <span :style="btnStyle" class="inline-block rounded font-medium">
        {{ child.content?.label ?? 'دکمه' }}
      </span>
    </div>
  </div>
</template>

<script setup>
import { computed, ref } from 'vue'
import { useUiStore } from '../../stores/uiStore'
import { api } from '../../utils/api'

const props = defineProps({
  child:   { type: Object, required: true },
  gridId:  { type: Number, required: true },
  colIdx:  { type: Number, required: true },
})

const emit = defineEmits(['update', 'remove'])

const ui = useUiStore()
const fileInput = ref(null)

const isSelected = computed(
  () => ui.selectedGridChild?.childId === props.child.id
)

const typeLabels = { text: 'متن', image: 'تصویر', button: 'دکمه' }
const typeLabel = computed(() => typeLabels[props.child.type] ?? props.child.type)

function select() {
  ui.selectGridChild(props.gridId, props.colIdx, props.child.id)
}

// --- TEXT ---
const textStyle = computed(() => {
  const s = props.child.settings ?? {}
  return {
    fontSize:   s.fontSize   ?? '14px',
    color:      s.color      ?? '#333',
    textAlign:  s.textAlign  ?? 'right',
    fontWeight: s.fontWeight ?? 'normal',
    lineHeight: s.lineHeight ?? '1.6',
    direction:  'rtl',
  }
})

function onTextBlur(e) {
  const html = e.target.innerHTML
  if (html !== (props.child.content?.html ?? '')) {
    emit('update', { content: { ...props.child.content, html } })
  }
}

// --- IMAGE ---
const imgStyle = computed(() => {
  const s = props.child.settings ?? {}
  return {
    width:        s.width        ?? '100%',
    height:       s.height       ?? 'auto',
    borderRadius: s.borderRadius ?? '0',
    objectFit:    s.objectFit    ?? 'cover',
  }
})

async function onFileChange(event) {
  const file = event.target.files?.[0]
  if (!file) return
  const res = await api.elements.uploadImage(file)
  emit('update', { content: { ...props.child.content, src: res.data.data.url } })
}

// --- BUTTON ---
const btnStyle = computed(() => {
  const s = props.child.settings ?? {}
  return {
    backgroundColor: s.backgroundColor ?? '#3B82F6',
    color:           s.color           ?? '#fff',
    padding:         s.padding         ?? '8px 16px',
    borderRadius:    s.borderRadius    ?? '6px',
    fontSize:        s.fontSize        ?? '14px',
  }
})
</script>
