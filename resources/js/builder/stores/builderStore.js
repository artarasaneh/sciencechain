import { defineStore } from 'pinia'
import { ref } from 'vue'
import { api } from '../utils/api'
import { useUiStore } from './uiStore'

export const useBuilderStore = defineStore('builder', () => {
    const page = ref(null)
    const sections = ref([])
    const hasUnsavedChanges = ref(false)

    // -----------------------------------------------------------------------
    // Internal helper — show error toast and re-throw so callers know
    // -----------------------------------------------------------------------
    function handleError(e, message) {
        const ui = useUiStore()
        const detail = e?.response?.data?.message ?? e?.message ?? ''
        ui.showNotification(`${message}${detail ? ': ' + detail : ''}`, 'error')
        console.error(message, e)
    }

    // -----------------------------------------------------------------------
    // Loaders
    // -----------------------------------------------------------------------

    async function loadPage(pageId) {
        try {
            const res = await api.pages.get(pageId)
            page.value = res.data.data
            sections.value = res.data.data.sections ?? []
            hasUnsavedChanges.value = false
        } catch (e) {
            handleError(e, 'خطا در بارگذاری صفحه')
        }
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
            handleError(e, 'خطا در ذخیره‌سازی')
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
            handleError(e, 'خطا در انتشار صفحه')
        } finally {
            ui.setSaving(false)
        }
    }

    // -----------------------------------------------------------------------
    // Section actions
    // -----------------------------------------------------------------------

    async function addSection() {
        try {
            const res = await api.sections.create(page.value.id, {})
            const section = { ...res.data.data, elements: [] }
            sections.value.push(section)
            hasUnsavedChanges.value = true
            return section
        } catch (e) {
            handleError(e, 'خطا در افزودن سکشن')
            return null
        }
    }

    async function updateSection(sectionId, data) {
        const idx = sections.value.findIndex(s => s.id === sectionId)
        if (idx !== -1) Object.assign(sections.value[idx], data)
        try {
            await api.sections.update(sectionId, data)
            hasUnsavedChanges.value = true
        } catch (e) {
            handleError(e, 'خطا در به‌روزرسانی سکشن')
        }
    }

    async function removeSection(sectionId) {
        const backup = sections.value.find(s => s.id === sectionId)
        sections.value = sections.value.filter(s => s.id !== sectionId)
        try {
            await api.sections.delete(sectionId)
            hasUnsavedChanges.value = true
        } catch (e) {
            // Rollback
            if (backup) sections.value.push(backup)
            handleError(e, 'خطا در حذف سکشن')
        }
    }

    async function reorderSections(newSections) {
        sections.value = newSections
        const items = newSections.map((s, i) => ({ id: s.id, order_index: i }))
        try {
            await api.sections.reorder(items)
            hasUnsavedChanges.value = true
        } catch (e) {
            handleError(e, 'خطا در مرتب‌سازی سکشن‌ها')
        }
    }

    // -----------------------------------------------------------------------
    // Element actions
    // -----------------------------------------------------------------------

    async function addElement(sectionId, type) {
        try {
            const res = await api.elements.create(sectionId, { type })
            const section = sections.value.find(s => s.id === sectionId)
            if (section) {
                if (!section.elements) section.elements = []
                section.elements.push(res.data.data)
            }
            hasUnsavedChanges.value = true
            return res.data.data
        } catch (e) {
            handleError(e, 'خطا در افزودن المان')
            return null
        }
    }

    async function updateElement(elementId, data) {
        // Optimistic update in store
        for (const section of sections.value) {
            const el = section.elements?.find(e => e.id === elementId)
            if (el) {
                if (data.content)  el.content  = { ...el.content,  ...data.content }
                if (data.settings) el.settings = { ...el.settings, ...data.settings }
                break
            }
        }
        try {
            await api.elements.update(elementId, data)
            hasUnsavedChanges.value = true
        } catch (e) {
            handleError(e, 'خطا در ذخیره المان')
        }
    }

    async function removeElement(elementId) {
        let backup = null
        let backupSectionIdx = -1
        let backupIdx = -1

        for (let si = 0; si < sections.value.length; si++) {
            const idx = sections.value[si].elements?.findIndex(e => e.id === elementId)
            if (idx !== undefined && idx !== -1) {
                backup = sections.value[si].elements[idx]
                backupSectionIdx = si
                backupIdx = idx
                sections.value[si].elements.splice(idx, 1)
                break
            }
        }

        try {
            await api.elements.delete(elementId)
            hasUnsavedChanges.value = true
        } catch (e) {
            // Rollback
            if (backup && backupSectionIdx !== -1) {
                sections.value[backupSectionIdx].elements.splice(backupIdx, 0, backup)
            }
            handleError(e, 'خطا در حذف المان')
        }
    }

    async function reorderElements(sectionId, newElements) {
        const section = sections.value.find(s => s.id === sectionId)
        if (section) section.elements = newElements
        const items = newElements.map((e, i) => ({ id: e.id, order_index: i }))
        try {
            await api.elements.reorder(items)
            hasUnsavedChanges.value = true
        } catch (e) {
            handleError(e, 'خطا در مرتب‌سازی المان‌ها')
        }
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
