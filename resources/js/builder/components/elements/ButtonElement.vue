<template>
  <div class="button-element flex">
    <a
      :href="content.url || '#'"
      :target="content.target || '_self'"
      :style="buttonStyle"
      class="inline-block font-medium transition-opacity hover:opacity-90 cursor-pointer no-underline"
      @click.prevent
    >
      {{ content.label || 'دکمه' }}
    </a>
  </div>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  element: { type: Object, required: true },
})

const content = computed(() => props.element.content ?? {})
const settings = computed(() => props.element.settings ?? {})

const buttonStyle = computed(() => ({
  backgroundColor: settings.value.backgroundColor ?? '#3B82F6',
  color: settings.value.color ?? '#fff',
  padding: settings.value.padding ?? '12px 24px',
  borderRadius: settings.value.borderRadius ?? '6px',
  fontSize: settings.value.fontSize ?? '16px',
  textDecoration: 'none',
}))
</script>
