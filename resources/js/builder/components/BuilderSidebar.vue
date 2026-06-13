<template>
  <aside class="builder-sidebar w-60 bg-gray-800 text-white flex flex-col overflow-y-auto">
    <div class="p-4 border-b border-gray-700">
      <h3 class="text-xs font-semibold text-gray-400 uppercase tracking-wider">کتابخانه المان‌ها</h3>
    </div>

    <div class="p-3 flex flex-col gap-2">
      <div
        v-for="el in elements"
        :key="el.type"
        draggable="true"
        @dragstart="onDragStart($event, el.type)"
        @dragend="onDragEnd"
        class="flex items-center gap-3 p-3 bg-gray-700 hover:bg-gray-600 rounded-lg cursor-grab active:cursor-grabbing transition-colors select-none"
        :title="'کشیدن ' + el.label + ' به canvas'"
      >
        <span class="text-xl">{{ el.icon }}</span>
        <div>
          <div class="text-sm font-medium">{{ el.label }}</div>
          <div class="text-xs text-gray-400">{{ el.description }}</div>
        </div>
      </div>
    </div>

    <div class="p-4 mt-auto border-t border-gray-700">
      <p class="text-xs text-gray-500 text-center">المان‌ها را به canvas بکشید</p>
    </div>
  </aside>
</template>

<script setup>
const elements = [
  { type: 'text',   icon: '📝', label: 'متن',   description: 'عنوان یا پاراگراف' },
  { type: 'image',  icon: '🖼️', label: 'تصویر', description: 'آپلود یا URL' },
  { type: 'button', icon: '🔘', label: 'دکمه',  description: 'دکمه CTA' },
  { type: 'grid',   icon: '⊞',  label: 'گرید',  description: 'چند ستونه' },
]

const emit = defineEmits(['drag-start', 'drag-end'])

function onDragStart(event, type) {
  event.dataTransfer.setData('elementType', type)
  event.dataTransfer.effectAllowed = 'copy'
  emit('drag-start', type)
}

function onDragEnd() {
  emit('drag-end')
}
</script>
