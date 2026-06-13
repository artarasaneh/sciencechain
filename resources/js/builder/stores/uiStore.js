import { defineStore } from 'pinia'
import { ref } from 'vue'

export const useUiStore = defineStore('ui', () => {
    const selectedElementId  = ref(null)
    const selectedSectionId  = ref(null)
    const selectedGridChild  = ref(null) // { gridId, colIdx, childId }
    const previewMode        = ref('desktop')
    const isSaving           = ref(false)
    const lastSaved          = ref(null)
    const notification       = ref(null) // { message, type: 'success'|'error' }

    function selectElement(id) {
        selectedElementId.value = id
        selectedSectionId.value = null
        selectedGridChild.value = null
    }

    function selectSection(id) {
        selectedSectionId.value = id
        selectedElementId.value = null
        selectedGridChild.value = null
    }

    function selectGridChild(gridId, colIdx, childId) {
        selectedGridChild.value = { gridId, colIdx, childId }
        selectedElementId.value = null
        selectedSectionId.value = null
    }

    function clearSelection() {
        selectedElementId.value = null
        selectedSectionId.value = null
        selectedGridChild.value = null
    }

    function setPreviewMode(mode) {
        previewMode.value = mode
    }

    function setSaving(val) {
        isSaving.value = val
        if (!val) lastSaved.value = new Date()
    }

    function showNotification(message, type = 'success') {
        notification.value = { message, type }
        setTimeout(() => { notification.value = null }, 3500)
    }

    return {
        selectedElementId,
        selectedSectionId,
        selectedGridChild,
        previewMode,
        isSaving,
        lastSaved,
        notification,
        selectElement,
        selectSection,
        selectGridChild,
        clearSelection,
        setPreviewMode,
        setSaving,
        showNotification,
    }
})
