<template>
  <div class="grid-element w-full" :style="gridStyle">
    <div
      v-for="i in columns"
      :key="i"
      class="grid-col min-h-16 bg-gray-50 border border-dashed border-gray-200 rounded flex items-center justify-center"
      :style="{ width: columnWidths[i - 1] ?? 'auto' }"
    >
      <span class="text-xs text-gray-400">ستون {{ i }}</span>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  element: { type: Object, required: true },
})

const content = computed(() => props.element.content ?? {})
const settings = computed(() => props.element.settings ?? {})

const columns = computed(() => content.value.columns ?? 2)
const columnWidths = computed(() => settings.value.columnWidths ?? [])

const gridStyle = computed(() => ({
  display: 'grid',
  gridTemplateColumns: `repeat(${columns.value}, 1fr)`,
  gap: settings.value.gap ?? '16px',
}))
</script>
