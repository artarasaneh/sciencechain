<template>
  <aside class="builder-settings w-72 bg-white border-l border-gray-200 overflow-y-auto flex flex-col">
    <div class="p-4 border-b border-gray-200">
      <h3 class="text-xs font-semibold text-gray-500 uppercase tracking-wider">{{ panelTitle }}</h3>
    </div>

    <!-- No selection -->
    <div v-if="!selectedEl && !selectedSec && !selectedChild" class="flex-1 flex items-center justify-center text-sm text-gray-400 p-6 text-center">
      روی یک المان یا سکشن کلیک کنید تا تنظیمات نمایش داده شود
    </div>

    <!-- ================================================================ -->
    <!-- Grid CHILD settings                                              -->
    <!-- ================================================================ -->
    <div v-else-if="selectedChild" class="p-4 flex flex-col gap-5">

      <!-- Text child -->
      <template v-if="selectedChild.type === 'text'">
        <SettingGroup label="متن">
          <SettingRow label="اندازه فونت">
            <input type="text" v-model="childSettings.fontSize" @change="saveChildSettings" class="setting-input" placeholder="14px" />
          </SettingRow>
          <SettingRow label="رنگ متن">
            <input type="color" v-model="childSettings.color" @change="saveChildSettings" class="setting-color" />
          </SettingRow>
          <SettingRow label="تراز">
            <select v-model="childSettings.textAlign" @change="saveChildSettings" class="setting-input">
              <option value="right">راست</option>
              <option value="center">وسط</option>
              <option value="left">چپ</option>
            </select>
          </SettingRow>
          <SettingRow label="وزن فونت">
            <select v-model="childSettings.fontWeight" @change="saveChildSettings" class="setting-input">
              <option value="normal">معمولی</option>
              <option value="bold">ضخیم</option>
              <option value="600">نیمه‌ضخیم</option>
            </select>
          </SettingRow>
          <SettingRow label="فاصله خطوط">
            <input type="text" v-model="childSettings.lineHeight" @change="saveChildSettings" class="setting-input" placeholder="1.6" />
          </SettingRow>
        </SettingGroup>
      </template>

      <!-- Image child -->
      <template v-else-if="selectedChild.type === 'image'">
        <SettingGroup label="تصویر">
          <SettingRow label="URL تصویر">
            <input type="text" v-model="childContent.src" @change="saveChildContent" class="setting-input" placeholder="https://..." />
          </SettingRow>
          <SettingRow label="متن جایگزین">
            <input type="text" v-model="childContent.alt" @change="saveChildContent" class="setting-input" />
          </SettingRow>
        </SettingGroup>
        <SettingGroup label="استایل">
          <SettingRow label="شعاع گوشه">
            <input type="text" v-model="childSettings.borderRadius" @change="saveChildSettings" class="setting-input" placeholder="0px" />
          </SettingRow>
          <SettingRow label="نوع پر کردن">
            <select v-model="childSettings.objectFit" @change="saveChildSettings" class="setting-input">
              <option value="cover">cover</option>
              <option value="contain">contain</option>
              <option value="fill">fill</option>
            </select>
          </SettingRow>
        </SettingGroup>
      </template>

      <!-- Button child -->
      <template v-else-if="selectedChild.type === 'button'">
        <SettingGroup label="دکمه">
          <SettingRow label="متن دکمه">
            <input type="text" v-model="childContent.label" @change="saveChildContent" class="setting-input" />
          </SettingRow>
          <SettingRow label="لینک">
            <input type="text" v-model="childContent.url" @change="saveChildContent" class="setting-input" placeholder="#" />
          </SettingRow>
          <SettingRow label="باز شدن در">
            <select v-model="childContent.target" @change="saveChildContent" class="setting-input">
              <option value="_self">همین تب</option>
              <option value="_blank">تب جدید</option>
            </select>
          </SettingRow>
        </SettingGroup>
        <SettingGroup label="استایل">
          <SettingRow label="رنگ پس‌زمینه">
            <input type="color" v-model="childSettings.backgroundColor" @change="saveChildSettings" class="setting-color" />
          </SettingRow>
          <SettingRow label="رنگ متن">
            <input type="color" v-model="childSettings.color" @change="saveChildSettings" class="setting-color" />
          </SettingRow>
          <SettingRow label="شعاع گوشه">
            <input type="text" v-model="childSettings.borderRadius" @change="saveChildSettings" class="setting-input" placeholder="6px" />
          </SettingRow>
          <SettingRow label="اندازه فونت">
            <input type="text" v-model="childSettings.fontSize" @change="saveChildSettings" class="setting-input" placeholder="14px" />
          </SettingRow>
        </SettingGroup>
      </template>
    </div>

    <!-- ================================================================ -->
    <!-- Regular element settings                                         -->
    <!-- ================================================================ -->
    <div v-else-if="selectedEl" class="p-4 flex flex-col gap-5">

      <!-- Text -->
      <template v-if="selectedEl.type === 'text'">
        <SettingGroup label="متن">
          <SettingRow label="تگ HTML">
            <select v-model="elContent.tag" @change="saveContent" class="setting-input">
              <option v-for="t in ['p','h1','h2','h3']" :key="t" :value="t">{{ t }}</option>
            </select>
          </SettingRow>
        </SettingGroup>
        <SettingGroup label="استایل">
          <SettingRow label="اندازه فونت">
            <input type="text" v-model="elSettings.fontSize" @change="saveSettings" class="setting-input" placeholder="16px" />
          </SettingRow>
          <SettingRow label="رنگ متن">
            <input type="color" v-model="elSettings.color" @change="saveSettings" class="setting-color" />
          </SettingRow>
          <SettingRow label="تراز">
            <select v-model="elSettings.textAlign" @change="saveSettings" class="setting-input">
              <option value="right">راست</option>
              <option value="center">وسط</option>
              <option value="left">چپ</option>
            </select>
          </SettingRow>
          <SettingRow label="وزن فونت">
            <select v-model="elSettings.fontWeight" @change="saveSettings" class="setting-input">
              <option value="normal">معمولی</option>
              <option value="bold">ضخیم</option>
              <option value="600">نیمه‌ضخیم</option>
            </select>
          </SettingRow>
          <SettingRow label="فاصله خطوط">
            <input type="text" v-model="elSettings.lineHeight" @change="saveSettings" class="setting-input" placeholder="1.8" />
          </SettingRow>
        </SettingGroup>
      </template>

      <!-- Image -->
      <template v-else-if="selectedEl.type === 'image'">
        <SettingGroup label="تصویر">
          <SettingRow label="URL تصویر">
            <input type="text" v-model="elContent.src" @change="saveContent" class="setting-input" placeholder="https://..." />
          </SettingRow>
          <SettingRow label="متن جایگزین">
            <input type="text" v-model="elContent.alt" @change="saveContent" class="setting-input" />
          </SettingRow>
          <SettingRow label="کپشن">
            <input type="text" v-model="elContent.caption" @change="saveContent" class="setting-input" />
          </SettingRow>
        </SettingGroup>
        <SettingGroup label="استایل">
          <SettingRow label="عرض">
            <input type="text" v-model="elSettings.width" @change="saveSettings" class="setting-input" placeholder="100%" />
          </SettingRow>
          <SettingRow label="شعاع گوشه">
            <input type="text" v-model="elSettings.borderRadius" @change="saveSettings" class="setting-input" placeholder="0px" />
          </SettingRow>
          <SettingRow label="نوع پر کردن">
            <select v-model="elSettings.objectFit" @change="saveSettings" class="setting-input">
              <option value="cover">cover</option>
              <option value="contain">contain</option>
              <option value="fill">fill</option>
            </select>
          </SettingRow>
        </SettingGroup>
      </template>

      <!-- Button -->
      <template v-else-if="selectedEl.type === 'button'">
        <SettingGroup label="دکمه">
          <SettingRow label="متن دکمه">
            <input type="text" v-model="elContent.label" @change="saveContent" class="setting-input" />
          </SettingRow>
          <SettingRow label="لینک">
            <input type="text" v-model="elContent.url" @change="saveContent" class="setting-input" placeholder="#" />
          </SettingRow>
          <SettingRow label="باز شدن در">
            <select v-model="elContent.target" @change="saveContent" class="setting-input">
              <option value="_self">همین تب</option>
              <option value="_blank">تب جدید</option>
            </select>
          </SettingRow>
        </SettingGroup>
        <SettingGroup label="استایل">
          <SettingRow label="رنگ پس‌زمینه">
            <input type="color" v-model="elSettings.backgroundColor" @change="saveSettings" class="setting-color" />
          </SettingRow>
          <SettingRow label="رنگ متن">
            <input type="color" v-model="elSettings.color" @change="saveSettings" class="setting-color" />
          </SettingRow>
          <SettingRow label="شعاع گوشه">
            <input type="text" v-model="elSettings.borderRadius" @change="saveSettings" class="setting-input" placeholder="6px" />
          </SettingRow>
          <SettingRow label="اندازه فونت">
            <input type="text" v-model="elSettings.fontSize" @change="saveSettings" class="setting-input" placeholder="16px" />
          </SettingRow>
        </SettingGroup>
      </template>

      <!-- Grid (outer element) -->
      <template v-else-if="selectedEl.type === 'grid'">
        <SettingGroup label="گرید">
          <SettingRow label="تعداد ستون‌ها">
            <select v-model.number="elContent.columns" @change="saveContent" class="setting-input">
              <option :value="2">۲ ستون</option>
              <option :value="3">۳ ستون</option>
              <option :value="4">۴ ستون</option>
            </select>
          </SettingRow>
          <SettingRow label="فاصله بین ستون‌ها">
            <input type="text" v-model="elSettings.gap" @change="saveSettings" class="setting-input" placeholder="16px" />
          </SettingRow>
        </SettingGroup>
        <p class="text-xs text-gray-400 mt-2">برای ویرایش المان‌های داخل ستون‌ها روی آن‌ها کلیک کنید.</p>
      </template>
    </div>

    <!-- ================================================================ -->
    <!-- Section settings                                                 -->
    <!-- ================================================================ -->
    <div v-else-if="selectedSec" class="p-4 flex flex-col gap-5">
      <SettingGroup label="سکشن">
        <SettingRow label="رنگ پس‌زمینه">
          <input type="color" v-model="secSettings.backgroundColor" @change="saveSection" class="setting-color" />
        </SettingRow>
        <SettingRow label="فاصله بالا">
          <input type="text" v-model="secSettings.paddingTop" @change="saveSection" class="setting-input" placeholder="40px" />
        </SettingRow>
        <SettingRow label="فاصله پایین">
          <input type="text" v-model="secSettings.paddingBottom" @change="saveSection" class="setting-input" placeholder="40px" />
        </SettingRow>
      </SettingGroup>
    </div>
  </aside>
</template>

<script setup>
import { computed, reactive, watch } from 'vue'
import { useBuilderStore } from '../stores/builderStore'
import { useUiStore } from '../stores/uiStore'

const builder = useBuilderStore()
const ui = useUiStore()

const selectedEl  = computed(() => ui.selectedElementId ? builder.getElement(ui.selectedElementId) : null)
const selectedSec = computed(() => ui.selectedSectionId ? builder.sections.find(s => s.id === ui.selectedSectionId) : null)
const selectedChild = computed(() => {
  if (!ui.selectedGridChild) return null
  const { gridId, colIdx, childId } = ui.selectedGridChild
  return builder.getGridChild(gridId, colIdx, childId)
})

const panelTitle = computed(() => {
  if (selectedChild.value) return `تنظیمات ${typeLabels[selectedChild.value.type] ?? 'المان'} (گرید)`
  if (selectedEl.value) return 'تنظیمات المان'
  if (selectedSec.value) return 'تنظیمات سکشن'
  return 'تنظیمات'
})

const typeLabels = { text: 'متن', image: 'تصویر', button: 'دکمه', grid: 'گرید' }

// Reactive copies for v-model
const elContent    = reactive({})
const elSettings   = reactive({})
const secSettings  = reactive({})
const childContent  = reactive({})
const childSettings = reactive({})

watch(selectedEl, (el) => {
  // Clear accumulated properties from previous selection first
  for (const key in elContent)  delete elContent[key]
  for (const key in elSettings) delete elSettings[key]
  if (!el) return
  Object.assign(elContent, el.content ?? {})
  Object.assign(elSettings, el.settings ?? {})
}, { immediate: true, deep: true })

watch(selectedSec, (sec) => {
  if (!sec) return
  Object.assign(secSettings, sec.settings ?? { backgroundColor: '#ffffff', paddingTop: '40px', paddingBottom: '40px' })
}, { immediate: true, deep: true })

watch(selectedChild, (child) => {
  if (!child) return
  Object.assign(childContent, child.content ?? {})
  Object.assign(childSettings, child.settings ?? {})
}, { immediate: true, deep: true })

async function saveContent() {
  if (!selectedEl.value) return
  const el = selectedEl.value
  let contentPayload
  if (el.type === 'grid') {
    // For grid: only send columns + preserve children from store (never overwrite with stale elContent.children)
    contentPayload = {
      columns: elContent.columns,
      children: el.content?.children ?? [],
    }
  } else {
    contentPayload = { ...elContent }
  }
  await builder.updateElement(el.id, { content: contentPayload })
}

async function saveSettings() {
  if (!selectedEl.value) return
  await builder.updateElement(selectedEl.value.id, { settings: { ...elSettings } })
}

async function saveSection() {
  if (!selectedSec.value) return
  await builder.updateSection(selectedSec.value.id, { settings: { ...secSettings } })
}

async function saveChildContent() {
  if (!ui.selectedGridChild) return
  const { gridId, colIdx, childId } = ui.selectedGridChild
  await builder.updateGridChild(gridId, colIdx, childId, { content: { ...childContent } })
}

async function saveChildSettings() {
  if (!ui.selectedGridChild) return
  const { gridId, colIdx, childId } = ui.selectedGridChild
  await builder.updateGridChild(gridId, colIdx, childId, { settings: { ...childSettings } })
}
</script>

<script>
const SettingGroup = {
  props: ['label'],
  template: `<div class="setting-group"><div class="text-xs font-semibold text-gray-400 uppercase mb-2">{{label}}</div><slot /></div>`,
}
const SettingRow = {
  props: ['label'],
  template: `<div class="flex items-center justify-between gap-2 mb-2"><label class="text-sm text-gray-600 shrink-0">{{label}}</label><slot /></div>`,
}
</script>

<style>
.setting-input { @apply text-sm border border-gray-300 rounded px-2 py-1 w-36 focus:outline-none focus:border-blue-400; }
.setting-color { @apply w-10 h-8 rounded border border-gray-300 cursor-pointer; }
</style>
