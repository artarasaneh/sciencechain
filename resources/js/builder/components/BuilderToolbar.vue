<template>
  <header class="builder-toolbar flex items-center justify-between px-4 py-2 bg-gray-900 text-white h-14 shadow-lg z-50 flex-shrink-0">
    <!-- Left: back + page title -->
    <div class="flex items-center gap-3 min-w-0">
      <a href="/admin/pages" class="text-gray-400 hover:text-white transition-colors flex-shrink-0">
        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"/>
        </svg>
      </a>
      <input
        v-model="localTitle"
        @blur="saveTitle"
        @keyup.enter="saveTitle"
        class="bg-transparent border-b border-transparent hover:border-gray-600 focus:border-blue-400 outline-none text-sm font-medium text-white min-w-0 max-w-64"
        placeholder="عنوان صفحه"
        :disabled="!builder.page"
      />
      <!-- Published badge -->
      <span v-if="builder.page?.status === 'published'"
            class="text-xs px-2 py-0.5 bg-green-700 rounded-full text-green-100 flex-shrink-0">
        منتشرشده
      </span>
    </div>

    <!-- Center: Device toggle -->
    <div class="flex items-center gap-1 bg-gray-800 rounded-lg p-1">
      <button
        v-for="device in devices"
        :key="device.key"
        @click="ui.setPreviewMode(device.key)"
        :class="['px-3 py-1 rounded text-xs font-medium transition-colors',
                  ui.previewMode === device.key ? 'bg-blue-600 text-white' : 'text-gray-400 hover:text-white']"
        :title="device.label"
      >
        <span v-html="device.icon" />
      </button>
    </div>

    <!-- Right: actions -->
    <div class="flex items-center gap-2">
      <span v-if="ui.lastSaved" class="text-xs text-gray-500 hidden sm:block">
        آخرین ذخیره: {{ savedTime }}
      </span>

      <a v-if="builder.page?.slug" :href="`/p/${builder.page.slug}`" target="_blank"
         class="px-3 py-1.5 bg-gray-700 hover:bg-gray-600 text-white text-sm rounded transition-colors">
        پیش‌نمایش
      </a>

      <button
        @click="save"
        :disabled="ui.isSaving || !builder.page"
        class="px-3 py-1.5 bg-gray-700 hover:bg-gray-600 text-white text-sm rounded transition-colors disabled:opacity-50"
      >
        {{ ui.isSaving ? 'در حال ذخیره...' : 'ذخیره پیش‌نویس' }}
      </button>

      <button
        @click="publish"
        :disabled="ui.isSaving || !builder.page"
        class="px-4 py-1.5 bg-blue-600 hover:bg-blue-700 text-white text-sm rounded transition-colors disabled:opacity-50"
      >
        انتشار
      </button>
    </div>
  </header>
</template>

<script setup>
import { ref, computed, watch } from 'vue'
import { useBuilderStore } from '../stores/builderStore'
import { useUiStore } from '../stores/uiStore'

const builder = useBuilderStore()
const ui = useUiStore()

// Sync localTitle reactively — builder.page is null at mount time
const localTitle = ref('')
watch(
  () => builder.page?.title,
  (title) => {
    // Only overwrite if the user hasn't started typing yet
    if (title !== undefined && localTitle.value === '') {
      localTitle.value = title
    }
  },
  { immediate: true }
)

const savedTime = computed(() => {
  if (!ui.lastSaved) return ''
  return ui.lastSaved.toLocaleTimeString('fa-IR', { hour: '2-digit', minute: '2-digit' })
})

const devices = [
  { key: 'desktop', label: 'دسکتاپ', icon: '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9.75 17L9 20l-1 1h8l-1-1-.75-3M3 13h18M5 17h14a2 2 0 002-2V5a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>' },
  { key: 'tablet',  label: 'تبلت',   icon: '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M7 21h10a2 2 0 002-2V5a2 2 0 00-2-2H7a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>' },
  { key: 'mobile',  label: 'موبایل', icon: '<svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 18h.01M8 21h8a2 2 0 002-2V5a2 2 0 00-2-2H8a2 2 0 00-2 2v14a2 2 0 002 2z"/></svg>' },
]

async function saveTitle() {
  if (!builder.page) return
  const title = localTitle.value.trim()
  if (!title) {
    // Restore original title if user cleared it
    localTitle.value = builder.page.title
    return
  }
  if (title !== builder.page.title) {
    await builder.updatePageMeta({ title })
  }
}

async function save() {
  if (!builder.page) return
  const title = localTitle.value.trim() || builder.page.title
  await builder.updatePageMeta({ title })
}

async function publish() {
  if (!builder.page) return
  // Save current title first if changed
  if (localTitle.value.trim() && localTitle.value !== builder.page.title) {
    await builder.updatePageMeta({ title: localTitle.value.trim() })
  }
  await builder.publishPage()
}
</script>
