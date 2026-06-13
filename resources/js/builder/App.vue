<template>
  <div class="builder-app flex flex-col h-screen overflow-hidden bg-gray-100" dir="rtl">
    <!-- Toolbar -->
    <BuilderToolbar />

    <!-- Main layout -->
    <div class="flex flex-1 overflow-hidden">
      <BuilderSidebar />
      <BuilderCanvas />
      <BuilderSettings />
    </div>

    <!-- Toast notification -->
    <Transition name="toast">
      <div
        v-if="ui.notification"
        class="fixed bottom-6 left-1/2 -translate-x-1/2 z-50 px-5 py-3 rounded-lg shadow-xl text-sm font-medium text-white pointer-events-none"
        :class="ui.notification.type === 'error' ? 'bg-red-600' : 'bg-green-600'"
      >
        {{ ui.notification.message }}
      </div>
    </Transition>
  </div>
</template>

<script setup>
import { onMounted, onUnmounted } from 'vue'
import { useBuilderStore } from './stores/builderStore'
import { useUiStore } from './stores/uiStore'
import BuilderToolbar from './components/BuilderToolbar.vue'
import BuilderSidebar from './components/BuilderSidebar.vue'
import BuilderCanvas from './components/BuilderCanvas.vue'
import BuilderSettings from './components/BuilderSettings.vue'

const props = defineProps({
  pageId: { type: Number, required: true },
})

const builder = useBuilderStore()
const ui = useUiStore()

onMounted(async () => {
  await builder.loadPage(props.pageId)

  const timer = setInterval(async () => {
    if (builder.hasUnsavedChanges) {
      await builder.updatePageMeta({ title: builder.page?.title })
    }
  }, 30000)

  onUnmounted(() => clearInterval(timer))
})
</script>

<style>
.toast-enter-active, .toast-leave-active { transition: opacity 0.3s, transform 0.3s; }
.toast-enter-from, .toast-leave-to { opacity: 0; transform: translateX(-50%) translateY(12px); }
</style>
