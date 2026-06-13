<template>
  <div class="image-element w-full" :style="wrapperStyle">
    <img
      v-if="content.src"
      :src="content.src"
      :alt="content.alt"
      class="block"
      :style="imgStyle"
    />
    <div
      v-else
      class="flex flex-col items-center justify-center bg-gray-100 border-2 border-dashed border-gray-300 rounded text-gray-400 cursor-pointer hover:bg-gray-50 transition-colors"
      :style="{ height: '160px' }"
      @click="$emit('request-upload')"
    >
      <span class="text-4xl mb-2">🖼️</span>
      <span class="text-sm">کلیک کنید تا تصویر آپلود شود</span>
    </div>
    <p v-if="content.caption" class="text-sm text-center text-gray-500 mt-1">{{ content.caption }}</p>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  element: { type: Object, required: true },
})
defineEmits(['request-upload'])

const content = computed(() => props.element.content ?? {})
const settings = computed(() => props.element.settings ?? {})

const wrapperStyle = computed(() => ({ width: settings.value.width ?? '100%' }))

const imgStyle = computed(() => ({
  width: '100%',
  height: settings.value.height ?? 'auto',
  borderRadius: settings.value.borderRadius ?? '0px',
  objectFit: settings.value.objectFit ?? 'cover',
}))
</script>
