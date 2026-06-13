<template>
  <div class="builder-app flex flex-col h-screen overflow-hidden bg-gray-100" dir="rtl">
    <!-- Toolbar -->
    <BuilderToolbar />

    <!-- Main layout -->
    <div class="flex flex-1 overflow-hidden">
      <!-- Left sidebar: element library -->
      <BuilderSidebar />

      <!-- Center: canvas -->
      <BuilderCanvas />

      <!-- Right: settings panel -->
      <BuilderSettings />
    </div>
  </div>
</template>

<script setup>
import { onMounted, onUnmounted } from 'vue'
import { useBuilderStore } from './stores/builderStore'
import BuilderToolbar from './components/BuilderToolbar.vue'
import BuilderSidebar from './components/BuilderSidebar.vue'
import BuilderCanvas from './components/BuilderCanvas.vue'
import BuilderSettings from './components/BuilderSettings.vue'

const props = defineProps({
  pageId: { type: Number, required: true },
})

const builder = useBuilderStore()

onMounted(async () => {
  await builder.loadPage(props.pageId)

  // Auto-save every 30 seconds if there are unsaved changes
  const timer = setInterval(async () => {
    if (builder.hasUnsavedChanges) {
      await builder.updatePageMeta({ title: builder.page?.title })
    }
  }, 30000)

  onUnmounted(() => clearInterval(timer))
})
</script>
