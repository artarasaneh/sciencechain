import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '../utils/api'
import { useUiStore } from './uiStore'

export const useBuilderStore = defineStore('builder', () => {
    const page = ref(null)
    const sections = ref([])
    const hasUnsavedChanges = ref(false)

    // -----------------------------------------------------------------------
    // Loaders
    // -----------------------------------------------------------------------

    async function loadPage(pageId) {
        const res = await api.pages.get(pageId)
        page.value = res.data.data
        sections.value = res.data.data.sections ?? []
        hasUnsavedChanges.value = false
    }

    // -----------------------------------------------------------------------
    // Page actions
    // -----------------------------------------------------------------------

    async function updatePageMeta(data) {
        const ui = useUiStore()
        ui.setSaving(true)
        try {
            await api.pages.update(page.value.id, data)
            Object.assign(page.value, data)
            hasUnsavedChanges.value = false
            ui.showNotification('تغییرات ذخیره شد.')
        } catch (e) {
            ui.showNotification('خطا در ذخیره‌سازی. دوباره تلاش کنید.', 'error')
        } finally {
            ui.setSaving(false)
        }
    }

    async function publishPage() {
        const ui = useUiStore()
        ui.setSaving(true)
        try {
            const res = await api.pages.publish(page.value.id)
            page.value.status = res.data.data.status
            ui.showNotification('صفحه با موفقیت منتشر شد! ✓')
        } catch (e) {
            ui.showNotification('خطا در انتشار صفحه. دوباره تلاش کنید.', 'error')
        } finally {
            ui.setSaving(false)
        }
    }

    // -----------------------------------------------------------------------
    // Section actions
    // -----------------------------------------------------------------------

    async function addSection() {
        const res = await api.sections.create(page.value.id, {})
        const section = { ...res.data.data, elements: [] }
        sections.value.push(section)
        hasUnsavedChanges.value = true
        return section
    }

    async function updateSection(sectionId, data) {
        const idx = sections.value.findIndex(s => s.id === sectionId)
        if (idx !== -1) Object.assign(sections.value[idx], data)
        await api.sections.update(sectionId, data)
        hasUnsavedChanges.value = true
    }

    async function removeSection(sectionId) {
        sections.value = sections.value.filter(s => s.id !== sectionId)
        await api.sections.delete(sectionId)
        hasUnsavedChanges.value = true
    }

    async function reorderSections(newSections) {
        sections.value = newSections
        const items = newSections.map((s, i) => ({ id: s.id, order_index: i }))
        await api.sections.reorder(items)
        hasUnsavedChanges.value = true
    }

    // -----------------------------------------------------------------------
    // Element actions
    // -----------------------------------------------------------------------

    async function addElement(sectionId, type) {
        const res = await api.elements.create(sectionId, { type })
        const section = sections.value.find(s => s.id === sectionId)
        if (section) {
            if (!section.elements) section.elements = []
            section.elements.push(res.data.data)
        }
        hasUnsavedChanges.value = true
        return res.data.data
    }

    async function updateElement(elementId, data) {
        for (const section of sections.value) {
            const el = section.elements?.find(e => e.id === elementId)
            if (el) {
                if (data.content)  el.content  = { ...el.content,  ...data.content }
                if (data.settings) el.settings = { ...el.settings, ...data.settings }
                break
            }
        }
        await api.elements.update(elementId, data)
        hasUnsavedChanges.value = true
    }

    async function removeElement(elementId) {
        for (const section of sections.value) {
            const idx = section.elements?.findIndex(e => e.id === elementId)
            if (idx !== undefined && idx !== -1) {
                section.elements.splice(idx, 1)
                break
            }
        }
        await api.elements.delete(elementId)
        hasUnsavedChanges.value = true
    }

    async function reorderElements(sectionId, newElements) {
        const section = sections.value.find(s => s.id === sectionId)
        if (section) section.elements = newElements
        const items = newElements.map((e, i) => ({ id: e.id, order_index: i }))
        await api.elements.reorder(items)
        hasUnsavedChanges.value = true
    }

    function getElement(elementId) {
        for (const section of sections.value) {
            const el = section.elements?.find(e => e.id === elementId)
            if (el) return el
        }
        return null
    }

    // -----------------------------------------------------------------------
    // Grid child actions (children stored in grid element's content.children JSON)
    // -----------------------------------------------------------------------

    function getGridChild(gridId, colIdx, childId) {
        const el = getElement(gridId)
        return el?.content?.children?.[colIdx]?.find(c => c.id === childId) ?? null
    }

    async function updateGridChild(gridId, colIdx, childId, data) {
        const el = getElement(gridId)
        if (!el) return

        // Deep-clone to avoid mutating the store ref directly before we confirm
        const children = JSON.parse(JSON.stringify(el.content?.children ?? []))
        if (!children[colIdx]) return

        const childIdx = children[colIdx].findIndex(c => c.id === childId)
        if (childIdx === -1) return

        if (data.content)  children[colIdx][childIdx].content  = { ...children[colIdx][childIdx].content,  ...data.content }
        if (data.settings) children[colIdx][childIdx].settings = { ...children[colIdx][childIdx].settings, ...data.settings }

        await updateElement(gridId, { content: { ...el.content, children } })
    }

    return {
        page,
        sections,
        hasUnsavedChanges,
        loadPage,
        updatePageMeta,
        publishPage,
        addSection,
        updateSection,
        removeSection,
        reorderSections,
        addElement,
        updateElement,
        removeElement,
        reorderElements,
        getElement,
        getGridChild,
        updateGridChild,
    }
})
