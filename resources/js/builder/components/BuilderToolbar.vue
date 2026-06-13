<template>
  <header class="builder-toolbar flex items-center justify-between px-4 py-2 bg-gray-900 text-white h-14 shadow-lg z-50">
    <!-- Left: Page title -->
    <div class="flex items-center gap-3 min-w-0">
      <a :href="backUrl" class="text-gray-400 hover:text-white transition-colors flex-shrink-0">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
      </a>
      <input
        v-model="localTitle"
        @blur="saveTitle"
        @keyup.enter="saveTitle"
        class="bg-transparent border-b border-transparent hover:border-gray-600 focus:border-blue-400 outline-none text-sm font-medium text-white min-w-0 max-w-64 truncate"
        placeholder="عنوان صفحه"
      />
    </div>

    <!-- Center: Device toggle -->
    <div class="flex items-center gap-1 bg-gray-800 rounded-lg p-1">
      <button
        v-for="device in devices"
        :key="device.key"
        @click="ui.setPreviewMode(device.key)"
        :class="['px-3 py-1 rounded text-xs font-medium transition-colors', ui.previewMode === device.key ? 'bg-blue-600 text-white' : 'text-gray-400 hover:text-white']"
        :title="device.label"
      >
        <component :is="device.icon" class="w-4 h-4" />
      </button>
    </div>

    <!-- Right: Actions -->
    <div class="flex items-center gap-2">
      <span v-if="ui.lastSaved" class="text-xs text-gray-500 hidden sm:block">
        آخرین ذخیره: {{ savedTime }}
      </span>
      <span v-if="builder.hasUnsavedChanges" class="text-xs text-yellow-400 hidden sm:block">● تغییرات ذخیره‌نشده</span>

      <a :href="previewUrl" target="_blank"
         class="px-3 py-1.5 bg-gray-700 hover:bg-gray-600 text-white text-sm rounded transition-colors">
        پیش‌نمایش
      </a>

      <button
        @click="save"
        :disabled="ui.isSaving"
        class="px-3 py-1.5 bg-gray-700 hover:bg-gray-600 text-white text-sm rounded transition-colors disabled:opacity-50"
      >
        {{ ui.isSaving ? 'در حال ذخیره...' : 'ذخیره پیش‌نویس' }}
      </button>

      <button
        @click="publish"
        :disabled="ui.isSaving"
        class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-sm rounded transition-colors disabled:opacity-50"
      >
        انتشار
      </button>
    </div>
  </header>
</template>

<script setup>
import { ref, computed } from 'vue'
import { useBuilderStore } from '../stores/builderStore'
import { useUiStore } from '../stores/uiStore'

const builder = useBuilderStore()
const ui = useUiStore()

const localTitle = ref(builder.page?.title ?? '')

const backUrl = computed(() => `/admin/pages`)
const previewUrl = computed(() => builder.page ? `/p/${builder.page.slug}` : '#')

const savedTime = computed(() => {
  if (!ui.lastSaved) return ''
  return ui.lastSaved.toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' })
})

const devices = [
  { key: 'desktop', label: 'دسکتاپ', icon: DesktopIcon },
  { key: 'tablet', label: 'تبلت', icon: TabletIcon },
  { key: 'mobile', label: 'موبایل', icon: MobileIcon },
]

async function saveTitle() {
  if (localTitle.value !== builder.page?.title) {
    await builder.updatePageMeta({ title: localTitle.value })
  }
}

async function save() {
  await builder.updatePageMeta({ title: localTitle.value })
}

async function publish() {
  await builder.publishPage()
}
</script>

<script>
// Inline SVG icon components
const DesktopIcon = {
  template: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="w-4 h-4">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>
  </svg>`
}
const TabletIcon = {
  template: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="w-4 h-4">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/>
  </svg>`
}
const MobileIcon = {
  template: `<svg fill="none" stroke="currentColor" viewBox="0 0 24 24" class="w-4 h-4">
    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/>
  </svg>`
}
</script>
